<x-admin-layout title="Staff" pretitle="Team Management">
    <x-slot:actions>
        <span class="text-xs text-slate-500 font-medium">
            {{ $staffMembers->total() }} {{ Str::plural('cashier', $staffMembers->total()) }}
        </span>
    </x-slot:actions>

    <!-- Create Cashier Card -->
    <x-admin.card title="Add New Cashier" pretitle="Create Staff Account">
        <form
            method="POST"
            action="{{ route('admin.staff.store') }}"
            x-data="{
                showPwd: false,
                generateStrong() {
                    const upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
                    const lower = 'abcdefghijkmnopqrstuvwxyz';
                    const digits = '23456789';
                    const symbols = '!@#$%^&*-_';
                    const all = upper + lower + digits + symbols;
                    const pick = (str) => str[crypto.getRandomValues(new Uint32Array(1))[0] % str.length];
                    const chars = [pick(upper), pick(lower), pick(digits), pick(symbols)];
                    for (let i = 4; i < 16; i++) chars.push(pick(all));
                    for (let i = chars.length - 1; i > 0; i--) {
                        const j = crypto.getRandomValues(new Uint32Array(1))[0] % (i + 1);
                        [chars[i], chars[j]] = [chars[j], chars[i]];
                    }
                    const pwd = chars.join('');
                    this.$refs.createPassword.value = pwd;
                    this.$refs.createPasswordConfirm.value = pwd;
                    this.showPwd = true;
                }
            }"
            class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4"
        >
            @csrf

            <div>
                <label for="create_name" class="block text-xs font-semibold text-slate-600 mb-1">Full Name</label>
                <input
                    id="create_name"
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    required
                    class="w-full text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800"
                    placeholder="e.g. Sara Ahmed"
                />
            </div>

            <div>
                <label for="create_email" class="block text-xs font-semibold text-slate-600 mb-1">Email Address</label>
                <input
                    id="create_email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    class="w-full text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800"
                    placeholder="cashier@zeusdonuts.com"
                />
            </div>

            <div>
                <label for="create_phone" class="block text-xs font-semibold text-slate-600 mb-1">Phone (Optional)</label>
                <input
                    id="create_phone"
                    type="text"
                    name="phone"
                    value="{{ old('phone') }}"
                    class="w-full text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800"
                    placeholder="+20 100 000 0000"
                />
            </div>

            <div>
                <div class="flex items-center justify-between mb-1">
                    <label for="create_password" class="block text-xs font-semibold text-slate-600">Password (min 12 chars, mixed case + numbers)</label>
                    <button
                        type="button"
                        @click="generateStrong()"
                        class="text-[11px] font-semibold text-rose-600 hover:text-rose-700 underline"
                    >
                        Generate strong password
                    </button>
                </div>
                <input
                    id="create_password"
                    x-ref="createPassword"
                    :type="showPwd ? 'text' : 'password'"
                    name="password"
                    required
                    autocomplete="new-password"
                    class="w-full text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800"
                />
            </div>

            <div>
                <label for="create_password_confirmation" class="block text-xs font-semibold text-slate-600 mb-1">Confirm Password</label>
                <input
                    id="create_password_confirmation"
                    x-ref="createPasswordConfirm"
                    :type="showPwd ? 'text' : 'password'"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                    class="w-full text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800"
                />
            </div>

            <div class="flex items-end">
                <label class="inline-flex items-center gap-2 text-xs text-slate-600 pb-2 cursor-pointer">
                    <input type="checkbox" x-model="showPwd" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500" />
                    <span>Show password</span>
                </label>
            </div>

            <div class="md:col-span-2 lg:col-span-3 flex justify-end">
                <button type="submit" class="admin-btn-primary text-xs px-4 py-2">
                    <x-admin.icon name="plus" class="w-4 h-4" />
                    <span>Create Cashier</span>
                </button>
            </div>
        </form>
    </x-admin.card>

    <!-- Search & Filter -->
    <x-admin.card>
        <form method="GET" action="{{ route('admin.staff.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
            <div>
                <label for="staff_search" class="block text-xs font-semibold text-slate-600 mb-1">Search</label>
                <input
                    id="staff_search"
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Name, email, or phone..."
                    class="w-full text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800"
                />
            </div>

            <div>
                <label for="staff_status" class="block text-xs font-semibold text-slate-600 mb-1">Status</label>
                <select
                    id="staff_status"
                    name="status"
                    class="w-full text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800"
                >
                    <option value="">All Statuses</option>
                    <option value="active" @selected($currentStatus === 'active')>Active</option>
                    <option value="unverified" @selected($currentStatus === 'unverified')>Unverified</option>
                    <option value="inactive" @selected($currentStatus === 'inactive')>Disabled</option>
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="admin-btn-primary text-xs px-4 py-2">Filter</button>
                @if ($search || $currentStatus)
                    <a href="{{ route('admin.staff.index') }}" class="admin-btn-secondary text-xs px-3 py-2">Reset</a>
                @endif
            </div>
        </form>
    </x-admin.card>

    <!-- Cashiers Table -->
    <x-admin.card noPadding="true">
        <div class="overflow-x-auto">
            <x-admin.table :headers="['Cashier', 'Phone', 'Status', 'Created', 'Actions']">
                @forelse ($staffMembers as $member)
                    <tr x-data="{ editing: false, resetting: false }">
                        <td>
                            <div class="font-semibold text-slate-800">{{ $member->name }}</div>
                            <div class="text-xs text-slate-400">{{ $member->email }}</div>

                            <!-- Inline Edit Form -->
                            <form
                                x-show="editing"
                                x-cloak
                                method="POST"
                                action="{{ route('admin.staff.update', $member) }}"
                                class="mt-3 p-3 rounded-lg bg-slate-50 border border-slate-200 space-y-2"
                            >
                                @csrf
                                @method('PATCH')
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                    <input type="text" name="name" value="{{ $member->name }}" required class="text-xs rounded-lg border-slate-300 text-slate-800" placeholder="Name" />
                                    <input type="email" name="email" value="{{ $member->email }}" required class="text-xs rounded-lg border-slate-300 text-slate-800" placeholder="Email" />
                                    <input type="text" name="phone" value="{{ $member->phone }}" class="text-xs rounded-lg border-slate-300 text-slate-800" placeholder="Phone" />
                                </div>
                                <div class="flex items-center gap-2">
                                    <button type="submit" class="admin-btn-primary text-[11px] px-3 py-1">Save</button>
                                    <button type="button" @click="editing = false" class="admin-btn-secondary text-[11px] px-3 py-1">Cancel</button>
                                </div>
                            </form>

                            <!-- Inline Reset Password Form -->
                            <form
                                x-show="resetting"
                                x-cloak
                                method="POST"
                                action="{{ route('admin.staff.reset-password', $member) }}"
                                class="mt-3 p-3 rounded-lg bg-amber-50/70 border border-amber-200 space-y-2"
                            >
                                @csrf
                                @method('PATCH')
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <input type="password" name="password" required autocomplete="new-password" placeholder="New password (min 12 chars)" class="text-xs rounded-lg border-slate-300 text-slate-800" />
                                    <input type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Confirm password" class="text-xs rounded-lg border-slate-300 text-slate-800" />
                                </div>
                                <div class="flex items-center gap-2">
                                    <button type="submit" class="admin-btn-primary text-[11px] px-3 py-1">Reset &amp; Sign Out Sessions</button>
                                    <button type="button" @click="resetting = false" class="admin-btn-secondary text-[11px] px-3 py-1">Cancel</button>
                                </div>
                            </form>
                        </td>
                        <td class="text-xs text-slate-600">
                            {{ $member->phone ?: '—' }}
                        </td>
                        <td>
                            @if (! $member->is_active)
                                <x-admin.badge color="danger" dot="true">
                                    Disabled
                                </x-admin.badge>
                            @elseif (! $member->hasVerifiedEmail())
                                <x-admin.badge color="warning" dot="true">
                                    Unverified
                                </x-admin.badge>
                            @else
                                <x-admin.badge color="success" dot="true">
                                    Active
                                </x-admin.badge>
                            @endif
                        </td>
                        <td class="text-xs text-slate-500">
                            {{ $member->created_at?->format('M j, Y') }}
                        </td>
                        <td>
                            <div class="flex flex-wrap items-center gap-1.5">
                                @unless ($member->hasVerifiedEmail())
                                    <form method="POST" action="{{ route('admin.staff.resend-verification', $member) }}">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="px-2.5 py-1 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-md"
                                        >
                                            Resend Verification
                                        </button>
                                    </form>
                                @endunless

                                <button
                                    type="button"
                                    @click="editing = !editing; resetting = false"
                                    class="px-2.5 py-1 text-xs font-semibold text-slate-700 bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-md"
                                >
                                    Edit
                                </button>

                                <button
                                    type="button"
                                    @click="resetting = !resetting; editing = false"
                                    class="px-2.5 py-1 text-xs font-semibold text-amber-700 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-md"
                                >
                                    Reset Password
                                </button>

                                <form method="POST" action="{{ route('admin.staff.toggle-active', $member) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        class="px-2.5 py-1 text-xs font-semibold rounded-md border {{ $member->is_active ? 'text-rose-700 bg-rose-50 hover:bg-rose-100 border-rose-200' : 'text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border-emerald-200' }}"
                                    >
                                        {{ $member->is_active ? 'Disable' : 'Enable' }}
                                    </button>
                                </form>

                                <form
                                    method="POST"
                                    action="{{ route('admin.staff.destroy', $member) }}"
                                    onsubmit="return confirm('Delete cashier account?');"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-md"
                                        title="Delete cashier"
                                    >
                                        <x-admin.icon name="trash" class="w-4 h-4" />
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-12 text-center text-slate-400 text-sm">
                            No cashier accounts found.
                        </td>
                    </tr>
                @endforelse
            </x-admin.table>
        </div>

        @if ($staffMembers->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $staffMembers->links() }}
            </div>
        @endif
    </x-admin.card>
</x-admin-layout>
