<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Mail\PersonalEmailTestMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        // Only fill User-level fields
        $user->email = $validated['email'];

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        // Update employee fields separately
        $user->employee()->update([
            'lastname'   => $validated['lastname'],
            'firstname'  => $validated['firstname'],
            'middlename' => $validated['middlename'] ?? null,
            'extension'  => $validated['extension'] ?: null, // coerce "" to null
            'email'      => $validated['personal_email'],
        ]);

        return to_route('profile.edit');
    }


    /**
     * Send a test email to the user's personal email address.
     */
    public function sendTestEmail(Request $request): RedirectResponse
    {
        $employee = $request->user()->employee;

        if (empty($employee?->email)) {
            return back()->with('test_email_status', 'no_email');
        }

        Mail::to($employee->email)->send(new PersonalEmailTestMail($employee));

        return back()->with('test_email_status', 'sent');
    }


    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        return Inertia::render('Errors/NoPermission', [
            'message' => 'You do not have permission to perform this action.',
        ])->toResponse(request())->setStatusCode(403);
    }
}
