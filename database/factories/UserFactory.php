<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            // Profil lengkap & sudah dikonfirmasi, agar pop up pembaruan profil tidak menghalangi test lain.
            'nip' => (string) fake()->unique()->numerify('19################'),
            'pangkat_golongan' => 'Penata Muda (III/a)',
            'jabatan' => 'Auditor Ahli Pertama',
            'unit_organisasi' => 'Pusdiklatwas BPKP',
            'phone' => '6281'.fake()->numerify('#########'),
            'profile_confirmed_at' => now(),
        ];
    }

    /** Peserta yang belum pernah mengonfirmasi data profilnya (login pertama). */
    public function unconfirmedProfile(): static
    {
        return $this->state(fn (array $attributes) => ['profile_confirmed_at' => null]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
