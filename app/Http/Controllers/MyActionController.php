<?php

namespace App\Http\Controllers;

use App\Models\CarCorrectiveAction;
use App\Models\CarRequest;
use App\Models\Employee;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Log;

class MyActionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $employee = $user->employee;

        if (!$employee) {
            return Inertia::render('MyActions/Index', [
                'tableData' => [
                    'data'         => [],
                    'current_page' => 1,
                    'last_page'    => 1,
                    'per_page'     => 10,
                    'total'        => 0,
                    'from'         => null,
                    'to'           => null,
                ],
                'filters' => [
                    'search'          => '',
                    'per_page'        => 10,
                    'sort_key'        => 'timeline',
                    'sort_order'      => 'asc',
                    'car_status'      => null,
                    'action_status'   => null,
                    'category'        => null,
                ],
            ]);
        }

        // ── 1. Raw inputs ──────────────────────────────────────────────────────
        $perPageRaw       = $request->input('per_page', 10);
        $sortKeyRaw       = $request->input('sort_key', 'timeline');
        $sortOrderRaw     = $request->input('sort_order', 'asc');
        $search           = substr(trim($request->input('search', '')), 0, 255);
        $carStatusRaw     = $request->input('car_status', '');
        $actionStatusRaw  = $request->input('action_status', '');
        $sourceRaw  = $request->input('source', '');
        $categoryRaw      = $request->input('category', '');
        $timelineFromRaw = $request->input('timeline_from', '');
        $timelineToRaw   = $request->input('timeline_to', '');

        // ── 2. Allowlists ──────────────────────────────────────────────────────
        $safePerPageOptions  = [5, 10, 25, 50];
        $safeSortKeys        = ['timeline', 'status', 'action'];
        $safeCarStatuses     = ['open', 'in-progress', 'closed', 'cancel', 'escalated'];
        $safeActionStatuses  = ['pending', 'in-progress', 'completed', 'overdue'];
        $safeCategories      = ['internal-audit', 'external-audit', 'internal-complaint', 'customer-complaint', 'customer-audit', 'community-concern', 'quality-rejects', 'supplier-non-conformance', 'others'];
        $safeSources         = ['internal', 'external'];
        $knownCategories     = array_filter($safeCategories, fn($c) => $c !== 'others');
        $timelineFrom = $timelineFromRaw && strtotime($timelineFromRaw) ? $timelineFromRaw : null;
        $timelineTo   = $timelineToRaw   && strtotime($timelineToRaw)   ? $timelineToRaw   : null;

        if ($timelineFrom && $timelineTo && $timelineFrom > $timelineTo) {
            [$timelineFrom, $timelineTo] = [$timelineTo, $timelineFrom];
        }

        // ── 3. Sanitize ────────────────────────────────────────────────────────
        $perPage      = in_array((int) $perPageRaw, $safePerPageOptions) ? (int) $perPageRaw : 10;
        $sortKey      = in_array($sortKeyRaw, $safeSortKeys) ? $sortKeyRaw : 'timeline';
        $sortOrder    = $sortOrderRaw === 'desc' ? 'desc' : 'asc';
        $carStatus    = in_array($carStatusRaw, $safeCarStatuses)    ? $carStatusRaw   : null;
        $actionStatus = in_array($actionStatusRaw, $safeActionStatuses) ? $actionStatusRaw : null;
        $source       = in_array($sourceRaw, $safeSources)      ? $sourceRaw   : null;
        $category     = in_array($categoryRaw, $safeCategories)      ? $categoryRaw    : null;

        // ── 4. Query ───────────────────────────────────────────────────────────
        $query = CarCorrectiveAction::with(['carRequest'])
            ->where('action_owner_id', $employee->id)
            ->when($search, function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('action', 'like', "%{$search}%")
                        ->orWhereHas(
                            'carRequest',
                            fn($q2) =>
                            $q2->where('car_no', 'like', "%{$search}%")
                                ->orWhere('findings', 'like', "%{$search}%")
                        );
                });
            })
            ->when($carStatus, fn($q) => $q->whereHas('carRequest', fn($q2) => $q2->where('status', $carStatus)))
            ->when($actionStatus, fn($q) => $q->where('status', $actionStatus))
            ->when($category, function ($q) use ($category, $knownCategories) {
                if ($category === 'others') {
                    $q->whereHas(
                        'carRequest',
                        fn($q2) =>
                        $q2->where(function ($inner) use ($knownCategories) {
                            $inner->whereNull('category')
                                ->orWhereNotIn('category', $knownCategories);
                        })
                    );
                } else {
                    $q->whereHas('carRequest', fn($q2) => $q2->where('category', $category));
                }
            })
            ->when($source, fn($q) => $q->whereHas('carRequest', fn($q2) => $q2->where('source', $source)))
            ->when($timelineFrom, fn($q) => $q->whereDate('timeline', '>=', $timelineFrom))
            ->when($timelineTo,   fn($q) => $q->whereDate('timeline', '<=', $timelineTo))
            ->orderBy($sortKey, $sortOrder);

        $tableData = $query
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn($action) => [
                'id'            => $action->id,
                'car_id'        => $action->car_request_id,
                'car_no'        => $action->carRequest->car_no ?? '—',
                'car_status'    => $action->carRequest->status ?? '—',
                'findings'      => $action->carRequest->findings ?? '—',
                'category'      => $action->carRequest->category ?? '—',
                'action'        => $action->action,
                'timeline'      => $action->timeline,
                'status'        => $action->status,
            ]);

        return Inertia::render('MyAction/Index', [
            'tableData' => $tableData,
            'filters'   => [
                'search'        => $search,
                'per_page'      => $perPage,
                'sort_key'      => $sortKey,
                'sort_order'    => $sortOrder,
                'car_status'    => $carStatus,
                'action_status' => $actionStatus,
                'source'        => $source,
                'category'      => $category,
                'timeline_from' => $timelineFrom,
                'timeline_to'   => $timelineTo,
            ],
        ]);
    }

    public function show(int $id, Request $request)
    {
        $employee = $request->user()->employee;

        $carRequest = CarRequest::with([
            'correctiveActions.actionOwner:id,firstname,middlename,lastname,extension',
            'followUps.verifiedBy:id,firstname,middlename,lastname,extension',
        ])->findOrFail($id);

        $myActionIds = $carRequest->correctiveActions
            ->where('action_owner_id', $employee->id)
            ->pluck('id')
            ->toArray();


        if (empty($myActionIds)) {
            return Inertia::render('Errors/NoPermission', [
                'message' => 'You are not an action owner of this CAR request.',
            ])->toResponse(request())->setStatusCode(403);
        }

        return Inertia::render('CarRequest/Show', [
            'carRequest' => $carRequest,
            'backUrl'    => route('my-actions.index'),
        ]);
    }

    public function edit(CarRequest $carRequest, Request $request)
    {
        $employee = $request->user()->employee;

        $carRequest->load([
            'correctiveActions.actionOwner:id,firstname,middlename,lastname,extension',
            'followUps.verifiedBy:id,firstname,middlename,lastname,extension',
        ]);

        $myActionIds = $carRequest->correctiveActions
            ->where('action_owner_id', $employee->id)
            ->pluck('id')
            ->toArray();


        if (empty($myActionIds)) {
            return Inertia::render('Errors/NoPermission', [
                'message' => 'You are not an action owner of this CAR request.',
            ])->toResponse(request())->setStatusCode(403);
        }

        return Inertia::render('MyAction/Form', [
            'carRequest'  => $carRequest,
            'employees'   => Employee::select('id', 'firstname', 'middlename', 'lastname', 'extension')
                ->orderBy('lastname')
                ->get(),
            'myActionIds' => $myActionIds,
            'backUrl'     => route('my-actions.index'),
        ]);
    }


    public function update(Request $request, CarRequest $carRequest)
    {
        // 1️⃣ Authorize
        if ($carRequest->status === 'closed') {
            return redirect()
                ->route('my-actions.index')
                ->with('warning', "This CAR-{$carRequest->car_no} is closed and cannot be edited.");
        }
        if ($carRequest->status === 'cancel') {
            return redirect()
                ->route('my-actions.index')
                ->with('error', "This CAR-{$carRequest->car_no} is cancelled and cannot be edited.");
        }

        $employeeId = (int) Auth::user()->user_id;

        // 2️⃣ Validate
        $data = $request->validate([
            'correctiveActions'                => 'required|array|min:1',
            'correctiveActions.*.id'           => 'nullable|integer|exists:car_corrective_action,id',
            'correctiveActions.*.timelineDate' => 'nullable|date',
            'correctiveActions.*.status'       => 'nullable|string|in:open,in-progress,completed,overdue',
            'correctiveActions.*.remarks'      => 'nullable|string|max:1000',
        ]);

        // 3️⃣ Capture changes BEFORE updating (for creator notification)
        [$timelineChanges, $remarksChanges] = $this->detectChanges(
            $carRequest,
            $data['correctiveActions'],
            $employeeId
        );

        // 4️⃣ Apply updates (only actions owned by this employee)
        $this->applyActionUpdates($carRequest, $data['correctiveActions'], $employeeId);

        // 5️⃣ Auto-derive and apply CAR status
        $carRequest->refresh();
        $newStatus = $this->deriveAndApplyStatus($carRequest);

        // 6️⃣ Fire emails based on what happened
        if ($newStatus === 'closed') {
            $this->emailService->notifyCreatorOnCompletion($carRequest);
        } elseif (!empty($timelineChanges) || !empty($remarksChanges)) {
            $this->emailService->notifyCreatorOnActionOwnerUpdate(
                $carRequest,
                Auth::user(),
                $timelineChanges,
                $remarksChanges,
            );
        }

        return redirect()
            ->route('my-actions.index')
            ->with('success', 'Your corrective action has been updated successfully.');
    }

    private function detectChanges(CarRequest $carRequest, array $actions, int $employeeId): array
    {
        $timelineChanges = [];
        $remarksChanges  = [];

        foreach ($actions as $action) {
            if (empty($action['id'])) continue;

            $original = $carRequest->correctiveActions()
                ->where('id', $action['id'])
                ->where('action_owner_id', $employeeId)
                ->first();

            if (!$original) continue;

            if ($original->timeline !== ($action['timelineDate'] ?? null)) {
                $timelineChanges[] = [
                    'action'   => $original->action,
                    'old_date' => $original->timeline,
                    'new_date' => $action['timelineDate'] ?? null,
                ];
            }

            if (!empty($action['remarks']) && $action['remarks'] !== $original->remarks) {
                $remarksChanges[] = [
                    'action'      => $original->action,
                    'old_remarks' => $original->remarks,
                    'remarks'     => $action['remarks'],
                ];
            }
        }

        return [$timelineChanges, $remarksChanges];
    }
    private function applyActionUpdates(CarRequest $carRequest, array $actions, int $employeeId): void
    {
        foreach ($actions as $action) {
            if (empty($action['id'])) continue;

            $correctiveAction = $carRequest->correctiveActions()
                ->where('id', $action['id'])
                ->where('action_owner_id', $employeeId)
                ->first();

            if (!$correctiveAction) continue;

            $isLocked = $correctiveAction->status === 'overdue'
                || ($correctiveAction->timeline !== null && $correctiveAction->timeline < now()->toDateString());

            if ($isLocked) continue;

            $correctiveAction->update([
                'timeline' => $action['timelineDate'] ?? $correctiveAction->timeline,
                'remarks'  => $action['remarks'] ?? $correctiveAction->remarks,
                'status'   => !empty($action['timelineDate'])
                    ? ($action['status'] ?? 'open')
                    : 'open',
            ]);
        }
    }
    private function deriveAndApplyStatus(CarRequest $carRequest): string
    {
        $allCompleted = $carRequest->correctiveActions()->exists()
            && $carRequest->correctiveActions()->whereNotIn('status', ['completed', 'overdue'])->doesntExist();

        $outstandingCount = $carRequest->followUps()->where('status', 'outstanding')->count();
        $hasAnyTimeline   = $carRequest->correctiveActions()->whereNotNull('timeline')->exists();
        $hasFollowUps     = $carRequest->followUps()->exists();

        $lastFollowUpStatus = $carRequest->followUps()
            ->orderByDesc('follow_up_date')
            ->orderByDesc('id')
            ->value('status');

        $followUpsClear = !$hasFollowUps || $lastFollowUpStatus === 'closed';

        if ($allCompleted && $followUpsClear) {
            # no status changed - creator will do the closing for CAR
            #$carRequest->update(['status' => 'closed']);
            return 'closed';
        }

        if ($outstandingCount >= 4) {
            $carRequest->update(['status' => 'escalated']);
            return 'escalated';
        }

        $newStatus = $hasAnyTimeline ? 'in-progress' : 'open';
        $carRequest->update(['status' => $newStatus]);
        return $newStatus;
    }
}
