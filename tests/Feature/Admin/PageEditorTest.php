<?php

declare(strict_types=1);

use App\Enums\PageKind;
use App\Livewire\Admin\Pages\Editor;
use App\Models\Page;
use App\Models\User;
use App\Support\HomeContent;
use Database\Seeders\CatalogSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    $this->actingAs(User::factory()->admin()->create());
});

/**
 * @return array<string, mixed>
 */
function draftBlock(Page $page, string $type): array
{
    foreach ($page->fresh()?->draftBlocks() ?? [] as $block) {
        if ($block['type'] === $type) {
            return $block;
        }
    }

    throw new RuntimeException("Tidak ada blok {$type}");
}

it('moves the coded home, header, and footer into pages unchanged', function (): void {
    expect(array_column(Page::home()->publishedBlocks(), 'type'))->toBe(array_column(HomeContent::defaultBlocks(), 'type'))
        ->and(array_column(Page::header()->publishedBlocks(), 'type'))->toBe(['marquee', 'navbar'])
        ->and(array_column(Page::footer()->publishedBlocks(), 'type'))->toBe(['socials', 'newsletter', 'footer_links', 'footer_bottom'])
        ->and(Page::home()->hasUnpublishedChanges())->toBeFalse();

    $this->get('/')
        ->assertSee('images/lookbook/kampanye-saveborneo.jpg')
        ->assertSee('/halaman/about-us')
        ->assertSee('images/brand/wordmark-black.png')
        ->assertSee('https://www.tiktok.com/@neoskaraindonesia')
        ->assertSee('Neoskara Indonesia. Barabai, Hulu Sungai Tengah, Kalimantan Selatan.')
        ->assertSee('© '.now()->year.' Neoskara Indonesia');
});

it('is only for admins, including the preview', function (): void {
    $home = Page::home();
    $this->get(route('admin.home.edit'))->assertOk()->assertSee(__('admin.blocks.types.hero'));
    $this->get(route('admin.preview', $home))->assertOk()->assertSee('data-block-id', false);

    $this->actingAs(User::factory()->create());
    $this->get(route('admin.home.edit'))->assertForbidden();
    $this->get(route('admin.site.header'))->assertForbidden();
    $this->get(route('admin.preview', $home))->assertForbidden();
    Livewire::test(Editor::class, ['page' => $home])->assertForbidden();
});

it('saves edits to the draft only until published', function (): void {
    $home = Page::home();
    $hero = draftBlock($home, 'hero');

    Livewire::test(Editor::class, ['page' => $home])
        ->call('select', $hero['id'])
        ->set('form.content.title', 'Neoskara Baru')
        ->set('form.linesText.kicker', "Barabai\nBorneo")
        ->set('form.settings.media_position', 'left')
        ->assertHasNoErrors()
        ->assertDispatched('preview-refresh');

    $draft = draftBlock($home, 'hero');
    expect($draft['content']['title'])->toBe('Neoskara Baru')
        ->and($draft['content']['kicker'])->toBe(['Barabai', 'Borneo'])
        ->and($draft['settings']['media_position'])->toBe('left')
        ->and($home->fresh()->hasUnpublishedChanges())->toBeTrue();

    // Pengunjung masih melihat versi terbit; pratinjau melihat draf.
    $this->get('/')->assertDontSee('Neoskara Baru');
    $this->get(route('admin.preview', $home))->assertSee('Neoskara Baru');

    Livewire::test(Editor::class, ['page' => $home])->call('publish');

    $this->get('/')->assertSee('Neoskara Baru')->assertSee('md:order-last', false);
    expect($home->fresh()->hasUnpublishedChanges())->toBeFalse();
});

it('discards the draft back to the last published version', function (): void {
    $home = Page::home();
    $hero = draftBlock($home, 'hero');

    Livewire::test(Editor::class, ['page' => $home])
        ->call('select', $hero['id'])
        ->set('form.content.title', 'Coba-coba')
        ->call('deleteBlock', draftBlock($home, 'campaign')['id'])
        ->call('discard');

    $home->refresh();
    expect(draftBlock($home, 'hero')['content']['title'])->toBe('')
        ->and(array_column($home->draftBlocks(), 'type'))->toContain('campaign')
        ->and($home->hasUnpublishedChanges())->toBeFalse();
});

it('reorders, hides, duplicates, and deletes blocks in the draft', function (): void {
    $home = Page::home();
    $campaign = draftBlock($home, 'campaign');

    $component = Livewire::test(Editor::class, ['page' => $home])
        ->call('sortBlock', $campaign['id'], 0);
    expect($home->fresh()->draftBlocks()[0]['type'])->toBe('campaign');

    $component->call('toggleVisible', $campaign['id']);
    expect(draftBlock($home, 'campaign')['visible'])->toBeFalse();

    $component->call('duplicateBlock', $campaign['id']);
    $copies = array_values(array_filter($home->fresh()->draftBlocks(), fn (array $b): bool => $b['type'] === 'campaign'));
    expect($copies)->toHaveCount(2)
        ->and($copies[1]['anchor'])->toBeNull()
        ->and($copies[1]['id'])->not->toBe($copies[0]['id']);

    $component->call('deleteBlock', $copies[1]['id']);
    expect(array_filter($home->fresh()->draftBlocks(), fn (array $b): bool => $b['type'] === 'campaign'))->toHaveCount(1);

    Livewire::test(Editor::class, ['page' => $home])->call('publish');
    $this->get('/')->assertDontSee('id="saveborneo"', false);
});

it('rejects unsafe links, unknown presets, bad colors, and duplicate anchors', function (string $property, mixed $value): void {
    $home = Page::home();
    $hero = draftBlock($home, 'hero');

    Livewire::test(Editor::class, ['page' => $home])
        ->call('select', $hero['id'])
        ->set($property, $value)
        ->assertHasErrors($property);

    expect(draftBlock($home, 'hero'))->toEqual($hero);
})->with([
    'javascript:' => ['form.content.primary.href', 'javascript:alert(1)'],
    'protocol-relative' => ['form.content.primary.href', '//evil.test'],
    'preset asing' => ['form.settings.spacing', 'py-[999px]'],
    'warna bukan hex' => ['form.settings.background_custom', 'red;position:fixed'],
    'anchor kembar' => ['form.anchor', 'shop'],
    'foto di luar folder' => ['form.content.photos.0.src', '../../.env'],
]);

it('renders a custom background color only from a validated hex value', function (): void {
    $home = Page::home();
    $hero = draftBlock($home, 'hero');

    Livewire::test(Editor::class, ['page' => $home])
        ->call('select', $hero['id'])
        ->set('form.settings.background', 'custom')
        ->set('form.settings.background_custom', '#123456')
        ->set('form.settings.text_color', 'accent')
        ->assertHasNoErrors()
        ->call('publish');

    $this->get('/')->assertSee('background-color: #123456', false)->assertSee('--color-ink: var(--color-accent)', false);
});

it('adds blocks only of the types the page kind allows', function (): void {
    $header = Page::header();

    Livewire::test(Editor::class, ['page' => $header])
        ->set('newType', 'hero')
        ->call('addBlock')
        ->assertHasErrors('newType')
        ->set('newType', 'announcement')
        ->call('addBlock')
        ->assertHasNoErrors();

    expect(array_count_values(array_column($header->fresh()->draftBlocks(), 'type'))['announcement'])->toBe(1);
});

it('builds a free section with columns and elements, and sanitizes paragraph HTML', function (): void {
    $home = Page::home();

    $component = Livewire::test(Editor::class, ['page' => $home])
        ->set('newType', 'section')
        ->call('addBlock')
        ->assertHasNoErrors();

    $section = collect($home->fresh()->draftBlocks())->firstWhere('type', 'section');
    expect($section['content']['columns'])->toHaveCount(2);

    $component->call('addItem', 'columns')
        ->call('addElement', 2, 'paragraph');

    $section = collect($home->fresh()->draftBlocks())->firstWhere('type', 'section');
    $paragraph = $section['content']['columns'][2]['elements'][0];
    expect($paragraph['type'])->toBe('paragraph');

    $component->set('form.content.columns.2.elements.0.html', '<p onclick="x()">Halo <b>tebal</b> <a href="javascript:alert(1)">jahat</a> <a href="/shop">toko</a><script>alert(1)</script></p>')
        ->assertHasNoErrors();

    $saved = collect($home->fresh()->draftBlocks())->firstWhere('type', 'section')['content']['columns'][2]['elements'][0]['html'];
    expect($saved)->toBe('<p>Halo <strong>tebal</strong> jahat <a href="/shop">toko</a></p>');

    // Pindahkan paragraf ke kolom pertama lewat drag.
    $firstColumn = $section['content']['columns'][0]['id'];
    $component->call('sortElement', $paragraph['id'], 0, $firstColumn);
    $columns = collect($home->fresh()->draftBlocks())->firstWhere('type', 'section')['content']['columns'];
    expect($columns[0]['elements'][0]['id'])->toBe($paragraph['id'])
        ->and($columns[2]['elements'])->toBe([]);
});

it('edits the navbar menu and warns when the header has no navbar', function (): void {
    $header = Page::header();
    $navbar = draftBlock($header, 'navbar');

    Livewire::test(Editor::class, ['page' => $header])
        ->call('select', $navbar['id'])
        ->call('addItem', 'items')
        ->set('form.content.items.4.label', 'Tentang')
        ->set('form.content.items.4.href', '/halaman/tentang')
        ->call('addItem', 'items.4.children')
        ->set('form.content.items.4.children.0.label', 'Cerita')
        ->set('form.content.items.4.children.0.href', '/halaman/cerita')
        ->set('form.settings.logo_position', 'center')
        ->set('form.settings.sticky', 'no')
        ->assertHasNoErrors()
        ->call('publish');

    $this->get('/')->assertSee('/halaman/tentang')->assertSee('/halaman/cerita')->assertSee('Tentang');

    Livewire::test(Editor::class, ['page' => $header])
        ->call('deleteBlock', $navbar['id'])
        ->assertSee(__('admin.pages.no_navbar'));
});

it('edits footer columns including the automatic category list', function (): void {
    $footer = Page::footer();
    $links = draftBlock($footer, 'footer_links');

    Livewire::test(Editor::class, ['page' => $footer])
        ->call('select', $links['id'])
        ->call('removeItem', 'columns', 2)
        ->set('form.content.columns.0.title', 'Belanja')
        ->assertHasNoErrors()
        ->call('publish');

    $this->get('/')->assertSee('Belanja')->assertDontSee('How to order')->assertSee(route('categories.show', 'kaos'));
});

it('stores uploaded photos and removes ones no version uses anymore', function (): void {
    Storage::fake('public');
    $home = Page::home();
    $campaign = draftBlock($home, 'campaign');

    $component = Livewire::test(Editor::class, ['page' => $home])
        ->call('select', $campaign['id'])
        ->set('uploads.photo', UploadedFile::fake()->image('a.jpg', 800, 1000))
        ->assertHasNoErrors();

    $first = draftBlock($home, 'campaign')['content']['photo']['src'];
    expect($first)->toStartWith('uploads/pages/');
    Storage::disk('public')->assertExists($first);

    // Diganti sebelum terbit: foto pertama tidak dipakai versi mana pun, jadi dihapus.
    $component->set('uploads.photo', UploadedFile::fake()->image('b.jpg', 800, 1000));
    $second = draftBlock($home, 'campaign')['content']['photo']['src'];
    Storage::disk('public')->assertMissing($first);
    Storage::disk('public')->assertExists($second);

    $component->set('uploads.photo', UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'))->assertHasErrors('uploads.photo');
});

it('ignores uploads aimed at fields that are not photos', function (): void {
    Storage::fake('public');
    $home = Page::home();
    $hero = draftBlock($home, 'hero');

    Livewire::test(Editor::class, ['page' => $home])
        ->call('select', $hero['id'])
        ->set('uploads.title', UploadedFile::fake()->image('a.jpg'));

    expect(draftBlock($home, 'hero'))->toEqual($hero);
    expect(Storage::disk('public')->allFiles())->toBe([]);
});

it('points clicks on the header in a page preview to the header editor', function (): void {
    $header = draftBlock(Page::header(), 'navbar');

    Livewire::test(Editor::class, ['page' => Page::home()])
        ->call('selectFromPreview', 'header', $header['id'])
        ->assertDispatched('preview-other-region', region: 'header')
        ->assertSet('selectedId', null);

    expect(Page::header()->kind)->toBe(PageKind::Header);
});
