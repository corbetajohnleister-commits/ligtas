<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\Alert;
use App\Models\Barangay;
use App\Models\Incident;
use App\Models\Municipality;
use App\Models\StockItem;
use App\Models\SupplyRequest;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ReferenceOperationsSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing', 'demo'])) {
            throw new \RuntimeException('Reference operations may only be seeded in local, testing, or demo environments.');
        }

        $municipality = Municipality::query()->where('code', 'MALISBONG')->firstOrFail();
        $poblacion = Barangay::query()->where('municipality_id', $municipality->id)->where('code', 'P')->firstOrFail();
        $localAdmin = User::query()->where('email', 'jose.reyes@ligtas.gov')->firstOrFail();
        $municipalAdmin = User::query()->where('email', 'amelia.cruz@ligtas.gov')->first();
        if ($municipalAdmin === null) {
            $municipalAdmin = new User;
            $municipalAdmin->forceFill([
                'name' => 'Amelia Cruz', 'email' => 'amelia.cruz@ligtas.gov',
                'password' => Hash::make(Str::random(64)),
                'role' => Role::MunicipalAdmin, 'status' => AccountStatus::Active,
                'municipality_id' => $municipality->id, 'email_verified_at' => now(),
            ])->save();
        }
        $clock = Carbon::parse(config('ligtas.demo_now') ?? 'now', config('ligtas.timezone'));

        foreach ([
            ['AL-P02', $poblacion->id, $localAdmin->id, 'critical', 'Evacuate low-lying areas of Poblacion', 'Move to an open evacuation center. Follow instructions from the barangay response team.', '09:20'],
            ['AL-M01', null, $municipalAdmin->id, 'warning', 'Heavy rainfall advisory', 'Heavy rainfall is expected. Monitor official updates and prepare your household.', '09:00'],
            ['AL-P03', $poblacion->id, $localAdmin->id, 'advisory', 'Medical desk and family services available', 'Medical and family support services are available at local evacuation centers.', '08:30'],
        ] as [$reference, $barangayId, $actorId, $severity, $title, $body, $time]) {
            Alert::query()->firstOrCreate(['reference' => $reference], [
                'municipality_id' => $municipality->id,
                'barangay_id' => $barangayId,
                'severity' => $severity,
                'title' => $title,
                'body' => $body,
                'status' => 'published',
                'published_at' => $clock->copy()->setTimeFromTimeString($time),
                'created_by' => $actorId,
            ]);
        }

        foreach ([
            ['Drinking water', 'water', 'cases', 286, 400, 200],
            ['Family food packs', 'food', 'packs', 148, 350, 100],
            ['Blankets', 'shelter', 'pieces', 412, 500, 150],
            ['First-aid kits', 'medical', 'kits', 24, 100, 30],
            ['Hygiene kits', 'sanitation', 'kits', 195, 300, 100],
        ] as [$name, $category, $unit, $quantity, $target, $minimum]) {
            $item = StockItem::query()->firstOrCreate(
                ['barangay_id' => $poblacion->id, 'name' => $name, 'unit' => $unit],
                ['category' => $category, 'quantity' => $quantity, 'target_quantity' => $target, 'minimum_quantity' => $minimum, 'version' => 1],
            );
            if ($item->target_quantity === 0) {
                $item->forceFill(['target_quantity' => $target])->save();
            }
            if ($item->wasRecentlyCreated) {
                $item->transactions()->create([
                    'actor_id' => $localAdmin->id,
                    'type' => 'receipt',
                    'quantity' => $quantity,
                    'note' => 'Opening reference stock',
                ]);
            }
        }
        $firstAid = StockItem::query()->where('barangay_id', $poblacion->id)->where('name', 'First-aid kits')->firstOrFail();
        SupplyRequest::query()->firstOrCreate(['reference' => 'REQ-P07'], [
            'barangay_id' => $poblacion->id,
            'stock_item_id' => $firstAid->id,
            'quantity' => 76,
            'priority' => 'urgent',
            'reason' => 'Replenish first-aid kits for the Malisbong Sports Complex.',
            'status' => 'pending',
            'requested_by' => $localAdmin->id,
        ]);
        Incident::query()->firstOrCreate(['reference' => 'INC-C101'], [
            'barangay_id' => $poblacion->id,
            'type' => 'road_closure',
            'title' => 'Riverside access road',
            'location' => 'Riverside access road, Poblacion',
            'status' => 'road_closed',
            'lead_agency' => 'Municipal engineering',
            'description' => 'Access road closed pending safety inspection.',
            'reported_at' => $clock->copy()->setTimeFromTimeString('08:55'),
            'created_by' => $localAdmin->id,
        ]);
    }
}
