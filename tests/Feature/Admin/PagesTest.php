<?php

declare(strict_types=1);

use App\Actions\Admin\Pages\CreatePage;
use App\Actions\Admin\Pages\PublishPage;
use App\Livewire\Admin\Pages\Index;
use App\Models\Page;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->actingAs(User::factory()->admin()->create());
});

it('creates an extra page that stays hidden until published', function (): void {
    Livewire::test(Index::class)
        ->set('title', 'Tentang Kami')
        ->assertSet('slug', 'tentang-kami')
        ->set('metaDescription', 'Cerita Neoskara dari Barabai.')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect();

    $page = Page::query()->where('slug', 'tentang-kami')->firstOrFail();
    expect($page->isPublished())->toBeFalse();

    auth()->logout();
    $this->get('/halaman/tentang-kami')->assertNotFound();

    app(PublishPage::class)->handle($page);
    $this->get('/halaman/tentang-kami')->assertOk()->assertSee('<title>Tentang Kami', false)->assertSee('Cerita Neoskara dari Barabai.');
});

it('validates page slugs and keeps special pages', function (): void {
    Livewire::test(Index::class)
        ->set('title', 'X')
        ->set('slug', 'Bukan Slug!')
        ->call('save')
        ->assertHasErrors('slug')
        ->set('slug', '_header')
        ->call('save')
        ->assertHasErrors('slug');

    Livewire::test(Index::class)->call('delete', Page::home()->id)->assertForbidden();
    Livewire::test(Index::class)->call('delete', Page::header()->id)->assertForbidden();
    // Beranda, header, ditambah halaman Ketentuan Layanan dari migrasi.
    expect(Page::query()->where('slug', '!=', 'ketentuan-layanan')->count())->toBe(3);

    $this->get('/halaman/beranda')->assertNotFound();
    $this->get('/halaman/_header')->assertNotFound();
});

it('deletes extra pages', function (): void {
    $page = app(CreatePage::class)->handle('Lookbook', 'lookbook', null);

    Livewire::test(Index::class)->call('delete', $page->id)->assertHasNoErrors();

    expect(Page::query()->whereKey($page->id)->exists())->toBeFalse();
});

it('is only for admins', function (): void {
    $this->actingAs(User::factory()->create())->get(route('admin.pages.index'))->assertForbidden();
});
