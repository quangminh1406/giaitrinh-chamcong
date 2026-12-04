<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Explanation;
use App\Models\Period;
use App\Models\PeriodRestaurant;
use App\Models\Restaurant;
use App\Models\ShiftRecord;
use App\Models\User;
use App\Modules\Reports\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $accessiblePeriods = Period::query()
            ->accessibleBy($user)
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $activePeriod = $accessiblePeriods->firstWhere('status', Period::STATUS_OPEN) ?? $accessiblePeriods->first();

        if ($user->isRestaurant()) {
            $assignedRestaurants = $user->restaurants()->where('is_active', true)->orderBy('code')->get();
            $assignedIds = $assignedRestaurants->pluck('id')->all();

            $periodRestaurants = $activePeriod
                ? PeriodRestaurant::query()
                    ->with('restaurant')
                    ->where('period_id', $activePeriod->id)
                    ->whereIn('restaurant_id', empty($assignedIds) ? [-1] : $assignedIds)
                    ->get()
                : collect();

            $shiftStats = $activePeriod
                ? ShiftRecord::query()
                    ->accessibleBy($user)
                    ->where('period_id', $activePeriod->id)
                    ->selectRaw('status, COUNT(*) as total')
                    ->groupBy('status')
                    ->pluck('total', 'status')
                    ->all()
                : [];

            return view('dashboard.restaurant', [
                'user' => $user,
                'activePeriod' => $activePeriod,
                'accessiblePeriods' => $accessiblePeriods,
                'assignedRestaurants' => $assignedRestaurants,
                'periodRestaurants' => $periodRestaurants,
                'shiftStats' => $shiftStats,
            ]);
        }

        $restaurantProgress = app(ReportService::class)->periodRestaurantProgress($activePeriod);

        return view('dashboard.hr-admin', [
            'user' => $user,
            'activePeriod' => $activePeriod,
            'recentPeriods' => $accessiblePeriods,
            'restaurantProgress' => $restaurantProgress,
            'overdueCount' => $restaurantProgress->where('is_overdue', true)->count(),
            'stats' => [
                'restaurants' => Restaurant::query()->where('is_active', true)->count(),
                'employees' => Employee::query()->where('is_active', true)->count(),
                'users' => User::query()->where('is_active', true)->count(),
                'open_periods' => Period::query()->where('status', Period::STATUS_OPEN)->count(),
                'pending_approvals' => Explanation::query()->where('status', Explanation::STATUS_PENDING)->count(),
            ],
        ]);
    }
}
