<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Factory;

class FactorySeeder extends Seeder
{
    public function run(): void
    {
        Factory::firstOrCreate(['name' => 'Megamorph  Factory 1', 'slug' => 'factory-1']);
        Factory::firstOrCreate(['name' => 'Megamorph Factory 2', 'slug' => 'factory-2']);
    }
}

