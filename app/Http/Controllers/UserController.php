<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveUserRequest;
use App\Models\ReturnRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $users = User::with('roles')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('username', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->latest('id')->paginate(10)->withQueryString();

        $users->getCollection()->each(function (User $user): void {
            $user->setAttribute('role', $user->roles->first()?->name);
        });

        return view('manage.index', [
            'resource' => 'users',
            'title' => 'Kelola pengguna',
            'description' => 'Atur akun dan hak akses tim serta penyewa KemahIn.',
            'records' => $users,
            'columns' => ['name' => 'Nama', 'username' => 'Username', 'email' => 'Email', 'phone' => 'Telepon', 'role' => 'Role'],
            'fields' => [
                ['name' => 'name', 'label' => 'Nama lengkap', 'type' => 'text', 'required' => true],
                ['name' => 'username', 'label' => 'Username', 'type' => 'text', 'required' => true],
                ['name' => 'email', 'label' => 'Alamat email', 'type' => 'email', 'required' => true],
                ['name' => 'phone', 'label' => 'Nomor telepon', 'type' => 'text', 'required' => true],
                ['name' => 'password', 'label' => 'Kata sandi', 'type' => 'password', 'required' => true, 'help' => 'Minimal 8 karakter. Kosongkan saat mengubah untuk mempertahankan kata sandi.'],
                ['name' => 'role', 'label' => 'Role', 'type' => 'select', 'required' => true, 'options' => ['superadmin' => 'Superadmin', 'kasir' => 'Kasir', 'staf_gudang' => 'Staf gudang', 'penyewa' => 'Penyewa']],
            ],
        ]);
    }

    public function store(SaveUserRequest $request): RedirectResponse
    {
        $data = $request->safe()->except('role');

        DB::transaction(function () use ($data, $request): void {
            $user = User::create($data);
            $user->syncRoles([$request->validated('role')]);
        });

        return to_route('users.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function update(SaveUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->safe()->except('role');

        if (! $request->filled('password')) {
            unset($data['password']);
        }

        DB::transaction(function () use ($data, $request, $user): void {
            $user->fill($data);

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            $user->save();
            $user->syncRoles([$request->validated('role')]);
        });

        return to_route('users.index')->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Akun yang sedang digunakan tidak dapat dihapus.');
        }

        if ($user->hasRole('superadmin') && User::role('superadmin')->count() <= 1) {
            return back()->with('error', 'Superadmin terakhir tidak dapat dihapus.');
        }

        if ($user->rentals()->exists() || ReturnRecord::where('checked_by', $user->id)->exists()) {
            return back()->with('error', 'Pengguna masih tercatat dalam transaksi dan tidak dapat dihapus.');
        }

        $user->delete();

        return to_route('users.index')->with('success', 'Pengguna berhasil dihapus.');
    }
}
