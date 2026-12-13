<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Fortify\CreateNewUser;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreResidentAccountRequest;
use App\Models\Municipality;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ResidentRegistrationController extends Controller
{
    public function barangays(Municipality $municipality): JsonResponse
    {
        return response()->json($municipality->barangays()
            ->orderBy('name')->get(['id', 'name']));
    }

    public function create(): View
    {
        return view('pages.auth.register', [
            'municipalities' => Municipality::query()->with('barangays')->orderBy('name')->get()
                ->map(fn (Municipality $municipality): array => [
                    'id' => $municipality->id,
                    'ulid' => $municipality->ulid,
                    'name' => $municipality->name,
                    'barangays' => $municipality->barangays->sortBy('name')->map(fn ($barangay): array => [
                        'id' => $barangay->id,
                        'name' => $barangay->name,
                    ])->values()->all(),
                    
                ])->all(),
                
        ]);
        
    }

    public function store(StoreResidentAccountRequest $request, CreateNewUser $create): RedirectResponse
    {
        $user = $create->create($request->validated());
        $user->forceFill(['email_verified_at' => now()])->save();

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('resident.home');
    }
}
