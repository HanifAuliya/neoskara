<?php

declare(strict_types=1);

namespace App\Livewire\Account;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

class VerifyEmailNotice extends Component
{
    public const int MAX_RESENDS = 3;

    public const int DECAY_SECONDS = 600;

    public ?string $message = null;

    public function mount(): void
    {
        if ($this->user()->hasVerifiedEmail()) {
            $this->redirectRoute('account');
        }
    }

    public function resend(): void
    {
        $user = $this->user();
        if ($user->hasVerifiedEmail()) {
            $this->redirectRoute('account');

            return;
        }

        $key = 'verify-resend:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, self::MAX_RESENDS)) {
            $this->message = __('store.auth.throttled', ['seconds' => RateLimiter::availableIn($key)]);

            return;
        }
        RateLimiter::hit($key, self::DECAY_SECONDS);

        $user->sendEmailVerificationNotification();
        $this->message = __('store.auth.verify_resent');
    }

    public function render(): View
    {
        return view('livewire.account.verify-email-notice', ['email' => $this->user()->email])
            ->title(__('store.auth.verify_title'));
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
