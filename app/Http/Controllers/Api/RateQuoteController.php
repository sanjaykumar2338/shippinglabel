<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RateQuoteRequest;
use App\Models\ShipFromAddress;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ShipEngine\ShipEngineClient;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class RateQuoteController extends Controller
{
    public function __invoke(RateQuoteRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        try {
            $client = ShipEngineClient::make();
        } catch (\RuntimeException $exception) {
            return response()->json([
                'status' => 'error',
                'messages' => [$exception->getMessage()],
            ], 500);
        }

        $addressData = [];
        $addressStatus = 'skipped';
        $addressValidationMessages = [];

        if ($this->shouldValidateAddress($validated['to_address'])) {
            $addressValidationPayload = $this->buildAddressValidationPayload($validated['to_address']);

            try {
                $addressResponse = $client->validateAddress($addressValidationPayload)->throw();
            } catch (RequestException $exception) {
                return $this->errorResponse($exception);
            }

            $addressData = $addressResponse->json()[0] ?? [];
            $addressStatus = $addressData['status'] ?? 'error';

            if ($addressStatus === 'error') {
                $addressValidationMessages = Arr::pluck($addressData['messages'] ?? [], 'message');

                Log::warning('Ship to address validation failed; proceeding with provided values.', [
                    'user_id' => $user->id,
                    'ship_to' => $validated['to_address'],
                    'validation_messages' => $addressValidationMessages,
                ]);

                $addressData = [];
                $addressStatus = 'failed';
            }
        }

        $shipTo = $this->buildShipToAddress($validated['to_address'], $addressData);
        [$shipFrom, $shipFromModel] = $this->resolveShipFromAddress($user, $validated['ship_from_address_id'] ?? null);
        $rateRequestPayload = $this->buildRateEstimatePayload($shipTo, $shipFrom, $validated);

        Log::info('Rate quote validated payload', [
            'user_id' => $user->id,
            'ship_from_address_id' => $validated['ship_from_address_id'] ?? null,
            'to_address' => $validated['to_address'],
            'package' => $validated['package'],
            'selected' => $validated['selected'] ?? null,
        ]);

        Log::info('ShipEngine rate estimate request', [
            'user_id' => $user->id,
            'payload' => $rateRequestPayload,
        ]);

        try {
            $rateResponse = $client->estimateRates($rateRequestPayload)->throw();
        } catch (RequestException $exception) {
            return $this->errorResponse($exception);
        }

        try {
            $rateData = $rateResponse->json();
            $rates = Arr::get($rateData, 'rate_response.rates');

            if (! is_array($rates) || empty($rates)) {
                if (is_array($rateData) && $this->arrayIsList($rateData)) {
                    $rates = $rateData;
                } elseif (isset($rateData['rates']) && is_array($rateData['rates'])) {
                    $rates = $rateData['rates'];
                } else {
                    $rates = [];
                }
            }

            if (empty($rates)) {
                $this->storeShipmentDraft(
                    $user->shipments(),
                    $shipTo,
                    $shipFrom,
                    $shipFromModel,
                    $validated,
                    $rateRequestPayload,
                    $rateData
                );

                return response()->json([
                    'currency' => 'USD',
                    'results' => [],
                    'messages' => ['No rates available for these inputs.'],
                    'validation_status' => $addressStatus,
                    'validation_messages' => $addressValidationMessages,
                ]);
            }

            $marginPercent = (float) (optional($user->customer)->margin_percent ?? 0);

            $results = collect($rates)->map(
                fn (array $rate) => $this->transformRate($rate, $marginPercent)
            )->values()->all();

            $currency = strtoupper(Arr::get($rates, '0.shipping_amount.currency', 'USD'));

            $shipment = $this->storeShipmentDraft(
                $user->shipments(),
                $shipTo,
                $shipFrom,
                $shipFromModel,
                $validated,
                $rateRequestPayload,
                $rateData
            );

            return response()->json([
                'currency' => $currency,
                'results' => $results,
                'validation_status' => $addressStatus,
                'validation_messages' => $addressValidationMessages,
                'shipment_id' => $shipment->id,
            ]);

        } catch (\Exception $exception) {
            // This will catch any errors from transformRate, storeShipmentDraft, etc.
            Log::error('Failed to process and store ShipEngine rates', [
                'user_id' => $user->id,
                'error_message' => $exception->getMessage(),
                'trace' => $exception->getTraceAsString(),
            ]);

            // Return a generic error response instead of crashing
            return response()->json([
                'status' => 'error',
                'messages' => ['An internal error occurred while processing shipping rates.'],
            ], 500);
        }
        // --- END: Added General Error Handling ---
    }

    private function buildAddressValidationPayload(array $address): array
    {
        $countryCode = $address['country_code'] ?? null;

        return array_filter([
            'name' => $address['name'] ?? null,
            'company_name' => $address['company'] ?? null,
            'address_line1' => $address['address1'] ?? null,
            'address_line2' => $address['address2'] ?? null,
            'city_locality' => $address['city'] ?? null,
            'state_province' => $address['state'] ?? null,
            'postal_code' => $address['postal_code'] ?? null,
            'phone' => $address['phone'] ?? null,
            'country_code' => $countryCode ? strtoupper($countryCode) : null,
        ], fn ($value) => ! is_null($value) && $value !== '');
    }

    private function buildShipToAddress(array $address, array $validation): array
    {
        $normalized = $validation['normalized_address'] ?? $validation['matched_address'] ?? null;
        $countryCode = $normalized['country_code'] ?? ($address['country_code'] ?? null);

        return array_filter([
            'name' => $address['name'] ?? null,
            'company_name' => $normalized['company_name'] ?? ($address['company'] ?? null),
            'address_line1' => $normalized['address_line1'] ?? ($address['address1'] ?? null),
            'address_line2' => $normalized['address_line2'] ?? ($address['address2'] ?? null),
            'city_locality' => $normalized['city_locality'] ?? ($address['city'] ?? null),
            'state_province' => $normalized['state_province'] ?? ($address['state'] ?? null),
            'postal_code' => $normalized['postal_code'] ?? ($address['postal_code'] ?? null),
            'phone' => $normalized['phone'] ?? ($address['phone'] ?? null),
            'email' => $address['email'] ?? null,
            'country_code' => $countryCode ? strtoupper($countryCode) : null,
            'address_residential_indicator' => $normalized['address_residential_indicator'] ?? 'unknown',
        ], fn ($value) => ! is_null($value) && $value !== '');
    }

    private function shouldValidateAddress(array $address): bool
    {
        $requiredFields = ['address1', 'city', 'state', 'postal_code', 'country_code'];

        foreach ($requiredFields as $field) {
            $value = $address[$field] ?? null;
            if (is_null($value) || trim((string) $value) === '') {
                return false;
            }
        }

        return true;
    }

    private function buildRateEstimatePayload(array $shipTo, array $shipFrom, array $validated): array
    {
        $package = $this->buildPackagePayload($validated['package']);

        $carrierId = (string) Arr::get($validated, 'selected.carrier_id');
        if ($carrierId === '') {
            throw ValidationException::withMessages([
                'selected.carrier_id' => 'Select a carrier before requesting rates.',
            ]);
        }

        $serviceCode = (string) Arr::get($validated, 'selected.service_code');
        if ($serviceCode === '') {
            throw ValidationException::withMessages([
                'selected.service_code' => 'Select a service before requesting rates.',
            ]);
        }

        $rateOptions = [
            'carrier_ids' => [$carrierId],
            'service_codes' => [$serviceCode],
        ];

        $shipFromPayload = array_filter([
            'name' => $shipFrom['name'] ?? null,
            'address_line1' => $shipFrom['address_line1'] ?? null,
            'address_line2' => $shipFrom['address_line2'] ?? null,
            'city_locality' => $shipFrom['city_locality'] ?? null,
            'state_province' => $shipFrom['state_province'] ?? null,
            'postal_code' => $shipFrom['postal_code'] ?? null,
            'country_code' => strtoupper($shipFrom['country_code'] ?? ''),
            'address_residential_indicator' => $shipFrom['address_residential_indicator'] ?? 'unknown',
        ], fn ($value) => $value !== null && $value !== '');

        $shipToPayload = array_filter([
            'name' => $shipTo['name'] ?? null,
            'address_line1' => $shipTo['address_line1'] ?? null,
            'address_line2' => $shipTo['address_line2'] ?? null,
            'city_locality' => $shipTo['city_locality'] ?? null,
            'state_province' => $shipTo['state_province'] ?? null,
            'postal_code' => $shipTo['postal_code'] ?? null,
            'country_code' => strtoupper($shipTo['country_code'] ?? ''),
            'address_residential_indicator' => $shipTo['address_residential_indicator'] ?? 'unknown',
        ], fn ($value) => $value !== null && $value !== '');

        $shipment = [
            'validate_address' => 'no_validation',
            'ship_from' => $shipFromPayload,
            'ship_to' => $shipToPayload,
            'packages' => [
                array_filter([
                    'weight' => $package['weight'],
                    'dimensions' => $package['dimensions'] ?? null,
                    'package_code' => $package['package_code'] ?? null,
                ], fn ($value) => ! is_null($value)),
            ],
        ];

        if (! empty($validated['ship_date'])) {
            $shipment['ship_date'] = Carbon::parse($validated['ship_date'])->toDateString();
        }

        $fallbackPayload = array_filter([
            'carrier_ids' => $rateOptions['carrier_ids'],
            'service_codes' => $rateOptions['service_codes'],
            'from_country_code' => $shipFromPayload['country_code'] ?? null,
            'from_postal_code' => $shipFromPayload['postal_code'] ?? null,
            'from_state_province' => $shipFromPayload['state_province'] ?? null,
            'from_city_locality' => $shipFromPayload['city_locality'] ?? null,
            'to_country_code' => $shipToPayload['country_code'] ?? null,
            'to_postal_code' => $shipToPayload['postal_code'] ?? null,
            'to_state_province' => $shipToPayload['state_province'] ?? null,
            'to_city_locality' => $shipToPayload['city_locality'] ?? null,
            'weight' => $package['weight'],
            'dimensions' => $package['dimensions'] ?? null,
            'address_residential_indicator' => $shipToPayload['address_residential_indicator'] ?? 'unknown',
        ], fn ($value) => ! is_null($value));

        return array_merge($fallbackPayload, [
            'rate_options' => $rateOptions,
            'shipment' => $shipment,
        ]);
    }

    private function buildPackagePayload(array $package): array
    {
        $weightLb = (float) ($package['weight_lb'] ?? 0);
        $weightOz = (float) ($package['weight_oz'] ?? 0);
        $totalPounds = round($weightLb + ($weightOz / 16), 4);

        if ($totalPounds <= 0) {
            throw ValidationException::withMessages([
                'package.weight_lb' => 'Weight is required and must be greater than zero.',
            ]);
        }

        $length = (float) ($package['length_in'] ?? 0);
        $width = (float) ($package['width_in'] ?? 0);
        $height = (float) ($package['height_in'] ?? 0);

        $isCustom = ($package['type'] ?? 'custom') === 'custom';

        if ($isCustom && ($length <= 0 || $width <= 0 || $height <= 0)) {
            throw ValidationException::withMessages([
                'package.length_in' => 'Package dimensions are required and must be greater than zero.',
            ]);
        }

        $payload = [
            'weight' => [
                'value' => $totalPounds,
                'unit' => 'pound',
            ],
        ];

        if ($isCustom || ($length > 0 && $width > 0 && $height > 0)) {
            $payload['dimensions'] = [
                'unit' => 'inch',
                'length' => $length,
                'width' => $width,
                'height' => $height,
            ];
        }

        if (! $isCustom && ! empty($package['package_code'])) {
            $payload['package_code'] = $package['package_code'];
        }

        return $payload;
    }

    /**
     * @return array{0: array, 1: ?ShipFromAddress}
     */
    private function resolveShipFromAddress(User $user, ?int $addressId): array
    {
        $address = null;

        if ($addressId) {
            $address = $user->shipFromAddresses()->whereKey($addressId)->first();
        }

        if (! $address) {
            $address = $user->shipFromAddresses()
                ->orderByDesc('is_default')
                ->orderBy('created_at')
                ->first();
        }

        if ($address) {
            return [$this->formatShipFromAddress($address), $address];
        }

        return [$this->fallbackShipFromAddress(), null];
    }

    private function transformRate(array $rate, float $marginPercent): array
    {
        $basePrice = (float) Arr::get($rate, 'shipping_amount.amount', 0);
        $displayPrice = round($basePrice * (1 + ($marginPercent / 100)), 2);

        return [
            'carrier_name' => Arr::get($rate, 'carrier_friendly_name') ?? Arr::get($rate, 'carrier_name'),
            'service_code' => Arr::get($rate, 'service_code'),
            'service_name' => Arr::get($rate, 'service_type') ?? Arr::get($rate, 'service_name'),
            'delivery_days' => Arr::get($rate, 'delivery_days'),
            'eta' => Arr::get($rate, 'estimated_delivery_date'),
            'currency' => strtoupper(Arr::get($rate, 'shipping_amount.currency', 'USD')),
            'base_price' => round($basePrice, 2),
            'margin_percent' => $marginPercent,
            'display_price' => $displayPrice,
            'rate_id' => Arr::get($rate, 'rate_id'),
            'carrier_id' => Arr::get($rate, 'carrier_id'),
            'carrier_code' => Arr::get($rate, 'carrier_code'),
        ];
    }

    private function formatShipFromAddress(ShipFromAddress $address): array
    {
        return array_filter([
            'name' => $address->name,
            'phone' => $address->phone,
            'company_name' => $address->company,
            'address_line1' => $address->address_line1,
            'address_line2' => $address->address_line2,
            'city_locality' => $address->city,
            'state_province' => $address->state,
            'postal_code' => $address->postal_code,
            'country_code' => strtoupper($address->country_code),
            'address_residential_indicator' => $address->is_residential ? 'yes' : 'no',
        ], fn ($value) => ! is_null($value) && $value !== '');
    }

    private function fallbackShipFromAddress(): array
    {
        return array_filter(config('shipengine.ship_from') ?? []);
    }

    private function storeShipmentDraft(HasMany $relationship, array $shipTo, array $shipFrom, ?ShipFromAddress $shipFromModel, array $validated, array $rateRequestPayload, array $rateResponseData)
    {
        $package = $validated['package'];
        $weightOunces = round((($package['weight_lb'] ?? 0) * 16) + ($package['weight_oz'] ?? 0), 2);

        $toAddress1 = $shipTo['address_line1'] ?? ($validated['to_address']['address1'] ?? '');
        $toAddress2 = $shipTo['address_line2'] ?? ($validated['to_address']['address2'] ?? null);
        $toCity = $shipTo['city_locality'] ?? ($validated['to_address']['city'] ?? '');
        $toState = $shipTo['state_province'] ?? ($validated['to_address']['state'] ?? '');
        $toPostalCode = $shipTo['postal_code'] ?? ($validated['to_address']['postal_code'] ?? '');
        $toCountry = $shipTo['country_code'] ?? ($validated['to_address']['country_code'] ?? '');

        $shipmentData = [
            'to_name' => $shipTo['name'] ?? null,
            'to_address1' => $toAddress1 !== null ? trim((string) $toAddress1) : '',
            'to_address2' => $toAddress2 !== null ? trim((string) $toAddress2) : null,
            'to_city' => $toCity !== null ? trim((string) $toCity) : '',
            'to_state' => $toState !== null ? trim((string) $toState) : '',
            'to_postal_code' => $toPostalCode !== null ? trim((string) $toPostalCode) : '',
            'to_country_code' => strtoupper($toCountry ?: ''),
            'weight_oz' => $weightOunces,
            'length_in' => array_key_exists('length_in', $package) ? (float) $package['length_in'] : null,
            'width_in' => array_key_exists('width_in', $package) ? (float) $package['width_in'] : null,
            'height_in' => array_key_exists('height_in', $package) ? (float) $package['height_in'] : null,
            'package_code' => $package['type'] === 'preset' ? $package['package_code'] : null,
            'ship_date' => ! empty($validated['ship_date']) ? Carbon::parse($validated['ship_date']) : null,
            'insurance_value' => isset($validated['insurance']) ? (float) $validated['insurance'] : null,
            'ship_from_address_id' => $shipFromModel?->id,
            'ship_from_snapshot' => ! empty($shipFrom) ? $shipFrom : null,
            'ship_engine_shipment_id' => null,
            'ship_engine_rate_request_id' => null,
            'raw_rates' => [
                'request' => $rateRequestPayload,
                'response' => $rateResponseData,
                'selection' => Arr::only($validated['selected'] ?? [], [
                    'carrier_id',
                    'carrier_code',
                    'service_code',
                    'package_code',
                ]),
            ],
            'status' => Shipment::STATUS_DRAFT,
        ];

        return $relationship->create($shipmentData);
    }

    private function errorResponse(RequestException $exception): JsonResponse
    {
        $status = $exception->response?->status() ?? 500;
        $body = $exception->response?->json();
        $messages = [];

        Log::warning('ShipEngine rate estimate error', [
            'status' => $status,
            'body' => $body,
            'exception_message' => $exception->getMessage(),
        ]);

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

    private function arrayIsList(array $array): bool
    {
        $expectedKeys = range(0, count($array) - 1);

        return $expectedKeys === array_keys($array);
    }
}
