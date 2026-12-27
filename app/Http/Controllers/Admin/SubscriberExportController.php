<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\Subscribers\ExportSubscribersCsv;
use App\Enums\SubscriberStatus;
use App\Http\Controllers\Controller;
use App\Models\Subscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class SubscriberExportController extends Controller
{
    public function __invoke(Request $request, ExportSubscribersCsv $export): StreamedResponse
    {
        Gate::authorize('export', Subscriber::class);

        $search = $request->query('q');
        $status = $request->query('status');

        return $export->handle(
            is_string($search) ? $search : '',
            is_string($status) ? SubscriberStatus::tryFrom($status) : null,
        );
    }
}
