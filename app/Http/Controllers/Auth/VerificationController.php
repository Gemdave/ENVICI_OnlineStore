<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
    // Tell the user to check their email (or move on if already verified).
    public function notice(Request $request)
    {
        return $request->user()->hasVerifiedEmail() ? redirect()->route('home') : view('auth.verify');
    }

    // Mark the email as verified when the signed link is opened.
    public function verify(EmailVerificationRequest $request)
    {
        $request->fulfill();

        return redirect()->route('home')->with('status', 'Your email address is verified.');
    }

    // Send the verification link again.
    public function resend(Request $request)
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return back()->with('status', 'A new verification link has been sent.');
    }
}
