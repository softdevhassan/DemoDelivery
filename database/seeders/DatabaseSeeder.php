<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Only foundational, production-essential data (Default Administrator & Company Settings)
     * is seeded by default. Dummy demo data (trucks, parties, bilties, manifests)
     * is NEVER seeded during standard migrations or database seeding.
     */
    public function run(): void
    {
        $this->call([
            EssentialDataSeeder::class,
        ]);
    }
}
