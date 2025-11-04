@extends('layouts.customer')

@section('title', (config('app.name', 'Ship Engine Portal') . ' | Rates'))

@section('content')
    <div class="flex-1 sm:p-[47px] p-[30px] mb-[4em]">
        <div class="css-sktjnm eaflell2" style="display: flex;flex-grow: 0;flex-shrink: 0;align-items: normal;justify-content: flex-start;flex-flow: wrap;">
            <div class="css-1imb4wm eaflell3" style="box-sizing: border-box;min-height: 1px;position: relative;width: 100%;flex: 0 0 100%;max-width: 100%;margin-left: 0%;right: auto;left: auto;">
                 <h1 class="text-4xl font-extrabold text-gray-900 mb-8">
                Create a Shipping Label
            </h1>
            </div>
        </div>

        <form id="rateQuoteForm" class="space-y-10">
            <div class="mb-[1.389em]">
                <div class="py-[6px]">
                    <h2 class="text-[1em] font-[600] text-[#333]">Ship To</h2>
                </div>
                <div class="space-y-5 rounded-[5px] bg-gradient-to-b from-[#fff] to-[#f7f7f7] shadow-sm mx-[-12px] px-[12px]">
                    <div class="grid gap-4 lg:grid-cols-2">
                        <div class="floating-label-wrapper relative">
                            <input
                                type="email"
                                name="to_email"
                                id="to_email"
                                placeholder=""
                                class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]"
                            >
                            <label class="floating-label large">Email (optional)</label>
                        </div>
                        <div class="floating-label-wrapper relative">
                            <input
                                type="text"
                                name="to_phone"
                                id="to_phone"
                                placeholder=""
                                class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]"
                            >
                            <label class="floating-label large">Phone (optional)</label>
                        </div>
                    </div>
                    <div class="grid gap-4 lg:grid-cols-2">
                        <div class="floating-label-wrapper relative">
                            <input
                                type="text"
                                name="to_name"
                                id="to_name"
                                placeholder=""
                                class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]"
                            >
                            <label class="floating-label large">Name</label>
                        </div>
                        <div class="floating-label-wrapper relative">
                            <input
                                type="text"
                                name="to_company"
                                id="to_company"
                                placeholder=""
                                class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]"
                            >
                            <label class="floating-label large">Company (optional)</label>
                        </div>
                    </div>
                    <div class="grid gap-4 lg:grid-cols-2">
                        <div class="floating-label-wrapper relative">
                            <input
                                type="text"
                                name="to_address1"
                                id="to_address1"
                                placeholder=""
                                class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]"
                            >
                            <label class="floating-label large">Address</label>
                        </div>
                        <div class="floating-label-wrapper relative">
                            <input
                                type="text"
                                name="to_address2"
                                id="to_address2"
                                placeholder=""
                                class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]"
                            >
                            <label class="floating-label large">Apt / Unit / Suite (optional)</label>
                        </div>
                    </div>
                    <div class="grid gap-4 lg:grid-cols-4">
                        <div class="floating-label-wrapper relative">
                            <input
                                type="text"
                                name="to_city"
                                id="to_city"
                                placeholder=""
                                class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]"
                            >
                            <label class="floating-label large">City</label>
                        </div>
                        <div class="floating-label-wrapper relative">
                            <input
                                type="text"
                                name="to_state"
                                id="to_state"
                                placeholder=""
                                class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]"
                            >
                            <label class="floating-label large">State / Province</label>
                        </div>
                        <div id="toPostalWrapper" class="floating-label-wrapper relative">
                            <input
                                type="text"
                                name="to_postal_code"
                                id="to_postal_code"
                                placeholder=""
                                class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]"
                            >
                            <label class="floating-label large">Zipcode</label>
                        </div>
                        <div class="floating-label-wrapper relative">
                            <select
                                name="to_country_code"
                                id="to_country_code"
                                class="peer floating-input appearance-none border-2 border-gray-300 focus:outline-none focus:border-[#00a9ff] px-4 pt-5 pb-2 rounded w-full bg-gradient-to-b from-[#fff] to-[#ebebeb] text-sm"
                            >
                                @foreach (collect(config('countries', []))->sortBy(fn ($name) => $name, SORT_NATURAL | SORT_FLAG_CASE) as $countryCode => $countryName)
                                    <option value="{{ $countryCode }}" @selected($countryCode === 'US')>{{ $countryName }}</option>
                                @endforeach
                            </select>
                            <label class="floating-label large">Country</label>
                            <div class="absolute right-[15px] top-0 h-full flex justify-center items-center pointer-events-none">
                                <i class="fa-solid fa-caret-down text-[1.3em] text-[#000]"></i>
                            </div>
                        </div>
                    </div>
                    <div class="border-t border-gray-200 pt-4 space-y-3">
                        <label class="flex items-start gap-3">
                            <input type="checkbox" id="enableReferenceFields" class="mt-1 h-4 w-4 rounded border-gray-300 text-[#00a9ff] focus:ring-[#00a9ff]">
                            <span>
                                <span class="block text-sm font-semibold text-gray-700">Rubber Stamps</span>
                                <span class="block text-xs text-gray-500">Print extra information on the label. Learn more</span>
                            </span>
                        </label>
                        <div id="referenceFields" class="grid gap-4 lg:grid-cols-2 hidden">
                            <div class="floating-label-wrapper relative">
                                <input
                                    type="text"
                                    name="reference_1"
                                    id="reference_1"
                                    placeholder=""
                                    class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]"
                                >
                                <label class="floating-label large">Rubber Stamp / Custom Reference 1</label>
                            </div>
                            <div class="floating-label-wrapper relative">
                                <input
                                    type="text"
                                    name="reference_2"
                                    id="reference_2"
                                    placeholder=""
                                    class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]"
                                >
                                <label class="floating-label large">Rubber Stamp / Custom Reference 2</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mb-[24px]">
                <div class="css-sktjnm eaflell2" style="display:flex;flex-grow:0;flex-shrink:0;align-items:normal;justify-content:flex-start;flex-flow:wrap;"><div class="css-1imb4wm eaflell3" style="box-sizing:border-box;min-height:1px;position:relative;width:100%;flex:0 0 100%;max-width:100%;margin-left:0%;right:auto;left:auto;"><div class="css-1fgaodw eaflel13" style="box-sizing:border-box;min-height:1px;position:relative;width:100%;flex:0 0 100%;max-width:100%;margin-left:0%;right:auto;left:auto;"><label class="css-lw7hge0 ehzsxdg11 text-[1em] font-[600] text-[#333] mb-0">Ship From</label></div></div></div>
                <div class="rounded-[5px] bg-gradient-to-b from-[#fff] to-[#f7f7f7] space-y-4 shadow-sm mx-[-12px] px-[12px]">
                    <div>

                        <select
                            id="ship_from_address_id"
                            name="ship_from_address_id"
                            class="w-full appearance-none border-2 border-gray-300 focus:outline-none focus:border-[#00a9ff] rounded px-4 py-[12px] bg-gradient-to-b from-[#fff] to-[#ebebeb] text-sm text-[#333]"
                        >
                            <option value="">Loading addresses...</option>
                        </select>
                    </div>
                    <div id="shipFromSummary" class="rounded bg-white px-4 py-3 text-sm text-gray-700 shadow-sm space-y-3">
                        <div id="shipFromSummaryContent" class="space-y-1">
                            <div class="text-sm text-gray-500">Select a saved address to see it here.</div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button
                                type="button"
                                id="editShipFromAddressButton"
                                class="hidden inline-flex items-center gap-2 rounded border border-[#00a9ff] px-3 py-1 text-xs font-semibold text-[#00a9ff] hover:bg-[#00a9ff] hover:text-white transition-colors"
                            >
                                <i class="fa-solid fa-pen-to-square"></i>
                                Edit Address
                            </button>
                            <button
                                type="button"
                                id="cancelEditShipFromAddressButton"
                                class="hidden inline-flex items-center gap-2 rounded border border-gray-300 px-3 py-1 text-xs font-semibold text-gray-600 hover:bg-gray-100 transition-colors"
                            >
                                <i class="fa-solid fa-xmark"></i>
                                Cancel Edit
                            </button>
                        </div>
                    </div>
                    <div id="shipFromFormContainer" class="hidden border-t border-gray-200 pt-4 space-y-4">
                        <div id="shipFromFormError" class="hidden text-sm text-red-600"></div>
                        <div class="grid gap-4 lg:grid-cols-2">
                            <div class="floating-label-wrapper relative">
                                <input type="text" data-ship-from-field="nickname" class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]" placeholder="">
                                <label class="floating-label large">Nickname (optional)</label>
                            </div>
                            <div class="floating-label-wrapper relative">
                                <input type="text" data-ship-from-field="name" class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]" placeholder="">
                                <label class="floating-label large">Contact Name</label>
                            </div>
                            <div class="floating-label-wrapper relative">
                                <input type="text" data-ship-from-field="company" class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]" placeholder="">
                                <label class="floating-label large">Company (optional)</label>
                            </div>
                            <div class="floating-label-wrapper relative">
                                <input type="text" data-ship-from-field="phone" class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]" placeholder="">
                                <label class="floating-label large">Phone (optional)</label>
                            </div>
                            <div class="floating-label-wrapper relative lg:col-span-2">
                                <input type="text" data-ship-from-field="address_line1" class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]" placeholder="">
                                <label class="floating-label large">Address Line 1</label>
                            </div>
                            <div class="floating-label-wrapper relative lg:col-span-2">
                                <input type="text" data-ship-from-field="address_line2" class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]" placeholder="">
                                <label class="floating-label large">Address Line 2 (optional)</label>
                            </div>
                            <div class="floating-label-wrapper relative">
                                <input type="text" data-ship-from-field="city" class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]" placeholder="">
                                <label class="floating-label large">City</label>
                            </div>
                            <div class="floating-label-wrapper relative">
                                <input type="text" data-ship-from-field="state" class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]" placeholder="">
                                <label class="floating-label large">State / Province</label>
                            </div>
                            <div class="floating-label-wrapper relative">
                                <input type="text" data-ship-from-field="postal_code" class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]" placeholder="">
                                <label class="floating-label large">Postal Code</label>
                            </div>
                            <div class="floating-label-wrapper relative">
                                <input type="text" data-ship-from-field="country_code" class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]" placeholder="" value="US">
                                <label class="floating-label large">Country</label>
                            </div>
                            <label class="flex items-center gap-2 lg:col-span-2">
                                <input type="checkbox" data-ship-from-field="is_residential" id="shipFromIsResidential" class="h-4 w-4 text-[#00a9ff] border-gray-300 rounded">
                                <span class="text-sm text-gray-700">Residential address</span>
                            </label>
                            <label class="flex items-center gap-2 lg:col-span-2">
                                <input type="checkbox" data-ship-from-field="make_default" id="shipFromMakeDefault" class="h-4 w-4 text-[#00a9ff] border-gray-300 rounded">
                                <span class="text-sm text-gray-700">Set as default Ship From address</span>
                            </label>
                        </div>
                        <div class="flex items-center justify-end gap-3">
                            <button
                                type="button"
                                id="cancelShipFromAddressButton"
                                class="inline-flex items-center rounded border border-gray-300 px-4 py-[10px] text-sm font-semibold text-gray-600 hover:bg-gray-100 transition-colors"
                            >
                                Cancel
                            </button>
                            <button
                                type="button"
                                id="saveShipFromAddressButton"
                                class="inline-flex items-center gap-2 rounded bg-[#00a9ff] px-4 py-[10px] text-sm font-semibold text-white hover:bg-[#008bd0] transition-colors"
                            >
                                <i class="fa-solid fa-floppy-disk"></i>
                                Save Address
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="mb-[1.389em] pt-[7px]">
                <div class="css-sktjnm eaflell2" style="display:flex;flex-grow:0;flex-shrink:0;align-items:normal;justify-content:flex-start;flex-flow:wrap;"><div class="css-1imb4wm eaflell3" style="box-sizing:border-box;min-height:1px;position:relative;width:100%;flex:0 0 100%;max-width:100%;margin-left:0%;right:auto;left:auto;"><div class="css-1fgaodw eaflel13" style="box-sizing:border-box;min-height:1px;position:relative;width:100%;flex:0 0 100%;max-width:100%;margin-left:0%;right:auto;left:auto;"><label class="css-lw7hge0 ehzsxdg11 text-[1em] font-[600] text-[#333] mb-0">Type of Packaging</label></div></div></div>
                <div class="space-y-4 rounded-[5px] bg-gradient-to-b from-[#fff] to-[#f7f7f7] shadow-sm mx-[-12px] px-[12px]">
                    <div>
                        <select
                            id="packageSelect"
                            class="w-full appearance-none border-2 border-gray-300 focus:outline-none focus:border-[#00a9ff] rounded px-4 py-[12px] bg-gradient-to-b from-[#fff] to-[#ebebeb] text-sm text-[#333]"
                        >
                            <option value="" selected disabled>Loading packages...</option>
                        </select>
                    </div>
                    <p id="packageHelp" class="text-xs text-gray-500">Select a package to continue.</p>
                </div>
            </div>

            <div class="mb-[24px] pt-[7px]">
                <div id="dimensionSection" class="mb-[30px] hidden">
                    <h2 class="text-[1em] font-[600] text-[#000] mb-[6.8px]">Package Dimensions (Inches)</h2>
                    <div class="flex justify-between items-center w-full lg:space-x-0 space-x-[.694em]">
                        <div class="floating-label-wrapper relative lg:w-[25%] w-[33.333%]">
                            <input
                                type="number"
                                name="package_length"
                                id="package_length"
                                min="0.1"
                                step="0.1"
                                placeholder=""
                                class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]"
                                data-custom-input
                                disabled
                            >
                            <label class="floating-label large">Length</label>
                        </div>
                        <div class="max-w-[102px]">
                            <div class="w-[102px] lg:flex hidden justify-center text-[17px] text-[#999]">x</div>
                        </div>
                        <div class="floating-label-wrapper relative lg:w-[25%] w-[33.333%]">
                            <input
                                type="number"
                                name="package_width"
                                id="package_width"
                                min="0.1"
                                step="0.1"
                                placeholder=""
                                class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text[#6b7280] focus:border-[#00a9ff]"
                                data-custom-input
                                disabled
                            >
                            <label class="floating-label large">Width</label>
                        </div>
                        <div class="max-w-[102px]">
                            <div class="w-[102px] lg:flex hidden justify-center text-[17px] text-[#999]">x</div>
                        </div>
                        <div class="floating-label-wrapper relative lg:w-[25%] w-[33.333%]">
                            <input
                                type="number"
                                name="package_height"
                                id="package_height"
                                min="0.1"
                                step="0.1"
                                placeholder=""
                                class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]"
                                data-custom-input
                                disabled
                            >
                            <label class="floating-label large">Height</label>
                        </div>
                    </div>
                </div>

                <div>
                    <h2 class="text-[1em] font-[600] text-[#000] mb-[6.8px]">Package Weight</h2>
                    <div class="flex items-center w-full lg:space-x-0 space-x-[24px]">
                        <div class="floating-label-wrapper relative lg:w-[25%] w-[50%]">
                            <input
                                type="number"
                                name="package_weight_pounds"
                                id="package_weight_pounds"
                                min="0"
                                step="1"
                                placeholder=""
                                class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]"
                            >
                            <label class="floating-label large">Pounds</label>
                        </div>
                        <div class="w-[154px] lg:flex hidden justify-center text-[17px] text-[#999]">+</div>
                        <div class="floating-label-wrapper relative lg:w-[25%] w-[50%]">
                            <input
                                type="number"
                                name="package_weight_ounces"
                                id="package_weight_ounces"
                                min="0"
                                step="0.1"
                                placeholder=""
                                class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]"
                            >
                            <label class="floating-label large">Ounces</label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <div class="floating-label-wrapper relative">
                    <input
                        type="number"
                        name="insurance"
                        id="insurance"
                        min="0"
                        step="0.01"
                        placeholder=""
                        class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]"
                    >
                    <label class="floating-label large">Insurance Value (optional)</label>
                </div>
                <div class="floating-label-wrapper relative">
                    <input
                        type="date"
                        name="ship_date"
                        id="ship_date"
                        placeholder=""
                        class="peer floating-input border-2 border-gray-300 rounded w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]"
                    >
                    <label class="floating-label large">Ship Date (optional)</label>
                </div>
            </div>

            <div class="w-full flex flex-col text-right justify-end">
                <button
                    type="submit"
                    id="rateQuoteSubmit"
                    class="lg:w-[320px] w-full lg:h-fit h-[83px] lg:text-[1.777em] text-[1.1em] lg:p-[25px_0px] p-[0px] text-white rounded-[10px] font-[700] bg-[#2ca200] border-[3px] border-[#008e00] transition-colors ml-auto inline-flex items-center justify-center gap-3"
                >
                    <span
                        id="rateQuoteSpinner"
                        class="hidden text-white text-[0.6em]"
                        aria-hidden="true"
                    >
                        <i class="fa-solid fa-circle-notch fa-spin"></i>
                    </span>
                    <span id="rateQuoteSubmitText">Get Rate Quote*</span>
                </button>
                <p class="text-[.824em] text-[#999] font-[400]">*Rates may vary based on actual shipping address</p>
            </div>
        </form>

        <div id="rateErrors" class="hidden mt-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"></div>
        <div id="rateSuccess" class="hidden mt-6 rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800"></div>
        <div id="rateResults" class="mt-8 space-y-4"></div>

        <div
            id="paymentSection"
            class="hidden mt-10 rounded-lg border border-gray-200 bg-white p-6 shadow-sm"
        >
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-semibold text-gray-800">Complete Payment</h2>
                <button
                    type="button"
                    id="cancelPaymentButton"
                    class="text-sm text-[#00a9ff] hover:underline"
                >
                    Cancel
                </button>
            </div>
            <p id="paymentSummary" class="text-sm text-gray-600 mb-4"></p>
            <div id="payment-element" class="mb-4"></div>
            <button
                type="button"
                id="confirmPaymentButton"
                class="w-full rounded-md bg-[#00a9ff] px-4 py-3 text-white font-semibold hover:bg-[#0086ff] transition disabled:opacity-60 disabled:cursor-not-allowed"
            >
                Pay &amp; Create Label
            </button>
            <p id="paymentError" class="hidden mt-3 text-sm text-red-600"></p>
        </div>

        <div class="m-[24px_0px] p-[24px] bg-[#f5f5f5] flex flex-col gap-[16px]">
            <h2 class="text-[1.235em] text-[#333] font-[700] pt-[12px] pb-[1.389em]">Download the USPS Rate Sheets</h2>
            <p class="text-[17px] text-[#333] leading-[1.42857143] mt-[-1.389em]">
                Pirate Ship is 100% free, passing through the cheapest rates available for all USPS and UPS services with no fees or hidden costs.
            </p>
            <button class="w-fit text-[17px] font-[400] text-[#fff] p-[2px_9px_0px] bg-[#00a9ff] border-[2px] border-[#0098e6] h-[50px] rounded-[5px]">
                View USPS Rate Sheets
            </button>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://js.stripe.com/v3/"></script>
    <script>
        window.appConfig = window.appConfig || {};
        window.appConfig.stripePublicKey = @json(config('services.stripe.key'));
        window.appConfig.currencyFallback = 'USD';
    </script>
    <script src="{{ asset('frontend/js/rates.js') }}?v={{ filemtime(public_path('frontend/js/rates.js')) }}" defer></script>
@endpush
