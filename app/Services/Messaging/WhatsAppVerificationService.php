<?php

namespace App\Services\Messaging;

use App\Models\User;
use App\Services\Messaging\Contracts\MessagingProviderInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class WhatsAppVerificationService
{
    public const OTP_TTL_SECONDS = 300; // 5 minutes

    public const MAX_ATTEMPTS = 5;

    public function __construct(
        private MessagingProviderInterface $provider,
    ) {}

    /**
     * Generate, cache (hashed), and send a 6-digit WhatsApp OTP to the user's saved number.
     *
     * @return array{sent: bool, mock: bool, expires_in_seconds: int, error: ?string}
     */
    public function sendOtp(User $user): array
    {
        if (empty($user->whatsapp_number)) {
            return [
                'sent' => false,
                'mock' => false,
                'expires_in_seconds' => 0,
                'error' => 'Simpan nomor WhatsApp Anda terlebih dahulu sebelum meminta kode OTP.',
            ];
        }

        $normalizedPhone = PhoneNumberNormalizer::normalize($user->whatsapp_number);
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Cache::put($this->cacheKey($user->id), [
            'phone' => $normalizedPhone,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addSeconds(self::OTP_TTL_SECONDS)->toIso8601String(),
        ], now()->addSeconds(self::OTP_TTL_SECONDS));

        $message = "🔐 *Kode Verifikasi Finova*\n\n"
            ."Kode OTP WhatsApp Anda: *{$code}*\n"
            ."Berlaku selama 5 menit.\n\n"
            .'Jangan bagikan kode ini kepada siapa pun.';

        $result = $this->provider->sendMessage($normalizedPhone, $message);

        if (! $result->success) {
            Cache::forget($this->cacheKey($user->id));

            return [
                'sent' => false,
                'mock' => false,
                'expires_in_seconds' => 0,
                'error' => $result->error ?: 'Gagal mengirim kode OTP ke WhatsApp. Silakan coba lagi.',
            ];
        }

        $isMock = is_string($result->messageId) && str_starts_with($result->messageId, 'mock-');

        return [
            'sent' => true,
            'mock' => $isMock,
            'expires_in_seconds' => self::OTP_TTL_SECONDS,
            'error' => null,
        ];
    }

    /**
     * Verify a 6-digit OTP code submitted by the user.
     *
     * @return array{verified: bool, message: string}
     */
    public function verifyOtp(User $user, string $code): array
    {
        if (empty($user->whatsapp_number)) {
            return [
                'verified' => false,
                'message' => 'Nomor WhatsApp belum tersimpan pada akun Anda.',
            ];
        }

        $key = $this->cacheKey($user->id);
        $payload = Cache::get($key);

        if (! is_array($payload)) {
            return [
                'verified' => false,
                'message' => 'Kode OTP sudah kedaluwarsa atau belum dikirim. Silakan kirim ulang kode OTP.',
            ];
        }

        $normalizedPhone = PhoneNumberNormalizer::normalize($user->whatsapp_number);
        if (($payload['phone'] ?? null) !== $normalizedPhone) {
            Cache::forget($key);

            return [
                'verified' => false,
                'message' => 'Nomor WhatsApp telah berubah. Silakan kirim ulang kode OTP ke nomor baru.',
            ];
        }

        $attempts = (int) ($payload['attempts'] ?? 0);
        if ($attempts >= self::MAX_ATTEMPTS) {
            Cache::forget($key);

            return [
                'verified' => false,
                'message' => 'Terlalu banyak percobaan salah. Silakan kirim ulang kode OTP baru.',
            ];
        }

        if (! Hash::check(trim($code), (string) ($payload['code_hash'] ?? ''))) {
            $attempts++;

            if ($attempts >= self::MAX_ATTEMPTS) {
                Cache::forget($key);

                return [
                    'verified' => false,
                    'message' => 'Kode OTP salah dan batas percobaan tercapai. Silakan kirim ulang kode OTP baru.',
                ];
            }

            $payload['attempts'] = $attempts;
            $remainingSeconds = max(30, (int) now()->diffInSeconds($payload['expires_at'], false));
            Cache::put($key, $payload, now()->addSeconds($remainingSeconds));

            $left = self::MAX_ATTEMPTS - $attempts;

            return [
                'verified' => false,
                'message' => "Kode OTP tidak cocok. Sisa {$left} kali percobaan.",
            ];
        }

        Cache::forget($key);

        $user->whatsapp_number = $normalizedPhone;
        $user->whatsapp_verified = true;
        $user->save();

        return [
            'verified' => true,
            'message' => 'Nomor WhatsApp Anda berhasil diverifikasi dan terhubung ke Finova AI Bot.',
        ];
    }

    /**
     * Check whether the user currently has an active pending OTP in cache.
     */
    public function hasPendingOtp(User $user): bool
    {
        if (empty($user->whatsapp_number) || $user->whatsapp_verified) {
            return false;
        }

        $payload = Cache::get($this->cacheKey($user->id));

        return is_array($payload)
            && ($payload['phone'] ?? null) === PhoneNumberNormalizer::normalize($user->whatsapp_number);
    }

    /**
     * Clear any pending OTP for a user (e.g. when phone number changes or is removed).
     */
    public function clearOtp(int|string $userId): void
    {
        Cache::forget($this->cacheKey($userId));
    }

    private function cacheKey(int|string $userId): string
    {
        return "whatsapp_otp:{$userId}";
    }
}
