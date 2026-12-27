<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Campaigns;

use App\Actions\Admin\Campaigns\CancelCampaignSchedule;
use App\Actions\Admin\Campaigns\DeleteCampaign;
use App\Actions\Admin\Campaigns\SaveCampaign;
use App\Actions\Admin\Campaigns\SendCampaignTest;
use App\Actions\Admin\Campaigns\StartCampaign;
use App\Actions\Catalog\SearchProducts;
use App\Enums\CampaignStatus;
use App\Mail\CampaignMail;
use App\Models\EmailCampaign;
use App\Models\Product;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Throwable;

#[Layout('layouts.admin')]
class Form extends Component
{
    use WithFileUploads;

    public const int MAX_HERO_KB = 5 * 1024;

    public const string DATETIME_FORMAT = 'Y-m-d\TH:i';

    /** Tautan tombol email harus bisa dibuka dari aplikasi email: path toko (/...) atau http(s)://. */
    public const string BUTTON_URL_PATTERN = '/^(\/(?!\/)\S*|https?:\/\/\S+)$/';

    public ?EmailCampaign $campaign = null;

    public string $name = '';

    public string $subject = '';

    public string $preheader = '';

    public string $heading = '';

    public string $body = '';

    public string $heroAlt = '';

    /** @var array<int, int> Dari browser bisa tidak berurutan; dirapikan di formData(). */
    public array $productIds = [];

    public string $buttonText = '';

    public string $buttonUrl = '';

    public ?TemporaryUploadedFile $hero = null;

    public bool $removeHero = false;

    public string $productSearch = '';

    public string $testEmail = '';

    public string $scheduleAt = '';

    public bool $confirmingSend = false;

    public bool $sendConfirmed = false;

    /** Pesan setelah aksi tanpa pindah halaman (mis. kirim tes). */
    public ?string $notice = null;

    public function mount(?EmailCampaign $campaign = null): void
    {
        if ($campaign?->exists) {
            $this->authorize('view', $campaign);
            $this->campaign = $campaign;
            $this->fillFromCampaign($campaign);
        } else {
            $this->authorize('create', EmailCampaign::class);
            $this->buttonText = __('admin.campaigns.default_button');
            $this->buttonUrl = '/shop';
        }

        $this->testEmail = (string) auth()->user()?->email;
    }

    public function save(SaveCampaign $saveCampaign): void
    {
        $isNew = $this->campaign === null;
        $saved = $this->persist($saveCampaign);
        if ($saved === null) {
            return;
        }

        session()->flash('status', __($isNew ? 'admin.campaigns.created' : 'admin.campaigns.updated', ['name' => $saved->name]));

        if ($isNew) {
            $this->redirectRoute('admin.campaigns.edit', ['campaign' => $saved->id]);
        }
    }

    public function addProduct(int $id): void
    {
        $this->ensureEditable();

        if (count($this->productIds) >= EmailCampaign::MAX_PRODUCTS || in_array($id, $this->productIds, true)) {
            return;
        }

        if (Product::query()->active()->whereKey($id)->exists()) {
            $this->productIds[] = $id;
        }
        $this->productSearch = '';
    }

    public function removeProduct(int $id): void
    {
        $this->ensureEditable();
        $this->productIds = array_values(array_filter($this->productIds, fn (int $productId): bool => $productId !== $id));
    }

    public function moveProduct(int $id, int $direction): void
    {
        $this->ensureEditable();
        $index = array_search($id, $this->productIds, true);
        $target = $index === false ? false : $index + ($direction < 0 ? -1 : 1);

        if ($index === false || $target < 0 || $target >= count($this->productIds)) {
            return;
        }

        [$this->productIds[$index], $this->productIds[$target]] = [$this->productIds[$target], $this->productIds[$index]];
    }

    public function sendTest(SaveCampaign $saveCampaign, SendCampaignTest $sendTest): void
    {
        $this->authorize('send', EmailCampaign::class);
        $this->validate(['testEmail' => ['required', 'string', 'email', 'max:255']], attributes: ['testEmail' => __('admin.campaigns.test_email')]);

        $wasNew = $this->campaign === null;

        // Email tes selalu memakai isi terbaru: draf disimpan dulu.
        $campaign = $this->campaign !== null && ! $this->campaign->status->isEditable()
            ? $this->campaign
            : $this->persist($saveCampaign);
        if ($campaign === null) {
            return;
        }

        try {
            $sendTest->handle($campaign, $this->testEmail, $this->admin());
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            // SMTP gagal: tampilkan pesan, detailnya ke log.
            report($e);
            $this->addError('testEmail', __('admin.campaigns.test_failed'));

            return;
        }

        $this->notice = __('admin.campaigns.test_sent', ['email' => $this->testEmail]);

        if ($wasNew) {
            session()->flash('status', $this->notice);
            $this->redirectRoute('admin.campaigns.edit', ['campaign' => $campaign->id]);
        }
    }

    public function askSend(SaveCampaign $saveCampaign): void
    {
        $this->authorize('send', EmailCampaign::class);
        $this->validateSchedule();

        if ($this->persist($saveCampaign) === null) {
            return;
        }

        $this->confirmingSend = true;
        $this->sendConfirmed = false;
    }

    public function send(StartCampaign $startCampaign): void
    {
        $this->authorize('send', EmailCampaign::class);
        $this->ensureEditable();
        $this->validateSchedule();
        $this->validate(['sendConfirmed' => ['accepted']], messages: ['sendConfirmed.accepted' => __('admin.campaigns.confirm_required')]);

        if ($this->campaign === null) {
            return;
        }

        $scheduledAt = $this->scheduleAt === '' ? null : Carbon::createFromFormat(self::DATETIME_FORMAT, $this->scheduleAt);
        $startCampaign->handle($this->campaign, $scheduledAt ?: null);

        $this->confirmingSend = false;
        $this->sendConfirmed = false;
        session()->flash('status', __($this->campaign->status === CampaignStatus::Scheduled ? 'admin.campaigns.scheduled_flash' : 'admin.campaigns.sending_flash'));
        $this->redirectRoute('admin.campaigns.edit', ['campaign' => $this->campaign->id]);
    }

    public function cancelSend(): void
    {
        $this->confirmingSend = false;
        $this->sendConfirmed = false;
    }

    public function cancelSchedule(CancelCampaignSchedule $cancel): void
    {
        $this->authorize('send', EmailCampaign::class);
        if ($this->campaign === null || $this->campaign->status !== CampaignStatus::Scheduled) {
            return;
        }

        $cancel->handle($this->campaign);
        session()->flash('status', __('admin.campaigns.schedule_cancelled'));
        $this->redirectRoute('admin.campaigns.edit', ['campaign' => $this->campaign->id]);
    }

    public function delete(DeleteCampaign $deleteCampaign): void
    {
        if ($this->campaign === null) {
            return;
        }
        $this->authorize('deleteCampaign', $this->campaign);

        $deleteCampaign->handle($this->campaign);
        session()->flash('status', __('admin.campaigns.deleted', ['name' => $this->campaign->name]));
        $this->redirectRoute('admin.campaigns.index');
    }

    public function render(): View
    {
        $this->campaign?->refresh();
        $editable = $this->campaign === null || $this->campaign->status->isEditable();

        $selected = Product::query()->whereIn('id', $this->productIds)->with(SearchProducts::CARD_RELATIONS)->get()
            ->sortBy(fn (Product $product): int|false => array_search($product->id, $this->productIds, true))
            ->values();

        $results = $editable && trim($this->productSearch) !== ''
            ? Product::query()->active()
                ->where(fn ($q) => $q->where('name', 'like', '%'.addcslashes(trim($this->productSearch), '%_\\').'%'))
                ->whereNotIn('id', $this->productIds)
                ->with(SearchProducts::CARD_RELATIONS)
                ->limit(8)
                ->get()
            : collect();

        return view('livewire.admin.campaigns.form', [
            'editable' => $editable,
            'selectedProducts' => $selected,
            'productResults' => $results,
            'previewHtml' => $this->previewHtml(),
            'subscribedCount' => Subscriber::query()->subscribed()->count(),
            'heroPreviewUrl' => $this->heroPreviewUrl(),
            'maxHeroKb' => self::MAX_HERO_KB,
        ])->title($this->campaign === null ? __('admin.campaigns.create') : $this->campaign->name);
    }

    /** Pratinjau memakai isi form saat ini (belum tersimpan pun) dan template email yang sama persis. */
    private function previewHtml(): string
    {
        $draft = new EmailCampaign($this->formData());
        $draft->hero_image_path = $this->removeHero ? null : $this->campaign?->hero_image_path;

        $data = CampaignMail::viewData($draft, null);
        $data['heroUrl'] = $this->heroPreviewUrl();

        return view('mail.campaign', $data)->render();
    }

    private function heroPreviewUrl(): ?string
    {
        return match (true) {
            $this->hero !== null && $this->hero->isPreviewable() => $this->hero->temporaryUrl(),
            $this->removeHero => null,
            default => $this->campaign?->heroImageUrl(),
        };
    }

    private function persist(SaveCampaign $saveCampaign): ?EmailCampaign
    {
        $this->campaign === null
            ? $this->authorize('create', EmailCampaign::class)
            : $this->authorize('update', $this->campaign);

        if ($this->campaign !== null && ! $this->campaign->status->isEditable()) {
            return null;
        }

        $hasHero = $this->hero !== null || ($this->campaign?->hero_image_path !== null && ! $this->removeHero);

        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'subject' => ['required', 'string', 'max:150'],
            'preheader' => ['nullable', 'string', 'max:200'],
            'heading' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:5000'],
            'hero' => ['nullable', File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max(self::MAX_HERO_KB)->dimensions(Rule::dimensions()->maxWidth(6000)->maxHeight(6000))],
            'heroAlt' => [$hasHero ? 'required' : 'nullable', 'string', 'max:255'],
            'productIds' => ['array', 'max:'.EmailCampaign::MAX_PRODUCTS],
            'productIds.*' => ['integer', 'distinct', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'buttonText' => ['nullable', 'required_with:buttonUrl', 'string', 'max:60'],
            'buttonUrl' => ['nullable', 'required_with:buttonText', 'string', 'max:500', 'regex:'.self::BUTTON_URL_PATTERN],
        ], attributes: [
            'name' => __('admin.campaigns.fields.name'),
            'subject' => __('admin.campaigns.fields.subject'),
            'preheader' => __('admin.campaigns.fields.preheader'),
            'heading' => __('admin.campaigns.fields.heading'),
            'body' => __('admin.campaigns.fields.body'),
            'hero' => __('admin.campaigns.fields.hero'),
            'heroAlt' => __('admin.images.alt'),
            'productIds' => __('admin.campaigns.fields.products'),
            'buttonText' => __('admin.campaigns.fields.button_text'),
            'buttonUrl' => __('admin.campaigns.fields.button_url'),
        ]);

        $saved = $saveCampaign->handle($this->campaign, $this->formData(), $this->admin(), $this->hero, $this->removeHero);

        $this->campaign = $saved->fresh() ?? $saved;
        $this->reset('hero', 'removeHero');
        $this->fillFromCampaign($this->campaign);

        return $this->campaign;
    }

    /**
     * @return array{name: string, subject: string, preheader: string|null, heading: string, body: string, hero_image_alt: string|null, product_ids: list<int>, button_text: string|null, button_url: string|null}
     */
    private function formData(): array
    {
        $nullable = fn (string $value): ?string => trim($value) === '' ? null : trim($value);

        return [
            'name' => trim($this->name),
            'subject' => trim($this->subject),
            'preheader' => $nullable($this->preheader),
            'heading' => trim($this->heading),
            'body' => trim($this->body),
            'hero_image_alt' => $nullable($this->heroAlt),
            'product_ids' => array_values(array_map(intval(...), $this->productIds)),
            'button_text' => $nullable($this->buttonText),
            'button_url' => $nullable($this->buttonUrl),
        ];
    }

    private function fillFromCampaign(EmailCampaign $campaign): void
    {
        $this->name = $campaign->name;
        $this->subject = $campaign->subject;
        $this->preheader = (string) $campaign->preheader;
        $this->heading = $campaign->heading;
        $this->body = $campaign->body;
        $this->heroAlt = (string) $campaign->hero_image_alt;
        $this->productIds = array_map(intval(...), $campaign->product_ids);
        $this->buttonText = (string) $campaign->button_text;
        $this->buttonUrl = (string) $campaign->button_url;
    }

    private function validateSchedule(): void
    {
        $this->validate([
            'scheduleAt' => ['nullable', 'date_format:'.self::DATETIME_FORMAT, 'after:now'],
        ], attributes: ['scheduleAt' => __('admin.campaigns.schedule_at')]);
    }

    private function ensureEditable(): void
    {
        abort_if($this->campaign !== null && ! $this->campaign->status->isEditable(), 403);
    }

    private function admin(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
