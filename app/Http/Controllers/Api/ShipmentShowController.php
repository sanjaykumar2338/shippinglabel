<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use Illuminate\Http\JsonResponse;

class ShipmentShowController extends Controller
{
    public function __invoke(Shipment $shipment): JsonResponse
    {
        $user = request()->user();

        if ($shipment->user_id !== ($user?->id)) {
            abort(403);
        }

        return response()->json([
            'id' => $shipment->id,
            'status' => $shipment->status,
            'label_download_url' => $shipment->label_download_url,
            'tracking_number' => $shipment->tracking_number,
        ]);
    }
}
