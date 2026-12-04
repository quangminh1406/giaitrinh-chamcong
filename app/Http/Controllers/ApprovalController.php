<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Explanation;
use App\Models\Period;
use App\Models\Restaurant;
use App\Models\ShiftRecord;
use App\Modules\Approvals\Services\ApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function __construct(private readonly ApprovalService $approvalService)
    {
    }

    public function index(Request $request): View
    {
        $periodId = $request->query('period');
        $restaurantId = $request->query('restaurant');
        $status = (string) $request->query('status', Explanation::STATUS_PENDING);
        $roundFilter = $request->query('round');
        $search = trim((string) $request->query('q', ''));

        $query = Explanation::query()
            ->with([
                'shiftRecord.employee:id,att_code,emp_code,full_name',
                'shiftRecord.restaurant:id,code,name',
                'shiftRecord.period:id,name',
                'latestRound.submitter:id,name',
                'latestRound.evidenceFiles',
            ])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($periodId, fn ($q) => $q->whereHas('shiftRecord', fn ($sq) => $sq->where('period_id', (int) $periodId)))
            ->when($restaurantId, fn ($q) => $q->whereHas('shiftRecord', fn ($sq) => $sq->where('restaurant_id', (int) $restaurantId)))
            ->when($roundFilter, function ($q) use ($roundFilter) {
                if ($roundFilter === '2+') {
                    $q->where('current_round', '>=', 2);
                } else {
                    $q->where('current_round', (int) $roundFilter);
                }
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->whereHas('shiftRecord.employee', function ($eq) use ($search) {
                    $eq->where('full_name', 'like', "%{$search}%")
                        ->orWhere('att_code', 'like', "%{$search}%")
                        ->orWhere('emp_code', 'like', "%{$search}%");
                });
            })
            // Hang doi cho duyet sap xep FIFO (gui truoc duyet truoc)
            ->orderBy('updated_at')
            ->orderBy('id');

        $explanations = $query->paginate(25)->withQueryString();

        $counts = Explanation::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return view('approvals.index', [
            'explanations' => $explanations,
            'counts' => $counts,
            'periods' => Period::query()->orderByDesc('id')->get(),
            'restaurants' => Restaurant::query()->orderBy('code')->get(),
            'filters' => [
                'period' => $periodId,
                'restaurant' => $restaurantId,
                'status' => $status,
                'round' => $roundFilter,
                'q' => $search,
            ],
        ]);
    }

    public function show(Explanation $explanation): View
    {
        $explanation->load([
            'shiftRecord.employee',
            'shiftRecord.restaurant',
            'shiftRecord.period',
            'rounds.submitter:id,name,role',
            'rounds.decider:id,name,role',
            'rounds.evidenceFiles',
        ]);

        $cellAuditLogs = AuditLog::query()
            ->with('user:id,name,role')
            ->where(function ($q) use ($explanation) {
                $q->where(function ($s) use ($explanation) {
                    $s->where('entity_type', 'Explanation')->where('entity_id', $explanation->id);
                })->orWhere(function ($s) use ($explanation) {
                    $s->where('entity_type', 'ShiftRecord')->where('entity_id', $explanation->shift_record_id);
                });
            })
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $nextPending = Explanation::query()
            ->where('status', Explanation::STATUS_PENDING)
            ->where('id', '!=', $explanation->id)
            ->orderBy('updated_at')
            ->first();

        return view('approvals.show', [
            'explanation' => $explanation,
            'cellAuditLogs' => $cellAuditLogs,
            'nextPending' => $nextPending,
        ]);
    }

    public function approve(Request $request, Explanation $explanation): RedirectResponse
    {
        $data = $request->validate([
            'hr_internal_note' => ['nullable', 'string', 'max:2000'],
            'version' => ['nullable', 'integer'],
        ]);

        $this->approvalService->approve(
            $request->user(),
            $explanation,
            $data['hr_internal_note'] ?? null,
            isset($data['version']) ? (int) $data['version'] : null
        );

        if ($request->boolean('go_next')) {
            $next = Explanation::query()->where('status', Explanation::STATUS_PENDING)->orderBy('updated_at')->first();
            if ($next) {
                return redirect()->route('approvals.show', $next)
                    ->with('success', "Đã ĐỒNG Ý duyệt giải trình #{$explanation->id}. Đang mở giải trình tiếp theo.");
            }
        }

        return redirect()->route('approvals.index')
            ->with('success', "Đã ĐỒNG Ý duyệt giải trình #{$explanation->id}. Ca hiện hành đã tự động cập nhật.");
    }

    public function reject(Request $request, Explanation $explanation): RedirectResponse
    {
        $data = $request->validate([
            'decision_reason' => ['required', 'string', 'min:3', 'max:2000'],
            'hr_internal_note' => ['nullable', 'string', 'max:2000'],
            'version' => ['nullable', 'integer'],
        ], [
            'decision_reason.required' => 'Bắt buộc phải nhập lý do từ chối.',
            'decision_reason.min' => 'Lý do từ chối cần tối thiểu 3 ký tự.',
        ]);

        $this->approvalService->reject(
            $request->user(),
            $explanation,
            $data['decision_reason'],
            $data['hr_internal_note'] ?? null,
            isset($data['version']) ? (int) $data['version'] : null
        );

        if ($request->boolean('go_next')) {
            $next = Explanation::query()->where('status', Explanation::STATUS_PENDING)->orderBy('updated_at')->first();
            if ($next) {
                return redirect()->route('approvals.show', $next)
                    ->with('warning', "Đã TỪ CHỐI giải trình #{$explanation->id}. Đang mở giải trình tiếp theo.");
            }
        }

        return redirect()->route('approvals.index')
            ->with('warning', "Đã TỪ CHỐI giải trình #{$explanation->id} và thông báo cho nhà hàng bổ sung.");
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'explanation_ids' => ['required', 'array', 'min:1'],
            'explanation_ids.*' => ['integer'],
            'action' => ['required', Rule::in(['approve', 'reject'])],
            'decision_reason' => ['nullable', 'string', 'max:2000'],
        ], [
            'explanation_ids.required' => 'Vui lòng chọn ít nhất một giải trình.',
        ]);

        $result = $this->approvalService->bulkDecide(
            $request->user(),
            $data['explanation_ids'],
            $data['action'],
            $data['decision_reason'] ?? null
        );

        $verb = $data['action'] === 'approve' ? 'đồng ý duyệt' : 'từ chối';
        $msg = "Đã {$verb} hàng loạt {$result['processed']} giải trình"
            . ($result['skipped'] > 0 ? " (bỏ qua {$result['skipped']} mục đã đổi trạng thái trước đó)." : '.');

        return back()->with('success', $msg);
    }

    public function directEdit(Request $request, ShiftRecord $record): RedirectResponse
    {
        $data = $request->validate([
            'new_code' => ['required', 'string', 'max:20'],
            'reason' => ['required', 'string', 'min:3', 'max:2000'],
            'version' => ['nullable', 'integer'],
        ], [
            'new_code.required' => 'Vui lòng chọn mã ca mới.',
            'reason.required' => 'Bắt buộc nhập lý do khi HR sửa trực tiếp.',
            'reason.min' => 'Lý do cần tối thiểu 3 ký tự.',
        ]);

        $this->approvalService->directEdit(
            $request->user(),
            $record,
            $data['new_code'],
            $data['reason'],
            isset($data['version']) ? (int) $data['version'] : null
        );

        return back()->with('success', "HR đã cập nhật trực tiếp ca làm việc sang {$data['new_code']} và ghi nhật ký.");
    }
}
