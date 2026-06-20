<?php

namespace Database\Factories\Portal;

use App\Portal\Enums\PortalCommunityPostCategory;
use App\Portal\Models\PortalCommunityPost;
use App\Portal\Models\PortalUser;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PortalCommunityPost>
 */
class PortalCommunityPostFactory extends Factory
{
    protected $model = PortalCommunityPost::class;

    public function definition(): array
    {
        $category = fake()->randomElement(PortalCommunityPostCategory::cases());

        return [
            'uuid' => (string) Str::uuid(),
            'user_id' => 1,
            'category' => $category->value,
            'title' => $this->titleFor($category),
            'body' => fake()->paragraphs(fake()->numberBetween(2, 5), true),
            'is_pinned' => fake()->boolean(3),
            'is_locked' => false,
            'views_count' => fake()->numberBetween(0, 5000),
            'comments_count' => fake()->numberBetween(0, 80),
            'likes_count' => fake()->numberBetween(0, 200),
            'shares_count' => fake()->numberBetween(0, 30),
            'reports_count' => 0,
        ];
    }

    protected function titleFor(PortalCommunityPostCategory $category): string
    {
        return match ($category) {
            PortalCommunityPostCategory::Question => fake()->randomElement([
                'How do I improve my JAMB Mathematics score?',
                'Best strategy for Post-UTME English comprehension?',
                'Which topics appear most in Chemistry?',
                'How many hours should I study daily?',
            ]),
            PortalCommunityPostCategory::StudyTip => fake()->randomElement([
                'Timed practice blocks helped me finish early',
                'Use past questions with a 45-minute timer',
                'Review wrong answers the same day',
                'Sleep well before exam day — it matters',
            ]),
            PortalCommunityPostCategory::Experience => fake()->randomElement([
                'My UNILAG Post-UTME experience',
                'What I learned from my first mock CBT',
                'From 180 to 265 in JAMB — my journey',
                'Exam day tips that actually worked',
            ]),
            PortalCommunityPostCategory::Idea => fake()->randomElement([
                'Weekly group quiz challenge',
                'Shared spreadsheet for past question links',
                'Peer tutoring slots in study groups',
                'Monthly mock exam leaderboard',
            ]),
        };
    }
}
