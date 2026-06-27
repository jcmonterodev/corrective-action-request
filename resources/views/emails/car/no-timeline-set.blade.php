@extends('emails.car.layout')

@section('header-title', 'Reminder — Action Owner Has Not Set a Timeline')

@section('content')
    <p>Hi <strong>{{ \App\Helpers\UserNameHelper::getFullName($car->creator->firstname, $car->creator->middlename, $car->creator->lastname, $car->creator->extension) }}</strong>,</p>

    <p>
        This is a reminder that one or more action owners on CAR <strong>#{{ $car->car_no }}</strong>
        have <strong>not yet set a timeline date</strong> for their corrective actions.
        This is day <strong>{{ $dayNumber }} of 3</strong> since the CAR was created.
    </p>

    <div class="detail-box"><table class="detail-table">
        <tr>
            <td class="detail-label">CAR Number</td>
            <td class="detail-value">{{ $car->car_no }}</td>
        </tr>
        <tr>
            <td class="detail-label">Date Created</td>
            <td class="detail-value">{{ $car->created_at->format('M d, Y') }}</td>
        </tr>
        <tr>
            <td class="detail-label">Reminder</td>
            <td class="detail-value">Day {{ $dayNumber }} of 3</td>
        </tr>
        <tr>
            <td class="detail-label">Actions Without Timeline</td>
            <td class="detail-value" class="status-pill pill-inprogress">
                {{ $car->correctiveActions->whereNull('timeline_date')->count() }}
            </td>
        </tr>
    </table></div>

    <p>
        Please follow up with the assigned action owner(s) to ensure they set their timeline dates promptly.
        You can view and manage the CAR by clicking the button below.
    </p>

    @section('cta')
        <a href="{{ route('car-requests.show', $car->id) }}">Open CAR Automation</a>
    @endsection
@endsection
