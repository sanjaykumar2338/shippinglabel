<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CustomerShipmentIndexController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $perPage = (int) ($validated['per_page'] ?? 10);
        $search = trim((string) ($validated['search'] ?? ''));

        $query = $user->shipments()->latest();

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('to_name', 'like', "%{$search}%")
                    ->orWhere('to_city', 'like', "%{$search}%")
                    ->orWhere('to_state', 'like', "%{$search}%")
                    ->orWhere('tracking_number', 'like', "%{$search}%")
                    ->orWhere('label_id', 'like', "%{$search}%");
            });
        }

        $paginator = $query->paginate($perPage)->withQueryString();

        $collection = $paginator->getCollection()->map(function (Shipment $shipment) {
            return [
                'id' => $shipment->id,
                'recipient' => $shipment->to_name ?: $shipment->to_city ?: 'Shipment #' . $shipment->id,
                'destination' => trim($shipment->to_city . ', ' . $shipment->to_state),
                'status' => $shipment->status,
                'status_label' => $this->statusLabel($shipment->status),
                'status_badge' => $this->statusBadge($shipment->status),
                'created_at' => $shipment->created_at?->toIso8601String(),
                'created_display' => $shipment->created_at?->timezone($shipment->user?->timezone ?? config('app.timezone', 'UTC'))->format('l, n/j/y g:i A T'),
                'tracking_number' => $shipment->tracking_number,
                'label_download_url' => $shipment->label_download_url,
                'needs_input' => in_array($shipment->status, [Shipment::STATUS_DRAFT, Shipment::STATUS_PENDING_PAYMENT, Shipment::STATUS_FAILED], true),
            ];
        });

        return response()->json([
            'data' => $collection,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
        ]);
    }

    private function statusLabel(?string $status): string
    {
        return match ($status) {
            Shipment::STATUS_DRAFT => 'Draft',
            Shipment::STATUS_PENDING_PAYMENT => 'Pending Payment',
            Shipment::STATUS_PURCHASING_LABEL => 'Processing',
            Shipment::STATUS_LABEL_PURCHASED => 'Completed',
            Shipment::STATUS_FAILED => 'Failed',
            default => Str::headline((string) $status),
        };
    }

    private function statusBadge(?string $status): string
    {
        return match ($status) {
            Shipment::STATUS_LABEL_PURCHASED => 'success',
            Shipment::STATUS_PENDING_PAYMENT => 'info',
            Shipment::STATUS_PURCHASING_LABEL => 'warning',
            Shipment::STATUS_FAILED => 'danger',
            default => 'secondary',
        };
    }
}

