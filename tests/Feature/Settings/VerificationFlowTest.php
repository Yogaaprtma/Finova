<?php

namespace Tests\Feature\Settings;

use App\Jobs\ProcessWhatsAppMessage;
use App\Models\User;
use App\Models\WebhookEvent;
use App\Services\Ai\AiParserService;
use App\Services\Messaging\Contracts\MessagingProviderInterface;
use App\Services\Messaging\DTOs\IncomingMessage;
use App\Services\Messaging\DTOs\SendResult;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class VerificationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_model_enforces_email_verification_and_sends_indonesian_mail(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create([
            'name' => 'Yoga Pratama',
        ]);

        $this->assertInstanceOf(MustVerifyEmail::class, $user);

        // Unverified user visiting dashboard is redirected to /email/verify
        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('verification.notice'));

        // Unverified user can still open /settings/profile to trigger verification
        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk();

        // Resend verification email
        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertRedirect();

        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notification) use ($user) {
            $mail = $notification->toMail($user);

            return str_contains((string) $mail->subject, 'Verifikasi Alamat Email — Finova')
                && $mail->actionText === 'Verifikasi Alamat Email';
        });
    }

    public function test_saving_new_whatsapp_number_requires_otp_verification_while_unchanged_preserves_verified(): void
    {
        $user = User::factory()->create([
            'whatsapp_number' => null,
            'whatsapp_verified' => false,
        ]);

        // Saving a brand-new number marks whatsapp_verified = false (must verify OTP)
        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'whatsapp_number' => '082110778946',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $user->refresh();
        $this->assertSame('6282110778946', $user->whatsapp_number);
        $this->assertFalse($user->whatsapp_verified);

        // Once verified, updating other profile fields without changing number keeps whatsapp_verified = true
        $user->update(['whatsapp_verified' => true]);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Nama Baru',
                'email' => $user->email,
                'whatsapp_number' => '082110778946',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue($user->fresh()->whatsapp_verified);

        // Changing to a DIFFERENT number resets whatsapp_verified = false
        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Nama Baru',
                'email' => $user->email,
                'whatsapp_number' => '081299998888',
            ])
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('6281299998888', $user->whatsapp_number);
        $this->assertFalse($user->whatsapp_verified);
    }

    public function test_whatsapp_otp_can_be_sent_rejected_on_wrong_code_and_verified_on_valid_code(): void
    {
        $sentMessages = [];
        $fakeProvider = new class($sentMessages) implements MessagingProviderInterface
        {
            /** @var array<int, array{to: string, message: string}> */
            public array $sent;

            public function __construct(array &$ref)
            {
                $this->sent = &$ref;
            }

            public function getIdentifier(): string
            {
                return 'fake';
            }

            public function sendMessage(string $phoneNumber, string $message): SendResult
            {
                $this->sent[] = ['to' => $phoneNumber, 'message' => $message];

                return new SendResult(true, 'real-msg-123', 'fake');
            }

            public function sendWithButtons(string $phoneNumber, string $message, array $buttons): SendResult
            {
                return $this->sendMessage($phoneNumber, $message);
            }

            public function verifyWebhook(Request $request): bool
            {
                return true;
            }

            public function parseWebhook(Request $request): IncomingMessage
            {
                return new IncomingMessage('1', '6282110778946', '', now()->toISOString(), 'fake');
            }
        };

        $this->app->instance(MessagingProviderInterface::class, $fakeProvider);

        $user = User::factory()->create([
            'whatsapp_number' => '6282110778946',
            'whatsapp_verified' => false,
        ]);

        // 1. Send OTP
        $this->actingAs($user)
            ->post(route('profile.whatsapp.send-otp'))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'whatsapp-otp-sent');

        $this->assertCount(1, $sentMessages);
        $this->assertSame('6282110778946', $sentMessages[0]['to']);
        $this->assertMatchesRegularExpression('/\*(\d{6})\*/', $sentMessages[0]['message']);

        preg_match('/\*(\d{6})\*/', $sentMessages[0]['message'], $matches);
        $realOtp = $matches[1];
        $wrongOtp = $realOtp === '000000' ? '111111' : '000000';

        // 2. Wrong OTP must fail cleanly
        $this->actingAs($user)
            ->post(route('profile.whatsapp.verify-otp'), ['otp_code' => $wrongOtp])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('otp_code');

        $this->assertFalse($user->fresh()->whatsapp_verified);

        // 3. Valid OTP marks user verified
        $this->actingAs($user)
            ->post(route('profile.whatsapp.verify-otp'), ['otp_code' => $realOtp])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'whatsapp-verified');

        $this->assertTrue($user->fresh()->whatsapp_verified);
    }

    public function test_unverified_whatsapp_user_is_blocked_from_creating_bot_transactions(): void
    {
        $user = User::factory()->create([
            'whatsapp_number' => '628111222333',
            'whatsapp_verified' => false,
        ]);

        $sent = [];
        $fakeProvider = new class($sent) implements MessagingProviderInterface
        {
            /** @var array<int, array{to: string, message: string}> */
            public array $sent;

            public function __construct(array &$ref)
            {
                $this->sent = &$ref;
            }

            public function getIdentifier(): string
            {
                return 'fake';
            }

            public function sendMessage(string $phoneNumber, string $message): SendResult
            {
                $this->sent[] = ['to' => $phoneNumber, 'message' => $message];

                return new SendResult(true, 'id-1', 'fake');
            }

            public function sendWithButtons(string $phoneNumber, string $message, array $buttons): SendResult
            {
                return $this->sendMessage($phoneNumber, $message);
            }

            public function verifyWebhook(Request $request): bool
            {
                return true;
            }

            public function parseWebhook(Request $request): IncomingMessage
            {
                return new IncomingMessage('1', '628111222333', 'beli kopi 20rb', now()->toISOString(), 'fake');
            }
        };

        $event = WebhookEvent::create([
            'provider' => 'fake',
            'event_id' => 'evt-unverified-wa',
            'event_type' => 'message',
            'payload' => [],
            'status' => 'received',
        ]);

        $job = new ProcessWhatsAppMessage(
            new IncomingMessage('evt-unverified-wa', '08111222333', 'beli kopi 20rb', now()->toISOString(), 'fake'),
            $event->id
        );
        $job->handle(app(AiParserService::class), $fakeProvider);

        $this->assertCount(1, $sent);
        $this->assertStringContainsString('belum diverifikasi', $sent[0]['message']);
        $this->assertDatabaseCount('transactions', 0);
    }
}
