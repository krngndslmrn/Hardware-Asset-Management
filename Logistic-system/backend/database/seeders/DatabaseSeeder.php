<?php

namespace Database\Seeders;

use App\Models\Driver;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Optional sample data: php artisan db:seed */
    public function run(): void
    {
        foreach ([
            ['name' => 'Juan Dela Cruz', 'phone' => '0917 000 0001', 'vehicle' => 'Motorcycle', 'plate' => 'ABC 1234'],
            ['name' => 'Maria Santos', 'phone' => '0917 000 0002', 'vehicle' => 'Van', 'plate' => 'XYZ 5678'],
            ['name' => 'Pedro Reyes', 'phone' => '0917 000 0003', 'vehicle' => 'Truck', 'plate' => 'TRK 9012'],
        ] as $driver) {
            Driver::firstOrCreate(['name' => $driver['name']], $driver);
        }
    }
}
