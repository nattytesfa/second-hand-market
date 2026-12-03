<?php

namespace Database\Factories;

use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    protected $model = Report::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reporter_id' => User::factory(),
            'item_id' => null,
            'reported_user_id' => User::factory(),
            'conversation_id' => null,
            'reason' => fake()->randomElement(Report::reasonsFor(Report::TARGET_USER)),
            'description' => fake()->optional()->sentence(),
            'status' => Report::STATUS_PENDING,
        ];
    }
}
