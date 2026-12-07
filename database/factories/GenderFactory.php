<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\Gender> */
class GenderFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->randomElement(['Мужской', 'Женский', 'Не указан'])];
    }
}
