<?php

declare(strict_types=1);

use App\Actions\Admin\Home\CreateHomeBlock;
use App\Livewire\Admin\Home\Editor;
use App\Models\HomeBlock;
use App\Models\User;
use App\Support\HomeBlockSchema;
use App\Support\HomeContent;
use Database\Seeders\CatalogSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    $this->actingAs(User::factory()->admin()->create());
});

function blockOf(string $type): HomeBlock
{
    return HomeBlock::query()->where('type', $type)->orderBy('sort_order')->firstOrFail();
}

it('moves the coded home content into the database unchanged', function (): void {
    expect(HomeContent::blocks())->toEqual(array_map(
        fn (array $block): array => [...$block, 'content' => HomeBlockSchema::normalize($block['type'], $block['content'])],
        HomeContent::defaultBlocks(),
    ));
});

it('is only for admins', function (): void {
    $this->get(route('admin.home.edit'))->assertOk()->assertSee(__('admin.home.types.hero'));

    $this->actingAs(User::factory()->create())->get(route('admin.home.edit'))->assertForbidden();
    Livewire::test(Editor::class)->assertForbidden();
});

it('edits text, links, and the photo side of a block', function (): void {
    $hero = blockOf('hero');

    Livewire::test(Editor::class)
        ->call('select', $hero->id)
        ->set('content.title', 'Neoskara Baru')
        ->set('content.lead', 'Paragraf pembuka yang baru.')
        ->set('content.primary.label', 'Lihat koleksi')
        ->set('content.primary.href', '/koleksi/saveborneo')
        ->set('linesText.kicker', "Barabai\nBorneo")
        ->set('settings.media_side', 'left')
        ->call('save')
        ->assertHasNoErrors();

    $hero->refresh();
    expect($hero->content['title'])->toBe('Neoskara Baru')
        ->and($hero->content['kicker'])->toBe(['Barabai', 'Borneo'])
        ->and($hero->settings['media_side'])->toBe('left');

    $this->get('/')->assertSee('Neoskara Baru')->assertSee('Paragraf pembuka yang baru.')->assertSee('md:order-last', false);
});

it('rejects unsafe links and photo paths', function (): void {
    $campaign = blockOf('campaign');

    Livewire::test(Editor::class)
        ->call('select', $campaign->id)
        ->set('content.cta.href', 'javascript:alert(1)')
        ->set('content.photo.src', '../.env')
        ->set('content.photo.focus', '50% 50%; color: red')
        ->set('anchor', 'Bukan Anchor')
        ->call('save')
        ->assertHasErrors(['content.cta.href', 'content.photo.src', 'content.photo.focus', 'anchor']);

    Livewire::test(Editor::class)
        ->call('select', $campaign->id)
        ->set('content.cta.href', '//evil.example')
        ->call('save')
        ->assertHasErrors(['content.cta.href']);
});

it('requires unique anchors', function (): void {
    Livewire::test(Editor::class)
        ->call('select', blockOf('campaign')->id)
        ->set('anchor', 'shop')
        ->call('save')
        ->assertHasErrors(['anchor']);
});

it('uploads a photo, sets its focus point, and deletes the replaced upload', function (): void {
    Storage::fake('public');
    $campaign = blockOf('campaign');

    $component = Livewire::test(Editor::class)
        ->call('select', $campaign->id)
        ->set('uploads.photo', UploadedFile::fake()->image('kampanye.jpg', 1200, 1600))
        ->assertHasNoErrors();

    $first = $component->get('content.photo.src');
    expect($first)->toStartWith('uploads/home/');
    Storage::disk('public')->assertExists($first);

    $component->set('content.photo.focus', '20% 80%')->set('content.photo.alt', 'Foto kampanye baru')->call('save')->assertHasNoErrors();
    expect($campaign->fresh()->content['photo'])->toMatchArray(['src' => $first, 'focus' => '20% 80%', 'alt' => 'Foto kampanye baru']);
    $this->get('/')->assertSee('/storage/'.$first)->assertSee('object-position: 20% 80%', false);

    // Ganti lagi: unggahan lama dihapus setelah disimpan.
    $component->set('uploads.photo', UploadedFile::fake()->image('kedua.png'))->call('save')->assertHasNoErrors();
    Storage::disk('public')->assertMissing($first);
});

it('rejects uploads that are not images or point to fields that are not photos', function (): void {
    Storage::fake('public');

    Livewire::test(Editor::class)
        ->call('select', blockOf('campaign')->id)
        ->set('uploads.photo', UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf'))
        ->assertHasErrors(['uploads.photo'])
        ->set('uploads.title', UploadedFile::fake()->image('a.jpg'))
        ->assertSet('content.title', 'Save Borneo');

    expect(Storage::disk('public')->allFiles())->toBe([]);
});

it('adds, removes, and reorders photos and items', function (): void {
    Livewire::test(Editor::class)
        ->call('select', blockOf('hero')->id)
        ->call('addItem', 'photos') // sudah 2 = batas maksimum
        ->assertCount('content.photos', 2)
        ->call('moveItem', 'photos', 0, 1)
        ->assertSet('content.photos.0.caption', 'Kaos Neoskara Indonesia')
        ->call('removeItem', 'photos', 1)
        ->call('save')
        ->assertHasNoErrors();

    expect(blockOf('hero')->content['photos'])->toHaveCount(1);

    Livewire::test(Editor::class)
        ->call('select', blockOf('hometown')->id)
        ->call('addItem', 'points')
        ->call('save')
        ->assertHasErrors(['content.points.3.title'])
        ->set('content.points.3.title', 'Ukuran lengkap')
        ->call('save')
        ->assertHasNoErrors();

    expect(blockOf('hometown')->content['points'])->toHaveCount(4);
});

it('reorders, hides, adds, and deletes blocks', function (): void {
    $marquee = blockOf('marquee');
    $hero = blockOf('hero');

    $component = Livewire::test(Editor::class)->call('moveBlock', $marquee->id, -1);
    expect(HomeBlock::query()->ordered()->first()?->id)->toBe($marquee->id);

    $component->call('toggleVisible', blockOf('newsletter')->id);
    $this->get('/')->assertDontSee('id="newsletter"', false);

    $component->set('newType', 'products')->call('addBlock')->assertHasNoErrors();
    $added = HomeBlock::query()->latest('id')->firstOrFail();
    expect($added->type)->toBe('products')
        ->and($added->is_visible)->toBeFalse()
        ->and($added->anchor)->toBeNull()
        ->and($component->get('selectedId'))->toBe($added->id);

    $component->set('newType', 'iklan')->call('addBlock')->assertHasErrors(['newType']);

    $component->call('deleteBlock', $hero->id);
    expect($hero->fresh())->toBeNull();
    $this->get('/')->assertOk()->assertDontSee('id="hero-title"', false);
});

it('renders a second block of the same type with its own heading id', function (): void {
    $copy = (new CreateHomeBlock)->handle('products');
    $copy->update(['is_visible' => true]);

    $this->get('/')->assertSee('id="products-title"', false)->assertSee('id="products-title-2"', false);
});

it('keeps the home page working when stored content is incomplete', function (): void {
    blockOf('campaign')->update(['content' => ['title' => 'Hanya judul', 'cta' => 'bukan array']]);

    $this->get('/')->assertOk()->assertSee('Hanya judul');
});
