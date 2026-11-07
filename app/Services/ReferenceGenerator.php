<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Municipality;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReferenceGenerator
{
    public function nextHousehold(Municipality $municipality): string
    {
        $year = Carbon::parse(config('ligtas.demo_now') ?? 'now', config('ligtas.timezone'))->year;

        return DB::transaction(function () use ($municipality, $year): string {
            DB::table('reference_sequences')->insertOrIgnore([
                'ulid' => (string) Str::ulid(),
                'municipality_id' => $municipality->id,
                'entity' => 'household',
                'year' => $year,
                'next_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $sequence = DB::table('reference_sequences')
                ->where('municipality_id', $municipality->id)
                ->where('entity', 'household')
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            $number = $sequence->next_number + 1;

            DB::table('reference_sequences')->where('id', $sequence->id)->update([
                'next_number' => $number,
                'updated_at' => now(),
            ]);

            return sprintf('HH-%d-%04d', $year, $number);
        });
    }
}
