<?php

namespace App\Services\ShipEngine;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ShipEngineClient
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $baseUrl,
        private readonly int $timeout = 15
    ) {
    }

    public static function make(): self
    {
        $config = config('shipengine');

        if (empty($config['api_key'])) {
            throw new \RuntimeException('ShipEngine API key is not configured.');
        }

        return new self(
            apiKey: (string) $config['api_key'],
            baseUrl: (string) $config['base_url'],
            timeout: (int) $config['timeout'],
        );
    }

    public function validateAddress(array $payload): Response
    {
        return $this->send('POST', 'v1/addresses/validate', [$payload]);
    }

    public function estimateRates(array $payload): Response
    {
        return $this->send('POST', 'v1/rates/estimate', $payload);
    }

    public function createShipment(array $payload): Response
    {
        return $this->send('POST', 'v1/shipments', $payload);
    }

    public function createRates(array $payload): Response
    {
        return $this->send('POST', 'v1/rates', $payload);
    }

    public function listCarriers(): Response
    {
        return $this->send('GET', 'v1/carriers');
    }

    public function purchaseLabel(string $rateId, array $payload = []): Response
    {
        return $this->send('POST', "v1/labels/rates/{$rateId}", $payload);
    }

    private function send(string $method, string $path, array $payload = []): Response
    {
        $options = [];

        if (! empty($payload) && strtoupper($method) !== 'GET') {
            $options['json'] = $payload;
        }

        $response = $this->request()->send(strtoupper($method), $path, $options);

        $this->logResponse($method, $path, $payload, $response);

        return $response;
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl)
            ->withHeaders([
                'API-Key' => $this->apiKey,
                'Content-Type' => 'application/json',
            ])
            ->asJson()
            ->timeout($this->timeout)
            ->retry(
                times: 2,
                sleepMilliseconds: 500,
                when: function ($exception) {
                    if ($exception instanceof RequestException) {
                        $response = $exception->response;

                        if (! $response) {
                            return false;
                        }

                        if ($response->status() === 429 || $response->serverError()) {
                            Log::warning('Retrying ShipEngine request', [
                                'status' => $response->status(),
                                'reason' => $response->reason(),
                            ]);

                            return true;
                        }
                    }

                    return false;
                }
            )
            ->acceptJson();
    }

    private function logResponse(string $method, string $path, array $payload, Response $response): void
    {
        $responseData = $response->json();

        if ($responseData === null) {
            $responseData = ['body' => $response->body()];
        }

        Log::info('ShipEngine API call', [
            'method' => strtoupper($method),
            'path' => $path,
            'status' => $response->status(),
            'payload' => $this->truncate($payload),
            'response' => $this->truncate($responseData),
        ]);
    }

    private function truncate(array $data): array
    {
        $json = json_encode($data);

        if ($json === false) {
            return [];
        }

        if (strlen($json) <= 2000) {
            return $data;
        }

        return [
            '_truncated' => true,
            'preview' => substr($json, 0, 2000),
        ];
    }
}
