@props([
    'headers' => [],
    'empty' => 'No records found.',
])

<div class="overflow-x-auto">
    <table {{ $attributes->merge(['class' => 'w-full text-left text-sm text-slate-700 divide-y divide-slate-100']) }}>
        @if (!empty($headers))
            <thead>
                <tr class="bg-slate-50/75 border-y border-slate-100">
                    @foreach ($headers as $header)
                        @php
                            $headerLabel = is_array($header) ? ($header['label'] ?? '') : $header;
                            $headerClass = is_array($header) ? ($header['class'] ?? '') : '';
                        @endphp
                        <th scope="col" class="px-5 py-3 text-[11px] font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap {{ $headerClass }}">
                            {{ $headerLabel }}
                        </th>
                    @endforeach
                </tr>
            </thead>
        @endif
        <tbody class="divide-y divide-slate-100 bg-white">
            {{ $slot }}
        </tbody>
    </table>
</div>
