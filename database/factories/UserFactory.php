<?php

namespace Database\Factories;

use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        $nim = '2410817'.fake()->unique()->numerify('######');

        return [
            'role_id' => RoleEnum::Mahasiswa->value,
            'nim_nip' => $nim,
            'name' => fake()->name(),
            'email' => strtolower(Str::slug(fake()->unique()->userName(), '.')).'@mhs.ulm.ac.id',
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make(Str::random(32)),
            'is_active' => true,
            'email_digest' => true,
            'last_login_at' => now()->subDays(fake()->numberBetween(0, 14)),
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role_id' => RoleEnum::Admin->value,
            'email' => 'admin.'.fake()->unique()->numberBetween(1, 999).'@ulm.ac.id',
        ]);
    }

    public function dosen(): static
    {
        return $this->state(fn () => [
            'role_id' => RoleEnum::Dosen->value,
            'email' => 'dosen.'.fake()->unique()->numberBetween(1, 999).'@ulm.ac.id',
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
