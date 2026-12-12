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
                نظام إدارة المخزون
            </p>

            <h1
                class="text-2xl font-bold tracking-tight text-zinc-950 dark:text-white"
            >
                المنتجات
            </h1>

            <p
                class="mt-2 text-sm text-zinc-500 dark:text-zinc-400"
            >
                الكتالوج الرئيسي للمنتجات والموديلات والمقاسات والأسعار.
            </p>
        </div>
    </div>

    <div
        class="grid grid-cols-1 gap-3 rounded-2xl border border-zinc-200 bg-white p-4 shadow-sm sm:grid-cols-4 dark:border-zinc-700 dark:bg-zinc-900"
    >
        <div class="sm:col-span-2">
            <flux:input
                wire:model.live.debounce.300ms="search"
                type="search"
                placeholder="بحث باسم المنتج أو العلامة التجارية أو SKU..."
            />
        </div>

        <div>
            <flux:select wire:model.live="brandId" placeholder="كل العلامات التجارية">
                <option value="">كل العلامات التجارية</option>
                @foreach ($brands as $brand)
                    <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                @endforeach
            </flux:select>
        </div>

        <div class="flex items-center gap-2">
            <div class="flex-1">
                <flux:select wire:model.live="categoryId" placeholder="كل التصنيفات">
                    <option value="">كل التصنيفات</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </flux:select>
            </div>

            @if ($search !== '' || $brandId !== null || $categoryId !== null)
                <flux:button
                    variant="ghost"
                    size="sm"
                    wire:click="resetFilters"
                >
                    مسح
                </flux:button>
            @endif
        </div>
    </div>

    <div
        class="overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900"
    >
        <div class="overflow-x-auto">
            <table class="w-full text-right text-sm">
                <thead
                    class="border-b border-zinc-200 bg-zinc-50 text-xs font-semibold text-zinc-500 dark:border-zinc-700 dark:bg-zinc-800/70 dark:text-zinc-400"
                >
                    <tr>
                        <th class="whitespace-nowrap px-5 py-4">المنتج</th>
                        <th class="whitespace-nowrap px-5 py-4">العلامة التجارية</th>
                        <th class="whitespace-nowrap px-5 py-4">التصنيف</th>
                        <th class="whitespace-nowrap px-5 py-4">الموديلات</th>
                        <th class="whitespace-nowrap px-5 py-4">المقاسات (SKUs)</th>
                        <th class="whitespace-nowrap px-5 py-4">الحالة</th>
                        <th class="whitespace-nowrap px-5 py-4">التفاصيل</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @forelse ($products as $product)
                        <tr
                            wire:key="product-{{ $product->id }}"
                            class="transition hover:bg-zinc-50/80 dark:hover:bg-zinc-800/50"
                        >
                            <td class="whitespace-nowrap px-5 py-4 font-medium text-zinc-900 dark:text-white">
                                <a
                                    href="{{ route('manage.catalog.show', $product) }}"
                                    wire:navigate
                                    class="hover:underline"
                                >
                                    {{ $product->name }}
                                </a>
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-zinc-600 dark:text-zinc-300">
                                {{ $product->brand?->name ?? '-' }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-zinc-600 dark:text-zinc-300">
                                {{ $product->category?->name ?? '-' }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-zinc-700 dark:text-zinc-200">
                                {{ $product->variants->count() }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-zinc-700 dark:text-zinc-200">
                                {{ $product->variants->sum('skus_count') }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4">
                                @if ($product->is_active)
                                    <flux:badge color="green" size="sm">نشط</flux:badge>
                                @else
                                    <flux:badge color="red" size="sm">غير نشط</flux:badge>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-5 py-4">
                                <flux:button
                                    size="sm"
                                    variant="ghost"
                                    :href="route('manage.catalog.show', $product)"
                                    wire:navigate
                                >
                                    عرض التفاصيل
                                </flux:button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td
                                colspan="7"
                                class="px-5 py-10 text-center text-sm text-zinc-500 dark:text-zinc-400"
                            >
                                لا توجد منتجات مطابقة للبحث أو التصفية.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($products->hasPages())
            <div class="border-t border-zinc-200 px-5 py-4 dark:border-zinc-700">
                {{ $products->links() }}
            </div>
        @endif
    </div>
</div>
