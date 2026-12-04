<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShiftCode;
use App\Modules\Audit\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShiftCodeController extends Controller
{
    public function index(): View
    {
        return view('admin.shift-codes.index', [
            'shiftCodes' => ShiftCode::query()->orderBy('sort_order')->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:shift_codes,code'],
            'label' => ['nullable', 'string', 'max:190'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $code = ShiftCode::query()->create([
            'code' => trim($data['code']),
            'label' => $data['label'] ? trim($data['label']) : null,
            'sort_order' => (int) ($data['sort_order'] ?? 100),
            'is_active' => true,
            'auto_created' => false,
        ]);

        AuditLogger::log('shift_code.create', 'ShiftCode', $code->id, null, $code->only('code', 'label', 'sort_order'));

        return back()->with('success', "Đã thêm mã ca {$code->code}.");
    }

    public function update(Request $request, ShiftCode $shiftCode): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('shift_codes', 'code')->ignore($shiftCode->id)],
            'label' => ['nullable', 'string', 'max:190'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $old = $shiftCode->only('code', 'label', 'sort_order', 'is_active');
        $shiftCode->update([
            'code' => trim($data['code']),
            'label' => $data['label'] ? trim($data['label']) : null,
            'sort_order' => (int) ($data['sort_order'] ?? 100),
            'is_active' => $request->boolean('is_active'),
        ]);

        AuditLogger::log('shift_code.update', 'ShiftCode', $shiftCode->id, $old, $shiftCode->only('code', 'label', 'sort_order', 'is_active'));

        return back()->with('success', "Đã cập nhật mã ca {$shiftCode->code}.");
    }
}
