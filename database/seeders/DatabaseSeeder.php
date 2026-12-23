<?php

namespace Database\Seeders;

use App\Models\CustomerRating;
use App\Models\Organization;
use App\Models\OrganizationUnit;
use App\Models\PerformanceMetric;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SlaCalendar;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\TicketServiceType;
use App\Models\User;
use App\Services\ProjectService;
use App\Services\SlaService;
use App\Services\TicketService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Roles & Permissions
        $rolesData = [
            ['slug' => Role::SUPER_ADMIN, 'name' => 'Super Admin', 'scope' => 'GLOBAL', 'description' => 'Mengelola seluruh platform NEXUS'],
            ['slug' => Role::ORG_ADMIN, 'name' => 'Organization Admin', 'scope' => 'ORGANIZATION', 'description' => 'Mengelola organisasi sendiri'],
            ['slug' => Role::DISPATCHER, 'name' => 'Dispatcher / Operator', 'scope' => 'ORGANIZATION', 'description' => 'Verifikasi dan assignment tiket'],
            ['slug' => Role::PIC, 'name' => 'PIC / Coordinator', 'scope' => 'ORGANIZATION', 'description' => 'Koordinasi proyek dan pengawasan petugas'],
            ['slug' => Role::TECHNICIAN, 'name' => 'Technician / Staff', 'scope' => 'ORGANIZATION', 'description' => 'Pelaksana tugas dan dokumentasi'],
            ['slug' => Role::EXECUTIVE, 'name' => 'Executive / Leadership', 'scope' => 'ORGANIZATION', 'description' => 'Monitoring KPI dan proyek (read-only)'],
        ];

        $roles = [];
        foreach ($rolesData as $rd) {
            $roles[$rd['slug']] = Role::firstOrCreate(['slug' => $rd['slug']], $rd);
        }

        $permissions = [
            ['slug' => 'tickets.manage', 'name' => 'Manage Tickets', 'module' => 'tickets'],
            ['slug' => 'tickets.work', 'name' => 'Work Tickets', 'module' => 'tickets'],
            ['slug' => 'projects.manage', 'name' => 'Manage Projects', 'module' => 'projects'],
            ['slug' => 'organizations.manage', 'name' => 'Manage Organizations', 'module' => 'organizations'],
            ['slug' => 'performance.view', 'name' => 'View KPI & Performance', 'module' => 'performance'],
        ];
        foreach ($permissions as $pd) {
            Permission::firstOrCreate(['slug' => $pd['slug']], $pd);
        }

        // 2. Service Types & Categories
        $incidentType = TicketServiceType::firstOrCreate(
            ['code' => 'INCIDENT'],
            ['name' => 'Incident / Gangguan', 'description' => 'Laporan gangguan teknis, fasilitas, atau layanan.']
        );
        $requestType = TicketServiceType::firstOrCreate(
            ['code' => 'SERVICE_REQUEST'],
            ['name' => 'Service Request / Tiket Layanan', 'description' => 'Permintaan akses, instalasi, atau layanan baru.']
        );

        $categories = [
            ['code' => 'NET', 'name' => 'Jaringan & Internet', 'ticket_service_type_id' => $incidentType->id, 'default_priority' => 'HIGH'],
            ['code' => 'HW', 'name' => 'Perangkat Keras / PC', 'ticket_service_type_id' => $incidentType->id, 'default_priority' => 'MEDIUM'],
            ['code' => 'APP', 'name' => 'Aplikasi & Sistem Informasi', 'ticket_service_type_id' => $incidentType->id, 'default_priority' => 'HIGH'],
            ['code' => 'ACC', 'name' => 'Akses Akun & Hak Pengguna', 'ticket_service_type_id' => $requestType->id, 'default_priority' => 'MEDIUM'],
            ['code' => 'FAC', 'name' => 'Sarana & Prasarana', 'ticket_service_type_id' => $incidentType->id, 'default_priority' => 'LOW'],
            ['code' => 'REQ', 'name' => 'Permintaan Instalasi Baru', 'ticket_service_type_id' => $requestType->id, 'default_priority' => 'LOW'],
        ];
        $catModels = [];
        foreach ($categories as $c) {
            $catModels[$c['code']] = TicketCategory::firstOrCreate(['code' => $c['code'], 'organization_id' => null], $c);
        }

        // 3. Organizations & Units
        $orgEnterprise = Organization::firstOrCreate(
            ['code' => 'NXS-ENT'],
            [
                'name' => 'PT Nusantara Digital Enterprise',
                'type' => 'ENTERPRISE',
                'address' => 'Jl. Sudirman No. 45, Makassar',
                'phone' => '0411-5550101',
                'email' => 'helpdesk@nusantara-digital.test',
                'status' => 'ACTIVE',
                'timezone' => 'Asia/Makassar',
            ]
        );
        $orgGov = Organization::firstOrCreate(
            ['code' => 'PEMKOT-MKS'],
            [
                'name' => 'Pemerintah Kota Makassar — Diskominfo',
                'type' => 'REGENCY_CITY_GOVERNMENT',
                'address' => 'Jl. Ahmad Yani No. 2, Makassar',
                'phone' => '0411-5550202',
                'email' => 'layanan@makassar-gov.test',
                'status' => 'ACTIVE',
                'timezone' => 'Asia/Makassar',
            ]
        );
        $orgUniv = Organization::firstOrCreate(
            ['code' => 'UNV-TIMUR'],
            [
                'name' => 'Universitas Teknologi Timur',
                'type' => 'UNIVERSITY',
                'address' => 'Jl. Perintis Kemerdekaan KM 10',
                'phone' => '0411-5550303',
                'email' => 'it@utt.test',
                'status' => 'ACTIVE',
                'timezone' => 'Asia/Makassar',
            ]
        );

        $unitInfra = OrganizationUnit::firstOrCreate(['organization_id' => $orgEnterprise->id, 'code' => 'INFRA'], ['name' => 'IT Infrastructure', 'unit_type' => 'DEPARTMENT']);
        $unitApp = OrganizationUnit::firstOrCreate(['organization_id' => $orgEnterprise->id, 'code' => 'APPS'], ['name' => 'Application Support', 'unit_type' => 'DIVISION']);
        $unitGovNet = OrganizationUnit::firstOrCreate(['organization_id' => $orgGov->id, 'code' => 'NOC'], ['name' => 'Network Operation Center', 'unit_type' => 'UNIT']);
        $unitUnivIt = OrganizationUnit::firstOrCreate(['organization_id' => $orgUniv->id, 'code' => 'PUSKOM'], ['name' => 'Pusat Komputer', 'unit_type' => 'UNIT']);

        // 4. SLA Calendar & Policies
        $calendar = SlaCalendar::firstOrCreate(
            ['name' => 'Jam Kerja Standar WITA', 'organization_id' => null],
            [
                'timezone' => 'Asia/Makassar',
                'work_days' => [1, 2, 3, 4, 5],
                'work_start_time' => '08:00',
                'work_end_time' => '17:00',
                'holidays' => ['2026-01-01', '2026-08-17', '2026-12-25'],
                'is_default' => true,
            ]
        );

        foreach ([
            ['priority' => 'CRITICAL', 'name' => 'SLA Critical', 'response' => 15, 'resolution' => 120],
            ['priority' => 'HIGH', 'name' => 'SLA High', 'response' => 30, 'resolution' => 240],
            ['priority' => 'MEDIUM', 'name' => 'SLA Medium', 'response' => 60, 'resolution' => 480],
            ['priority' => 'LOW', 'name' => 'SLA Low', 'response' => 120, 'resolution' => 1440],
        ] as $sp) {
            SlaPolicy::firstOrCreate(
                ['organization_id' => null, 'priority' => $sp['priority'], 'ticket_type' => null],
                [
                    'sla_calendar_id' => $calendar->id,
                    'name' => $sp['name'],
                    'response_target_minutes' => $sp['response'],
                    'resolution_target_minutes' => $sp['resolution'],
                    'use_business_hours' => false,
                    'is_active' => true,
                ]
            );
        }

        // KPI metric definitions
        foreach ([
            ['code' => 'COMPLETION_RATE', 'name' => 'Completion Rate', 'entity_type' => 'ORGANIZATION', 'formula_description' => 'Completed Tickets / Eligible Tickets x 100%', 'unit' => 'PERCENT'],
            ['code' => 'SLA_COMPLIANCE', 'name' => 'SLA Compliance', 'entity_type' => 'SLA', 'formula_description' => 'Tickets Meeting SLA / Tickets With Matured SLA x 100%', 'unit' => 'PERCENT'],
            ['code' => 'REOPEN_RATE', 'name' => 'Reopen Rate', 'entity_type' => 'ORGANIZATION', 'formula_description' => 'Reopened Tickets / Previously Completed x 100%', 'unit' => 'PERCENT'],
            ['code' => 'CSAT', 'name' => 'Customer Satisfaction', 'entity_type' => 'ORGANIZATION', 'formula_description' => 'Average Valid Ratings (1-5)', 'unit' => 'SCORE'],
        ] as $pm) {
            PerformanceMetric::firstOrCreate(['code' => $pm['code']], $pm);
        }

        // 5. Development Demo Users (only when not production)
        if (app()->environment('production')) {
            return;
        }

        $demoPass = Hash::make('Nexus123!');

        $createUser = function (string $name, string $email, Role $role, ?Organization $org = null, ?OrganizationUnit $unit = null, ?string $jobTitle = null) use ($demoPass): User {
            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => $demoPass,
                    'job_title' => $jobTitle,
                    'is_active' => true,
                    'default_organization_id' => $org?->id,
                ]
            );

            if ($org) {
                $user->organizations()->syncWithoutDetaching([
                    $org->id => ['organization_unit_id' => $unit?->id, 'is_primary' => true, 'joined_at' => now()],
                ]);
            }

            if (! $user->roles()->where('roles.id', $role->id)->exists()) {
                $user->roles()->attach($role->id, ['organization_id' => $role->slug === Role::SUPER_ADMIN ? null : $org?->id]);
            }

            return $user;
        };

        $superAdmin = $createUser('Super Admin NEXUS', 'superadmin@nexus.test', $roles[Role::SUPER_ADMIN], $orgEnterprise, null, 'Platform Administrator');
        $orgAdmin = $createUser('Admin Nusantara', 'admin@nexus.test', $roles[Role::ORG_ADMIN], $orgEnterprise, $unitInfra, 'IT Manager');
        $dispatcher = $createUser('Dispatcher Operasional', 'dispatcher@nexus.test', $roles[Role::DISPATCHER], $orgEnterprise, $unitInfra, 'Service Desk Operator');
        $pic = $createUser('Andi Pratama (PIC)', 'pic@nexus.test', $roles[Role::PIC], $orgEnterprise, $unitInfra, 'Project Coordinator');
        $tech1 = $createUser('Budi Santoso', 'tech@nexus.test', $roles[Role::TECHNICIAN], $orgEnterprise, $unitInfra, 'Network Engineer');
        $tech2 = $createUser('Citra Lestari', 'tech2@nexus.test', $roles[Role::TECHNICIAN], $orgEnterprise, $unitApp, 'Application Support');
        $executive = $createUser('Direktur Operasional', 'executive@nexus.test', $roles[Role::EXECUTIVE], $orgEnterprise, null, 'VP Operations');

        $govAdmin = $createUser('Admin Diskominfo', 'admin.gov@nexus.test', $roles[Role::ORG_ADMIN], $orgGov, $unitGovNet, 'Kabid E-Gov');
        $govTech = $createUser('Rahmat Hidayat', 'tech.gov@nexus.test', $roles[Role::TECHNICIAN], $orgGov, $unitGovNet, 'NOC Technician');

        // 6. Demo Tickets & Projects (skip if tickets already seeded)
        if (Ticket::exists()) {
            return;
        }

        $ticketService = app(TicketService::class);
        $projectService = app(ProjectService::class);
        $slaService = app(SlaService::class);

        $samples = [
            ['org' => $orgEnterprise, 'unit' => $unitInfra, 'type' => 'INCIDENT', 'priority' => 'CRITICAL', 'cat' => 'NET', 'title' => 'Core Switch Lantai 3 Tidak Merespons', 'loc' => 'Gedung Utama Lt. 3', 'tech' => $tech1, 'pic' => $pic, 'action' => 'DONE', 'rating' => 5],
            ['org' => $orgEnterprise, 'unit' => $unitInfra, 'type' => 'INCIDENT', 'priority' => 'HIGH', 'cat' => 'NET', 'title' => 'Wi-Fi Ruang Rapat Direksi Terputus', 'loc' => 'Gedung Utama Lt. 5', 'tech' => $tech1, 'pic' => $pic, 'action' => 'IN_PROGRESS', 'rating' => null],
            ['org' => $orgEnterprise, 'unit' => $unitApp, 'type' => 'SERVICE_REQUEST', 'priority' => 'MEDIUM', 'cat' => 'ACC', 'title' => 'Pembuatan Akun VPN Tim Audit', 'loc' => 'Gedung B Lt. 2', 'tech' => $tech2, 'pic' => $pic, 'action' => 'IN_REVIEW', 'rating' => null],
            ['org' => $orgEnterprise, 'unit' => $unitApp, 'type' => 'INCIDENT', 'priority' => 'MEDIUM', 'cat' => 'APP', 'title' => 'Error Ekspor Laporan Bulanan ERP', 'loc' => 'Divisi Keuangan', 'tech' => $tech2, 'pic' => $pic, 'action' => 'DONE', 'rating' => 4],
            ['org' => $orgEnterprise, 'unit' => $unitInfra, 'type' => 'SERVICE_REQUEST', 'priority' => 'LOW', 'cat' => 'REQ', 'title' => 'Instalasi Monitor Tambahan Workstation', 'loc' => 'Ruang Analis 2', 'tech' => null, 'pic' => null, 'action' => 'OPEN', 'rating' => null],
            ['org' => $orgGov, 'unit' => $unitGovNet, 'type' => 'INCIDENT', 'priority' => 'HIGH', 'cat' => 'NET', 'title' => 'Gangguan Link Fiber Kantor Kecamatan', 'loc' => 'Kec. Panakkukang', 'tech' => $govTech, 'pic' => null, 'action' => 'IN_PROGRESS', 'rating' => null],
            ['org' => $orgUniv, 'unit' => $unitUnivIt, 'type' => 'INCIDENT', 'priority' => 'MEDIUM', 'cat' => 'APP', 'title' => 'Portal KRS Lambat Saat Jam Sibuk', 'loc' => 'Data Center Kampus', 'tech' => null, 'pic' => null, 'action' => 'OPEN', 'rating' => null],
        ];

        $entTickets = [];
        foreach ($samples as $idx => $s) {
            $res = $ticketService->submitPublicTicket([
                'organization_id' => $s['org']->id,
                'organization_unit_id' => $s['unit']->id,
                'type' => $s['type'],
                'ticket_category_id' => $catModels[$s['cat']]->id,
                'priority' => $s['priority'],
                'reporter_name' => 'Pelapor Demo ' . ($idx + 1),
                'reporter_phone' => '0812345678' . $idx,
                'reporter_email' => 'pelapor' . ($idx + 1) . '@demo.test',
                'title' => $s['title'],
                'description' => 'Laporan simulasi untuk pengujian workflow end-to-end NEXUS: ' . $s['title'],
                'location' => $s['loc'],
            ]);

            $ticket = $res['ticket'];
            if ($s['tech']) {
                $ticketService->verify($ticket, $orgAdmin, $s['priority'], $catModels[$s['cat']]->id, 'Diverifikasi otomatis oleh seeder.');
                $ticketService->assign($ticket, $dispatcher, [
                    'organization_unit_id' => $s['unit']->id,
                    'pic_id' => $s['pic']?->id,
                    'technician_id' => $s['tech']->id,
                    'work_instructions' => 'Lakukan pemeriksaan dan dokumentasikan Before/During/After.',
                ]);

                if ($s['action'] === 'IN_PROGRESS') {
                    $ticketService->startWork($ticket, $s['tech']);
                    $ticketService->updateProgress($ticket, $s['tech'], 50, 'Investigasi dan perbaikan awal sedang berlangsung.');
                } elseif ($s['action'] === 'IN_REVIEW') {
                    $ticketService->startWork($ticket, $s['tech']);
                    $ticketService->submitForReview($ticket, $s['tech'], 'Pekerjaan selesai, mohon verifikasi pelapor.');
                } elseif ($s['action'] === 'DONE') {
                    $ticketService->startWork($ticket, $s['tech']);
                    $ticketService->submitForReview($ticket, $s['tech'], 'Perbaikan selesai dan layanan normal kembali.');
                    $ticketService->approveCompletion($ticket, 'REPORTER', null, 'Sudah berjalan normal, terima kasih.');
                    $slaService->evaluate($ticket);
                    if ($s['rating']) {
                        CustomerRating::create([
                            'ticket_id' => $ticket->id,
                            'organization_id' => $ticket->organization_id,
                            'overall_rating' => $s['rating'],
                            'service_quality_rating' => $s['rating'],
                            'work_quality_rating' => $s['rating'],
                            'feedback' => 'Penanganan cepat dan profesional.',
                            'submitted_at' => now(),
                            'is_valid' => true,
                        ]);
                    }
                }
            }

            if ($s['org']->id === $orgEnterprise->id) {
                $entTickets[] = $ticket->fresh();
            }
        }

        // Demo Project + Kanban Board
        $project = $projectService->createProject([
            'organization_id' => $orgEnterprise->id,
            'organization_unit_id' => $unitInfra->id,
            'pic_id' => $pic->id,
            'code' => 'PRJ-INFRA-26',
            'name' => 'Stabilisasi Jaringan & Aplikasi Q4',
            'description' => 'Program peningkatan keandalan switch inti, Wi-Fi ruang rapat, dan performa ERP.',
            'priority' => 'HIGH',
            'status' => 'ACTIVE',
            'start_date' => now()->subDays(10)->toDateString(),
            'target_completion_date' => now()->addDays(20)->toDateString(),
        ], $orgAdmin);

        foreach ($entTickets as $t) {
            $projectService->addTicket($project, $t, $orgAdmin);
        }

        // Also seed a Gov project so multi-org executive view is rich
        $projectService->createProject([
            'organization_id' => $orgGov->id,
            'organization_unit_id' => $unitGovNet->id,
            'code' => 'PRJ-MKS-FO',
            'name' => 'Integrasi Fiber Optik Kecamatan',
            'description' => 'Peningkatan konektivitas antar kantor kecamatan.',
            'priority' => 'HIGH',
            'status' => 'ACTIVE',
            'start_date' => now()->subDays(5)->toDateString(),
            'target_completion_date' => now()->addDays(30)->toDateString(),
        ], $govAdmin);
    }
}
