<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddressValidationRequest;
use App\Services\ShipEngine\ShipEngineClient;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;

class AddressValidationController extends Controller
{
    public function __invoke(AddressValidationRequest $request): JsonResponse
    {
        $payload = $request->validated();

        $shipEnginePayload = array_filter([
            'name' => $payload['name'] ?? null,
            'address_line1' => $payload['address1'],
            'address_line2' => $payload['address2'] ?? null,
            'city_locality' => $payload['city'],
            'state_province' => $payload['state'],
            'postal_code' => $payload['postal_code'],
            'country_code' => strtoupper($payload['country_code']),
        ], fn ($value) => ! is_null($value) && $value !== '');

        try {
            $client = ShipEngineClient::make();
        } catch (\RuntimeException $exception) {
            return response()->json([
                'status' => 'error',
                'messages' => [$exception->getMessage()],
            ], 500);
        }

        try {
            $response = $client->validateAddress($shipEnginePayload)->throw();
        } catch (RequestException $exception) {
            return response()->json([
                'status' => 'error',
                'messages' => [$exception->getMessage()],
            ], $exception->response?->status() ?? 500);
        }

        $data = $response->json()[0] ?? [];

        $messages = collect($data['messages'] ?? [])
            ->map(fn ($message) => is_array($message) ? Arr::get($message, 'message', $message) : $message)
            ->all();

        return response()->json([
            'status' => $data['status'] ?? 'warning',
            'normalized' => $data['normalized_address'] ?? $data['matched_address'] ?? null,
            'messages' => $messages,
        ]);
    }
}
