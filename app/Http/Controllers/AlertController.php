<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Alert;
use App\Models\AlertReceipt;
use App\Models\AuditEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AlertController extends Controller
{
    public function resident(Request $request): View
    {
        $alerts = $this->residentScope($request)->with(['barangay', 'receipts' => fn ($query) => $query->where('user_id', $request->user()->id)])
            ->latest('published_at')->paginate(config('ligtas.page_size'));

        return view('pages.auth.alerts', ['role' => Role::Resident, 'alerts' => $alerts]);
    }

    public function show(Request $request, Alert $alert): View
    {
        $alert = $this->residentScope($request)->whereKey($alert->id)->firstOrFail();
        $receipt = AlertReceipt::query()->firstOrCreate(
            ['alert_id' => $alert->id, 'user_id' => $request->user()->id],
            ['read_at' => now()],
        );
        if ($receipt->read_at === null) {
            $receipt->forceFill(['read_at' => now()])->save();
        }

        return view('pages.auth.alert-detail', compact('alert', 'receipt'));
    }

    public function acknowledge(Request $request, Alert $alert): RedirectResponse
    {
        $alert = $this->residentScope($request)->whereKey($alert->id)->firstOrFail();
        $receipt = AlertReceipt::query()->firstOrCreate(
            ['alert_id' => $alert->id, 'user_id' => $request->user()->id],
            ['read_at' => now()],
        );
        if ($receipt->acknowledged_at === null) {
            $receipt->forceFill(['read_at' => $receipt->read_at ?? now(), 'acknowledged_at' => now()])->save();
            $this->audit($request, 'alert.acknowledged', $alert);
        }

        return redirect()->route('resident.alerts.show', $alert)->with('status', 'Alert acknowledged.');
    }

    /** @return Builder<Alert> */
    private function residentScope(Request $request): Builder
    {
        return Alert::query()
            ->where('municipality_id', $request->user()->municipality_id)
            ->where(fn ($query) => $query->whereNull('barangay_id')->orWhere('barangay_id', $request->user()->barangay_id))
            ->where('status', 'published')
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function barangay(Request $request): View
    {
        $alerts = Alert::query()->with('barangay')
            ->where('barangay_id', $request->user()->barangay_id)
            ->latest()->paginate(config('ligtas.page_size'));

        return view('pages.auth.alerts', ['role' => Role::BarangayAdmin, 'alerts' => $alerts]);
    }

    public function municipal(Request $request): View
    {
        $alerts = Alert::query()->with('barangay')
            ->where('municipality_id', $request->user()->municipality_id)
            ->latest()->paginate(config('ligtas.page_size'));

        return view('pages.auth.alerts', ['role' => Role::MunicipalAdmin, 'alerts' => $alerts]);
    }

    public function publish(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'severity' => ['required', Rule::in(['critical', 'warning', 'advisory'])],
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:5000'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'barangay_id' => ['nullable', 'integer', Rule::exists('barangays', 'id')],
        ]);
        $user = $request->user();
        $barangayId = $user->role === Role::BarangayAdmin ? $user->barangay_id : ($data['barangay_id'] ?? null);
        if ($barangayId !== null) {
            abort_unless($user->municipality->barangays()->whereKey($barangayId)->exists(), 404);
        }
        $alert = Alert::query()->create([
            'reference' => 'AL-'.Str::ulid(),
            'municipality_id' => $user->municipality_id,
            'barangay_id' => $barangayId,
            'severity' => $data['severity'],
            'title' => $data['title'],
            'body' => $data['body'],
            'status' => 'published',
            'published_at' => now(),
            'expires_at' => $data['expires_at'] ?? null,
            'created_by' => $user->id,
        ]);
        $this->audit($request, 'alert.published', $alert);

        return redirect()->route($user->role === Role::BarangayAdmin ? 'barangay.alerts.index' : 'municipal.alerts.index')
            ->with('status', 'Alert published.');
    }

    public function withdraw(Request $request, Alert $alert): RedirectResponse
    {
        $user = $request->user();
        abort_unless($alert->municipality_id === $user->municipality_id, 404);
        if ($user->role === Role::BarangayAdmin) {
            abort_unless($alert->barangay_id === $user->barangay_id, 404);
        }
        abort_unless($alert->status === 'published', 422);
        $alert->update(['status' => 'withdrawn']);
        $this->audit($request, 'alert.withdrawn', $alert);

        return back()->with('status', 'Alert withdrawn.');
    }

    private function audit(Request $request, string $action, Alert $alert): void
    {
        AuditEvent::query()->create([
            'actor_id' => $request->user()->id,
            'actor_role' => $request->user()->role->value,
            'action' => $action,
            'subject_type' => Alert::class,
            'subject_id' => $alert->id,
            'ip' => $request->ip(),
        ]);
    }
}
