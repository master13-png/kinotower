<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Боевик', 'Драма', 'Комедия', 'Документальное кино', 'Фантастика'] as $name) {
            Category::withTrashed()->firstOrCreate(['name' => $name, 'parent_id' => null]);
        }
    }
}
