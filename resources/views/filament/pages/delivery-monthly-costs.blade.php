@php
    /** @var \Illuminate\Support\Collection<int, array{month: string, provider: string, orders: int, customer_paid: int, courier_cost: int, difference: int}> $rows */
    /** @var array<string, string> $labels */
@endphp

@if ($rows->isEmpty())
    <p class="text-sm text-gray-500 dark:text-gray-400">No parcels handed to a courier in the last 6 months.</p>
@else
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-200 text-start text-gray-500 dark:border-white/10 dark:text-gray-400">
                    <th class="py-2 pe-4 text-start font-medium">Month</th>
                    <th class="py-2 pe-4 text-start font-medium">Courier</th>
                    <th class="py-2 pe-4 text-end font-medium">Parcels</th>
                    <th class="py-2 pe-4 text-end font-medium">Customers paid</th>
                    <th class="py-2 pe-4 text-end font-medium">Courier cost</th>
                    <th class="py-2 text-end font-medium">Difference</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr class="border-b border-gray-100 last:border-0 dark:border-white/5">
                        <td class="py-2 pe-4">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $row['month'])->format('M Y') }}</td>
                        <td class="py-2 pe-4">{{ $labels[$row['provider']] ?? $row['provider'] }}</td>
                        <td class="py-2 pe-4 text-end tabular-nums">{{ number_format($row['orders']) }}</td>
                        <td class="py-2 pe-4 text-end tabular-nums">BDT {{ number_format($row['customer_paid']) }}</td>
                        <td class="py-2 pe-4 text-end tabular-nums">BDT {{ number_format($row['courier_cost']) }}</td>
                        <td @class([
                            'py-2 text-end font-medium tabular-nums',
                            'text-danger-600 dark:text-danger-400' => $row['difference'] < 0,
                            'text-success-600 dark:text-success-400' => $row['difference'] >= 0,
                        ])>BDT {{ number_format($row['difference']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
