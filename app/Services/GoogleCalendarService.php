<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GoogleCalendarService
{
    public function isConfigured(): bool
    {
        if (! config('services.google_calendar.enabled')) {
            return false;
        }

        $calendarId = $this->calendarId();
        $credentialsPath = (string) config('services.google_calendar.credentials_path');

        return $calendarId !== '' && $credentialsPath !== '' && is_file($credentialsPath) && is_readable($credentialsPath);
    }

    public function calendarId(): string
    {
        return trim((string) (Setting::getValue('google_calendar_id') ?: config('services.google_calendar.calendar_id', '')));
    }

    public function syncBooking(Booking $booking): void
    {
        if (! $this->isConfigured() || $booking->status !== Booking::STATUS_APPROVED) {
            return;
        }

        try {
            $token = $this->getAccessToken();
            if (! $token) {
                return;
            }

            $booking->loadMissing('rooms');
            $calendarId = rawurlencode($this->calendarId());
            $payload = $this->buildEventPayload($booking);

            if ($booking->google_event_id) {
                $eventId = rawurlencode($booking->google_event_id);
                $response = Http::withToken($token)
                    ->timeout(10)
                    ->patch("https://www.googleapis.com/calendar/v3/calendars/{$calendarId}/events/{$eventId}", $payload);

                if ($response->successful()) {
                    return;
                }

                // If event was deleted manually in Google Calendar, fall through to recreate it
                if (! in_array($response->status(), [404, 410], true)) {
                    report(new \RuntimeException('Google Calendar update failed: ' . $response->body()));

                    return;
                }
            }

            $response = Http::withToken($token)
                ->timeout(10)
                ->post("https://www.googleapis.com/calendar/v3/calendars/{$calendarId}/events", $payload);

            if ($response->successful() && ($id = $response->json('id'))) {
                $booking->update(['google_event_id' => $id]);
            } else {
                report(new \RuntimeException('Google Calendar create failed: ' . $response->body()));
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function deleteBookingEvent(Booking $booking): void
    {
        if (! $this->isConfigured() || ! $booking->google_event_id) {
            return;
        }

        try {
            $token = $this->getAccessToken();
            if (! $token) {
                return;
            }

            $calendarId = rawurlencode($this->calendarId());
            $eventId = rawurlencode($booking->google_event_id);

            $response = Http::withToken($token)
                ->timeout(10)
                ->delete("https://www.googleapis.com/calendar/v3/calendars/{$calendarId}/events/{$eventId}");

            if ($response->successful() || in_array($response->status(), [404, 410], true)) {
                $booking->update(['google_event_id' => null]);
            } else {
                report(new \RuntimeException('Google Calendar delete failed: ' . $response->body()));
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function buildEventPayload(Booking $booking): array
    {
        $date = $booking->booking_date->toDateString();
        $start = substr($booking->start_time, 0, 8);
        $end = substr($booking->end_time, 0, 8);
        $rooms = $booking->rooms->pluck('name')->implode(', ');
        $equipment = ! empty($booking->equipment) ? implode(', ', $booking->equipment) : '-';

        $description = implode("\n", array_filter([
            "Kode Booking: {$booking->booking_code}",
            "Kategori: {$booking->kategori}",
            "Seksi / Sub-seksi: {$booking->nama_unit}",
            "Penanggung Jawab: {$booking->contact_name} ({$booking->contact_wa})",
            "Perlengkapan: {$equipment}",
            $booking->notes ? "Catatan: {$booking->notes}" : null,
        ]));

        return [
            'summary' => "[{$rooms}] {$booking->event_name}",
            'location' => $rooms,
            'description' => $description,
            'start' => [
                'dateTime' => "{$date}T{$start}+07:00",
                'timeZone' => 'Asia/Jakarta',
            ],
            'end' => [
                'dateTime' => "{$date}T{$end}+07:00",
                'timeZone' => 'Asia/Jakarta',
            ],
        ];
    }

    private function getAccessToken(): ?string
    {
        return Cache::remember('google_calendar_access_token', 3000, function () {
            $credentialsPath = (string) config('services.google_calendar.credentials_path');
            $json = json_decode((string) file_get_contents($credentialsPath), true);

            if (! is_array($json) || empty($json['client_email']) || empty($json['private_key'])) {
                return null;
            }

            $now = time();
            $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claims = $this->base64UrlEncode(json_encode([
                'iss' => $json['client_email'],
                'scope' => 'https://www.googleapis.com/auth/calendar.events',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            $signatureInput = "{$header}.{$claims}";
            $signature = '';
            if (! openssl_sign($signatureInput, $signature, $json['private_key'], OPENSSL_ALGO_SHA256)) {
                return null;
            }

            $jwt = "{$signatureInput}." . $this->base64UrlEncode($signature);

            $response = Http::asForm()
                ->timeout(10)
                ->post('https://oauth2.googleapis.com/token', [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]);

            return $response->successful() ? $response->json('access_token') : null;
        });
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
