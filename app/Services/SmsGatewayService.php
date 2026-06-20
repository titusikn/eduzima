<?php

namespace App\Services;

use App\Enums\SmsProvider;
use App\Models\School;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class SmsGatewayService
{
    public function __construct(
        protected SchoolSmsConfigService $schoolSms,
    ) {}

    public function send(string $to, string $message, ?SmsProvider $provider = null, ?School $school = null): array
    {
        $to = $this->normalizePhone($to, $school);

        if ($school && $this->schoolSms->hasConfiguredSms($school)) {
            return $this->sendWithSchoolCredentials($school, $to, $message);
        }

        $provider ??= $this->resolveProvider();

        return match ($provider) {
            SmsProvider::Twilio => $this->sendTwilio($to, $message),
            SmsProvider::Termii => $this->sendTermii($to, $message),
            default => $this->sendLog($to, $message),
        };
    }

    public function availableProviders(): array
    {
        $providers = [SmsProvider::Log];

        if (config('communications.twilio.enabled') && config('communications.twilio.account_sid')) {
            $providers[] = SmsProvider::Twilio;
        }

        if (config('communications.termii.enabled') && config('communications.termii.api_key')) {
            $providers[] = SmsProvider::Termii;
        }

        return $providers;
    }

    protected function sendWithSchoolCredentials(School $school, string $to, string $message): array
    {
        $sms = $this->schoolSms->smsSettings($school);
        $provider = $sms['provider'] ?? 'twilio';

        if ($provider === 'termii') {
            return $this->sendTermiiWithCredentials(
                $to,
                $message,
                $sms['api_key'],
                $sms['sender_id'],
                config('communications.termii.base_url'),
                config('communications.termii.channel'),
            );
        }

        return $this->sendTwilioWithCredentials(
            $to,
            $message,
            $sms['api_key'],
            $sms['api_secret'],
            $sms['sender_id'],
        );
    }

    protected function resolveProvider(): SmsProvider
    {
        if (config('communications.termii.enabled') && config('communications.termii.api_key')) {
            return SmsProvider::Termii;
        }

        if (config('communications.twilio.enabled') && config('communications.twilio.account_sid')) {
            return SmsProvider::Twilio;
        }

        return SmsProvider::Log;
    }

    protected function sendTwilio(string $to, string $message): array
    {
        return $this->sendTwilioWithCredentials(
            $to,
            $message,
            config('communications.twilio.account_sid'),
            config('communications.twilio.auth_token'),
            config('communications.twilio.from'),
        );
    }

    protected function sendTwilioWithCredentials(
        string $to,
        string $message,
        ?string $sid,
        ?string $token,
        ?string $from,
    ): array {
        if (! $sid || ! $token || ! $from) {
            throw new RuntimeException('Twilio is not configured.');
        }

        $response = Http::withBasicAuth($sid, $token)
            ->asForm()
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                'To' => $to,
                'From' => $from,
                'Body' => $message,
            ]);

        if (! $response->successful()) {
            return ['ok' => false, 'error' => $response->json('message') ?? $response->body()];
        }

        return [
            'ok' => true,
            'message_id' => $response->json('sid'),
            'provider' => 'twilio',
        ];
    }

    protected function sendTermii(string $to, string $message): array
    {
        return $this->sendTermiiWithCredentials(
            $to,
            $message,
            config('communications.termii.api_key'),
            config('communications.termii.sender_id'),
            config('communications.termii.base_url'),
            config('communications.termii.channel'),
        );
    }

    protected function sendTermiiWithCredentials(
        string $to,
        string $message,
        ?string $apiKey,
        ?string $senderId,
        ?string $baseUrl,
        ?string $channel,
    ): array {
        $baseUrl = rtrim((string) $baseUrl, '/');

        if (! $apiKey) {
            throw new RuntimeException('Termii is not configured.');
        }

        $response = Http::post("{$baseUrl}/api/sms/send", [
            'api_key' => $apiKey,
            'to' => $to,
            'from' => $senderId,
            'sms' => $message,
            'type' => 'plain',
            'channel' => $channel,
        ]);

        $json = $response->json();

        if (! $response->successful() || ($json['code'] ?? '') === 'error') {
            return ['ok' => false, 'error' => $json['message'] ?? $response->body()];
        }

        return [
            'ok' => true,
            'message_id' => $json['message_id'] ?? $json['message_id_str'] ?? null,
            'provider' => 'termii',
        ];
    }

    protected function sendLog(string $to, string $message): array
    {
        Log::info('SMS (log driver)', ['to' => $to, 'message' => $message]);

        return ['ok' => true, 'message_id' => 'log-'.uniqid(), 'provider' => 'log'];
    }

    protected function normalizePhone(string $phone, ?School $school = null): string
    {
        $phone = preg_replace('/\D+/', '', $phone) ?? '';
        $code = config('communications.default_country_code', '234');

        if ($school) {
            $sms = $this->schoolSms->smsSettings($school);
            $schoolCode = ltrim((string) ($sms['country_code'] ?? ''), '+');
            if ($schoolCode !== '') {
                $code = $schoolCode;
            }
        }

        if (str_starts_with($phone, '0')) {
            $phone = $code.ltrim($phone, '0');
        }

        if (! str_starts_with($phone, $code) && strlen($phone) <= 11) {
            $phone = $code.$phone;
        }

        return '+'.$phone;
    }
}
