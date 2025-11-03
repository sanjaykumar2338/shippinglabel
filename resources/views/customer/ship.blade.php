@extends('layouts.customer')

@section('title', (config('app.name', 'Ship Engine Portal') . ' | Ship'))

@section('content')
    <div class="flex-1 pb-[1.389em] mb-[4em]">
        <div
            class="w-full h-[215px] flex justify-center items-center mb-[24px]"
            style="background: repeating-linear-gradient(-45deg, rgb(255, 255, 255), rgb(255, 255, 255) 25px, rgb(251, 251, 251) 25px, rgb(251, 251, 251) 50px);"
        >
            <a
                href="{{ route('customer.ship') }}"
                class="w-[140px] h-[140px] bg-white hover:bg-[#f5f5f5] rounded-[50%] border-[5px] border-[#f5f5f5] flex flex-col text-center items-center justify-center transition"
            >
                <img src="{{ asset('frontend/assets/images/singlePage.png') }}" alt="Create single label" class="w-[65px] h-[65px]">
                <p class="px-6 text-[14px] font-[500] text-[#999]">Create a Single Label</p>
            </a>
        </div>

        <div class="flex-1 sm:px-[49px] px-[30px]">
            <div class="flex items-center mb-[24px]">
                <div class="floating-label-wrapper relative w-full">
                    <input
                        type="text"
                        placeholder=""
                        id="shipment-search"
                        autocomplete="off"
                        class="peer floating-input border-2 border-gray-300 rounded-l-[4px] w-full px-4 pt-5 pb-2 text-sm focus:outline-none text-[#6b7280] focus:border-[#00a9ff]"
                    >
                    <label class="floating-label large">Search previous labels</label>
                </div>
                <div class="p-[0px_16px] bg-[#ebebeb] border-r-2 border-y-2 border-gray-300 flex justify-center items-center rounded-r-[4px]" style="height: -webkit-fill-available;">
                    <i class="fa-solid fa-magnifying-glass text-[22px] text-[#999]"></i>
                </div>
            </div>

            <div class="grid md:grid-cols-3 grid-cols-2 items-center gap-0 md:gap-[24px] mb-[24px]">
                <div class="md:mr-0 mr-[12px]">
                    <button class="w-full text-[17px] font-[400] text-[#fff] p-[2px_9px_0px] bg-[#00a9ff] hover:bg-[#0098E6] border-[2px] border-[#0098e6] h-[50px] rounded-[5px]">
                        End of Day
                    </button>
                </div>
                <div class="md:ml-0 ml-[12px]">
                    <button class="w-full text-[17px] font-[400] text-[#fff] p-[2px_9px_0px] bg-[#00a9ff] hover:bg-[#0098E6] border-[2px] border-[#0098e6] h-[50px] rounded-[5px]">
                        Schedule Pickup
                    </button>
                </div>
                <div class="col-span-2 md:col-span-1 md:mt-0 mt-[24px]">
                    <button
                        disabled
                        class="w-full text-[17px] font-[400] text-[#fff] p-[2px_9px_0px] bg-[#2ca200] border-[2px] border-[#289200] h-[50px] rounded-[5px] opacity-[0.6] cursor-not-allowed"
                    >
                        Print Selected Labels
                    </button>
                </div>
            </div>

            <div id="shipments-wrapper" class="border-y-[2px] border-[#ccc] rounded-[6px] overflow-hidden">
                <div id="shipments-loading" class="py-10 flex items-center justify-center text-[#6b7280] text-sm">
                    Loading shipments...
                </div>
                <div id="shipments-empty" class="hidden py-10 text-center text-[#6b7280] text-sm">
                    No shipments found.
                </div>
                <div id="shipments-list" class="divide-y-[2px] divide-[#ccc]"></div>
            </div>

            <div id="shipments-pagination" class="py-[24px] mb-[24px] flex flex-wrap items-center justify-between text-[14px] text-[#666]">
                <p id="shipments-summary" class="mb-3 md:mb-0">&nbsp;</p>
                <div class="flex items-center gap-2">
                    <button
                        id="shipments-prev"
                        type="button"
                        class="px-4 py-2 border border-[#ccc] rounded-[6px] text-[#4b5563] bg-white hover:bg-[#f5f5f5] disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        Previous
                    </button>
                    <button
                        id="shipments-next"
                        type="button"
                        class="px-4 py-2 border border-[#ccc] rounded-[6px] text-[#4b5563] bg-white hover:bg-[#f5f5f5] disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        Next
                    </button>
                </div>
            </div>

            <div class="grid [@media(min-width:1400px)]:grid-cols-3 [@media(min-width:1000px)]:grid-cols-2 grid-cols-1 gap-[24px]">
                <div class="flex flex-col gap-[24px]">
                    <div class="h-fit overflow-hidden border-[2px] border-[#ccc] bg-[#fbfbfb] rounded-[5px] relative">
                        <div class="absolute right-0 top-0 p-[16px]">
                            <i class="fa-solid fa-xmark text-[16px] text-[#ccc] cursor-pointer"></i>
                        </div>
                        <div class="p-[16px]">
                            <h1 class="pb-[16px] text-[21px] font-[700]">Quick Start Guide</h1>
                            <p class="text-[17px] text-[#333]">
                                New to the ship? Watch the Quick Start Guide to learn how to ship with our tools in less than five minutes.
                            </p>
                        </div>
                        <div class="bg-[#F5F5F5] p-[16px]">
                            <div class="bg-[#fbfbfb] hover:bg-white p-[24px_48px] flex items-center cursor-pointer transition">
                                <i class="fa-solid fa-play text-[22px] text-[#ccc]"></i>
                                <div class="pl-[16px] pr-[12px]">
                                    <h1 class="text-[19px] font-[500] text-[#00a9ff]">Watch the Video</h1>
                                    <p class="text-[14px] text-[#999] leading-[1.42857143]">Walk through getting started with the portal.</p>
                                </div>
                            </div>
                            <p class="text-[14px] text-[#999] text-center cursor-pointer pt-[12px]">Click here to launch the video</p>
                        </div>
                    </div>

                    <div class="h-fit overflow-hidden border-[2px] border-[#ccc] bg-[#fbfbfb] rounded-[5px] relative">
                        <div class="absolute right-0 top-0 p-[16px]">
                            <i class="fa-solid fa-xmark text-[16px] text-[#ccc] cursor-pointer"></i>
                        </div>
                        <div class="p-[16px]">
                            <h1 class="pb-[16px] text-[21px] font-[700]">Shipping Integrations</h1>
                            <p class="text-[17px] text-[#333]">
                                Connect your storefronts or marketplaces to automatically import orders and speed up label creation.
                            </p>
                        </div>
                        <div class="bg-[#F5F5F5] p-[16px]">
                            <div class="bg-[#fbfbfb] hover:bg-white p-[24px_48px] flex items-center cursor-pointer transition">
                                <i class="fa-solid fa-shop text-[22px] text-[#ccc]"></i>
                                <div class="pl-[16px] pr-[12px]">
                                    <h1 class="text-[19px] font-[500] text-[#00a9ff]">Connect Store</h1>
                                    <p class="text-[14px] text-[#999] leading-[1.42857143]">Integrate with Shopify, Etsy, and more.</p>
                                </div>
                            </div>
                            <p class="text-[14px] text-[#999] text-center cursor-pointer pt-[12px]">Review integrations in Settings</p>
                        </div>
                    </div>

                    <div class="h-fit overflow-hidden border-[2px] border-[#ccc] bg-[#fbfbfb] rounded-[5px] relative">
                        <div class="absolute right-0 top-0 p-[16px]">
                            <i class="fa-solid fa-xmark text-[16px] text-[#ccc] cursor-pointer"></i>
                        </div>
                        <div class="p-[16px]">
                            <h1 class="pb-[16px] text-[21px] font-[700]">Download the App</h1>
                            <p class="text-[17px] text-[#333]">
                                Access shipping tools on the go. Download the mobile app for instant alerts and label creation.
                            </p>
                        </div>
                        <div class="bg-[#F5F5F5] p-[16px]">
                            <div class="bg-[#fbfbfb] hover:bg-white p-[24px_48px] flex items-center cursor-pointer transition">
                                <i class="fa-solid fa-mobile-screen-button text-[22px] text-[#ccc]"></i>
                                <div class="pl-[16px] pr-[12px]">
                                    <h1 class="text-[19px] font-[500] text-[#00a9ff]">Get the App</h1>
                                    <p class="text-[14px] text-[#999] leading-[1.42857143]">Download for iOS or Android to manage shipments.</p>
                                </div>
                            </div>
                            <p class="text-[14px] text-[#999] text-center cursor-pointer pt-[12px]">Open download options</p>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col gap-[24px]">
                    <div class="h-fit overflow-hidden border-[2px] border-[#ccc] bg-[#fbfbfb] rounded-[5px] relative">
                        <div class="absolute right-0 top-0 p-[16px]">
                            <i class="fa-solid fa-xmark text-[16px] text-[#ccc] cursor-pointer"></i>
                        </div>
                        <div class="p-[16px]">
                            <h1 class="pb-[16px] text-[21px] font-[700]">View Recent Labels</h1>
                            <p class="text-[17px] text-[#333]">
                                Quickly review your most recent labels and duplicate them with a single click.
                            </p>
                        </div>
                        <div class="bg-[#F5F5F5] p-[16px]">
                            <div class="bg-[#fbfbfb] hover:bg-white p-[24px_48px] flex items-center cursor-pointer transition">
                                <i class="fa-solid fa-file-lines text-[22px] text-[#ccc]"></i>
                                <div class="pl-[16px] pr-[12px]">
                                    <h1 class="text-[19px] font-[500] text-[#00a9ff]">Recent Labels</h1>
                                    <p class="text-[14px] text-[#999] leading-[1.42857143]">Open the latest shipments you created.</p>
                                </div>
                            </div>
                            <p class="text-[14px] text-[#999] text-center cursor-pointer pt-[12px]">Manage labels from the Labels tab</p>
                        </div>
                    </div>

                    <div class="h-fit overflow-hidden border-[2px] border-[#ccc] bg-[#fbfbfb] rounded-[5px] relative">
                        <div class="absolute right-0 top-0 p-[16px]">
                            <i class="fa-solid fa-xmark text-[16px] text-[#ccc] cursor-pointer"></i>
                        </div>
                        <div class="p-[16px]">
                            <h1 class="pb-[16px] text-[21px] font-[700]">USPS SCAN Forms</h1>
                            <p class="text-[17px] text-[#333]">
                                Close out your day in one scan. Generate SCAN Forms for faster drop-offs with USPS.
                            </p>
                        </div>
                        <div class="bg-[#F5F5F5] p-[16px]">
                            <div class="bg-[#fbfbfb] hover:bg-white p-[24px_48px] flex items-center cursor-pointer transition">
                                <i class="fa-solid fa-file-signature text-[22px] text-[#ccc]"></i>
                                <div class="pl-[16px] pr-[12px]">
                                    <h1 class="text-[19px] font-[500] text-[#00a9ff]">Create SCAN Form</h1>
                                    <p class="text-[14px] text-[#999] leading-[1.42857143]">Generate a single barcode for all USPS labels.</p>
                                </div>
                            </div>
                            <p class="text-[14px] text-[#999] text-center cursor-pointer pt-[12px]">Available after printing USPS labels</p>
                        </div>
                    </div>

                    <div class="h-fit overflow-hidden border-[2px] border-[#ccc] bg-[#fbfbfb] rounded-[5px] relative">
                        <div class="absolute right-0 top-0 p-[16px]">
                            <i class="fa-solid fa-xmark text-[16px] text-[#ccc] cursor-pointer"></i>
                        </div>
                        <div class="p-[16px]">
                            <h1 class="pb-[16px] text-[21px] font-[700]">Schedule Pickups</h1>
                            <p class="text-[17px] text-[#333]">
                                Arrange carrier pickups directly from the dashboard to save time on drop-offs.
                            </p>
                        </div>
                        <div class="bg-[#F5F5F5] p-[16px]">
                            <div class="bg-[#fbfbfb] hover:bg-white p-[24px_48px] flex items-center cursor-pointer transition">
                                <i class="fa-solid fa-truck text-[22px] text-[#ccc]"></i>
                                <div class="pl-[16px] pr-[12px]">
                                    <h1 class="text-[19px] font-[500] text-[#00a9ff]">Pickup Scheduler</h1>
                                    <p class="text-[14px] text-[#999] leading-[1.42857143]">Choose a pickup time that works best for you.</p>
                                </div>
                            </div>
                            <p class="text-[14px] text-[#999] text-center cursor-pointer pt-[12px]">Schedule from the Ship menu</p>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col gap-[24px]">
                    <div class="h-fit overflow-hidden border-[2px] border-[#ccc] bg-[#fbfbfb] rounded-[5px] relative">
                        <div class="absolute right-0 top-0 p-[16px]">
                            <i class="fa-solid fa-xmark text-[16px] text-[#ccc] cursor-pointer"></i>
                        </div>
                        <div class="p-[16px]">
                            <h1 class="pb-[16px] text-[21px] font-[700]">Edit Your Tracking Email</h1>
                            <p class="text-[17px] text-[#333]">
                                Customize the messages your recipients see when their package is on its way.
                            </p>
                        </div>
                        <div class="bg-[#F5F5F5] p-[16px]">
                            <div class="bg-[#fbfbfb] hover:bg-white p-[24px_48px] flex items-center cursor-pointer transition">
                                <i class="fa-solid fa-envelope text-[22px] text-[#ccc]"></i>
                                <div class="pl-[16px] pr-[12px]">
                                    <h1 class="text-[19px] font-[500] text-[#00a9ff]">Email Settings</h1>
                                    <p class="text-[14px] text-[#999] leading-[1.42857143]">Create shipment notifications for your customers.</p>
                                </div>
                            </div>
                            <p class="text-[14px] text-[#999] text-center cursor-pointer pt-[12px]">Open this setting in the Support section</p>
                        </div>
                    </div>

                    <div class="h-fit overflow-hidden border-[2px] border-[#ccc] bg-[#fbfbfb] rounded-[5px] relative">
                        <div class="absolute right-0 top-0 p-[16px]">
                            <i class="fa-solid fa-xmark text-[16px] text-[#ccc] cursor-pointer"></i>
                        </div>
                        <div class="p-[16px]">
                            <h1 class="pb-[16px] text-[21px] font-[700]">Import from Integrations</h1>
                            <p class="text-[17px] text-[#333]">
                                Pull orders directly from your connected sales channels to start shipping faster.
                            </p>
                        </div>
                        <div class="bg-[#F5F5F5] p-[16px]">
                            <div class="bg-[#fbfbfb] hover:bg-white p-[24px_48px] flex items-center cursor-pointer transition">
                                <i class="fa-solid fa-cloud-arrow-down text-[22px] text-[#ccc]"></i>
                                <div class="pl-[16px] pr-[12px]">
                                    <h1 class="text-[19px] font-[500] text-[#00a9ff]">Import Orders</h1>
                                    <p class="text-[14px] text-[#999] leading-[1.42857143]">Connect integrations to sync your orders automatically.</p>
                                </div>
                            </div>
                            <p class="text-[14px] text-[#999] text-center cursor-pointer pt-[12px]">Manage integrations in Settings</p>
                        </div>
                    </div>

                    <div class="h-fit overflow-hidden border-[2px] border-[#ccc] bg-[#fbfbfb] rounded-[5px] relative">
                        <div class="absolute right-0 top-0 p-[16px]">
                            <i class="fa-solid fa-xmark text-[16px] text-[#ccc] cursor-pointer"></i>
                        </div>
                        <div class="p-[16px]">
                            <h1 class="pb-[16px] text-[21px] font-[700]">Shipping Support</h1>
                            <p class="text-[17px] text-[#333]">
                                Need a hand? Reach out to support for help with rates, labels, and carrier questions.
                            </p>
                        </div>
                        <div class="bg-[#F5F5F5] p-[16px]">
                            <div class="bg-[#fbfbfb] hover:bg-white p-[24px_48px] flex items-center cursor-pointer transition">
                                <i class="fa-solid fa-life-ring text-[22px] text-[#ccc]"></i>
                                <div class="pl-[16px] pr-[12px]">
                                    <h1 class="text-[19px] font-[500] text-[#00a9ff]">Contact Support</h1>
                                    <p class="text-[14px] text-[#999] leading-[1.42857143]">Chat with our crew for guidance.</p>
                                </div>
                            </div>
                            <p class="text-[14px] text-[#999] text-center cursor-pointer pt-[12px]">Visit the Support tab to start a chat</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <img src="{{ asset('frontend/assets/icons/logo2.svg') }}" alt="Pirate Ship" class="w-[200px] mx-auto mt-[48px]">

        <div class="w-full text-[.7em] md:hidden flex flex-col justify-center text-center text-[#00a9ff] mt-[10em]">
            <p class="text-[#000]">&copy; 2014-2025 - All Rights Reserved</p>
            <div class="w-full flex items-center justify-center">
                <a href="#">Privacy Policy</a><span class="mx-[2px]"> - </span>
                <a href="#">Terms of Use</a><span class="mx-[2px]"> - </span>
                <a href="#">DPA</a>
            </div>
            <div class="w-full flex items-center justify-center">
                <a href="#">Cookies Notice</a><span class="mx-[2px]"> - </span>
                <a href="#">Manage Your Privacy & Data Settings</a>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('frontend/js/shipments.js') }}" defer></script>
@endpush
