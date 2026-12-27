<?php

declare(strict_types=1);

namespace App\Http\Controllers\Newsletter;

use App\Actions\Newsletter\UnsubscribeSubscriber;
use App\Http\Controllers\Controller;
use App\Models\Subscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Berhenti langganan lewat POST ke URL bertanda tangan (middleware `signed`, tanpa CSRF):
 * - RFC 8058 one-click: Gmail/Yahoo mengirim `List-Unsubscribe=One-Click` dari header email,
 * - tombol di halaman berhenti langganan.
 */
final class OneClickUnsubscribeController extends Controller
{
    public function __invoke(Request $request, string $token, UnsubscribeSubscriber $unsubscribe): Response|RedirectResponse
    {
        $subscriber = Subscriber::query()->where('unsubscribe_token', $token)->first();

        if ($subscriber !== null) {
            $unsubscribe->handle($subscriber);
        }

        if ($request->input('List-Unsubscribe') === 'One-Click') {
            return response(__('store.newsletter.unsubscribed_title'), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        return redirect()->to($request->fullUrl());
    }
}
