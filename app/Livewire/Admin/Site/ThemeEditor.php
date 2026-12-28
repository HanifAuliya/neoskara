<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Site;

use App\Actions\Admin\Site\DiscardSiteSettingsDraft;
use App\Actions\Admin\Site\PublishSiteSettings;
use App\Actions\Admin\Site\UpdateSiteSettingDraft;
use App\Models\Page;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Support\BlockLayout;
use App\Support\SiteTexts;
use App\Support\StoreSettings;
use App\Support\Theme;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Tema global (warna, font, sudut, tombol), teks toko, dan aturan toko (batas per produk), dengan draf & pratinjau seperti editor halaman.
 * Setiap perubahan yang lolos validasi langsung masuk draf; pengunjung baru melihatnya setelah terbit.
 */
#[Layout('layouts.admin')]
#[Title('Tema & teks')]
class ThemeEditor extends Component
{
    /** @var array<string, mixed> bentuk ThemeData, tapi isinya bisa diubah browser; divalidasi sebelum disimpan */
    public array $theme = [];

    /** @var array<string, string> kunci = SiteTexts::field($key) */
    public array $texts = [];

    /** @var array{max_per_item?: int|string|null} aturan toko; kosong = bawaan config/cart.php */
    public array $store = [];

    public string $tab = 'colors';

    public function mount(): void
    {
        $this->authorize('update', SiteSetting::class);
        $this->load();
    }

    public function updated(string $property): void
    {
        $this->authorize('update', SiteSetting::class);

        if (str_starts_with($property, 'theme')) {
            if (is_array($this->theme['colors'] ?? null)) {
                $this->theme['colors'] = array_map(fn (mixed $color): mixed => is_string($color) ? strtolower(trim($color)) : $color, $this->theme['colors']);
            }
            $this->validate($this->themeRules());
            app(UpdateSiteSettingDraft::class)->handle('theme', $this->theme);
            $this->dispatch('preview-refresh');
        }

        if (str_starts_with($property, 'store')) {
            $this->validate([
                'store.max_per_item' => ['nullable', 'integer', 'min:1', 'max:'.StoreSettings::maxPerItemLimit()],
            ], attributes: ['store.max_per_item' => __('admin.theme.store.max_per_item')]);
            app(UpdateSiteSettingDraft::class)->handle('store', $this->store);
            $this->dispatch('preview-refresh');
        }

        if (str_starts_with($property, 'texts')) {
            $this->validate($this->textRules());
            app(UpdateSiteSettingDraft::class)->handle('texts', $this->textValues());
            $this->dispatch('preview-refresh');
        }
    }

    public function resetTheme(UpdateSiteSettingDraft $updateDraft): void
    {
        $this->authorize('update', SiteSetting::class);

        $updateDraft->handle('theme', Theme::defaults());
        $this->resetValidation();
        $this->load();
        $this->dispatch('preview-refresh');
        session()->flash('status', __('admin.theme.reset_done'));
    }

    public function publish(PublishSiteSettings $publish): void
    {
        $this->authorize('publish', SiteSetting::class);

        $draft = Theme::normalize(SiteSetting::for('theme')->draft);
        if (Theme::contrastIssues($draft)['required'] !== []) {
            $this->addError('publish', __('admin.theme.contrast_blocked'));

            return;
        }

        $publish->handle();
        session()->flash('status', __('admin.pages.published'));
    }

    public function discard(DiscardSiteSettingsDraft $discard): void
    {
        $this->authorize('update', SiteSetting::class);

        $discard->handle();
        $this->resetValidation();
        $this->load();
        $this->dispatch('preview-refresh');
        session()->flash('status', __('admin.pages.discarded'));
    }

    public function render(): View
    {
        $settings = SiteSetting::query()->whereIn('key', SiteSetting::KEYS)->get()->keyBy('key');
        $unpublished = $settings->contains(fn (SiteSetting $s): bool => $s->draft !== $s->published);
        $draftTheme = Theme::normalize($settings->get('theme')?->draft);
        $product = Product::query()->active()->latest('id')->first();

        return view('livewire.admin.site.theme-editor', [
            'unpublished' => $unpublished,
            'issues' => Theme::contrastIssues($draftTheme),
            'defaultTexts' => $this->defaultTexts(),
            'defaultMaxPerItem' => (int) config('cart.max_per_item'),
            'maxPerItemLimit' => StoreSettings::maxPerItemLimit(),
            'previews' => array_filter([
                'home' => route('admin.preview', Page::home()),
                'shop' => route('shop', ['pratinjau' => 1]),
                'product' => $product ? route('products.show', [$product->slug, 'pratinjau' => 1]) : null,
            ]),
        ]);
    }

    private function load(): void
    {
        $this->theme = Theme::normalize(SiteSetting::for('theme')->draft);

        $this->store = ['max_per_item' => StoreSettings::normalize(SiteSetting::for('store')->draft)['max_per_item'] ?? null];

        $texts = SiteTexts::normalize(SiteSetting::for('texts')->draft);
        $this->texts = [];
        foreach (array_keys(SiteTexts::KEYS) as $key) {
            $this->texts[SiteTexts::field($key)] = $texts[$key] ?? '';
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function themeRules(): array
    {
        $rules = [];
        foreach (array_keys(Theme::DEFAULT_COLORS) as $key) {
            $rules["theme.colors.{$key}"] = ['required', 'string', 'regex:'.BlockLayout::HEX];
        }
        foreach (['font_heading', 'font_body', 'font_accent'] as $key) {
            $rules["theme.{$key}"] = ['required', Rule::in(array_keys(Theme::FONTS))];
        }
        foreach (Theme::OPTIONS as $key => $options) {
            $rules["theme.{$key}"] = ['required', Rule::in($options)];
        }

        return $rules;
    }

    /**
     * @return array<string, mixed>
     */
    private function textRules(): array
    {
        $rules = [];
        foreach (SiteTexts::KEYS as $key => $max) {
            $rules['texts.'.SiteTexts::field($key)] = ['nullable', 'string', 'max:'.$max];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    private function textValues(): array
    {
        $values = [];
        foreach (array_keys(SiteTexts::KEYS) as $key) {
            $values[$key] = (string) ($this->texts[SiteTexts::field($key)] ?? '');
        }

        return $values;
    }

    /**
     * Teks bawaan dari file lang (bukan yang sudah diganti), untuk placeholder.
     *
     * @return array<string, string>
     */
    private function defaultTexts(): array
    {
        /** @var array<string, mixed> $lines */
        $lines = app('translator')->getLoader()->load(app()->getLocale(), 'store');
        $defaults = [];
        foreach (array_keys(SiteTexts::KEYS) as $key) {
            $value = Arr::get($lines, substr($key, strlen('store.')));
            $defaults[$key] = is_string($value) ? $value : '';
        }

        return $defaults;
    }
}
