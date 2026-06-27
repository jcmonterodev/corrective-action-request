@extends('emails.car.layout')

@section('header-title', 'New Follow-Up Added to Your CAR Action')

@section('content')
    <p>Hi <strong>{{ \App\Helpers\UserNameHelper::getFullName($action->actionOwner->firstname, $action->actionOwner->middlename, $action->actionOwner->lastname, $action->actionOwner->extension) }}</strong>,</p>

    <p>
        A new follow-up has been added to your corrective action on
        CAR <strong>#{{ $car->car_no }}</strong> by the CAR creator.
        Please review the follow-up and respond accordingly.
    </p>

    <div class="detail-box"><table class="detail-table">
        <tr>
            <td class="detail-label">CAR Number</td>
            <td class="detail-value">{{ $car->car_no }}</td>
        </tr>
        <tr>
            <td class="detail-label">Your Corrective Action</td>
            <td class="detail-value">{{ $action->action }}</td>
        </tr>
         <tr>
            <td class="detail-label">Total Follow-Ups</td>
            <td class="detail-value">{{ $car->followUps->count() }}</td>
        </tr>
        @if ($car->followUps->count() >= 4)
        <tr>
            <td class="detail-label">Escalation Status</td>
            <td class="detail-value"><span class="status-pill pill-escalated">⚠ Escalated</span></td>
        </tr>
        @endif
        <tr>
            <td class="detail-label">Current Action Status</td>
            <td class="detail-value"><span class="status-pill {{ match($action->status) { 'open' => 'pill-open', 'in-progress' => 'pill-inprogress', 'escalated' => 'pill-escalated', 'closed' => 'pill-closed', 'completed' => 'pill-closed', 'cancel' => 'pill-cancel', 'overdue' => 'pill-escalated', default => 'pill-open', } }}">{{ ucfirst($action->status) }}</span></td>
        </tr>
    </table></table></div>

    <p>
        Please log in to the CAR System to review the follow-up details and update your corrective action status.
    </p>

    @section('cta')
        <a href="{{ route('my-actions.show', $car->id) }}">Open CAR Automation</a>
    @endsection
@endsection