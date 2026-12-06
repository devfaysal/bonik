<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Activitylog\Models\Activity;

class AuditLogController extends Controller
{
    /** @var array<string, string> */
    public const LOG_NAMES = [
        'auth' => 'Authentication',
        'staff' => 'Staff',
        'settings' => 'Settings',
        'inventory' => 'Inventory',
        'sales' => 'Sales',
        'payments' => 'Payments',
        'purchases' => 'Purchases',
        'service' => 'After-sales',
        'quotes' => 'Quotations',
        'customers' => 'Customers',
    ];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'log' => ['nullable', 'string', Rule::in(array_keys(self::LOG_NAMES))],
            'causer_id' => ['nullable', 'integer', 'exists:users,id'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $log = $filters['log'] ?? '';
        $causerId = isset($filters['causer_id']) ? (int) $filters['causer_id'] : null;
        $search = $filters['q'] ?? '';

        $activities = Activity::with('causer')
            ->when($log !== '', fn ($query) => $query->where('log_name', $log))
            ->when($causerId !== null, fn ($query) => $query->where('causer_type', User::class)->where('causer_id', $causerId))
            ->when($search !== '', fn ($query) => $query->where('description', 'like', "%$search%"))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('audit.index', [
            'activities' => $activities,
            'logs' => self::LOG_NAMES,
            'staff' => User::orderBy('name')->orderBy('id')->get(['id', 'name']),
            'log' => $log,
            'causerId' => $causerId,
            'search' => $search,
        ]);
    }
}
