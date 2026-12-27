<?php

declare(strict_types=1);

use App\Actions\Admin\Subscribers\ExportSubscribersCsv;
use App\Enums\SubscriberSource;
use App\Enums\SubscriberStatus;
use App\Livewire\Admin\Campaigns\Form as CampaignForm;
use App\Livewire\Admin\Campaigns\Index as CampaignIndex;
use App\Livewire\Admin\Customers\Index as CustomerIndex;
use App\Livewire\Admin\Subscribers\Index as SubscriberIndex;
use App\Mail\NewsletterConfirmationMail;
use App\Models\EmailCampaign;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

dataset('email admin pages', [
    'pelanggan' => fn (): string => route('admin.customers.index'),
    'detail pelanggan' => fn (): string => route('admin.customers.show', User::factory()->create()->id),
    'daftar email' => fn (): string => route('admin.subscribers.index'),
    'ekspor csv' => fn (): string => route('admin.subscribers.export'),
    'kampanye' => fn (): string => route('admin.campaigns.index'),
    'kampanye baru' => fn (): string => route('admin.campaigns.create'),
    'ubah kampanye' => fn (): string => route('admin.campaigns.edit', EmailCampaign::factory()->create()->id),
]);

it('redirects guests to the admin login', function (string $url): void {
    $this->get($url)->assertRedirect(route('admin.login'));
})->with('email admin pages');

it('forbids customers', function (string $url): void {
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
})->with('email admin pages');

it('lets admins open every page', function (string $url): void {
    $this->actingAs(User::factory()->admin()->create())->get($url)->assertOk();
})->with('email admin pages');

it('forbids non-admins from running the components directly', function (string $component): void {
    Livewire::actingAs(User::factory()->create())->test($component)->assertForbidden();
})->with([CustomerIndex::class, SubscriberIndex::class, CampaignIndex::class, CampaignForm::class]);

it('lists customers with search and filters, without admin accounts', function (): void {
    $admin = User::factory()->admin()->create(['name' => 'Admin Toko']);
    User::factory()->create(['name' => 'Budi Verif', 'email' => 'budi@contoh.test']);
    User::factory()->unverified()->create(['name' => 'Cici Belum', 'email' => 'cici@contoh.test']);

    Livewire::actingAs($admin)->test(CustomerIndex::class)
        ->assertSee('Budi Verif')
        ->assertSee('Cici Belum')
        ->assertDontSee('Admin Toko')
        ->set('verified', 'unverified')
        ->assertDontSee('Budi Verif')
        ->assertSee('Cici Belum')
        ->set('verified', '')
        ->set('search', 'budi@')
        ->assertSee('Budi Verif')
        ->assertDontSee('Cici Belum');
});

it('shows customer details but not admin accounts', function (): void {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create(['email' => 'budi@contoh.test']);

    $this->actingAs($admin)->get(route('admin.customers.show', $customer->id))->assertOk()->assertSee('budi@contoh.test');
    $this->actingAs($admin)->get(route('admin.customers.show', $admin->id))->assertForbidden();
});

it('filters subscribers by status and unsubscribes manually', function (): void {
    $admin = User::factory()->admin()->create();
    $active = Subscriber::factory()->create(['email' => 'aktif@contoh.test']);
    Subscriber::factory()->pending()->create(['email' => 'tunggu@contoh.test']);

    $component = Livewire::actingAs($admin)->test(SubscriberIndex::class)
        ->assertSee('aktif@contoh.test')
        ->assertSee('tunggu@contoh.test')
        ->set('status', 'pending')
        ->assertDontSee('aktif@contoh.test')
        ->assertSee('tunggu@contoh.test');

    $component->call('unsubscribe', $active->id);
    expect($active->fresh()->status)->toBe(SubscriberStatus::Unsubscribed);
});

it('adds an address as pending and asks the owner to confirm', function (): void {
    Mail::fake();

    Livewire::actingAs(User::factory()->admin()->create())->test(SubscriberIndex::class)
        ->set('newEmail', 'Toko@Contoh.test')
        ->set('newName', 'Teman Toko')
        ->call('add')
        ->assertHasNoErrors();

    $subscriber = Subscriber::query()->sole();
    expect($subscriber->status)->toBe(SubscriberStatus::Pending)
        ->and($subscriber->source)->toBe(SubscriberSource::Admin)
        ->and($subscriber->email)->toBe('toko@contoh.test');
    Mail::assertQueued(NewsletterConfirmationMail::class);
});

it('exports the filtered list as CSV with formula injection escaped', function (): void {
    Subscriber::factory()->create(['email' => 'aman@contoh.test', 'name' => '=HYPERLINK("http://jahat")']);
    Subscriber::factory()->create(['email' => 'plus@contoh.test', 'name' => '+62 812']);
    Subscriber::factory()->create(['email' => 'at@contoh.test', 'name' => '@SUM(A1)']);
    Subscriber::factory()->create(['email' => 'minus@contoh.test', 'name' => '-1+1']);
    Subscriber::factory()->unsubscribed()->create(['email' => 'berhenti@contoh.test']);

    $response = $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.subscribers.export', ['status' => 'subscribed']));

    $response->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    $csv = $response->streamedContent();

    expect($csv)->toContain('aman@contoh.test')
        ->toContain("\"'=HYPERLINK(\"\"http://jahat\"\")\"")
        ->toContain("'+62 812")
        ->toContain("'@SUM(A1)")
        ->toContain("'-1+1")
        ->not->toContain('berhenti@contoh.test');
});

it('escapes every dangerous leading character', function (string $value, string $expected): void {
    expect(ExportSubscribersCsv::safeCell($value))->toBe($expected);
})->with([
    ['=1+1', "'=1+1"],
    ['+1', "'+1"],
    ['-1', "'-1"],
    ['@a', "'@a"],
    ["\tx", "'\tx"],
    ['biasa', 'biasa'],
    ['', ''],
]);
