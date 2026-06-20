<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\Concerns\RespondsWithJson;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ResultBatchResource;
use App\Http\Resources\Api\V1\ResultReportResource;
use App\Http\Resources\Api\V1\SectionResource;
use App\Models\ResultBatch;
use App\Services\MobileApiService;
use App\Services\ResultService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ResultController extends Controller
{
    use RespondsWithJson;

    public function classes(Request $request, MobileApiService $mobileApi, ResultService $results): JsonResponse
    {
        $student = $this->resolveStudent(
            $request,
            $mobileApi,
            $request->string('student_uuid')->toString() ?: null,
        );
        $sections = $results->classSectionOptionsForStudent($student);

        $request->attributes->set('current_section_id', $student->section_id);

        return $this->success(SectionResource::collection($sections));
    }

    public function index(Request $request, MobileApiService $mobileApi, ResultService $results): JsonResponse
    {
        $validated = $request->validate([
            'section_id' => ['required', 'integer'],
            'student_uuid' => ['nullable', 'uuid'],
        ]);

        $student = $this->resolveStudent($request, $mobileApi, $validated['student_uuid'] ?? null);
        $batches = $results->publishedForStudent($student, (int) $validated['section_id']);

        return $this->success(ResultBatchResource::collection($batches));
    }

    public function show(Request $request, string $batchUuid, MobileApiService $mobileApi, ResultService $results): JsonResponse
    {
        $student = $this->resolveStudent($request, $mobileApi, $request->string('student_uuid')->toString() ?: null);

        $batch = ResultBatch::withoutGlobalScopes()
            ->where('uuid', $batchUuid)
            ->where('is_published', true)
            ->firstOrFail();

        abort_unless($request->user()->can('viewPublished', $batch), 403);

        $report = $results->studentReportData($batch, $student);
        abort_unless($report, 404, 'No published result found for this student.');

        return $this->success(new ResultReportResource($report));
    }

    protected function resolveStudent(Request $request, MobileApiService $mobileApi, ?string $studentUuid = null): \App\Models\Student
    {
        $user = $request->user();

        if ($user->hasRole('student')) {
            return $mobileApi->studentForUser($user);
        }

        if ($user->hasRole('parent')) {
            abort_unless($studentUuid, 422, 'student_uuid is required for parent accounts.');
            $parent = $mobileApi->parentForUser($user);

            return $mobileApi->childForParent($parent, $studentUuid);
        }

        abort(403, 'Results are available to student and parent accounts only.');
    }
}
