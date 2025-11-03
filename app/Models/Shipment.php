<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Shipment extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING_PAYMENT = 'pending_payment';
    public const STATUS_PURCHASING_LABEL = 'purchasing_label';
    public const STATUS_LABEL_PURCHASED = 'label_purchased';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'user_id',
        'to_name',
        'to_address1',
        'to_address2',
        'to_city',
        'to_state',
        'to_postal_code',
        'to_country_code',
        'weight_oz',
        'length_in',
        'width_in',
        'height_in',
        'package_code',
        'ship_date',
        'insurance_value',
        'ship_from_address_id',
        'ship_from_snapshot',
        'ship_engine_shipment_id',
        'ship_engine_rate_request_id',
        'raw_rates',
        'status',
        'selected_rate_id',
        'selected_rate_carrier',
        'selected_rate_service_code',
        'selected_rate_service',
        'selected_rate_base_amount',
        'selected_rate_amount',
        'selected_rate_currency',
        'selected_rate_margin_percent',
        'selected_rate_eta',
        'selected_rate_delivery_days',
        'selected_rate_raw',
        'stripe_payment_intent_id',
        'stripe_payment_status',
        'label_id',
        'label_download_url',
        'tracking_number',
        'purchased_at',
    ];

    protected $casts = [
        'weight_oz' => 'float',
        'length_in' => 'float',
        'width_in' => 'float',
        'height_in' => 'float',
        'ship_date' => 'date',
        'insurance_value' => 'float',
        'raw_rates' => 'array',
        'selected_rate_base_amount' => 'float',
        'selected_rate_amount' => 'float',
        'selected_rate_margin_percent' => 'float',
        'selected_rate_eta' => 'datetime',
        'selected_rate_delivery_days' => 'integer',
        'selected_rate_raw' => 'array',
        'ship_from_snapshot' => 'array',
        'purchased_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
