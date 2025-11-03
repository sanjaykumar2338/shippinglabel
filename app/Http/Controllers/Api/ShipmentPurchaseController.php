<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PurchaseShipmentRequest;
use App\Models\Shipment;
use App\Services\ShipEngine\ShipEngineClient;
use App\Services\Stripe\StripeClientFactory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Stripe\Exception\ApiErrorException;

class ShipmentPurchaseController extends Controller
{
    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
    ) {
    }

    public function store(PurchaseShipmentRequest $request, Shipment $shipment): JsonResponse
    {
        $user = $request->user();

        if ($shipment->user_id !== $user->id) {
            abort(403, 'You do not have access to this shipment.');
        }

        $validated = $request->validated();

        $stripeSecret = config('services.stripe.secret');

        if (empty($stripeSecret)) {
            return response()->json([
                'status' => 'error',
                'messages' => ['Stripe secret key is not configured.'],
            ], 500);
        }

        $stripe = $this->stripeClientFactory->make($stripeSecret);

        try {
            $paymentIntent = $stripe->paymentIntents->retrieve($validated['payment_intent_id']);
        } catch (ApiErrorException $exception) {
            return response()->json([
                'status' => 'error',
                'messages' => [$exception->getMessage()],
            ], 422);
        }

        if ($paymentIntent->status !== 'succeeded') {
            return response()->json([
                'status' => 'error',
                'messages' => ['Payment has not been completed. Please confirm the transaction in Stripe before purchasing the label.'],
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

        $labelPayload = [];

        if (! empty($validated['label_format'])) {
            $labelPayload['label_format'] = $validated['label_format'];
        }

        try {
            $labelResponse = $client->purchaseLabel($validated['rate_id'], $labelPayload)->throw();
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

        $labelData = $labelResponse->json();

        $shipment->forceFill([
            'status' => Shipment::STATUS_LABEL_PURCHASED,
            'stripe_payment_status' => $paymentIntent->status,
            'stripe_payment_intent_id' => $paymentIntent->id,
            'selected_rate_id' => $validated['rate_id'],
            'label_id' => Arr::get($labelData, 'label_id'),
            'label_download_url' => Arr::get($labelData, 'label_download.href'),
            'tracking_number' => Arr::get($labelData, 'tracking_number'),
            'purchased_at' => Carbon::now(),
        ])->save();

        return response()->json([
            'status' => 'success',
            'label_id' => $shipment->label_id,
            'tracking_number' => $shipment->tracking_number,
            'label_download_url' => $shipment->label_download_url,
        ]);
    }
}
