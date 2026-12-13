<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\CenterOperatingStatus;
use App\Models\CenterService;
use App\Models\EvacuationCenter;
use App\Models\Municipality;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReferenceCentersSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing', 'demo'])) {
            throw new \RuntimeException('Reference centers may only be seeded in local, testing, or demo environments.');
        }

        $this->call(GeographySeeder::class);

        DB::transaction(function (): void {
            $municipality = Municipality::query()->where('code', 'Mainit')->firstOrFail();
            $barangays = collect(array_keys(GeographySeeder::DEMO_BARANGAYS))
                ->mapWithKeys(fn (string $code): array => [$code => GeographySeeder::demoBarangay($municipality, $code)]);
            $serviceIds = [];

            // TODO: adjust these slugs/labels to match what your tests and UI expect.
            foreach ([
                'water' => 'Drinking water',
                'food' => 'Food distribution',
                'medical' => 'First aid / medical',
                'power' => 'Electricity / charging',
                'sanitation' => 'Toilets and sanitation',
                'sleeping' => 'Sleeping area',
            ] as $slug => $label) {
                $serviceIds[$slug] = CenterService::query()->updateOrCreate(['slug' => $slug], ['label' => $label])->id;
            }

            $verifiedAt = Carbon::parse(config('ligtas.demo_now') ?? 'now', config('ligtas.timezone'));
            foreach ([
               ['P', 'EC-P01', 'Mainit Central School', 500, 320, 80, 'Marissa D. Lim', '+639175550182', 9.5385, 125.5232],
                ['P', 'EC-P02', 'Mainit Sports Complex', 600, 480, 120, null, null, 9.5410, 125.5260],
                ['SI', 'EC-SI01', 'Barangay San Isidro Hall', 300, 120, 30, null, null, 9.5450, 125.5200],
                ['SA', 'EC-SA01', 'Coastal Elementary School', 400, 336, 84, null, null, 9.5360, 125.5290],
                ['R', 'EC-R01', 'Rizal National High School', 350, 100, 25, null, null, 9.5405, 125.5185],
                ] as [$code, $reference, $name, $capacity, $people, $households, $lead, $mobile, $lat, $lng]) {
                $barangay = $barangays->get($code);
                $center = EvacuationCenter::query()->firstOrCreate(['reference' => $reference], [
                    'barangay_id' => $barangay->id,
                    'name' => $name,
                    'address' => $barangay->name.', Mainit',
                    'capacity' => $capacity,
                    'operating_status' => CenterOperatingStatus::Active,
                    'lead_name' => $lead,
                    'lead_mobile' => $mobile,
                    'lat' => $lat,
                    'lng' => $lng,
                    'occupancy_people' => $people,
                    'occupancy_households' => $households,
                    'verified_at' => $verifiedAt,
                ]);
                if ($center->lat === null && $center->lng === null) {
                    $center->forceFill(['lat' => $lat, 'lng' => $lng])->save();
                }
                $center->services()->sync(array_values($serviceIds));
            }
        });
    }
}