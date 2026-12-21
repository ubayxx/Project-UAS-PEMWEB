<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $role = $request->user()->getRoleNames()->first();
        $rentals = Rental::query()->when(
            $request->user()->hasRole('penyewa'),
            fn ($query) => $query->where('user_id', $request->user()->id),
        );

        $stats = match ($role) {
            'superadmin' => ['Pengguna' => User::count(), 'Barang' => Item::count(), 'Penyewaan' => Rental::count()],
            'kasir' => ['Menunggu verifikasi' => Payment::where('status', 'pending')->count(), 'Terverifikasi' => Payment::where('status', 'verified')->count()],
            'staf_gudang' => [
                'Jenis barang' => Item::count(),
                'Siap diambil' => Rental::where('status', 'approved')->count(),
                'Sedang dipakai' => Rental::where('status', 'rented')->count(),
                'Terlambat kembali' => Rental::where('status', 'rented')->whereDate('end_date', '<', today())->count(),
            ],
            default => ['Penyewaan saya' => (clone $rentals)->count(), 'Menunggu' => (clone $rentals)->where('status', 'pending')->count(), 'Sedang dipakai' => (clone $rentals)->where('status', 'rented')->count()],
        };

        return view('dashboard', [
            'role' => $role,
            'stats' => $stats,
            'recentRentals' => $rentals->with(['items', 'user', 'payment'])->latest('id')->take(5)->get(),
        ]);
    }
}
