<?php

declare(strict_types=1);

namespace App\Actions\Admin\Subscribers;

use App\Enums\SubscriberStatus;
use App\Models\Subscriber;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportSubscribersCsv
{
    public function __construct(private readonly SearchSubscribers $searchSubscribers) {}

    public function handle(string $search, ?SubscriberStatus $status): StreamedResponse
    {
        $filename = 'daftar-email-neoskara-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($search, $status): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            // BOM supaya Excel membaca UTF-8 dengan benar.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['email', 'nama', 'status', 'sumber', 'akun', 'persetujuan', 'ip_persetujuan', 'dikonfirmasi', 'berhenti', 'terdaftar'], escape: '');

            $this->searchSubscribers->query($search, $status)
                ->orderBy('id')
                ->chunkById(500, function (Collection $subscribers) use ($out): void {
                    foreach ($subscribers as $subscriber) {
                        /** @var Subscriber $subscriber */
                        fputcsv($out, array_map(self::safeCell(...), [
                            $subscriber->email,
                            (string) $subscriber->name,
                            $subscriber->status->value,
                            $subscriber->source->value,
                            $subscriber->user_id === null ? 'tidak' : 'ya',
                            (string) $subscriber->consent_at?->format('Y-m-d H:i:s'),
                            (string) $subscriber->consent_ip,
                            (string) $subscriber->confirmed_at?->format('Y-m-d H:i:s'),
                            (string) $subscriber->unsubscribed_at?->format('Y-m-d H:i:s'),
                            $subscriber->created_at->format('Y-m-d H:i:s'),
                        ]), escape: '');
                    }
                });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Cegah CSV/formula injection: sel yang diawali = + - @ (atau tab/CR) diberi awalan kutip
     * supaya Excel/Sheets membacanya sebagai teks, bukan rumus.
     */
    public static function safeCell(string $value): string
    {
        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }
}
