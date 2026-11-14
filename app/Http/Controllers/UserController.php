<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Tampilkan daftar pengguna sistem SIPANDA.
     * Secara default menyembunyikan akun yang diarsipkan (soft deleted).
     */
    public function index(Request $request): View
    {
        Gate::authorize('manage-users');
        $query = User::with('roles')->latest();

        // Filter status: arsip, aktif, nonaktif
        if ($request->input('status') === 'archived') {
            $query->onlyTrashed();
        } elseif ($request->input('status') === 'active' || $request->input('status') === '1') {
            $query->where('is_active', true);
        } elseif ($request->input('status') === 'inactive' || $request->input('status') === '0') {
            $query->where('is_active', false);
        }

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

        $users = $query->paginate(10)->withQueryString();
        $roles = UserRole::allowedCases();

        return view('users.index', compact('users', 'roles'));
    }

    /**
     * Tampilkan formulir pembuatan akun petugas/pengguna baru.
     */
    public function create(): View
    {
        Gate::authorize('manage-users');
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
        Gate::authorize('manage-users');
        $isSuperAdmin = auth()->user()->hasRole(UserRole::SUPER_ADMIN->value);

        if (! $isSuperAdmin && $request->input('role') === UserRole::SUPER_ADMIN->value) {
            abort(403, 'Admin SIPANDA tidak memiliki izin untuk membuat akun Super Administrator.');
        }

        // Cek pencadangan identitas oleh akun terarsip (B.5)
        if ($request->filled('username') && User::onlyTrashed()->where('username', $request->input('username'))->exists()) {
            throw ValidationException::withMessages([
                'username' => 'Username ini telah dicadangkan oleh akun yang diarsipkan dan tidak dapat digunakan kembali.',
            ]);
        }

        if ($request->filled('nip') && User::onlyTrashed()->where('nip', $request->input('nip'))->exists()) {
            throw ValidationException::withMessages([
                'nip' => 'NIP ini telah dicadangkan oleh akun yang diarsipkan dan tidak dapat digunakan kembali.',
            ]);
        }

        if ($request->filled('email') && User::onlyTrashed()->where('email', $request->input('email'))->exists()) {
            throw ValidationException::withMessages([
                'email' => 'Email ini telah dicadangkan oleh akun yang diarsipkan dan tidak dapat digunakan kembali.',
            ]);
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
            ->withProperties([
                'action_type' => 'create',
                'target_id' => $user->id,
                'target_name' => $user->name,
                'target_username' => $user->username ?? $user->email,
                'target_role' => $validated['role'],
            ])
            ->log("Membuat akun petugas baru: {$user->name} dengan peran {$validated['role']}");

        return redirect()->route('users.index')->with('status', "Akun petugas {$user->name} berhasil dibuat.");
    }

    /**
     * Tampilkan formulir pengeditan data pengguna yang ditentukan.
     */
    public function edit(User $user): View
    {
        Gate::authorize('manage-users');
        $isSuperAdmin = auth()->user()->hasRole(UserRole::SUPER_ADMIN->value);

        if (! $isSuperAdmin && $user->hasRole(UserRole::SUPER_ADMIN->value)) {
            abort(403, 'Admin SIPANDA tidak memiliki izin untuk mengedit akun Super Administrator.');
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
        Gate::authorize('manage-users');
        $isSuperAdmin = auth()->user()->hasRole(UserRole::SUPER_ADMIN->value);

        if (! $isSuperAdmin && $user->hasRole(UserRole::SUPER_ADMIN->value)) {
            abort(403, 'Admin SIPANDA tidak memiliki izin untuk mengedit akun Super Administrator.');
        }

        if (! $isSuperAdmin && $request->input('role') === UserRole::SUPER_ADMIN->value) {
            abort(403, 'Admin SIPANDA tidak memiliki izin untuk menetapkan peran Super Administrator.');
        }

        // Cek pencadangan identitas oleh akun terarsip (B.5)
        if ($request->filled('username') && User::onlyTrashed()->where('username', $request->input('username'))->where('id', '!=', $user->id)->exists()) {
            throw ValidationException::withMessages([
                'username' => 'Username ini telah dicadangkan oleh akun yang diarsipkan dan tidak dapat digunakan kembali.',
            ]);
        }

        if ($request->filled('nip') && User::onlyTrashed()->where('nip', $request->input('nip'))->where('id', '!=', $user->id)->exists()) {
            throw ValidationException::withMessages([
                'nip' => 'NIP ini telah dicadangkan oleh akun yang diarsipkan dan tidak dapat digunakan kembali.',
            ]);
        }

        if ($request->filled('email') && User::onlyTrashed()->where('email', $request->input('email'))->where('id', '!=', $user->id)->exists()) {
            throw ValidationException::withMessages([
                'email' => 'Email ini telah dicadangkan oleh akun yang diarsipkan dan tidak dapat digunakan kembali.',
            ]);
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
            ->withProperties([
                'action_type' => 'update',
                'target_id' => $user->id,
                'target_name' => $user->name,
                'target_role' => $validated['role'],
            ])
            ->log("Memperbarui data dan peran akun: {$user->name} ({$validated['role']})");

        return redirect()->route('users.index')->with('status', "Data akun {$user->name} berhasil diperbarui.");
    }

    /**
     * Alihkan status aktif/nonaktif akun pengguna yang ditentukan.
     */
    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-users');
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $isSuperAdmin = $request->user()->hasRole(UserRole::SUPER_ADMIN->value);

        if (! $isSuperAdmin && $user->hasRole(UserRole::SUPER_ADMIN->value)) {
            abort(403, 'Admin SIPANDA tidak memiliki izin untuk menonaktifkan akun Super Administrator.');
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        // Jika akun dinonaktifkan, hapus seluruh sesi aktif pada tabel sessions (T-02)
        if (! $user->is_active) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $action = $user->is_active ? 'mengaktifkan' : 'menonaktifkan';

        activity('users')
            ->causedBy($request->user())
            ->performedOn($user)
            ->withProperties([
                'action_type' => 'toggle_status',
                'target_id' => $user->id,
                'new_status' => $user->is_active,
            ])
            ->log(ucfirst($action) . " akun petugas: {$user->name}");

        $statusText = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('status', "Akun {$user->name} berhasil {$statusText}.");
    }

    /**
     * Reset kata sandi pengguna dengan kata sandi sementara acak.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-users');
        $isSuperAdmin = $request->user()->hasRole(UserRole::SUPER_ADMIN->value);

        if (! $isSuperAdmin && $user->hasRole(UserRole::SUPER_ADMIN->value)) {
            abort(403, 'Admin SIPANDA tidak memiliki izin untuk mereset kata sandi akun Super Administrator.');
        }

        $request->validate([
            'temporary_password' => ['nullable', 'string', 'min:8'],
        ]);

        $tempPassword = $request->filled('temporary_password') 
            ? $request->input('temporary_password') 
            : 'SIPANDA-' . strtoupper(Str::random(6)) . '1!';

        $user->update([
            'password' => Hash::make($tempPassword),
            'must_change_password' => true,
        ]);

        activity('users')
            ->causedBy($request->user())
            ->performedOn($user)
            ->withProperties([
                'action_type' => 'reset_password',
                'target_id' => $user->id,
            ])
            ->log("Mereset kata sandi akun: {$user->name} menjadi kata sandi sementara");

        return back()
            ->with('status', "Kata sandi untuk {$user->name} berhasil direset.")
            ->with('temp_password', $tempPassword)
            ->with('reset_user_name', $user->name);
    }

    /**
     * Hapus permanen atau arsipkan akun pengguna berdasarkan riwayat data operasional.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-users');
        // 1. Wajib konfirmasi kata sandi pelaku
        $request->validate([
            'password' => ['required', 'current_password'],
        ], [
            'password.required' => 'Kata sandi konfirmasi wajib diisi untuk melakukan tindakan ini.',
            'password.current_password' => 'Kata sandi konfirmasi yang Anda masukkan tidak sesuai.',
        ]);

        // 2. Evaluasi otorisasi UserPolicy
        $this->authorize('delete', $user);

        $hasHistory = $user->hasHistory();
        $targetId = $user->id;
        $targetName = $user->name;
        $targetUsername = $user->username ?? $user->email;
        $targetNip = $user->nip;
        $targetRole = $user->roles->first()?->name ?? 'tanpa peran';

        // 3. Akhiri semua sesi login akun yang dihapus atau diarsipkan
        DB::table('sessions')->where('user_id', $user->id)->delete();

        if ($hasHistory) {
            // Akun DENGAN riwayat -> arsipkan (soft delete + is_active = false)
            $user->is_active = false;
            $user->save();
            $user->delete();

            activity('users')
                ->causedBy($request->user())
                ->performedOn($user)
                ->withProperties([
                    'action_type' => 'archive',
                    'target_id' => $targetId,
                    'target_name' => $targetName,
                    'target_username' => $targetUsername,
                    'target_nip' => $targetNip,
                    'target_role' => $targetRole,
                ])
                ->log("Mengarsipkan akun pengguna: {$targetName} (@{$targetUsername}) dengan peran {$targetRole} karena memiliki riwayat operasional");

            return redirect()->route('users.index')->with('status', "Akun pengguna {$targetName} memiliki riwayat operasional dan berhasil diarsipkan.");
        } else {
            // Akun TANPA riwayat -> hapus permanen (forceDelete)
            activity('users')
                ->causedBy($request->user())
                ->withProperties([
                    'action_type' => 'force_delete',
                    'target_id' => $targetId,
                    'target_name' => $targetName,
                    'target_username' => $targetUsername,
                    'target_nip' => $targetNip,
                    'target_role' => $targetRole,
                ])
                ->log("Menghapus permanen akun pengguna tanpa riwayat: {$targetName} (@{$targetUsername}) dengan peran {$targetRole}");

            $user->forceDelete();

            return redirect()->route('users.index')->with('status', "Akun pengguna {$targetName} tanpa riwayat berhasil dihapus secara permanen.");
        }
    }

    /**
     * Pulihkan akun pengguna yang sebelumnya diarsipkan (khusus Super Admin).
     */
    public function restore(Request $request, int|string $id): RedirectResponse
    {
        Gate::authorize('manage-users');
        $user = User::onlyTrashed()->findOrFail($id);

        $this->authorize('restore', $user);

        $user->restore();
        $user->is_active = true;
        $user->save();

        activity('users')
            ->causedBy($request->user())
            ->performedOn($user)
            ->withProperties([
                'action_type' => 'restore',
                'target_id' => $user->id,
                'target_name' => $user->name,
                'target_username' => $user->username ?? $user->email,
                'target_nip' => $user->nip,
                'target_role' => $user->roles->first()?->name ?? 'tanpa peran',
            ])
            ->log("Memulihkan akun pengguna yang sebelumnya diarsipkan: {$user->name}");

        return back()->with('status', "Akun pengguna {$user->name} berhasil dipulihkan dari arsip.");
    }
}
