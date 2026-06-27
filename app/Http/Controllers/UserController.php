<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserPermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class UserController extends Controller
{
    public function index(Request $request)
    {
        // ── 1. Raw inputs ──────────────────────────────────────────────────────
        $pageRaw      = $request->input('page', 1);
        $searchRaw    = $request->input('search', '');
        $perPageRaw   = $request->input('per_page', 10);
        $sortKeyRaw   = $request->input('sort_key', 'lastname');
        $sortOrderRaw = $request->input('sort_order', 'asc');

        // ── 2. Allowlists ──────────────────────────────────────────────────────
        $safePerPageOptions = [5, 10, 25, 50];
        $safeSortKeys       = ['lastname', 'email', 'permission_name'];
        $safeSortOrders     = ['asc', 'desc'];

        // ── 3. Sanitize ────────────────────────────────────────────────────────
        $page      = is_numeric($pageRaw) && (int) $pageRaw > 0 ? (int) $pageRaw : 1;
        $perPage   = in_array((int) $perPageRaw, $safePerPageOptions) ? (int) $perPageRaw : 10;
        $sortKey   = in_array($sortKeyRaw, $safeSortKeys) ? $sortKeyRaw : 'lastname';
        $sortOrder = in_array($sortOrderRaw, $safeSortOrders) ? $sortOrderRaw : 'asc';
        $search    = substr(trim($searchRaw), 0, 255);

        // ── 4. Validation errors (echoed back for the UI) ──────────────────────
        $errors = [];

        if (!is_numeric($pageRaw) || (int) $pageRaw <= 0) {
            $errors['page'] = ["Invalid page number: \"{$pageRaw}\""];
        }
        if (!in_array((int) $perPageRaw, $safePerPageOptions)) {
            $errors['per_page'] = ["Invalid per-page value: \"{$perPageRaw}\""];
        }
        if (!in_array($sortKeyRaw, $safeSortKeys)) {
            $errors['sort_key'] = ["Invalid sort key: \"{$sortKeyRaw}\""];
        }
        if (!in_array($sortOrderRaw, $safeSortOrders)) {
            $errors['sort_order'] = ["Invalid sort order: \"{$sortOrderRaw}\""];
        }
        if (strlen($searchRaw) > 255) {
            $errors['search'] = ["Search query is too long."];
        }

        $sortKeyMap = [
            'lastname'        => 'employees.lastname',
            'email'           => 'users.email',
            'permission_name' => 'car_user_permissions.name',
        ];
        $resolvedSortKey = $sortKeyMap[$sortKey];

        // ── 5. Query ───────────────────────────────────────────────────────────
        $query = User::query()
            ->join('employees', 'employees.id', '=', 'users.user_id')
            ->leftJoin('car_user_permissions', 'car_user_permissions.id', '=', 'users.user_permission_id')
            ->select([
                'users.id',
                'users.email',
                'users.user_permission_id',
                'employees.firstname',
                'employees.middlename',
                'employees.lastname',
                'employees.extension',
                'car_user_permissions.name AS permission_name',
            ])
            ->when($search, function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('employees.firstname',          'like', "%{$search}%")
                        ->orWhere('employees.lastname',         'like', "%{$search}%")
                        ->orWhere('users.email',                'like', "%{$search}%")
                        ->orWhere('car_user_permissions.name',  'like', "%{$search}%");
                });
            })
            ->when(
                $resolvedSortKey === 'employees.lastname',
                fn($q) => $q->orderBy('employees.lastname',   $sortOrder)
                    ->orderBy('employees.middlename', $sortOrder),
                fn($q) => $q->orderBy($resolvedSortKey, $sortOrder)
            );  // ← semicolon was missing here

        $tableData = $query->paginate($perPage)->withQueryString();

        // ── 6. Inertia response ────────────────────────────────────────────────
        return Inertia::render('User/Index', [
            'tableData'   => $tableData,
            'permissions' => UserPermission::where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name']),
            'filters' => [
                'search'     => $search,
                'page'       => $page,
                'per_page'   => $perPage,
                'sort_key'   => $sortKey,
                'sort_order' => $sortOrder,
            ],
            'errors' => $errors,
        ]);
    }

    public function edit(int $id)
    {
        $user = User::query()
            ->join('employees', 'employees.id', '=', 'users.user_id')
            ->leftJoin('car_user_permissions', 'car_user_permissions.id', '=', 'users.user_permission_id')
            ->where('users.id', $id)
            ->select([
                'users.id',
                'users.email',
                'users.user_permission_id',
                'employees.firstname',
                'employees.middlename',
                'employees.lastname',
                'employees.extension',
                'car_user_permissions.name AS permission_name',
            ])
            ->firstOrFail();

        return Inertia::render('User/Form', [
            'user'        => $user,
            'permissions' => UserPermission::where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $validated = $request->validate([
            'user_permission_id' => ['nullable', 'exists:car_user_permissions,id'],
        ]);

        User::findOrFail($id)->update($validated);
        return redirect()
            ->route('users.index')
            ->with('success', 'User permission updated.');
    }
}
