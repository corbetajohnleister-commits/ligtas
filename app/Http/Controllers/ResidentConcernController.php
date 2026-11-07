<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\Concern;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ResidentConcernController extends Controller
{
    public function index(Request $request): View
    {
        $concerns = Concern::query()->where('resident_id', $request->user()->id)
            ->latest('submitted_at')->paginate(config('ligtas.page_size'));

        return view('pages.auth.concerns', compact('concerns'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', Rule::in(['flooding', 'road_access', 'medical', 'evacuation', 'supplies', 'other'])],
            'location' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'priority' => ['required', Rule::in(['normal', 'high'])],
        ]);
        $concern = Concern::query()->create([
            ...$data,
            'reference' => 'C-'.Str::ulid(),
            'resident_id' => $request->user()->id,
            'barangay_id' => $request->user()->barangay_id,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);
        AuditEvent::query()->create([
            'actor_id' => $request->user()->id,
            'actor_role' => $request->user()->role->value,
            'action' => 'concern.submitted',
            'subject_type' => Concern::class,
            'subject_id' => $concern->id,
            'ip' => $request->ip(),
        ]);

        return redirect()->route('resident.concerns.index')->with('status', 'Concern submitted to your barangay team.');
    }
}
