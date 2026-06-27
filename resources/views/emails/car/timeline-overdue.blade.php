@extends('emails.car.layout')

@section('header-title', 'Timeline Reminder — Action Due Soon')

@section('content')
    <p>Hi <strong>{{ \App\Helpers\UserNameHelper::getFullName($action->actionOwner->firstname, $action->actionOwner->middlename, $action->actionOwner->lastname, $action->actionOwner->extension) }}</strong>,</p>

    @if ($daysUntilDue === 0)
        <p>
            Your corrective action for CAR <strong>#{{ $car->car_no }}</strong> is
            <strong>due today</strong>. Please complete or update it immediately.
        </p>
    @else
        <p>
            Your corrective action for CAR <strong>#{{ $car->car_no }}</strong> is due in
            <strong>{{ $daysUntilDue }} day(s)</strong>. Please ensure it is completed on time.
        </p>
    @endif

    <div class="detail-box"><table class="detail-table">
        <tr>
            <td class="detail-label">CAR Number</td>
            <td class="detail-value">{{ $car->car_no }}</td>
        </tr>
        <tr>
            <td class="detail-label">Corrective Action</td>
            <td class="detail-value">{{ $action->action }}</td>
        </tr>
        <tr>
            <td class="detail-label">Timeline Date</td>
            <td class="detail-value">
                {{ \Carbon\Carbon::parse($action->timeline)->format('M d, Y') }}
            </td>
        </tr>
        <tr>
            <td class="detail-label">Current Status</td>
            <td class="detail-value"><span class="status-pill {{ match($action->status) { 'open' => 'pill-open', 'in-progress' => 'pill-inprogress', 'escalated' => 'pill-escalated', 'closed' => 'pill-closed', 'completed' => 'pill-closed', 'cancel' => 'pill-cancel', 'overdue' => 'pill-escalated', default => 'pill-open', } }}">{{ ucfirst($action->status) }}</span></td>
        </tr>
        @if ($daysUntilDue === 0)
        <tr>
            <td class="detail-label">Urgency</td>
            <td class="detail-value" class="status-pill pill-escalated">⚠ Due Today</td>
        </tr>
        @else
        <tr>
            <td class="detail-label">Days Remaining</td>
            <td class="detail-value">
            {{ $daysUntilDue }} {{ Str::plural('day', $daysUntilDue) }}
            </td>
        </tr>
        @endif
    </table></div>

    <p>Please log in to the CAR System and update the status of your corrective action.</p>

    @section('cta')
        <a href="{{ route('my-actions.show', $car->id) }}">Open CAR Automation</a>
    @endsection
@endsection