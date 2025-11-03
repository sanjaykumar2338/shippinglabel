<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreatePaymentIntentRequest;
use App\Models\Shipment;
use Illuminate\Http\JsonResponse;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

class ShipmentPaymentController extends Controller
{
    public function store(CreatePaymentIntentRequest $request, Shipment $shipment): JsonResponse
    {
        $user = $request->user();

        if ($shipment->user_id !== $user->id) {
            abort(403, 'You do not have access to this shipment.');
        }

        if ($shipment->status !== Shipment::STATUS_PENDING_PAYMENT) {
            return response()->json([
                'status' => 'error',
                'messages' => ['This shipment is not ready for payment. Please select a rate first.'],
            ], 422);
        }

        if (is_null($shipment->selected_rate_amount) || $shipment->selected_rate_amount <= 0) {
            return response()->json([
                'status' => 'error',
                'messages' => ['Selected rate amount is missing. Please select a rate again.'],
            ], 422);
        }

        $displayAmount = (float) $shipment->selected_rate_amount;
        $currency = strtoupper($shipment->selected_rate_currency ?? 'USD');
        $amountCents = (int) round($displayAmount * 100);

        if ($amountCents < 50) {
            return response()->json([
                'status' => 'error',
                'messages' => ['Stripe requires a minimum charge of $0.50 USD.'],
            ], 422);
        }

        $stripeSecret = config('services.stripe.secret');

        if (empty($stripeSecret)) {
            return response()->json([
                'status' => 'error',
                'messages' => ['Stripe secret key is not configured.'],
            ], 500);
        }

        $stripe = new StripeClient($stripeSecret);

        try {
            $paymentIntent = $stripe->paymentIntents->create([
                'amount' => $amountCents,
                'currency' => strtolower($currency),
                'metadata' => [
                    'shipment_id' => (string) $shipment->id,
                    'rate_id' => (string) ($shipment->selected_rate_id ?? ''),
                    'user_id' => (string) $user->id,
                ],
                'automatic_payment_methods' => [
                    'enabled' => true,
                ],
            ]);
        } catch (ApiErrorException $exception) {
            return response()->json([
                'status' => 'error',
                'messages' => [$exception->getMessage()],
            ], 422);
        }

        $shipment->forceFill([
            'stripe_payment_intent_id' => $paymentIntent->id,
            'stripe_payment_status' => $paymentIntent->status,
            'status' => Shipment::STATUS_PENDING_PAYMENT,
        ])->save();

        return response()->json([
            'client_secret' => $paymentIntent->client_secret,
            'amount' => $displayAmount,
            'currency' => $currency,
            'payment_intent_id' => $paymentIntent->id,
        ]);
    }
}
