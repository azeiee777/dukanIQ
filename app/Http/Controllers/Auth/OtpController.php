<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Otp;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class OtpController extends Controller
{
    public function __construct(protected OtpService $otpService)
    {
    }

    /**
     * Show the OTP verification form
     */
    public function show(Request $request): View|RedirectResponse
    {
        $email = $request->query('email');
        $purpose = $request->query('purpose', Otp::PURPOSE_LOGIN);

        if (!is_string($email) || !is_string($purpose) || !$email || !$this->isSupportedPurpose($purpose)) {
            return redirect()->route('login')->with('error', 'Email address is required.');
        }

        $user = User::where('email', $email)->first();

        // Unknown addresses see the same page, so this cannot be used to find out who has an account.
        if ($purpose === Otp::PURPOSE_SIGNUP && $user?->email_verified_at) {
            return redirect()->route('login')->with('status', 'Your email is already verified. Log in with your password or request a login OTP.');
        }

        if ($purpose === Otp::PURPOSE_LOGIN && $user && !$user->email_verified_at) {
            return redirect()->route('otp.verify', [
                'email' => $email,
                'purpose' => Otp::PURPOSE_SIGNUP,
            ])->with('status', 'Complete signup verification first. The verification OTP below will activate your account.');
        }

        return view('auth.verify-otp', compact('email', 'purpose'));
    }

    /**
     * Send OTP to the user's email
     */
    public function send(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'email' => 'required|email',
            'purpose' => 'nullable|string',
        ]);

        $email = $request->input('email');
        $requestedPurpose = $request->input('purpose', Otp::PURPOSE_LOGIN);

        if (!$this->isSupportedPurpose($requestedPurpose)) {
            return $this->sendFailureResponse($request, 'Unsupported OTP request.', 422);
        }

        $user = User::where('email', $email)->first();

        $purpose = $requestedPurpose;
        $message = $purpose === Otp::PURPOSE_LOGIN
            ? 'If that address has an account, a login code is on its way.'
            : 'If that address has an account, a verification code is on its way.';

        if ($requestedPurpose === Otp::PURPOSE_LOGIN && $user && !$user->email_verified_at) {
            $purpose = Otp::PURPOSE_SIGNUP;
            $message = 'Your signup is not complete yet. Check your email for the verification code to activate your account.';
        }

        try {
            if ($user) {
                $this->otpService->send($user->email, $purpose);
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'success' => true,
                    'purpose' => $purpose,
                    'redirect' => route('otp.verify', ['email' => $email, 'purpose' => $purpose]),
                ]);
            }

            return redirect()->route('otp.verify', [
                'email' => $email,
                'purpose' => $purpose,
            ])->with('status', $message);
        } catch (TooManyRequestsHttpException) {
            return $this->sendFailureResponse($request, 'Too many codes requested. Please try again in an hour.', 429);
        } catch (\Throwable $exception) {
            report($exception);

            return $this->sendFailureResponse($request, 'Failed to send OTP. Please try again.', 500);
        }
    }

    /**
     * Verify the OTP code
     */
    public function verify(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required|string|size:6',
            'purpose' => 'required|string',
        ]);

        $email = $request->input('email');
        $otpCode = $request->input('otp');
        $purpose = $request->input('purpose');

        if (!$this->isSupportedPurpose($purpose)) {
            throw ValidationException::withMessages([
                'otp' => ['Unsupported OTP request.'],
            ]);
        }

        $user = User::where('email', $email)->first();

        $blocked = !$user || ($purpose === Otp::PURPOSE_LOGIN && !$user->email_verified_at);

        if ($blocked || !$this->otpService->redeem($user->email, $otpCode, $purpose)) {
            throw ValidationException::withMessages([
                'otp' => ['That code is wrong or has expired. After five wrong tries you need a new one.'],
            ]);
        }

        if ($purpose === Otp::PURPOSE_SIGNUP && !$user->email_verified_at) {
            // Not mass assignable, so update() would silently skip it.
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        auth()->login($user);
        $request->session()->regenerate();

        return response()->json([
            'message' => $purpose === Otp::PURPOSE_SIGNUP
                ? 'Email verified successfully! Welcome to Dukaniq.'
                : 'Login successful! Welcome back.',
            'success' => true,
            'redirect' => route('dashboard'),
        ]);
    }

    /**
     * Resend OTP
     */
    public function resend(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'email' => 'required|email',
            'purpose' => 'nullable|string',
        ]);

        return $this->send($request);
    }

    private function isSupportedPurpose(string $purpose): bool
    {
        return in_array($purpose, Otp::supportedPurposes(), true);
    }

    private function sendFailureResponse(Request $request, string $message, int $status): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'success' => false,
            ], $status);
        }

        return back()->withErrors([
            'email' => $message,
        ])->withInput();
    }
}
