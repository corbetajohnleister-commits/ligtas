<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\StockItem;
use App\Models\SupplyRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SupplyRequestController extends Controller
{
    public function store(Request $request, StockItem $item): RedirectResponse
    {
        abort_unless($item->barangay_id === $request->user()->barangay_id, 404);
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'priority' => ['required', Rule::in(['normal', 'high', 'urgent'])],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);
        $supplyRequest = SupplyRequest::query()->create([
            'reference' => 'REQ-'.Str::ulid(),
            'barangay_id' => $request->user()->barangay_id,
            'stock_item_id' => $item->id,
            'quantity' => $data['quantity'],
            'priority' => $data['priority'],
            'reason' => $data['reason'],
            'status' => 'pending',
            'requested_by' => $request->user()->id,
        ]);
        $this->audit($request, 'supply.requested', $supplyRequest);

        return redirect()->route('barangay.resources.index')->with('status', 'Supply request sent to the municipality.');
    }

    public function review(Request $request, SupplyRequest $supplyRequest): RedirectResponse
    {
        abort_unless($supplyRequest->barangay()->where('municipality_id', $request->user()->municipality_id)->exists(), 404);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected', 'dispatched'])],
            'note' => ['required', 'string', 'min:5', 'max:2000'],
        ]);
        DB::transaction(function () use ($request, $supplyRequest, $data): void {
            $supplyRequest = SupplyRequest::query()->lockForUpdate()->findOrFail($supplyRequest->id);
            $expected = $data['decision'] === 'dispatched' ? 'approved' : 'pending';
            if ($supplyRequest->status !== $expected) {
                throw ValidationException::withMessages(['decision' => 'This request is no longer at that review stage.']);
            }
            $supplyRequest->forceFill([
                'status' => $data['decision'],
                'reviewed_by' => $request->user()->id,
                'review_note' => $data['note'],
                'reviewed_at' => now(),
            ])->save();
            $this->audit($request, 'supply.'.$data['decision'], $supplyRequest);
        });

        return redirect()->route('municipal.dashboard')->with('status', 'Supply request updated.');
    }

    public function fulfill(Request $request, SupplyRequest $supplyRequest): RedirectResponse
    {
        abort_unless($supplyRequest->barangay_id === $request->user()->barangay_id, 404);
        DB::transaction(function () use ($request, $supplyRequest): void {
            $supplyRequest = SupplyRequest::query()->lockForUpdate()->findOrFail($supplyRequest->id);
            if ($supplyRequest->status !== 'dispatched') {
                throw ValidationException::withMessages(['request' => 'Only dispatched requests can be received.']);
            }
            $item = StockItem::query()->lockForUpdate()->findOrFail($supplyRequest->stock_item_id);
            $item->forceFill([
                'quantity' => $item->quantity + $supplyRequest->quantity,
                'version' => $item->version + 1,
            ])->save();
            $item->transactions()->create([
                'actor_id' => $request->user()->id,
                'type' => 'receipt',
                'quantity' => $supplyRequest->quantity,
                'note' => 'Municipal supply request '.$supplyRequest->reference,
            ]);
            $supplyRequest->forceFill(['status' => 'fulfilled'])->save();
            $this->audit($request, 'supply.fulfilled', $supplyRequest);
        });

        return redirect()->route('barangay.resources.index')->with('status', 'Municipal supplies received and added to stock.');
    }

    private function audit(Request $request, string $action, SupplyRequest $supplyRequest): void
    {
        AuditEvent::query()->create([
            'actor_id' => $request->user()->id,
            'actor_role' => $request->user()->role->value,
            'action' => $action,
            'subject_type' => SupplyRequest::class,
            'subject_id' => $supplyRequest->id,
            'ip' => $request->ip(),
        ]);
    }
}
