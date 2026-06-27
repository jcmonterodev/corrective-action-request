@extends('emails.car.layout')

@section('header-title', '✓ All Corrective Actions Completed')

@section('content')
    <p>Hi <strong>{{ \App\Helpers\UserNameHelper::getFullName($car->creator->employee->firstname, $car->creator->employee->middlename, $car->creator->employee->lastname, $car->creator->employee->extension) }}</strong>,</p>

    <p>
        Great news! All corrective actions for CAR <strong>#{{ $car->car_no }}</strong>
        have been marked as <strong>Completed</strong>.
    </p>

    <div class="detail-box"><table class="detail-table">
        <tr>
            <td class="detail-label">CAR Number</td>
            <td class="detail-value">{{ $car->car_no }}</td>
        </tr>
        <tr>
            <td class="detail-label">Total Corrective Actions</td>
            <td class="detail-value">{{ $car->correctiveActions->count() }}</td>
        </tr>
        <tr>
            <td class="detail-label">Completed On</td>
            <td class="detail-value">{{ now()->format('M d, Y h:i A') }}</td>
        </tr>
        <tr>
            <td class="detail-label">CAR Status</td>
            <td class="detail-value"><span class="status-pill {{ match($car->status) { 'open' => 'pill-open', 'in-progress' => 'pill-inprogress', 'escalated' => 'pill-escalated', 'closed' => 'pill-closed', 'completed' => 'pill-closed', 'cancel' => 'pill-cancel', 'overdue' => 'pill-escalated', default => 'pill-open', } }}">{{ ucfirst($car->status) }}</span></td>
        </tr>
    </table></table></div>

    <p>
        Please log in to the CAR System to review the completion details and
        close the CAR if everything is satisfactory.
    </p>

    @section('cta')
        <a href="{{ route('car-requests.show', $car->id) }}">Open CAR Automation</a>
    @endsection
@endsection
