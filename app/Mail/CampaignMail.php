<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\EmailCampaign;
use App\Models\Product;
use App\Models\Subscriber;
use App\Support\PublicImage;
use App\Support\Rupiah;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\Str;

/**
 * Email promo. Dikirim langsung oleh job SendCampaignBatch (bukan antrean terpisah), supaya
 * status per penerima tercatat setelah email benar-benar diserahkan ke SMTP.
 * Tanpa $subscriber = pratinjau / kirim tes (tautan berhenti langganan contoh).
 */
final class CampaignMail extends Mailable
{
    public function __construct(
        public readonly EmailCampaign $campaign,
        public readonly ?Subscriber $subscriber = null,
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->subscriber === null
            ? __('mail.campaign.test_prefix').$this->campaign->subject
            : $this->campaign->subject;

        return new Envelope(subject: $subject);
    }

    public function headers(): Headers
    {
        if ($this->subscriber === null) {
            return new Headers;
        }

        // RFC 8058: tombol "berhenti langganan" di Gmail/Yahoo mengirim POST ke URL ini tanpa konfirmasi.
        return new Headers(text: [
            'List-Unsubscribe' => '<'.$this->subscriber->unsubscribeUrl().'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.campaign',
            text: 'mail.campaign-text',
            with: self::viewData($this->campaign, $this->subscriber),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function viewData(EmailCampaign $campaign, ?Subscriber $subscriber): array
    {
        $paragraphs = array_values(array_filter(
            array_map(trim(...), preg_split('/\R{2,}/', str_replace("\r\n", "\n", $campaign->body)) ?: []),
            fn (string $paragraph): bool => $paragraph !== '',
        ));

        $products = $campaign->featuredProducts()->map(function (Product $product) use ($campaign): array {
            $image = $product->primaryImage();
            $compareAt = $product->compareAtPrice();

            return [
                'name' => $product->name,
                'url' => self::trackedUrl(route('products.show', $product), $campaign),
                'image' => $image === null ? null : PublicImage::url($image->path),
                'price' => Rupiah::format($product->fromPrice()),
                'compare_at' => $compareAt !== null && $compareAt > $product->fromPrice() ? Rupiah::format($compareAt) : null,
            ];
        })->all();

        return [
            'subjectLine' => $campaign->subject,
            'preheader' => $campaign->preheader,
            'heroUrl' => $campaign->heroImageUrl(),
            'heroAlt' => (string) $campaign->hero_image_alt,
            'heading' => $campaign->heading,
            'paragraphs' => $paragraphs,
            'products' => $products,
            'buttonText' => $campaign->button_text,
            'buttonUrl' => self::trackedUrl(self::absoluteUrl($campaign->button_url), $campaign),
            'homeUrl' => self::trackedUrl(url('/'), $campaign),
            'reason' => __('mail.footer.reason'),
            'unsubscribeUrl' => $subscriber?->unsubscribeUrl() ?? route('home'),
        ];
    }

    /** Nilai utm_campaign: id + slug nama, supaya tetap unik walau nama kampanye kembar. */
    public static function utmCampaign(EmailCampaign $campaign): string
    {
        return Str::limit($campaign->id.'-'.Str::slug($campaign->name), 100, '');
    }

    /**
     * Tautan ke toko sendiri diberi UTM supaya kunjungan dari email terlihat di dasbor analisis.
     * Tautan ke situs lain dan tautan berhenti langganan tidak diubah.
     */
    public static function trackedUrl(?string $url, EmailCampaign $campaign): ?string
    {
        if ($url === null || $url === '') {
            return $url;
        }

        $host = parse_url($url, PHP_URL_HOST);
        $ownHost = parse_url(url('/'), PHP_URL_HOST);
        if (! is_string($host) || ! is_string($ownHost) || strcasecmp($host, $ownHost) !== 0) {
            return $url;
        }

        $fragment = '';
        if (str_contains($url, '#')) {
            [$url, $fragment] = explode('#', $url, 2);
            $fragment = '#'.$fragment;
        }

        $query = http_build_query([
            'utm_source' => 'newsletter',
            'utm_medium' => 'email',
            'utm_campaign' => self::utmCampaign($campaign),
        ]);

        return $url.(str_contains($url, '?') ? '&' : '?').$query.$fragment;
    }

    /** Tautan relatif dari CMS (mis. /shop) dijadikan absolut supaya bisa diklik dari aplikasi email. */
    private static function absoluteUrl(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return null;
        }

        return str_starts_with($url, '/') ? url($url) : $url;
    }
}
