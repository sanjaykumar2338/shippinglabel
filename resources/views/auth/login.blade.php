<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name', 'Ship Engine Portal') }} | {{ __('Login') }}</title>

        <link rel="stylesheet" href="{{ asset('frontend/style.css') }}">
        <script src="https://cdn.tailwindcss.com"></script>
        <link
            rel="stylesheet"
            href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"
            integrity="sha512-Avb2QiuDEEvB4bZJYdft2mNjVShBftLdPG8FJ0V7irTLQ8Uo0qcPxh4Plq7G5tGm0rU+1SPhVotteLpBERwTkw=="
            crossorigin="anonymous"
            referrerpolicy="no-referrer">
    </head>
    <body class="bg-white">
        <div class="flex items-center justify-center min-h-screen bg-white">
            <div class="w-full max-w-lg px-8 py-10 bg-white rounded-md shadow-none">
                <h1 class="text-3xl font-bold text-center mb-8">Ahoy, Captain!</h1>

                @if (session('status'))
                    <div class="mb-4 rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        <ul class="list-disc space-y-1 pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="email" class="sr-only">{{ __('Email') }}</label>
                        <div class="flex w-full h-12">
                            <div class="bg-gray-100 border-t-2 border-l-2 border-b-2 border-gray-300 px-3 flex items-center rounded-l-md">
                                <i class="fa-solid fa-envelope text-gray-500"></i>
                            </div>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email') }}"
                                required
                                autofocus
                                autocomplete="username"
                                placeholder="{{ __('Email') }}"
                                class="border-2 border-gray-300 focus:border-[#00a9ff] w-full h-full px-3 text-sm bg-white rounded-r-md outline-none transition">
                        </div>
                    </div>

                    <div>
                        <label for="password" class="sr-only">{{ __('Password') }}</label>
                        <div class="flex w-full h-12">
                            <div class="bg-gray-100 border-t-2 border-l-2 border-b-2 border-gray-300 px-3 flex items-center rounded-l-md">
                                <i class="fa-solid fa-key text-gray-500"></i>
                            </div>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                required
                                autocomplete="current-password"
                                placeholder="{{ __('Password') }}"
                                class="border-2 border-gray-300 focus:border-[#00a9ff] w-full h-full px-3 text-sm bg-white rounded-r-md outline-none transition">
                        </div>
                    </div>

                    <button
                        type="submit"
                        class="w-full h-[100px] bg-[#00a9ff] hover:bg-[#0086ff] text-white py-2 rounded-xl text-2xl font-bold transition">
                        {{ __('Yarrrr, log me in') }}
                    </button>

                    <div class="flex items-center justify-between text-sm mt-5">
                        <label class="inline-flex items-center gap-2">
                            <input
                                id="remember_me"
                                name="remember"
                                type="checkbox"
                                class="h-4 w-4 rounded border-gray-300 text-[#00a9ff] focus:ring-[#00a9ff]">
                            <span class="font-bold text-gray-700">{{ __('Stay signed in') }}</span>
                        </label>

                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}" class="text-gray-500 hover:text-[#00a9ff] underline">
                                {{ __('Forgot Password') }}
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    </body>
</html>
