<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\OrganizationController;
use App\Http\Controllers\Admin\PerformanceController;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Executive\DashboardController as ExecutiveDashboardController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\Technician\TaskController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::get('/', [PublicController::class, 'landing'])->name('landing');
Route::get('/submit-ticket', [PublicController::class, 'createTicket'])->name('public.tickets.create');
Route::post('/submit-ticket', [PublicController::class, 'storeTicket'])->middleware('throttle:10,1')->name('public.tickets.store');
Route::get('/track', [PublicController::class, 'trackForm'])->name('public.track');
Route::post('/track', [PublicController::class, 'trackLookup'])->middleware('throttle:20,1')->name('public.track.lookup');
Route::get('/track/{token}', [PublicController::class, 'trackByToken'])->name('public.track.token');
Route::post('/track/{token}/approve', [PublicController::class, 'approveTicket'])->name('public.track.approve');
Route::post('/track/{token}/object', [PublicController::class, 'objectTicket'])->name('public.track.object');
Route::post('/track/{token}/rating', [PublicController::class, 'submitRating'])->name('public.track.rating');
Route::get('/track/{token}/attachments/{attachment}', [PublicController::class, 'publicAttachment'])->name('public.track.attachment');

// Authentication
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Authorized private attachment download
Route::get('/attachments/{attachment}', [AttachmentController::class, 'show'])
    ->middleware('auth')
    ->name('attachments.show');

// Admin / Operations portal
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:super_admin,org_admin,dispatcher,pic'])
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::post('/notifications/read-all', [AdminDashboardController::class, 'markNotificationsRead'])->name('notifications.read');

        // Tickets
        Route::get('/tickets', [AdminDashboardController::class, 'tickets'])->name('tickets.index');
        Route::get('/tickets/{ticket}', [AdminDashboardController::class, 'showTicket'])->name('tickets.show');
        Route::post('/tickets/{ticket}/verify', [AdminDashboardController::class, 'verifyTicket'])->name('tickets.verify');
        Route::post('/tickets/{ticket}/reject', [AdminDashboardController::class, 'rejectTicket'])->name('tickets.reject');
        Route::post('/tickets/{ticket}/assign', [AdminDashboardController::class, 'assignTicket'])->name('tickets.assign');
        Route::post('/tickets/{ticket}/approve', [AdminDashboardController::class, 'approveTicket'])->name('tickets.approve');
        Route::post('/tickets/{ticket}/comments', [AdminDashboardController::class, 'commentTicket'])->name('tickets.comments.store');

        // Organizations & Users
        Route::get('/organizations', [OrganizationController::class, 'index'])->name('organizations.index');
        Route::post('/organizations', [OrganizationController::class, 'store'])->name('organizations.store');
        Route::get('/organizations/{organization}', [OrganizationController::class, 'show'])->name('organizations.show');
        Route::post('/organizations/{organization}/units', [OrganizationController::class, 'storeUnit'])->name('organizations.units.store');
        Route::get('/users', [OrganizationController::class, 'users'])->name('users.index');
        Route::post('/users', [OrganizationController::class, 'storeUser'])->name('users.store');

        // Project Management & Kanban
        Route::prefix('project-management')->name('projects.')->group(function () {
            Route::get('/', [ProjectController::class, 'index'])->name('index');
            Route::get('/create', [ProjectController::class, 'create'])->name('create');
            Route::post('/', [ProjectController::class, 'store'])->name('store');
            Route::get('/{project}', [ProjectController::class, 'show'])->name('show');
            Route::get('/{project}/board', [ProjectController::class, 'board'])->name('board');
            Route::post('/{project}/board/move', [ProjectController::class, 'moveCard'])->name('board.move');
            Route::post('/{project}/tickets', [ProjectController::class, 'addTicket'])->name('tickets.add');
            Route::delete('/{project}/tickets/{ticket}', [ProjectController::class, 'removeTicket'])->name('tickets.remove');
            Route::post('/{project}/members', [ProjectController::class, 'addMember'])->name('members.add');
            Route::get('/{project}/reports', [ProjectController::class, 'reports'])->name('reports');
            Route::get('/{project}/reports/export-csv', [ProjectController::class, 'exportReportCsv'])->name('reports.csv');
        });

        // KPI & Service Performance
        Route::prefix('performance')->name('performance.')->group(function () {
            Route::get('/', [PerformanceController::class, 'index'])->name('index');
            Route::get('/organizations', [PerformanceController::class, 'organizations'])->name('organizations');
            Route::get('/technicians', [PerformanceController::class, 'technicians'])->name('technicians');
            Route::get('/projects', [PerformanceController::class, 'projects'])->name('projects');
            Route::get('/reports', [PerformanceController::class, 'reports'])->name('reports');
            Route::get('/reports/export-csv', [PerformanceController::class, 'exportCsv'])->name('reports.csv');
        });
    });

// Technician portal
Route::prefix('technician')
    ->name('technician.')
    ->middleware(['auth', 'role:super_admin,org_admin,dispatcher,pic,technician'])
    ->group(function () {
        Route::get('/dashboard', [TaskController::class, 'dashboard'])->name('dashboard');
        Route::get('/tasks/{ticket}', [TaskController::class, 'show'])->name('tasks.show');
        Route::post('/tasks/{ticket}/start', [TaskController::class, 'start'])->name('tasks.start');
        Route::post('/tasks/{ticket}/progress', [TaskController::class, 'updateProgress'])->name('tasks.progress');
        Route::post('/tasks/{ticket}/attachments', [TaskController::class, 'uploadAttachment'])->name('tasks.attachments');
        Route::post('/tasks/{ticket}/submit-review', [TaskController::class, 'submitReview'])->name('tasks.submit-review');
    });

// Executive read-only dashboard
Route::prefix('executive')
    ->name('executive.')
    ->middleware(['auth', 'role:super_admin,org_admin,executive'])
    ->group(function () {
        Route::get('/dashboard', [ExecutiveDashboardController::class, 'index'])->name('dashboard');
    });
