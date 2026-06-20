<?php

namespace App\Portal\Services;

use App\Portal\Enums\PortalPaymentStatus;
use App\Portal\Enums\PortalUserRole;
use App\Portal\Models\PortalCommunityPost;
use App\Portal\Models\PortalExamAttempt;
use App\Portal\Models\PortalExamPack;
use App\Portal\Models\PortalPayment;
use App\Portal\Models\PortalQuestion;
use App\Portal\Models\PortalStudyGroup;
use App\Portal\Models\PortalUser;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

class PortalAdminAnalyticsService
{
    /**
     * @return array<string, int|float|string>
     */
    public function summary(): array
    {
        $paidStudentIds = PortalPayment::query()
            ->where('status', PortalPaymentStatus::Paid)
            ->distinct()
            ->pluck('user_id');

        return [
            'total_students' => PortalUser::query()
                ->where('role', PortalUserRole::Student)
                ->count(),
            'paid_students' => PortalUser::query()
                ->where('role', PortalUserRole::Student)
                ->whereIn('id', $paidStudentIds)
                ->count(),
            'revenue' => (float) PortalPayment::query()
                ->where('status', PortalPaymentStatus::Paid)
                ->sum('amount'),
            'exams_created' => PortalExamPack::query()->count(),
            'questions_created' => PortalQuestion::query()->count(),
            'groups_created' => PortalStudyGroup::query()->count(),
            'community_posts' => PortalCommunityPost::query()->count(),
        ];
    }

    /**
     * @return array{labels: list<string>, values: list<float>}
     */
    public function dailyRevenue(int $days = 30): array
    {
        $start = now()->subDays($days - 1)->startOfDay();

        $rows = PortalPayment::query()
            ->where('status', PortalPaymentStatus::Paid)
            ->where('paid_at', '>=', $start)
            ->selectRaw('DATE(paid_at) as period, COALESCE(SUM(amount), 0) as total')
            ->groupBy('period')
            ->orderBy('period')
            ->pluck('total', 'period');

        return $this->fillDailySeries($start, $days, $rows);
    }

    /**
     * @return array{labels: list<string>, values: list<float>}
     */
    public function monthlyRevenue(int $months = 12): array
    {
        $start = now()->subMonths($months - 1)->startOfMonth();
        $driver = DB::connection((new PortalPayment)->getConnectionName())->getDriverName();

        $periodExpression = $driver === 'pgsql'
            ? "to_char(paid_at, 'YYYY-MM')"
            : "strftime('%Y-%m', paid_at)";

        $rows = PortalPayment::query()
            ->where('status', PortalPaymentStatus::Paid)
            ->where('paid_at', '>=', $start)
            ->selectRaw("{$periodExpression} as period, COALESCE(SUM(amount), 0) as total")
            ->groupBy('period')
            ->orderBy('period')
            ->pluck('total', 'period');

        $labels = [];
        $values = [];

        foreach (CarbonPeriod::create($start, '1 month', now()->startOfMonth()) as $month) {
            $key = $month->format('Y-m');
            $labels[] = $month->format('M Y');
            $values[] = round((float) ($rows[$key] ?? 0), 2);
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * @return array{labels: list<string>, values: list<int>}
     */
    public function examParticipation(int $days = 30): array
    {
        $start = now()->subDays($days - 1)->startOfDay();

        $rows = PortalExamAttempt::query()
            ->where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) as period, COUNT(*) as total')
            ->groupBy('period')
            ->orderBy('period')
            ->pluck('total', 'period');

        $filled = $this->fillDailySeries($start, $days, $rows);

        return [
            'labels' => $filled['labels'],
            'values' => array_map('intval', $filled['values']),
        ];
    }

    /**
     * @return array{labels: list<string>, values: list<float>}
     */
    protected function fillDailySeries(Carbon $start, int $days, $rows): array
    {
        $byDate = collect($rows)->mapWithKeys(
            fn ($total, $key) => [Carbon::parse($key)->toDateString() => $total]
        );

        $labels = [];
        $values = [];

        for ($i = 0; $i < $days; $i++) {
            $date = $start->copy()->addDays($i);
            $key = $date->toDateString();
            $labels[] = $date->format('M j');
            $values[] = round((float) ($byDate[$key] ?? 0), 2);
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * @return array{
     *     summary: array<string, int|float|string>,
     *     charts: array{
     *         daily_revenue: array{labels: list<string>, values: list<float>},
     *         monthly_revenue: array{labels: list<string>, values: list<float>},
     *         exam_participation: array{labels: list<string>, values: list<int>}
     *     }
     * }
     */
    public function dashboard(): array
    {
        return [
            'summary' => $this->summary(),
            'charts' => [
                'daily_revenue' => $this->dailyRevenue(),
                'monthly_revenue' => $this->monthlyRevenue(),
                'exam_participation' => $this->examParticipation(),
            ],
        ];
    }

    /**
     * @return array{
     *     summary: array<string, int|float>,
     *     recent: \Illuminate\Support\Collection<int, PortalPayment>,
     *     charts: array{daily_revenue: array{labels: list<string>, values: list<float>}}
     * }
     */
    public function supportDashboard(): array
    {
        $today = now()->startOfDay();

        return [
            'summary' => [
                'total_revenue' => (float) PortalPayment::query()
                    ->where('status', PortalPaymentStatus::Paid)
                    ->sum('amount'),
                'paid_today' => (float) PortalPayment::query()
                    ->where('status', PortalPaymentStatus::Paid)
                    ->where('paid_at', '>=', $today)
                    ->sum('amount'),
                'pending_count' => PortalPayment::query()
                    ->where('status', PortalPaymentStatus::Pending)
                    ->count(),
                'failed_count' => PortalPayment::query()
                    ->where('status', PortalPaymentStatus::Failed)
                    ->count(),
                'paid_this_month' => (float) PortalPayment::query()
                    ->where('status', PortalPaymentStatus::Paid)
                    ->where('paid_at', '>=', now()->startOfMonth())
                    ->sum('amount'),
            ],
            'recent' => PortalPayment::query()
                ->with(['user', 'category', 'plan.product'])
                ->latest()
                ->limit(12)
                ->get(),
            'charts' => [
                'daily_revenue' => $this->dailyRevenue(14),
            ],
        ];
    }
}
