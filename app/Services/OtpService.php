<?php

namespace App\Services;

use App\Models\User;
use App\Models\OtpCode;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OtpService
{
    public function __construct(private TwilioWhatsAppService $whatsAppService) {}

    public function generate(User $user): string
    {
        $otp = (string) rand(100000, 999999);

        DB::transaction(function () use ($user, $otp) {
            $user->otps()->delete();

            OtpCode::create([
                'user_id' => $user->id,
                'otp' => $otp,
                'expires_at' => Carbon::now()->addMinutes(5),
            ]);
        });

        try {
            $this->whatsAppService->sendOtp($user->mobile, $otp);
        } catch (\Throwable $e) {
            Log::error('Failed to send OTP via WhatsApp', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }

        return $otp;
    }

    public function verify(User $user, string $otp): bool
    {
        $record = $user->otps()
            ->where('otp', $otp)
            ->where('is_used', false)
            ->where('expires_at', '>', now())
            ->first();

        if (!$record) {
            return false;
        }

        $record->update(['is_used' => true]);

        return true;
    }
}