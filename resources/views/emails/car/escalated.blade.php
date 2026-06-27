@extends('emails.car.layout')

@section('header-title', '⚠ CAR Escalated — Immediate Action Required')

@section('content')
    <p>Hi <strong>{{ \App\Helpers\UserNameHelper::getFullName($action->actionOwner->firstname, $action->actionOwner->middlename, $action->actionOwner->lastname, $action->actionOwner->extension) }}</strong>,</p>

    <p>
        CAR <strong>#{{ $car->car_no }}</strong> has been <strong>escalated</strong> because
        it has accumulated <strong>{{ $followUpCount }} follow-up(s)</strong>.
        Immediate resolution is required.
    </p>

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
            <td class="detail-label">Total Follow-Ups</td>
            <td class="detail-value" class="status-pill pill-escalated">{{ $followUpCount }}</td>
        </tr>
        <tr>
            <td class="detail-label">Current Status</td>
            <td class="detail-value"><span class="status-pill {{ match($action->status) { 'open' => 'pill-open', 'in-progress' => 'pill-inprogress', 'escalated' => 'pill-escalated', 'closed' => 'pill-closed', 'completed' => 'pill-closed', 'cancel' => 'pill-cancel', 'overdue' => 'pill-escalated', default => 'pill-open', } }}">{{ ucfirst($action->status) }}</span></td>
        </tr>
        @if ($action->timeline)
        <tr>
            <td class="detail-label">Timeline Date</td>
            <td class="detail-value">
                {{ \Carbon\Carbon::parse($action->timeline)->format('M d, Y') }}
            </td>
        </tr>
        @endif
    </table></table></div>

    <p>
        Please log in to the CAR System immediately and address the pending corrective actions.
    </p>

    @section('cta')
        <a href="{{ route('my-actions.show', $car->id) }}">Open CAR Automation</a>
    @endsection
@endsection