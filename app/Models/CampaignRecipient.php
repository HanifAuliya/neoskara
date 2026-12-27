<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RecipientStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $email_campaign_id
 * @property int $subscriber_id
 * @property RecipientStatus $status
 * @property Carbon|null $sent_at
 * @property string|null $error
 */
class CampaignRecipient extends Model
{
    protected $fillable = ['email_campaign_id', 'subscriber_id', 'status', 'sent_at', 'error'];

    /** @return BelongsTo<EmailCampaign, $this> */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(EmailCampaign::class, 'email_campaign_id');
    }

    /** @return BelongsTo<Subscriber, $this> */
    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class);
    }

    protected function casts(): array
    {
        return [
            'status' => RecipientStatus::class,
            'sent_at' => 'datetime',
        ];
    }
}
