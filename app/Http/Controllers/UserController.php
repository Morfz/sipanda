<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Tampilkan daftar pengguna sistem SPION.
     */
    public function index(Request $request): View
    {
        $query = User::with('roles')->latest();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%");
            });
        }

        if ($role = $request->input('role')) {
            $query->whereHas('roles', function ($q) use ($role) {
                $q->where('name', $role);
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->boolean('status'));
        }

        $users = $query->paginate(10)->withQueryString();
        $roles = UserRole::allowedCases();

        return view('users.index', compact('users', 'roles'));
    }

    /**
     * Tampilkan formulir pembuatan akun petugas/pengguna baru.
     */
    public function create(): View
    {
        $isSuperAdmin = auth()->user()->hasRole(UserRole::SUPER_ADMIN->value);

        $roles = collect(UserRole::allowedCases())->filter(function ($role) use ($isSuperAdmin) {
            return $isSuperAdmin || $role !== UserRole::SUPER_ADMIN;
        });

        return view('users.create', compact('roles'));
    }

    /**
     * Simpan data pengguna baru ke dalam basis data.
     */
    public function store(Request $request): RedirectResponse
    {
        $isSuperAdmin = auth()->user()->hasRole(UserRole::SUPER_ADMIN->value);

        if (! $isSuperAdmin && $request->input('role') === UserRole::SUPER_ADMIN->value) {
            abort(403, 'Admin SPION tidak memiliki izin untuk membuat akun Super Administrator.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'username' => ['nullable', 'string', 'alpha_dash', 'max:50', 'unique:users,username'],
            'nip' => ['nullable', 'string', 'digits_between:8,25', 'unique:users,nip'],
            'role' => ['required', 'string', 'in:' . implode(',', UserRole::allowedValues())],
            'password' => ['required', 'string', 'min:8'],
            'must_change_password' => ['nullable', 'boolean'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'username' => $validated['username'] ?? null,
            'nip' => $validated['nip'] ?? null,
            'password' => Hash::make($validated['password']),
            'is_active' => true,
            'must_change_password' => $request->boolean('must_change_password', true),
        ]);

        $user->assignRole($validated['role']);

        activity('users')
            ->causedBy($request->user())
            ->performedOn($user)
            ->log("Membuat akun petugas baru: {$user->name} dengan peran {$validated['role']}");

        return redirect()->route('users.index')->with('status', "Akun petugas {$user->name} berhasil dibuat.");
    }

    /**
     * Tampilkan formulir pengeditan data pengguna yang ditentukan.
     */
    public function edit(User $user): View
    {
        $isSuperAdmin = auth()->user()->hasRole(UserRole::SUPER_ADMIN->value);

        if (! $isSuperAdmin && $user->hasRole(UserRole::SUPER_ADMIN->value)) {
            abort(403, 'Admin SPION tidak memiliki izin untuk mengedit akun Super Administrator.');
        }

        $roles = collect(UserRole::allowedCases())->filter(function ($role) use ($isSuperAdmin) {
            return $isSuperAdmin || $role !== UserRole::SUPER_ADMIN;
        });

        return view('users.edit', compact('user', 'roles'));
    }

    /**
     * Perbarui data pengguna yang ditentukan di basis data.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $isSuperAdmin = auth()->user()->hasRole(UserRole::SUPER_ADMIN->value);

        if (! $isSuperAdmin && $user->hasRole(UserRole::SUPER_ADMIN->value)) {
            abort(403, 'Admin SPION tidak memiliki izin untuk mengedit akun Super Administrator.');
        }

        if (! $isSuperAdmin && $request->input('role') === UserRole::SUPER_ADMIN->value) {
            abort(403, 'Admin SPION tidak memiliki izin untuk menetapkan peran Super Administrator.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'username' => ['nullable', 'string', 'alpha_dash', 'max:50', 'unique:users,username,' . $user->id],
            'nip' => ['nullable', 'string', 'digits_between:8,25', 'unique:users,nip,' . $user->id],
            'role' => ['required', 'string', 'in:' . implode(',', UserRole::allowedValues())],
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'username' => $validated['username'] ?? null,
            'nip' => $validated['nip'] ?? null,
        ]);

        $user->syncRoles([$validated['role']]);

        activity('users')
            ->causedBy($request->user())
            ->performedOn($user)
            ->log("Memperbarui data dan peran akun: {$user->name} ({$validated['role']})");

        return redirect()->route('users.index')->with('status', "Data akun {$user->name} berhasil diperbarui.");
    }

    /**
     * Alihkan status aktif/nonaktif akun pengguna yang ditentukan.
     */
    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $isSuperAdmin = $request->user()->hasRole(UserRole::SUPER_ADMIN->value);

        if (! $isSuperAdmin && $user->hasRole(UserRole::SUPER_ADMIN->value)) {
            abort(403, 'Admin SPION tidak memiliki izin untuk menonaktifkan akun Super Administrator.');
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        $action = $user->is_active ? 'mengaktifkan' : 'menonaktifkan';

        activity('users')
            ->causedBy($request->user())
            ->performedOn($user)
            ->log(ucfirst($action) . " akun petugas: {$user->name}");

        $statusText = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('status', "Akun {$user->name} berhasil {$statusText}.");
    }

    /**
     * Reset kata sandi pengguna dengan kata sandi sementara acak.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $isSuperAdmin = $request->user()->hasRole(UserRole::SUPER_ADMIN->value);

        if (! $isSuperAdmin && $user->hasRole(UserRole::SUPER_ADMIN->value)) {
            abort(403, 'Admin SPION tidak memiliki izin untuk mereset kata sandi akun Super Administrator.');
        }

        $request->validate([
            'temporary_password' => ['nullable', 'string', 'min:8'],
        ]);

        $tempPassword = $request->filled('temporary_password') 
            ? $request->input('temporary_password') 
            : 'SPION-' . strtoupper(Str::random(6)) . '1!';

        $user->update([
            'password' => Hash::make($tempPassword),
            'must_change_password' => true,
        ]);

        activity('users')
            ->causedBy($request->user())
            ->performedOn($user)
            ->log("Mereset kata sandi akun: {$user->name} menjadi kata sandi sementara");

        return back()
            ->with('status', "Kata sandi untuk {$user->name} berhasil direset.")
            ->with('temp_password', $tempPassword)
            ->with('reset_user_name', $user->name);
    }
}
