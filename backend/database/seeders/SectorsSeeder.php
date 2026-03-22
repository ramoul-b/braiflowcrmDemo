<?php

namespace Database\Seeders;

use App\Models\Sector;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SectorsSeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            'Technology', 'Finance', 'Healthcare', 'Education', 'Manufacturing', 'Retail', 'Hospitality', 'Real Estate', 'Energy', 'Transportation',
            'Telecommunications', 'Media & Entertainment', 'Professional Services', 'Government', 'Non-profit', 'Agriculture', 'Pharmaceuticals', 'Automotive', 'Construction', 'Logistics',
        ];

        foreach ($names as $name) {
            Sector::query()->firstOrCreate(
                ['name' => $name],
                ['slug' => Str::slug($name)]
            );
        }
    }
}

