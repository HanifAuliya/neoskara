<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CampaignStatus;
use App\Enums\RecipientStatus;
use App\Support\PublicImage;
use Database\Factories\EmailCampaignFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * @property int $id
 * @property string $name
 * @property string $subject
 * @property string|null $preheader
 * @property string $heading
 * @property string $body
 * @property string|null $hero_image_path
 * @property string|null $hero_image_alt
 * @property list<int> $product_ids
 * @property string|null $button_text
 * @property string|null $button_url
 * @property CampaignStatus $status
 * @property Carbon|null $scheduled_at
 * @property Carbon|null $started_at
 * @property Carbon|null $prepared_at
 * @property Carbon|null $finished_at
 * @property int $recipients_count
 * @property int $sent_count
 * @property int $failed_count
 * @property int|null $created_by
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class EmailCampaign extends Model
{
    /** @use HasFactory<EmailCampaignFactory> */
    use HasFactory;

    public const int MAX_PRODUCTS = 6;

    protected $fillable = ['name', 'subject', 'preheader', 'heading', 'body', 'hero_image_alt', 'product_ids', 'button_text', 'button_url'];

    protected $attributes = [
        'status' => 'draft',
        'product_ids' => '[]',
    ];

    /** @return HasMany<CampaignRecipient, $this> */
    public function recipients(): HasMany
    {
        return $this->hasMany(CampaignRecipient::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function heroImageUrl(): ?string
    {
        return $this->hero_image_path === null ? null : PublicImage::url($this->hero_image_path);
    }

    /**
     * Produk pilihan yang masih aktif, dalam urutan yang dipilih admin.
     *
     * @return Collection<int, Product>
     */
    public function featuredProducts(): Collection
    {
        $ids = $this->product_ids;
        if ($ids === []) {
            return new Collection;
        }

        $products = Product::query()
            ->active()
            ->whereIn('id', $ids)
            ->with(['variants', 'images'])
            ->get()
            ->sortBy(fn (Product $product): int|false => array_search($product->id, $ids, true))
            ->values();

        return new Collection($products->all());
    }

    /** Pindah status hanya lewat state machine di CampaignStatus. */
    public function transitionTo(CampaignStatus $next): void
    {
        if (! $this->status->canTransitionTo($next)) {
            throw new LogicException("Kampanye tidak bisa pindah dari {$this->status->value} ke {$next->value}.");
        }

        $this->status = $next;
    }

    public function pendingRecipientsCount(): int
    {
        return $this->recipients()->whereIn('status', [RecipientStatus::Pending->value, RecipientStatus::Sending->value])->count();
    }

    protected function casts(): array
    {
        return [
            'status' => CampaignStatus::class,
            'product_ids' => 'array',
            'scheduled_at' => 'datetime',
            'started_at' => 'datetime',
            'prepared_at' => 'datetime',
            'finished_at' => 'datetime',
            'recipients_count' => 'integer',
            'sent_count' => 'integer',
            'failed_count' => 'integer',
        ];
    }
}
