<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\AdminAccountController;
use App\Http\Controllers\Auth\AdminInvitationController;
use App\Http\Controllers\Auth\ResidentRegistrationController;
use App\Http\Controllers\CenterDirectoryController;
use App\Http\Controllers\CenterFinderController;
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
    Route::view('/resident/home', 'pages.auth.portal-home', ['role' => 'resident'])
        ->middleware(['verified', 'role:resident'])->name('resident.home');
    Route::get('/resident/centers', [CenterFinderController::class, 'resident'])
        ->middleware(['verified', 'role:resident'])->name('resident.centers.index');
    Route::view('/barangay/dashboard', 'pages.auth.portal-home', ['role' => 'barangay_admin'])
        ->middleware('role:barangay_admin')->name('barangay.dashboard');
    Route::get('/barangay/centers', [CenterDirectoryController::class, 'barangay'])
        ->middleware('role:barangay_admin')->name('barangay.centers.index');
    Route::post('/barangay/centers/{center}', [CenterDirectoryController::class, 'update'])
        ->middleware('role:barangay_admin')->name('barangay.centers.update');
    Route::view('/municipal/dashboard', 'pages.auth.portal-home', ['role' => 'municipal_admin'])
        ->middleware('role:municipal_admin')->name('municipal.dashboard');
    Route::get('/municipal/centers', [CenterDirectoryController::class, 'municipal'])
        ->middleware('role:municipal_admin')->name('municipal.centers.index');
    Route::middleware('role:municipal_admin')->group(function (): void {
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
