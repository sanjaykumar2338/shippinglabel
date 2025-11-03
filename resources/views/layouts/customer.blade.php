<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', config('app.name', 'Ship Engine Portal'))</title>

        <link rel="icon" href="{{ asset('frontend/assets/icons/favicon.png') }}">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" integrity="sha512-Avb2QiuDEEvB4bZJYdft2mNjVShBftLdPG8FJ0V7irTLQ8Uo0qcPxh4Plq7G5tGm0rU+1SPhVotteLpBERwTkw==" crossorigin="anonymous" referrerpolicy="no-referrer">
        <link rel="stylesheet" href="{{ asset('frontend/style.css') }}">
        <script src="https://cdn.tailwindcss.com"></script>
        @stack('styles')
    </head>
    <body class="bg-white">
        <div class="md:flex bg-white min-h-screen">
            <div class="bg-gray-100" style="height: -webkit-fill-available;">
                <div class="md:hidden flex items-center justify-between px-4 py-3 bg-black text-white shadow">
                    <img src="{{ asset('frontend/assets/icons/logo.svg') }}" alt="logo" class="w-[50px] h-[50px]">
                    <button id="toggleSidebar">
                        <svg id="menuIcon" xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </div>

                <aside
                    id="sidebar"
                    class="bg-gray-100 text-black h-full flex flex-col justify-between md:sticky fixed top-[85px] left-0 z-50 w-full md:top-0 md:w-auto md:translate-x-0 transform -translate-x-full transition-transform duration-300 md:block"
                >
                    <div>
                        <div class="hidden md:flex items-center justify-center">
                            <div class="bg-black w-[215px] h-[215px] flex items-center justify-center">
                                <img src="{{ asset('frontend/assets/icons/logo.svg') }}" alt="logo" class="w-[250px] h-[250px]">
                            </div>
                        </div>

                        <nav class="relative">
                            @php
                                $isRates = request()->routeIs('customer.rates');
                            @endphp

                            <a
                                href="{{ route('customer.rates') }}"
                                id="SideBarRatesBtn"
                                class="group h-[75px] flex items-center gap-4 px-4 cursor-pointer transition relative z-[50] {{ $isRates ? 'bg-white' : 'bg-gray-100 hover:bg-white' }}"
                            >
                                <div class="w-[70px] h-[70px]">
                                    <img src="{{ asset('frontend/assets/icons/menu-rates.png') }}" alt="Rates" class="w-full h-full object-contain">
                                </div>
                                <div
                                    id="SideBarRatesBtnEffect"
                                    class="absolute inset-0 transition-opacity {{ $isRates ? 'hidden' : 'bg-gray-100/50 group-hover:opacity-0' }}"
                                ></div>
                                <span class="text-xl font-bold">Rates</span>
                            </a>

                            <div class="relative" id="SideBarShipBtnContainer">
                                @php
                                    $isShip = request()->routeIs('customer.ship');
                                @endphp
                                <a
                                    href="{{ route('customer.ship') }}"
                                    id="SideBarShipBtn"
                                    class="group h-[75px] flex items-center gap-4 px-4 cursor-pointer transition relative z-[50] {{ $isShip ? 'bg-white' : 'bg-gray-100 hover:bg-white' }}"
                                >
                                    <div class="w-[70px] h-[70px]">
                                        <img src="{{ asset('frontend/assets/icons/menu-ship.png') }}" alt="ship" class="w-full h-full object-contain">
                                    </div>
                                    <div
                                        id="SideBarShipBtnEffect"
                                        class="absolute inset-0 transition-opacity {{ $isShip ? 'hidden' : 'bg-gray-100/50 group-hover:opacity-0' }}"
                                    ></div>
                                    <span class="text-xl font-bold">Ship</span>
                                </a>

                                <div class="absolute top-0 right-0 z-[48] h-[75px]" id="SideBarShipBtnItems">
                                    <a
                                        href="{{ route('customer.ship') }}"
                                        id="SideBarShipSingleBtn"
                                        class="w-[100px] h-full bg-[#f5f5f5] hover:bg-white flex flex-col justify-center items-center transition"
                                    >
                                        <img src="{{ asset('frontend/assets/images/singlePage.png') }}" alt="single shipment" class="w-[45px] h-[45px] object-contain">
                                        <p class="text-[14px] font-[500]">Single</p>
                                    </a>
                                </div>
                            </div>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button
                                    type="submit"
                                    id="SideBarLogoutBtn"
                                    class="w-full text-left group h-[75px] flex items-center gap-4 px-4 cursor-pointer transition bg-gray-100 hover:bg-white relative"
                                >
                                    <div class="w-[70px] h-[70px]">
                                        <img src="{{ asset('frontend/assets/icons/menu-logout.png') }}" alt="Logout" class="w-full h-full object-contain">
                                    </div>
                                    <div id="SideBarLogoutBtnEffect" class="absolute inset-0 transition-opacity hover:opacity-0 bg-gray-100/50"></div>
                                    <span class="text-xl font-bold">Logout</span>
                                </button>
                            </form>
                        </nav>
                    </div>
                    <div class="text-[8px] text-gray-500 text-center space-y-1 px-2 mt-[1.38em] mb-4">
                        <p>&copy; 2014-2025 - All Rights Reserved</p>
                        <p>
                            <a href="#" class="underline">Manage your Privacy & Data Settings</a>
                        </p>
                    </div>
                </aside>
            </div>

            <div class="flex-1">
                @yield('content')
            </div>
        </div>

        <script src="{{ asset('frontend/js/index.js') }}" defer></script>
        @stack('scripts')
    </body>
</html>
