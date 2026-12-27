<?php

declare(strict_types=1);

use App\Livewire\Admin\Site\ThemeEditor;
use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\Theme;
use Database\Seeders\CatalogSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    $this->actingAs(User::factory()->admin()->create());
});

it('renders the Neoskara default theme as CSS variables', function (): void {
    $this->get('/')
        ->assertSee('--color-accent: #e0301e;', false)
        ->assertSee('--color-surface: #0b0b0c;', false)
        ->assertSee('data-button-style="solid"', false);
});

it('keeps theme changes in the draft until published', function (): void {
    Livewire::test(ThemeEditor::class)
        ->set('theme.colors.accent', '#1D4ED8')
        ->set('theme.font_heading', 'oswald')
        ->set('theme.button_shape', 'pill')
        ->set('theme.button_style', 'outline')
        ->assertHasNoErrors()
        ->assertDispatched('preview-refresh');

    expect(SiteSetting::for('theme')->draft['colors']['accent'])->toBe('#1d4ed8');

    $this->get('/')->assertSee('--color-accent: #e0301e;', false);
    $this->get(route('admin.preview', Page::home()))->assertSee('--color-accent: #1d4ed8;', false)->assertSee("'Oswald Variable'", false);
    $this->get(route('shop', ['pratinjau' => 1]))->assertSee('--color-accent: #1d4ed8;', false);

    Livewire::test(ThemeEditor::class)->call('publish')->assertHasNoErrors();

    $this->get('/')
        ->assertSee('--color-accent: #1d4ed8;', false)
        ->assertSee('--radius-button: 999px;', false)
        ->assertSee('data-button-style="outline"', false);
});

it('only shows drafts to admins, even with the preview flag', function (): void {
    Livewire::test(ThemeEditor::class)->set('theme.colors.accent', '#1d4ed8');

    auth()->logout();
    $this->get(route('shop', ['pratinjau' => 1]))->assertSee('--color-accent: #e0301e;', false)->assertDontSee('#1d4ed8');

    $this->actingAs(User::factory()->create());
    $this->get(route('shop', ['pratinjau' => 1]))->assertDontSee('#1d4ed8');
});

it('rejects anything but hex colors and known presets', function (string $property, string $value): void {
    Livewire::test(ThemeEditor::class)
        ->set($property, $value)
        ->assertHasErrors($property);

    expect(Theme::normalize(SiteSetting::for('theme')->draft))->toEqual(Theme::defaults());
})->with([
    'css injection' => ['theme.colors.accent', 'red;} body{display:none'],
    'nama warna' => ['theme.colors.surface', 'black'],
    'hex pendek' => ['theme.colors.ink', '#fff'],
    'font asing' => ['theme.font_body', 'Comic Sans'],
    'radius asing' => ['theme.radius', '9999px'],
]);

it('refuses to publish when text would be unreadable, but warns for softer pairs', function (): void {
    $component = Livewire::test(ThemeEditor::class)
        ->set('theme.colors.ink', '#111111')
        ->assertHasNoErrors()
        ->assertSee('kontrasnya')
        ->call('publish')
        ->assertHasErrors('publish');

    expect(SiteSetting::for('theme')->published['colors']['ink'])->toBe('#f1ece4');

    $component->set('theme.colors.ink', '#f1ece4')
        ->set('theme.colors.ink_muted', '#333333')
        ->assertSee(__('admin.theme.colors.ink_muted'))
        ->call('publish')
        ->assertHasNoErrors();

    expect(SiteSetting::for('theme')->published['colors']['ink_muted'])->toBe('#333333');
});

it('resets to the Neoskara theme and discards drafts', function (): void {
    Livewire::test(ThemeEditor::class)
        ->set('theme.colors.accent', '#1d4ed8')
        ->call('publish')
        ->set('theme.colors.accent', '#15803d')
        ->call('discard')
        ->assertSet('theme.colors.accent', '#1d4ed8')
        ->call('resetTheme')
        ->assertSet('theme', Theme::defaults());

    expect(SiteSetting::for('theme')->draft)->toEqual(Theme::defaults())
        ->and(SiteSetting::for('theme')->published['colors']['accent'])->toBe('#1d4ed8');
});

it('overrides whitelisted store texts after publishing', function (): void {
    Livewire::test(ThemeEditor::class)
        ->set('texts.store__catalog__shop_title', 'Koleksi Lengkap')
        ->set('texts.store__catalog__empty_title', '<b>Kosong</b>')
        ->assertHasNoErrors();

    $this->get(route('shop'))->assertSee(__('store.catalog.shop_title'))->assertDontSee('Koleksi Lengkap');
    $this->get(route('shop', ['pratinjau' => 1]))->assertSee('Koleksi Lengkap');

    Livewire::test(ThemeEditor::class)->call('publish');

    $this->get(route('shop'))
        ->assertSee('Koleksi Lengkap')
        // Teks lain di grup store tetap ada.
        ->assertSee(__('store.nav.open_menu'));
    $this->get(route('shop', ['q' => 'tidak-ada-produk-ini']))->assertSee('&lt;b&gt;Kosong&lt;/b&gt;', false);

    // Dikosongkan = kembali ke teks bawaan.
    Livewire::test(ThemeEditor::class)->set('texts.store__catalog__shop_title', '')->call('publish');
    $this->get(route('shop'))->assertDontSee('Koleksi Lengkap');
});

it('is only for admins', function (): void {
    $this->get(route('admin.site.theme'))->assertOk()->assertSee(__('admin.theme.reset'));

    $this->actingAs(User::factory()->create());
    $this->get(route('admin.site.theme'))->assertForbidden();
    Livewire::test(ThemeEditor::class)->assertForbidden();
});
