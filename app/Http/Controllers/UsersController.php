<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Jurusan;
use App\Models\Prodi;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UsersController extends Controller
{


    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        if (!auth()->user()->hasPermission('view_users')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }
        
        $users = User::with(['jurusan', 'prodi', 'roles'])->orderBy('nama_lengkap')->paginate(15);
        return view('users.index', compact('users'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        if (!auth()->user()->hasPermission('create_users')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }
        
        $jurusans = Jurusan::orderBy('nama')->get();
        $prodies = Prodi::orderBy('nama')->get();
        $roles = Role::orderBy('name')->get();
        return view('users.create', compact('jurusans', 'prodies', 'roles'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        if (!auth()->user()->hasPermission('create_users')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }
        
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
            'homebase_jurusan_id' => 'nullable|exists:jurusan,id',
            'prodi_id' => 'nullable|exists:prodi,id',
            'role_ids' => 'required|array',
            'role_ids.*' => 'exists:roles,id',
            'is_active' => 'boolean',
        ]);

        $userData = [
            'nama_lengkap' => $request->name,  // Map to the actual column name
            'email' => $request->email,
            'password' => $request->password,  // This will trigger the setPasswordAttribute which handles hashing and sets password_hash
            'homebase_jurusan_id' => $request->homebase_jurusan_id,
            'prodi_id' => $request->prodi_id,
            'is_active' => $request->is_active ?? true,
        ];

        $user = User::create($userData);

        // Sync roles
        $user->roles()->attach($request->role_ids);

        return redirect()->route('users.index')->with('success', 'User berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user): View
    {
        if (!auth()->user()->hasPermission('edit_users')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }
        
        $jurusans = Jurusan::orderBy('nama')->get();
        $prodies = Prodi::orderBy('nama')->get();
        $roles = Role::orderBy('name')->get();
        return view('users.edit', compact('user', 'jurusans', 'prodies', 'roles'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        if (!auth()->user()->hasPermission('edit_users')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }
        
        $validationRules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'homebase_jurusan_id' => 'nullable|exists:jurusan,id',
            'prodi_id' => 'nullable|exists:prodi,id',
            'role_ids' => 'required|array',
            'role_ids.*' => 'exists:roles,id',
            'is_active' => 'boolean',
        ];

        // Add password validation if a new password is being set
        if ($request->filled('password')) {
            $validationRules['password'] = 'required|string|min:6|confirmed';
        }

        $request->validate($validationRules);

        $data = [
            'nama_lengkap' => $request->name,  // Map to the actual column name
            'email' => $request->email,
            'homebase_jurusan_id' => $request->homebase_jurusan_id,
            'prodi_id' => $request->prodi_id,
            'is_active' => $request->is_active ?? false,
        ];

        // Update password if provided
        if ($request->filled('password')) {
            $data['password'] = $request->password;        // This will trigger setPasswordAttribute which handles hashing and sets password_hash
        }

        $user->update($data);

        // Sync roles
        $user->roles()->sync($request->role_ids);

        return redirect()->route('users.index')->with('success', 'User berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user): RedirectResponse
    {
        if (!auth()->user()->hasPermission('delete_users')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }
        
        if ($user->id === auth()->id()) {
            return redirect()->route('users.index')->with('error', 'Tidak dapat menghapus akun sendiri.');
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'User berhasil dihapus.');
    }

    /**
     * Toggle user active status
     */
    public function toggleStatus(User $user): RedirectResponse
    {
        if (!auth()->user()->hasPermission('edit_users')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }
        
        if ($user->id === auth()->id()) {
            return redirect()->route('users.index')->with('error', 'Tidak dapat mengubah status akun sendiri.');
        }

        $user->update(['is_active' => !$user->is_active]);

        $status = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return redirect()->route('users.index')->with('success', "User berhasil {$status}.");
    }

    /**
     * Update user roles
     */
    public function updateRoles(Request $request, User $user): RedirectResponse
    {
        if (!auth()->user()->hasPermission('edit_users')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }
        
        $request->validate([
            'role_ids' => 'required|array',
            'role_ids.*' => 'exists:roles,id',
        ]);

        $user->roles()->sync($request->role_ids);

        return redirect()->route('users.index')->with('success', 'Role user berhasil diperbarui.');
    }
}
