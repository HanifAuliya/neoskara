<?php

declare(strict_types=1);

namespace App\Http\Controllers\Newsletter;

use App\Actions\Newsletter\ConfirmSubscription;
use App\Http\Controllers\Controller;
use App\Models\Subscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Tombol "Ya, saya mau" di halaman konfirmasi. URL bertanda tangan (middleware `signed`) + CSRF. */
final class ConfirmSubscriptionController extends Controller
{
    public function __invoke(Request $request, string $token, ConfirmSubscription $confirm): RedirectResponse
    {
        $subscriber = Subscriber::query()->where('unsubscribe_token', $token)->first();

        if ($subscriber !== null) {
            $confirm->handle($subscriber);
        }

        // Kembali ke halaman yang sama (URL bertanda tangan) yang kini menampilkan hasilnya.
        return redirect()->to($request->fullUrl());
    }
}
