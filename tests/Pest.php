<?php

use App\Enums\OtpPurpose;
use App\Service\Sms\SmsSender;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(LazilyRefreshDatabase::class)
    ->beforeEach(function () {
        $this->withoutVite();
        Http::preventStrayRequests();
    })
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Replace the SMS provider and keep the sent codes.
 */
function fakeSms(): object
{
    $sender = new class implements SmsSender
    {
        /** @var list<array{phone: string, code: string, purpose: OtpPurpose}> */
        public array $sent = [];

        public function sendOtp(string $phone, string $code, OtpPurpose $purpose): void
        {
            $this->sent[] = ['phone' => $phone, 'code' => $code, 'purpose' => $purpose];
        }

        public function lastCode(): string
        {
            return end($this->sent)['code'];
        }
    };

    app()->instance(SmsSender::class, $sender);

    return $sender;
}

function fakeRecaptcha(bool $success = true): void
{
    config(['services.recaptcha.secret_key' => 'test-secret']);

    Http::fake(['www.google.com/recaptcha/api/siteverify' => Http::response(['success' => $success])]);
}
