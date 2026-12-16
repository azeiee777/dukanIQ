<?php

namespace App\Services;

use App\Mail\OtpMail;
use App\Models\Otp;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class OtpService
{
    /** Wrong guesses allowed before a code is destroyed. */
    private const MAX_GUESSES = 5;

    private const MAX_CODES_PER_HOUR = 6;

    /**
     * Check and spend a code. Each code survives five wrong guesses, so with
     * six codes an hour an attacker gets 30 tries at a million possibilities.
     */
    public function redeem(string $email, string $code, string $purpose): bool
    {
        $otp = Otp::findLatestActiveForPurpose($email, $purpose);

        if (! $otp) {
            return false;
        }

        $guesses = RateLimiter::hit('otp-guess:' . $otp->id, 900);

        if ($guesses <= self::MAX_GUESSES && hash_equals($otp->otp, $code)) {
            return $otp->markAsUsed();
        }

        if ($guesses >= self::MAX_GUESSES) {
            $otp->delete();
        }

        return false;
    }

    public function send(string $email, string $purpose): Otp
    {
        $existingOtp = Otp::findLatestActiveForPurpose($email, $purpose);

        if ($existingOtp && $existingOtp->wasRecentlyCreated()) {
            return $existingOtp;
        }

        $key = 'otp-send:' . $purpose . ':' . sha1(Str::lower($email));

        if (RateLimiter::tooManyAttempts($key, self::MAX_CODES_PER_HOUR)) {
            throw new TooManyRequestsHttpException(RateLimiter::availableIn($key));
        }

        RateLimiter::hit($key, 3600);

        $otp = Otp::createForPurpose($email, $purpose);

        Mail::to($email)->send(new OtpMail($otp));

        return $otp;
    }

    public function sendSignupOtp(string $email): Otp
    {
        return $this->send($email, Otp::PURPOSE_SIGNUP);
    }

    public function sendLoginOtp(string $email): Otp
    {
        return $this->send($email, Otp::PURPOSE_LOGIN);
    }
}
