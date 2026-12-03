<?php

namespace Database\Factories;

use App\Enums\ItemCondition;
use App\Enums\ItemStatus;
use App\Models\Area;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    protected $model = Item::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'area_id' => Area::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'price' => fake()->randomFloat(2, 100, 150000),
            'is_negotiable' => fake()->boolean(),
            'condition' => fake()->randomElement(ItemCondition::cases()),
            'reason_for_selling' => fake()->optional()->sentence(),
            'purchase_year' => fake()->optional()->numberBetween(2010, (int) date('Y')),
            'attributes' => null,
            'status' => ItemStatus::Pending,
            'rejection_reason' => null,
            'is_featured' => false,
            'featured_until' => null,
            'views' => 0,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ItemStatus::Active,
        ]);
    }

    public function sold(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ItemStatus::Sold,
        ]);
    }

    public function rejected(?string $reason = 'Does not meet guidelines'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ItemStatus::Rejected,
            'rejection_reason' => $reason,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function withAttributes(array $attributes): static
    {
        return $this->state(fn (array $state) => [
            'attributes' => $attributes,
        ]);
    }
}
