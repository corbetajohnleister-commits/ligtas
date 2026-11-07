<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\StockItem;
use App\Models\SupplyRequest;
use App\Services\StockStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ResourceController extends Controller
{
    public function index(Request $request, StockStatus $stockStatus): View
    {
        $items = StockItem::query()->where('barangay_id', $request->user()->barangay_id)
            ->with(['transactions' => fn ($query) => $query->latest()->limit(5)])
            ->orderBy('name')->paginate(config('ligtas.page_size'));
        $supplyRequests = SupplyRequest::query()->with('item')
            ->where('barangay_id', $request->user()->barangay_id)
            ->latest()->limit(10)->get();

        return view('pages.auth.resources', compact('items', 'supplyRequests', 'stockStatus'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::in(['water', 'food', 'shelter', 'medical', 'sanitation'])],
            'unit' => ['required', 'string', 'max:30'],
            'minimum_quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'target_quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);
        if (StockItem::query()->where('barangay_id', $request->user()->barangay_id)
            ->where('name', $data['name'])->where('unit', $data['unit'])->exists()) {
            throw ValidationException::withMessages(['name' => 'This resource and unit already exist.']);
        }
        $item = StockItem::query()->create([
            ...$data,
            'barangay_id' => $request->user()->barangay_id,
            'quantity' => 0,
            'version' => 1,
        ]);
        $this->audit($request, 'stock.item.created', $item);

        return redirect()->route('barangay.resources.index')->with('status', 'Resource item created.');
    }

    public function transact(Request $request, StockItem $item): RedirectResponse
    {
        abort_unless($item->barangay_id === $request->user()->barangay_id, 404);
        $data = $request->validate([
            'type' => ['required', Rule::in(['receipt', 'distribution'])],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'note' => ['required', 'string', 'min:3', 'max:500'],
        ]);
        DB::transaction(function () use ($request, $item, $data): void {
            $item = StockItem::query()->lockForUpdate()->findOrFail($item->id);
            $change = $data['type'] === 'receipt' ? (int) $data['quantity'] : -(int) $data['quantity'];
            if ($item->quantity + $change < 0) {
                throw ValidationException::withMessages(['quantity' => 'Insufficient stock for this distribution.']);
            }
            $item->forceFill(['quantity' => $item->quantity + $change, 'version' => $item->version + 1])->save();
            $item->transactions()->create([
                'actor_id' => $request->user()->id,
                'type' => $data['type'],
                'quantity' => $data['quantity'],
                'note' => $data['note'],
            ]);
            $this->audit($request, 'stock.'.$data['type'], $item);
        });

        return redirect()->route('barangay.resources.index')->with('status', 'Resource transaction recorded.');
    }

    private function audit(Request $request, string $action, StockItem $item): void
    {
        AuditEvent::query()->create([
            'actor_id' => $request->user()->id,
            'actor_role' => $request->user()->role->value,
            'action' => $action,
            'subject_type' => StockItem::class,
            'subject_id' => $item->id,
            'ip' => $request->ip(),
        ]);
    }
}
