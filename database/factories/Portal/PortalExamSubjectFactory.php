<?php

namespace Database\Factories\Portal;

use App\Portal\Enums\PortalExamType;
use App\Portal\Models\PortalExamSubject;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PortalExamSubject>
 */
class PortalExamSubjectFactory extends Factory
{
    protected $model = PortalExamSubject::class;

    public function definition(): array
    {
        $name = fake()->words(3, true);

        return [
            'uuid' => (string) Str::uuid(),
            'exam_type' => fake()->randomElement(PortalExamType::cases())->value,
            'name' => ucwords($name),
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(8)),
            'description' => fake()->optional(0.6)->sentence(12),
            'is_active' => true,
            'sort_order' => fake()->numberBetween(1, 100),
        ];
    }
}
