<?php

namespace Database\Factories\Portal;

use App\Portal\Enums\PortalExamType;
use App\Portal\Models\PortalExamCategory;
use App\Portal\Models\PortalExamPack;
use App\Portal\Models\PortalExamSubject;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PortalExamPack>
 */
class PortalExamPackFactory extends Factory
{
    protected $model = PortalExamPack::class;

    public function definition(): array
    {
        $subject = PortalExamSubject::query()->inRandomOrder()->first();
        $category = PortalExamCategory::query()->inRandomOrder()->first();
        $examType = fake()->randomElement(PortalExamType::cases());
        $title = fake()->sentence(4);

        return [
            'uuid' => (string) Str::uuid(),
            'category_id' => $category?->id,
            'subject_id' => $subject?->id,
            'exam_type' => $examType->value,
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(10)),
            'description' => fake()->paragraph(2),
            'instructions' => 'Read each question carefully. No external materials. Stay on this tab.',
            'year' => fake()->optional(0.4)->numberBetween(2018, 2026),
            'institution' => fake()->optional(0.3)->randomElement(['UNILAG', 'UNN', 'LASU', 'FUTO']),
            'starts_at' => now()->subDays(fake()->numberBetween(1, 30)),
            'ends_at' => now()->addMonths(fake()->numberBetween(2, 12)),
            'duration_minutes' => fake()->randomElement([30, 45, 60, 90, 120]),
            'questions_to_serve' => fake()->numberBetween(40, 60),
            'question_count' => 0,
            'total_marks' => 0,
            'is_published' => true,
            'requires_entitlement' => fake()->boolean(70),
            'max_attempts' => fake()->numberBetween(1, 3),
            'retake_period_hours' => fake()->randomElement([0, 24, 48]),
            'pass_mark' => fake()->numberBetween(40, 60),
            'warning_limit' => 3,
            'auto_submit_on_warnings' => true,
            'require_fullscreen' => true,
            'shuffle_questions' => true,
            'shuffle_options' => true,
        ];
    }

    public function free(): static
    {
        return $this->state(fn () => [
            'requires_entitlement' => false,
        ]);
    }
}
