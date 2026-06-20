<?php

namespace Database\Seeders;

use App\Portal\Database\PortalQuestionBulkGenerator;
use App\Portal\Enums\PortalExamType;
use App\Portal\Enums\PortalStudyGroupMemberRole;
use App\Portal\Enums\PortalStudyGroupVisibility;
use App\Portal\Enums\PortalUserRole;
use App\Portal\Models\PortalExamPack;
use App\Portal\Models\PortalExamSubject;
use App\Portal\Models\PortalQuestion;
use App\Portal\Models\PortalQuestionOption;
use App\Portal\Models\PortalStudyGroup;
use App\Portal\Models\PortalStudyGroupMember;
use App\Portal\Models\PortalUser;
use App\Portal\Services\PortalCbtExamService;
use Database\Factories\Portal\PortalCommunityPostFactory;
use Database\Factories\Portal\PortalExamPackFactory;
use Database\Factories\Portal\PortalExamSubjectFactory;
use Database\Factories\Portal\PortalStudyGroupFactory;
use Database\Factories\Portal\PortalUserFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PortalBulkDataSeeder extends Seeder
{
    public function run(): void
    {
        $counts = config('cbt_portal.seed', []);
        $targetSubjects = (int) ($counts['subjects'] ?? 25);
        $targetExams = (int) ($counts['exams'] ?? 120);
        $targetQuestions = (int) ($counts['questions'] ?? 10000);
        $targetStudents = (int) ($counts['students'] ?? 500);
        $targetGroups = (int) ($counts['groups'] ?? 55);
        $targetPosts = (int) ($counts['community_posts'] ?? 1000);

        $connection = config('cbt_portal.database_connection', 'cbt_portal');

        Model::withoutEvents(function () use (
            $connection,
            $targetSubjects,
            $targetExams,
            $targetQuestions,
            $targetStudents,
            $targetGroups,
            $targetPosts,
        ) {
            $this->command?->info('Portal bulk seed — subjects…');
            $this->seedSubjects($targetSubjects);

            $this->command?->info('Portal bulk seed — exam packs…');
            $this->seedExamPacks($targetExams);

            $this->command?->info("Portal bulk seed — {$targetQuestions} questions (chunked)…");
            $this->seedQuestions($connection, $targetQuestions);

            $this->command?->info('Portal bulk seed — syncing exam statistics…');
            $this->syncAllPackStats();

            $this->command?->info("Portal bulk seed — {$targetStudents} students…");
            $students = $this->seedStudents($targetStudents);

            $this->command?->info("Portal bulk seed — {$targetGroups} study groups…");
            $this->seedStudyGroups($targetGroups, $students);

            $this->command?->info("Portal bulk seed — {$targetPosts} community posts…");
            $this->seedCommunityPosts($targetPosts, $students);
        });

        $this->printSummary();
    }

    protected function seedSubjects(int $target): void
    {
        $preset = [
            'Mathematics', 'English Language', 'Physics', 'Chemistry', 'Biology',
            'Economics', 'Government', 'Literature in English', 'Geography', 'Commerce',
            'Financial Accounting', 'Christian Religious Studies', 'Islamic Religious Studies',
            'Further Mathematics', 'Agricultural Science', 'Technical Drawing',
            'Food and Nutrition', 'Civic Education', 'Computer Studies', 'Marketing',
            'History', 'French', 'Hausa', 'Yoruba', 'Igbo',
        ];

        foreach ($preset as $i => $name) {
            PortalExamSubject::query()->firstOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'uuid' => (string) Str::uuid(),
                    'name' => $name,
                    'exam_type' => fake()->randomElement(PortalExamType::cases())->value,
                    'is_active' => true,
                    'sort_order' => $i + 1,
                ]
            );
        }

        $existing = PortalExamSubject::query()->count();
        if ($existing < $target) {
            PortalExamSubjectFactory::new()->count($target - $existing)->create();
        }
    }

    protected function seedExamPacks(int $target): void
    {
        $existing = PortalExamPack::query()->count();
        if ($existing >= $target) {
            return;
        }

        PortalExamPackFactory::new()
            ->count($target - $existing)
            ->create();
    }

    protected function seedQuestions(string $connection, int $target): void
    {
        $existing = PortalQuestion::query()->count();
        $remaining = max(0, $target - $existing);

        if ($remaining === 0) {
            return;
        }

        $packs = PortalExamPack::query()
            ->where('is_published', true)
            ->get(['id', 'subject_id']);

        if ($packs->isEmpty()) {
            $this->command?->warn('No exam packs found — skipping questions.');

            return;
        }

        $perPack = (int) ceil($remaining / max(1, $packs->count()));
        $created = 0;
        $chunkQuestions = [];
        $chunkOptions = [];
        $questionIdMap = [];

        while ($created < $remaining) {
            foreach ($packs as $pack) {
                if ($created >= $remaining) {
                    break;
                }

                $sort = PortalQuestion::query()->where('pack_id', $pack->id)->count() + 1;
                $generated = PortalQuestionBulkGenerator::make(
                    $pack->id,
                    $pack->subject_id ?? PortalExamSubject::query()->value('id'),
                    $sort
                );

                $chunkQuestions[] = $generated['question'];
                $questionIdMap[] = $generated['options'];
                $created++;

                if (count($chunkQuestions) >= 250) {
                    $this->flushQuestionChunk($connection, $chunkQuestions, $questionIdMap);
                    $chunkQuestions = [];
                    $questionIdMap = [];
                    $this->command?->getOutput()?->write('.');
                }
            }
        }

        if ($chunkQuestions !== []) {
            $this->flushQuestionChunk($connection, $chunkQuestions, $questionIdMap);
        }

        $this->command?->newLine();
    }

    /**
     * @param  list<array<string, mixed>>  $questions
     * @param  list<list<array<string, mixed>>>  $optionsPerQuestion
     */
    protected function flushQuestionChunk(string $connection, array $questions, array $optionsPerQuestion): void
    {
        DB::connection($connection)->table('portal_questions')->insert($questions);

        $uuids = array_column($questions, 'uuid');
        $idByUuid = PortalQuestion::query()
            ->whereIn('uuid', $uuids)
            ->pluck('id', 'uuid');

        $optionRows = [];
        foreach ($questions as $index => $question) {
            $questionId = $idByUuid[$question['uuid']] ?? null;
            if (! $questionId) {
                continue;
            }

            foreach ($optionsPerQuestion[$index] as $option) {
                $optionRows[] = array_merge($option, ['question_id' => $questionId]);
            }
        }

        foreach (array_chunk($optionRows, 1000) as $chunk) {
            DB::connection($connection)->table('portal_question_options')->insert($chunk);
        }
    }

    protected function syncAllPackStats(): void
    {
        $service = app(PortalCbtExamService::class);

        PortalExamPack::query()->select('id')->chunkById(50, function ($packs) use ($service) {
            foreach ($packs as $pack) {
                $service->syncPackStats(PortalExamPack::query()->find($pack->id));
            }
        });
    }

    /**
     * @return \Illuminate\Support\Collection<int, PortalUser>
     */
    protected function seedStudents(int $target): \Illuminate\Support\Collection
    {
        $existing = PortalUser::query()->where('role', PortalUserRole::Student)->count();
        $toCreate = max(0, $target - $existing);

        if ($toCreate > 0) {
            PortalUserFactory::new()->student()->count($toCreate)->create();
        }

        return PortalUser::query()->where('role', PortalUserRole::Student)->get();
    }

    /**
     * @param  \Illuminate\Support\Collection<int, PortalUser>  $students
     */
    protected function seedStudyGroups(int $target, $students): void
    {
        $existing = PortalStudyGroup::query()->count();
        $toCreate = max(0, $target - $existing);

        if ($toCreate === 0 || $students->isEmpty()) {
            return;
        }

        $now = now();

        for ($i = 0; $i < $toCreate; $i++) {
            $owner = $students->random();
            $group = PortalStudyGroupFactory::new()->create([
                'owner_id' => $owner->id,
            ]);

            $memberRows = [[
                'group_id' => $group->id,
                'user_id' => $owner->id,
                'role' => PortalStudyGroupMemberRole::Owner->value,
                'joined_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]];

            $available = $students->where('id', '!=', $owner->id);
            $memberCount = min(fake()->numberBetween(3, 12), $available->count());
            $extra = $memberCount > 0 ? $available->random($memberCount) : collect();

            foreach ($extra as $member) {
                $memberRows[] = [
                    'group_id' => $group->id,
                    'user_id' => $member->id,
                    'role' => PortalStudyGroupMemberRole::Member->value,
                    'joined_at' => $now,
                    'updated_at' => $now,
                    'created_at' => $now,
                ];
            }

            DB::connection(config('cbt_portal.database_connection'))
                ->table('portal_study_group_members')
                ->insert($memberRows);

            $group->update([
                'members_count' => count($memberRows),
                'visibility' => PortalStudyGroupVisibility::Public->value,
            ]);
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, PortalUser>  $students
     */
    protected function seedCommunityPosts(int $target, $students): void
    {
        $existing = \App\Portal\Models\PortalCommunityPost::query()->count();
        $toCreate = max(0, $target - $existing);

        if ($toCreate === 0 || $students->isEmpty()) {
            return;
        }

        $studentIds = $students->pluck('id')->all();

        foreach (array_chunk(range(1, $toCreate), 200) as $chunk) {
            $rows = [];
            $now = now();

            foreach ($chunk as $_) {
                $post = PortalCommunityPostFactory::new()->make([
                    'user_id' => fake()->randomElement($studentIds),
                ]);
                $attrs = $post->getAttributes();
                $attrs['category'] = $post->category?->value ?? $attrs['category'];
                $attrs['uuid'] = (string) Str::uuid();
                $attrs['deleted_at'] = null;
                $attrs['created_at'] = fake()->dateTimeBetween('-6 months', 'now');
                $attrs['updated_at'] = $now;
                $rows[] = $attrs;
            }

            DB::connection(config('cbt_portal.database_connection'))
                ->table('portal_community_posts')
                ->insert($rows);
        }
    }

    protected function printSummary(): void
    {
        $this->command?->info('Portal bulk seed complete.');
        $this->command?->table(
            ['Entity', 'Count'],
            [
                ['Subjects', PortalExamSubject::query()->count()],
                ['Exam packs', PortalExamPack::query()->count()],
                ['Questions', PortalQuestion::query()->count()],
                ['Question options', PortalQuestionOption::query()->count()],
                ['Students', PortalUser::query()->where('role', PortalUserRole::Student)->count()],
                ['Study groups', PortalStudyGroup::query()->count()],
                ['Community posts', \App\Portal\Models\PortalCommunityPost::query()->count()],
            ]
        );
    }
}
