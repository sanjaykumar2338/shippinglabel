<?php

namespace App\Services\Stripe;

use Stripe\StripeClient;

class StripeClientFactory
{
    public function make(string $secret): StripeClient
    {
        return new StripeClient($secret);
    }
}

