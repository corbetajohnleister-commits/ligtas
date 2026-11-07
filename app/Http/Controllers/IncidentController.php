<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\AuditEvent;
use App\Models\Incident;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class IncidentController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['road_closure', 'flooding', 'other'])],
            'title' => ['required', 'string', 'max:180'],
            'location' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:3000'],
            'status' => ['required', Rule::in(['reported', 'road_closed'])],
        ]);
        $incident = Incident::query()->create([
            ...$data,
            'reference' => 'INC-'.Str::ulid(),
            'barangay_id' => $request->user()->barangay_id,
            'reported_at' => now(),
            'created_by' => $request->user()->id,
        ]);
        $this->audit($request, 'incident.reported', $incident);

        return redirect()->route('barangay.map.index')->with('status', 'Incident reported.');
    }

    public function update(Request $request, Incident $incident): RedirectResponse
    {
        $user = $request->user();
        if ($user->role === Role::BarangayAdmin) {
            abort_unless($incident->barangay_id === $user->barangay_id, 404);
        } else {
            abort_unless($incident->barangay()->where('municipality_id', $user->municipality_id)->exists(), 404);
        }
        $data = $request->validate([
            'status' => ['required', Rule::in(['reported', 'road_closed', 'escalated', 'resolved'])],
            'lead_agency' => ['nullable', 'string', 'max:150'],
        ]);
        $before = $incident->only(['status', 'lead_agency']);
        $incident->update($data);
        $this->audit($request, 'incident.updated', $incident, $before);

        return redirect()->route($user->role === Role::BarangayAdmin ? 'barangay.map.index' : 'municipal.map.index')
            ->with('status', 'Incident status updated.');
    }

    /** @param array<string, mixed>|null $before */
    private function audit(Request $request, string $action, Incident $incident, ?array $before = null): void
    {
        AuditEvent::query()->create([
            'actor_id' => $request->user()->id,
            'actor_role' => $request->user()->role->value,
            'action' => $action,
            'subject_type' => Incident::class,
            'subject_id' => $incident->id,
            'before' => $before,
            'after' => $incident->only(['status', 'lead_agency']),
            'ip' => $request->ip(),
        ]);
    }
}
