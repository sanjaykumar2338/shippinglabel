<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ShipEngine\ShipEngineClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Arr;

class CarrierController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            $client = ShipEngineClient::make();
        } catch (\RuntimeException $exception) {
            return response()->json([
                'status' => 'error',
                'messages' => [$exception->getMessage()],
            ], 500);
        }

        try {
            $response = $client->listCarriers()->throw();
        } catch (RequestException $exception) {
            $status = $exception->response?->status() ?? 500;
            $body = $exception->response?->json();

            $messages = [];

            if (is_array($body)) {
                if (! empty($body['errors']) && is_array($body['errors'])) {
                    foreach ($body['errors'] as $error) {
                        if (is_string($error)) {
                            $messages[] = $error;
                        } elseif (is_array($error) && isset($error['message'])) {
                            $messages[] = $error['message'];
                        }
                    }
                } elseif (! empty($body['message'])) {
                    $messages[] = $body['message'];
                }
            }

            if (empty($messages)) {
                $messages[] = $exception->getMessage();
            }

            return response()->json([
                'status' => 'error',
                'messages' => array_values(array_filter($messages)),
            ], $status);
        }

        $cacheKey = 'shipengine.carriers';
        $forceRefresh = (bool) request()->boolean('refresh');

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        $carriers = Cache::remember(
            $cacheKey,
            now()->addMinutes(30),
            static function () use ($response) {
                $payload = $response->json();
                $rawCarriers = $payload['carriers'] ?? [];

                return collect($rawCarriers)
                    ->filter(fn (array $carrier) => ! empty($carrier['carrier_id']))
                    ->map(function (array $carrier) {
                        $services = collect($carrier['services'] ?? [])
                            ->filter(fn ($service) => isset($service['service_code']))
                            ->map(fn ($service) => [
                                'service_code' => $service['service_code'],
                                'name' => $service['name'] ?? $service['service_code'],
                                'domestic' => (bool) ($service['domestic'] ?? false),
                                'international' => (bool) ($service['international'] ?? false),
                                'is_return_supported' => (bool) ($service['is_return_supported'] ?? false),
                            ])
                            ->values()
                            ->all();

                        $packages = collect($carrier['packages'] ?? [])
                            ->filter(fn ($package) => isset($package['package_code']))
                            ->map(function ($package) {
                                $dimensions = Arr::get($package, 'inner_dimensions') ?? Arr::get($package, 'dimensions');

                                return [
                                    'package_code' => $package['package_code'],
                                    'name' => $package['name'] ?? $package['package_code'],
                                    'description' => $package['description'] ?? null,
                                    'dimensions' => $dimensions,
                                ];
                            })
                            ->values()
                            ->all();

                        return [
                            'carrier_id' => $carrier['carrier_id'],
                            'carrier_code' => $carrier['carrier_code'] ?? null,
                            'friendly_name' => $carrier['friendly_name'] ?? $carrier['nickname'] ?? $carrier['carrier_code'] ?? 'Carrier',
                            'nickname' => $carrier['nickname'] ?? null,
                            'services' => $services,
                            'packages' => $packages,
                        ];
                    })
                    ->values()
                    ->all();
            }
        );

        return response()->json([
            'carriers' => $carriers,
        ]);
    }
}
