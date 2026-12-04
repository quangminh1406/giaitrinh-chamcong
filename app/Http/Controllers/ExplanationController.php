<?php

namespace App\Http\Controllers;

use App\Models\Explanation;
use App\Models\Period;
use App\Models\Restaurant;
use App\Models\Setting;
use App\Models\ShiftCode;
use App\Modules\Explanations\Services\DeadlineGuardService;
use App\Modules\Explanations\Services\ExplanationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ExplanationController extends Controller
{
    public function __construct(
        private readonly ExplanationService $service,
        private readonly DeadlineGuardService $deadlineGuard
    ) {
    }

    public function myExplanations(Request $request): View
    {
        $user = $request->user();
        $periodId = $request->query('period');
        $restaurantId = $request->query('restaurant');
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        if ($restaurantId !== null && $restaurantId !== '' && !$user->canAccessRestaurant((int) $restaurantId)) {
            abort(403, 'Bạn không có quyền xem dữ liệu nhà hàng này.');
        }

        $query = Explanation::query()
            ->with([
                'shiftRecord.employee:id,att_code,emp_code,full_name',
                'shiftRecord.restaurant:id,code,name',
                'shiftRecord.period:id,name,status,default_deadline',
                'latestRound.evidenceFiles',
            ])
            ->accessibleBy($user)
            ->when($periodId, fn ($q) => $q->whereHas('shiftRecord', fn ($sq) => $sq->where('period_id', (int) $periodId)))
            ->when($restaurantId, fn ($q) => $q->whereHas('shiftRecord', fn ($sq) => $sq->where('restaurant_id', (int) $restaurantId)))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->whereHas('shiftRecord.employee', function ($eq) use ($search) {
                    $eq->where('full_name', 'like', "%{$search}%")
                        ->orWhere('att_code', 'like', "%{$search}%")
                        ->orWhere('emp_code', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        $explanations = $query->paginate(20)->withQueryString();

        $statusCounts = Explanation::query()
            ->accessibleBy($user)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return view('explanations.my-explanations', [
            'explanations' => $explanations,
            'periods' => Period::query()->accessibleBy($user)->orderByDesc('id')->get(),
            'restaurants' => Restaurant::query()->accessibleBy($user)->where('is_active', true)->orderBy('code')->get(),
            'statusCounts' => $statusCounts,
            'filters' => [
                'period' => $periodId,
                'restaurant' => $restaurantId,
                'status' => $status,
                'q' => $search,
            ],
        ]);
    }

    public function show(Request $request, Explanation $explanation): View
    {
        $explanation->load([
            'shiftRecord.employee',
            'shiftRecord.restaurant',
            'shiftRecord.period',
            'rounds.submitter:id,name,role',
            'rounds.decider:id,name,role',
            'rounds.evidenceFiles',
        ]);

        Gate::authorize('view', $explanation);

        $deadlineCheck = $this->deadlineGuard->check(
            $explanation->shiftRecord->period,
            (int) $explanation->shiftRecord->restaurant_id
        );

        $groupSiblings = $explanation->group_key
            ? Explanation::query()
                ->with(['shiftRecord.employee:id,att_code,full_name'])
                ->accessibleBy($request->user())
                ->where('group_key', $explanation->group_key)
                ->where('id', '!=', $explanation->id)
                ->get()
            : collect();

        return view('explanations.show', [
            'explanation' => $explanation,
            'deadlineCheck' => $deadlineCheck,
            'groupSiblings' => $groupSiblings,
            'shiftCodes' => ShiftCode::query()->active()->get(),
            'reasonTemplates' => Setting::getValue('reason_templates', []),
            'maxEvidenceFiles' => (int) Setting::getValue('max_evidence_files', config('shift.max_evidence_files', 5)),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', Explanation::class);

        $maxFiles = (int) Setting::getValue('max_evidence_files', config('shift.max_evidence_files', 5));
        $maxKb = (int) Setting::getValue('max_evidence_mb', config('shift.max_evidence_mb', 5)) * 1024;

        $data = $request->validate([
            'shift_record_ids' => ['required', 'array', 'min:1'],
            'shift_record_ids.*' => ['integer'],
            'requested_code' => ['required', 'string', 'max:20'],
            'reason' => ['required', 'string', 'min:3', 'max:2000'],
            'versions' => ['nullable', 'array'],
            'versions.*' => ['integer'],
            'evidence_files' => ['nullable', 'array', "max:{$maxFiles}"],
            'evidence_files.*' => ['file', "max:{$maxKb}"],
        ], [
            'shift_record_ids.required' => 'Vui lòng chọn ít nhất một ô ca để giải trình.',
            'requested_code.required' => 'Vui lòng chọn ca đúng đề nghị.',
            'reason.required' => 'Vui lòng nhập lý do giải trình.',
            'reason.min' => 'Lý do giải trình cần tối thiểu 3 ký tự.',
            'evidence_files.max' => "Chỉ được đính kèm tối đa {$maxFiles} ảnh.",
        ]);

        $created = $this->service->submitBatch(
            $request->user(),
            $data['shift_record_ids'],
            $data['requested_code'],
            $data['reason'],
            $request->file('evidence_files', []),
            $data['versions'] ?? []
        );

        $count = count($created);
        $message = $count > 1
            ? "Đã gửi giải trình hàng loạt cho {$count} ô ca thành công."
            : 'Đã gửi giải trình thành công. Đang chờ HR xét duyệt.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'count' => $count,
                'explanation_ids' => array_map(fn ($e) => $e->id, $created),
            ], 201);
        }

        return back()->with('success', $message);
    }

    public function resubmit(Request $request, Explanation $explanation): RedirectResponse|JsonResponse
    {
        $explanation->loadMissing('shiftRecord');
        Gate::authorize('resubmit', $explanation);

        $maxFiles = (int) Setting::getValue('max_evidence_files', config('shift.max_evidence_files', 5));
        $maxKb = (int) Setting::getValue('max_evidence_mb', config('shift.max_evidence_mb', 5)) * 1024;

        $data = $request->validate([
            'requested_code' => ['required', 'string', 'max:20'],
            'reason' => ['required', 'string', 'min:3', 'max:2000'],
            'version' => ['nullable', 'integer'],
            'evidence_files' => ['nullable', 'array', "max:{$maxFiles}"],
            'evidence_files.*' => ['file', "max:{$maxKb}"],
        ], [
            'requested_code.required' => 'Vui lòng chọn ca đúng đề nghị.',
            'reason.required' => 'Vui lòng nhập lý do bổ sung.',
            'evidence_files.max' => "Chỉ được đính kèm tối đa {$maxFiles} ảnh.",
        ]);

        $updated = $this->service->resubmit(
            $request->user(),
            $explanation,
            $data['requested_code'],
            $data['reason'],
            $request->file('evidence_files', []),
            isset($data['version']) ? (int) $data['version'] : null
        );

        $message = "Đã gửi bổ sung vòng {$updated->current_round} thành công. Đang chờ HR xét duyệt.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'explanation_id' => $updated->id,
                'round_no' => $updated->current_round,
            ]);
        }

        return back()->with('success', $message);
    }

    public function withdraw(Request $request, Explanation $explanation): RedirectResponse|JsonResponse
    {
        $explanation->loadMissing('shiftRecord');
        Gate::authorize('withdraw', $explanation);

        $expectedVersion = $request->filled('version') ? (int) $request->input('version') : null;
        $this->service->withdraw($request->user(), $explanation, $expectedVersion);

        $message = 'Đã rút giải trình thành công. Ô ca đã trở về trạng thái bình thường.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }
}
