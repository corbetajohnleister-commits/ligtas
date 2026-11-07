<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\AuditEvent;
use App\Models\Concern;
use App\Models\EvacuationCenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportController extends Controller
{
    public function barangay(Request $request): StreamedResponse
    {
        return $this->export($request, Role::BarangayAdmin);
    }

    public function municipal(Request $request): StreamedResponse
    {
        return $this->export($request, Role::MunicipalAdmin);
    }

    private function export(Request $request, Role $role): StreamedResponse
    {
        $data = $request->validate(['type' => ['required', 'in:centers,concerns']]);
        $rows = [];
        if ($data['type'] === 'centers') {
            $query = EvacuationCenter::query()->with('barangay');
            if ($role === Role::BarangayAdmin) {
                $query->where('barangay_id', $request->user()->barangay_id);
            } else {
                $query->whereHas('barangay', fn (Builder $barangay): Builder => $barangay->where('municipality_id', $request->user()->municipality_id));
            }
            $rows[] = ['Reference', 'Center', 'Barangay', 'People', 'Households', 'Capacity', 'Status'];
            foreach ($query->orderBy('name')->get() as $center) {
                $rows[] = [$center->reference, $center->name, $center->barangay->name,
                    $center->occupancy_people, $center->occupancy_households, $center->capacity, $center->operating_status->value];
            }
        } else {
            $query = Concern::query()->with('barangay');
            if ($role === Role::BarangayAdmin) {
                $query->where('barangay_id', $request->user()->barangay_id);
            } else {
                $query->whereHas('barangay', fn (Builder $barangay): Builder => $barangay->where('municipality_id', $request->user()->municipality_id))
                    ->whereIn('status', ['escalated', 'under_review', 'resolved']);
            }
            $rows[] = ['Reference', 'Barangay', 'Category', 'Priority', 'Status', 'Submitted at'];
            foreach ($query->oldest('submitted_at')->get() as $concern) {
                $rows[] = [$concern->reference, $concern->barangay->name, $concern->category,
                    $concern->priority, $concern->status, Carbon::parse($concern->submitted_at)->toIso8601String()];
            }
        }
        AuditEvent::query()->create([
            'actor_id' => $request->user()->id,
            'actor_role' => $role->value,
            'action' => 'report.exported',
            'subject_type' => $data['type'] === 'centers' ? EvacuationCenter::class : Concern::class,
            'subject_id' => null,
            'after' => ['type' => $data['type'], 'count' => count($rows) - 1],
            'ip' => $request->ip(),
        ]);
        $filename = $role->value.'-'.$data['type'].'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                throw new \RuntimeException('Unable to write CSV export.');
            }
            foreach ($rows as $row) {
                fputcsv($handle, array_map(function ($value): string {
                    $text = (string) $value;

                    return preg_match('/^[\s]*[=+\-@]/u', $text) ? "'".$text : $text;
                }, $row));
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
