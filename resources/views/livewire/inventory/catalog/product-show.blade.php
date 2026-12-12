<div
    dir="rtl"
    class="flex w-full flex-1 flex-col gap-6"
>
    <div
        class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"
    >
        <div>
            <p
                class="mb-1 text-sm font-medium text-zinc-500 dark:text-zinc-400"
            >
                الكتالوج / {{ $product->brand?->name ?? '-' }} / {{ $product->category?->name ?? '-' }}
            </p>

            <h1
                class="text-2xl font-bold tracking-tight text-zinc-950 dark:text-white"
            >
                {{ $product->name }}
            </h1>

            @if ($product->description)
                <p
                    class="mt-2 text-sm text-zinc-500 dark:text-zinc-400"
                >
                    {{ $product->description }}
                </p>
            @endif
        </div>

        <div class="flex items-center gap-3">
            @if ($product->is_active)
                <flux:badge color="green" size="sm">نشط</flux:badge>
            @else
                <flux:badge color="red" size="sm">غير نشط</flux:badge>
            @endif

            <flux:button
                variant="ghost"
                icon="arrow-right"
                :href="route('manage.catalog')"
                wire:navigate
            >
                العودة للمنتجات
            </flux:button>
        </div>
    </div>

    @if ($priceListsWithSurcharges->isNotEmpty())
        <div
            class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900"
        >
            <h2 class="mb-3 text-base font-semibold text-zinc-900 dark:text-white">
                إضافات قوائم الأسعار (فارمة / قطر)
            </h2>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($priceListsWithSurcharges as $priceList)
                    <div
                        wire:key="surcharge-{{ $priceList->id }}"
                        class="rounded-xl border border-zinc-200 bg-zinc-50 p-3 text-sm dark:border-zinc-700 dark:bg-zinc-800/60"
                    >
                        <p class="font-semibold text-zinc-900 dark:text-white">
                            {{ $priceList->title }}
                        </p>

                        <div class="mt-2 flex flex-wrap gap-3 text-xs text-zinc-600 dark:text-zinc-300">
                            @if ($priceList->round_addition_price !== null && (float) $priceList->round_addition_price > 0)
                                <span>
                                    إضافة فارمة:
                                    <strong class="text-zinc-900 dark:text-white">
                                        {{ number_format((float) $priceList->round_addition_price, 2) }}
                                    </strong>
                                </span>
                            @endif

                            @if ($priceList->quarter_addition_price !== null && (float) $priceList->quarter_addition_price > 0)
                                <span>
                                    إضافة قطر:
                                    <strong class="text-zinc-900 dark:text-white">
                                        {{ number_format((float) $priceList->quarter_addition_price, 2) }}
                                    </strong>
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @forelse ($product->variants as $variant)
        <div
            wire:key="variant-{{ $variant->id }}"
            class="overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900"
        >
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-200 bg-zinc-50 px-5 py-4 dark:border-zinc-700 dark:bg-zinc-800/70">
                <div>
                    <h2 class="text-base font-bold text-zinc-900 dark:text-white">
                        {{ $variant->name }}
                    </h2>

                    @if ($variant->specification)
                        <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                            {{ $variant->specification }}
                        </p>
                    @endif
                </div>

                <div class="flex items-center gap-2">
                    @if ($variant->thickness_cm !== null)
                        <flux:badge color="zinc" size="sm">
                            السمك: {{ rtrim(rtrim((string) $variant->thickness_cm, '0'), '.') }} سم
                        </flux:badge>
                    @endif

                    @if (! $variant->is_active)
                        <flux:badge color="red" size="sm">متوقف</flux:badge>
                    @endif
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-right text-sm">
                    <thead class="border-b border-zinc-200 bg-zinc-50/60 text-xs font-semibold text-zinc-500 dark:border-zinc-700 dark:bg-zinc-800/40 dark:text-zinc-400">
                        <tr>
                            <th class="whitespace-nowrap px-5 py-3">المقاس</th>
                            <th class="whitespace-nowrap px-5 py-3">SKU</th>
                            <th class="whitespace-nowrap px-5 py-3">الأسعار حسب القائمة</th>
                            @if ($canViewStock)
                                <th class="whitespace-nowrap px-5 py-3">الرصيد بالمخازن (متاح / محجوز)</th>
                            @endif
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @forelse ($variant->skus as $sku)
                            <tr
                                wire:key="sku-{{ $sku->id }}"
                                class="transition hover:bg-zinc-50/80 dark:hover:bg-zinc-800/50"
                            >
                                <td class="whitespace-nowrap px-5 py-3 font-medium text-zinc-900 dark:text-white">
                                    {{ $sku->size_label }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-3 font-mono text-xs text-zinc-600 dark:text-zinc-300">
                                    {{ $sku->sku }}
                                </td>

                                <td class="px-5 py-3">
                                    @if ($sku->priceListPrices->isNotEmpty())
                                        <div class="flex flex-col gap-1">
                                            @foreach ($sku->priceListPrices as $skuPrice)
                                                <div class="flex items-center gap-2 text-xs">
                                                    <span class="text-zinc-500 dark:text-zinc-400">
                                                        {{ $skuPrice->priceList?->title ?? 'قائمة أسعار' }}:
                                                    </span>
                                                    <span class="font-semibold text-zinc-900 dark:text-white">
                                                        {{ number_format((float) $skuPrice->price, 2) }}
                                                    </span>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-xs text-zinc-400">غير مسعّر</span>
                                    @endif
                                </td>

                                @if ($canViewStock)
                                    <td class="px-5 py-3">
                                        @if ($sku->warehouseStocks->isNotEmpty())
                                            <div class="flex flex-col gap-1">
                                                @foreach ($sku->warehouseStocks as $stock)
                                                    @php($available = (float) $stock->quantity - (float) $stock->reserved_quantity)
                                                    <div class="flex flex-wrap items-center gap-2 text-xs">
                                                        <span class="font-medium text-zinc-700 dark:text-zinc-200">
                                                            {{ $stock->warehouse?->name ?? '-' }}:
                                                        </span>
                                                        <span class="text-emerald-600 dark:text-emerald-400">
                                                            متاح {{ rtrim(rtrim(number_format($available, 3), '0'), '.') }}
                                                        </span>
                                                        <span class="text-amber-600 dark:text-amber-400">
                                                            محجوز {{ rtrim(rtrim(number_format((float) $stock->reserved_quantity, 3), '0'), '.') }}
                                                        </span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-xs text-zinc-400">لا يوجد رصيد مسجل</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td
                                    colspan="{{ $canViewStock ? 4 : 3 }}"
                                    class="px-5 py-6 text-center text-xs text-zinc-500 dark:text-zinc-400"
                                >
                                    لا توجد مقاسات مسجلة لهذا الموديل.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @empty
        <div
            class="rounded-2xl border border-zinc-200 bg-white p-8 text-center text-sm text-zinc-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-400"
        >
            لا توجد موديلات مسجلة لهذا المنتج.
        </div>
    @endforelse
</div>
