<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password;

    public function definition(): array
    {
        return ['name' => 'Local user', 'email' => fake()->unique()->safeEmail(), 'password' => static::$password ??= Hash::make('password'), 'can_access_panel' => true, 'can_view_posts' => true, 'can_manage_posts' => true];
    }
}
