<?php

declare(strict_types=1);

use App\Http\Controllers\AlertController;
use App\Http\Controllers\Auth\AdminAccountController;
use App\Http\Controllers\Auth\AdminInvitationController;
use App\Http\Controllers\Auth\ResidentRegistrationController;
use App\Http\Controllers\CenterDirectoryController;
use App\Http\Controllers\CenterFinderController;
use App\Http\Controllers\CenterTransferController;
use App\Http\Controllers\ConcernManagementController;
use App\Http\Controllers\EvacueeController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\PortalOverviewController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\ResidentConcernController;
use App\Http\Controllers\ResidentHouseholdController;
use App\Http\Controllers\ResourceController;
use App\Http\Controllers\SupplyRequestController;
use Illuminate\Support\Facades\Route;

Route::get('/centers', [CenterFinderController::class, 'index'])->name('centers.index');
Route::view('/terms', 'pages.public.terms')->name('terms');
Route::view('/privacy', 'pages.public.privacy')->name('privacy');
Route::middleware(['guest', 'signed', 'throttle:10,1'])->group(function (): void {
    Route::get('/invitations/{token}', [AdminInvitationController::class, 'show'])->name('invitations.show');
    Route::post('/invitations/{token}', [AdminInvitationController::class, 'accept'])->name('invitations.accept');
});
Route::get('/municipalities/{municipality}/barangays', [ResidentRegistrationController::class, 'barangays'])
    ->middleware('throttle:60,1')->name('municipalities.barangays');

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [ResidentRegistrationController::class, 'create'])->name('register');
    Route::post('/register', [ResidentRegistrationController::class, 'store'])
        ->middleware('throttle:registration')->name('register.store');
});

Route::middleware(['auth', 'active', 'session.limits'])->group(function (): void {
    Route::get('/resident/home', [PortalOverviewController::class, 'resident'])
    ->middleware('role:resident')->name('resident.home');
Route::get('/resident/centers', [CenterFinderController::class, 'resident'])
    ->middleware('role:resident')->name('resident.centers.index');
Route::middleware('role:resident')->group(function (): void {
        Route::get('/resident/alerts', [AlertController::class, 'resident'])->name('resident.alerts.index');
        Route::get('/resident/alerts/{alert}', [AlertController::class, 'show'])->name('resident.alerts.show');
        Route::post('/resident/alerts/{alert}/acknowledge', [AlertController::class, 'acknowledge'])->name('resident.alerts.acknowledge');
        Route::get('/resident/concerns', [ResidentConcernController::class, 'index'])->name('resident.concerns.index');
        Route::post('/resident/concerns', [ResidentConcernController::class, 'store'])->name('resident.concerns.store');
        Route::get('/resident/household', [ResidentHouseholdController::class, 'show'])->name('resident.household.show');
        Route::post('/resident/household', [ResidentHouseholdController::class, 'update'])->name('resident.household.update');
        Route::post('/resident/household/members', [ResidentHouseholdController::class, 'addMember'])->name('resident.household.members.store');
        Route::post('/resident/household/members/{member}', [ResidentHouseholdController::class, 'updateMember'])->name('resident.household.members.update');
    });
    Route::get('/barangay/dashboard', [PortalOverviewController::class, 'barangayDashboard'])
        ->middleware('role:barangay_admin')->name('barangay.dashboard');
    Route::get('/barangay/centers', [CenterDirectoryController::class, 'barangay'])
        ->middleware('role:barangay_admin')->name('barangay.centers.index');
    Route::post('/barangay/centers/{center}', [CenterDirectoryController::class, 'update'])
        ->middleware('role:barangay_admin')->name('barangay.centers.update');
    Route::post('/barangay/centers', [CenterDirectoryController::class, 'store'])
        ->middleware('role:barangay_admin')->name('barangay.centers.store');
    Route::middleware('role:barangay_admin')->group(function (): void {
        Route::get('/barangay/alerts', [AlertController::class, 'barangay'])->name('barangay.alerts.index');
        Route::post('/barangay/alerts', [AlertController::class, 'publish'])->name('barangay.alerts.publish');
        Route::post('/barangay/alerts/{alert}/withdraw', [AlertController::class, 'withdraw'])->name('barangay.alerts.withdraw');
        Route::get('/barangay/resources', [ResourceController::class, 'index'])->name('barangay.resources.index');
        Route::post('/barangay/resources', [ResourceController::class, 'store'])->name('barangay.resources.store');
        Route::post('/barangay/resources/{item}/transactions', [ResourceController::class, 'transact'])->name('barangay.resources.transact');
        Route::post('/barangay/resources/{item}/supply-requests', [SupplyRequestController::class, 'store'])->name('barangay.supply-requests.store');
        Route::post('/barangay/supply-requests/{supplyRequest}/fulfill', [SupplyRequestController::class, 'fulfill'])->name('barangay.supply-requests.fulfill');
        Route::get('/barangay/map', [PortalOverviewController::class, 'barangayMap'])->name('barangay.map.index');
        Route::post('/barangay/incidents', [IncidentController::class, 'store'])->name('barangay.incidents.store');
        Route::post('/barangay/incidents/{incident}', [IncidentController::class, 'update'])->name('barangay.incidents.update');
        Route::get('/barangay/reports', [PortalOverviewController::class, 'barangayReports'])->name('barangay.reports.index');
        Route::get('/barangay/reports/export', [ReportExportController::class, 'barangay'])->name('barangay.reports.export');
        Route::post('/barangay/concerns/{concern}', [ConcernManagementController::class, 'barangay'])->name('barangay.concerns.update');
        Route::get('/barangay/evacuees', [EvacueeController::class, 'barangay'])->name('barangay.evacuees.index');
        Route::post('/barangay/evacuees/register', [EvacueeController::class, 'register'])->name('barangay.evacuees.register');
        Route::post('/barangay/evacuees/households/{household}/check-in', [EvacueeController::class, 'checkIn'])->name('barangay.evacuees.checkin');
        Route::post('/barangay/evacuees/{checkin}/check-out', [EvacueeController::class, 'checkOut'])->name('barangay.evacuees.checkout');
        Route::post('/barangay/transfers/{transfer}/confirm', [CenterTransferController::class, 'confirm'])->name('barangay.transfers.confirm');
    });
    Route::get('/municipal/dashboard', [PortalOverviewController::class, 'municipalDashboard'])
        ->middleware('role:municipal_admin')->name('municipal.dashboard');
    Route::get('/municipal/centers', [CenterDirectoryController::class, 'municipal'])
        ->middleware('role:municipal_admin')->name('municipal.centers.index');
    Route::post('/municipal/centers', [CenterDirectoryController::class, 'store'])
        ->middleware('role:municipal_admin')->name('municipal.centers.store');
    Route::post('/municipal/barangays', [CenterDirectoryController::class, 'storeBarangay'])
        ->middleware('role:municipal_admin')->name('municipal.barangays.store');
    Route::post('/municipal/centers/{center}/assign', [CenterDirectoryController::class, 'assign'])
        ->middleware('role:municipal_admin')->name('municipal.centers.assign');
    Route::get('/municipal/evacuees', [EvacueeController::class, 'municipal'])
        ->middleware('role:municipal_admin')->name('municipal.evacuees.index');
    Route::post('/municipal/evacuees/{checkin}/transfers', [CenterTransferController::class, 'request'])
        ->middleware('role:municipal_admin')->name('municipal.transfers.request');
    Route::get('/municipal/map', [PortalOverviewController::class, 'municipalMap'])
        ->middleware('role:municipal_admin')->name('municipal.map.index');
    Route::post('/municipal/incidents/{incident}', [IncidentController::class, 'update'])
        ->middleware('role:municipal_admin')->name('municipal.incidents.update');
    Route::get('/municipal/reports', [PortalOverviewController::class, 'municipalReports'])
         ->middleware('role:municipal_admin')->name('municipal.reports.index');
    Route::get('/municipal/reports/export', [ReportExportController::class, 'municipal'])
        ->middleware('role:municipal_admin')->name('municipal.reports.export');
    Route::post('/municipal/concerns/{concern}', [ConcernManagementController::class, 'municipal'])
        ->middleware('role:municipal_admin')->name('municipal.concerns.update');
    Route::middleware('role:municipal_admin')->group(function (): void {
        Route::post('/municipal/supply-requests/{supplyRequest}/review', [SupplyRequestController::class, 'review'])->name('municipal.supply-requests.review');
        Route::get('/municipal/alerts', [AlertController::class, 'municipal'])->name('municipal.alerts.index');
        Route::post('/municipal/alerts', [AlertController::class, 'publish'])->name('municipal.alerts.publish');
        Route::post('/municipal/alerts/{alert}/withdraw', [AlertController::class, 'withdraw'])->name('municipal.alerts.withdraw');
        Route::get('/municipal/accounts', [AdminAccountController::class, 'index'])->name('municipal.accounts.index');
        Route::post('/municipal/accounts/{user}/suspend', [AdminAccountController::class, 'suspend'])->name('municipal.accounts.suspend');
        Route::post('/municipal/accounts/{user}/reinstate', [AdminAccountController::class, 'reinstate'])->name('municipal.accounts.reinstate');
        Route::get('/municipal/invitations', [AdminInvitationController::class, 'index'])->name('municipal.invitations.index');
        Route::post('/municipal/invitations', [AdminInvitationController::class, 'store'])->name('municipal.invitations.store');
        Route::post('/municipal/invitations/{invitation}/approve', [AdminInvitationController::class, 'approve'])->name('municipal.invitations.approve');
        Route::post('/municipal/invitations/{invitation}/resend', [AdminInvitationController::class, 'resend'])->middleware('throttle:5,60')->name('municipal.invitations.resend');
        Route::post('/municipal/invitations/{invitation}/revoke', [AdminInvitationController::class, 'revoke'])->name('municipal.invitations.revoke');
    });
});

Route::get('/', function () {
    return redirect()->route('login');
});

if (app()->environment(['local', 'testing'])) {
    Route::get('/_ui/{role?}', function (string $role = 'resident') {
        abort_unless(in_array($role, ['resident', 'barangay_admin', 'municipal_admin'], true), 404);

        return view('pages.public.component-gallery', ['role' => $role]);
    })->name('ui.gallery');
}
