@extends('emails.car.layout')

@section('header-title', 'Action Required — Please Set a Timeline')

@section('content')
    <p>Hi <strong>{{ \App\Helpers\UserNameHelper::getFullName($actionOwner->firstname, $actionOwner->middlename, $actionOwner->lastname, $actionOwner->extension) }}</strong>,</p>

    <p>
        You have been assigned a corrective action on CAR <strong>#{{ $car->car_no }}</strong>
        that was created <strong>{{ $daysSinceCreation }} days ago</strong>, but a
        <strong>timeline date has not yet been set</strong> for your action(s).
    </p>

    <div class="detail-box">
        <table class="detail-table">
            <tr>
                <td class="detail-label">CAR Number</td>
                <td class="detail-value">{{ $car->car_no }}</td>
            </tr>
            <tr>
                <td class="detail-label">Date Created</td>
                <td class="detail-value">{{ $car->created_at->format('M d, Y') }}</td>
            </tr>
            <tr>
                <td class="detail-label">Days Since Creation</td>
                <td class="detail-value">{{ $daysSinceCreation }} days</td>
            </tr>
            <tr>
                <td class="detail-label">Your Actions Without Timeline</td>
                <td class="detail-value">
                    {{ $car->correctiveActions->where('action_owner_id', $actionOwner->id)->whereNull('timeline')->count() }}
                </td>
            </tr>
        </table>
    </div>

    <p>
        Please log in to CAR Automation and set a timeline date for your assigned corrective action(s) as soon as possible.
    </p>

    @section('cta')
        <a href="{{ route('my-actions.show', $car->id) }}">Open My Actions</a>
    @endsection
@endsection