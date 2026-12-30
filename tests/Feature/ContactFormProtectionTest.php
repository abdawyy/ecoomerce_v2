<?php

namespace Tests\Feature;

use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class ContactFormProtectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        RateLimiter::clear('contact-mail');
        $this->mailTransport()->flush();
    }

    public function test_normal_message_is_saved_and_both_emails_are_sent(): void
    {
        $this->enableCaptcha();

        $this->from(route('contact.show'))
            ->post(route('contact.send'), $this->validPayload([
                'g-recaptcha-response' => 'valid-token',
            ]))
            ->assertRedirect(route('contact.show'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('messages', [
            'email' => 'customer@example.com',
            'message' => 'I would like to ask about a jacket size.',
        ]);

        $recipients = $this->sentRecipients();
        $this->assertCount(2, $recipients);
        $this->assertContains(config('hayah.admin_email'), $recipients);
        $this->assertContains('customer@example.com', $recipients);
    }

    public function test_missing_recaptcha_token_is_rejected(): void
    {
        $this->enableCaptcha();

        $this->from(route('contact.show'))
            ->post(route('contact.send'), $this->validPayload())
            ->assertRedirect(route('contact.show'))
            ->assertSessionHasErrors('g-recaptcha-response');

        $this->assertSame(0, Message::query()->count());
        $this->assertCount(0, $this->sentRecipients());
        Http::assertNothingSent();
    }

    public function test_invalid_phone_number_is_rejected(): void
    {
        $this->from(route('contact.show'))
            ->post(route('contact.send'), $this->validPayload([
                'phone' => '14333108',
            ]))
            ->assertRedirect(route('contact.show'))
            ->assertSessionHasErrors('phone');

        $this->get(route('contact.show'))
            ->assertOk()
            ->assertSee('name="phone"', false)
            ->assertSee('is-invalid', false)
            ->assertSee('text-danger small', false)
            ->assertSee(__('web.contact_phone_invalid'))
            ->assertDontSee('contact-errors', false)
            ->assertDontSee('toastr.error', false);

        $this->assertSame(0, Message::query()->count());
    }

    public function test_phone_number_with_country_code_is_accepted(): void
    {
        $this->from(route('contact.show'))
            ->post(route('contact.send'), $this->validPayload([
                'phone' => '+20 10 1234 5678',
            ]))
            ->assertRedirect(route('contact.show'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('messages', [
            'email' => 'customer@example.com',
            'phone' => '01012345678',
        ]);
    }

    public function test_filled_hidden_field_is_rejected(): void
    {
        $this->from(route('contact.show'))
            ->post(route('contact.send'), $this->validPayload([
                'hp_token' => 'https://spam.example',
            ]))
            ->assertRedirect(route('contact.show'))
            ->assertSessionHasErrors('hp_token');

        $this->assertSame(0, Message::query()->count());
        $this->assertCount(0, $this->sentRecipients());
    }

    public function test_spam_message_with_several_links_is_rejected(): void
    {
        $this->from(route('contact.show'))
            ->post(route('contact.send'), $this->validPayload([
                'message' => 'See https://spam.example/one and https://spam.example/two',
            ]))
            ->assertRedirect(route('contact.show'))
            ->assertSessionHasErrors('message');

        $this->assertSame(0, Message::query()->count());
        $this->assertCount(0, $this->sentRecipients());
    }

    public function test_failed_attempts_do_not_block_the_form(): void
    {
        $this->enableCaptcha();

        for ($i = 1; $i <= 4; $i++) {
            $this->from(route('contact.show'))
                ->post(route('contact.send'), $this->validPayload())
                ->assertRedirect(route('contact.show'))
                ->assertSessionHasErrors('g-recaptcha-response');
        }

        $this->assertSame(0, Message::query()->count());
    }

    public function test_fourth_request_from_the_same_ip_within_ten_minutes_is_blocked(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            $this->post(route('contact.send'), $this->validPayload([
                'email' => "customer{$i}@example.com",
            ]))->assertRedirect();
        }

        $this->from(route('contact.show'))
            ->post(route('contact.send'), $this->validPayload([
                'email' => 'customer4@example.com',
            ]))
            ->assertRedirect(route('contact.show'))
            ->assertSessionHasErrors('message');

        $this->assertSame(3, Message::query()->count());
    }

    public function test_second_automatic_reply_to_the_same_email_within_an_hour_is_not_sent(): void
    {
        $this->post(route('contact.send'), $this->validPayload())->assertRedirect();
        $this->post(route('contact.send'), $this->validPayload([
            'message' => 'Following up on my earlier question.',
        ]))->assertRedirect();

        $this->assertSame(2, Message::query()->count());

        $recipients = $this->sentRecipients();
        $this->assertSame(2, count(array_keys($recipients, config('hayah.admin_email'), true)));
        $this->assertSame(1, count(array_keys($recipients, 'customer@example.com', true)));
    }

    protected function enableCaptcha(): void
    {
        config([
            'services.recaptcha.site_key' => 'test-site-key',
            'services.recaptcha.secret_key' => 'test-secret-key',
        ]);

        Http::fake([
            'https://www.google.com/recaptcha/api/siteverify' => Http::response(['success' => true]),
        ]);
    }

    protected function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Mona Ali',
            'email' => 'customer@example.com',
            'phone' => '01000000000',
            'message' => 'I would like to ask about a jacket size.',
        ], $overrides);
    }

    protected function mailTransport(): ArrayTransport
    {
        $transport = Mail::mailer()->getSymfonyTransport();
        $this->assertInstanceOf(ArrayTransport::class, $transport);

        return $transport;
    }

    protected function sentRecipients(): array
    {
        return $this->mailTransport()->messages()->map(function ($sent) {
            $message = $sent->getOriginalMessage();

            return collect($message->getTo())->map->getAddress()->all();
        })->flatten()->all();
    }
}
