<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\ShipEngine\ShipEngineClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ShipmentRateSelectionController extends Controller
{
    public function __invoke(Request $request, Shipment $shipment): JsonResponse
    {
        $user = $request->user();

        if ($shipment->user_id !== $user->id) {
            abort(403);
        }

        if (! in_array($shipment->status, [Shipment::STATUS_DRAFT, Shipment::STATUS_PENDING_PAYMENT, Shipment::STATUS_FAILED], true)) {
            throw ValidationException::withMessages([
                'shipment' => 'This shipment can no longer accept rate selections.',
            ]);
        }

        $validated = $request->validate([
            'rate_id' => ['nullable', 'string', 'max:255'],
            'carrier_name' => ['required', 'string', 'max:255'],
            'service_code' => ['required', 'string', 'max:255'],
            'service_name' => ['nullable', 'string', 'max:255'],
            'delivery_days' => ['nullable', 'integer', 'min:0'],
            'eta' => ['nullable', 'date'],
            'currency' => ['required', 'string', 'max:3'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'display_price' => ['required', 'numeric', 'min:0'],
            'margin_percent' => ['nullable', 'numeric'],
            'raw_rate' => ['required', 'array'],
        ]);

        $rawRate = Arr::wrap($validated['raw_rate']);
        $rateId = $validated['rate_id'] ?: null;
        $carrierId = Arr::get($rawRate, 'carrier_id');
        $matchedRate = null;

        if (! $rateId) {
            if (! $carrierId) {
                return response()->json([
                    'status' => 'error',
                    'messages' => ['Unable to determine the carrier for the selected rate. Please request rates again.'],
                ], 422);
            }

            try {
                $client = ShipEngineClient::make();
            } catch (\RuntimeException $exception) {
                return response()->json([
                    'status' => 'error',
                    'messages' => [$exception->getMessage()],
                ], 500);
            }

            try {
                $ratesPayload = $this->buildShipEngineRatesPayload($shipment, $validated, $rawRate);
                $ratesResponse = $client->createRates($ratesPayload)->throw();
            } catch (RequestException $exception) {
                return $this->shipEngineErrorResponse($exception);
            }

            $responseBody = $ratesResponse->json();
            $rateCandidates = Arr::get($responseBody, 'rate_response.rates', []);
            [$rateId, $matchedRate] = $this->selectRateCandidate($rateCandidates, $validated['service_code'], $carrierId);

            if (! $rateId) {
                Log::warning('Unable to match rate_id from ShipEngine createRates response', [
                    'shipment_id' => $shipment->id,
                    'service_code' => $validated['service_code'],
                    'carrier_id' => $carrierId,
                    'response' => $responseBody,
                ]);

                return response()->json([
                    'status' => 'error',
                    'messages' => ['ShipEngine did not return a purchasable rate for the selected service. Please try again.'],
                ], 422);
            }

            $shipment->ship_engine_shipment_id = Arr::get($responseBody, 'shipment_id', $shipment->ship_engine_shipment_id);
            $shipment->ship_engine_rate_request_id = Arr::get($responseBody, 'rate_response.rate_request_id');
            $rawRate['rate_id'] = $rateId;
            $rawRate['carrier_id'] = $carrierId;
        }

        if (! $matchedRate && $rateId) {
            $storedRates = $this->extractRatesFromPayload($shipment->raw_rates ?? []);
            $matchedRate = $this->findMatchingRate($storedRates, $rateId, $validated['service_code'], $carrierId);
        }

        if (! $matchedRate) {
            $matchedRate = $this->findMatchingRate(
                $rawRate ? [$rawRate] : [],
                $rateId,
                $validated['service_code'],
                $carrierId
            );
        }

        if (! $carrierId && $matchedRate) {
            $carrierId = Arr::get($matchedRate, 'carrier_id');
            if ($carrierId) {
                $rawRate['carrier_id'] = $carrierId;
            }
        }

        $baseAmount = $this->determineBaseAmount($matchedRate, (float) $validated['base_price']);
        $marginPercent = (float) (optional($user->customer)->margin_percent ?? 0);
        $displayAmount = round($baseAmount * (1 + ($marginPercent / 100)), 2);
        $currency = strtoupper((string) ($matchedRate['shipping_amount']['currency'] ?? $validated['currency']));

        if ($matchedRate && isset($matchedRate['shipping_amount'])) {
            $rawRate['shipping_amount'] = $matchedRate['shipping_amount'];
        }

        $shipment->fill([
            'selected_rate_id' => $rateId,
            'selected_rate_carrier' => $validated['carrier_name'],
            'selected_rate_service_code' => $validated['service_code'],
            'selected_rate_service' => $validated['service_name'] ?? $validated['service_code'],
            'selected_rate_delivery_days' => $validated['delivery_days'] ?? null,
            'selected_rate_eta' => $validated['eta'] ?? null,
            'selected_rate_base_amount' => $baseAmount,
            'selected_rate_amount' => $displayAmount,
            'selected_rate_currency' => $currency,
            'selected_rate_margin_percent' => $marginPercent,
            'selected_rate_raw' => Arr::wrap($rawRate),
            'status' => Shipment::STATUS_PENDING_PAYMENT,
        ]);

        $shipment->save();

        return response()->json([
            'shipment_id' => $shipment->id,
            'status' => $shipment->status,
            'selected_rate_id' => $shipment->selected_rate_id,
        ]);
    }

    private function buildShipEngineRatesPayload(Shipment $shipment, array $validated, array $rawRate): array
    {
        $weightPounds = max(0.01, round(($shipment->weight_oz ?? 0) / 16, 4));

        $dimensions = $this->buildDimensionsPayload($shipment);
        if (! $dimensions) {
            $dimensions = $this->extractDimensionsFromRate($rawRate);
        }

        $packageCode = $shipment->package_code
            ?: Arr::get($rawRate, 'package_details.package_code')
            ?: Arr::get($rawRate, 'package_code')
            ?: Arr::get($rawRate, 'packages.0.package_code');

        if ($packageCode && str_contains(strtolower($packageCode), 'onerate')) {
            $packageCode = null;
        }

        $package = array_filter([
            'weight' => [
                'value' => $weightPounds,
                'unit' => 'pound',
            ],
            'package_code' => $packageCode ?: null,
            'dimensions' => $dimensions,
            'insured_value' => $this->buildInsuredValuePayload($shipment, $validated['currency']),
        ], fn ($value) => ! is_null($value) && $value !== []);

        $package['weight'] = $package['weight'] ?? [
            'value' => $weightPounds,
            'unit' => 'pound',
        ];

        $shipmentPayload = array_filter([
            'ship_to' => $this->buildShipToPayload($shipment),
            'ship_from' => $this->buildShipFromPayload($shipment),
            'confirmation' => 'none',
            'packages' => [$package],
            'ship_date' => optional($shipment->ship_date)->toDateString(),
        ], fn ($value) => ! is_null($value));

        $rateOptions = array_filter([
            'carrier_ids' => array_values(array_filter([(string) Arr::get($rawRate, 'carrier_id')])),
            'service_codes' => [$validated['service_code']],
            'rate_type' => 'check',
        ]);

        $payload = [
            'rate_options' => $rateOptions,
        ];

        if ($shipment->ship_engine_shipment_id) {
            $payload['shipment_id'] = $shipment->ship_engine_shipment_id;
        } else {
            $payload['shipment'] = $shipmentPayload;
        }

        return $payload;
    }

    private function extractDimensionsFromRate(array $rawRate): ?array
    {
        $dimensionCandidates = [
            Arr::get($rawRate, 'package_details.dimensions'),
            Arr::get($rawRate, 'package_details.package_dimensions'),
            Arr::get($rawRate, 'packages.0.dimensions'),
            Arr::get($rawRate, 'packages.0.package_dimensions'),
            Arr::get($rawRate, 'dimensions'),
        ];

        foreach ($dimensionCandidates as $dimensions) {
            if (! is_array($dimensions) || empty($dimensions)) {
                continue;
            }

            $length = $this->parseDimensionValue($dimensions, ['length', 'length_in', 'inner_length']);
            $width = $this->parseDimensionValue($dimensions, ['width', 'width_in', 'inner_width']);
            $height = $this->parseDimensionValue($dimensions, ['height', 'height_in', 'inner_height']);
            $unit = strtoupper((string) ($dimensions['unit'] ?? $dimensions['unitOfMeasure'] ?? 'inch'));

            if ($length && $width && $height) {
                return [
                    'unit' => $unit,
                    'length' => $length,
                    'width' => $width,
                    'height' => $height,
                ];
            }
        }

        return null;
    }

    private function parseDimensionValue(array $dimensions, array $keys): ?float
    {
        foreach ($keys as $key) {
            if (! array_key_exists($key, $dimensions)) {
                continue;
            }

            $value = $dimensions[$key];
            if (is_numeric($value)) {
                $float = (float) $value;
                if ($float > 0) {
                    return $float;
                }
            }
        }

        return null;
    }

    private function buildShipToPayload(Shipment $shipment): array
    {
        return array_filter([
            'name' => $shipment->to_name,
            'address_line1' => $shipment->to_address1,
            'address_line2' => $shipment->to_address2,
            'city_locality' => $shipment->to_city,
            'state_province' => $shipment->to_state,
            'postal_code' => $shipment->to_postal_code,
            'country_code' => strtoupper($shipment->to_country_code ?? 'US'),
            'address_residential_indicator' => 'unknown',
        ], fn ($value) => ! is_null($value) && $value !== '');
    }

    private function buildShipFromPayload(Shipment $shipment): array
    {
        $snapshot = $shipment->ship_from_snapshot ?? [];

        if (! is_array($snapshot) || empty($snapshot)) {
            $snapshot = array_filter(config('shipengine.ship_from') ?? []);
        }

        return array_filter([
            'name' => Arr::get($snapshot, 'name'),
            'phone' => Arr::get($snapshot, 'phone'),
            'company_name' => Arr::get($snapshot, 'company_name'),
            'address_line1' => Arr::get($snapshot, 'address_line1'),
            'address_line2' => Arr::get($snapshot, 'address_line2'),
            'city_locality' => Arr::get($snapshot, 'city_locality'),
            'state_province' => Arr::get($snapshot, 'state_province'),
            'postal_code' => Arr::get($snapshot, 'postal_code'),
            'country_code' => strtoupper(Arr::get($snapshot, 'country_code', 'US')),
            'address_residential_indicator' => Arr::get($snapshot, 'address_residential_indicator', 'unknown'),
        ], fn ($value) => ! is_null($value) && $value !== '');
    }

    private function buildDimensionsPayload(Shipment $shipment): ?array
    {
        if (is_null($shipment->length_in) || is_null($shipment->width_in) || is_null($shipment->height_in)) {
            return null;
        }

        return [
            'unit' => 'inch',
            'length' => (float) $shipment->length_in,
            'width' => (float) $shipment->width_in,
            'height' => (float) $shipment->height_in,
        ];
    }

    private function buildInsuredValuePayload(Shipment $shipment, string $currency): ?array
    {
        if (is_null($shipment->insurance_value)) {
            return null;
        }

        return [
            'currency' => strtoupper($shipment->selected_rate_currency ?? $currency ?? 'USD'),
            'amount' => (float) $shipment->insurance_value,
        ];
    }

    private function selectRateCandidate(array $rates, string $serviceCode, ?string $carrierId): array
    {
        $filteredRates = array_values(array_filter($rates, fn ($rate) => is_array($rate) && ! empty($rate)));
        $first = $filteredRates[0] ?? null;

        foreach ($filteredRates as $rate) {
            $candidateService = Arr::get($rate, 'service_code') ?? Arr::get($rate, 'serviceCode');
            $candidateCarrier = Arr::get($rate, 'carrier_id') ?? Arr::get($rate, 'carrierId');
            $candidateRateId = Arr::get($rate, 'rate_id') ?? Arr::get($rate, 'rateId');

            $matchesService = $candidateService === $serviceCode;
            $matchesCarrier = $carrierId ? ($candidateCarrier === $carrierId) : true;

            if ($matchesService && $matchesCarrier && ! empty($candidateRateId)) {
                return [(string) $candidateRateId, $rate];
            }
        }

        if ($first) {
            $fallbackRateId = Arr::get($first, 'rate_id') ?? Arr::get($first, 'rateId');

            return [$fallbackRateId ? (string) $fallbackRateId : null, $first];
        }

        return [null, null];
    }

    private function extractRatesFromPayload(array $payload): array
    {
        if (! is_array($payload) || empty($payload)) {
            return [];
        }

        if (isset($payload['rate_response']['rates']) && is_array($payload['rate_response']['rates'])) {
            return array_values(array_filter($payload['rate_response']['rates'], fn ($rate) => is_array($rate)));
        }

        if (isset($payload['rates']) && is_array($payload['rates'])) {
            return array_values(array_filter($payload['rates'], fn ($rate) => is_array($rate)));
        }

        if (isset($payload['response']) && is_array($payload['response'])) {
            return array_values(array_filter($payload['response'], fn ($rate) => is_array($rate)));
        }

        if (array_is_list($payload)) {
            return array_values(array_filter($payload, fn ($rate) => is_array($rate)));
        }

        return [];
    }

    private function findMatchingRate(array $rates, ?string $rateId, string $serviceCode, ?string $carrierId): ?array
    {
        foreach ($rates as $rate) {
            $candidateRateId = Arr::get($rate, 'rate_id') ?? Arr::get($rate, 'rateId');

            if ($rateId && $candidateRateId && (string) $candidateRateId === (string) $rateId) {
                return $rate;
            }
        }

        foreach ($rates as $rate) {
            $candidateService = Arr::get($rate, 'service_code') ?? Arr::get($rate, 'serviceCode');

            if ($candidateService !== $serviceCode) {
                continue;
            }

            $candidateCarrier = Arr::get($rate, 'carrier_id') ?? Arr::get($rate, 'carrierId');

            if ($carrierId && $candidateCarrier && (string) $candidateCarrier !== (string) $carrierId) {
                continue;
            }

            return $rate;
        }

        return $rates[0] ?? null;
    }

    private function determineBaseAmount(?array $rate, float $fallback): float
    {
        if (! $rate) {
            return round($fallback, 2);
        }

        $amount = Arr::get($rate, 'shipping_amount.amount')
            ?? Arr::get($rate, 'shippingAmount.amount')
            ?? Arr::get($rate, 'shipping_amount')
            ?? Arr::get($rate, 'amount');

        if (is_numeric($amount)) {
            return round((float) $amount, 2);
        }

        return round($fallback, 2);
    }

    private function shipEngineErrorResponse(RequestException $exception): JsonResponse
    {
        $status = $exception->response?->status() ?? 500;
        $body = $exception->response?->json();
        $messages = [];

        if (is_array($body)) {
            if (! empty($body['message'])) {
                $messages[] = $body['message'];
            }

            if (! empty($body['errors']) && is_array($body['errors'])) {
                foreach ($body['errors'] as $error) {
                    if (is_string($error)) {
                        $messages[] = $error;
                    } elseif (is_array($error) && isset($error['message'])) {
                        $messages[] = $error['message'];
                    }
                }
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
}
