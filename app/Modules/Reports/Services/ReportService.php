<?php

namespace App\Modules\Reports\Services;

use App\Models\Period;
use App\Models\ShiftRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class ReportService
{
    /**
     * Xay dung truy van bao cao ca dieu chinh/giai trinh voi phan quyen pham vi o tang query.
     */
    public function buildAdjustedQuery(User $user, array $filters): Builder
    {
        $periodId = !empty($filters['period']) ? (int) $filters['period'] : null;
        $restaurantId = !empty($filters['restaurant']) ? (int) $filters['restaurant'] : null;
        $dateFrom = !empty($filters['date_from']) ? (string) $filters['date_from'] : null;
        $dateTo = !empty($filters['date_to']) ? (string) $filters['date_to'] : null;
        $shiftCode = trim((string) ($filters['shift_code'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));
        $userId = !empty($filters['user_id']) ? (int) $filters['user_id'] : null;
        $q = trim((string) ($filters['q'] ?? ''));

        if ($restaurantId !== null && !$user->canAccessRestaurant($restaurantId)) {
            abort(403, 'Bạn không có quyền xem báo cáo của nhà hàng này.');
        }

        return ShiftRecord::query()
            ->with([
                'period:id,name',
                'restaurant:id,code,name',
                'employee:id,att_code,emp_code,full_name',
                'latestExplanation.latestRound.submitter:id,name',
                'latestExplanation.latestRound.decider:id,name',
            ])
            ->accessibleBy($user)
            ->where(function (Builder $sub) {
                $sub->where('status', '!=', ShiftRecord::STATUS_OK)
                    ->orWhere('change_source', '!=', ShiftRecord::SOURCE_NONE);
            })
            ->when($periodId !== null, fn (Builder $qb) => $qb->where('period_id', $periodId))
            ->when($restaurantId !== null, fn (Builder $qb) => $qb->where('restaurant_id', $restaurantId))
            ->when($dateFrom !== null, fn (Builder $qb) => $qb->whereDate('work_date', '>=', $dateFrom))
            ->when($dateTo !== null, fn (Builder $qb) => $qb->whereDate('work_date', '<=', $dateTo))
            ->when($shiftCode !== '', function (Builder $qb) use ($shiftCode) {
                $qb->where(function (Builder $sub) use ($shiftCode) {
                    $sub->where('original_code', $shiftCode)
                        ->orWhere('current_code', $shiftCode);
                });
            })
            ->when($status !== '', function (Builder $qb) use ($status) {
                if ($status === 'hr_direct') {
                    $qb->where('change_source', ShiftRecord::SOURCE_HR_DIRECT);
                } else {
                    $qb->where('status', $status);
                }
            })
            ->when($userId !== null, function (Builder $qb) use ($userId) {
                $qb->whereHas('explanations.rounds', function (Builder $rq) use ($userId) {
                    $rq->where('submitted_by', $userId)->orWhere('decided_by', $userId);
                });
            })
            ->when($q !== '', function (Builder $qb) use ($q) {
                $term = "%{$q}%";
                $qb->whereHas('employee', function (Builder $eq) use ($term) {
                    $eq->where('full_name', 'like', $term)
                        ->orWhere('att_code', 'like', $term)
                        ->orWhere('emp_code', 'like', $term);
                });
            })
            ->orderByDesc('work_date')
            ->orderByDesc('updated_at');
    }

    /**
     * Tinh cac chi so thong ke tong quan tren tap ket qua da loc.
     *
     * @return array<string, int|float>
     */
    public function summarize(Builder $baseQuery): array
    {
        $rows = (clone $baseQuery)
            ->reorder()
            ->selectRaw('status, change_source, COUNT(*) as total')
            ->groupBy('status', 'change_source')
            ->get();

        $total = 0;
        $pending = 0;
        $rejected = 0;
        $approvedExp = 0;
        $hrDirect = 0;
        $expired = 0;

        foreach ($rows as $row) {
            $cnt = (int) $row->total;
            $total += $cnt;
            if ($row->change_source === ShiftRecord::SOURCE_HR_DIRECT) {
                $hrDirect += $cnt;
            } elseif ($row->status === ShiftRecord::STATUS_APPROVED) {
                $approvedExp += $cnt;
            } elseif ($row->status === ShiftRecord::STATUS_PENDING) {
                $pending += $cnt;
            } elseif ($row->status === ShiftRecord::STATUS_REJECTED) {
                $rejected += $cnt;
            } elseif ($row->status === ShiftRecord::STATUS_EXPIRED) {
                $expired += $cnt;
            }
        }

        $decidedTotal = $approvedExp + $rejected;

        return [
            'total' => $total,
            'pending' => $pending,
            'approved_explanation' => $approvedExp,
            'hr_direct' => $hrDirect,
            'rejected' => $rejected,
            'expired' => $expired,
            'approval_rate' => $decidedTotal > 0 ? round(($approvedExp / $decidedTotal) * 100, 1) : 0.0,
            'rejection_rate' => $decidedTotal > 0 ? round(($rejected / $decidedTotal) * 100, 1) : 0.0,
        ];
    }

    /**
     * Tien do theo tung nha hang cua 1 ky cho Dashboard HR.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function periodRestaurantProgress(?Period $period): Collection
    {
        if (!$period) {
            return collect();
        }

        $period->loadMissing('periodRestaurants.restaurant');

        $grouped = ShiftRecord::query()
            ->where('period_id', $period->id)
            ->selectRaw("
                restaurant_id,
                COUNT(*) as total_cells,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_count,
                SUM(CASE WHEN status = 'approved' AND change_source = 'explanation' THEN 1 ELSE 0 END) as approved_count,
                SUM(CASE WHEN change_source = 'hr_direct' THEN 1 ELSE 0 END) as hr_direct_count,
                SUM(CASE WHEN status = 'expired' THEN 1 ELSE 0 END) as expired_count
            ")
            ->groupBy('restaurant_id')
            ->get()
            ->keyBy('restaurant_id');

        $now = now();

        return $period->periodRestaurants->map(function ($pr) use ($grouped, $period, $now) {
            $stat = $grouped[$pr->restaurant_id] ?? null;
            $deadline = $pr->deadline ?? $period->default_deadline;
            $pending = (int) ($stat->pending_count ?? 0);
            $rejected = (int) ($stat->rejected_count ?? 0);
            $approved = (int) ($stat->approved_count ?? 0);
            $hrDirect = (int) ($stat->hr_direct_count ?? 0);
            $expired = (int) ($stat->expired_count ?? 0);
            $totalIssues = $pending + $rejected + $approved + $hrDirect + $expired;
            $resolved = $approved + $hrDirect;
            $isOverdue = $deadline && $now->gt($deadline) && ($pending > 0 || $rejected > 0 || $expired > 0);

            return [
                'restaurant' => $pr->restaurant,
                'status' => $pr->status,
                'deadline' => $deadline,
                'is_overdue' => $isOverdue,
                'total_cells' => (int) ($stat->total_cells ?? 0),
                'pending' => $pending,
                'rejected' => $rejected,
                'approved' => $approved,
                'hr_direct' => $hrDirect,
                'expired' => $expired,
                'total_issues' => $totalIssues,
                'resolved_percent' => $totalIssues > 0 ? (int) round(($resolved / $totalIssues) * 100) : 100,
            ];
        })->sortByDesc(fn ($item) => ($item['is_overdue'] ? 100000 : 0) + ($item['pending'] * 100) + $item['rejected'])->values();
    }

    /**
     * Tao file Excel bao cao dang bang bang PhpSpreadsheet.
     *
     * @param Collection<int, ShiftRecord> $records
     */
    public function buildTableSpreadsheet(Collection $records): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Báo cáo điều chỉnh ca');

        $headers = [
            'STT', 'Kỳ dữ liệu', 'Nhà hàng', 'Mã chấm công', 'Mã NV', 'Họ tên',
            'Ngày', 'Ca gốc', 'Ca hiện hành', 'Trạng thái', 'Nguồn điều chỉnh',
            'Số vòng', 'Người gửi', 'Người duyệt', 'Thời điểm duyệt', 'Lý do',
        ];

        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:P1')->getFont()->setBold(true);
        $sheet->getStyle('A1:P1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE2E8F0');
        $sheet->freezePane('A2');

        $rowNum = 2;
        foreach ($records as $idx => $rec) {
            $exp = $rec->latestExplanation;
            $round = $exp?->latestRound;

            $sourceLabel = match ($rec->change_source) {
                ShiftRecord::SOURCE_HR_DIRECT => 'HR sửa trực tiếp',
                ShiftRecord::SOURCE_EXPLANATION => 'Giải trình được duyệt',
                default => 'Giải trình',
            };

            $sheet->fromArray([
                $idx + 1,
                $rec->period?->name ?? '',
                $rec->restaurant?->code ?? '',
                $rec->employee?->att_code ?? '',
                $rec->employee?->emp_code ?? '',
                $rec->employee?->full_name ?? '',
                $rec->work_date->format('d/m/Y'),
                $rec->original_code,
                $rec->current_code,
                strtoupper($rec->status),
                $sourceLabel,
                $exp?->current_round ?? 0,
                $round?->submitter?->name ?? '',
                $round?->decider?->name ?? '',
                $round?->decided_at?->format('d/m/Y H:i') ?? '',
                $round?->reason ?? '',
            ], null, 'A' . $rowNum);
            $rowNum++;
        }

        foreach (range('A', 'P') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return $spreadsheet;
    }
}
