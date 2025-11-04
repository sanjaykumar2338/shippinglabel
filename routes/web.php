<?php

use App\Http\Controllers\Admin\CarrierController as AdminCarrierController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ShipmentController as AdminShipmentController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\AddressValidationController;
use App\Http\Controllers\Api\CarrierController;
use App\Http\Controllers\Api\CustomerShipmentIndexController;
use App\Http\Controllers\Api\RateQuoteController;
use App\Http\Controllers\Api\ShipmentEndOfDayController;
use App\Http\Controllers\Api\ShipmentPaymentController;
use App\Http\Controllers\Api\ShipmentPrintController;
use App\Http\Controllers\Api\ShipmentPurchaseController;
use App\Http\Controllers\Api\ShipmentSchedulePickupController;
use App\Http\Controllers\Api\ShipmentShowController;
use App\Http\Controllers\Api\ShipFromAddressController;
use App\Http\Controllers\Api\ShipmentRateSelectionController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        $user = auth()->user();

        if (! $user->is_approved) {
            return redirect()->route('approval.pending');
        }

        if ($user->role === \App\Models\User::ROLE_CUSTOMER) {
            return redirect()->route('customer.rates');
        }

        if ($user->role === \App\Models\User::ROLE_ADMIN) {
            return redirect()->route('admin.dashboard');
        }

        return view('dashboard');
    })->name('dashboard');

    Route::view('/pending-approval', 'auth.pending')
        ->name('approval.pending');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/api/csrf-token', function () {
        return response()->json([
            'token' => csrf_token(),
        ]);
    })->name('api.csrf');

    Route::middleware('approved')->group(function () {
        Route::get('/ship', function () {
            abort_unless(auth()->user()->role === \App\Models\User::ROLE_CUSTOMER, 403);

            return view('customer.ship');
        })->name('customer.ship');

        Route::get('/rates', function () {
            abort_unless(auth()->user()->role === \App\Models\User::ROLE_CUSTOMER, 403);

            return view('customer.rates');
        })->name('customer.rates');

        Route::prefix('api')->name('api.')->group(function () {
            Route::get('/carriers', CarrierController::class)->name('carriers.index');
            Route::post('/address/validate', AddressValidationController::class)->name('address.validate');
            Route::get('/ship-from-addresses', [ShipFromAddressController::class, 'index'])->name('ship-from-addresses.index');
            Route::post('/ship-from-addresses', [ShipFromAddressController::class, 'store'])->name('ship-from-addresses.store');
            Route::patch('/ship-from-addresses/{address}', [ShipFromAddressController::class, 'update'])->name('ship-from-addresses.update');
            Route::post('/rates/quote', RateQuoteController::class)->name('rates.quote');
            Route::post('/shipments/{shipment}/payment-intent', [ShipmentPaymentController::class, 'store'])->name('shipments.payment-intent');
            Route::post('/shipments/{shipment}/purchase', [ShipmentPurchaseController::class, 'store'])->name('shipments.purchase');
            Route::post('/shipments/{shipment}/select-rate', ShipmentRateSelectionController::class)->name('shipments.select-rate');
            Route::get('/shipments/{shipment}', ShipmentShowController::class)->name('shipments.show');
            Route::post('/shipments/end-of-day', [ShipmentEndOfDayController::class, '__invoke'])->name('shipments.end-of-day');
            Route::post('/shipments/schedule-pickup', [ShipmentSchedulePickupController::class, '__invoke'])->name('shipments.schedule-pickup');
            Route::post('/shipments/print-selected', [ShipmentPrintController::class, '__invoke'])->name('shipments.print-selected');
            Route::get('/shipments', CustomerShipmentIndexController::class)->name('shipments.index');
        });
    });

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::redirect('/', '/admin/dashboard')->name('home');
        Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::get('/shipments', [AdminShipmentController::class, 'index'])->name('shipments.index');
        Route::post('/shipments', [AdminShipmentController::class, 'store'])->name('shipments.store');
        Route::get('/carriers', [AdminCarrierController::class, 'index'])->name('carriers.index');
    });
});

require __DIR__.'/auth.php';
