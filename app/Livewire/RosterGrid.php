<?php

namespace App\Livewire;

use App\Models\Period;
use App\Models\PeriodRestaurant;
use App\Models\Restaurant;
use App\Models\ShiftRecord;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class RosterGrid extends Component
{
    public ?int $periodId = null;
    public ?int $restaurantId = null; // null = xem gop (nhieu nha hang cua user)
    public string $search = '';
    public string $statusFilter = '';
    public bool $onlyChanged = false;
    public ?int $selectedRecordId = null;

    public function mount(?int $periodId = null, ?int $restaurantId = null): void
    {
        $this->periodId = $periodId;
        $this->restaurantId = $restaurantId;
    }

    public function updatedPeriodId(): void
    {
        $this->selectedRecordId = null;
    }

    public function updatedRestaurantId(): void
    {
        $this->selectedRecordId = null;
    }

    public function selectCell(int $recordId): void
    {
        $user = Auth::user();
        $record = ShiftRecord::query()->accessibleBy($user)->find($recordId);
        if (!$record || $record->isEmptyCell()) {
            return;
        }

        $this->selectedRecordId = $record->id;
    }

    public function closeDrawer(): void
    {
        $this->selectedRecordId = null;
    }

    public function render()
    {
        $user = Auth::user();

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

        $period = $this->periodId ? $periods->firstWhere('id', $this->periodId) : $periods->first();

        // Kiem tra lai quyen nha hang o tang query
        if ($this->restaurantId !== null && !$user->canAccessRestaurant($this->restaurantId)) {
            abort(403, 'Bạn không có quyền truy cập nhà hàng này.');
        }

        $dates = [];
        $employeeRows = [];
        $effectiveDeadline = null;

        if ($period) {
            $cursor = $period->date_from->copy();
            $weekdayMap = [0 => 'CN', 1 => 'T2', 2 => 'T3', 3 => 'T4', 4 => 'T5', 5 => 'T6', 6 => 'T7'];
            while ($cursor->lte($period->date_to)) {
                $dates[] = [
                    'date' => $cursor->format('Y-m-d'),
                    'label' => $cursor->format('d/m'),
                    'full' => $cursor->format('d/m/Y'),
                    'weekday' => $weekdayMap[$cursor->dayOfWeek] ?? '',
                    'is_weekend' => $cursor->isWeekend(),
                ];
                $cursor->addDay();
            }

            if ($this->restaurantId !== null) {
                $pr = PeriodRestaurant::query()
                    ->where('period_id', $period->id)
                    ->where('restaurant_id', $this->restaurantId)
                    ->first();
                $effectiveDeadline = $pr?->deadline ?? $period->default_deadline;
            } else {
                $effectiveDeadline = $period->default_deadline;
            }

            $recordsQuery = ShiftRecord::query()
                ->with(['employee:id,att_code,emp_code,full_name', 'restaurant:id,code,name'])
                ->accessibleBy($user)
                ->where('period_id', $period->id)
                ->when($this->restaurantId !== null, fn ($q) => $q->where('restaurant_id', $this->restaurantId))
                ->when(trim($this->search) !== '', function ($q) {
                    $term = '%' . trim($this->search) . '%';
                    $q->whereHas('employee', function ($eq) use ($term) {
                        $eq->where('full_name', 'like', $term)
                            ->orWhere('att_code', 'like', $term)
                            ->orWhere('emp_code', 'like', $term);
                    });
                })
                ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
                ->when($this->onlyChanged, fn ($q) => $q->where('status', '!=', ShiftRecord::STATUS_OK))
                ->orderBy('src_row')
                ->orderBy('work_date');

            $records = $recordsQuery->get();

            foreach ($records as $rec) {
                $rowKey = $rec->restaurant_id . ':' . $rec->employee_id;
                if (!isset($employeeRows[$rowKey])) {
                    $employeeRows[$rowKey] = [
                        'employee' => $rec->employee,
                        'restaurant' => $rec->restaurant,
                        'cells' => [],
                    ];
                }
                $employeeRows[$rowKey]['cells'][$rec->work_date->format('Y-m-d')] = $rec;
            }
        }

        $selectedRecord = $this->selectedRecordId
            ? ShiftRecord::query()
                ->with(['employee', 'restaurant', 'period'])
                ->accessibleBy($user)
                ->find($this->selectedRecordId)
            : null;

        return view('livewire.roster-grid', [
            'periods' => $periods,
            'restaurants' => $restaurants,
            'period' => $period,
            'dates' => $dates,
            'employeeRows' => $employeeRows,
            'effectiveDeadline' => $effectiveDeadline,
            'selectedRecord' => $selectedRecord,
            'isMultiRestaurantView' => $this->restaurantId === null && $restaurants->count() > 1,
        ]);
    }
}
