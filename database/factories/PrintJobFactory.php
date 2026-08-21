<?php

namespace Database\Factories;

use App\Enums\PrintJobStatus;
use App\Enums\PrintMaterial;
use App\Enums\PrintPriority;
use App\Models\PrintJob;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PrintJob>
 */
class PrintJobFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $status = fake()->randomElement(PrintJobStatus::cases())->value;
        $startedAt = in_array($status, ['printing', 'completed', 'failed'], true)
            ? fake()->dateTimeBetween('-1 week', 'now')
            : null;

        return [
            'name' => fake()->sentence(3),
            'description' => fake()->optional()->sentence(),
            'model_filename' => fake()->slug().'.'.fake()->randomElement(['stl', 'obj', '3mf']),
            'material' => fake()->randomElement(PrintMaterial::cases())->value,
            'color' => fake()->safeColorName(),
            'quantity' => fake()->numberBetween(1, 10),
            'priority' => fake()->randomElement(PrintPriority::cases())->value,
            'status' => $status,
            'estimated_minutes' => fake()->numberBetween(15, 1440),
            'due_at' => fake()->optional()->dateTimeBetween('now', '+2 months'),
            'started_at' => $startedAt,
            'completed_at' => $status === PrintJobStatus::Completed->value
                ? fake()->dateTimeBetween($startedAt, 'now')
                : null,
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
