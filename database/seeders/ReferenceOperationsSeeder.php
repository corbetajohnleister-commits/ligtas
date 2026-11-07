<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\Alert;
use App\Models\Barangay;
use App\Models\Municipality;
use App\Models\StockItem;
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
            ['Drinking water', 'water', 'cases', 286, 200],
            ['Family food packs', 'food', 'packs', 148, 100],
            ['Blankets', 'shelter', 'pieces', 412, 150],
            ['First-aid kits', 'medical', 'kits', 24, 30],
            ['Hygiene kits', 'sanitation', 'kits', 195, 100],
        ] as [$name, $category, $unit, $quantity, $minimum]) {
            $item = StockItem::query()->firstOrCreate(
                ['barangay_id' => $poblacion->id, 'name' => $name, 'unit' => $unit],
                ['category' => $category, 'quantity' => $quantity, 'minimum_quantity' => $minimum, 'version' => 1],
            );
            if ($item->wasRecentlyCreated) {
                $item->transactions()->create([
                    'actor_id' => $localAdmin->id,
                    'type' => 'receipt',
                    'quantity' => $quantity,
                    'note' => 'Opening reference stock',
                ]);
            }
        }
    }
}
