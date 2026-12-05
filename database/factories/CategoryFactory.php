<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Category>
 */
class CategoryFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Category::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $icons = [
            'fas fa-car',
            'fas fa-book',
            'fas fa-graduation-cap',
            'fas fa-certificate',
            'fas fa-check-circle',
            'fas fa-question-circle',
            'fas fa-road',
            'fas fa-traffic-cone',
            'fas fa-shield-alt',
            'fas fa-award'
        ];

        $colors = [
            '#3498db', // Blue
            '#2ecc71', // Green
            '#e74c3c', // Red
            '#f39c12', // Orange
            '#9b59b6', // Purple
            '#1abc9c', // Turquoise
            '#34495e', // Dark Gray
            '#e67e22', // Dark Orange
            '#95a5a6', // Gray
            '#16a085', // Dark Turquoise
        ];

        return [
            'name' => fake()->words(2, true),
            'description' => fake()->sentence(),
            'type' => fake()->randomElement(['EXAM', 'QUESTION']),
            'icon' => fake()->randomElement($icons),
            'color' => fake()->randomElement($colors),
        ];
    }
}