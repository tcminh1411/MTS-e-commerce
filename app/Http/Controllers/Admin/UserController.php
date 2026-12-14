<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminSort;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UserController extends Controller
{
    private const ADMIN_ACCOUNT_ROLES = ['admin', 'staff', 'warehouse', 'sales', 'catalog'];

    public function index(Request $request): View
    {
        $extra = request()->validate([
            'account_status' => ['nullable', 'string', 'in:active,inactive'],
            'role' => ['nullable', 'string', 'max:125'],
        ]);

        $columnMap = [
            0 => 'full_name',
        ];

        $type = $request->query('type', 'admin');
        abort_unless(is_string($type) && in_array($type, ['admin', 'user'], true), 404);

        $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $keyword = trim((string) $request->query('q', ''));

        $usersQuery = User::query()
            ->with('roles')
            ->when($type === 'admin', function (Builder $query): void {
                $query->whereHas('roles', function (Builder $rolesQuery): void {
                    $rolesQuery->whereIn('name', self::ADMIN_ACCOUNT_ROLES);
                });
            }, function (Builder $query): void {
                $query->whereDoesntHave('roles', function (Builder $rolesQuery): void {
                    $rolesQuery->whereIn('name', self::ADMIN_ACCOUNT_ROLES);
                });
            })
            ->when($keyword !== '', function (Builder $query) use ($keyword): void {
                $query->where(function (Builder $searchQuery) use ($keyword): void {
                    $searchQuery->where('full_name', 'like', "%{$keyword}%")
                        ->orWhere('email', 'like', "%{$keyword}%")
                        ->orWhere('phone', 'like', "%{$keyword}%");
                });
            });

        $users = $usersQuery
            ->when(isset($extra['account_status']), fn ($q) => $q->where('status', $extra['account_status']))
            ->when(isset($extra['role']), fn ($q) => $q->whereHas('roles', fn ($roles) => $roles->where('roles.name', $extra['role'])->where('guard_name', 'web')))
            ->tap(fn ($builder) => AdminSort::apply($builder, $columnMap))
            ->paginate(15)->withQueryString();

        $roleOptions = Role::query()->where('guard_name', 'web')
            ->when($type === 'admin',
                fn ($roles) => $roles->whereIn('name', self::ADMIN_ACCOUNT_ROLES),
                fn ($roles) => $roles->whereNotIn('name', self::ADMIN_ACCOUNT_ROLES))
            ->orderBy('name')->pluck('name', 'name')->all();

        return view('admin.users.index', compact('roleOptions', 'users', 'type', 'keyword'));
    }

    public function create(): View
    {
        $roles = $this->availableRoles();

        return view('admin.users.create', compact('roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $roles = $this->availableRoles();
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:191', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('users', 'phone')],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => [
                'required',
                'string',
                Rule::in($roles->pluck('name')->all()),
                Rule::exists('roles', 'name')->where('guard_name', 'web'),
            ],
        ]);

        $role = $roles->firstWhere('name', $data['role']);
        abort_if($role === null, 404);
        $this->authorizeGrants($role->permissions);

        $user = DB::transaction(function () use ($data, $role): User {
            $user = User::create([
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make($data['password']),
                'status' => 'active',
            ]);
            $user->assignRole($role);

            return $user;
        });

        return redirect()->route('admin.users.edit', ['user' => $user, 'type' => 'admin'])
            ->with('success', 'Đã tạo tài khoản quản trị.');
    }

    public function edit(Request $request, User $user): View
    {
        $this->authorizeTarget($user);
        $isAdminAccount = $this->isAdminAccount($user);
        $isPrimaryAdmin = $user->hasRole('admin');
        $type = $isAdminAccount ? 'admin' : 'user';
        $requestedType = $request->query('type', $type);
        abort_unless($requestedType === $type, 404);

        $permissions = collect();
        $rolePermissions = collect();
        $assignableRoles = collect();
        $selectedPermissionIds = [];
        $permissionMode = 'role';

        if ($isAdminAccount && ! $isPrimaryAdmin) {
            $assignableRoles = $this->availableRoles();
            $permissions = Permission::query()
                ->where('guard_name', 'web')
                ->orderBy('name')
                ->get()
                ->filter(fn ($permission) => $request->user()->can($permission->name))
                ->groupBy(fn (Permission $permission): string => Str::before($permission->name, '.'));

            $defaultRolePermissions = $user->getRoleDefaultPermissions();
            $rolePermissions = $defaultRolePermissions
                ->sortBy('name')
                ->groupBy(fn (Permission $permission): string => Str::before($permission->name, '.'));
            $selectedPermissionIds = $user->permissions_override
                ? $user->getDirectPermissions()->pluck('id')->all()
                : $defaultRolePermissions->pluck('id')->all();
            $oldPermissionIds = old('permissions');
            if (is_array($oldPermissionIds)) {
                $selectedPermissionIds = $oldPermissionIds;
            }
            $permissionMode = $user->permissions_override ? 'custom' : 'role';
        }

        return view('admin.users.edit', compact(
            'user',
            'type',
            'isAdminAccount',
            'isPrimaryAdmin',
            'permissions',
            'rolePermissions',
            'assignableRoles',
            'permissionMode',
            'selectedPermissionIds',
        ));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorizeTarget($user);
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:191', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($user->id)],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        if ($data['status'] === 'inactive' && ($user->id === Auth::id() || $user->hasRole('admin'))) {
            return back()
                ->withErrors(['status' => 'Không thể khóa tài khoản admin chính hoặc tài khoản đang đăng nhập.'])
                ->withInput();
        }

        $user->update([
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'status' => $data['status'],
        ]);

        $type = $this->isAdminAccount($user) ? 'admin' : 'user';

        return redirect()->route('admin.users.index', ['type' => $type])
            ->with('success', 'Đã cập nhật tài khoản.');
    }

    public function updatePermissions(Request $request, User $user): RedirectResponse
    {
        $this->authorizeTarget($user);
        abort_if($user->is($request->user()), 403);
        abort_unless($this->isAdminAccount($user) && ! $user->hasRole('admin'), 403);

        $data = $request->validate([
            'mode' => ['required', Rule::in(['role', 'custom'])],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('permissions', 'id')->where('guard_name', 'web'),
            ],
        ]);

        DB::transaction(function () use ($data, $user): void {
            if ($data['mode'] === 'role') {
                $this->authorizeGrants($user->getRoleDefaultPermissions());
                $user->syncPermissions([]);
                $user->permissions_override = false;
                $user->save();

                return;
            }

            $permissions = Permission::query()
                ->where('guard_name', 'web')
                ->whereIn('id', $data['permissions'] ?? [])
                ->get();

            $this->authorizeGrants($permissions);
            $user->syncPermissions($permissions);
            $user->permissions_override = true;
            $user->save();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('admin.users.edit', [
            'user' => $user,
            'type' => 'admin',
        ])->with('success', 'Đã cập nhật quyền tài khoản.');
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $this->authorizeTarget($user);
        abort_if($user->is($request->user()), 403);
        abort_unless($this->isAdminAccount($user) && ! $user->hasRole('admin'), 403);

        $roles = $this->availableRoles();
        $data = $request->validate([
            'role' => [
                'required',
                'string',
                Rule::in($roles->pluck('name')->all()),
                Rule::exists('roles', 'name')->where('guard_name', 'web'),
            ],
        ]);

        $role = $roles->firstWhere('name', $data['role']);
        abort_if($role === null, 404);
        $this->authorizeGrants($role->permissions);

        DB::transaction(function () use ($role, $user): void {
            $user->syncRoles($role);
            $user->syncPermissions([]);
            $user->permissions_override = false;
            $user->save();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('admin.users.edit', ['user' => $user, 'type' => 'admin'])
            ->with('success', 'Đã gán vai trò và quyền mặc định.');
    }

    private function authorizeTarget(User $target): void
    {
        if (! Auth::user()->hasRole('admin')) {
            abort_if($target->hasRole('admin'), 403);
            $this->authorizeGrants($target->getAllPermissions());
        }
    }

    private function authorizeGrants(Collection $permissions): void
    {
        $actor = Auth::user();
        abort_unless($permissions->every(fn ($permission) => $actor->can($permission->name)), 403);
    }

    private function availableRoles(): Collection
    {
        $query = Role::query()
            ->where('guard_name', 'web')
            ->whereIn('name', self::ADMIN_ACCOUNT_ROLES);

        if (! Auth::user()?->hasRole('admin')) {
            $query->where('name', '!=', 'admin');
        }

        $actor = Auth::user();

        return $query->with('permissions')->orderBy('name')->get()
            ->filter(fn ($role) => $role->permissions->every(fn ($permission) => $actor->can($permission->name)));
    }

    private function isAdminAccount(User $user): bool
    {
        return $user->roles()
            ->whereIn('name', self::ADMIN_ACCOUNT_ROLES)
            ->exists();
    }
}
