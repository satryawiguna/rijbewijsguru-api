<?php

namespace Database\Factories;

use App\Models\Exam;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Exam>
 */
class ExamFactory extends Factory
{
    protected $model = Exam::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->sentence(3, false),
            'description' => $this->faker->paragraph(),
            'image_url' => $this->faker->optional()->imageUrl(640, 480, 'education'),
            'sequence' => $this->faker->numberBetween(1, 100),
            'passed_minimum_score' => $this->faker->numberBetween(70, 90),
            'category_id' => \App\Models\Category::factory(),
            'published' => $this->faker->boolean(80), // 80% chance of being published
        ];
    }
}