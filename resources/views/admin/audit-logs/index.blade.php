<x-admin-layout title="Audit Logs" pretitle="Security">
    <x-slot:actions>
        <span class="text-xs text-slate-500 font-medium">
            Total {{ $logs->total() }} recorded {{ Str::plural('event', $logs->total()) }}
        </span>
    </x-slot:actions>

    <!-- Filters -->
    <x-admin.card>
        <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div>
                <label for="search" class="block text-xs font-semibold text-slate-600 mb-1">Model ID or IP</label>
                <input
                    id="search"
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="e.g. 42 or 127.0.0.1"
                    class="w-full text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800"
                />
            </div>

            <div>
                <label for="action" class="block text-xs font-semibold text-slate-600 mb-1">Action</label>
                <select
                    id="action"
                    name="action"
                    class="w-full text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800"
                >
                    <option value="">All Actions</option>
                    @foreach ($actions as $actionOption)
                        <option value="{{ $actionOption }}" @selected($currentAction === $actionOption)>
                            {{ ucfirst(str_replace('_', ' ', $actionOption)) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="model_type" class="block text-xs font-semibold text-slate-600 mb-1">Model</label>
                <select
                    id="model_type"
                    name="model_type"
                    class="w-full text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800"
                >
                    <option value="">All Models</option>
                    @foreach ($modelTypes as $typeOption)
                        <option value="{{ $typeOption }}" @selected($currentModelType === $typeOption)>
                            {{ $typeOption }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="admin_user_id" class="block text-xs font-semibold text-slate-600 mb-1">Admin</label>
                <select
                    id="admin_user_id"
                    name="admin_user_id"
                    class="w-full text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800"
                >
                    <option value="">All Admins</option>
                    @foreach ($admins as $admin)
                        <option value="{{ $admin->id }}" @selected((string) $currentAdminId === (string) $admin->id)>
                            {{ $admin->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    class="px-4 py-2 text-xs font-semibold rounded-lg bg-rose-600 text-white hover:bg-rose-700 transition-colors"
                >
                    Filter
                </button>
                @if ($search || $currentAction || $currentModelType || $currentAdminId)
                    <a
                        href="{{ route('admin.audit-logs.index') }}"
                        class="px-3 py-2 text-xs font-semibold rounded-lg border border-slate-300 text-slate-600 hover:bg-slate-50"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </x-admin.card>

    <!-- Audit Log Table -->
    <x-admin.card noPadding="true">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">Timestamp</th>
                        <th class="px-4 py-3 text-left font-semibold">Admin</th>
                        <th class="px-4 py-3 text-left font-semibold">Action</th>
                        <th class="px-4 py-3 text-left font-semibold">Target</th>
                        <th class="px-4 py-3 text-left font-semibold">Changes (Before / After)</th>
                        <th class="px-4 py-3 text-left font-semibold">IP / User Agent</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($logs as $log)
                        <tr class="align-top hover:bg-slate-50/70">
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600">
                                <div>{{ $log->created_at?->format('Y-m-d H:i:s') }}</div>
                                <div class="text-[11px] text-slate-400">{{ $log->created_at?->diffForHumans() }}</div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if ($log->admin)
                                    <div class="font-semibold text-slate-800">{{ $log->admin->name }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $log->admin->email }}</div>
                                @else
                                    <span class="text-slate-400 italic">System / Deleted</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-700 font-medium">
                                {{ $log->model_type }}@if ($log->model_id)#{{ $log->model_id }}@endif
                            </td>
                            <td class="px-4 py-3 max-w-md">
                                @php
                                    $before = $log->changes['before'] ?? [];
                                    $after = $log->changes['after'] ?? [];
                                @endphp
                                @if ($before !== [] || $after !== [])
                                    <details class="group">
                                        <summary class="cursor-pointer text-rose-600 hover:text-rose-700 font-medium select-none">
                                            View diff ({{ count(array_unique(array_merge(array_keys($before), array_keys($after)))) }} fields)
                                        </summary>
                                        <div class="mt-2 space-y-1.5 text-[11px] font-mono bg-slate-50 p-2 rounded border border-slate-200 overflow-x-auto">
                                            @if ($before !== [])
                                                <div><span class="font-bold text-rose-700">Before:</span> {{ json_encode($before, JSON_UNESCAPED_SLASHES) }}</div>
                                            @endif
                                            @if ($after !== [])
                                                <div><span class="font-bold text-emerald-700">After:</span> {{ json_encode($after, JSON_UNESCAPED_SLASHES) }}</div>
                                            @endif
                                        </div>
                                    </details>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-500 max-w-xs">
                                <div class="font-mono text-[11px]">{{ $log->ip_address ?? '—' }}</div>
                                <div class="text-[10px] text-slate-400 truncate" title="{{ $log->user_agent }}">
                                    {{ Str::limit($log->user_agent ?? '—', 45) }}
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-400">
                                No audit log entries found matching your filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">
                {{ $logs->links() }}
            </div>
        @endif
    </x-admin.card>
</x-admin-layout>
