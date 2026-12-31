<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\TwoFactor\TwoFactorSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * 2FA wajib untuk semua admin (PLAN.md bagian 22).
 * - Admin yang belum memasang authenticator hanya boleh membuka halaman pemasangan (parameter `setup`).
 * - Admin yang sudah memasang tapi sesinya belum lolos kode (mis. sesi dari sebelum 2FA atau setelah reset)
 *   dikeluarkan dan harus login ulang.
 * Livewire menerapkan ulang middleware ini di setiap request update komponen (lihat AppServiceProvider).
 */
final class EnsureAdminTwoFactor
{
    public function __construct(private readonly TwoFactorSession $twoFactorSession) {}

    public function handle(Request $request, Closure $next, ?string $mode = null): Response
    {
        $user = $request->user();

        // Tamu dan non-admin sudah ditangani middleware `auth` dan `can:access-admin`.
        if (! $user instanceof User || ! $user->isAdmin()) {
            return $next($request);
        }

        if (! $user->hasTwoFactorEnabled()) {
            if ($mode === 'setup') {
                return $next($request);
            }

            return $this->deny($request, route('admin.security'));
        }

        if (! $this->twoFactorSession->hasPassed($user)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $this->deny($request, route('admin.login'));
        }

        return $next($request);
    }

    private function deny(Request $request, string $to): Response
    {
        // Request update Livewire (bukan pindah halaman): tolak saja; muat ulang halaman akan diarahkan.
        if (request()->hasHeader('X-Livewire') || $request->expectsJson()) {
            abort(Response::HTTP_FORBIDDEN);
        }

        return redirect()->to($to);
    }
}
