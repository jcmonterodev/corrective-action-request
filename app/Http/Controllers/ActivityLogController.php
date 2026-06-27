<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\ActivityLog;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $page = max((int) $request->input('page', 1), 1);
        $search = substr(trim($request->input('search', '')), 0, 255);
        $perPageOptions = [5, 10, 25, 50];
        $perPage = in_array((int)$request->input('per_page', 5), $perPageOptions) ? (int)$request->input('per_page') : 5;

        $sortKey = $request->input('sort_key', 'created_at');
        $sortOrder = $request->input('sort_order', 'desc');
        $safeSortKeys = ['user', 'action', 'page', 'created_at'];
        $safeSortOrders = ['asc', 'desc'];

        $sortKey = in_array($sortKey, $safeSortKeys) ? $sortKey : 'created_at';
        $sortOrder = in_array($sortOrder, $safeSortOrders) ? $sortOrder : 'desc';

        $query = ActivityLog::with('user.employee');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('action', 'like', "%{$search}%")
                    ->orWhere('page', 'like', "%{$search}%")
                    ->orWhereHas('user.employee', function ($q2) use ($search) {
                        $q2->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%");
                    });
            });
        }

        if ($sortKey === 'user') {
            $query->join('users', 'car_activity_logs.user_id', '=', 'users.id')
                ->join('employees', 'users.employee_id', '=', 'employees.id') // 👈 join employee
                ->orderBy('employees.last_name', $sortOrder)
                ->select('car_activity_logs.*');
        } else {
            $query->orderBy($sortKey, $sortOrder);
        }
        $tableData = $query->paginate($perPage, ['*'], 'page', $page)->withQueryString();



        // Transform for frontend
        $tableData->getCollection()->transform(function ($log) {
            $employee = $log->user?->employee;
            return [
                'id' => $log->id,
                'user'       => $employee ? [           // 👈 pull name parts from employee
                    'firstname'  => $employee->firstname,   // 👈 no underscore
                    'lastname'   => $employee->lastname,    // 👈 no underscore
                    'middlename' => $employee->middlename,  // 👈 no underscore
                    'extension'  => $employee->extension ?? null,
                ] : null,
                'action' => ucfirst($log->action),
                'page' => $log->page,
                'changes' => $this->buildSnapshot($log),
                'created_at' => $log->created_at->toDateTimeString(),
            ];
        });

        return Inertia::render('ActivityLogs/Index', [
            'tableData' => $tableData,
            'filters' => [
                'search' => $search,
                'page' => $page,
                'per_page' => $perPage,
                'sort_key' => $sortKey,
                'sort_order' => $sortOrder,
            ],
        ]);
    }


    private function buildSnapshot(ActivityLog $log): array
    {
        $old = $log->old_values ?? [];
        $new = $log->new_values ?? [];

        $ignored = ['id', 'created_at', 'updated_at'];

        $changed = [];

        foreach ($new as $key => $value) {
            if (in_array($key, $ignored)) continue;

            if (($old[$key] ?? null) != $value) {
                $changed[] = $key;
            }
        }

        return [
            'old' => $this->normalizeValues($old, $ignored),
            'new' => $this->normalizeValues($new, $ignored),
            'changed' => $changed,
        ];
    }

    private function normalizeValues(array $data, array $ignored): array
    {
        $out = [];

        foreach ($data as $key => $value) {
            if (in_array($key, $ignored)) continue;

            // Handle JSON strings (permissions case)
            if (is_string($value) && $this->isJson($value)) {
                $value = json_decode($value, true);
            }

            $out[$key] = $value;
        }

        return $out;
    }

    private function isJson($value): bool
    {
        json_decode($value);
        return json_last_error() === JSON_ERROR_NONE;
    }
}