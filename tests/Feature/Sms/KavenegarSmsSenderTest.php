<?php

use App\Enums\OtpPurpose;
use App\Service\Sms\KavenegarSmsSender;
use App\Service\Sms\LogSmsSender;
use App\Service\Sms\SmsException;
use App\Service\Sms\SmsSender;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

const KAVENEGAR_URL = 'https://api.kavenegar.com/v1/secret-key/verify/lookup.json';

beforeEach(function () {
    config([
        'services.sms.driver' => 'kavenegar',
        'services.sms.kavenegar' => ['api_key' => 'secret-key', 'templates' => ['login' => 'login-template', 'verify_phone' => null]],
    ]);
});

it('sends the code with the template of its purpose', function (string $phone, string $receptor) {
    Http::fake([KAVENEGAR_URL => Http::response(['return' => ['status' => 200], 'entries' => [[]]])]);

    app(SmsSender::class)->sendOtp($phone, '012345', OtpPurpose::Login);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST' && $request->data() === [
        'receptor' => $receptor, 'token' => '012345', 'template' => 'login-template', 'type' => 'sms',
    ]);
})->with([
    'iranian' => ['+989121234567', '09121234567'],
    'international' => ['+491701234567', '00491701234567'],
]);

it('reports the kavenegar status when it refuses a message', function (int $httpStatus) {
    Http::fake([KAVENEGAR_URL => Http::response(['return' => ['status' => 424]], $httpStatus)]);

    app(SmsSender::class)->sendOtp('+989121234567', '012345', OtpPurpose::Login);
})->with([200, 424])->throws(SmsException::class, 'status 424');

it('keeps the api key and the code out of the error when kavenegar is unreachable', function () {
    Http::fake([KAVENEGAR_URL => Http::failedConnection('Could not connect to '.KAVENEGAR_URL)]);

    try {
        app(SmsSender::class)->sendOtp('+989121234567', '012345', OtpPurpose::Login);
        $this->fail('No exception was thrown.');
    } catch (SmsException $exception) {
        expect($exception->getMessage())->not->toContain('secret-key')->not->toContain('012345')
            ->and($exception->getPrevious())->toBeNull();
    }
});

it('needs a template and an api key', function () {
    expect(fn () => app(SmsSender::class)->sendOtp('+989121234567', '012345', OtpPurpose::VerifyPhone))->toThrow(SmsException::class)
        ->and(fn () => (new KavenegarSmsSender(null, ['login' => 'x']))->sendOtp('+989121234567', '012345', OtpPurpose::Login))->toThrow(SmsException::class);
});

it('refuses to write codes to the log in production', function () {
    $this->app['env'] = 'production';

    (new LogSmsSender)->sendOtp('+989121234567', '012345', OtpPurpose::Login);
})->throws(SmsException::class);
