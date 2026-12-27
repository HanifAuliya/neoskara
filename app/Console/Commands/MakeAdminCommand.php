<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Admin\CreateAdminUser;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Password selalu diminta lewat prompt (tidak bisa lewat argumen) supaya tidak tersimpan di riwayat shell.
 */
#[Signature('neoskara:make-admin {--email= : Email akun admin} {--name= : Nama tampilan}')]
#[Description('Buat akun admin CMS, atau jadikan akun yang sudah ada sebagai admin')]
final class MakeAdminCommand extends Command
{
    public function handle(CreateAdminUser $createAdmin): int
    {
        $email = $this->option('email');
        $email = is_string($email) && $email !== '' ? $email : text(
            label: 'Email admin',
            required: true,
            validate: fn (string $value): ?string => filter_var($value, FILTER_VALIDATE_EMAIL) === false ? 'Email tidak valid.' : null,
        );

        $validator = Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:255']]);
        if ($validator->fails()) {
            $this->error((string) $validator->errors()->first('email'));

            return self::FAILURE;
        }

        $existing = User::query()->where('email', $email)->first();
        if ($existing !== null && ! confirm("Akun {$email} sudah ada. Jadikan admin dan ganti password-nya?", default: false)) {
            $this->info('Dibatalkan.');

            return self::SUCCESS;
        }

        $name = $this->option('name');
        $name = is_string($name) && $name !== '' ? $name : text(
            label: 'Nama',
            default: $existing->name ?? '',
            required: true,
        );

        $plain = password(
            label: 'Password (min. 12 karakter)',
            required: true,
            validate: fn (string $value): ?string => $this->passwordError($value),
        );

        password(
            label: 'Ulangi password',
            required: true,
            validate: fn (string $value): ?string => hash_equals($plain, $value) ? null : 'Password tidak sama.',
        );

        $user = $createAdmin->handle($name, $email, $plain);

        $this->info("Admin {$user->email} siap. Masuk lewat ".route('admin.login'));

        return self::SUCCESS;
    }

    private function passwordError(string $value): ?string
    {
        $validator = Validator::make(['password' => $value], ['password' => [Password::min(12)->letters()->numbers()]]);

        return $validator->fails() ? (string) $validator->errors()->first('password') : null;
    }
}
