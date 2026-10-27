<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DetailRelationsSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(FoundationSeeder::class);
        $this->call(RelationExamplesSeeder::class);
    }
}
