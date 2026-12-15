<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsNotifier
{
    /** Reason for the last failure, so the test command can show it. */
    public ?string $lastError = null;

    public function send(?string $phone, string $message): bool
    {
        $this->lastError = null;

        if (!$phone) {
            return false;
        }

        $driver = config('queue_settings.sms.driver');

        try {
            if ($driver === 'semaphore') {
                $payload = array_filter([
                    'apikey' => config('queue_settings.sms.semaphore_key'),
                    'number' => $phone,
                    'message' => $message,
                    'sendername' => config('queue_settings.sms.semaphore_sender'),
                ]);

                $response = Http::asForm()->timeout(10)->post('https://api.semaphore.co/api/v4/messages', $payload);

                if (!$response->successful()) {
                    $this->lastError = 'Semaphore replied ' . $response->status() . ': ' . $response->body();
                    Log::warning('SMS failed: ' . $this->lastError);
                    return false;
                }

                return true;
            }

            // Default: just log it so you can test the whole flow without an SMS account
            Log::info("[SMS to {$phone}] {$message}");
            return true;
        } catch (\Throwable $e) {
            // A failed SMS must never break the queue
            $this->lastError = $e->getMessage();
            Log::warning('SMS failed: ' . $this->lastError);
            return false;
        }
    }
}
