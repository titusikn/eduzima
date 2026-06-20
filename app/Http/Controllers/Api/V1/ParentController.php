<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\Concerns\RespondsWithJson;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\FeeResource;
use App\Http\Resources\Api\V1\StudentResource;
use App\Models\Fee;
use App\Services\MobileApiService;
use App\Services\ParentPortalService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParentController extends Controller
{
    use RespondsWithJson;

    public function dashboard(Request $request, MobileApiService $mobileApi, ParentPortalService $portal): JsonResponse
    {
        $parent = $mobileApi->parentForUser($request->user());
        $overview = $portal->dashboardOverview($parent, []);

        return $this->success([
            'children' => StudentResource::collection($overview['children']),
            'attendance_rate' => $overview['attendance_rate'],
            'fees_due' => $overview['fees_due'],
            'homework_due' => $overview['homework_due'],
            'unread_notifications' => $overview['unread_notifications'],
            'latest_results' => collect($overview['latest_results'])->map(fn (array $item) => [
                'student' => new StudentResource($item['student']),
                'batch_title' => $item['batch']?->title,
                'average' => $item['summary']->average,
                'overall_grade' => $item['summary']->overall_grade,
            ])->values(),
        ]);
    }

    public function children(Request $request, MobileApiService $mobileApi, ParentPortalService $portal): JsonResponse
    {
        $parent = $mobileApi->parentForUser($request->user());

        return $this->success(StudentResource::collection($portal->children($parent)));
    }

    public function showChild(Request $request, string $studentUuid, MobileApiService $mobileApi): JsonResponse
    {
        $parent = $mobileApi->parentForUser($request->user());
        $student = $mobileApi->childForParent($parent, $studentUuid);

        return $this->success(new StudentResource($student));
    }

    public function childAttendance(
        Request $request,
        string $studentUuid,
        MobileApiService $mobileApi,
        ParentPortalService $portal,
    ): JsonResponse {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $parent = $mobileApi->parentForUser($request->user());
        $student = $mobileApi->childForParent($parent, $studentUuid);
        $from = isset($validated['from']) ? Carbon::parse($validated['from']) : now()->startOfMonth();
        $to = isset($validated['to']) ? Carbon::parse($validated['to']) : now();

        $rows = $portal->attendanceByChild([$student->id], $from, $to);
        $row = $rows->first();

        return $this->success([
            'student' => new StudentResource($student),
            'rate' => $row['rate'] ?? null,
            'records' => ($row['records'] ?? collect())->map(fn ($record) => [
                'date' => $record->date->toDateString(),
                'status' => $record->status->value,
                'remarks' => $record->remarks,
            ])->values(),
        ]);
    }

    public function fees(Request $request, MobileApiService $mobileApi, ParentPortalService $portal): JsonResponse
    {
        $parent = $mobileApi->parentForUser($request->user());
        $studentIds = $portal->children($parent)->pluck('id')->all();

        $fees = Fee::withoutGlobalScopes()
            ->where('school_id', $parent->school_id)
            ->whereIn('student_id', $studentIds)
            ->with(['student.section.schoolClass', 'feeStructure'])
            ->latest('due_date')
            ->paginate(20);

        return $this->success([
            'items' => FeeResource::collection($fees),
            'meta' => [
                'current_page' => $fees->currentPage(),
                'last_page' => $fees->lastPage(),
                'per_page' => $fees->perPage(),
                'total' => $fees->total(),
            ],
        ]);
    }
}
