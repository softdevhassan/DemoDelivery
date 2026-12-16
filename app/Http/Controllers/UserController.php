<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Map UserPolicy explicitly on controller boot.
     */
    public function __construct()
    {
        Gate::policy(User::class, UserPolicy::class);
    }

    /**
     * Authorize that the currently authenticated user is an administrator.
     * Throws 403 Forbidden for non-admin users (Cashier, Manager, etc.).
     */
    protected function authorizeAdmin(Request $request, string $ability = 'viewAny', mixed $arguments = null): void
    {
        /** @var User|null $user */
        $user = $request->user() ?? Auth::user();

        if (! $user || ! $user->isAdmin()) {
            abort(403, 'Unauthorized. Administrator access required.');
        }

        Gate::forUser($user)->authorize($ability, $arguments ?? User::class);
    }

    /**
     * Display a listing of system users with search, role, and status filtering.
     */
    public function index(Request $request): View
    {
        $this->authorizeAdmin($request, 'viewAny');
        $hasUsername = Schema::hasColumn('users', 'username');
        $hasRole = Schema::hasColumn('users', 'role');
        $hasStatus = Schema::hasColumn('users', 'status');

        $query = User::query();

        // Search by name, phone, email, or username
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search, $hasUsername) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");

                if ($hasUsername) {
                    $q->orWhere('username', 'like', "%{$search}%");
                }
            });
        }

        // Role filter (Admin, Cashier, Manager)
        if ($hasRole && $request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        // Status filter (Active, Inactive)
        if ($hasStatus && $request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $users = $query->orderBy('id', 'desc')->paginate((int) $request->input('per_page', 100))->withQueryString();

        $stats = [
            'total' => User::count(),
            'active' => $hasStatus ? User::where('status', 'Active')->count() : User::count(),
            'inactive' => $hasStatus ? User::where('status', 'Inactive')->count() : 0,
            'admins' => $hasRole ? User::where('role', 'Admin')->count() : User::where('id', 1)->count(),
            'cashiers' => $hasRole ? User::where('role', 'Cashier')->count() : 0,
            'managers' => $hasRole ? User::where('role', 'Manager')->count() : 0,
        ];

        return view('users.index', compact('users', 'stats', 'hasUsername', 'hasRole', 'hasStatus'));
    }

    /**
     * Show the form for creating a new user.
     */
    public function create(Request $request): View
    {
        $this->authorizeAdmin($request, 'create');

        $statuses = ['Active', 'Inactive'];
        $permissionModules = User::PERMISSION_MODULES;

        return view('users.create', compact('statuses', 'permissionModules'));
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request, 'create');

        $hasUsername = Schema::hasColumn('users', 'username');
        $hasRole = Schema::hasColumn('users', 'role');
        $hasStatus = Schema::hasColumn('users', 'status');

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'phone' => ['nullable', 'string', 'max:30', 'unique:users,phone'],
            'email' => ['nullable', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'in:'.implode(',', array_keys(User::PERMISSION_MODULES))],
        ];

        if ($hasRole) {
            $rules['role'] = ['nullable', 'string', 'in:Admin,Cashier,Manager,Staff'];
        }

        if ($hasStatus) {
            $rules['status'] = ['required', 'string', 'in:Active,Inactive'];
        }

        $validated = $request->validate($rules);

        $phone = $validated['phone'] ?? null;
        if (empty($phone) && ! empty($request->email)) {
            $digits = preg_replace('/[^0-9]/', '', (string) $request->email);
            $phone = ! empty($digits) ? substr($digits, 0, 15) : '03'.substr((string) abs(crc32((string) $request->email)), 0, 9);
        }

        $email = $validated['email'] ?? null;
        if (empty($email) && ! empty($phone)) {
            $cleanPhone = preg_replace('/[^a-zA-Z0-9]/', '', (string) $phone);
            $email = "user_{$cleanPhone}@demodelivery.local";
        }

        $userData = [
            'name' => $validated['name'],
            'phone' => $phone,
            'email' => $email ?? (! empty($validated['username']) ? $validated['username'].'@demodelivery.local' : 'user_'.time().'@demodelivery.local'),
            'password' => Hash::make($validated['password']),
        ];

        if ($hasUsername && array_key_exists('username', $validated)) {
            $userData['username'] = ! empty($validated['username']) ? strtolower((string) $validated['username']) : null;
        }

        if ($hasRole) {
            $userData['role'] = $validated['role'] ?? 'Staff';
        }

        if ($hasStatus && isset($validated['status'])) {
            $userData['status'] = $validated['status'];
        }

        // Format permissions array
        $rawPerms = (array) ($request->input('permissions', []));
        $cleanPerms = [];
        foreach ($rawPerms as $k => $v) {
            if (is_string($k) && ! is_numeric($k)) {
                if ($v && array_key_exists($k, User::PERMISSION_MODULES)) {
                    $cleanPerms[] = $k;
                }
            } elseif (is_string($v) && array_key_exists($v, User::PERMISSION_MODULES)) {
                $cleanPerms[] = $v;
            }
        }

        if (empty($cleanPerms) && ! $request->has('permissions') && $request->filled('role')) {
            $cleanPerms = array_keys(User::PERMISSION_MODULES);
        }

        $userData['permissions'] = array_values(array_unique($cleanPerms));

        $user = User::create($userData);

        return redirect()->route('users.index')
            ->with('success', "User {$user->name} created successfully.");
    }

    /**
     * Display the specified user (redirect to edit).
     */
    public function show(Request $request, User $user): RedirectResponse
    {
        $this->authorizeAdmin($request, 'view', $user);

        return redirect()->route('users.edit', $user);
    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit(Request $request, User $user): View
    {
        $this->authorizeAdmin($request, 'update', $user);

        $statuses = ['Active', 'Inactive'];
        $isSystemAdmin = $this->isSystemAdmin($user);
        $permissionModules = User::PERMISSION_MODULES;

        return view('users.edit', compact('user', 'statuses', 'isSystemAdmin', 'permissionModules'));
    }

    /**
     * Update the specified user in storage.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorizeAdmin($request, 'update', $user);

        $hasUsername = Schema::hasColumn('users', 'username');
        $hasRole = Schema::hasColumn('users', 'role');
        $hasStatus = Schema::hasColumn('users', 'status');
        $isSystemAdmin = $this->isSystemAdmin($user);

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($user->id)],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'in:'.implode(',', array_keys(User::PERMISSION_MODULES))],
        ];

        if ($hasRole) {
            $rules['role'] = ['nullable', 'string', 'in:Admin,Cashier,Manager,Staff'];
        }

        if ($hasStatus) {
            $rules['status'] = ['required', 'string', 'in:Active,Inactive'];
        }

        $validated = $request->validate($rules);

        $phone = $validated['phone'] ?? $user->phone;
        if (empty($phone) && ! empty($request->email)) {
            $digits = preg_replace('/[^0-9]/', '', (string) $request->email);
            $phone = ! empty($digits) ? substr($digits, 0, 15) : '03'.substr((string) abs(crc32((string) $request->email)), 0, 9);
        }

        $email = $validated['email'] ?? $user->email;
        if (empty($email) && ! empty($phone)) {
            $cleanPhone = preg_replace('/[^a-zA-Z0-9]/', '', (string) $phone);
            $email = "user_{$cleanPhone}@demodelivery.local";
        }

        $userData = [
            'name' => $validated['name'],
            'phone' => $phone,
            'email' => $email,
        ];

        if ($hasUsername && array_key_exists('username', $validated)) {
            $userData['username'] = ! empty($validated['username']) ? strtolower((string) $validated['username']) : null;
        }

        // Prevent stripping admin role or deactivating system admin
        if ($isSystemAdmin) {
            $userData['role'] = 'Admin';
            $userData['permissions'] = array_keys(User::PERMISSION_MODULES);
        } else {
            $selectedRole = $validated['role'] ?? ($user->role ?? 'Staff');
            if ($hasRole) {
                $userData['role'] = $selectedRole;
            }

            if ($selectedRole === 'Admin') {
                $userData['permissions'] = array_keys(User::PERMISSION_MODULES);
            } else {
                $rawPerms = (array) ($request->input('permissions', []));
                $cleanPerms = [];
                foreach ($rawPerms as $k => $v) {
                    if (is_string($k) && ! is_numeric($k)) {
                        if ($v && array_key_exists($k, User::PERMISSION_MODULES)) {
                            $cleanPerms[] = $k;
                        }
                    } elseif (is_string($v) && array_key_exists($v, User::PERMISSION_MODULES)) {
                        $cleanPerms[] = $v;
                    }
                }
                $userData['permissions'] = array_values(array_unique($cleanPerms));
            }
        }

        if ($hasStatus) {
            $userData['status'] = $isSystemAdmin ? 'Active' : $validated['status'];
        }

        if (! empty($validated['password'])) {
            $userData['password'] = Hash::make($validated['password']);
        }

        $user->update($userData);

        return redirect()->route('users.index')
            ->with('success', "User {$user->name} updated successfully.");
    }

    /**
     * Remove the specified user from storage.
     * Strict 403 Forbidden protection for system administrator.
     */
    public function destroy(Request $request, User|string|int $user): JsonResponse|RedirectResponse
    {
        $hasUsername = Schema::hasColumn('users', 'username');

        if ($user instanceof User) {
            $targetUser = $user;
            $userIdentifier = (string) ($user->username ?? $user->email ?? $user->id);
        } else {
            $userIdentifier = (string) $user;
            $query = User::where('id', $user)
                ->orWhere('email', $user)
                ->orWhere('name', $user);

            if ($hasUsername) {
                $query->orWhere('username', $user);
            }

            $targetUser = $query->first();
        }

        $this->authorizeAdmin($request, 'delete', $targetUser ?? User::class);

        $isAdminIdentifier = in_array(strtolower($userIdentifier), ['1', 'admin', 'admin@demodelivery.test', 'admin@demodelivery.test', 'system admin'], true);

        // If target user not found by query, but identifier indicates admin, forbid immediately
        if (! $targetUser) {
            if ($isAdminIdentifier) {
                abort(403, 'Deleting system administrator is strictly forbidden.');
            }
            abort(404, 'User not found.');
        }

        if ($isAdminIdentifier || $this->isSystemAdmin($targetUser)) {
            abort(403, 'Deleting system administrator is strictly forbidden.');
        }

        // Prevent user deleting their own active session
        $currentUserId = Auth::id();
        if ($currentUserId !== null && (int) $currentUserId === (int) $targetUser->id) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => 'You cannot delete your own logged-in account.',
                ], 422);
            }

            return redirect()->route('users.index')
                ->with('error', 'You cannot delete your own logged-in account.');
        }

        $userName = $targetUser->name;
        $targetUser->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'User deleted successfully.',
            ]);
        }

        return redirect()->route('users.index')
            ->with('success', "User {$userName} deleted successfully.");
    }

    /**
     * Toggle user active/inactive status.
     */
    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        $this->authorizeAdmin($request, 'toggleStatus', $user);

        if ($this->isSystemAdmin($user)) {
            abort(403, 'Cannot change system administrator status.');
        }

        if (! Schema::hasColumn('users', 'status')) {
            return redirect()->back()->with('error', 'Status column not yet enabled.');
        }

        $user->status = ($user->status === 'Active') ? 'Inactive' : 'Active';
        $user->save();

        $label = $user->status === 'Active' ? 'activated' : 'deactivated';

        return redirect()->back()
            ->with('success', "User {$user->name} has been {$label}.");
    }

    /**
     * Check if a given user is the system administrator.
     */
    public function isSystemAdmin(User $user): bool
    {
        if ($user->id === 1) {
            return true;
        }

        if (strtolower($user->email) === 'admin@demodelivery.test' || strtolower($user->email) === 'admin@demodelivery.test') {
            return true;
        }

        if (strtolower($user->name) === 'system admin') {
            return true;
        }

        if (isset($user->username) && strtolower((string) $user->username) === 'admin') {
            return true;
        }

        return false;
    }
}
