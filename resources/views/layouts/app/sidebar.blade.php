<!DOCTYPE html>
<html
    lang="ar"
    dir="rtl"
    class="dark"
>
    <head>
        @include('partials.head')
    </head>

    <body
        class="min-h-screen bg-white dark:bg-zinc-800"
    >
        <flux:sidebar
            sticky
            collapsible="mobile"
            class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900"
        >
            <flux:sidebar.header>
                <x-app-logo
                    :sidebar="true"
                    href="{{ route('dashboard') }}"
                    wire:navigate
                />

                <flux:sidebar.collapse
                    class="lg:hidden"
                />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group class="grid">
                    <div class="px-3 pb-1 pt-2 text-[11px] font-bold tracking-wider text-zinc-400 dark:text-zinc-500">
                        الرئيسية
                    </div>

                    <flux:sidebar.item
                        icon="home"
                        :href="route('dashboard')"
                        :current="request()->routeIs('dashboard')"
                        wire:navigate
                    >
                        لوحة التحكم
                    </flux:sidebar.item>
                </flux:sidebar.group>

                @php($currentUser = auth()->user())

                <flux:sidebar.group class="grid">
                    <div class="px-3 pb-1 pt-3 text-[11px] font-bold tracking-wider text-zinc-400 dark:text-zinc-500">
                        المنتجات والمخزون
                    </div>

                    @if ($currentUser->hasInventoryPermission('catalog.view'))
                        <flux:sidebar.item
                            icon="squares-2x2"
                            :href="route('manage.catalog')"
                            :current="request()->routeIs('manage.catalog*')"
                            wire:navigate
                        >
                            المنتجات
                        </flux:sidebar.item>
                    @endif

                    @if ($currentUser->hasInventoryPermission('warehouses.view'))
                        <flux:sidebar.item
                            icon="cube"
                            :href="route('manage.stock')"
                            :current="request()->routeIs('manage.stock')"
                            wire:navigate
                        >
                            المخزون الحالي
                        </flux:sidebar.item>

                        <flux:sidebar.item
                            icon="building-storefront"
                            :href="route('manage.warehouses')"
                            :current="request()->routeIs('manage.warehouses')"
                            wire:navigate
                        >
                            المخازن
                        </flux:sidebar.item>
                    @endif
                </flux:sidebar.group>

                @if (
                    $currentUser->hasInventoryPermission('purchases.view')
                    || $currentUser->hasInventoryPermission('sales.view')
                    || $currentUser->hasInventoryPermission('transfers.view')
                    || $currentUser->hasInventoryPermission('counts.view')
                )
                    <flux:sidebar.group class="grid">
                        <div class="px-3 pb-1 pt-3 text-[11px] font-bold tracking-wider text-zinc-400 dark:text-zinc-500">
                            العمليات
                        </div>

                        @if ($currentUser->hasInventoryPermission('purchases.view'))
                            <flux:sidebar.item
                                icon="shopping-bag"
                                :href="route('manage.purchases')"
                                :current="request()->routeIs('manage.purchases')"
                                wire:navigate
                            >
                                المشتريات
                            </flux:sidebar.item>
                        @endif

                        @if ($currentUser->hasInventoryPermission('sales.view'))
                            <flux:sidebar.item
                                icon="banknotes"
                                :href="route('manage.sales')"
                                :current="request()->routeIs('manage.sales')"
                                wire:navigate
                            >
                                المبيعات
                            </flux:sidebar.item>
                        @endif

                        @if ($currentUser->hasInventoryPermission('transfers.view'))
                            <flux:sidebar.item
                                icon="arrows-right-left"
                                :href="route('manage.transfers')"
                                :current="request()->routeIs('manage.transfers')"
                                wire:navigate
                            >
                                تحويلات المخازن
                            </flux:sidebar.item>
                        @endif

                        @if ($currentUser->hasInventoryPermission('counts.view'))
                            <flux:sidebar.item
                                icon="clipboard-document-check"
                                :href="route('manage.counts')"
                                :current="request()->routeIs('manage.counts')"
                                wire:navigate
                            >
                                الجرد
                            </flux:sidebar.item>
                        @endif
                    </flux:sidebar.group>
                @endif

                @if (
                    $currentUser->hasInventoryPermission('suppliers.view')
                    || $currentUser->hasInventoryPermission('customers.view')
                )
                    <flux:sidebar.group class="grid">
                        <div class="px-3 pb-1 pt-3 text-[11px] font-bold tracking-wider text-zinc-400 dark:text-zinc-500">
                            الحسابات
                        </div>

                        @if ($currentUser->hasInventoryPermission('suppliers.view'))
                            <flux:sidebar.item
                                icon="truck"
                                :href="route('manage.suppliers')"
                                :current="request()->routeIs('manage.suppliers')"
                                wire:navigate
                            >
                                الموردون
                            </flux:sidebar.item>
                        @endif

                        @if ($currentUser->hasInventoryPermission('customers.view'))
                            <flux:sidebar.item
                                icon="user-group"
                                :href="route('manage.customers')"
                                :current="request()->routeIs('manage.customers')"
                                wire:navigate
                            >
                                العملاء
                            </flux:sidebar.item>
                        @endif
                    </flux:sidebar.group>
                @endif

                @if ($currentUser->hasInventoryPermission('warehouses.view'))
                    <flux:sidebar.group class="grid">
                        <div class="px-3 pb-1 pt-3 text-[11px] font-bold tracking-wider text-zinc-400 dark:text-zinc-500">
                            التقارير
                        </div>

                        <flux:sidebar.item
                            icon="document-chart-bar"
                            :href="route('manage.movements')"
                            :current="request()->routeIs('manage.movements')"
                            wire:navigate
                        >
                            حركات المخزون
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endif

                @if ($currentUser->hasInventoryPermission('users.manage'))
                    <flux:sidebar.group class="grid">
                        <div class="px-3 pb-1 pt-3 text-[11px] font-bold tracking-wider text-zinc-400 dark:text-zinc-500">
                            الإدارة
                        </div>

                        <flux:sidebar.item
                            icon="users"
                            :href="route('manage.users')"
                            :current="request()->routeIs('manage.users')"
                            wire:navigate
                        >
                            المستخدمون
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endif
            </flux:sidebar.nav>

            <flux:spacer />

            <div
                class="mx-2 mb-3 rounded-xl border border-zinc-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-800"
            >
                <p
                    class="truncate text-sm font-semibold text-zinc-900 dark:text-white"
                >
                    {{ auth()->user()->name }}
                </p>

                <p
                    class="mt-1 truncate text-xs text-zinc-500"
                >
                    {{ auth()->user()->email }}
                </p>

                <p
                    class="mt-2 inline-flex rounded-lg bg-zinc-100 px-2 py-1 text-[11px] font-semibold uppercase text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300"
                >
                    {{ auth()->user()->role ?? 'viewer' }}
                </p>
            </div>

            <x-desktop-user-menu
                class="hidden lg:block"
                :name="auth()->user()->name"
            />
        </flux:sidebar>

        <flux:header class="lg:hidden">
            <flux:sidebar.toggle
                class="lg:hidden"
                icon="bars-2"
                inset="left"
            />

            <flux:spacer />

            <flux:dropdown
                position="top"
                align="end"
            >
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <div
                        class="p-3 text-sm"
                    >
                        <div
                            class="font-semibold"
                        >
                            {{ auth()->user()->name }}
                        </div>

                        <div
                            class="mt-1 text-xs text-zinc-500"
                        >
                            {{ auth()->user()->email }}
                        </div>
                    </div>

                    <flux:menu.separator />

                    <flux:menu.item
                        :href="route('profile.edit')"
                        icon="cog"
                        wire:navigate
                    >
                        الإعدادات
                    </flux:menu.item>

                    <flux:menu.separator />

                    <form
                        method="POST"
                        action="{{ route('logout') }}"
                    >
                        @csrf

                        <flux:menu.item
                            as="button"
                            type="submit"
                            class="w-full cursor-pointer"
                        >
                            تسجيل الخروج
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>