@extends('emails.car.layout')

@section('header-title', 'CAR Updated — Action Required')

@section('content')
    <p>Hi <strong>{{ \App\Helpers\UserNameHelper::getFullName($recipient->firstname, $recipient->middlename, $recipient->lastname, $recipient->extension) }}</strong>,</p>

    <p>
        A Corrective Action Request assigned to you has been updated by
        <strong>{{ \App\Helpers\UserNameHelper::getFullName($updatedBy->employee->firstname, $updatedBy->employee->middlename, $updatedBy->employee->lastname, $updatedBy->employee->extension) }}</strong>.
        Please review your assigned corrective actions and ensure they are up to date.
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
            <td class="detail-value"><span class="status-pill {{ match($car->status) { 'open' => 'pill-open', 'in-progress' => 'pill-inprogress', 'escalated' => 'pill-escalated', 'closed' => 'pill-closed', 'completed' => 'pill-closed', 'cancel' => 'pill-cancel', 'overdue' => 'pill-escalated', default => 'pill-open' } }}">{{ ucfirst($car->status) }}</span></td>
        </tr>
        <tr>
            <td class="detail-label">Category</td>
            <td class="detail-value">@formatCategory($car->category)</td>
        </tr>
        <tr>
            <td class="detail-label">Classification</td>
            <td class="detail-value">{{ $car->classification }}</td>
        </tr>
    </table></div>

    <p>Please log in to the CAR System to view your assigned actions and take the necessary steps.</p>

    @section('cta')
        <a href="{{ route('my-actions.show', $car->id) }}">View My Actions</a>
    @endsection
@endsection