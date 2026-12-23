<?php

namespace App\Services;

use App\Models\Project;
use App\Models\ProjectActivity;
use App\Models\ProjectBoard;
use App\Models\ProjectBoardColumn;
use App\Models\ProjectMember;
use App\Models\ProjectProgressReport;
use App\Models\ProjectTicket;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ProjectService
{
    public function __construct(
        private readonly TicketService $ticketService,
        private readonly AuditService $auditService,
    ) {}

    public function createProject(array $data, User $creator): Project
    {
        return DB::transaction(function () use ($data, $creator) {
            $code = ! empty($data['code'])
                ? Str::upper($data['code'])
                : 'PRJ-' . now('Asia/Makassar')->format('ymd') . '-' . Str::upper(Str::random(4));

            $project = Project::create([
                'organization_id' => $data['organization_id'],
                'organization_unit_id' => $data['organization_unit_id'] ?? null,
                'pic_id' => $data['pic_id'] ?? null,
                'created_by' => $creator->id,
                'code' => $code,
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'status' => $data['status'] ?? 'PLANNED',
                'priority' => $data['priority'] ?? 'MEDIUM',
                'start_date' => $data['start_date'] ?? now()->toDateString(),
                'target_completion_date' => $data['target_completion_date'] ?? null,
            ]);

            $board = ProjectBoard::create([
                'project_id' => $project->id,
                'name' => 'Main Kanban Board',
                'is_default' => true,
            ]);

            foreach (ProjectBoard::DEFAULT_COLUMNS as $col) {
                $board->columns()->create($col);
            }

            if ($project->pic_id) {
                ProjectMember::firstOrCreate(
                    ['project_id' => $project->id, 'user_id' => $project->pic_id],
                    ['member_role' => 'PIC', 'joined_at' => now()]
                );
            }

            $this->logActivity($project, $creator, 'PROJECT_CREATED', "Proyek {$project->name} ({$project->code}) dibuat.");
            $this->auditService->log('PROJECT_CREATED', $project, null, ['code' => $project->code, 'name' => $project->name], $creator);

            return $project->fresh(['defaultBoard.columns']);
        });
    }

    public function addTicket(Project $project, Ticket $ticket, User $actor, ?string $columnCode = null): ProjectTicket
    {
        if ((int) $ticket->organization_id !== (int) $project->organization_id) {
            throw new InvalidArgumentException('Tiket harus berasal dari organisasi yang sama dengan proyek.');
        }

        $existingActive = ProjectTicket::where('ticket_id', $ticket->id)
            ->where('is_active', true)
            ->first();

        if ($existingActive && (int) $existingActive->project_id !== (int) $project->id) {
            throw new InvalidArgumentException('Tiket sudah tergabung dalam proyek aktif lain. Hapus dari proyek sebelumnya terlebih dahulu.');
        }

        if ($existingActive) {
            return $existingActive;
        }

        return DB::transaction(function () use ($project, $ticket, $actor, $columnCode) {
            $board = $project->defaultBoard ?: $project->boards()->first();
            $defaultCode = $columnCode ?: match ($ticket->status) {
                Ticket::STATUS_IN_PROGRESS => 'IN_PROGRESS',
                Ticket::STATUS_IN_REVIEW => 'IN_REVIEW',
                Ticket::STATUS_DONE => 'DONE',
                default => 'TO_DO',
            };
            $column = $board?->columns()->where('code', $defaultCode)->first()
                ?? $board?->columns()->first();

            $maxPos = (int) ProjectTicket::where('project_id', $project->id)
                ->where('project_board_column_id', $column?->id)
                ->where('is_active', true)
                ->max('board_position');

            $link = ProjectTicket::create([
                'project_id' => $project->id,
                'ticket_id' => $ticket->id,
                'project_board_column_id' => $column?->id,
                'board_position' => $maxPos + 1,
                'is_active' => true,
                'added_by' => $actor->id,
                'added_at' => now(),
            ]);

            $this->logActivity($project, $actor, 'TICKET_ADDED', "Tiket {$ticket->ticket_number} ditambahkan ke proyek.", $ticket);

            return $link;
        });
    }

    public function removeTicket(Project $project, Ticket $ticket, User $actor): void
    {
        DB::transaction(function () use ($project, $ticket, $actor) {
            $link = ProjectTicket::where('project_id', $project->id)
                ->where('ticket_id', $ticket->id)
                ->where('is_active', true)
                ->firstOrFail();

            $link->update(['is_active' => false, 'removed_at' => now()]);
            $this->logActivity($project, $actor, 'TICKET_REMOVED', "Tiket {$ticket->ticket_number} dikeluarkan dari proyek.", $ticket);
        });
    }

    public function moveCard(
        Project $project,
        Ticket $ticket,
        ProjectBoardColumn $targetColumn,
        int $newPosition,
        User $actor,
        ?string $blockedReason = null
    ): ProjectTicket {
        if ($targetColumn->code === 'BLOCKED' && blank($blockedReason)) {
            throw new InvalidArgumentException('Alasan kendala wajib diisi saat memindahkan kartu ke kolom BLOCKED.');
        }

        return DB::transaction(function () use ($project, $ticket, $targetColumn, $newPosition, $actor, $blockedReason) {
            $link = ProjectTicket::where('project_id', $project->id)
                ->where('ticket_id', $ticket->id)
                ->where('is_active', true)
                ->with('column')
                ->firstOrFail();

            if ((int) $targetColumn->board->project_id !== (int) $project->id) {
                throw new InvalidArgumentException('Kolom Kanban tidak milik proyek ini.');
            }

            $oldColumnCode = $link->column?->code;

            $link->update([
                'project_board_column_id' => $targetColumn->id,
                'board_position' => max(0, $newPosition),
                'blocked_reason' => $targetColumn->code === 'BLOCKED' ? $blockedReason : null,
            ]);

            // Sync workflow status ONLY for IN_PROGRESS, IN_REVIEW, DONE
            if ($targetColumn->maps_to_ticket_status && $ticket->status !== $targetColumn->maps_to_ticket_status) {
                $fromStatus = $ticket->status;
                $toStatus = $targetColumn->maps_to_ticket_status;
                $updates = ['status' => $toStatus];

                if ($toStatus === Ticket::STATUS_IN_PROGRESS) {
                    $updates['started_at'] = $ticket->started_at ?? now();
                    $updates['first_response_at'] = $ticket->first_response_at ?? now();
                    $updates['review_deadline_at'] = null;
                } elseif ($toStatus === Ticket::STATUS_IN_REVIEW) {
                    $updates['submitted_for_review_at'] = now();
                    $updates['review_deadline_at'] = now()->addHours(24);
                    $updates['progress_percent'] = 100;
                } elseif ($toStatus === Ticket::STATUS_DONE) {
                    $updates['completed_at'] = now();
                    $updates['completion_source'] = 'MANUAL_ADMIN';
                    $updates['review_deadline_at'] = null;
                    $updates['progress_percent'] = 100;
                }

                $ticket->update($updates);
                $this->ticketService->recordHistory($ticket, $fromStatus, $toStatus, 'USER', $actor->name, $actor->id, 'KANBAN', "Dipindahkan dari {$oldColumnCode} ke {$targetColumn->code}.");
            }

            $desc = "Kartu {$ticket->ticket_number} dipindahkan dari {$oldColumnCode} ke {$targetColumn->code}";
            if ($targetColumn->code === 'BLOCKED') {
                $desc .= " (Kendala: {$blockedReason})";
            }
            $this->logActivity($project, $actor, 'CARD_MOVED', $desc, $ticket, [
                'from_column' => $oldColumnCode,
                'to_column' => $targetColumn->code,
                'blocked_reason' => $targetColumn->code === 'BLOCKED' ? $blockedReason : null,
            ]);

            $this->auditService->log('KANBAN_CARD_MOVED', $link, ['column' => $oldColumnCode], ['column' => $targetColumn->code, 'blocked_reason' => $blockedReason], $actor);

            return $link->fresh(['ticket', 'column']);
        });
    }

    public function createProgressSnapshot(Project $project, User $actor, ?string $summary = null): ProjectProgressReport
    {
        $stats = $project->calculateProgress();

        return ProjectProgressReport::create(array_merge($stats, [
            'project_id' => $project->id,
            'generated_by' => $actor->id,
            'summary' => $summary,
            'report_date' => now('Asia/Makassar')->toDateString(),
        ]));
    }

    public function logActivity(Project $project, ?User $user, string $type, string $description, ?Ticket $ticket = null, ?array $metadata = null): ProjectActivity
    {
        return ProjectActivity::create([
            'project_id' => $project->id,
            'ticket_id' => $ticket?->id,
            'user_id' => $user?->id,
            'activity_type' => $type,
            'description' => $description,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }
}
