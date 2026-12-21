<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ItemReviewController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RentalController;
use App\Http\Controllers\ReturnRecordController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogController::class, 'home'])->name('home');
Route::get('/katalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/katalog/{item}', [CatalogController::class, 'show'])->name('catalog.show');

$dashboardRoles = ['superadmin', 'kasir', 'staf_gudang', 'penyewa'];

foreach ($dashboardRoles as $role) {
    Route::get('/dashboard/'.$role, DashboardController::class)
        ->middleware(['auth', 'role:'.$role])->name('dashboard.'.$role);
}

Route::get('/dashboard', function () {
    $role = auth()->user()->getRoleNames()->first();

    if ($role === null || ! Route::has('dashboard.'.$role)) {
        abort(403);
    }

    return redirect()->route('dashboard.'.$role);
})->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::middleware('role:penyewa')->group(function () {
        Route::get('/rentals/{rental}/items/{item}/review', [ItemReviewController::class, 'create'])->name('item-reviews.create');
        Route::post('/rentals/{rental}/items/{item}/review', [ItemReviewController::class, 'store'])->name('item-reviews.store');
    });
    Route::middleware('role:superadmin')->group(function () {
        Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);
    });
    Route::resource('items', ItemController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('role:staf_gudang');
    Route::resource('rentals', RentalController::class)->only(['index', 'store', 'update', 'destroy'])
        ->middleware('role:superadmin,kasir,staf_gudang,penyewa');
    Route::post('/rentals/{rental}/returns', [ReturnRecordController::class, 'store'])
        ->middleware('role:superadmin,staf_gudang')->name('rentals.returns.store');
    Route::resource('payments', PaymentController::class)->only(['index', 'store', 'update', 'destroy'])
        ->middleware('role:superadmin,kasir,penyewa');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
