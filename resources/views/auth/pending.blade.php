<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Awaiting Approval') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 space-y-4">
                    <p>{{ __('Thanks for signing up! A member of our team will review your account shortly.') }}</p>
                    <p>{{ __('You will receive an email once your account has been approved. In the meantime, you may update your profile details or contact support for assistance.') }}</p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
