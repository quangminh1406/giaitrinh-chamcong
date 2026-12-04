<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Modules\Audit\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RestaurantController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $restaurants = Restaurant::query()
            ->withCount('users')
            ->when($q !== '', fn ($query) => $query->where('code', 'like', "%{$q}%")->orWhere('name', 'like', "%{$q}%"))
            ->orderBy('code')
            ->paginate(25)
            ->withQueryString();

        return view('admin.restaurants.index', [
            'restaurants' => $restaurants,
            'q' => $q,
            'canManage' => $request->user()->isAdmin(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:60', 'unique:restaurants,code'],
            'name' => ['required', 'string', 'max:190'],
        ]);

        $restaurant = Restaurant::query()->create([
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'is_active' => true,
        ]);

        AuditLogger::log('restaurant.create', 'Restaurant', $restaurant->id, null, $restaurant->only('code', 'name', 'is_active'));

        return back()->with('success', "Đã thêm nhà hàng {$restaurant->code}.");
    }

    public function update(Request $request, Restaurant $restaurant): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:60', Rule::unique('restaurants', 'code')->ignore($restaurant->id)],
            'name' => ['required', 'string', 'max:190'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $old = $restaurant->only('code', 'name', 'is_active');
        $restaurant->update([
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'is_active' => $request->boolean('is_active'),
        ]);

        AuditLogger::log('restaurant.update', 'Restaurant', $restaurant->id, $old, $restaurant->only('code', 'name', 'is_active'));

        return back()->with('success', "Đã cập nhật nhà hàng {$restaurant->code}.");
    }
}
