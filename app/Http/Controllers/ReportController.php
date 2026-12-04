<?php

namespace App\Http\Controllers;

use App\Models\Period;
use App\Models\Restaurant;
use App\Models\ShiftCode;
use App\Models\User;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Reports\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reportService)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->only(['period', 'restaurant', 'date_from', 'date_to', 'shift_code', 'status', 'user_id', 'q']);

        $query = $this->reportService->buildAdjustedQuery($user, $filters);
        $summary = $this->reportService->summarize($query);
        $records = $query->paginate(25)->withQueryString();

        return view('reports.index', [
            'records' => $records,
            'summary' => $summary,
            'filters' => $filters,
            'periods' => Period::query()->accessibleBy($user)->orderByDesc('id')->get(),
            'restaurants' => Restaurant::query()->accessibleBy($user)->orderBy('code')->get(),
            'shiftCodes' => ShiftCode::query()->orderBy('sort_order')->orderBy('code')->get(),
            'users' => $user->isHrOrAdmin() ? User::query()->orderBy('name')->get(['id', 'name', 'role']) : collect(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();
        $filters = $request->only(['period', 'restaurant', 'date_from', 'date_to', 'shift_code', 'status', 'user_id', 'q']);

        $records = $this->reportService->buildAdjustedQuery($user, $filters)->limit(10000)->get();
        $spreadsheet = $this->reportService->buildTableSpreadsheet($records);

        AuditLogger::log('report.export_table', 'Report', null, null, [
            'row_count' => $records->count(),
            'filters' => array_filter($filters),
        ], $user->id);

        $fileName = 'bao_cao_dieu_chinh_ca_' . now()->format('Ymd_Hi') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
