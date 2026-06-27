<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Fortify\Features;
use App\Http\Middleware\CheckPermission;
use App\Http\Controllers\UserPermissionController;
use App\Http\Controllers\CarRequestController;
use App\Http\Controllers\MyActionController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Middleware\SyncOverdueActions;
use App\Http\Controllers\UserController;
use App\Http\Controllers\Settings\ProfileController;
use App\Models\Employee;

/* Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canRegister' => Features::enabled(Features::registration()),
    ]);
})->name('home'); */

Route::get('/', fn() => redirect()->route('login'));


Route::middleware(['auth', 'verified', SyncOverdueActions::class])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
});

/* Route::get('dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');
 */

/* Route::get('/test-flash', function () {
    return redirect('/car-requests')->with('error', 'CAR created successfully!');
}); */

Route::post('profile/test-email', [ProfileController::class, 'sendTestEmail'])
    ->middleware(['auth', 'verified', 'throttle:60,1'])
    ->name('profile.test-email')
    ->middleware(CheckPermission::class . ':viewMyActions');

Route::get('/employees/search', function (Request $request) {
    try {
        $query = strip_tags(trim($request->q ?? ''));

        return Employee::select('employees.id', 'firstname', 'middlename', 'lastname', 'extension')
            ->join('users', 'users.user_id', '=', 'employees.id')
            ->whereRaw("users.user_permission_id IS NOT NULL AND users.user_permission_id != ''")
            ->whereNotIn('employees.date_hired', ['', '0'])
            ->whereRaw("employees.date_hired IS NOT NULL")
            ->where('employees.id', '!=', 1)
            ->where(function ($q) {
                $q->whereNull('employees.date_resigned')
                    ->orWhere('employees.date_resigned', '')
                    ->orWhere('employees.date_resigned', '0');
            })
            ->where(function ($q) {
                $q->whereNull('employees.date_retired')
                    ->orWhere('employees.date_retired', '')
                    ->orWhere('employees.date_retired', '0');
            })
            ->when($query, function ($q) use ($query) {
                $q->where(function ($inner) use ($query) {
                    $inner->where('employees.firstname', 'like', "%{$query}%")
                        ->orWhere('employees.lastname', 'like', "%{$query}%")
                        ->orWhere('employees.middlename', 'like', "%{$query}%");
                });
            })
            ->orderBy('employees.lastname')
            ->limit(20)
            ->get();
    } catch (\Exception $e) {
        return response()->json(['error' => 'Search failed'], 500);
    }
})->middleware(['auth', 'verified', 'throttle:60,1'])
    ->name('employees.search')
    ->middleware(CheckPermission::class . ':createCarRequests');

Route::middleware(['auth', 'verified', 'throttle:60,1'])->prefix('users')->group(function () {
    Route::get('/', [UserController::class, 'index'])
        ->name('users.index')
        ->middleware(CheckPermission::class . ':viewUser');

    Route::get('/{id}/edit', [UserController::class, 'edit'])
        ->name('users.edit')
        ->middleware(CheckPermission::class . ':updateUser');

    Route::put('/{id}', [UserController::class, 'update'])
        ->name('users.update')
        ->middleware(CheckPermission::class . ':updateUser');
});

Route::middleware(['auth', 'verified', 'throttle:60,1'])->prefix('my-actions')->group(function () {

    Route::get('/', [MyActionController::class, 'index'])
        ->name('my-actions.index')
        ->middleware(CheckPermission::class . ':viewMyActions');

    Route::get('/{carRequest}/edit', [MyActionController::class, 'edit'])
        ->name('my-actions.edit')
        ->middleware(CheckPermission::class . ':updateMyActions');

    Route::put('/{carRequest}', [MyActionController::class, 'update'])
        ->name('my-actions.update')
        ->middleware([CheckPermission::class . ':updateMyActions', 'throttle:20,1']);

    Route::get('/{id}', [MyActionController::class, 'show'])
        ->name('my-actions.show')
        ->middleware(CheckPermission::class . ':viewMyActions');
});

Route::middleware(['auth', 'verified', 'throttle:60,1'])->prefix('car-requests')->group(function () {

    // Read routes — generous limit
    Route::get('/', [CarRequestController::class, 'index'])
        ->name('car-requests.index')
        ->middleware(CheckPermission::class . ':viewCarRequests');

    Route::get('/create', [CarRequestController::class, 'create'])
        ->name('car-requests.create')
        ->middleware(CheckPermission::class . ':createCarRequests');

    Route::get('/{carRequest}/edit', [CarRequestController::class, 'edit'])
        ->name('car-requests.edit')
        ->middleware(CheckPermission::class . ':updateCarRequests');

    Route::delete('/{carRequest}', [CarRequestController::class, 'destroy'])
        ->name('car-requests.destroy')
        ->middleware(CheckPermission::class . ':deleteCarRequests');

    // Write routes — stricter limit
    Route::post('/', [CarRequestController::class, 'store'])
        ->name('car-requests.store')
        ->middleware([CheckPermission::class . ':createCarRequests', 'throttle:20,1']);

    Route::put('/{carRequest}', [CarRequestController::class, 'update'])
        ->name('car-requests.update')
        ->middleware([CheckPermission::class . ':updateCarRequests', 'throttle:20,1']);

    Route::get('/{id}', [CarRequestController::class, 'show'])
        ->name('car-requests.show')
        ->middleware(CheckPermission::class . ':viewCarRequests');
});

Route::middleware(['auth', 'verified', 'throttle:60,1'])->prefix('user-permissions')->group(function () {
    Route::get('/', [UserPermissionController::class, 'index'])
        ->name('user-permissions.index')
        ->middleware(CheckPermission::class . ':viewUserPermission');

    Route::get('/create', [UserPermissionController::class, 'create'])
        ->name('user-permissions.create')
        ->middleware(CheckPermission::class . ':createUserPermission');

    Route::post('/', [UserPermissionController::class, 'store'])
        ->name('user-permissions.store')
        ->middleware(CheckPermission::class . ':createUserPermission');

    Route::get('/{id}/edit', [UserPermissionController::class, 'edit'])
        ->name('user-permissions.edit')
        ->middleware(CheckPermission::class . ':updateUserPermission');

    Route::put('/{id}', [UserPermissionController::class, 'update'])
        ->name('user-permissions.update')
        ->middleware(CheckPermission::class . ':updateUserPermission');

    Route::delete('/{id}', [UserPermissionController::class, 'destroy'])
        ->name('user-permissions.destroy')
        ->middleware(CheckPermission::class . ':deleteUserPermission');
});

Route::middleware(['auth', 'verified', 'throttle:60,1'])->prefix('activity-logs')->group(function () {
    Route::get('/', [ActivityLogController::class, 'index'])
        ->name('activity-logs.index')
        ->middleware(CheckPermission::class . ':viewActivityLogs');
});


require __DIR__ . '/settings.php';
