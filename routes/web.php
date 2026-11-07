<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\AdminTwoFactorController;
use App\Http\Controllers\Auth\ResidentRegistrationController;
use Illuminate\Support\Facades\Route;

Route::view('/centers', 'pages.public.centers')->name('centers.index');
Route::view('/terms', 'pages.public.terms')->name('terms');
Route::view('/privacy', 'pages.public.privacy')->name('privacy');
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
    Route::get('/admin/two-factor/setup', [AdminTwoFactorController::class, 'show'])
        ->middleware('role:barangay_admin,municipal_admin')->name('admin.two-factor.setup');
    Route::view('/barangay/dashboard', 'pages.auth.portal-home', ['role' => 'barangay_admin'])
        ->middleware(['role:barangay_admin', 'admin.twofactor'])->name('barangay.dashboard');
    Route::view('/municipal/dashboard', 'pages.auth.portal-home', ['role' => 'municipal_admin'])
        ->middleware(['role:municipal_admin', 'admin.twofactor'])->name('municipal.dashboard');
});

Route::get('/', function () {
    return redirect()->route('centers.index');
});

if (app()->environment(['local', 'testing'])) {
    Route::get('/_ui/{role?}', function (string $role = 'resident') {
        abort_unless(in_array($role, ['resident', 'barangay_admin', 'municipal_admin'], true), 404);

        return view('pages.public.component-gallery', ['role' => $role]);
    })->name('ui.gallery');
}
