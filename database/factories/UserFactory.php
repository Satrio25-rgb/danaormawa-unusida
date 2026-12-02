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
}
