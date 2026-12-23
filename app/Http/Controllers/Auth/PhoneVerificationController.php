<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\OtpResendThrottledException;
use App\Exceptions\SmsDeliveryException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\VerifyPhoneRequest;
use App\Services\PhoneVerificationService;
use Illuminate\Validation\ValidationException;

class PhoneVerificationController extends Controller
{
    public function create()
    {
        $user = auth()->user();

        if ($user->isPhoneVerified()) {
            return redirect()->route($user->landingRoute());
        }

        return view('auth.verify-otp', [
            'phone' => $user->phone,
        ]);
    }

    public function store(VerifyPhoneRequest $request, PhoneVerificationService $verification)
    {
        $user = $request->user();

        if ($user->isPhoneVerified()) {
            return redirect()->route($user->landingRoute());
        }

        try {
            $verified = $verification->verify($user->phone, $request->string('code')->toString());
        } catch (SmsDeliveryException $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'code' => __('phone.delivery_failed'),
            ]);
        }

        if (! $verified) {
            throw ValidationException::withMessages([
                'code' => __('phone.invalid_or_expired'),
            ]);
        }

        $user->forceFill(['phone_verified_at' => now()])->save();

        $request->session()->regenerateToken();

        return redirect()->intended(route($user->landingRoute(), absolute: false))
            ->with('status', __('common.success.phone_verified'));
    }

    public function resend(PhoneVerificationService $verification)
    {
        $user = auth()->user();

        if ($user->isPhoneVerified()) {
            return redirect()->route($user->landingRoute());
        }

        try {
            $verification->send($user->phone);
        } catch (OtpResendThrottledException $exception) {
            throw ValidationException::withMessages([
                'code' => __('phone.resend_wait', [
                    'seconds' => $exception->availableIn,
                ]),
            ]);
        }

        return back()->with('status', __('phone.status_resent'));
    }
}
