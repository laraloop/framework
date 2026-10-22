<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Post> */
class PostFactory extends Factory
{
    protected $model = Post::class;

    public function definition(): array
    {
        return ['user_id' => User::factory(), 'title' => 'A sample post', 'status' => 'draft', 'published_on' => null, 'is_featured' => false];
    }
}
