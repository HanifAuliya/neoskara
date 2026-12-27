<?php

declare(strict_types=1);

namespace App\Enums;

enum RecipientStatus: string
{
    case Pending = 'pending';
    /** Sudah diambil worker. Tidak pernah dikirim ulang walau worker mati di tengah jalan. */
    case Sending = 'sending';
    case Sent = 'sent';
    case Failed = 'failed';
    /** Berhenti langganan setelah kampanye mulai, jadi tidak dikirimi. */
    case Skipped = 'skipped';
}
