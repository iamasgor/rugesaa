<?php

use App\Contracts\SmsSender;
use App\Enums\SmsStatus;
use App\Exceptions\SmsException;
use App\Filament\Resources\SmsLogs\Pages\ListSmsLogs;
use App\Filament\Resources\SmsLogs\SmsLogResource;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\MemberProfile;
use App\Models\SmsLog;
use App\Models\User;
use App\Notifications\EventRegistrationConfirmed;
use App\Notifications\MemberLoginDetails;
use App\Services\Sms\ApiNetSmsSender;
use App\Services\Sms\LogSmsSender;
use App\Services\Sms\SmsMessenger;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    Http::preventStrayRequests();
});

function enableApiNetSms(): void
{
    config([
        'services.sms.enabled' => true,
        'services.sms.user_id' => 'rugesaa',
        'services.sms.user_password' => 'secret',
    ]);
}

test('SMS are not sent until the gateway is enabled with credentials', function () {
    expect(app(SmsSender::class))->toBeInstanceOf(LogSmsSender::class);

    enableApiNetSms();

    expect(app(SmsSender::class))->toBeInstanceOf(ApiNetSmsSender::class);
});

test('the gateway receives the normalised number, text and account details, and the SMS is logged', function () {
    enableApiNetSms();
    Http::fake(['sms.apinet.club/*' => Http::response('SUCCESS')]);

    app(SmsMessenger::class)->send('01712-345678', 'Hello', 'test');

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://sms.apinet.club/sendSms'
        && $request['sms_receiver'] === '8801712345678'
        && $request['sms_text'] === 'Hello'
        && $request['user_id'] === 'rugesaa'
        && $request['user_password'] === 'secret'
        && $request['route_id'] === 'RT_Mask'
        && $request['sms_sender'] === 'RUGESAA');

    $log = SmsLog::query()->sole();

    expect($log->status)->toBe(SmsStatus::Sent)
        ->and($log->mobile)->toBe('8801712345678')
        ->and($log->gateway)->toBe('apinet')
        ->and($log->response)->toBe('SUCCESS')
        ->and($log->sent_at)->not->toBeNull();
});

test('a gateway error is logged as failed and throws so the queued SMS is retried', function () {
    enableApiNetSms();
    Http::fake(['sms.apinet.club/*' => Http::response('error', 500)]);

    expect(fn () => app(SmsMessenger::class)->send('01712345678', 'Hello', 'test'))->toThrow(SmsException::class);

    expect(SmsLog::query()->sole())
        ->status->toBe(SmsStatus::Failed)
        ->response_code->toBe(500);
});

test('invalid numbers and a disabled gateway are logged as not sent', function () {
    Http::fake();

    app(SmsMessenger::class)->send('01712345678', 'Hello', 'test');

    enableApiNetSms();
    app(SmsMessenger::class)->send('12345', 'Hello', 'test');

    Http::assertNothingSent();

    expect(SmsLog::query()->pluck('status')->all())->toBe([SmsStatus::Skipped, SmsStatus::Skipped])
        ->and(SmsLog::query()->pluck('gateway')->all())->toBe(['log', 'apinet']);
});

test('login details are texted to the member and the password is masked in the log', function () {
    enableApiNetSms();
    Http::fake(['sms.apinet.club/*' => Http::response('SUCCESS')]);
    $user = User::factory()->create(['email' => null, 'member_no' => 'GM2012001']);
    MemberProfile::factory()->for($user)->create(['phone' => '01812345678']);

    $user->notify(new MemberLoginDetails('GM2012001', 'abcd1234'));

    Http::assertSent(fn (Request $request): bool => $request['sms_receiver'] === '8801812345678'
        && str_contains($request['sms_text'], 'GM2012001')
        && str_contains($request['sms_text'], 'abcd1234'));

    $log = SmsLog::query()->sole();

    expect($log->user_id)->toBe($user->id)
        ->and($log->recipient_name)->toBe($user->name)
        ->and($log->sms_type)->toBe('member_login_details')
        ->and($log->message)->toContain('GM2012001')
        ->and($log->message)->not->toContain('abcd1234');
});

test('login details are texted without repeating the sender name', function () {
    $user = User::factory()->create(['member_no' => 'GM2012001']);

    expect((new MemberLoginDetails('GM2012001', 'abcd1234'))->toSms($user))
        ->toStartWith('Your membership is active.')
        ->not->toContain('RUGESAA:');
});

test('a confirmed event registration is texted to the member', function () {
    enableApiNetSms();
    Http::fake(['sms.apinet.club/*' => Http::response('SUCCESS')]);
    $user = User::factory()->create();
    MemberProfile::factory()->for($user)->create(['phone' => '01812345678']);
    $event = Event::factory()->paid(memberFee: 3000, guestFee: 2000, maxGuests: 2)->create([
        'title' => 'Sample Reunion 2026',
        'starts_at' => '2027-01-15 10:00:00',
    ]);
    $registration = EventRegistration::factory()->for($event)->for($user)->create(['guests' => 1, 'amount' => 5000]);

    $user->notify(new EventRegistrationConfirmed($registration));

    Http::assertSent(fn (Request $request): bool => $request['sms_receiver'] === '8801812345678'
        && $request['sms_text'] === "You're registered for Sample Reunion 2026. Date: 15 Jan 2027. Guests: 1. Paid: BDT 5,000.");

    expect(SmsLog::query()->sole()->sms_type)->toBe('event_registration_confirmed');
});

test('the event registration text leaves out guests and payment when there are none', function () {
    $event = Event::factory()->create(['title' => 'Alumni Meetup', 'starts_at' => '2027-02-01 18:00:00']);
    $registration = EventRegistration::factory()->for($event)->create(['guests' => 0, 'amount' => 0]);

    expect((new EventRegistrationConfirmed($registration))->toSms($registration->user))
        ->toBe("You're registered for Alumni Meetup. Date: 1 Feb 2027.");
});

test('bangladeshi mobile numbers are normalised', function (string $input, ?string $expected) {
    expect(ApiNetSmsSender::normalizePhone($input))->toBe($expected);
})->with([
    ['01712345678', '8801712345678'],
    ['+880 1712-345678', '8801712345678'],
    ['008801712345678', '8801712345678'],
    ['01212345678', null],
    ['abc', null],
]);

test('admins see the SMS log and can open an entry in a modal', function () {
    $this->actingAs(User::factory()->admin()->create());
    $sent = SmsLog::factory()->create(['recipient_name' => 'Rahima Khatun', 'mobile' => '8801712345678']);
    $failed = SmsLog::factory()->failed()->create();

    Livewire::test(ListSmsLogs::class)
        ->assertCanSeeTableRecords([$sent, $failed])
        ->set('activeTab', SmsStatus::Failed->value)
        ->assertCanSeeTableRecords([$failed])
        ->assertCanNotSeeTableRecords([$sent]);

    Livewire::test(ListSmsLogs::class)
        ->mountTableAction('view', $sent)
        ->assertActionMounted(TestAction::make('view')->table($sent))
        ->assertMountedActionModalSee(['SMS to 8801712345678', 'Rahima Khatun']);

    expect(SmsLogResource::hasPage('view'))->toBeFalse();
});

test('admins can send a test SMS from the log page', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);
    enableApiNetSms();
    Http::fake(['sms.apinet.club/*' => Http::response('SUCCESS')]);

    Livewire::test(ListSmsLogs::class)
        ->callAction('sendTestSms', ['mobile' => '01712345678', 'message' => 'Test'])
        ->assertHasNoActionErrors()
        ->assertNotified('SMS sent');

    expect(SmsLog::query()->sole())
        ->sms_type->toBe('test')
        ->created_by->toBe($admin->id);
});

test('members cannot open the SMS log', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin/sms-logs')
        ->assertForbidden();
});
