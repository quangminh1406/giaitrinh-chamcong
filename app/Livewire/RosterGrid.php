<?php

namespace App\Livewire;

use App\Models\Period;
use App\Models\PeriodRestaurant;
use App\Models\Restaurant;
use App\Models\Setting;
use App\Models\ShiftCode;
use App\Models\ShiftRecord;
use App\Modules\Explanations\Services\DeadlineGuardService;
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
    public bool $multiSelectMode = false;
    /** @var array<int, int> */
    public array $selectedBatchIds = [];
    public bool $batchDrawerOpen = false;

    public function mount(?int $periodId = null, ?int $restaurantId = null): void
    {
        $this->periodId = $periodId;
        $this->restaurantId = $restaurantId;
    }

    public function updatedPeriodId(): void
    {
        $this->resetSelection();
    }

    public function updatedRestaurantId(): void
    {
        $this->resetSelection();
    }

    public function toggleMultiMode(): void
    {
        $this->multiSelectMode = !$this->multiSelectMode;
        $this->selectedBatchIds = [];
        $this->batchDrawerOpen = false;
        $this->selectedRecordId = null;
    }

    public function selectCell(int $recordId): void
    {
        $user = Auth::user();
        $record = ShiftRecord::query()->accessibleBy($user)->find($recordId);
        if (!$record || $record->isEmptyCell()) {
            return;
        }

        if ($this->multiSelectMode && $user->isRestaurant()) {
            // Che do chon nhieu chi cho chon o OK (chua co giai trinh dang mo)
            if ($record->status !== ShiftRecord::STATUS_OK) {
                return;
            }
            if (in_array($record->id, $this->selectedBatchIds, true)) {
                $this->selectedBatchIds = array_values(array_diff($this->selectedBatchIds, [$record->id]));
            } else {
                $this->selectedBatchIds[] = $record->id;
            }

            return;
        }

        $this->batchDrawerOpen = false;
        $this->selectedRecordId = $record->id;
    }

    public function openBatchDrawer(): void
    {
        if (empty($this->selectedBatchIds)) {
            return;
        }
        $this->selectedRecordId = null;
        $this->batchDrawerOpen = true;
    }

    public function closeDrawer(): void
    {
        $this->selectedRecordId = null;
        $this->batchDrawerOpen = false;
    }

    private function resetSelection(): void
    {
        $this->selectedRecordId = null;
        $this->selectedBatchIds = [];
        $this->batchDrawerOpen = false;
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

            $records = ShiftRecord::query()
                ->with([
                    'employee:id,att_code,emp_code,full_name',
                    'restaurant:id,code,name',
                    'openExplanation:id,shift_record_id,requested_code,status,current_round',
                ])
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
                ->orderBy('work_date')
                ->get();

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

        $selectedRecord = null;
        $selectedDeadlineCheck = null;
        if ($this->selectedRecordId) {
            $selectedRecord = ShiftRecord::query()
                ->with([
                    'employee',
                    'restaurant',
                    'period',
                    'latestExplanation.rounds.submitter:id,name,role',
                    'latestExplanation.rounds.decider:id,name,role',
                    'latestExplanation.rounds.evidenceFiles',
                ])
                ->accessibleBy($user)
                ->find($this->selectedRecordId);

            if ($selectedRecord) {
                $selectedDeadlineCheck = app(DeadlineGuardService::class)->check(
                    $selectedRecord->period,
                    (int) $selectedRecord->restaurant_id
                );
            }
        }

        $batchRecords = collect();
        if ($this->batchDrawerOpen && !empty($this->selectedBatchIds)) {
            $batchRecords = ShiftRecord::query()
                ->with(['employee:id,att_code,full_name', 'restaurant:id,code'])
                ->accessibleBy($user)
                ->whereIn('id', $this->selectedBatchIds)
                ->orderBy('src_row')
                ->orderBy('work_date')
                ->get();
        }

        return view('livewire.roster-grid', [
            'user' => $user,
            'periods' => $periods,
            'restaurants' => $restaurants,
            'period' => $period,
            'dates' => $dates,
            'employeeRows' => $employeeRows,
            'effectiveDeadline' => $effectiveDeadline,
            'selectedRecord' => $selectedRecord,
            'selectedDeadlineCheck' => $selectedDeadlineCheck,
            'batchRecords' => $batchRecords,
            'shiftCodes' => ShiftCode::query()->active()->get(),
            'reasonTemplates' => Setting::getValue('reason_templates', []),
            'maxEvidenceFiles' => (int) Setting::getValue('max_evidence_files', config('shift.max_evidence_files', 5)),
            'isMultiRestaurantView' => $this->restaurantId === null && $restaurants->count() > 1,
        ]);
    }
}
