<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Fortify\CreateNewUser;
use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\Barangay;
use App\Models\Municipality;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoAccountsSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing', 'demo'])) {
            throw new \RuntimeException('Demo accounts may only be seeded in local, testing, or demo environments.');
        }

        $passwords = [
            'resident' => $this->password('LIGTAS_DEMO_RESIDENT_PASSWORD'),
            'barangay' => $this->password('LIGTAS_DEMO_BARANGAY_PASSWORD'),
            'municipal' => $this->password('LIGTAS_DEMO_MUNICIPAL_PASSWORD'),
        ];

        $this->call(GeographySeeder::class);

        DB::transaction(function () use ($passwords): void {
            $municipality = Municipality::query()->where('code', 'MALISBONG')->firstOrFail();
            $barangay = Barangay::query()->where('municipality_id', $municipality->id)->where('code', 'P')->firstOrFail();

            $resident = User::query()->where('email', 'demo.resident@ligtas.test')->first();
            if ($resident === null) {
                $resident = app(CreateNewUser::class)->create([
                    'name' => 'Demo Resident',
                    'email' => 'demo.resident@ligtas.test',
                    'mobile' => '+639170000001',
                    'municipality_id' => $municipality->id,
                    'barangay_id' => $barangay->id,
                    'address' => 'Demo address, Poblacion',
                    'password' => $passwords['resident'],
                ]);
                $resident->forceFill(['email_verified_at' => now()])->save();
            } else {
                $this->verifyExisting($resident, $passwords['resident'], Role::Resident);
            }

            $this->admin('demo.barangay@ligtas.gov', 'Demo Barangay Admin', Role::BarangayAdmin, $municipality, $barangay, $passwords['barangay']);
            $this->admin('demo.municipal@ligtas.gov', 'Demo Municipal Admin', Role::MunicipalAdmin, $municipality, null, $passwords['municipal']);
        });
    }

    private function password(string $variable): string
    {
        $password = getenv($variable);
        if (! is_string($password) || strlen($password) < 12
            || ! preg_match('/[a-z]/', $password) || ! preg_match('/[A-Z]/', $password)
            || ! preg_match('/[0-9]/', $password) || ! preg_match('/[^a-zA-Z0-9]/', $password)) {
            throw new \RuntimeException($variable.' must be a strong password of at least 12 characters.');
        }

        return $password;
    }

    private function admin(string $email, string $name, Role $role, Municipality $municipality, ?Barangay $barangay, string $password): void
    {
        $existing = User::query()->where('email', $email)->first();
        if ($existing !== null) {
            $this->verifyExisting($existing, $password, $role);

            return;
        }

        $admin = new User;
        $admin->forceFill([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => $role,
            'status' => AccountStatus::Active,
            'municipality_id' => $municipality->id,
            'barangay_id' => $barangay?->id,
            'email_verified_at' => now(),
        ])->save();
    }

    private function verifyExisting(User $user, string $password, Role $role): void
    {
        if ($user->role !== $role || ! Hash::check($password, $user->password)) {
            throw new \RuntimeException('Existing demo account does not match the supplied role or password: '.$user->email);
        }
    }
}
