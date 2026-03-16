<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Monitor;
use App\Models\MonitorCheck;
use App\Notifications\MonitorCertExpiryNotification;
use App\Notifications\MonitorDownNotification;
use App\Notifications\MonitorRecoveredNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Process\Exceptions\ProcessFailedException;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;

final class CheckMonitorJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 35;

    public function __construct(
        public Monitor $monitor
    ) {}

    public function handle(): void
    {
        $monitor = $this->monitor->fresh();
        if (! $monitor) {
            return;
        }

        $result = match ($monitor->type) {
            'http', 'keyword' => $this->checkHttp($monitor),
            'ping' => $this->checkPing($monitor),
            'port' => $this->checkPort($monitor),
            default => $this->checkHttp($monitor),
        };

        MonitorCheck::query()->create([
            'monitor_id' => $monitor->id,
            'status' => $result['status'],
            'response_time_ms' => $result['response_time_ms'],
            'status_code' => $result['status_code'],
            'error_message' => $result['error_message'],
            'checked_at' => now(),
        ]);

        $previousStatus = $monitor->status;

        if ($result['status'] === 'down') {
            $newFailures = ($monitor->consecutive_failures ?? 0) + 1;
            $monitor->update([
                'last_checked_at' => now(),
                'consecutive_failures' => $newFailures,
            ]);
            $retries = (int) ($monitor->retries ?? 0);
            if ($retries > 0 && $newFailures <= $retries) {
                $monitor->scheduleNextCheck(true);
                return;
            }
            $monitor->update(['status' => 'down']);
            $monitor->scheduleNextCheck(false);
            if ($monitor->notify_on_down) {
                $monitor->user->notify(new MonitorDownNotification($monitor->fresh(), $result['error_message']));
            }
            $this->sendWebhookIfNeeded($monitor->fresh(), 'down', $previousStatus, $result['error_message']);
            return;
        }

        $monitor->update([
            'last_checked_at' => now(),
            'status' => 'up',
            'consecutive_failures' => 0,
        ]);
        $monitor->scheduleNextCheck(false);

        if ($monitor->notify_on_recovery && $previousStatus === 'down') {
            $monitor->user->notify(new MonitorRecoveredNotification($monitor->fresh()));
        }
        $this->sendWebhookIfNeeded($monitor->fresh(), 'up', $previousStatus, $result['error_message']);

        if ($result['status'] === 'up' && $monitor->notify_cert_expiry && str_starts_with(strtolower($monitor->target), 'https://')) {
            $this->notifyCertExpiryIfNeeded($monitor->fresh());
        }
    }

    private function sendWebhookIfNeeded(Monitor $monitor, string $newStatus, string $previousStatus, ?string $errorMessage): void
    {
        if (empty($monitor->webhook_url)) {
            return;
        }

        $event = $newStatus === 'down' ? 'down' : ($previousStatus === 'down' && $newStatus === 'up' ? 'recovery' : null);
        if ($event === null) {
            return;
        }

        $payload = match ($monitor->webhook_type ?? 'generic') {
            'slack' => $this->buildSlackPayload($monitor, $event, $errorMessage),
            'discord' => $this->buildDiscordPayload($monitor, $event, $errorMessage),
            default => $this->buildGenericPayload($monitor, $event, $errorMessage),
        };

        try {
            Http::timeout(10)->post($monitor->webhook_url, $payload);
        } catch (\Throwable) {
            // Log and continue without failing the job
        }
    }

    /** @return array<string, mixed> */
    private function buildGenericPayload(Monitor $monitor, string $event, ?string $errorMessage): array
    {
        return [
            'event' => $event,
            'monitor_id' => $monitor->id,
            'monitor_name' => $monitor->name,
            'target' => $monitor->target,
            'status' => $monitor->status,
            'message' => $event === 'down'
                ? ($errorMessage ?? 'Monitor is down')
                : 'Monitor has recovered',
            'timestamp' => now()->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    private function buildSlackPayload(Monitor $monitor, string $event, ?string $errorMessage): array
    {
        $color = $event === 'down' ? '#dc2626' : '#16a34a';
        $title = $event === 'down' ? 'Monitor down' : 'Monitor recovered';
        $text = $event === 'down'
            ? ($errorMessage ?? 'Monitor is down')
            : 'Monitor has recovered';

        return [
            'attachments' => [
                [
                    'color' => $color,
                    'title' => $title,
                    'text' => sprintf("*%s* (%s)\n%s", $monitor->name, $monitor->target, $text),
                    'footer' => config('app.name'),
                    'ts' => now()->timestamp,
                ],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function buildDiscordPayload(Monitor $monitor, string $event, ?string $errorMessage): array
    {
        $color = $event === 'down' ? 0xdc2626 : 0x16a34a;
        $title = $event === 'down' ? 'Monitor down' : 'Monitor recovered';
        $description = $event === 'down'
            ? ($errorMessage ?? 'Monitor is down')
            : 'Monitor has recovered';

        return [
            'embeds' => [
                [
                    'title' => $title,
                    'description' => $description,
                    'color' => $color,
                    'fields' => [
                        ['name' => 'Monitor', 'value' => $monitor->name, 'inline' => true],
                        ['name' => 'Target', 'value' => $monitor->target, 'inline' => true],
                    ],
                    'timestamp' => now()->toIso8601String(),
                    'footer' => ['text' => config('app.name')],
                ],
            ],
        ];
    }

    /**
     * @return array{status: string, response_time_ms: ?int, status_code: ?int, error_message: ?string}
     */
    private function checkHttp(Monitor $monitor): array
    {
        $timeout = $monitor->timeout_seconds ?? 15;
        $expectedStatus = $monitor->expected_status_code ?? 200;
        $start = microtime(true);
        $status = 'down';
        $responseTimeMs = null;
        $statusCode = null;
        $errorMessage = null;

        $verify = ! ($monitor->ignore_ssl_errors ?? false);
        try {
            $response = Http::timeout($timeout)
                ->connectTimeout(min(10, $timeout))
                ->withOptions([
                    'http_errors' => false,
                    'verify' => $verify,
                ])
                ->get($monitor->target);

            $responseTimeMs = (int) round((microtime(true) - $start) * 1000);
            $statusCode = $response->status();
            $body = $response->body();

            if ($statusCode === $expectedStatus) {
                if ($monitor->expected_keyword !== null && $monitor->expected_keyword !== '') {
                    $status = str_contains($body, $monitor->expected_keyword) ? 'up' : 'down';
                    if ($status === 'down') {
                        $errorMessage = 'Keyword not found in response';
                    }
                } else {
                    $status = 'up';
                }
            } else {
                $errorMessage = "Expected status {$expectedStatus}, got {$statusCode}";
            }
        } catch (\Throwable $e) {
            $responseTimeMs = (int) round((microtime(true) - $start) * 1000);
            $errorMessage = $e->getMessage();
        }

        return [
            'status' => $status,
            'response_time_ms' => $responseTimeMs,
            'status_code' => $statusCode,
            'error_message' => $errorMessage,
        ];
    }

    /**
     * @return array{status: string, response_time_ms: ?int, status_code: ?int, error_message: ?string}
     */
    private function checkPing(Monitor $monitor): array
    {
        $timeout = (int) min(30, $monitor->timeout_seconds ?? 15);
        $start = microtime(true);
        $host = $this->extractHostFromTarget($monitor->target);
        $errorMessage = null;

        try {
            $result = Process::run(
                sprintf('ping -c 1 -W %d %s', $timeout, escapeshellarg($host)),
                timeout: $timeout + 2
            );

            $responseTimeMs = (int) round((microtime(true) - $start) * 1000);

            if ($result->successful()) {
                return [
                    'status' => 'up',
                    'response_time_ms' => $responseTimeMs,
                    'status_code' => null,
                    'error_message' => null,
                ];
            }

            $errorMessage = $result->errorOutput() ?: $result->output() ?: 'Ping failed';
        } catch (ProcessFailedException $e) {
            $responseTimeMs = (int) round((microtime(true) - $start) * 1000);
            $errorMessage = $e->getMessage();
        } catch (\Throwable $e) {
            $responseTimeMs = (int) round((microtime(true) - $start) * 1000);
            $errorMessage = $e->getMessage();
        }

        return [
            'status' => 'down',
            'response_time_ms' => $responseTimeMs ?? (int) round((microtime(true) - $start) * 1000),
            'status_code' => null,
            'error_message' => $errorMessage,
        ];
    }

    /**
     * @return array{status: string, response_time_ms: ?int, status_code: ?int, error_message: ?string}
     */
    private function checkPort(Monitor $monitor): array
    {
        $timeout = (int) min(30, $monitor->timeout_seconds ?? 15);
        $start = microtime(true);
        $host = $this->extractHostFromTarget($monitor->target);
        $port = (int) ($monitor->port ?? 0);
        $errorMessage = null;

        if ($port < 1 || $port > 65535) {
            return [
                'status' => 'down',
                'response_time_ms' => (int) round((microtime(true) - $start) * 1000),
                'status_code' => null,
                'error_message' => 'Invalid port',
            ];
        }

        $errno = 0;
        $errstr = '';
        $socket = @fsockopen($host, $port, $errno, $errstr, $timeout);
        $responseTimeMs = (int) round((microtime(true) - $start) * 1000);

        if ($socket !== false) {
            fclose($socket);

            return [
                'status' => 'up',
                'response_time_ms' => $responseTimeMs,
                'status_code' => null,
                'error_message' => null,
            ];
        }

        $errorMessage = $errstr ?: "Connection failed (errno {$errno})";

        return [
            'status' => 'down',
            'response_time_ms' => $responseTimeMs,
            'status_code' => null,
            'error_message' => $errorMessage,
        ];
    }

    private function extractHostFromTarget(string $target): string
    {
        if (preg_match('#^https?://([^/]+)#i', $target, $m)) {
            return $m[1];
        }

        return $target;
    }

    private function notifyCertExpiryIfNeeded(Monitor $monitor): void
    {
        $expiryTs = $this->getCertExpiryTimestamp($monitor->target);
        if ($expiryTs === null) {
            return;
        }
        $expiresAt = \DateTimeImmutable::createFromFormat('U', (string) $expiryTs);
        if ($expiresAt === false) {
            return;
        }
        $daysUntil = (int) now()->diffInDays($expiresAt, false);
        if ($daysUntil < 0) {
            $daysUntil = 0;
        }
        $thresholdDays = (int) ($monitor->cert_expiry_days ?? 14);
        if ($daysUntil <= $thresholdDays) {
            $monitor->user->notify(new MonitorCertExpiryNotification($monitor, $daysUntil, $expiresAt));
        }
    }

    /** Returns Unix timestamp of cert expiry or null if not available. */
    private function getCertExpiryTimestamp(string $url): ?int
    {
        $host = $this->extractHostFromTarget($url);
        $port = 443;
        if (preg_match('#^https?://[^:]+:(\d+)#i', $url, $m)) {
            $port = (int) $m[1];
        }
        $context = stream_context_create([
            'ssl' => [
                'capture_peer_cert' => true,
                'verify_peer' => false,
            ],
        ]);
        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client(
            'ssl://' . $host . ':' . $port,
            $errno,
            $errstr,
            10,
            STREAM_CLIENT_CONNECT,
            $context
        );
        if ($socket === false) {
            return null;
        }
        $params = stream_context_get_params($context);
        $cert = $params['options']['ssl']['peer_certificate'] ?? null;
        fclose($socket);
        if ($cert === null) {
            return null;
        }
        $info = openssl_x509_parse($cert);
        if ($info === false || ! isset($info['validTo_time_t'])) {
            return null;
        }

        return $info['validTo_time_t'];
    }
}
