<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\ActivityDispositionController;
use App\Http\Controllers\DressCodeController;
use App\Http\Controllers\LeaderController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProtocolOfficerController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\UserController;
use App\Models\Activity;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;

Route::get('/version.json', function () {
    return response()
        ->json([
            'version' => config('app.version'),
            'min_version' => config('app.min_client_version'),
            'build' => Vite::manifestHash() ?? 'dev',
        ])
        ->header('Cache-Control', 'no-store, max-age=0');
})->name('app.version');

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    $actionRequiredActivities = Activity::with(['leader', 'dispositions'])
        ->where(function ($q) {
            $q->where('status', 'submitted')
                ->orWhere(function ($q2) {
                    $q2->where('status', 'approved')
                        ->whereNotNull('leader_id')
                        ->whereDoesntHave('dispositions', function ($q3) {
                            $q3->whereColumn('from_leader_id', 'activities.leader_id');
                        });
                });
        })
        ->when(auth()->user()->leader_id, function ($q) {
            $q->where('leader_id', auth()->user()->leader_id);
        })
        ->orderBy('activity_date', 'asc')
        ->orderBy('start_time', 'asc')
        ->get();

    return view('dashboard', compact('actionRequiredActivities'));
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Master Data - Read Only for all auth
    Route::resource('leaders', LeaderController::class)->only(['index', 'show', 'store']);
    Route::resource('locations', LocationController::class)->only(['index', 'show', 'store']);
    Route::resource('organizations', OrganizationController::class)->only(['index', 'show', 'store']);
    Route::resource('protocol-officers', ProtocolOfficerController::class)->parameters([
        'protocol-officers' => 'protocolOfficer',
    ])->only(['index', 'show', 'store']);
    Route::resource('dress-codes', DressCodeController::class)->parameters([
        'dress-codes' => 'dressCode',
    ])->only(['index', 'show', 'store']);

    // Master Data - Write for Admin Only
    Route::middleware(['role:admin'])->group(function () {
        Route::resource('leaders', LeaderController::class)->except(['index', 'show', 'store']);
        Route::resource('locations', LocationController::class)->except(['index', 'show', 'store']);
        Route::resource('organizations', OrganizationController::class)->except(['index', 'show', 'store']);
        Route::resource('protocol-officers', ProtocolOfficerController::class)->parameters([
            'protocol-officers' => 'protocolOfficer',
        ])->except(['index', 'show', 'store']);
        Route::resource('dress-codes', DressCodeController::class)->parameters([
            'dress-codes' => 'dressCode',
        ])->except(['index', 'show', 'store']);

        // User & Role Management
        Route::resource('users', UserController::class);
        Route::patch('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::get('sessions', [SessionController::class, 'index'])->name('sessions.index');
        Route::delete('users/{user}/sessions', [SessionController::class, 'destroy'])->name('users.sessions.destroy');
        Route::resource('roles', RoleController::class);
        Route::resource('permissions', PermissionController::class);
    });

    Route::get('activities/export-pdf', [ActivityController::class, 'exportPdf'])->name('activities.export-pdf');
    Route::get('activities/export-pdf-table', [ActivityController::class, 'exportPdfTable'])->name('activities.export-pdf-table');
    Route::get('activities/export-whatsapp', [ActivityController::class, 'exportWhatsapp'])->name('activities.export-whatsapp');
    Route::get('activities/export-csv', [ActivityController::class, 'exportCsv'])->name('activities.export-csv');
    Route::resource('activities', ActivityController::class);
    Route::patch('activities/{activity}/status', [ActivityController::class, 'updateStatus'])->name('activities.update-status');
    Route::post('activities/{activity}/disposition', [ActivityDispositionController::class, 'store'])->name('activities.disposition');
});

require __DIR__.'/auth.php';
