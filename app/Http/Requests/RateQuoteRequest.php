<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RateQuoteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'ship_from_address_id' => [
                'nullable',
                'integer',
                Rule::exists('ship_from_addresses', 'id')->where('user_id', $this->user()?->id ?? 0),
            ],
            'selected.carrier_id' => ['required', 'string', 'max:255'],
            'selected.carrier_code' => ['nullable', 'string', 'max:255'],
            'selected.service_code' => ['required', 'string', 'max:255'],
            'selected.package_code' => ['nullable', 'string', 'max:255'],
            'to_address.name' => ['nullable', 'string', 'max:120'],
            'to_address.address1' => ['nullable', 'string', 'max:255'],
            'to_address.address2' => ['nullable', 'string', 'max:255'],
            'to_address.city' => ['nullable', 'string', 'max:120'],
            'to_address.state' => ['nullable', 'string', 'max:50'],
            'to_address.postal_code' => ['nullable', 'string', 'max:20'],
            'to_address.company' => ['nullable', 'string', 'max:255'],
            'to_address.phone' => ['nullable', 'string', 'max:30'],
            'to_address.email' => ['nullable', 'email', 'max:255'],
            'to_address.country_code' => ['required', 'string', 'size:2'],
            'package.type' => ['required', 'in:preset,custom'],
            'package.weight_lb' => ['nullable', 'numeric', 'min:0'],
            'package.weight_oz' => ['nullable', 'numeric', 'min:0'],
            'package.length_in' => ['nullable', 'numeric', 'min:0.1', 'required_if:package.type,custom'],
            'package.width_in' => ['nullable', 'numeric', 'min:0.1', 'required_if:package.type,custom'],
            'package.height_in' => ['nullable', 'numeric', 'min:0.1', 'required_if:package.type,custom'],
            'package.package_code' => ['nullable', 'string', 'max:120', 'required_if:package.type,preset'],
            'ship_date' => ['nullable', 'date'],
            'insurance' => ['nullable', 'numeric', 'min:0'],
            'rate_options.carrier_ids' => ['nullable', 'array', 'min:1'],
            'rate_options.carrier_ids.*' => ['string'],
            'rate_options.service_codes' => ['nullable', 'array', 'min:1'],
            'rate_options.service_codes.*' => ['string'],
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $weightLb = (float) ($this->input('package.weight_lb') ?? 0);
            $weightOz = (float) ($this->input('package.weight_oz') ?? 0);
            $totalOunces = ($weightLb * 16) + $weightOz;

            if ($totalOunces < 0.16) {
                $validator->errors()->add(
                    'package.weight_lb',
                    'Enter a package weight greater than zero.'
                );
            }

            $country = strtoupper((string) ($this->input('to_address.country_code') ?? ''));
            $postalCode = (string) ($this->input('to_address.postal_code') ?? '');

            if (in_array($country, ['US', 'CA'], true)) {
                if ($postalCode === '') {
                    $validator->errors()->add(
                        'to_address.postal_code',
                        'Enter a postal code for United States or Canada.'
                    );
                } elseif ($country === 'US' && ! preg_match('/^\d{5}(-\d{4})?$/', $postalCode)) {
                    $validator->errors()->add(
                        'to_address.postal_code',
                        'Enter a valid US ZIP code.'
                    );
                } elseif ($country === 'CA') {
                    $normalizedPostal = strtoupper(str_replace(' ', '', $postalCode));
                    if (! preg_match('/^[A-Z]\d[A-Z]\d[A-Z]\d$/', $normalizedPostal)) {
                        $validator->errors()->add(
                            'to_address.postal_code',
                            'Enter a valid Canadian postal code.'
                        );
                    }
                }
            }
        });
    }
}
