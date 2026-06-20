<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\Concerns\RespondsWithJson;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\StudentResource;
use App\Services\MobileApiService;
use App\Services\StudentPortalService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    use RespondsWithJson;

    public function dashboard(Request $request, MobileApiService $mobileApi, StudentPortalService $portal): JsonResponse
    {
        $student = $mobileApi->studentForUser($request->user());
        $overview = $portal->dashboardOverview($student, $request->user());

        return $this->success([
            'student' => new StudentResource($overview['student']),
            'class_label' => $overview['class_label'],
            'attendance_month' => [
                'total' => $overview['attendance_month']['total'],
                'present' => $overview['attendance_month']['present'],
                'late' => $overview['attendance_month']['late'],
                'absent' => $overview['attendance_month']['absent'],
                'rate' => $overview['attendance_month']['rate'],
            ],
            'latest_result' => $overview['latest_result'] ? [
                'average' => $overview['latest_result']->average,
                'overall_grade' => $overview['latest_result']->overall_grade,
                'batch_title' => $overview['latest_result']->batch?->title,
            ] : null,
            'open_exams' => $overview['open_exams'],
            'pending_assignments' => $overview['pending_assignments'],
            'published_results_count' => $overview['published_results_count'],
            'unread_notifications' => $overview['unread_notifications'],
        ]);
    }

    public function profile(Request $request, MobileApiService $mobileApi): JsonResponse
    {
        $student = $mobileApi->studentForUser($request->user());

        return $this->success(new StudentResource($student));
    }

    public function attendance(Request $request, MobileApiService $mobileApi, StudentPortalService $portal): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $student = $mobileApi->studentForUser($request->user());
        $from = isset($validated['from']) ? Carbon::parse($validated['from']) : now()->startOfMonth();
        $to = isset($validated['to']) ? Carbon::parse($validated['to']) : now();
        $attendance = $portal->attendanceForPeriod($student, $from, $to);

        return $this->success([
            'summary' => collect($attendance)->except('records'),
            'records' => $attendance['records']->map(fn ($record) => [
                'date' => $record->date->toDateString(),
                'status' => $record->status->value,
                'remarks' => $record->remarks,
            ])->values(),
        ]);
    }
}
