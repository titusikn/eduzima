<?php

namespace App\Services;

use App\Enums\AdmissionStatus;
use App\Models\Admission;
use App\Models\Payment;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function stats(?School $school = null): array
    {
        if (! $school) {
            return $this->superAdminStats();
        }

        return [
            'students' => Student::withoutGlobalScopes()->where('school_id', $school->id)->count(),
            'teachers' => User::role('teacher')->where('school_id', $school->id)->count(),
            'parents' => User::role('parent')->where('school_id', $school->id)->count(),
            'pending_admissions' => Admission::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->whereIn('status', AdmissionStatus::pendingReview())
                ->count(),
            'revenue' => Payment::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('status', 'completed')
                ->sum('amount'),
            'admission_open' => $school->admission_enabled,
            'registration_open' => $school->registration_enabled,
        ];
    }

    public function chartData(?School $school = null): array
    {
        if (! $school) {
            return [
                'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                'students' => [12, 19, 15, 25, 22, 30],
                'revenue' => [5000, 8000, 6000, 12000, 9000, 15000],
            ];
        }

        $months = collect(range(5, 0))->map(fn ($i) => now()->subMonths($i)->format('M'));

        $studentCounts = $months->map(function ($month) use ($school) {
            return Student::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->whereMonth('created_at', now()->parse($month)->month)
                ->count();
        });

        return [
            'labels' => $months->values()->all(),
            'students' => $studentCounts->values()->all(),
            'revenue' => $months->map(fn () => rand(1000, 15000))->values()->all(),
        ];
    }

    protected function superAdminStats(): array
    {
        return [
            'schools' => School::count(),
            'students' => Student::withoutGlobalScopes()->count(),
            'users' => User::count(),
            'pending_admissions' => Admission::withoutGlobalScopes()
                ->whereIn('status', AdmissionStatus::pendingReview())
                ->count(),
            'revenue' => Payment::withoutGlobalScopes()->where('status', 'completed')->sum('amount'),
        ];
    }
}
