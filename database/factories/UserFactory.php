<?php

namespace Database\Factories;

use App\Models\Ormawa;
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
        $username = fake()->unique()->userName();

        return [
            'nama' => fake()->name(),
            'username' => $username,
            'email' => strtolower($username).'@unusida.ac.id',
            'password' => static::$password ??= Hash::make('password'),
            'role' => 'ormawa',
            'id_ormawa' => null,
            'remember_token' => Str::random(10),
        ];
    }

    /** Akun yang terikat ke satu Ormawa uji. */
    public function denganOrmawa(): static
    {
        return $this->state(fn (): array => [
            'id_ormawa' => Ormawa::firstOrCreate(
                ['nama_ormawa' => 'UKM Uji'],
                ['jenis_ormawa' => 'UKM', 'status_aktif' => true],
            )->id_ormawa,
        ]);
    }
}
