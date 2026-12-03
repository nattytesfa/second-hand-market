<?php

namespace Database\Factories;

use App\Enums\AreaType;
use App\Models\Area;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Area>
 */
class AreaFactory extends Factory
{
    protected $model = Area::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name_en' => '[SAMPLE] '.ucwords($name),
            'name_am' => '[ናሙና] '.$name,
            'name_om' => '[Fakkeenya] '.$name,
            'parent_id' => null,
            'type' => AreaType::SubCity,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    public function kebele(?Area $parent = null): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => AreaType::Kebele,
            'parent_id' => $parent?->id,
        ]);
    }

    public function neighborhood(?Area $parent = null): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => AreaType::Neighborhood,
            'parent_id' => $parent?->id,
        ]);
    }

    public function childOf(Area $parent): static
    {
        return $this->state(fn (array $attributes) => [
            'parent_id' => $parent->id,
        ]);
    }
}
