<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use App\Models\UserPermission;
use Illuminate\Http\Request;

class UserPermissionController extends Controller
{
    public function index(Request $request)
    {
        // 1️⃣ Get raw inputs (what the user typed)
        $pageRaw = $request->input('page', 1);
        $searchRaw = $request->input('search', '');
        $perPageRaw = $request->input('per_page', 5);
        $sortKeyRaw = $request->input('sort_key', 'name');
        $sortOrderRaw = $request->input('sort_order', 'asc');

        // 2️⃣ Sanitize / validate for safe query use
        $safePerPageOptions = [5, 10, 25, 50];
        $safeSortKeys = ['name'];
        $safeSortOrders = ['asc', 'desc'];

        $page = is_numeric($pageRaw) && (int)$pageRaw > 0 ? (int)$pageRaw : 1;
        $perPage = in_array($perPageRaw, $safePerPageOptions) ? $perPageRaw : 5;
        $sortKey = in_array($sortKeyRaw, $safeSortKeys) ? $sortKeyRaw : 'name';
        $sortOrder = in_array($sortOrderRaw, $safeSortOrders) ? $sortOrderRaw : 'asc';
        $search = substr(trim($searchRaw), 0, 255); // limit length

        // 3️⃣ Prepare validation errors (include what user typed)
        $errors = [];
        if (!is_numeric($pageRaw) || (int)$pageRaw <= 0) {
            $errors['page'] = ["The page number is invalid. \"$pageRaw\""];
        }
        if (!in_array($perPageRaw, $safePerPageOptions)) {
            $errors['per_page'] = ["The selected per page is invalid. \"$perPageRaw\""];
        }
        if (!in_array($sortKeyRaw, $safeSortKeys)) {
            $errors['sort_key'] = ["The selected sort key is invalid. \"$sortKeyRaw\""];
        }
        if (!in_array($sortOrderRaw, $safeSortOrders)) {
            $errors['sort_order'] = ["The selected sort order is invalid. \"$sortOrderRaw\""];
        }
        if (strlen($searchRaw) > 255) {
            $errors['search'] = ["Search is too long. \"$searchRaw\""];
        }

        // 4️⃣ Build query using sanitized values
        $query = UserPermission::query();

        if ($search) {
            $query->where('name', 'like', "%{$search}%")
                ->orWhere('status', 'like', "%{$search}%");
        }

        $query->orderBy($sortKey, $sortOrder);

        $userPermissions = $query->paginate($perPage)->withQueryString();

        // 5️⃣ Pass raw values and errors to Inertia
        return Inertia::render('UserPermission/Index', [
            'tableData' => $userPermissions,
            'filters' => [
                'search' => $search,
                'page' => $page,
                'per_page' => $perPage,
                'sort_key' => $sortKey,
                'sort_order' => $sortOrder,
            ],
            'errors' => $errors,
        ]);
    }


    public function create()
    {
        return Inertia::render('UserPermission/Form');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'permissions' => 'required|array',
            'status' => 'required|in:active,inactive', // only allow these strings
        ]);

        UserPermission::create($data);

        return redirect()->route('user-permissions.index')->with('success', 'User Permission created!');
    }

    public function edit(int $id)
    {
        $userPermission = UserPermission::findOrFail($id);
        return Inertia::render('UserPermission/Form', [
            'userPermission' => [
                'id' => $userPermission->id,
                'name' => $userPermission->name,
                'permissions' => $userPermission->permissions,
                'status' => $userPermission->status, // convert boolean to string
            ]
        ]);
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'permissions' => 'required|array',
            'status' => 'required|in:active,inactive', // only allow these strings
        ]);

        $userPermission = UserPermission::findOrFail($id);
        $userPermission->update($data);

        return redirect()->route('user-permissions.index')->with('success', 'User Permission updated!');
    }
    public function destroy(int $id)
    {
        $userPermission = UserPermission::findOrFail($id);

        // Check if any user is using this permission
        if ($userPermission->users()->exists()) {
            return redirect()
                ->route('user-permissions.index')
                ->with('error', 'Cannot delete — this permission is assigned to one or more users.');
        }

        $userPermission->delete();

        return redirect()
            ->route('user-permissions.index')
            ->with('success', 'User Permission deleted!');
    }
}
