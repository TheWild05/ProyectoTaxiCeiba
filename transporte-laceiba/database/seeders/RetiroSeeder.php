<?php

namespace Database\Seeders;

use App\Models\Conductor;
use App\Models\Retiro;
use Illuminate\Database\Seeder;

class RetiroSeeder extends Seeder
{
    public function run(): void
    {
        Conductor::all()->each(function ($conductor) {
            Retiro::factory()->count(2)->create(['conductor_id' => $conductor->id]);
        });
    }
}