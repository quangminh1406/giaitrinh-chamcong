<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Modules\Audit\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $employees = Employee::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where('att_code', 'like', "%{$q}%")
                    ->orWhere('emp_code', 'like', "%{$q}%")
                    ->orWhere('full_name', 'like', "%{$q}%");
            })
            ->orderBy('att_code')
            ->paginate(30)
            ->withQueryString();

        return view('admin.employees.index', [
            'employees' => $employees,
            'q' => $q,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'att_code' => ['required', 'string', 'max:30', 'unique:employees,att_code'],
            'emp_code' => ['nullable', 'string', 'max:30'],
            'full_name' => ['required', 'string', 'max:190'],
        ]);

        $employee = Employee::query()->create([
            'att_code' => trim($data['att_code']),
            'emp_code' => $data['emp_code'] ? trim($data['emp_code']) : null,
            'full_name' => trim($data['full_name']),
            'is_active' => true,
        ]);

        AuditLogger::log('employee.create', 'Employee', $employee->id, null, $employee->only('att_code', 'emp_code', 'full_name'));

        return back()->with('success', "Đã thêm nhân viên {$employee->full_name}.");
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $data = $request->validate([
            'att_code' => ['required', 'string', 'max:30', Rule::unique('employees', 'att_code')->ignore($employee->id)],
            'emp_code' => ['nullable', 'string', 'max:30'],
            'full_name' => ['required', 'string', 'max:190'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $old = $employee->only('att_code', 'emp_code', 'full_name', 'is_active');
        $employee->update([
            'att_code' => trim($data['att_code']),
            'emp_code' => $data['emp_code'] ? trim($data['emp_code']) : null,
            'full_name' => trim($data['full_name']),
            'is_active' => $request->boolean('is_active'),
        ]);

        AuditLogger::log('employee.update', 'Employee', $employee->id, $old, $employee->only('att_code', 'emp_code', 'full_name', 'is_active'));

        return back()->with('success', "Đã cập nhật nhân viên {$employee->full_name}.");
    }
}
