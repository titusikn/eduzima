<?php

namespace Database\Factories\Portal;

use App\Portal\Enums\PortalUserRole;
use App\Portal\Enums\PortalUserStatus;
use App\Portal\Models\PortalUser;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<PortalUser>
 */
class PortalUserFactory extends Factory
{
    protected $model = PortalUser::class;

    protected static ?string $password = null;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'phone' => fake()->optional(0.7)->numerify('080########'),
            'role' => PortalUserRole::Student,
            'status' => PortalUserStatus::Active,
            'target_exam' => fake()->randomElement(['jamb', 'post_utme', 'both', 'other']),
            'institution_interest' => fake()->optional(0.5)->randomElement([
                'UNILAG', 'UNN', 'OAU', 'UI', 'FUTO', 'LASU', 'UNIPORT', 'ABU',
            ]),
            'email_verified_at' => now(),
        ];
    }

    public function student(): static
    {
        return $this->state(fn () => [
            'role' => PortalUserRole::Student,
            'status' => PortalUserStatus::Active,
        ]);
    }

    public function staff(): static
    {
        return $this->state(fn () => [
            'role' => PortalUserRole::CbtAdministrator,
        ]);
    }

    public function studentSupport(): static
    {
        return $this->state(fn () => [
            'role' => PortalUserRole::StudentSupport,
        ]);
    }
}
