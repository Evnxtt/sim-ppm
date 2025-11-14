<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DummyDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Only run proposal, contract, and other transactional data seeders
        // These should only be run once during initial setup
        $this->call([
            ProposalTableSeeder::class,           // Create sample proposals
            KontrakPencairanTableSeeder::class,   // Create sample contracts and payments
            DokumenNotifikasiTableSeeder::class,  // Create sample documents and notifications
        ]);
    }
}