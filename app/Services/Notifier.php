<?php

namespace App\Services;

use App\Models\QueueEntry;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Sends one message to a customer by SMS (if they have a phone) and email (if they have an email). */
class Notifier
{
    /** Reason for the last email failure, so the test command can show it. */
    public ?string $lastError = null;

    public function __construct(private SmsNotifier $sms)
    {
    }

    public function send(QueueEntry $entry, string $subject, string $message): void
    {
        $this->sms->send($entry->phone, $message);
        $this->email($entry->email, $entry->name, $subject, $message);
    }

    public function email(?string $to, ?string $name, string $subject, string $message): bool
    {
        $this->lastError = null;

        if (!$to) {
            return false;
        }

        try {
            Mail::raw($message, function ($mail) use ($to, $name, $subject) {
                $mail->to($to, $name)->subject($subject);
            });

            return true;
        } catch (\Throwable $e) {
            // A failed email must never break the queue
            $this->lastError = $e->getMessage();
            Log::warning('Email failed: ' . $this->lastError);
            return false;
        }
    }
}
