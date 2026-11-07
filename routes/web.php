<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

if (app()->environment(['local', 'testing'])) {
    Route::get('/_ui/{role?}', function (string $role = 'resident') {
        abort_unless(in_array($role, ['resident', 'barangay_admin', 'municipal_admin'], true), 404);

        return view('pages.public.component-gallery', ['role' => $role]);
    })->name('ui.gallery');
}
