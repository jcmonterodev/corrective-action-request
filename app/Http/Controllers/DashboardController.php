<?php

namespace App\Http\Controllers;

use App\Helpers\UserNameHelper;
use App\Models\CarRequest;
use App\Models\CarCorrectiveAction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user       = Auth::user();
        $employeeId = $user->user_id;

        // ── Source breakdown zeros for no-permission early return ─────────
        $emptySourceBreakdown = [
            'internal' => ['open' => 0, 'closed' => 0, 'in_progress' => 0, 'escalated' => 0],
            'external' => ['open' => 0, 'closed' => 0, 'in_progress' => 0, 'escalated' => 0],
        ];

        if (empty($user->user_permission_id)) {
            return Inertia::render('Dashboard', [
                'canViewAll'      => false,
                'statusCounts'    => ['open' => 0, 'in_progress' => 0, 'escalated' => 0, 'closed' => 0, 'cancel' => 0],
                'sourceBreakdown' => $emptySourceBreakdown,
                'cars'            => [],
                'totalPages'      => 1,
                'myActions'       => [],
                'monthlyTrend'    => [],
                'activities'      => [],
                'filters'         => [
                    'status' => '',
                    'search' => '',
                    'sort'   => 'date_issued',
                    'dir'    => 'desc',
                    'page'   => 1,
                ],
                'noPermission' => true,
            ]);
        }

        $canViewAll = in_array("viewCarRequests", ($user->permission->permissions ?? []));

        // ── Allowed sort columns ───────────────────────────────────────────
        $allowedSorts = [
            'car_no'      => 'car_no',
            'summary'     => 'findings',
            'source'      => 'source',
            'category'    => 'category',
            'date_issued' => 'date_issued',
            'status'      => 'status',
        ];

        $sortKey    = $allowedSorts[$request->input('sort', 'date_issued')] ?? 'date_issued';
        $sortDir    = $request->input('dir', 'desc') === 'asc' ? 'asc' : 'desc';
        $search     = $request->input('search', '');
        $status     = $request->input('status', '');
        $perPage    = 5;
        $pageNum    = max(1, (int) $request->input('page', 1));

        // ── Reusable scope ────────────────────────────────────────────────
        $scopeToOwner = function ($query) use ($canViewAll, $employeeId) {
            if (!$canViewAll) {
                $query->whereHas(
                    'correctiveActions',
                    fn($q) => $q->where('action_owner_id', $employeeId)
                );
            }
        };

        // ── Status counts ─────────────────────────────────────────────────
        $statusCountsQuery = CarRequest::query();
        $scopeToOwner($statusCountsQuery);

        $rawCounts = $statusCountsQuery
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusCounts = [
            'open'        => (int) ($rawCounts['open']        ?? 0),
            'in_progress' => (int) ($rawCounts['in-progress'] ?? 0),
            'escalated'   => (int) ($rawCounts['escalated']   ?? 0),
            'closed'      => (int) ($rawCounts['closed']      ?? 0),
            'cancel'      => (int) ($rawCounts['cancel']      ?? 0),
        ];

        // ── Source & closure breakdown — always unfiltered ────────────────
        $sourceBreakdownQuery = CarRequest::query();
        $scopeToOwner($sourceBreakdownQuery);

        $sourceRaw = $sourceBreakdownQuery
            ->selectRaw('source, status, COUNT(*) as total')
            ->whereIn('source', ['internal', 'external'])
            ->whereIn('status', ['open', 'in-progress', 'escalated', 'closed'])
            ->groupBy('source', 'status')
            ->get();

        $sourceBreakdown = [
            'internal' => [
                'open'        => (int) $sourceRaw->where('source', 'internal')->where('status', 'open')->sum('total'),
                'closed'      => (int) $sourceRaw->where('source', 'internal')->where('status', 'closed')->sum('total'),
                'in_progress' => (int) $sourceRaw->where('source', 'internal')->where('status', 'in-progress')->sum('total'),
                'escalated'   => (int) $sourceRaw->where('source', 'internal')->where('status', 'escalated')->sum('total'),
            ],
            'external' => [
                'open'        => (int) $sourceRaw->where('source', 'external')->where('status', 'open')->sum('total'),
                'closed'      => (int) $sourceRaw->where('source', 'external')->where('status', 'closed')->sum('total'),
                'in_progress' => (int) $sourceRaw->where('source', 'external')->where('status', 'in-progress')->sum('total'),
                'escalated'   => (int) $sourceRaw->where('source', 'external')->where('status', 'escalated')->sum('total'),
            ],
        ];

        // ── CAR list with pagination ───────────────────────────────────────
        $carsQuery = CarRequest::with([
            'correctiveActions' => fn($q) => $q
                ->select('id', 'car_request_id', 'action', 'action_owner_id', 'timeline', 'status')
                ->orderBy('id'),
            'correctiveActions.actionOwner' => fn($q) => $q
                ->select('id', 'firstname', 'middlename', 'lastname', 'extension'),
        ])
            ->select('id', 'car_no', 'findings', 'category', 'source', 'date_issued', 'status');

        $scopeToOwner($carsQuery);

        if ($status && $status !== 'all') {
            $carsQuery->where('status', $status);
        }

        if ($search) {
            $carsQuery->where(function ($q) use ($search) {
                $q->where('findings', 'like', "%{$search}%")
                    ->orWhere('car_no',   'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('source',   'like', "%{$search}%");
            });
        }

        $carsQuery->orderBy($sortKey, $sortDir);

        $totalCount = (clone $carsQuery)->count();
        $totalPages = (int) ceil($totalCount / $perPage);
        $totalPages = max(1, $totalPages);
        $pageNum    = min($pageNum, $totalPages);

        $cars = $carsQuery
            ->offset(($pageNum - 1) * $perPage)
            ->limit($perPage)
            ->get()
            ->map(function ($car) {
                $actions = $car->correctiveActions;

                $earliestTimeline = $actions
                    ->whereNotNull('timeline')
                    ->sortBy('timeline')
                    ->first()?->timeline;

                return [
                    'id'          => $car->id,
                    'car_no'      => str_pad($car->car_no, 3, '0', STR_PAD_LEFT),
                    'summary'     => $car->findings,
                    'category'    => $car->category,
                    'source'      => $car->source,
                    'date_issued' => $car->date_issued?->format('Y-m-d'),
                    'status'      => $car->status,
                    'timeline'    => $earliestTimeline
                        ? \Carbon\Carbon::parse($earliestTimeline)->format('Y-m-d')
                        : null,
                    'action_owners' => $actions
                        ->map(fn($a) => $a->actionOwner)
                        ->filter()
                        ->unique('id')
                        ->map(fn($e) => [
                            'id'       => $e->id,
                            'name'     => UserNameHelper::getFullName($e->firstname, $e->middlename, $e->lastname, $e->extension),
                            'initials' => UserNameHelper::getInitials($e->firstname, $e->lastname, $e->middlename),
                        ])
                        ->values(),
                    'corrective_actions' => $actions
                        ->values()
                        ->map(fn($a, $idx) => [
                            'n'        => $idx + 1,
                            'action'   => $a->action,
                            'owner'    => $a->actionOwner
                                ? UserNameHelper::getFullName(
                                    $a->actionOwner->firstname,
                                    $a->actionOwner->middlename,
                                    $a->actionOwner->lastname,
                                    $a->actionOwner->extension,
                                )
                                : null,
                            'initials' => $a->actionOwner
                                ? UserNameHelper::getInitials(
                                    $a->actionOwner->firstname,
                                    $a->actionOwner->lastname,
                                    $a->actionOwner->middlename,
                                )
                                : null,
                            'timeline' => $a->timeline?->format('Y-m-d'),
                            'status'   => $a->status,
                        ])
                        ->values(),
                ];
            });

        // ── My actions ────────────────────────────────────────────────────
        $myActions = CarCorrectiveAction::with([
            'carRequest:id,car_no,status',
        ])
            ->select('id', 'car_request_id', 'action', 'action_owner_id', 'timeline', 'status')
            ->where('action_owner_id', $employeeId)
            ->whereHas('carRequest', fn($q) => $q->whereNotIn('status', ['closed', 'cancel']))
            ->orderByRaw("FIELD(status, 'overdue', 'in-progress', 'open', 'completed')")
            ->orderBy('timeline')
            ->limit(10)
            ->get()
            ->map(fn($a) => [
                'id'       => $a->id,
                'car_id'   => $a->car_request_id,
                'car_no'   => 'CAR-' . str_pad($a->carRequest->car_no, 3, '0', STR_PAD_LEFT),
                'action'   => $a->action,
                'timeline' => $a->timeline?->format('Y-m-d'),
                'status'   => $a->status,
            ]);

        // ── Monthly trend ─────────────────────────────────────────────────
        $trendQuery = CarRequest::query();
        $scopeToOwner($trendQuery);

        $trendRaw = $trendQuery
            ->selectRaw('
                YEAR(date_issued)  AS yr,
                MONTH(date_issued) AS mo,
                status,
                COUNT(*)           AS total
            ')
            ->where('date_issued', '>=', now()->subMonths(5)->startOfMonth())
            ->whereIn('status', ['closed', 'in-progress', 'escalated', 'open'])
            ->groupBy('yr', 'mo', 'status')
            ->get();

        $monthlyTrend = collect(range(5, 0))->map(function ($offset) use ($trendRaw) {
            $date  = now()->subMonths($offset);
            $slice = $trendRaw
                ->where('yr', $date->year)
                ->where('mo', $date->month);

            return [
                'month'       => $date->format('M'),
                'closed'      => (int) $slice->where('status', 'closed')->sum('total'),
                'in_progress' => (int) $slice->where('status', 'in-progress')->sum('total'),
                'escalated'   => (int) $slice->where('status', 'escalated')->sum('total'),
                'open'        => (int) $slice->where('status', 'open')->sum('total'),
            ];
        })->values();

        // ── Recent activity ───────────────────────────────────────────────
        $activitiesQuery = CarRequest::select('id', 'car_no', 'status', 'updated_at');
        $scopeToOwner($activitiesQuery);

        $activities = $activitiesQuery
            ->latest('updated_at')
            ->limit(8)
            ->get()
            ->map(fn($car) => [
                'id'          => $car->id,
                'type'        => match ($car->status) {
                    'closed'      => 'closed',
                    'escalated'   => 'escalated',
                    'cancel'      => 'cancelled',
                    'in-progress' => 'updated',
                    default       => 'created',
                },
                'car_no'      => 'CAR-' . str_pad($car->car_no, 3, '0', STR_PAD_LEFT),
                'description' => match ($car->status) {
                    'closed'      => 'CAR-' . str_pad($car->car_no, 3, '0', STR_PAD_LEFT) . ' was closed',
                    'escalated'   => 'CAR-' . str_pad($car->car_no, 3, '0', STR_PAD_LEFT) . ' was auto-escalated',
                    'cancel'      => 'CAR-' . str_pad($car->car_no, 3, '0', STR_PAD_LEFT) . ' was cancelled',
                    'in-progress' => 'CAR-' . str_pad($car->car_no, 3, '0', STR_PAD_LEFT) . ' corrective actions updated',
                    default       => 'CAR-' . str_pad($car->car_no, 3, '0', STR_PAD_LEFT) . ' was created',
                },
                'performed_by' => '',
                'created_at'   => $car->updated_at->diffForHumans(),
            ]);

        return Inertia::render('Dashboard', [
            'canViewAll'      => $canViewAll,
            'statusCounts'    => $statusCounts,
            'sourceBreakdown' => $sourceBreakdown,
            'cars'            => $cars,
            'totalPages'      => $totalPages,
            'totalCount'      => $totalCount,
            'myActions'       => $myActions,
            'monthlyTrend'    => $monthlyTrend,
            'activities'      => $activities,
            'filters'         => [
                'status' => $status,
                'search' => $search,
                'sort'   => $request->input('sort', 'date_issued'),
                'dir'    => $sortDir,
                'page'   => $pageNum,
            ],
        ]);
    }
}
