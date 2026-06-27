<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Models\CarRequest;
use App\Models\Employee;
use Illuminate\Support\Facades\Auth;

class CarRequestController extends Controller
{
    public function index(Request $request)
    {
        // ── 1. Raw inputs ──────────────────────────────────────────────────────
        $pageRaw      = $request->input('page', 1);
        $searchRaw    = $request->input('search', '');
        $perPageRaw   = $request->input('per_page', 10);
        $sortKeyRaw   = $request->input('sort_key', 'car_no');
        $sortOrderRaw = $request->input('sort_order', 'asc');

        // Extra filter raw inputs
        $statusRaw   = $request->input('status', '');
        $categoryRaw = $request->input('category', '');
        $sourceRaw   = $request->input('source', '');
        $dateFromRaw = $request->input('date_from', '');
        $dateToRaw   = $request->input('date_to', '');

        // ── 2. Allowlists ──────────────────────────────────────────────────────
        $safePerPageOptions = [5, 10, 25, 50];
        $safeSortKeys       = ['car_no', 'date_issued', 'findings', 'category', 'status'];
        $safeSortOrders     = ['asc', 'desc'];
        $safeStatuses       = ['open', 'in-progress', 'closed', 'cancel', 'escalated'];
        $safeCategories     = ['internal-audit', 'external-audit', 'internal-complaint', 'customer-complaint', 'customer-audit', 'community-concern', 'quality-rejects', 'supplier-non-conformance', 'others'];
        $safeSources        = ['internal', 'external'];

        $knownCategories = array_filter($safeCategories, fn($c) => $c !== 'others');

        // ── 3. Sanitize ────────────────────────────────────────────────────────
        $page      = is_numeric($pageRaw) && (int) $pageRaw > 0 ? (int) $pageRaw : 1;
        $perPage   = in_array((int) $perPageRaw, $safePerPageOptions) ? (int) $perPageRaw : 10;
        $sortKey   = in_array($sortKeyRaw, $safeSortKeys)   ? $sortKeyRaw   : 'car_no';
        $sortOrder = in_array($sortOrderRaw, $safeSortOrders) ? $sortOrderRaw : 'asc';
        $search    = substr(trim($searchRaw), 0, 255);

        // Extra filters — null when empty/invalid so ->when() skips them cleanly
        $status   = in_array($statusRaw, $safeStatuses)     ? $statusRaw   : null;
        $category = in_array($categoryRaw, $safeCategories) ? $categoryRaw : null;
        $source   = in_array($sourceRaw, $safeSources)      ? $sourceRaw   : null;
        $dateFrom = $dateFromRaw && strtotime($dateFromRaw)  ? $dateFromRaw : null;
        $dateTo   = $dateToRaw   && strtotime($dateToRaw)    ? $dateToRaw   : null;

        // Ensure date range is chronological — swap silently if backwards
        if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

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

        // ── 5. Query ───────────────────────────────────────────────────────────
        $query = CarRequest::query()
            // Full-text search across meaningful columns
            ->when($search, function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('car_no',   'like', "%{$search}%")
                        ->orWhere('findings', 'like', "%{$search}%");
                });
            })
            // Extra filters — each is a no-op when null
            ->when($status,   fn($q) => $q->where('status',   $status))
            ->when($category, function ($q) use ($category, $knownCategories) {
                if ($category === 'others') {
                    // Return rows whose category is NULL or not in the known list
                    $q->where(function ($inner) use ($knownCategories) {
                        $inner->whereNull('category')
                            ->orWhereNotIn('category', $knownCategories);
                    });
                } else {
                    $q->where('category', $category);
                }
            })
            ->when($source,   fn($q) => $q->where('source',   $source))
            ->when($dateFrom, fn($q) => $q->whereDate('date_issued', '>=', $dateFrom))
            ->when($dateTo,   fn($q) => $q->whereDate('date_issued', '<=', $dateTo))
            // Only load columns the table actually displays — keeps payload lean
            ->select([
                'id',
                'car_no',
                'date_issued',
                'findings',
                'category',
                'source',
                'status',
            ])
            ->orderBy($sortKey, $sortOrder);

        $carRequests = $query->paginate($perPage)->withQueryString();

        // ── 6. Inertia response ────────────────────────────────────────────────
        return Inertia::render('CarRequest/Index', [
            // Paginated rows — Inertia serialises Laravel's LengthAwarePaginator automatically
            'tableData' => $carRequests,

            // Echo back sanitized values so Vue can re-hydrate state on refresh
            'filters' => [
                'search'     => $search,
                'page'       => $page,
                'per_page'   => $perPage,
                'sort_key'   => $sortKey,
                'sort_order' => $sortOrder,
                // Extra filters (null becomes undefined on the JS side — chips won't render)
                'status'     => $status,
                'category'   => $category,
                'source'     => $source,
                'date_from'  => $dateFrom,
                'date_to'    => $dateTo,
            ],

            'errors' => $errors,
        ]);
    }
    public function show(int $id)
    {
        $carRequest = CarRequest::with([
            'correctiveActions.actionOwner:id,firstname,middlename,lastname,extension',
            'followUps.verifiedBy:id,firstname,middlename,lastname,extension',
        ])->findOrFail($id);

        return Inertia::render('CarRequest/Show', [
            'carRequest' => $carRequest,
            'backUrl'    => route('car-requests.index'),
        ]);
    }

    private function generateCarNo(): string
    {
        $year = now()->year;

        $latest = CarRequest::whereYear('created_at', $year)
            ->orderBy('car_no', 'desc')
            ->value('car_no');

        if ($latest) {
            $sequence = (int) substr($latest, -3); // get last 3 digits
            $next = $sequence + 1;
        } else {
            $next = 1; // first record of the year
        }

        return $year . '-' . str_pad($next, 3, '0', STR_PAD_LEFT);
        // 2026-001, 2026-002, etc.
    }
    public function create()
    {
        return Inertia::render('CarRequest/Form', [
            'employees' => Employee::select('employees.id', 'firstname', 'middlename', 'lastname', 'extension')
                ->join('users', 'users.user_id', '=', 'employees.id')
                ->whereRaw("users.user_permission_id IS NOT NULL AND users.user_permission_id != ''")
                ->orderBy('lastname')
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'dateIssued'                           => 'required|date',
            'category'                             => 'required|string|max:255',
            'categoryOther'                        => 'nullable|string|max:255|required_if:category,others',
            'source'                               => 'required|string|max:255',
            'customerName'                         => 'nullable|string|max:255',
            'contactDetails'                       => 'nullable|string|max:255',
            'dateOfIncident'                       => 'required|date',
            'processFunction'                      => 'nullable|string|max:255',
            'isoClauseNo'                          => 'nullable|string|max:255',
            'classification'                       => 'required|string|max:255',
            'summary'                              => 'required|string',
            'immediateActions'                     => 'required|string',
            'rootCause'                            => 'required|string',
            'correctiveActions'                    => 'required|array|min:1',
            'correctiveActions.*.correctiveAction' => 'required|string',
            'correctiveActions.*.actionOwner'      => 'required|integer|exists:employees,id',
            'correctiveActions.*.remarks'          => 'nullable|string|max:1000',
        ]);

        $carRequest = CarRequest::create([
            'car_no' => $this->generateCarNo(),
            'date_issued' => $data['dateIssued'],
            'category'         => $data['category'] === 'others'
                ? trim($data['categoryOther'])
                : trim($data['category']),
            'source'           => $data['source'],
            'customer_supplier'    => $data['customerName'] ?? null,
            'contact'   => $data['contactDetails'] ?? null,
            'date_incident'    => $data['dateOfIncident'],
            'process_function' => $data['processFunction'] ?? null,
            'iso_clause_no'    => $data['isoClauseNo'] ?? null,
            'classification'   => $data['classification'],
            'findings'         => $data['summary'],
            'immediate_action' => $data['immediateActions'],
            'root_cause'       => $data['rootCause'],
            'created_by'       => Auth::id(),
            'created_at'       => now(),
            'status'           => 'open',
        ]);

        $correctiveActions = collect($data['correctiveActions'])->map(fn($action) => [
            'action' => trim($action['correctiveAction']),
            'action_owner_id'   => $action['actionOwner'],
            'remarks'           => $action['remarks'] ?? null,
            'created_at'        => now(),
            'updated_at'        => now(),
        ])->toArray();

        $carRequest->correctiveActions()->createMany($correctiveActions);

        $carRequest->load(['correctiveActions.actionOwner', 'creator']);
        $this->emailService->notifyActionOwnersOnCreation($carRequest);

        return redirect()->route('car-requests.index')->with('success', 'CAR created successfully!');
    }

    public function edit(CarRequest $carRequest)
    {
        $carRequest->load(
            'correctiveActions',
            'followUps.verifiedBy:id,firstname,middlename,lastname,extension',
        );

        return Inertia::render('CarRequest/Form', [
            'carRequest' => $carRequest,
            'employees' => Employee::select('id', 'firstname', 'middlename', 'lastname', 'extension')
                ->orderBy('lastname')
                ->get(),
            'backUrl'    => route('car-requests.index'),
        ]);
    }

    public function update(Request $request, CarRequest $carRequest)
    {
        // 1️⃣ Authorize
        if ($carRequest->status === 'closed') {
            return redirect()
                ->route('car-requests.index')
                ->with('warning', "This CAR-{$carRequest->car_no} is closed and cannot be edited.");
        }
        if ($carRequest->status === 'cancel') {
            return redirect()
                ->route('car-requests.index')
                ->with('error', "This CAR-{$carRequest->car_no} is cancelled and cannot be edited.");
        }

        // 2️⃣ Validate
        $data = $request->validate([
            'dateIssued'                             => 'required|date',
            'category'                               => 'required|string|max:255',
            'categoryOther'                          => 'nullable|string|max:255|required_if:category,others',
            'source'                                 => 'required|in:external,internal',
            'dateOfIncident'                         => 'required|date',
            'classification'                         => 'required|string|max:255',
            'summary'                                => 'required|string',
            'immediateActions'                       => 'required|string',
            'rootCause'                              => 'required|string',
            'carStatus'                              => 'required|string|in:open,in-progress,cancel,escalated,closed',

            'customerName'    => $request->source === 'external' ? 'required|string|max:255' : 'nullable|string|max:255',
            'contactDetails'  => $request->source === 'external' ? 'required|string|max:255' : 'nullable|string|max:255',
            'processFunction' => $request->source === 'internal' ? 'required|string|max:255' : 'nullable|string|max:255',
            'isoClauseNo'     => $request->source === 'internal' ? 'required|string|max:255' : 'nullable|string|max:255',

            // Corrective Actions
            'correctiveActions'                      => 'required|array|min:1',
            'correctiveActions.*.id'                 => 'nullable|integer|exists:car_corrective_action,id',
            'correctiveActions.*.correctiveAction'   => 'required|string',
            'correctiveActions.*.actionOwner'        => 'required|integer|exists:employees,id',
            'correctiveActions.*.timelineDate'       => 'nullable|date',
            'correctiveActions.*.status'             => 'nullable|string|in:open,in-progress,completed,overdue',
            'correctiveActions.*.remarks'            => 'nullable|string|max:1000',

            // Follow-ups
            'followUps'                              => 'nullable|array',
            'followUps.*.id'                         => 'nullable|integer|exists:car_follow_up,id',
            'followUps.*.follow_up_date'             => 'nullable|date',
            'followUps.*.findings'                   => 'nullable|string',
            'followUps.*.verified_by'                => 'nullable|integer|exists:employees,id',
            'followUps.*.status'                     => 'nullable|string|in:closed,outstanding',
            'followUps.*.set_new_date' => [
                'nullable',
                'date',
                function ($attribute, $value, $fail) use ($request) {
                    preg_match('/followUps\.(\d+)\.set_new_date/', $attribute, $matches);
                    $index = $matches[1] ?? null;
                    if ($index !== null) {
                        $status = $request->input("followUps.{$index}.status");
                        if ($status === 'outstanding' && empty($value)) {
                            $fail('A new date is required when the status is outstanding.');
                        }
                    }
                },
            ],
        ]);

        // 3️⃣ Handle manual cancel — early return, skips all data saving intentionally
        $requestedStatus = $data['carStatus'];

        if ($requestedStatus === 'cancel' && $carRequest->status === 'in-progress') {
            $carRequest->update(['status' => 'cancel', 'updated_by' => Auth::id()]);
            return redirect()
                ->route('car-requests.index')
                ->with('success', "CAR-{$carRequest->car_no} has been cancelled.");
        }

        // 4️⃣ Update the parent CAR record (status excluded — auto-derived in step 7)
        $carRequest->update([
            'date_issued'       => $data['dateIssued'],
            'category'          => $data['category'] === 'others'
                ? trim($data['categoryOther'])
                : trim($data['category']),
            'source'            => $data['source'],
            'customer_supplier' => $data['source'] === 'external' ? ($data['customerName'] ?? null) : null,
            'contact'           => $data['source'] === 'external' ? ($data['contactDetails'] ?? null) : null,
            'process_function'  => $data['source'] === 'internal' ? ($data['processFunction'] ?? null) : null,
            'iso_clause_no'     => $data['source'] === 'internal' ? ($data['isoClauseNo'] ?? null) : null,
            'date_incident'     => $data['dateOfIncident'],
            'classification'    => $data['classification'],
            'findings'          => $data['summary'],
            'immediate_action'  => $data['immediateActions'],
            'root_cause'        => $data['rootCause'],
            'updated_by'        => Auth::id(),
        ]);

        // 5️⃣ Sync corrective actions
        $incomingIds = collect($data['correctiveActions'])
            ->pluck('id')
            ->filter()
            ->all();

        $carRequest->correctiveActions()
            ->whereNotIn('id', $incomingIds)
            ->get()
            ->each(fn($action) => $action->delete());

        foreach ($data['correctiveActions'] as $action) {
            $carRequest->correctiveActions()->updateOrCreate(
                ['id' => $action['id'] ?? null],
                [
                    'car_request_id'  => $carRequest->id,
                    'action'          => trim($action['correctiveAction']),
                    'action_owner_id' => $action['actionOwner'],
                    'timeline'        => $action['timelineDate'] ?? null,
                    'remarks'         => $action['remarks'] ?? null,
                    'status'          => !empty($action['timelineDate'])
                        ? ($action['status'] ?? 'open')
                        : 'open',
                ]
            );
        }

        // 6️⃣ Handle manual close — checked HERE after corrective actions are saved
        if ($requestedStatus === 'closed' && in_array($carRequest->status, ['open', 'in-progress', 'escalated'])) {
            $carRequest->refresh();

            $allActionsCompleted = $carRequest->correctiveActions()->exists()
                && $carRequest->correctiveActions()
                ->whereNotIn('status', ['completed', 'overdue'])
                ->doesntExist();

            if (! $allActionsCompleted) {
                return redirect()
                    ->back()
                    ->withInput()
                    ->with('error', "CAR-{$carRequest->car_no} cannot be closed until all corrective actions are completed.");
            }

            $carRequest->update(['status' => 'closed', 'updated_by' => Auth::id()]);
            return redirect()
                ->route('car-requests.index')
                ->with('success', "CAR-{$carRequest->car_no} has been closed successfully.");
        }

        // 7️⃣ Sync follow-ups
        $hasNewFollowUp = $this->syncFollowUps($carRequest, $data['followUps'] ?? []);

        // 8️⃣ Auto-derive status and fire emails
        $carRequest->refresh();
        $newStatus = $this->deriveAndApplyStatus($carRequest, $hasNewFollowUp);

        $successMessage = match ($newStatus) {
            'closed'    => 'CAR updated and closed successfully!',
            'escalated' => 'CAR updated — status escalated due to unresolved follow-ups.',
            default     => 'CAR updated successfully!',
        };

        return redirect()
            ->route('car-requests.index')
            ->with('success', $successMessage);
    }

    private function syncFollowUps(CarRequest $carRequest, array $followUps): bool
    {
        $incomingIds = collect($followUps)->pluck('id')->filter()->all();

        $carRequest->followUps()
            ->whereNotIn('id', $incomingIds)
            ->get()
            ->each(fn($followUp) => $followUp->delete());

        foreach ($followUps as $followUp) {
            $carRequest->followUps()->updateOrCreate(
                ['id' => $followUp['id'] ?? null],
                [
                    'car_request_id' => $carRequest->id,
                    'follow_up_date' => $followUp['follow_up_date'] ?? null,
                    'findings'       => $followUp['findings'] ?? null,
                    'verified_by'    => $followUp['verified_by'] ?? null,
                    'status'         => $followUp['status'] ?? 'outstanding',
                    'set_new_date'   => $followUp['status'] === 'outstanding'
                        ? ($followUp['set_new_date'] ?? null)
                        : null,
                ]
            );
        }

        return collect($followUps)->filter(fn($f) => empty($f['id']))->isNotEmpty();
    }

    private function deriveAndApplyStatus(CarRequest $carRequest, bool $hasNewFollowUp): string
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
            $carRequest->update(['status' => 'closed']);
            return 'closed';
        }

        if ($outstandingCount >= 4) {
            $carRequest->update(['status' => 'escalated']);
            $this->emailService->notifyEscalated($carRequest);
            return 'escalated';
        }

        if ($hasNewFollowUp) {
            $this->emailService->notifyFollowUpAdded($carRequest);
        } else {
            $this->emailService->notifyActionOwnersOnUpdate($carRequest, Auth::user());
        }

        $newStatus = $hasAnyTimeline ? 'in-progress' : 'open';
        $carRequest->update(['status' => $newStatus]);
        return $newStatus;
    }

    public function destroy(CarRequest $carRequest)
    {
        if ($carRequest->status !== 'open') {
            return redirect()
                ->route('car-requests.index')
                ->with('error', "Only open CARs can be deleted.");
        }

        $carRequest->correctiveActions->each->delete();
        $carRequest->followUps->each->delete();
        $carRequest->delete();

        return redirect()
            ->route('car-requests.index')
            ->with('success', "CAR-{$carRequest->car_no} has been deleted.");
    }
}
