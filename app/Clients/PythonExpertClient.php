<?php

namespace App\Clients;

use App\Exceptions\ExpertSystemException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PythonExpertClient
{
    public function health(): array
    {
        $url = config('motordiag.expert_system.url');
        $timeout = (int) config('motordiag.expert_system.timeout', 8);

        try {
            $response = Http::baseUrl($url)
                ->timeout($timeout)
                ->acceptJson()
                ->get('/health');

            if (! $response->successful()) {
                throw new ExpertSystemException(
                    'Service Sistem Pakar mengembalikan status tidak sehat.',
                    'EXPERT_SERVICE_UNAVAILABLE',
                    503
                );
            }

            return $response->json() ?? [];
        } catch (ConnectionException $e) {
            throw new ExpertSystemException(
                'Service Sistem Pakar tidak dapat dihubungi.',
                'EXPERT_SERVICE_UNAVAILABLE',
                503,
                $e
            );
        }
    }

    /**
     * Send facts and approved active rules to Python FastAPI /infer endpoint.
     */
    public function infer(string $requestId, array $answers, array $rules): array
    {
        $url = config('motordiag.expert_system.url');
        $token = (string) config('motordiag.expert_system.token');
        $timeout = (int) config('motordiag.expert_system.timeout', 8);

        $started = microtime(true);

        try {
            $response = Http::baseUrl($url)
                ->withToken($token)
                ->timeout($timeout)
                ->acceptJson()
                ->asJson()
                ->post('/infer', [
                    'request_id' => $requestId,
                    'answers' => (object) $answers,
                    'rules' => $rules,
                ]);
        } catch (ConnectionException $e) {
            $isTimeout = str_contains(strtolower($e->getMessage()), 'timed out')
                || str_contains(strtolower($e->getMessage()), 'timeout');

            Log::error('Expert system connection failure', [
                'request_id' => $requestId,
                'timeout' => $isTimeout,
                'error' => $e->getMessage(),
            ]);

            throw new ExpertSystemException(
                $isTimeout
                    ? 'Permintaan diagnosis ke layanan Sistem Pakar melewati batas waktu (timeout).'
                    : 'Layanan Sistem Pakar sedang tidak tersedia. Silakan coba beberapa saat lagi.',
                $isTimeout ? 'EXPERT_SERVICE_TIMEOUT' : 'EXPERT_SERVICE_UNAVAILABLE',
                $isTimeout ? 504 : 503,
                $e
            );
        }

        $durationMs = round((microtime(true) - $started) * 1000, 2);

        if ($response->status() === 401 || $response->status() === 403) {
            Log::error('Expert system authentication rejected', [
                'request_id' => $requestId,
                'status' => $response->status(),
                'duration_ms' => $durationMs,
            ]);

            throw new ExpertSystemException(
                'Autentikasi internal ke layanan Sistem Pakar gagal.',
                'EXPERT_AUTH_FAILED',
                502
            );
        }

        if ($response->serverError()) {
            Log::error('Expert system server error', [
                'request_id' => $requestId,
                'status' => $response->status(),
                'duration_ms' => $durationMs,
            ]);

            throw new ExpertSystemException(
                'Terjadi gangguan internal pada layanan Sistem Pakar.',
                'EXPERT_SERVICE_UNAVAILABLE',
                502
            );
        }

        if (! $response->successful()) {
            Log::warning('Expert system rejected payload', [
                'request_id' => $requestId,
                'status' => $response->status(),
                'duration_ms' => $durationMs,
            ]);

            throw new ExpertSystemException(
                'Payload diagnosis ditolak oleh layanan Sistem Pakar.',
                'EXPERT_INVALID_RESPONSE',
                502
            );
        }

        $data = $response->json();
        if (! is_array($data) || ! ($data['success'] ?? false) || ! isset($data['matched_rules']) || ! is_array($data['matched_rules'])) {
            Log::error('Expert system returned malformed payload', [
                'request_id' => $requestId,
                'duration_ms' => $durationMs,
            ]);

            throw new ExpertSystemException(
                'Respons dari layanan Sistem Pakar tidak valid.',
                'EXPERT_INVALID_RESPONSE',
                502
            );
        }

        Log::info('Expert system inference succeeded', [
            'request_id' => $requestId,
            'rules_sent' => count($rules),
            'matched_rules' => count($data['matched_rules']),
            'duration_ms' => $durationMs,
        ]);

        return $data;
    }
}
