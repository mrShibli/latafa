<x-filament-panels::page>
    <div class="flex flex-wrap items-center gap-2">
        @foreach ($periods as $value => $label)
            <x-filament::button
                size="sm"
                :color="$days === $value ? 'primary' : 'gray'"
                wire:click="$set('days', {{ $value }})"
            >
                {{ $label }}
            </x-filament::button>
        @endforeach
    </div>

    <div class="grid grid-cols-2 gap-4 md:grid-cols-5">
        @foreach ([
            'received' => ['Received', 'text-success-600'],
            'sold' => ['Sold', 'text-primary-600'],
            'returned' => ['Returned to stock', 'text-info-600'],
            'damaged' => ['Damaged or lost', 'text-danger-600'],
            'adjusted' => ['Net adjustments', 'text-warning-600'],
        ] as $key => [$label, $color])
            <x-filament::section compact>
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $label }}</p>
                <p class="mt-1 text-2xl font-semibold {{ $color }}">{{ number_format($totals[$key]) }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">units</p>
            </x-filament::section>
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-filament::section heading="Best sellers" description="Units sold, cancelled and returned orders excluded">
            @forelse ($bestSellers as $row)
                <div class="flex items-center justify-between border-b border-gray-100 py-2 text-sm last:border-0 dark:border-white/5">
                    <span>{{ $row->product_name }}</span>
                    <span class="font-semibold">{{ number_format($row->units) }} · BDT {{ number_format($row->revenue) }}</span>
                </div>
            @empty
                <p class="text-sm text-gray-500">No sales in this period.</p>
            @endforelse
        </x-filament::section>

        <x-filament::section :heading="'Slow movers'" :description="'In stock, no sale in '.$slowMoverDays.' days'">
            @forelse ($slowMovers->take(15) as $product)
                <div class="flex items-center justify-between border-b border-gray-100 py-2 text-sm last:border-0 dark:border-white/5">
                    <a class="hover:underline" href="{{ \App\Filament\Resources\Products\ProductResource::getUrl('view', ['record' => $product]) }}">{{ $product->name }}</a>
                    <span class="font-semibold">{{ $product->stock_qty }} on hand</span>
                </div>
            @empty
                <p class="text-sm text-gray-500">Every stocked product sold recently.</p>
            @endforelse
            @if ($slowMovers->count() > 15)
                <p class="pt-2 text-xs text-gray-500">and {{ $slowMovers->count() - 15 }} more</p>
            @endif
        </x-filament::section>

        <x-filament::section heading="Out of stock" :description="$outOfStock->count().' product(s)'">
            @forelse ($outOfStock->take(15) as $product)
                <div class="flex items-center justify-between border-b border-gray-100 py-2 text-sm last:border-0 dark:border-white/5">
                    <a class="hover:underline" href="{{ \App\Filament\Resources\Products\ProductResource::getUrl('view', ['record' => $product]) }}">{{ $product->name }}</a>
                    <span class="text-gray-500">{{ $product->sku }}</span>
                </div>
            @empty
                <p class="text-sm text-gray-500">Nothing is out of stock.</p>
            @endforelse
        </x-filament::section>

        <x-filament::section heading="Low stock" :description="$lowStock->count().' product(s) at or below their low-stock level'">
            @forelse ($lowStock->take(15) as $product)
                <div class="flex items-center justify-between border-b border-gray-100 py-2 text-sm last:border-0 dark:border-white/5">
                    <a class="hover:underline" href="{{ \App\Filament\Resources\Products\ProductResource::getUrl('view', ['record' => $product]) }}">{{ $product->name }}</a>
                    <span class="font-semibold text-warning-600">{{ $product->stock_qty }} / {{ $product->low_stock_threshold }}</span>
                </div>
            @empty
                <p class="text-sm text-gray-500">No product is running low.</p>
            @endforelse
        </x-filament::section>
    </div>
</x-filament-panels::page>
