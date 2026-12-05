@extends('layouts.dms')

@section('title', 'Users and Roles')

@section('content')

@php
    $permissionKeys = $permissionKeys ?? [];
    $adminAccessPermission = $adminAccessPermission ?? \App\Support\DmsPermissionCatalog::ADMIN_ACCESS;
    $roleLabel = [\App\Http\Controllers\UserController::class, 'roleLabel'];
    $uiActions = \App\Support\DmsPermissionCatalog::uiActions();
    $directory = $users->map(function ($user) use ($roleLabel) {
        $role = $user->roles->first()?->name;

        return [
            'id' => $user->id,
            'hay' => strtolower(trim($user->name.' '.$user->email.' '.($user->phone ?? '').' '.$roleLabel($role))),
        ];
    })->values();
    $avatarTones = [
        'bg-indigo-100 text-indigo-700',
        'bg-emerald-100 text-emerald-700',
        'bg-sky-100 text-sky-700',
        'bg-amber-100 text-amber-800',
        'bg-rose-100 text-rose-700',
        'bg-violet-100 text-violet-700',
    ];
    $roleTones = [
        'super-admin' => 'bg-violet-50 text-violet-700 ring-violet-200',
        'client-admin' => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
        'owner' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'sales-manager' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'salesperson' => 'bg-cyan-50 text-cyan-800 ring-cyan-200',
        'finance' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'accounts' => 'bg-teal-50 text-teal-700 ring-teal-200',
        'warehouse' => 'bg-orange-50 text-orange-800 ring-orange-200',
        'driver' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'delivery-person' => 'bg-fuchsia-50 text-fuchsia-700 ring-fuchsia-200',
        'purchase' => 'bg-lime-50 text-lime-800 ring-lime-200',
        'management' => 'bg-blue-50 text-blue-700 ring-blue-200',
    ];
@endphp

<div
    x-data="{
        permissionUser: null,
        selectedPermissions: [],
        adminAccess: false,
        allPermissions: @js($permissionKeys),
        adminAccessKey: @js($adminAccessPermission),
        permissionMode: 'custom',
        saving: false,
        message: '',
        formOpen: {{ $errors->any() && (old('form') === 'create' || str_starts_with((string) old('form'), 'edit-')) ? 'true' : 'false' }},
        formMode: '{{ old('form') && str_starts_with((string) old('form'), 'edit-') ? 'edit' : 'create' }}',
        editId: {{ old('form') && str_starts_with((string) old('form'), 'edit-') ? (int) str_replace('edit-', '', (string) old('form')) : 'null' }},
        editUrl: '',
        newRoleName: '',
        creatingRole: false,
        roleMessage: '',
        q: '',
        permQuery: '',
        createPermQuery: '',
        createAdminAccess: {{ old('admin_access') ? 'true' : 'false' }},
        people: @js($directory),
        photoPreview: '',
        isSuperAdmin: @js((bool) $isSuperAdmin),
        adminLevelRoles: @js($adminLevelRoles ?? ['super-admin', 'client-admin']),
        editRole: @js(old('role', '')),

        rowVisible(id) {
            const person = this.people.find(item => item.id === id)
            const needle = this.q.trim().toLowerCase()
            return needle === '' || (person?.hay || '').includes(needle)
        },

        init() {
            if (this.formMode === 'edit' && this.editId) {
                this.editUrl = '{{ url('/users') }}/' + this.editId
            }
        },

        openCreate() {
            this.formMode = 'create'
            this.editId = null
            this.editUrl = ''
            this.photoPreview = ''
            this.createPermQuery = ''
            this.roleMessage = ''
            this.createAdminAccess = false
            this.editRole = ''
            this.formOpen = true
            this.$nextTick(() => this.fillForm({ name: '', phone: '', email: '', role: '', permissions: [], admin_access: false }))
        },

        openEditor(user) {
            this.formMode = 'edit'
            this.editId = user.id
            this.editUrl = '{{ url('/users') }}/' + user.id
            this.photoPreview = user.avatar || ''
            this.createPermQuery = ''
            this.roleMessage = ''
            this.createAdminAccess = !!user.admin_access
            this.editRole = user.role || ''
            this.formOpen = true
            this.$nextTick(() => this.fillForm(user))
        },

        closeForm() {
            this.formOpen = false
        },

        roleLocked() {
            return !this.isSuperAdmin && this.adminLevelRoles.includes(this.editRole)
        },

        fillForm(user) {
            const form = document.getElementById('user-editor-form')
            if (!form) return
            form.querySelector('[name=name]').value = user.name || ''
            form.querySelector('[name=phone]').value = user.phone || ''
            form.querySelector('[name=email]').value = user.email || ''
            const password = form.querySelector('[name=password]')
            if (password) password.value = ''
            this.editRole = user.role || ''
            const select = form.querySelector('#create_role')
            if (select) {
                // Ensure current admin-level role exists as an option for non–Super Admins editing self.
                if (user.role && !Array.from(select.options).some(o => o.value === user.role)) {
                    const opt = document.createElement('option')
                    opt.value = user.role
                    opt.textContent = user.role.replace(/[-_]/g, ' ').replace(/\b\w/g, c => c.toUpperCase())
                    select.appendChild(opt)
                }
                select.value = user.role || ''
                select.dispatchEvent(new Event('change', { bubbles: true }))
            }
            this.createAdminAccess = !!user.admin_access
            const granted = user.permissions || []
            form.querySelectorAll('[data-create-permission]').forEach(box => {
                box.checked = granted.includes(box.value)
            })
            this.syncCreateAdminAccessUi()
        },

        prepareUserFormSubmit(event) {
            // Disabled checkboxes are omitted from POST; when Admin Access is on,
            // keep the hidden admin_access flag and skip empty-permission rejection.
            this.syncCreateAdminAccessUi()
            if (this.createAdminAccess) {
                const form = event.target
                form.querySelectorAll('[data-create-permission]').forEach(box => {
                    box.disabled = false
                    box.checked = true
                })
            }
        },

        onPhoto(event) {
            const file = event.target.files && event.target.files[0]
            if (!file) {
                this.photoPreview = ''
                return
            }
            const reader = new FileReader()
            reader.onload = (e) => { this.photoPreview = e.target.result }
            reader.readAsDataURL(file)
        },

        syncCreateAdminAccessUi() {
            const form = document.getElementById('user-editor-form')
            const adminInput = form?.querySelector('[name=admin_access]')
            if (adminInput) adminInput.value = this.createAdminAccess ? '1' : '0'
            form?.querySelectorAll('[data-create-permission]').forEach(box => {
                if (this.createAdminAccess) {
                    box.checked = true
                    box.disabled = true
                } else {
                    box.disabled = false
                }
            })
        },

        toggleCreateAdminAccess() {
            if (!this.isSuperAdmin) return
            this.createAdminAccess = !this.createAdminAccess
            this.syncCreateAdminAccessUi()
        },

        onCreateAdminAccessChange() {
            if (!this.isSuperAdmin) {
                this.createAdminAccess = false
                return
            }
            this.syncCreateAdminAccessUi()
        },

        openPermissions(user) {
            this.permissionUser = {
                ...user,
                roleKey: user.roleKey || (user.role === 'Super Admin' ? 'super-admin' : (user.role || '')),
            }
            this.selectedPermissions = [...(user.permissions ?? [])].filter(p => p !== this.adminAccessKey)
            this.adminAccess = !!user.admin_access || this.permissionUser.roleKey === 'super-admin'
            this.permissionMode = this.adminAccess || this.isAllSelected() ? 'all' : 'custom'
            this.message = ''
            this.permQuery = ''
        },

        closePermissions() {
            this.permissionUser = null
            this.message = ''
        },

        moduleMatches(label, query) {
            const needle = (query || '').trim().toLowerCase()
            return needle === '' || String(label).toLowerCase().includes(needle)
        },

        toggle(module, action) {
            if (this.adminAccess) return
            const permission = module + '.' + action
            if (this.selectedPermissions.includes(permission)) {
                this.selectedPermissions = this.selectedPermissions.filter(p => p !== permission)
            } else {
                this.selectedPermissions.push(permission)
            }
            this.permissionMode = this.isAllSelected() ? 'all' : 'custom'
        },

        has(module, action) {
            if (this.adminAccess) return true
            return this.selectedPermissions.includes(module + '.' + action)
        },

        isAllSelected() {
            return this.allPermissions.length > 0 && this.allPermissions.every(p => this.selectedPermissions.includes(p))
        },

        selectAll() {
            if (this.adminAccess) return
            this.permissionMode = 'all'
            const extras = this.selectedPermissions.filter(p => !this.allPermissions.includes(p))
            this.selectedPermissions = [...this.allPermissions, ...extras]
            document.querySelectorAll('[data-create-permission]').forEach(box => { box.checked = true })
        },

        clearAll() {
            if (this.adminAccess) return
            this.permissionMode = 'custom'
            this.selectedPermissions = this.selectedPermissions.filter(p => !this.allPermissions.includes(p))
            document.querySelectorAll('[data-create-permission]').forEach(box => { box.checked = false })
        },

        toggleAdminAccess() {
            if (!this.isSuperAdmin) return
            const roleKey = String(this.permissionUser?.roleKey || this.permissionUser?.role || '').toLowerCase()
            if (roleKey === 'super-admin' || roleKey === 'super admin') {
                this.adminAccess = true
                return
            }
            this.adminAccess = !this.adminAccess
            if (this.adminAccess) {
                this.permissionMode = 'all'
            } else {
                this.permissionMode = this.isAllSelected() ? 'all' : 'custom'
            }
        },

        save() {
            this.saving = true
            this.message = ''

            const payload = {
                permissions: this.selectedPermissions,
                admin_access: this.adminAccess
            }

            fetch('{{ url('/users') }}/' + this.permissionUser.id + '/permissions', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                },
                body: JSON.stringify(payload)
            })
            .then(r => r.json().then(data => ({ ok: r.ok, status: r.status, data })))
            .then(({ ok, data }) => {
                this.saving = false
                if (ok && data.success) {
                    this.message = data.message || 'Permissions updated successfully.'
                    if (data.permissions && this.permissionUser) {
                        this.permissionUser.permissions = data.permissions
                        this.permissionUser.admin_access = !!data.admin_access
                        this.selectedPermissions = [...data.permissions].filter(p => p !== this.adminAccessKey)
                        this.adminAccess = !!data.admin_access
                    }
                } else {
                    this.message = data.message || 'Unable to update permissions.'
                }
            })
            .catch(() => {
                this.saving = false
                this.message = 'Unable to update permissions.'
            })
        },

        async saveRole() {
            const name = (this.newRoleName || '').trim()
            if (!name) {
                this.roleMessage = 'Enter a role name.'
                return
            }
            this.creatingRole = true
            this.roleMessage = ''
            try {
                const response = await fetch('{{ route('users.roles.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    },
                    body: JSON.stringify({ role_name: name })
                })
                const data = await response.json()
                this.creatingRole = false
                if (!response.ok) {
                    this.roleMessage = data.message || 'Unable to create role.'
                    return
                }
                const select = document.getElementById('create_role')
                if (select && ![...select.options].some(o => o.value === data.name)) {
                    const option = document.createElement('option')
                    option.value = data.name
                    option.textContent = data.label
                    select.appendChild(option)
                }
                if (select) select.value = data.name
                this.newRoleName = ''
                this.roleMessage = 'Role added.'
            } catch (e) {
                this.creatingRole = false
                this.roleMessage = 'Unable to create role.'
            }
        }
    }"
>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Users and Roles</h1>
            <p class="mt-1 text-sm text-slate-500">Module-wise permissions. Denied by default unless granted or Admin Access is on.</p>
        </div>
        <div class="flex items-center gap-2">
            <input x-model="q" type="search" placeholder="Search users" class="h-10 w-56 rounded-xl border-slate-200 text-sm">
            @if($isSuperAdmin)
                <button type="button" @click="openCreate()" class="inline-flex h-10 items-center rounded-xl bg-indigo-600 px-4 text-sm font-semibold text-white hover:bg-indigo-700">Add User</button>
            @endif
        </div>
    </div>

    @if(session('status'))
        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <ul class="list-disc pl-4">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-left">
                        <th class="px-4 py-3 font-semibold text-slate-900">Name / Email</th>
                        <th class="px-4 py-3 font-semibold text-slate-900">Phone</th>
                        <th class="px-4 py-3 font-semibold text-slate-900">Role</th>
                        <th class="px-4 py-3 font-semibold text-slate-900">Admin Access</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $user)
                        @php
                            $canEditRow = $isSuperAdmin
                                || (
                                    ! $user->hasRole('super-admin')
                                    && (! $user->hasRole('client-admin') || auth()->id() === $user->id)
                                );
                            $currentRole = $user->roles->first()?->name;
                            $nameParts = preg_split('/\s+/', trim((string) $user->name)) ?: [];
                            $initials = strtoupper(mb_substr($nameParts[0] ?? '?', 0, 1).(isset($nameParts[1]) ? mb_substr($nameParts[1], 0, 1) : ''));
                            $tone = $avatarTones[abs(crc32((string) $user->email)) % count($avatarTones)];
                            $badge = $roleTones[$currentRole] ?? 'bg-slate-100 text-slate-600';
                            $hasAdmin = $user->hasAdminAccess();
                        @endphp
                        <tr x-show="rowVisible({{ $user->id }})" class="border-b border-slate-100 last:border-0">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if($user->avatarUrl())
                                        <img src="{{ $user->avatarUrl() }}" alt="" class="h-10 w-10 shrink-0 rounded-full object-cover">
                                    @else
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-xs font-semibold {{ $tone }}">{{ $initials }}</span>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-slate-900">{{ $user->name }}</p>
                                        <p class="truncate text-slate-500">{{ $user->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-slate-700">{{ $user->phone ?: '—' }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $badge }}">{{ $roleLabel($currentRole) }}</span>
                            </td>
                            <td class="px-4 py-3">
                                @if($hasAdmin)
                                    <span class="inline-flex items-center rounded-full bg-violet-50 px-2.5 py-1 text-xs font-semibold text-violet-700 ring-1 ring-inset ring-violet-200">Enabled</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-500 ring-1 ring-inset ring-slate-200">Disabled</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if($canEditRow)
                                    <button
                                        type="button"
                                        @click="openEditor({
                                            id: {{ $user->id }},
                                            name: @js($user->name),
                                            phone: @js($user->phone ?? ''),
                                            email: @js($user->email),
                                            role: @js($currentRole ?? ''),
                                            avatar: @js($user->avatarUrl() ?? ''),
                                            admin_access: @js($hasAdmin),
                                            permissions: @js($user->getAllPermissions()->pluck('name')->values()->all())
                                        })"
                                        class="text-sm font-semibold text-indigo-700 hover:text-indigo-900"
                                    >Edit</button>
                                    <button
                                        type="button"
                                        @click="openPermissions({
                                            id: {{ $user->id }},
                                            name: @js($user->name),
                                            role: @js($roleLabel($currentRole)),
                                            roleKey: @js($currentRole ?? ''),
                                            admin_access: @js($hasAdmin),
                                            permissions: @js($user->getAllPermissions()->pluck('name')->values()->all())
                                        })"
                                        class="ml-3 text-sm font-semibold text-slate-700 hover:text-slate-900"
                                    >Permissions</button>
                                @endif
                                @if($isSuperAdmin && auth()->id() !== $user->id)
                                    <form method="POST" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm('Remove {{ $user->name }} from the list? The account stays in the database.')" class="ml-4 inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm font-semibold text-rose-600 hover:text-rose-800">Delete</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    <tr x-show="people.filter(person => rowVisible(person.id)).length === 0" x-cloak>
                        <td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500">No users match that search.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

        <div x-show="formOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-3 backdrop-blur-[2px]">
            <form id="user-editor-form" method="POST" :action="formMode === 'edit' ? editUrl : '{{ route('users.store') }}'" enctype="multipart/form-data" @submit="prepareUserFormSubmit($event)" @click.outside="closeForm()" class="flex w-full max-w-3xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-black/5" style="max-height: min(720px, 90vh);">
                @csrf
                <input type="hidden" name="_method" :value="formMode === 'edit' ? 'PUT' : 'POST'">
                <input type="hidden" name="form" :value="formMode === 'edit' ? 'edit-' + editId : 'create'">
                <input type="hidden" name="admin_access" value="0" x-bind:value="createAdminAccess ? '1' : '0'">
                <div class="flex items-center gap-3 px-4 py-3 text-white" style="background: linear-gradient(90deg, #4f46e5, #7c3aed);">
                    <label class="relative flex h-12 w-12 shrink-0 cursor-pointer items-center justify-center overflow-hidden rounded-full ring-2 ring-white/80" style="background: rgba(255,255,255,.18);">
                        <img x-show="photoPreview" :src="photoPreview" alt="" class="h-full w-full object-cover">
                        <span x-show="!photoPreview" class="text-lg font-semibold leading-none">+</span>
                        <input type="file" name="avatar" accept="image/*" class="sr-only" @change="onPhoto($event)">
                    </label>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-sm font-semibold" x-text="formMode === 'edit' ? 'Edit User' : 'Add User'"></h2>
                        <p class="text-xs text-indigo-100">Admin Access overrides every module. Without it, only checked permissions apply.</p>
                    </div>
                    <button type="button" @click="closeForm()" class="text-2xl leading-none text-white/80 hover:text-white">&times;</button>
                </div>
                <div class="space-y-3 overflow-y-auto px-4 py-3">
                    <div class="grid grid-cols-2 gap-2">
                        <label class="block">
                            <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-400">Name</span>
                            <input type="text" name="name" value="{{ old('name') }}" required placeholder="Full name" class="h-9 w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 text-sm focus:border-indigo-500 focus:bg-white focus:ring-indigo-500">
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-400">Phone</span>
                            <input type="text" name="phone" value="{{ old('phone') }}" required maxlength="20" placeholder="10-digit number" class="h-9 w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 text-sm focus:border-indigo-500 focus:bg-white focus:ring-indigo-500">
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-400">Email</span>
                            <input type="email" name="email" value="{{ old('email') }}" required placeholder="name@company.com" class="h-9 w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 text-sm focus:border-indigo-500 focus:bg-white focus:ring-indigo-500">
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-400">Change Password</span>
                            <input type="password" name="password" :required="formMode === 'create'" minlength="8" autocomplete="new-password" :placeholder="formMode === 'edit' ? 'Leave blank to keep' : 'At least 8 characters'" class="h-9 w-full rounded-lg border-slate-200 bg-slate-50 px-2.5 text-sm focus:border-indigo-500 focus:bg-white focus:ring-indigo-500">
                        </label>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-2.5">
                        <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-400">Role</span>
                        <div class="flex items-center gap-1.5">
                            <select id="create_role" name="role" data-role-select required class="h-9 min-w-0 flex-1 rounded-lg border-slate-200 bg-white text-sm" :disabled="roleLocked()" :class="roleLocked() && 'opacity-80'">
                                <option value="">Select role</option>
                                @foreach($roles as $role)
                                    <option value="{{ $role->name }}" @selected(old('role') === $role->name)>{{ $roleLabel($role->name) }}</option>
                                @endforeach
                            </select>
                            {{-- Disabled selects are not submitted; mirror locked admin role. --}}
                            <template x-if="roleLocked()">
                                <input type="hidden" name="role" :value="editRole">
                            </template>
                            @if($isSuperAdmin)
                                <input type="text" x-model="newRoleName" @keydown.enter.prevent="saveRole()" placeholder="New role" class="h-9 w-28 rounded-lg border-slate-200 bg-white px-2.5 text-sm">
                                <button type="button" @click="saveRole()" :disabled="creatingRole" class="h-9 shrink-0 rounded-lg bg-slate-900 px-2.5 text-xs font-semibold text-white disabled:opacity-50">Add</button>
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-slate-500" x-show="!isSuperAdmin">Only a Super Admin can assign Client Admin or Super Admin, or grant Admin Access.</p>
                        <p class="mt-1 text-xs text-indigo-600" x-show="roleMessage" x-text="roleMessage"></p>
                    </div>

                    <div class="rounded-xl border border-violet-200 bg-violet-50 px-3 py-2.5">
                        <label class="flex items-start gap-3" :class="isSuperAdmin ? 'cursor-pointer' : 'cursor-not-allowed opacity-80'">
                            <input
                                type="checkbox"
                                class="mt-0.5 h-4 w-4 rounded border-violet-300 text-violet-700 focus:ring-violet-500 disabled:opacity-60"
                                x-model="createAdminAccess"
                                @change="onCreateAdminAccessChange()"
                                :disabled="!isSuperAdmin"
                            >
                            <span>
                                <span class="block text-sm font-semibold text-violet-900">Admin Access</span>
                                <span class="mt-0.5 block text-xs text-violet-700">Full access to every DMS module and action. Only Super Admins can grant or revoke this.</span>
                                <span class="mt-0.5 block text-xs text-rose-600" x-show="!isSuperAdmin">Your account cannot change Admin Access.</span>
                            </span>
                        </label>
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center gap-2">
                            <p class="shrink-0 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Module permissions</p>
                            <input x-model="createPermQuery" type="search" placeholder="Find a module" class="h-8 min-w-0 flex-1 rounded-lg border-slate-200 bg-slate-50 px-2.5 text-xs">
                            <label class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700" :class="createAdminAccess && 'opacity-50 pointer-events-none'">
                                <input type="radio" name="create_permission_mode" value="all" @change="selectAll()" class="text-indigo-600 focus:ring-indigo-500">
                                Select all
                            </label>
                        </div>
                        <div class="overflow-x-auto rounded-xl border border-slate-100">
                            <table class="min-w-full text-xs">
                                <thead class="bg-slate-50 text-slate-500">
                                    <tr>
                                        <th class="px-2 py-2 text-left font-semibold">Module</th>
                                        @foreach($uiActions as $action)
                                            <th class="px-1 py-2 text-center font-semibold">{{ ucfirst($action) }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach(\App\Support\DmsPermissionCatalog::uiModules() as $module => $key)
                                        <tr x-show="moduleMatches(@js($module), createPermQuery)" class="border-t border-slate-100 hover:bg-slate-50">
                                            <td class="px-2 py-1.5 font-medium text-slate-700">{{ $module }}</td>
                                            @foreach($uiActions as $action)
                                                @php $perm = \App\Support\DmsPermissionCatalog::moduleSupportsAction($key, $action) ? $key.'.'.$action : null; @endphp
                                                <td class="px-1 py-1.5 text-center">
                                                    @if($perm)
                                                        <input type="checkbox" name="permissions[]" value="{{ $perm }}" data-create-permission class="h-3.5 w-3.5 rounded border-slate-300 text-indigo-600" @checked(in_array($perm, old('permissions', []), true))>
                                                    @else
                                                        <span class="text-slate-300">—</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-4 py-2.5">
                    <button type="button" @click="closeForm()" class="rounded-lg px-3 py-1.5 text-sm font-medium text-slate-600 hover:bg-white">Cancel</button>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-3.5 py-1.5 text-sm font-semibold text-white hover:bg-indigo-700" x-text="formMode === 'edit' ? 'Save User' : 'Create User'"></button>
                </div>
            </form>
        </div>

    <div x-show="permissionUser" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div x-show="permissionUser" x-transition @click.outside="closePermissions()" class="relative flex w-full max-w-4xl flex-col rounded-2xl bg-white shadow-2xl" style="max-height: 90vh;">
            <div class="flex shrink-0 items-center justify-between border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="font-semibold text-slate-900" x-text="permissionUser ? permissionUser.name : 'Permissions'"></h2>
                    <p class="mt-0.5 text-sm text-slate-500" x-text="permissionUser?.role"></p>
                </div>
                <button type="button" @click="closePermissions()" class="text-2xl leading-none text-slate-400 hover:text-slate-700">&times;</button>
            </div>
            <div class="flex-1 space-y-3 overflow-y-auto p-5">
                <div class="rounded-xl border border-violet-200 bg-violet-50 px-4 py-3">
                    <label class="flex items-start gap-3" :class="isSuperAdmin && permissionUser?.roleKey !== 'super-admin' ? 'cursor-pointer' : 'cursor-not-allowed'">
                        <input
                            type="checkbox"
                            class="mt-0.5 h-4 w-4 rounded border-violet-300 text-violet-700 focus:ring-violet-500 disabled:opacity-60"
                            x-model="adminAccess"
                            @change="if (!isSuperAdmin || permissionUser?.roleKey === 'super-admin') { adminAccess = permissionUser?.roleKey === 'super-admin' ? true : adminAccess; return }; if (adminAccess) { permissionMode = 'all' } else { permissionMode = isAllSelected() ? 'all' : 'custom' }"
                            :disabled="!isSuperAdmin || permissionUser?.roleKey === 'super-admin'"
                        >
                        <span>
                            <span class="block text-sm font-semibold text-violet-900">Admin Access</span>
                            <span class="mt-0.5 block text-xs text-violet-700">When enabled, this user gets full access to every module and action. Module checkboxes below are ignored while Admin Access is on.</span>
                            <span class="mt-0.5 block text-xs text-rose-600" x-show="!isSuperAdmin">Only a Super Admin can grant or revoke this.</span>
                        </span>
                    </label>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row sm:items-center" :class="adminAccess && 'opacity-50 pointer-events-none'">
                    <input x-model="permQuery" type="search" placeholder="Find a module" class="w-full rounded-xl border-slate-200 text-sm">
                    <label class="inline-flex shrink-0 cursor-pointer items-center gap-2 rounded-full bg-indigo-50 px-3 py-2 text-sm font-semibold text-indigo-700">
                        <input type="radio" name="permission_mode" value="all" :checked="permissionMode === 'all'" @change="selectAll()" class="text-indigo-600 focus:ring-indigo-500">
                        Select all
                    </label>
                    <button type="button" @click="clearAll()" class="rounded-full border border-slate-200 px-3 py-2 text-sm font-medium text-slate-600">Clear</button>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-100" :class="adminAccess && 'opacity-50 pointer-events-none'">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-3 py-2 text-left font-semibold">Module</th>
                                @foreach($uiActions as $action)
                                    <th class="px-2 py-2 text-center font-semibold">{{ ucfirst($action) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach(\App\Support\DmsPermissionCatalog::uiModules() as $module => $key)
                                <tr x-show="moduleMatches(@js($module), permQuery)" class="border-t border-slate-100 hover:bg-slate-50">
                                    <td class="px-3 py-2 font-medium text-slate-800">{{ $module }}</td>
                                    @foreach($uiActions as $action)
                                        @php $supported = \App\Support\DmsPermissionCatalog::moduleSupportsAction($key, $action); @endphp
                                        <td class="px-2 py-2 text-center">
                                            @if($supported)
                                                <input type="checkbox" :checked="has('{{ $key }}', '{{ $action }}')" @change="toggle('{{ $key }}', '{{ $action }}')" class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                            @else
                                                <span class="text-slate-300">—</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="flex shrink-0 items-center justify-end gap-3 rounded-b-2xl border-t border-slate-100 bg-slate-50 px-5 py-3">
                <span x-show="message" x-text="message" class="mr-auto text-sm font-medium text-emerald-600"></span>
                <button type="button" @click="closePermissions()" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700">Cancel</button>
                <button type="button" @click="save()" :disabled="saving" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50">
                    <span x-show="!saving">Save Changes</span>
                    <span x-show="saving">Saving...</span>
                </button>
            </div>
        </div>
    </div>
</div>

@endsection
