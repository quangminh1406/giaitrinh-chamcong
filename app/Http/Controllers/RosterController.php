<?php

namespace App\Http\Controllers;

use App\Models\Period;
use App\Models\Restaurant;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RosterController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $periods = Period::query()
            ->accessibleBy($user)
            ->orderByDesc('date_from')
            ->orderByDesc('id')
            ->get();

        $restaurants = Restaurant::query()
            ->accessibleBy($user)
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        // Chong IDOR: neu user truyen period hoac restaurant khong thuoc pham vi -> 403
        $requestedPeriodId = $request->query('period');
        $selectedPeriod = null;
        if ($requestedPeriodId !== null && $requestedPeriodId !== '') {
            $periodModel = Period::query()->find((int) $requestedPeriodId);
            if (!$periodModel || !$user->can('view', $periodModel)) {
                abort(403, 'Bạn không có quyền xem kỳ dữ liệu này.');
            }
            $selectedPeriod = $periodModel;
        } else {
            $selectedPeriod = $periods->firstWhere('status', Period::STATUS_OPEN) ?? $periods->first();
        }

        $requestedRestaurant = $request->query('restaurant');
        $selectedRestaurantId = null; // null = xem gop (khi user co nhieu nha hang) hoac chon nha hang dau
        if ($requestedRestaurant !== null && $requestedRestaurant !== '' && $requestedRestaurant !== 'all') {
            $restId = (int) $requestedRestaurant;
            if (!$user->canAccessRestaurant($restId)) {
                abort(403, 'Bạn không có quyền truy cập dữ liệu của nhà hàng này.');
            }
            $selectedRestaurantId = $restId;
        } elseif ($requestedRestaurant === 'all') {
            $selectedRestaurantId = null;
        } elseif ($restaurants->count() === 1) {
            $selectedRestaurantId = $restaurants->first()->id;
        } elseif ($user->isHrOrAdmin() && $restaurants->isNotEmpty()) {
            // HR/Admin mac dinh chon nha hang dau tien cua ky de trang nhe (30-50 dong)
            $firstInPeriod = $selectedPeriod
                ? $selectedPeriod->periodRestaurants()->orderBy('restaurant_id')->value('restaurant_id')
                : null;
            $selectedRestaurantId = $firstInPeriod ?: $restaurants->first()->id;
        }

        return view('roster.index', [
            'periods' => $periods,
            'restaurants' => $restaurants,
            'selectedPeriodId' => $selectedPeriod?->id,
            'selectedRestaurantId' => $selectedRestaurantId,
        ]);
    }
}
