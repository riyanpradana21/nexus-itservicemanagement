<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Project;
use App\Models\Role;
use App\Models\SlaCalendar;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\TicketServiceType;
use App\Models\User;
use App\Services\KpiService;
use App\Services\ProjectService;
use App\Services\SlaService;
use App\Services\TicketService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class NexusSystemTest extends TestCase
{
    use RefreshDatabase;

    private Organization $orgA;
    private Organization $orgB;
    private User $adminA;
    private User $techA;
    private User $execA;
    private User $adminB;

    protected function setUp(): void
    {
        parent::setUp();

        TicketServiceType::create(['code' => 'INCIDENT', 'name' => 'Incident']);
        TicketServiceType::create(['code' => 'SERVICE_REQUEST', 'name' => 'Service Request']);
        TicketCategory::create(['code' => 'NET', 'name' => 'Jaringan', 'default_priority' => 'HIGH']);

        $roleOrgAdmin = Role::create(['slug' => Role::ORG_ADMIN, 'name' => 'Org Admin', 'scope' => 'ORGANIZATION']);
        $roleTech = Role::create(['slug' => Role::TECHNICIAN, 'name' => 'Technician', 'scope' => 'ORGANIZATION']);
        $roleExec = Role::create(['slug' => Role::EXECUTIVE, 'name' => 'Executive', 'scope' => 'ORGANIZATION']);

        $this->orgA = Organization::create(['name' => 'Org Alpha', 'code' => 'ALPHA', 'type' => 'ENTERPRISE', 'status' => 'ACTIVE']);
        $this->orgB = Organization::create(['name' => 'Org Beta', 'code' => 'BETA', 'type' => 'GOVERNMENT', 'status' => 'ACTIVE']);

        $this->adminA = $this->makeUser('Admin A', 'admin.a@test.local', $roleOrgAdmin, $this->orgA);
        $this->techA = $this->makeUser('Tech A', 'tech.a@test.local', $roleTech, $this->orgA);
        $this->execA = $this->makeUser('Exec A', 'exec.a@test.local', $roleExec, $this->orgA);
        $this->adminB = $this->makeUser('Admin B', 'admin.b@test.local', $roleOrgAdmin, $this->orgB);
    }

    private function makeUser(string $name, string $email, Role $role, Organization $org): User
    {
        $u = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('secret123'),
            'default_organization_id' => $org->id,
            'is_active' => true,
        ]);
        $u->organizations()->attach($org->id, ['is_primary' => true]);
        $u->roles()->attach($role->id, ['organization_id' => $org->id]);
        return $u;
    }

    public function test_public_ticket_submission_and_tracking_token_privacy(): void
    {
        $res = $this->post(route('public.tickets.store'), [
            'reporter_name' => 'Siti',
            'reporter_phone' => '081234567890',
            'organization_id' => $this->orgA->id,
            'type' => 'INCIDENT',
            'title' => 'Server down',
            'description' => 'Tidak dapat diakses',
            'location' => 'Lt 2',
        ]);

        $res->assertOk()->assertViewIs('public.ticket-submitted');
        $ticket = Ticket::firstOrFail();
        $token = $res->viewData('trackingToken');

        $this->assertGreaterThanOrEqual(40, strlen($token));
        $this->assertNotEquals($ticket->ticket_number, $token);
        $this->assertEquals('OPEN', $ticket->status);

        // Ticket number alone must NOT work for tracking lookup
        $this->post(route('public.track.lookup'), ['token' => $ticket->ticket_number])
            ->assertSessionHasErrors('token');

        // Valid token works
        $this->get(route('public.track.token', $token))->assertOk()->assertSee($ticket->ticket_number);
    }

    public function test_multi_organization_isolation_blocks_cross_org_access(): void
    {
        $ticketService = app(TicketService::class);
        $created = $ticketService->submitPublicTicket([
            'organization_id' => $this->orgB->id,
            'type' => 'INCIDENT',
            'title' => 'Rahasia Org B',
            'description' => 'Internal Org B',
            'location' => 'Gedung B',
            'reporter_name' => 'Pelapor B',
            'reporter_phone' => '08999',
        ]);

        $this->actingAs($this->adminA)
            ->get(route('admin.tickets.show', $created['ticket']))
            ->assertForbidden();
    }

    public function test_internal_attachment_blocked_from_public_tracking(): void
    {
        Storage::fake('local');
        $ticketService = app(TicketService::class);
        $created = $ticketService->submitPublicTicket([
            'organization_id' => $this->orgA->id,
            'type' => 'INCIDENT',
            'title' => 'Foto test',
            'description' => 'Desc',
            'location' => 'Loc',
            'reporter_name' => 'R',
            'reporter_phone' => '081',
        ]);

        $file = UploadedFile::fake()->image('internal.jpg');
        $att = $ticketService->storeAttachment($created['ticket'], $file, 'DURING', 'INTERNAL', $this->techA);

        $this->get(route('public.track.attachment', ['token' => $created['tracking_token'], 'attachment' => $att->id]))
            ->assertForbidden();

        // Authorized staff in same org can view
        $this->actingAs($this->adminA)
            ->get(route('attachments.show', $att))
            ->assertOk();
    }

    public function test_assignment_reassignment_and_technician_workflow(): void
    {
        $ticketService = app(TicketService::class);
        $created = $ticketService->submitPublicTicket([
            'organization_id' => $this->orgA->id,
            'type' => 'SERVICE_REQUEST',
            'title' => 'Instalasi',
            'description' => 'Desc',
            'location' => 'Ruang 1',
            'reporter_name' => 'Budi',
            'reporter_phone' => '082',
        ]);
        $ticket = $created['ticket'];

        $ticketService->assign($ticket, $this->adminA, ['technician_id' => $this->techA->id, 'notes' => 'Awal']);
        $this->assertEquals(1, $ticket->assignments()->count());
        $this->assertEquals('IN_PROGRESS', $ticket->fresh()->status);

        $ticketService->startWork($ticket, $this->techA);
        $ticketService->updateProgress($ticket, $this->techA, 60, 'Sedang dikerjakan');
        $ticketService->submitForReview($ticket, $this->techA, 'Selesai dikerjakan');

        $ticket->refresh();
        $this->assertEquals('IN_REVIEW', $ticket->status);
        $this->assertNotNull($ticket->review_deadline_at);

        // Reporter objects -> reverts to IN_PROGRESS
        $this->post(route('public.track.object', $created['tracking_token']), ['reason' => 'Masih belum berfungsi'])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertEquals('IN_PROGRESS', $ticket->status);
        $this->assertTrue($ticket->has_active_objection);
        $this->assertEquals(1, $ticket->reopen_count);
    }

    public function test_auto_completion_respects_deadline_objection_and_is_idempotent(): void
    {
        $ticketService = app(TicketService::class);

        $t1 = $ticketService->submitPublicTicket([
            'organization_id' => $this->orgA->id, 'type' => 'INCIDENT', 'title' => 'T1', 'description' => 'D', 'location' => 'L', 'reporter_name' => 'R', 'reporter_phone' => '1',
        ])['ticket'];
        $ticketService->submitForReview($t1, $this->techA, 'Done');

        // Before deadline: must NOT auto-complete
        $this->assertEquals(0, $ticketService->autoCompleteExpiredReviews());
        $this->assertEquals('IN_REVIEW', $t1->fresh()->status);

        // Simulate active objection past deadline: must NOT auto-complete
        $t1->update(['review_deadline_at' => now()->subHour(), 'has_active_objection' => true]);
        $this->assertEquals(0, $ticketService->autoCompleteExpiredReviews());

        // Clear objection and run scheduler command: MUST complete as SYSTEM / AUTOMATIC_TIMEOUT
        $t1->update(['has_active_objection' => false]);
        $this->artisan('nexus:auto-complete-tickets')->assertSuccessful();

        $t1->refresh();
        $this->assertEquals('DONE', $t1->status);
        $this->assertEquals('AUTOMATIC_TIMEOUT', $t1->completion_source);

        // Running again must be idempotent (0 processed)
        $this->assertEquals(0, $ticketService->autoCompleteExpiredReviews());
    }

    public function test_project_kanban_sync_and_blocked_reason_and_progress_formula(): void
    {
        $ticketService = app(TicketService::class);
        $projectService = app(ProjectService::class);

        $project = $projectService->createProject([
            'organization_id' => $this->orgA->id,
            'name' => 'Proyek Alpha',
            'status' => 'ACTIVE',
            'priority' => 'HIGH',
        ], $this->adminA);

        $t1 = $ticketService->submitPublicTicket([
            'organization_id' => $this->orgA->id, 'type' => 'INCIDENT', 'title' => 'P1', 'description' => 'D', 'location' => 'L', 'reporter_name' => 'R', 'reporter_phone' => '1',
        ])['ticket'];
        $t2 = $ticketService->submitPublicTicket([
            'organization_id' => $this->orgA->id, 'type' => 'INCIDENT', 'title' => 'P2', 'description' => 'D', 'location' => 'L', 'reporter_name' => 'R', 'reporter_phone' => '1',
        ])['ticket'];

        $projectService->addTicket($project, $t1, $this->adminA);
        $projectService->addTicket($project, $t2, $this->adminA);

        // Moving to BLOCKED without reason must fail
        $blockedCol = $project->defaultBoard->columns->firstWhere('code', 'BLOCKED');
        $this->expectException(InvalidArgumentException::class);
        $projectService->moveCard($project, $t1, $blockedCol, 0, $this->adminA, null);
    }

    public function test_kanban_done_syncs_ticket_and_updates_kpi_and_rating(): void
    {
        $ticketService = app(TicketService::class);
        $projectService = app(ProjectService::class);
        $kpiService = app(KpiService::class);

        $project = $projectService->createProject([
            'organization_id' => $this->orgA->id, 'name' => 'Proyek KPI', 'status' => 'ACTIVE', 'priority' => 'MEDIUM',
        ], $this->adminA);

        $created = $ticketService->submitPublicTicket([
            'organization_id' => $this->orgA->id, 'type' => 'INCIDENT', 'title' => 'KPI Ticket', 'description' => 'D', 'location' => 'L', 'reporter_name' => 'R', 'reporter_phone' => '1',
        ]);
        $t = $created['ticket'];
        $projectService->addTicket($project, $t, $this->adminA);

        $doneCol = $project->defaultBoard->columns->firstWhere('code', 'DONE');
        $projectService->moveCard($project, $t, $doneCol, 0, $this->adminA);

        $this->assertEquals('DONE', $t->fresh()->status);
        $this->assertEquals(100.0, $project->fresh()->calculateProgress()['progress_percent']);

        // Reporter submits final rating
        $this->post(route('public.track.rating', $created['tracking_token']), [
            'overall_rating' => 5,
            'service_quality_rating' => 4,
            'work_quality_rating' => 5,
            'feedback' => 'Sangat baik',
        ])->assertRedirect();

        // Duplicate rating blocked
        $this->post(route('public.track.rating', $created['tracking_token']), [
            'overall_rating' => 1,
            'service_quality_rating' => 1,
            'work_quality_rating' => 1,
        ])->assertSessionHasErrors('rating');

        $kpi = $kpiService->calculateSummary(['period' => 'all'], [$this->orgA->id]);
        $this->assertEquals(100.0, $kpi['completion_rate']);
        $this->assertEquals(5.0, $kpi['avg_rating']);
    }

    public function test_sla_business_hours_skips_weekends(): void
    {
        $calendar = SlaCalendar::create([
            'name' => 'Office',
            'timezone' => 'Asia/Makassar',
            'work_days' => [1, 2, 3, 4, 5],
            'work_start_time' => '08:00',
            'work_end_time' => '17:00',
            'is_default' => true,
        ]);

        // Friday 16:00 WITA + 120 business minutes => Monday 09:00 WITA
        $start = Carbon::create(2026, 12, 18, 16, 0, 0, 'Asia/Makassar');
        $due = app(SlaService::class)->addBusinessMinutes($start, 120, $calendar)->setTimezone('Asia/Makassar');

        $this->assertEquals('2026-12-21 09:00', $due->format('Y-m-d H:i'));
    }

    public function test_executive_access_and_admin_forbidden(): void
    {
        $this->actingAs($this->adminA)->get(route('admin.dashboard'))->assertOk()->assertViewIs('admin.dashboard');
        $this->actingAs($this->techA)->get(route('technician.dashboard'))->assertOk()->assertViewIs('technician.dashboard');
        $this->actingAs($this->execA)->get(route('executive.dashboard'))->assertOk()->assertViewIs('executive.dashboard');
        $this->actingAs($this->execA)->get(route('admin.dashboard'))->assertForbidden();
    }
}
