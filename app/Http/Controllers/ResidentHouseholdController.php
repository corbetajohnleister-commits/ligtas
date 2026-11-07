<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\Household;
use App\Models\HouseholdMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ResidentHouseholdController extends Controller
{
    public function show(Request $request): View
    {
        $household = Household::query()->with(['barangay', 'members', 'checkins.center'])
            ->where('owner_user_id', $request->user()->id)->firstOrFail();

        return view('pages.auth.household', ['household' => $household]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'address' => ['required', 'string', 'max:500'],
            'purok' => ['nullable', 'string', 'max:100'],
            'emergency_contact_name' => ['nullable', 'string', 'max:150'],
            'emergency_contact_relationship' => ['nullable', 'string', 'max:100'],
            'emergency_contact_mobile' => ['nullable', 'string', 'max:30'],
        ]);
        $household = Household::query()->where('owner_user_id', $request->user()->id)->firstOrFail();
        $household->update($data);
        $this->audit($request, 'household.updated', $household);

        return redirect()->route('resident.household.show')->with('status', 'Household details saved.');
    }

    public function addMember(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'age' => ['nullable', 'integer', 'min:0', 'max:125'],
            'relation' => ['required', 'string', 'max:100'],
            'support_flag' => ['nullable', 'in:child_supervision,senior,mobility_aid,medication,infant_care'],
        ]);
        $household = Household::query()->where('owner_user_id', $request->user()->id)->firstOrFail();
        DB::transaction(function () use ($household, $data, $request): void {
            $household = Household::query()->lockForUpdate()->findOrFail($household->id);
            abort_if($household->members()->count() >= 20, 422, 'A household may have at most 20 members.');
            $household->members()->create([
                'full_name' => $data['full_name'],
                'age' => $data['age'] ?? null,
                'relation' => $data['relation'],
                'support_flags' => isset($data['support_flag']) ? [$data['support_flag']] : [],
                'is_head' => false,
            ]);
            $this->audit($request, 'household.member.added', $household);
        });

        return redirect()->route('resident.household.show')->with('status', 'Household member added.');
    }

    public function updateMember(Request $request, HouseholdMember $member): RedirectResponse
    {
        $household = Household::query()->where('owner_user_id', $request->user()->id)->firstOrFail();
        abort_unless($member->household_id === $household->id, 404);
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'age' => ['nullable', 'integer', 'min:0', 'max:125'],
            'relation' => ['required', 'string', 'max:100'],
            'support_flag' => ['nullable', 'in:child_supervision,senior,mobility_aid,medication,infant_care'],
        ]);
        $member->update([
            'full_name' => $data['full_name'],
            'age' => $data['age'] ?? null,
            'relation' => $data['relation'],
            'support_flags' => isset($data['support_flag']) ? [$data['support_flag']] : [],
        ]);
        $this->audit($request, 'household.member.updated', $household);

        return redirect()->route('resident.household.show')->with('status', 'Household member updated.');
    }

    private function audit(Request $request, string $action, Household $household): void
    {
        AuditEvent::query()->create([
            'actor_id' => $request->user()->id,
            'actor_role' => $request->user()->role->value,
            'action' => $action,
            'subject_type' => Household::class,
            'subject_id' => $household->id,
            'ip' => $request->ip(),
        ]);
    }
}
