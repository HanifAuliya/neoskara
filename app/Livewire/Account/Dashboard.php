<?php

declare(strict_types=1);

namespace App\Livewire\Account;

use App\Actions\Account\ChangePassword;
use App\Actions\Account\DeleteAccount;
use App\Actions\Account\UpdateProfile;
use App\Actions\Newsletter\SubscribeCustomer;
use App\Actions\Newsletter\UnsubscribeSubscriber;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

/** Halaman "Akun saya": riwayat pesanan, ringkasan alamat, profil, password, email promo, hapus akun. */
class Dashboard extends Component
{
    public string $name = '';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $marketing = false;

    public string $delete_password = '';

    public ?string $notice = null;

    public function mount(): void
    {
        $user = $this->user();
        $this->name = $user->name;
        $this->marketing = $this->isSubscribed($user);
    }

    public function saveProfile(UpdateProfile $updateProfile): void
    {
        $this->validate(['name' => ['required', 'string', 'max:120']], attributes: ['name' => __('store.auth.name')]);

        $updateProfile->handle($this->user(), $this->name);
        $this->notice = __('store.account.saved');
    }

    public function changePassword(ChangePassword $changePassword): void
    {
        // Akun dari kode email/Google belum punya password: boleh membuat password tanpa password lama.
        $hasPassword = $this->user()->hasPassword();
        $this->validate([
            'current_password' => $hasPassword ? ['required', 'string', 'current_password:web'] : ['nullable'],
            'password' => ['required', 'string', 'confirmed', Password::defaults(), ...($hasPassword ? ['different:current_password'] : [])],
        ], attributes: [
            'current_password' => __('store.account.current_password'),
            'password' => __('store.account.new_password'),
        ]);

        $changePassword->handle($this->user(), $this->password);

        $this->reset('current_password', 'password', 'password_confirmation');
        $this->notice = __('store.account.password_changed');
    }

    public function updatedMarketing(bool $value): void
    {
        $user = $this->user();

        if ($value) {
            app(SubscribeCustomer::class)->handle($user, (string) request()->ip());
        } elseif (($subscriber = $user->subscriber()->first()) !== null) {
            app(UnsubscribeSubscriber::class)->handle($subscriber);
        }

        $this->marketing = $this->isSubscribed($user);
        $this->notice = __('store.account.marketing_saved');
    }

    public function deleteAccount(DeleteAccount $deleteAccount): void
    {
        $user = $this->user();
        if ($user->isAdmin()) {
            $this->addError('delete_password', __('store.account.admin_cannot_delete'));

            return;
        }

        // Tanpa password, konfirmasi dengan mengetik alamat email akun.
        $this->validate(
            ['delete_password' => $user->hasPassword()
                ? ['required', 'string', 'current_password:web']
                : ['required', 'string', Rule::in([$user->email])]],
            ['delete_password.in' => __('store.account.delete_email_mismatch')],
            ['delete_password' => $user->hasPassword() ? __('store.auth.password') : __('store.auth.email')],
        );

        $deleteAccount->handle($user);

        session()->flash('notice', __('store.account.deleted'));
        $this->redirectRoute('home');
    }

    public function render(): View
    {
        $user = $this->user();

        return view('livewire.account.dashboard', [
            'user' => $user,
            'addressCount' => $user->addresses()->count(),
            'orders' => $user->orders()->latest('id')->limit(20)->get(),
        ])->title(__('store.account.title'));
    }

    private function isSubscribed(User $user): bool
    {
        return $user->subscriber()->first()?->status->receivesMarketing() ?? false;
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
