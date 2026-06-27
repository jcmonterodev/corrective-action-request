@extends('emails.car.layout')

@section('header-title', 'Email Test — Your Inbox is Working!')

@section('content')
    <p>Hi <strong>{{ \App\Helpers\UserNameHelper::getFullName($employee->firstname, $employee->middlename, $employee->lastname, $employee->extension) }}</strong>,</p>

    <p>
        This is a test email sent from <strong>CAR Automation</strong> to confirm that
        your personal email address is set up correctly and can receive messages from us.
    </p>

    <div class="detail-box">
        <table class="detail-table">
            <tr>
                <td class="detail-label">Email Tested</td>
                <td class="detail-value">{{ $employee->email }}</td>
            </tr>
            <tr>
                <td class="detail-label">Sent At</td>
                <td class="detail-value">{{ now()->format('M d, Y h:i A') }}</td>
            </tr>
            <tr>
                <td class="detail-label">Status</td>
                <td class="detail-value"><span class="status-pill pill-closed">Delivered</span></td>
            </tr>
        </table>
    </div>

    <p>
        If you received this email, your personal email is configured correctly
        and you will receive CAR Automation notifications without any issues.
    </p>

    <p style="margin-top: 16px; padding: 12px 16px; background: #fffbeb; border-left: 4px solid #f59e0b; border-radius: 4px; font-size: 13px; color: #92400e;">
        📬 <strong>Found this in your spam or junk folder?</strong><br>
        Please mark it as <strong>"Not Spam"</strong> or move it to your inbox.
        This ensures you won't miss important CAR notifications in the future.
    </p>

    @section('cta')
        <a href="{{ route('profile.edit') }}">Back to Profile Settings</a>
    @overwrite

@endsection