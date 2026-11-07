<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\CenterOperatingStatus;
use App\Models\Barangay;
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
            $municipality = Municipality::query()->where('code', 'MALISBONG')->firstOrFail();
            $barangays = Barangay::query()->where('municipality_id', $municipality->id)->get()->keyBy('code');
            $serviceIds = [];

            foreach ([
                'medical_desk' => 'Medical desk',
                'food_water' => 'Food and water',
                'toilets' => 'Toilets',
                'accessible_entrance' => 'Accessible entrance',
                'accessible_toilet' => 'Accessible toilet',
                'step_free_entry' => 'Step-free entry',
            ] as $slug => $label) {
                $serviceIds[$slug] = CenterService::query()->updateOrCreate(['slug' => $slug], ['label' => $label])->id;
            }

            $verifiedAt = Carbon::parse(config('ligtas.demo_now') ?? 'now', config('ligtas.timezone'));
            foreach ([
                ['P', 'EC-P01', 'Malisbong Central School', 500, 320, 80, 'Marissa D. Lim', '+639175550182', 7.1262, 124.8112],
                ['P', 'EC-P02', 'Malisbong Sports Complex', 600, 480, 120, null, null, 7.1318, 124.8171],
                ['SI', 'EC-SI01', 'Barangay San Isidro Hall', 300, 120, 30, null, null, 7.1440, 124.8300],
                ['SA', 'EC-SA01', 'Coastal Elementary School', 400, 336, 84, null, null, 7.1130, 124.8380],
                ['R', 'EC-R01', 'Rizal National High School', 350, 100, 25, null, null, 7.1500, 124.8020],
            ] as [$code, $reference, $name, $capacity, $people, $households, $lead, $mobile, $lat, $lng]) {
                $barangay = $barangays->get($code);
                $center = EvacuationCenter::query()->firstOrCreate(['reference' => $reference], [
                    'barangay_id' => $barangay->id,
                    'name' => $name,
                    'address' => $barangay->name.', Malisbong',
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
