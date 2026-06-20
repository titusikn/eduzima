<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\Concerns\RespondsWithJson;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\StudentResource;
use App\Repositories\Contracts\StudentRepositoryInterface;
use App\Services\MobileApiService;
use App\Services\TeacherAssignmentService;
use App\Services\TeacherPortalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeacherController extends Controller
{
    use RespondsWithJson;

    public function dashboard(Request $request, MobileApiService $mobileApi, TeacherPortalService $portal): JsonResponse
    {
        $teacher = $mobileApi->teacherForUser($request->user());
        $overview = $portal->dashboardOverview($teacher, $request->user());

        return $this->success([
            'student_count' => $overview['student_count'],
            'class_count' => $overview['class_count'],
            'section_count' => $overview['section_count'],
            'subject_count' => $overview['subject_count'],
            'pending_results' => $overview['pending_results'],
            'active_homework' => $overview['active_homework'],
            'unread_notifications' => $overview['unread_notifications'],
            'assigned_classes' => $overview['assigned_classes']->map(fn (array $row) => [
                'class_name' => $row['class_name'],
                'student_count' => $row['student_count'],
                'arms' => $row['arms']->map(fn (array $arm) => [
                    'section' => $arm['section']->name,
                    'is_class_teacher' => $arm['is_class_teacher'],
                    'student_count' => $arm['student_count'],
                    'subjects' => $arm['subjects'],
                ])->values(),
            ])->values(),
        ]);
    }

    public function classes(Request $request, MobileApiService $mobileApi, TeacherAssignmentService $assignments): JsonResponse
    {
        $teacher = $mobileApi->teacherForUser($request->user());
        $overview = $assignments->assignedClassesOverview($teacher, $request->user());

        return $this->success($overview->map(fn (array $row) => [
            'class_name' => $row['class_name'],
            'student_count' => $row['student_count'],
            'arms' => $row['arms']->map(fn (array $arm) => [
                'section_id' => $arm['section']->id,
                'section_uuid' => $arm['section']->uuid,
                'section_name' => $arm['section']->name,
                'is_class_teacher' => $arm['is_class_teacher'],
                'student_count' => $arm['student_count'],
            ])->values(),
        ])->values());
    }

    public function students(Request $request, MobileApiService $mobileApi, StudentRepositoryInterface $students): JsonResponse
    {
        $user = $request->user();
        $teacher = $mobileApi->teacherForUser($user);
        $sectionIds = app(TeacherAssignmentService::class)->classTeacherSectionIdsForUser($user);

        abort_if(empty($sectionIds), 403, 'You are not assigned as a form master for any class.');

        $filters = [
            'teacher_section_ids' => $sectionIds,
            'search' => $request->string('search')->toString(),
            'status' => $request->string('status')->toString(),
        ];

        $paginator = $students->paginateForSchool($teacher->school_id, $filters, 20);

        return $this->success([
            'items' => StudentResource::collection($paginator->getCollection()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }
}
