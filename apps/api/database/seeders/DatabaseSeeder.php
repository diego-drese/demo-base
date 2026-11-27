<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // O primeiro Administrador não vem de seed: `make admin-create EMAIL=...` (manda o link de primeiro acesso).
        $this->call(TermsSeeder::class);
    }
}
