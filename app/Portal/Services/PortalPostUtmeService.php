<?php

namespace App\Portal\Services;

use App\Portal\Enums\PortalExamAttemptStatus;
use App\Portal\Enums\PortalExamType;
use App\Portal\Models\PortalDepartment;
use App\Portal\Models\PortalExamAttempt;
use App\Portal\Models\PortalExamPack;
use App\Portal\Models\PortalExamSubject;
use App\Portal\Models\PortalFaculty;
use App\Portal\Models\PortalQuestion;
use App\Portal\Models\PortalUniversity;
use App\Portal\Models\PortalUser;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class PortalPostUtmeService
{
    public function __construct(
        protected PortalCbtExamService $exams,
        protected PortalPastQuestionService $pastQuestions,
        protected PortalResultService $results,
        protected PortalEntitlementService $entitlements,
    ) {}

    /**
     * @return Collection<int, PortalUniversity>
     */
    public function activeUniversities(): Collection
    {
        return PortalUniversity::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    public function paginateUniversities(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = PortalUniversity::query()
            ->withCount(['faculties', 'packs']);

        if (! empty($filters['search'])) {
            $term = '%'.$filters['search'].'%';
            $query->where(function ($query) use ($term) {
                $query->where('name', 'ilike', $term)
                    ->orWhere('code', 'ilike', $term);
            });
        }

        return $query->orderBy('sort_order')->orderBy('name')->paginate($perPage);
    }

    /**
     * @return Collection<int, PortalFaculty>
     */
    public function facultiesForUniversity(?int $universityId): Collection
    {
        if (! $universityId) {
            return collect();
        }

        return PortalFaculty::query()
            ->where('university_id', $universityId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, PortalDepartment>
     */
    public function departmentsForFaculty(?int $facultyId): Collection
    {
        if (! $facultyId) {
            return collect();
        }

        return PortalDepartment::query()
            ->where('faculty_id', $facultyId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    public function saveUniversity(array $data, ?PortalUniversity $university = null): PortalUniversity
    {
        $name = trim($data['name']);
        $code = strtoupper(trim($data['code'] ?? ''));
        $slug = $data['slug'] ?? Str::slug($name);

        if ($university) {
            $university->update([
                'name' => $name,
                'code' => $code ?: $university->code,
                'slug' => $slug,
                'description' => $data['description'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
                'sort_order' => (int) ($data['sort_order'] ?? $university->sort_order),
            ]);

            return $university->fresh();
        }

        return PortalUniversity::query()->create([
            'name' => $name,
            'code' => $code ?: strtoupper(Str::substr($slug, 0, 16)),
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
    }

    public function saveFaculty(array $data, ?PortalFaculty $faculty = null): PortalFaculty
    {
        $name = trim($data['name']);
        $slug = $data['slug'] ?? Str::slug($name);

        if ($faculty) {
            $faculty->update([
                'name' => $name,
                'slug' => $slug,
                'is_active' => (bool) ($data['is_active'] ?? true),
                'sort_order' => (int) ($data['sort_order'] ?? $faculty->sort_order),
            ]);

            return $faculty->fresh();
        }

        return PortalFaculty::query()->create([
            'university_id' => (int) $data['university_id'],
            'name' => $name,
            'slug' => $slug,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
    }

    public function saveDepartment(array $data, ?PortalDepartment $department = null): PortalDepartment
    {
        $name = trim($data['name']);
        $slug = $data['slug'] ?? Str::slug($name);

        if ($department) {
            $department->update([
                'name' => $name,
                'slug' => $slug,
                'is_active' => (bool) ($data['is_active'] ?? true),
                'sort_order' => (int) ($data['sort_order'] ?? $department->sort_order),
            ]);

            return $department->fresh();
        }

        return PortalDepartment::query()->create([
            'faculty_id' => (int) $data['faculty_id'],
            'name' => $name,
            'slug' => $slug,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
    }

    /**
     * @return list<int>
     */
    public function availableYears(): array
    {
        $years = $this->catalogPacksQuery()
            ->get()
            ->map(fn (PortalExamPack $pack) => $pack->effectiveYear())
            ->filter()
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        if ($years !== []) {
            return array_map('intval', $years);
        }

        $latest = (int) date('Y');

        return range($latest, $latest - 5);
    }

    public function defaultCatalogYear(): int
    {
        $years = $this->availableYears();

        return $years[0] ?? (int) date('Y');
    }

    public function ensurePostUtmePack(
        int $universityId,
        int $facultyId,
        int $departmentId,
        int $year,
        int $subjectId,
    ): PortalExamPack {
        $university = PortalUniversity::query()->findOrFail($universityId);
        $faculty = PortalFaculty::query()->findOrFail($facultyId);
        $department = PortalDepartment::query()->findOrFail($departmentId);
        $subject = PortalExamSubject::query()->findOrFail($subjectId);

        $slug = Str::slug("post-utme-{$university->code}-{$faculty->slug}-{$department->slug}-{$year}-{$subject->slug}");

        $pack = PortalExamPack::query()->firstOrCreate(
            ['slug' => $slug],
            [
                'university_id' => $universityId,
                'faculty_id' => $facultyId,
                'department_id' => $departmentId,
                'subject_id' => $subjectId,
                'exam_type' => PortalExamType::PostUtme,
                'title' => "{$university->code} {$year} — {$department->name} ({$subject->name})",
                'description' => "Post-UTME past questions for {$university->name}, {$department->name}, {$year}.",
                'year' => $year,
                'institution' => $university->name,
                'duration_minutes' => (int) config('cbt_portal.post_utme.timed_duration_minutes', 60),
                'is_published' => true,
                'requires_entitlement' => false,
                'shuffle_questions' => true,
                'shuffle_options' => true,
                'require_fullscreen' => false,
                'warning_limit' => 5,
                'max_attempts' => 99,
            ]
        );

        if (! $pack->university_id) {
            $pack->update([
                'university_id' => $universityId,
                'faculty_id' => $facultyId,
                'department_id' => $departmentId,
            ]);
        }

        $this->exams->syncPackStats($pack->fresh());

        return $pack->fresh(['subject', 'university', 'faculty', 'department']);
    }

    public function paginatePostUtmeQuestions(
        int $universityId,
        int $facultyId,
        int $departmentId,
        int $year,
        ?int $subjectId = null,
        array $filters = [],
        int $perPage = 15,
    ): LengthAwarePaginator {
        $query = PortalQuestion::query()
            ->with(['subject', 'pack.university', 'pack.department', 'options'])
            ->whereHas('pack', function ($q) use ($universityId, $facultyId, $departmentId, $year) {
                $q->where('exam_type', PortalExamType::PostUtme)
                    ->where('university_id', $universityId)
                    ->where('faculty_id', $facultyId)
                    ->where('department_id', $departmentId)
                    ->where('year', $year);
            });

        if ($subjectId) {
            $query->where('subject_id', $subjectId);
        }

        if (! empty($filters['search'])) {
            $query->where('body', 'ilike', '%'.$filters['search'].'%');
        }

        return $query->orderBy('sort_order')->latest('id')->paginate($perPage);
    }

    public function savePostUtmeQuestion(
        int $universityId,
        int $facultyId,
        int $departmentId,
        int $year,
        array $data,
        ?PortalQuestion $question = null,
    ): PortalQuestion {
        $pack = $this->ensurePostUtmePack($universityId, $facultyId, $departmentId, $year, (int) $data['subject_id']);

        return $this->exams->saveQuestion(array_merge($data, [
            'pack_id' => $pack->id,
        ]), $question);
    }

    /**
     * @return Collection<int, PortalExamPack>
     */
    public function publishedPacks(
        ?int $universityId = null,
        ?int $facultyId = null,
        ?int $departmentId = null,
        ?int $year = null,
        ?int $subjectId = null,
    ): Collection {
        $packs = $this->catalogPacksQuery($universityId, $facultyId, $departmentId, $subjectId)->get();

        if ($year) {
            $packs = $packs->filter(fn (PortalExamPack $pack) => $pack->effectiveYear() === $year);
        }

        return $packs
            ->sortByDesc(fn (PortalExamPack $pack) => $pack->effectiveYear() ?? 0)
            ->sortBy('title')
            ->values();
    }

    /**
     * Post-UTME past packs plus published mock exams from the Post-UTME mock category.
     *
     * @return \Illuminate\Database\Eloquent\Builder<PortalExamPack>
     */
    protected function catalogPacksQuery(
        ?int $universityId = null,
        ?int $facultyId = null,
        ?int $departmentId = null,
        ?int $subjectId = null,
    ): \Illuminate\Database\Eloquent\Builder {
        $mockCategory = $this->entitlements->mockCategoryForPastExamType(PortalExamType::PostUtme);

        return PortalExamPack::query()
            ->with(['subject', 'university', 'faculty', 'department', 'category'])
            ->where('is_published', true)
            ->where('question_count', '>', 0)
            ->when($subjectId, fn ($query) => $query->where('subject_id', $subjectId))
            ->where(function ($query) use ($mockCategory, $universityId, $facultyId, $departmentId) {
                $query->where(function ($query) use ($universityId, $facultyId, $departmentId) {
                    $query->where('exam_type', PortalExamType::PostUtme);
                    $this->applyInstitutionFilters($query, $universityId, $facultyId, $departmentId);
                });

                if ($mockCategory) {
                    $query->orWhere(function ($query) use ($mockCategory, $universityId, $facultyId, $departmentId) {
                        $query->where('exam_type', PortalExamType::Mock)
                            ->where('category_id', $mockCategory->id);
                        $this->applyInstitutionFilters($query, $universityId, $facultyId, $departmentId, allowUnset: true);
                    });
                }
            });
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<PortalExamPack>  $query
     */
    protected function applyInstitutionFilters(
        \Illuminate\Database\Eloquent\Builder $query,
        ?int $universityId,
        ?int $facultyId,
        ?int $departmentId,
        bool $allowUnset = false,
    ): void {
        if ($universityId) {
            if ($allowUnset) {
                $query->where(function ($query) use ($universityId) {
                    $query->where('university_id', $universityId)
                        ->orWhereNull('university_id');
                });
            } else {
                $query->where('university_id', $universityId);
            }
        }

        if ($facultyId) {
            if ($allowUnset) {
                $query->where(function ($query) use ($facultyId) {
                    $query->where('faculty_id', $facultyId)
                        ->orWhereNull('faculty_id');
                });
            } else {
                $query->where('faculty_id', $facultyId);
            }
        }

        if ($departmentId) {
            if ($allowUnset) {
                $query->where(function ($query) use ($departmentId) {
                    $query->where('department_id', $departmentId)
                        ->orWhereNull('department_id');
                });
            } else {
                $query->where('department_id', $departmentId);
            }
        }
    }

    /**
     * @return list<array{pack: PortalExamPack, score: int, reasons: list<string>}>
     */
    public function smartRecommendations(
        PortalUser $user,
        ?int $universityId = null,
        ?int $facultyId = null,
        ?int $departmentId = null,
        ?int $year = null,
        int $limit = 5,
    ): array {
        $packs = $this->publishedPacks($universityId, $facultyId, $departmentId, $year);

        if ($packs->isEmpty() && $universityId) {
            $packs = $this->publishedPacks($universityId, $facultyId, null, $year);
        }

        if ($packs->isEmpty() && $universityId) {
            $packs = $this->publishedPacks($universityId, null, null, $year);
        }

        $weakSubjectIds = $this->userWeakSubjectIds($user);
        $attemptedPackIds = PortalExamAttempt::query()
            ->where('user_id', $user->id)
            ->pluck('pack_id')
            ->unique();

        $currentYear = (int) date('Y');

        return $packs->map(function (PortalExamPack $pack) use (
            $weakSubjectIds,
            $attemptedPackIds,
            $currentYear,
            $departmentId,
            $facultyId,
            $universityId,
        ) {
            $score = 0;
            $reasons = [];

            if ($pack->year) {
                $age = max(0, $currentYear - (int) $pack->year);
                $recencyScore = max(0, 30 - ($age * 5));
                $score += $recencyScore;
                if ($recencyScore >= 20) {
                    $reasons[] = 'Recent past paper';
                }
            }

            $volScore = min(25, (int) ($pack->question_count * 2.5));
            $score += $volScore;
            if ($pack->question_count >= 5) {
                $reasons[] = 'Large question pool';
            }

            if ($departmentId && $pack->department_id === $departmentId) {
                $score += 20;
                $reasons[] = 'Exact department match';
            } elseif ($facultyId && $pack->faculty_id === $facultyId) {
                $score += 12;
                $reasons[] = 'Faculty match';
            } elseif ($universityId && $pack->university_id === $universityId) {
                $score += 6;
            }

            if ($pack->subject_id && in_array($pack->subject_id, $weakSubjectIds, true)) {
                $score += 25;
                $reasons[] = 'Targets your weak area';
            }

            if (! $attemptedPackIds->contains($pack->id)) {
                $score += 15;
                $reasons[] = 'Not attempted yet';
            }

            if ($reasons === []) {
                $reasons[] = 'Popular practice set';
            }

            return [
                'pack' => $pack,
                'score' => $score,
                'reasons' => array_slice(array_values(array_unique($reasons)), 0, 3),
            ];
        })
            ->sortByDesc('score')
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * @return list<int>
     */
    protected function userWeakSubjectIds(PortalUser $user): array
    {
        $performance = $this->results->subjectPerformanceForUser($user);
        $weakNames = collect($performance)
            ->filter(fn (array $row) => $row['average'] < 55)
            ->pluck('subject')
            ->all();

        if ($weakNames === []) {
            return [];
        }

        return PortalExamSubject::query()
            ->whereIn('name', $weakNames)
            ->pluck('id')
            ->all();
    }

    public function startPractice(PortalExamPack $pack, PortalUser $user, \App\Portal\Enums\PortalPracticeMode $mode): PortalExamAttempt
    {
        abort_unless($pack->exam_type === PortalExamType::PostUtme, 422, 'Not a Post-UTME past question pack.');

        return $this->pastQuestions->startPractice($pack, $user, $mode);
    }

    /**
     * @return list<array{rank: int, name: string, score: int, max_score: int, percentage: float, submitted_at: string|null}>
     */
    public function leaderboard(PortalExamPack $pack, int $limit = 10): array
    {
        return $this->pastQuestions->leaderboard($pack, $limit);
    }
}
