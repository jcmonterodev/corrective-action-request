@extends('emails.car.layout')

@section('header-title', 'Action Required — CAR Assigned to You')

@section('content')
    <p>Hi <strong>{{ \App\Helpers\UserNameHelper::getFullName($actionOwner->firstname, $actionOwner->middlename, $actionOwner->lastname, $actionOwner->extension) }}</strong>,</p>

    <p>
        This is a reminder that you have been assigned as an <strong>Action Owner</strong>
        on the following Corrective Action Request. Please review and take the necessary action.
    </p>

    <div class="detail-box"><table class="detail-table">
        <tr>
            <td class="detail-label">CAR Number</td>
            <td class="detail-value">{{ $car->car_no }}</td>
        </tr>
        <tr>
            <td class="detail-label">Title / Description</td>
            <td class="detail-value">{{ $car->findings ?? $car->title ?? '—' }}</td>
        </tr>
        <tr>
            <td class="detail-label">Status</td>
            <td class="detail-value"><span class="status-pill {{ match($car->status) { 'open' => 'pill-open', 'in-progress' => 'pill-inprogress', 'escalated' => 'pill-escalated', 'closed' => 'pill-closed', 'completed' => 'pill-closed', 'cancel' => 'pill-cancel', 'overdue' => 'pill-escalated', default => 'pill-open', } }}">{{ ucfirst($car->status) }}</span></td>
        </tr>
        <tr>
            <td class="detail-label">Date Created</td>
            <td class="detail-value">{{ $car->created_at->format('M d, Y') }}</td>
        </tr>
        <tr>
            <td class="detail-label">Reminder</td>
            <td class="detail-value">Day {{ $dayNumber }} of 3</td>
        </tr>
    </table></div>

    <p>
        Please log in to the CAR Automation to review your assigned corrective actions
        and set your timeline dates as soon as possible.
    </p>

    @section('cta')
        <a href="{{ route('my-actions.show', $car->id) }}">Open CAR Automation</a>
    @endsection
@endsection
