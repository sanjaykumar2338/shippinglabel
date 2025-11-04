<?php

namespace App\Http\Requests;

use App\Models\ShipFromAddress;

class UpdateShipFromAddressRequest extends StoreShipFromAddressRequest
{
    public function authorize(): bool
    {
        /** @var ShipFromAddress|null $address */
        $address = $this->route('address');

        return $address && $this->user() && $address->user_id === $this->user()->id;
    }
}
