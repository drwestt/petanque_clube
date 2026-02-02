<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class EmailVerificationController extends Controller
{
    public function send(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->back()->with('info', __('app.verification_already_verified'));
        }

        $request->user()->sendEmailVerificationNotification();

        return redirect()->back()->with('success', __('app.verification_sent'));
    }
}
