<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('manage-users');
        $query = User::with('roles')->latest();

        $status = $request->input('status');
        if ($status === 'archived') {
            $query->onlyTrashed();
        } elseif ($status === 'active' || $status === '1') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive' || $status === '0') {
            $query->where('is_active', false);
        }

        if ($search = $request->input('search')) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('username', 'like', "%{$search}%")
                ->orWhere('nip', 'like', "%{$search}%"));
        }

        if ($role = $request->input('role')) {
            $query->whereHas('roles', fn ($q) => $q->where('name', $role));
        }

        return view('users.index', [
            'users' => $query->paginate(10)->withQueryString(),
            'roles' => UserRole::allowedCases(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('manage-users');

        return view('users.create', ['roles' => $this->assignableRoles()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-users');

        $this->ensureNotReservedByArchived($request);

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

        $this->logUserActivity($request->user(), $user, [
            'action_type' => 'create',
            'target_id' => $user->id,
            'target_name' => $user->name,
            'target_username' => $user->username ?? $user->email,
            'target_role' => $validated['role'],
        ], "Membuat akun petugas baru: {$user->name} dengan peran {$validated['role']}");

        return redirect()->route('users.index')->with('status', "Akun petugas {$user->name} berhasil dibuat.");
    }

    public function edit(User $user): View
    {
        Gate::authorize('manage-users');

        return view('users.edit', ['user' => $user, 'roles' => $this->assignableRoles()]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-users');

        $this->ensureNotReservedByArchived($request, $user->id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'username' => ['nullable', 'string', 'alpha_dash', 'max:50', 'unique:users,username,' . $user->id],
            'nip' => ['nullable', 'string', 'digits_between:8,25', 'unique:users,nip,' . $user->id],
            'role' => ['required', 'string', 'in:' . implode(',', UserRole::allowedValues())],
        ]);

        if ($user->hasAnyRole(UserRole::adminRoles()) && ! in_array($validated['role'], UserRole::adminRoles(), true)) {
            if ($user->id === $request->user()->id) {
                return back()->with('error', 'Anda tidak dapat menurunkan peran akun Admin Anda sendiri.');
            }

            $activeAdminCount = User::where('is_active', true)
                ->whereHas('roles', fn ($q) => $q->whereIn('name', UserRole::adminRoles()))
                ->count();

            if ($activeAdminCount <= 1) {
                return back()->with('error', 'Tidak dapat menurunkan peran Administrator aktif terakhir dalam sistem.');
            }
        }

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'username' => $validated['username'] ?? null,
            'nip' => $validated['nip'] ?? null,
        ]);

        $user->syncRoles([$validated['role']]);

        $this->logUserActivity($request->user(), $user, [
            'action_type' => 'update',
            'target_id' => $user->id,
            'target_name' => $user->name,
            'target_role' => $validated['role'],
        ], "Memperbarui data dan peran akun: {$user->name} ({$validated['role']})");

        return redirect()->route('users.index')->with('status', "Data akun {$user->name} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-users');
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        if (! $user->is_active) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $action = $user->is_active ? 'mengaktifkan' : 'menonaktifkan';
        $this->logUserActivity($request->user(), $user, [
            'action_type' => 'toggle_status',
            'target_id' => $user->id,
            'new_status' => $user->is_active,
        ], ucfirst($action) . " akun petugas: {$user->name}");

        $statusText = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('status', "Akun {$user->name} berhasil {$statusText}.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-users');

        $request->validate(['temporary_password' => ['nullable', 'string', 'min:8']]);

        $tempPassword = $request->filled('temporary_password')
            ? $request->input('temporary_password')
            : 'SIPANDA-' . strtoupper(Str::random(6)) . '1!';

        $user->update([
            'password' => Hash::make($tempPassword),
            'must_change_password' => true,
        ]);

        DB::table('sessions')->where('user_id', $user->id)->delete();

        $this->logUserActivity($request->user(), $user, [
            'action_type' => 'reset_password',
            'target_id' => $user->id,
        ], "Mereset kata sandi akun: {$user->name} menjadi kata sandi sementara");

        return back()
            ->with('status', "Kata sandi untuk {$user->name} berhasil direset.")
            ->with('temp_password', $tempPassword)
            ->with('reset_user_name', $user->name);
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-users');
        $request->validate([
            'password' => ['required', 'current_password'],
        ], [
            'password.required' => 'Kata sandi konfirmasi wajib diisi untuk melakukan tindakan ini.',
            'password.current_password' => 'Kata sandi konfirmasi yang Anda masukkan tidak sesuai.',
        ]);

        $this->authorize('delete', $user);

        $hasHistory = $user->hasHistory();
        $props = [
            'action_type' => $hasHistory ? 'archive' : 'force_delete',
            'target_id' => $user->id,
            'target_name' => $user->name,
            'target_username' => $user->username ?? $user->email,
            'target_nip' => $user->nip,
            'target_role' => $user->roles->first()?->name ?? 'tanpa peran',
        ];

        DB::table('sessions')->where('user_id', $user->id)->delete();

        if ($hasHistory) {
            $user->is_active = false;
            $user->save();
            $user->delete();

            $this->logUserActivity(
                $request->user(),
                $user,
                $props,
                "Mengarsipkan akun pengguna: {$props['target_name']} (@{$props['target_username']}) dengan peran {$props['target_role']} karena memiliki riwayat operasional"
            );

            return redirect()->route('users.index')->with('status', "Akun pengguna {$props['target_name']} memiliki riwayat operasional dan berhasil diarsipkan.");
        }

        $this->logUserActivity(
            $request->user(),
            null,
            $props,
            "Menghapus permanen akun pengguna tanpa riwayat: {$props['target_name']} (@{$props['target_username']}) dengan peran {$props['target_role']}"
        );

        $user->forceDelete();

        return redirect()->route('users.index')->with('status', "Akun pengguna {$props['target_name']} tanpa riwayat berhasil dihapus secara permanen.");
    }

    public function restore(Request $request, int|string $id): RedirectResponse
    {
        Gate::authorize('manage-users');
        $user = User::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $user);

        $user->restore();
        $user->is_active = true;
        $user->save();

        $this->logUserActivity($request->user(), $user, [
            'action_type' => 'restore',
            'target_id' => $user->id,
            'target_name' => $user->name,
            'target_username' => $user->username ?? $user->email,
            'target_nip' => $user->nip,
            'target_role' => $user->roles->first()?->name ?? 'tanpa peran',
        ], "Memulihkan akun pengguna yang sebelumnya diarsipkan: {$user->name}");

        return back()->with('status', "Akun pengguna {$user->name} berhasil dipulihkan dari arsip.");
    }

    private function assignableRoles(): Collection
    {
        return collect(UserRole::allowedCases());
    }

    private function ensureNotReservedByArchived(Request $request, ?int $ignoreId = null): void
    {
        foreach (['username' => 'Username', 'nip' => 'NIP', 'email' => 'Email'] as $field => $label) {
            if (! $request->filled($field)) {
                continue;
            }
            $q = User::onlyTrashed()->where($field, $request->input($field));
            if ($ignoreId !== null) {
                $q->where('id', '!=', $ignoreId);
            }
            if ($q->exists()) {
                throw ValidationException::withMessages([
                    $field => "{$label} ini telah dicadangkan oleh akun yang diarsipkan dan tidak dapat digunakan kembali.",
                ]);
            }
        }
    }

    private function logUserActivity(?User $actor, ?User $subject, array $properties, string $message): void
    {
        $logger = activity('users')->causedBy($actor);
        if ($subject !== null) {
            $logger->performedOn($subject);
        }
        $logger->withProperties($properties)->log($message);
    }
}
