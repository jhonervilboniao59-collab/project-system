<?php

namespace App\Console\Commands;

use App\Services\Notifier;
use App\Services\SmsNotifier;
use Illuminate\Console\Command;

class NotifyTest extends Command
{
    protected $signature = 'notify:test {email? : Email address to send a test to} {phone? : Mobile number to send a test SMS to}';

    protected $description = 'Send a test email and/or SMS to check your notification settings';

    public function handle(Notifier $notifier, SmsNotifier $sms): int
    {
        $email = $this->argument('email');
        $phone = $this->argument('phone');

        if (!$email && !$phone) {
            $this->warn('Usage: php artisan notify:test you@gmail.com 09171234567');
            return self::FAILURE;
        }

        $ok = true;

        if ($email) {
            $this->line('Mail driver: ' . config('mail.default'));

            if ($notifier->email($email, 'Test', 'Smart Queue test', 'This is a test email from Smart Queue. Email is working!')) {
                $this->info("Email accepted for {$email}. Check the inbox (and the Spam folder).");

                if (config('mail.default') === 'log') {
                    $this->warn('MAIL_MAILER is "log", so nothing was really sent. Set MAIL_MAILER=smtp in .env and run: php artisan config:clear');
                }
            } else {
                $this->error('Email failed: ' . $notifier->lastError);
                $ok = false;
            }
        }

        if ($phone) {
            $driver = config('queue_settings.sms.driver');
            $this->line("SMS driver: {$driver}");

            if ($sms->send($phone, 'Smart Queue test SMS. SMS is working!')) {
                $this->info("SMS accepted for {$phone}.");

                if ($driver === 'log') {
                    $this->warn('SMS_DRIVER is "log", so nothing was really sent. Set SMS_DRIVER=semaphore in .env and run: php artisan config:clear');
                }
            } else {
                $this->error('SMS failed: ' . $sms->lastError);
                $ok = false;
            }
        }

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
