<?php

declare(strict_types=1);

use App\Actions\Admin\Campaigns\CompleteCampaignIfFinished;
use App\Actions\Admin\Campaigns\StartCampaign;
use App\Actions\Newsletter\UnsubscribeSubscriber;
use App\Enums\CampaignStatus;
use App\Enums\RecipientStatus;
use App\Jobs\PrepareCampaignRecipients;
use App\Jobs\SendCampaignBatch;
use App\Livewire\Admin\Campaigns\Form as CampaignForm;
use App\Mail\CampaignMail;
use App\Models\CampaignRecipient;
use App\Models\EmailCampaign;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->admin = User::factory()->admin()->create(['email' => 'admin@neoskara.test']);
});

it('creates a draft campaign with featured products and a live preview', function (): void {
    $product = catalogProduct(['name' => 'Kaos Momohana'], [['M', 'hitam', 175000, 3]]);

    $component = Livewire::actingAs($this->admin)->test(CampaignForm::class)
        ->set('name', 'Drop Januari')
        ->set('subject', 'Drop baru: Momohana')
        ->set('heading', 'Momohana sudah datang')
        ->set('body', "Paragraf satu.\n\nParagraf dua.")
        ->call('addProduct', $product->id)
        ->assertSet('productIds', [$product->id]);

    expect($component->viewData('previewHtml'))
        ->toContain('Momohana sudah datang')
        ->toContain('Kaos Momohana')
        ->toContain('Rp175.000');

    $component->call('save')->assertHasNoErrors();

    $campaign = EmailCampaign::query()->sole();
    expect($campaign->status)->toBe(CampaignStatus::Draft)
        ->and($campaign->product_ids)->toBe([$product->id])
        ->and($campaign->created_by)->toBe($this->admin->id);
});

it('rejects unsafe button links', function (string $url): void {
    Livewire::actingAs($this->admin)->test(CampaignForm::class)
        ->set('name', 'X')->set('subject', 'X')->set('heading', 'X')->set('body', 'X')
        ->set('buttonText', 'Klik')
        ->set('buttonUrl', $url)
        ->call('save')
        ->assertHasErrors(['buttonUrl']);
})->with(['javascript:alert(1)', '//jahat.test', '#anchor', 'data:text/html,hi']);

it('sends a test email marked [TES] to the given address only', function (): void {
    Mail::fake();
    Subscriber::factory()->count(2)->create();
    $campaign = EmailCampaign::factory()->create();

    Livewire::actingAs($this->admin)->test(CampaignForm::class, ['campaign' => $campaign])
        ->set('testEmail', 'tes@contoh.test')
        ->call('sendTest')
        ->assertHasNoErrors();

    Mail::assertSent(CampaignMail::class, 1);
    Mail::assertSent(CampaignMail::class, fn (CampaignMail $mail): bool => $mail->hasTo('tes@contoh.test')
        && $mail->envelope()->subject === '[TES] '.$campaign->subject);
    expect($campaign->fresh()->status)->toBe(CampaignStatus::Draft);
});

it('requires the confirmation checkbox before sending', function (): void {
    Mail::fake();
    Subscriber::factory()->create();
    $campaign = EmailCampaign::factory()->create();

    Livewire::actingAs($this->admin)->test(CampaignForm::class, ['campaign' => $campaign])
        ->call('askSend')
        ->assertSet('confirmingSend', true)
        ->call('send')
        ->assertHasErrors(['sendConfirmed']);

    expect($campaign->fresh()->status)->toBe(CampaignStatus::Draft);
    Mail::assertNothingSent();
});

it('sends only to subscribed addresses, with a signed unsubscribe link and headers', function (): void {
    Mail::fake();
    $first = Subscriber::factory()->create(['email' => 'satu@contoh.test']);
    $second = Subscriber::factory()->create(['email' => 'dua@contoh.test']);
    Subscriber::factory()->pending()->create(['email' => 'tunggu@contoh.test']);
    Subscriber::factory()->unsubscribed()->create(['email' => 'berhenti@contoh.test']);
    $campaign = EmailCampaign::factory()->create();

    Livewire::actingAs($this->admin)->test(CampaignForm::class, ['campaign' => $campaign])
        ->call('askSend')
        ->set('sendConfirmed', true)
        ->call('send')
        ->assertHasNoErrors();

    Mail::assertSent(CampaignMail::class, 2);
    Mail::assertSent(CampaignMail::class, fn (CampaignMail $mail): bool => $mail->hasTo('satu@contoh.test'));
    Mail::assertSent(CampaignMail::class, fn (CampaignMail $mail): bool => $mail->hasTo('dua@contoh.test'));
    Mail::assertNotSent(CampaignMail::class, fn (CampaignMail $mail): bool => $mail->hasTo('tunggu@contoh.test') || $mail->hasTo('berhenti@contoh.test'));

    Mail::assertSent(CampaignMail::class, function (CampaignMail $mail) use ($first): bool {
        if (! $mail->hasTo('satu@contoh.test')) {
            return false;
        }
        $headers = $mail->headers()->text;

        return $headers['List-Unsubscribe'] === '<'.$first->unsubscribeUrl().'>'
            && $headers['List-Unsubscribe-Post'] === 'List-Unsubscribe=One-Click'
            && str_contains($mail->render(), e($first->unsubscribeUrl()));
    });

    $campaign->refresh();
    expect($campaign->status)->toBe(CampaignStatus::Sent)
        ->and($campaign->recipients_count)->toBe(2)
        ->and($campaign->sent_count)->toBe(2)
        ->and($campaign->failed_count)->toBe(0)
        ->and($campaign->finished_at)->not->toBeNull()
        ->and(CampaignRecipient::query()->where('status', RecipientStatus::Sent->value)->count())->toBe(2)
        ->and(CampaignRecipient::query()->pluck('subscriber_id')->sort()->values()->all())->toBe([$first->id, $second->id]);
});

it('never sends twice when jobs run again', function (): void {
    Mail::fake();
    Subscriber::factory()->count(3)->create();
    $campaign = EmailCampaign::factory()->create();

    app(StartCampaign::class)->handle($campaign);
    Mail::assertSent(CampaignMail::class, 3);

    // Paksa kampanye kembali "sending" lalu ulangi semua job: penerima lama tidak diduplikasi/dikirim ulang.
    $campaign->forceFill(['status' => CampaignStatus::Sending])->save();
    (new PrepareCampaignRecipients($campaign->id))->handle(app(CompleteCampaignIfFinished::class));
    $ids = CampaignRecipient::query()->pluck('id')->all();
    (new SendCampaignBatch($campaign->id, $ids))->handle(app(CompleteCampaignIfFinished::class));

    Mail::assertSent(CampaignMail::class, 3);
    expect(CampaignRecipient::query()->count())->toBe(3)
        ->and($campaign->fresh()->sent_count)->toBe(3);
});

it('skips people who unsubscribe after the campaign started', function (): void {
    Mail::fake();
    $staying = Subscriber::factory()->create();
    $leaving = Subscriber::factory()->create();
    $campaign = EmailCampaign::factory()->create();
    $campaign->forceFill(['status' => CampaignStatus::Sending, 'started_at' => now(), 'prepared_at' => now()])->save();

    CampaignRecipient::query()->insert([
        ['email_campaign_id' => $campaign->id, 'subscriber_id' => $staying->id, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()],
        ['email_campaign_id' => $campaign->id, 'subscriber_id' => $leaving->id, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()],
    ]);
    app(UnsubscribeSubscriber::class)->handle($leaving);

    (new SendCampaignBatch($campaign->id, CampaignRecipient::query()->pluck('id')->all()))->handle(app(CompleteCampaignIfFinished::class));

    Mail::assertSent(CampaignMail::class, 1);
    Mail::assertSent(CampaignMail::class, fn (CampaignMail $mail): bool => $mail->hasTo($staying->email));
    expect(CampaignRecipient::query()->where('subscriber_id', $leaving->id)->first()?->status)->toBe(RecipientStatus::Skipped)
        ->and($campaign->fresh()->status)->toBe(CampaignStatus::Sent);
});

it('records failed sends without retrying them', function (): void {
    $subscriber = Subscriber::factory()->create();
    $campaign = EmailCampaign::factory()->create();
    Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('SMTP mati'));

    app(StartCampaign::class)->handle($campaign);

    $campaign->refresh();
    expect($campaign->status)->toBe(CampaignStatus::Sent)
        ->and($campaign->failed_count)->toBe(1)
        ->and($campaign->sent_count)->toBe(0)
        ->and(CampaignRecipient::query()->where('subscriber_id', $subscriber->id)->value('error'))->toBe('SMTP mati');
});

it('schedules a campaign in WITA and starts it from the scheduler once due', function (): void {
    Mail::fake();
    $this->travelTo(now()->setTimezone('Asia/Makassar')->setDate(2027, 1, 10)->setTime(9, 0));
    Subscriber::factory()->create();
    $campaign = EmailCampaign::factory()->create();

    Livewire::actingAs($this->admin)->test(CampaignForm::class, ['campaign' => $campaign])
        ->set('scheduleAt', '2027-01-10T19:30')
        ->call('askSend')
        ->set('sendConfirmed', true)
        ->call('send')
        ->assertHasNoErrors();

    $campaign->refresh();
    expect($campaign->status)->toBe(CampaignStatus::Scheduled)
        ->and($campaign->scheduled_at->format('Y-m-d H:i'))->toBe('2027-01-10 19:30')
        ->and($campaign->scheduled_at->timezone->getName())->toBe('Asia/Makassar');

    $this->artisan('neoskara:send-scheduled-campaigns')->assertSuccessful();
    Mail::assertNothingSent();

    $this->travelTo($campaign->scheduled_at->copy()->addMinute());
    $this->artisan('neoskara:send-scheduled-campaigns')->assertSuccessful();

    Mail::assertSent(CampaignMail::class, 1);
    expect($campaign->fresh()->status)->toBe(CampaignStatus::Sent);
});

it('rejects a schedule in the past', function (): void {
    $campaign = EmailCampaign::factory()->create();

    Livewire::actingAs($this->admin)->test(CampaignForm::class, ['campaign' => $campaign])
        ->set('scheduleAt', now()->subHour()->format('Y-m-d\TH:i'))
        ->call('askSend')
        ->assertHasErrors(['scheduleAt']);
});

it('cancels a schedule back to draft', function (): void {
    $campaign = EmailCampaign::factory()->create();
    app(StartCampaign::class)->handle($campaign, now()->addDay());

    Livewire::actingAs($this->admin)->test(CampaignForm::class, ['campaign' => $campaign->fresh()])
        ->call('cancelSchedule');

    expect($campaign->fresh()->status)->toBe(CampaignStatus::Draft)
        ->and($campaign->fresh()->scheduled_at)->toBeNull();
});

it('locks sent campaigns against edits and deletion', function (): void {
    Mail::fake();
    $campaign = EmailCampaign::factory()->create(['subject' => 'Asli']);
    app(StartCampaign::class)->handle($campaign);

    Livewire::actingAs($this->admin)->test(CampaignForm::class, ['campaign' => $campaign->fresh()])
        ->set('subject', 'Diubah')
        ->call('save')
        ->call('delete')
        ->assertForbidden();

    expect($campaign->fresh()->subject)->toBe('Asli')
        ->and(EmailCampaign::query()->count())->toBe(1);
});

it('only allows forward status transitions', function (): void {
    expect(CampaignStatus::Draft->canTransitionTo(CampaignStatus::Sending))->toBeTrue()
        ->and(CampaignStatus::Scheduled->canTransitionTo(CampaignStatus::Draft))->toBeTrue()
        ->and(CampaignStatus::Sending->canTransitionTo(CampaignStatus::Draft))->toBeFalse()
        ->and(CampaignStatus::Sent->canTransitionTo(CampaignStatus::Sending))->toBeFalse();

    $campaign = EmailCampaign::factory()->create();
    $campaign->forceFill(['status' => CampaignStatus::Sent])->save();

    expect(fn () => app(StartCampaign::class)->handle($campaign))->toThrow(LogicException::class);
});

it('marks stuck recipients as failed and finishes the campaign', function (): void {
    $subscriber = Subscriber::factory()->create();
    $campaign = EmailCampaign::factory()->create();
    $campaign->forceFill(['status' => CampaignStatus::Sending, 'started_at' => now()->subHour(), 'prepared_at' => now()->subHour(), 'recipients_count' => 1])->save();
    $recipient = CampaignRecipient::query()->create(['email_campaign_id' => $campaign->id, 'subscriber_id' => $subscriber->id, 'status' => RecipientStatus::Sending]);
    $recipient->forceFill(['updated_at' => now()->subHour()])->saveQuietly();

    $this->artisan('neoskara:send-scheduled-campaigns')->assertSuccessful();

    expect($recipient->fresh()->status)->toBe(RecipientStatus::Failed)
        ->and($campaign->fresh()->status)->toBe(CampaignStatus::Sent)
        ->and($campaign->fresh()->failed_count)->toBe(1);
});

it('does not finish a campaign before its recipient list is prepared', function (): void {
    Mail::fake();
    Subscriber::factory()->create();
    $campaign = EmailCampaign::factory()->create();
    $campaign->forceFill(['status' => CampaignStatus::Sending, 'started_at' => now()])->save();

    // Scheduler jalan sebelum job penyusun penerima sempat jalan (urutan cron di hosting).
    $this->artisan('neoskara:send-scheduled-campaigns')->assertSuccessful();
    expect($campaign->fresh()->status)->toBe(CampaignStatus::Sending);

    (new PrepareCampaignRecipients($campaign->id))->handle(app(CompleteCampaignIfFinished::class));

    Mail::assertSent(CampaignMail::class, 1);
    expect($campaign->fresh()->status)->toBe(CampaignStatus::Sent);
});

it('re-runs the recipient preparation when it never finished', function (): void {
    Mail::fake();
    Subscriber::factory()->create();
    $campaign = EmailCampaign::factory()->create();
    $campaign->forceFill(['status' => CampaignStatus::Sending, 'started_at' => now()->subHour()])->save();

    $this->artisan('neoskara:send-scheduled-campaigns')->assertSuccessful();

    Mail::assertSent(CampaignMail::class, 1);
    expect($campaign->fresh()->status)->toBe(CampaignStatus::Sent);
});
