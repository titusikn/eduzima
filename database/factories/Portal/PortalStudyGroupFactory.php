<?php

namespace Database\Factories\Portal;

use App\Portal\Enums\PortalStudyGroupVisibility;
use App\Portal\Models\PortalStudyGroup;
use App\Portal\Models\PortalUser;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PortalStudyGroup>
 */
class PortalStudyGroupFactory extends Factory
{
    protected $model = PortalStudyGroup::class;

    public function definition(): array
    {
        $prefix = fake()->randomElement([
            'JAMB', 'WAEC', 'NECO', 'Post-UTME', 'UNILAG', 'Medical', 'Engineering',
            'Law', 'Accounting', 'Computer Science', '2026', '2027', 'Aspirants',
        ]);
        $name = $prefix.' '.fake()->words(3, true);

        return [
            'uuid' => (string) Str::uuid(),
            'owner_id' => 1,
            'name' => ucwords($name),
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(8)),
            'description' => fake()->paragraph(3),
            'exam_focus' => fake()->randomElement(['JAMB', 'WAEC', 'Post-UTME', 'UNILAG', 'Medical', 'Engineering', 'General']),
            'visibility' => fake()->randomElement([
                PortalStudyGroupVisibility::Public,
                PortalStudyGroupVisibility::Public,
                PortalStudyGroupVisibility::InviteOnly,
            ]),
            'members_count' => 1,
            'resources_count' => fake()->numberBetween(0, 5),
            'max_members' => fake()->randomElement([30, 50, 75, 100]),
            'is_active' => true,
        ];
    }
}
