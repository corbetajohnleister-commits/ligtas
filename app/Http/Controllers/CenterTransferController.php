<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\CenterTransfer;
use App\Models\Checkin;
use App\Models\EvacuationCenter;
use App\Services\CenterTransferService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CenterTransferController extends Controller
{
    public function request(Request $request, Checkin $checkin, CenterTransferService $service): RedirectResponse
    {
        $data = $request->validate([
            'destination_id' => ['required', 'integer', Rule::exists('evacuation_centers', 'id')],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
        ]);
        $municipalityId = $request->user()->municipality_id;
        abort_unless($checkin->center()->whereHas('barangay', fn ($query) => $query->where('municipality_id', $municipalityId))->exists(), 404);
        $destination = EvacuationCenter::query()->whereHas('barangay', fn ($query) => $query->where('municipality_id', $municipalityId))
            ->findOrFail($data['destination_id']);
        $service->request($checkin, $destination, $request->user(), $data['reason']);

        return redirect()->route('municipal.evacuees.index', ['selected' => $checkin->ulid])
            ->with('status', 'Transfer requested. Both barangay teams must confirm.');
    }

    public function confirm(Request $request, CenterTransfer $transfer, CenterTransferService $service): RedirectResponse
    {
        $data = $request->validate(['stage' => ['required', Rule::in(['departure', 'arrival'])]]);
        $service->confirm($transfer, $request->user(), $data['stage']);

        return redirect()->route('barangay.evacuees.index')->with('status', 'Transfer confirmation recorded.');
    }
}
