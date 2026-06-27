@extends('emails.car.layout')

@section('header-title', 'CAR Updated — Action Owner Has Made Changes')

@section('content')
    <p>Hi <strong>{{ \App\Helpers\UserNameHelper::getFullName($car->creator->firstname, $car->creator->middlename, $car->creator->lastname, $car->creator->extension) }}</strong>,</p>

    <p>
        An action owner has made updates to a Corrective Action Request you created:
        <strong>CAR-{{ $car->car_no }}</strong>.
    </p>

    <div class="detail-box"><table class="detail-table">
        <tr>
            <td class="detail-label">CAR Number</td>
            <td class="detail-value">{{ $car->car_no }}</td>
        </tr>
        <tr>
            <td class="detail-label">Updated By</td>
            <td class="detail-value">{{ \App\Helpers\UserNameHelper::getFullName($updatedBy->employee->firstname, $updatedBy->employee->middlename, $updatedBy->employee->lastname, $updatedBy->employee->extension) }}</td>
        </tr>
        <tr>
            <td class="detail-label">Date Updated</td>
            <td class="detail-value">{{ now()->format('M d, Y h:i A') }}</td>
        </tr>
        <tr>
            <td class="detail-label">Current Status</td>
            <td class="detail-value">
                <span class="status-pill {{ match($car->status) {
                    'open'        => 'pill-open',
                    'in-progress' => 'pill-inprogress',
                    'escalated'   => 'pill-escalated',
                    'closed'      => 'pill-closed',
                    'completed'   => 'pill-closed',
                    'cancel'      => 'pill-cancel',
                    'overdue'     => 'pill-escalated',
                    default       => 'pill-open'
                } }}">{{ ucfirst($car->status) }}</span>
            </td>
        </tr>
    </table></div>

    {{-- Timeline Changes --}}
    @if(!empty($timelineChanges))
        <p><strong>Timeline Updates:</strong></p>
        <div class="detail-box">
            <table class="detail-table">
                <tr>
                    <th class="detail-label">Corrective Action</th>
                    <th class="detail-label">Previous Date</th>
                    <th class="detail-label">New Date</th>
                </tr>
                @foreach($timelineChanges as $change)
                    <tr>
                        <td class="detail-value">{{ $change['action'] }}</td>
                        <td class="detail-value">{{ $change['old_date'] ? \Carbon\Carbon::parse($change['old_date'])->format('M d, Y') : '—' }}</td>
                        <td class="detail-value">{{ $change['new_date'] ? \Carbon\Carbon::parse($change['new_date'])->format('M d, Y') : '—' }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif

    {{-- Remarks Changes --}}
    @if(!empty($remarksChanges))
        <p><strong>Remarks Added / Updated:</strong></p>
        <div class="detail-box">
            <table class="detail-table">
                <tr>
                    <th class="detail-label">Corrective Action</th>
                    <th class="detail-label">Previous Remarks</th>
                    <th class="detail-label">New Remarks</th>
                </tr>
                @foreach($remarksChanges as $change)
                    <tr>
                        <td class="detail-value">{{ $change['action'] }}</td>
                        <td class="detail-value">{{ $change['old_remarks'] ?? '—' }}</td>
                        <td class="detail-value">{{ $change['remarks'] }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif

    <p>Please log in to the CAR System to review the latest changes.</p>

    @section('cta')
        <a href="{{ route('car-requests.show', $car->id) }}">Open CAR</a>
    @endsection
@endsection