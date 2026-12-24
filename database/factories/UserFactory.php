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
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'role'           => 'customer',
            'full_name'      => fake()->name(),
            'email'          => fake()->unique()->safeEmail(),
            'phone'          => '09'.fake()->unique()->numerify('########'),
            'password'       => static::$password ??= Hash::make('12345678'),
            'status'         => 1,
            'remember_token' => Str::random(10),
        ];
    }
}
