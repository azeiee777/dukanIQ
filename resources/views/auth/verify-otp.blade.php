<x-guest-layout>
    @php
        $isSignup = $purpose === \App\Models\Otp::PURPOSE_SIGNUP;
    @endphp

    <x-auth-header icon="mail" :title="$isSignup ? 'Verify your email' : 'Log in with a code'"
        :subtitle="$isSignup ? 'Enter the 6-digit code we emailed you to finish creating your account.' : 'Enter the 6-digit code we emailed you to log in.'" />

    @if (session('status'))
        <x-alert>{{ session('status') }}</x-alert>
    @endif
    @if (session('error'))
        <x-alert type="error">{{ session('error') }}</x-alert>
    @endif

    <div x-data="otpVerification({
        email: @js($email),
        purpose: @js($purpose),
        verifyUrl: @js(route('otp.verify.post')),
        resendUrl: @js(route('otp.resend'))
    })" x-init="init()" class="space-y-6">

        <template x-if="errorMessage">
            <div class="alert alert-error" role="alert">
                <x-icon name="alert-circle" class="mt-0.5 h-4 w-4" />
                <span x-text="errorMessage"></span>
            </div>
        </template>

        <template x-if="noticeMessage">
            <div class="alert alert-success" role="status">
                <x-icon name="check-circle" class="mt-0.5 h-4 w-4" />
                <span x-text="noticeMessage"></span>
            </div>
        </template>

        <div>
            <label for="otp-digit-0" class="label">Verification code</label>
            <div class="flex items-center justify-between gap-1.5 sm:gap-2">
                <template x-for="(digit, index) in otpDigits" :key="index">
                    <input :id="digitInputId(index)" type="text" inputmode="numeric" maxlength="1"
                        :value="digit"
                        :autocomplete="index === 0 ? 'one-time-code' : 'off'"
                        :aria-label="`Digit ${index + 1}`"
                        @input="handleDigitInput($event, index)"
                        @keydown.backspace="handleBackspace($event, index)"
                        @keydown.delete="handleDelete($event, index)"
                        @keydown.left.prevent="focusDigit(index - 1)"
                        @keydown.right.prevent="focusDigit(index + 1)"
                        @focus="selectDigit(index)"
                        @paste="handlePaste($event, index)"
                        class="input h-14 min-h-0 w-full min-w-0 max-w-[3.25rem] px-0 text-center text-xl font-bold tabular-nums sm:h-16 sm:text-2xl"
                        :class="(digit ? '!border-brand-500 text-brand-700 dark:!border-brand-400 dark:text-brand-200' : '') + (index === 2 ? ' mr-2 sm:mr-3' : '')">
                </template>
            </div>
            <p class="mt-3 text-sm text-ink-500 dark:text-ink-400">
                Sent to <span class="font-semibold text-ink-800 dark:text-ink-200">{{ $email }}</span>
            </p>
        </div>

        <div class="space-y-3">
            <button type="button" @click="verifyOtp()" :disabled="otp.length !== 6 || loading" class="btn btn-primary btn-lg btn-block">
                <span x-show="!loading">{{ $isSignup ? 'Verify email' : 'Log in' }}</span>
                <span x-show="loading" x-cloak class="flex items-center gap-2">
                    <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    Verifying…
                </span>
            </button>

            <button type="button" @click="resendOtp()" :disabled="countdown > 0 || resendLoading" class="btn btn-ghost btn-block">
                <span x-show="countdown > 0 && !resendLoading" x-text="`Resend code in ${countdown}s`" class="tabular-nums"></span>
                <span x-show="countdown <= 0 && !resendLoading" x-cloak>Didn't get it? Resend code</span>
                <span x-show="resendLoading" x-cloak>Sending…</span>
            </button>
        </div>

        <p class="text-center">
            <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-ink-500 hover:text-ink-900 dark:text-ink-400 dark:hover:text-white">
                <x-icon name="arrow-left" class="h-4 w-4" /> {{ $isSignup ? 'Back to log in' : 'Use password instead' }}
            </a>
        </p>
    </div>

    <script>
        function otpVerification(config) {
            return {
                email: config.email,
                purpose: config.purpose,
                verifyUrl: config.verifyUrl,
                resendUrl: config.resendUrl,
                otp: '',
                otpDigits: ['', '', '', '', '', ''],
                loading: false,
                resendLoading: false,
                countdown: 0,
                errorMessage: '',
                noticeMessage: '',
                init() {
                    this.startCountdown();
                    this.$nextTick(() => this.focusDigit(0));
                },
                startCountdown() {
                    this.countdown = 60;
                    const timer = setInterval(() => {
                        this.countdown--;
                        if (this.countdown <= 0) {
                            clearInterval(timer);
                        }
                    }, 1000);
                },
                digitInputId(index) {
                    return `otp-digit-${index}`;
                },
                syncOtp() {
                    this.otp = this.otpDigits.join('');
                },
                focusDigit(index) {
                    if (index < 0 || index > 5) {
                        return;
                    }

                    const input = document.getElementById(this.digitInputId(index));

                    if (input) {
                        input.focus();
                        input.select();
                    }
                },
                selectDigit(index) {
                    const input = document.getElementById(this.digitInputId(index));

                    if (input) {
                        input.select();
                    }
                },
                fillDigits(value, startIndex = 0) {
                    const numbers = value.replace(/[^0-9]/g, '').slice(0, 6 - startIndex).split('');

                    if (!numbers.length) {
                        return;
                    }

                    numbers.forEach((number, offset) => {
                        this.otpDigits[startIndex + offset] = number;
                    });

                    this.syncOtp();

                    const nextIndex = startIndex + numbers.length;

                    if (this.otp.length === 6) {
                        this.verifyOtp();
                    } else {
                        this.focusDigit(nextIndex);
                    }
                },
                handleDigitInput(event, index) {
                    const value = event.target.value.replace(/[^0-9]/g, '');

                    this.errorMessage = '';

                    if (!value) {
                        this.otpDigits[index] = '';
                        this.syncOtp();
                        return;
                    }

                    this.fillDigits(value, index);
                },
                handleBackspace(event, index) {
                    this.errorMessage = '';

                    if (this.otpDigits[index]) {
                        this.otpDigits[index] = '';
                        this.syncOtp();
                        event.preventDefault();
                        return;
                    }

                    if (index > 0) {
                        this.otpDigits[index - 1] = '';
                        this.syncOtp();
                        this.focusDigit(index - 1);
                        event.preventDefault();
                    }
                },
                handleDelete(event, index) {
                    if (!this.otpDigits[index]) {
                        return;
                    }

                    this.otpDigits[index] = '';
                    this.syncOtp();
                    event.preventDefault();
                },
                handlePaste(event, index) {
                    event.preventDefault();
                    this.fillDigits(event.clipboardData.getData('text'), index);
                },
                async parseJsonResponse(response) {
                    const contentType = response.headers.get('content-type') || '';

                    if (!contentType.includes('application/json')) {
                        await response.text();
                        throw new Error('Server returned an unexpected response. Please refresh and try again.');
                    }

                    return response.json();
                },
                async verifyOtp() {
                    if (this.otp.length !== 6) {
                        this.focusDigit(this.otpDigits.findIndex((digit) => digit === ''));
                        return;
                    }

                    this.loading = true;
                    this.errorMessage = '';

                    try {
                        const response = await fetch(this.verifyUrl, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                            },
                            body: JSON.stringify({
                                email: this.email,
                                otp: this.otp,
                                purpose: this.purpose
                            })
                        });

                        const data = await this.parseJsonResponse(response);

                        if (!response.ok || !data.success) {
                            throw new Error(data.errors?.otp?.[0] || data.errors?.email?.[0] || data.message || 'Verification failed');
                        }

                        window.location.href = data.redirect;
                    } catch (error) {
                        this.errorMessage = error.message || 'An error occurred. Please try again.';
                    } finally {
                        this.loading = false;
                    }
                },
                async resendOtp() {
                    if (this.countdown > 0) return;

                    this.resendLoading = true;
                    this.errorMessage = '';
                    this.noticeMessage = '';

                    try {
                        const response = await fetch(this.resendUrl, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                            },
                            body: JSON.stringify({
                                email: this.email,
                                purpose: this.purpose
                            })
                        });

                        const data = await this.parseJsonResponse(response);

                        if (!response.ok || !data.success) {
                            throw new Error(data.errors?.email?.[0] || data.message || 'Failed to resend OTP');
                        }

                        this.noticeMessage = data.message || 'OTP sent successfully.';
                        this.startCountdown();
                    } catch (error) {
                        this.errorMessage = error.message || 'An error occurred. Please try again.';
                    } finally {
                        this.resendLoading = false;
                    }
                }
            };
        }
    </script>
</x-guest-layout>
