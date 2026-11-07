<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\Concern;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ConcernManagementController extends Controller
{
    public function barangay(Request $request, Concern $concern): RedirectResponse
    {
        abort_unless($concern->barangay_id === $request->user()->barangay_id, 404);
        $data = $request->validate([
            'status' => ['required', Rule::in(['in_progress', 'escalated', 'resolved'])],
            'note' => ['required', 'string', 'min:5', 'max:2000'],
        ]);
        if (! in_array($concern->status, ['submitted', 'in_progress'], true)) {
            throw ValidationException::withMessages(['status' => 'This concern is already escalated or resolved.']);
        }
        $changes = [
            'status' => $data['status'],
            'assigned_admin_id' => $request->user()->id,
            'resolution_note' => $data['note'],
        ];
        if ($data['status'] === 'escalated') {
            $changes['escalated_at'] = now();
        }
        if ($data['status'] === 'resolved') {
            $changes['resolved_at'] = now();
        }
        $concern->update($changes);
        $this->audit($request, 'concern.'.$data['status'], $concern);

        return redirect()->route('barangay.reports.index')->with('status', 'Concern updated.');
    }

    public function municipal(Request $request, Concern $concern): RedirectResponse
    {
        abort_unless($concern->barangay()->where('municipality_id', $request->user()->municipality_id)->exists(), 404);
        $data = $request->validate([
            'status' => ['required', Rule::in(['under_review', 'resolved'])],
            'note' => ['required', 'string', 'min:5', 'max:2000'],
        ]);
        if (! in_array($concern->status, ['escalated', 'under_review'], true)) {
            throw ValidationException::withMessages(['status' => 'Only escalated concerns can be updated by the municipality.']);
        }
        $concern->update([
            'status' => $data['status'],
            'resolution_note' => $data['note'],
            'resolved_at' => $data['status'] === 'resolved' ? now() : null,
        ]);
        $this->audit($request, 'concern.'.$data['status'], $concern);

        return redirect()->route('municipal.reports.index')->with('status', 'Escalated concern updated.');
    }

    private function audit(Request $request, string $action, Concern $concern): void
    {
        AuditEvent::query()->create([
            'actor_id' => $request->user()->id,
            'actor_role' => $request->user()->role->value,
            'action' => $action,
            'subject_type' => Concern::class,
            'subject_id' => $concern->id,
            'ip' => $request->ip(),
        ]);
    }
}
