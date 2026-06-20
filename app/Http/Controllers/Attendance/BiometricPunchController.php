<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class BiometricPunchController extends Controller
{
    public function __invoke(Request $request, AttendanceService $attendance): JsonResponse
    {
        $validated = $request->validate([
            'device_uid' => 'required|string|max:128',
            'identifier' => 'required|string|max:64',
            'person_type' => 'nullable|in:student,teacher',
            'status' => 'nullable|in:present,absent,late,excused',
            'external_id' => 'nullable|string|max:128',
            'punched_at' => 'nullable|date',
        ]);

        try {
            $result = $attendance->recordBiometricPunch($validated);

            return response()->json(['ok' => true, 'data' => $result]);
        } catch (RuntimeException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 403);
        }
    }
}
