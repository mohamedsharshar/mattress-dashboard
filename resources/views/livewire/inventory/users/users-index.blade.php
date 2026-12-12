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
                المستخدمون والأدوار
            </h1>

            <p
                class="mt-2 text-sm text-zinc-500 dark:text-zinc-400"
            >
                إدارة حسابات الموظفين وتعيين الأدوار وتفعيل أو تعطيل الوصول.
            </p>
        </div>

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="w-full sm:w-72">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    type="search"
                    placeholder="بحث بالاسم أو البريد أو الدور..."
                />
            </div>

            <flux:button
                variant="primary"
                icon="plus"
                wire:click="openCreateModal"
            >
                إضافة موظف
            </flux:button>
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
                        <th class="whitespace-nowrap px-5 py-4">الاسم</th>
                        <th class="whitespace-nowrap px-5 py-4">البريد الإلكتروني</th>
                        <th class="whitespace-nowrap px-5 py-4">الدور</th>
                        <th class="whitespace-nowrap px-5 py-4">الحالة</th>
                        <th class="whitespace-nowrap px-5 py-4">الإجراءات</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @forelse ($users as $user)
                        <tr
                            wire:key="user-{{ $user->id }}"
                            class="transition hover:bg-zinc-50/80 dark:hover:bg-zinc-800/50"
                        >
                            <td class="whitespace-nowrap px-5 py-4 font-medium text-zinc-900 dark:text-white">
                                {{ $user->name }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-zinc-600 dark:text-zinc-300">
                                {{ $user->email }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4">
                                <flux:badge color="zinc" size="sm">
                                    {{ $this->roleLabel($user->role ?? 'viewer') }}
                                </flux:badge>
                            </td>

                            <td class="whitespace-nowrap px-5 py-4">
                                @if ($user->is_active)
                                    <flux:badge color="green" size="sm">
                                        نشط
                                    </flux:badge>
                                @else
                                    <flux:badge color="red" size="sm">
                                        معطّل
                                    </flux:badge>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-5 py-4">
                                <div class="flex items-center gap-2">
                                    <flux:button
                                        size="sm"
                                        variant="ghost"
                                        wire:click="openEditModal({{ $user->id }})"
                                    >
                                        تعديل
                                    </flux:button>

                                    <flux:button
                                        size="sm"
                                        variant="ghost"
                                        wire:click="openPasswordModal({{ $user->id }})"
                                    >
                                        كلمة المرور
                                    </flux:button>

                                    @if ($user->id !== auth()->id())
                                        <flux:button
                                            size="sm"
                                            :variant="$user->is_active ? 'danger' : 'primary'"
                                            wire:click="toggleActive({{ $user->id }})"
                                            wire:loading.attr="disabled"
                                        >
                                            {{ $user->is_active ? 'تعطيل' : 'تفعيل' }}
                                        </flux:button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td
                                colspan="5"
                                class="px-5 py-10 text-center text-sm text-zinc-500 dark:text-zinc-400"
                            >
                                لا يوجد مستخدمون مطابقون للبحث.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="border-t border-zinc-200 px-5 py-4 dark:border-zinc-700">
                {{ $users->links() }}
            </div>
        @endif
    </div>

    <flux:modal wire:model="showCreateModal" class="max-w-lg" dir="rtl">
        <form wire:submit="createUser" class="space-y-5">
            <div>
                <flux:heading size="lg">إضافة موظف جديد</flux:heading>
                <flux:text class="mt-1">أدخل بيانات الموظف وحدد دوره في النظام.</flux:text>
            </div>

            <flux:input
                wire:model="name"
                label="الاسم"
                type="text"
                required
            />

            <flux:input
                wire:model="email"
                label="البريد الإلكتروني"
                type="email"
                required
            />

            <flux:select wire:model="role" label="الدور" required>
                @foreach ($roles as $availableRole)
                    <option value="{{ $availableRole }}">
                        {{ $this->roleLabel($availableRole) }}
                    </option>
                @endforeach
            </flux:select>

            <flux:input
                wire:model="password"
                label="كلمة المرور"
                type="password"
                required
            />

            <flux:input
                wire:model="password_confirmation"
                label="تأكيد كلمة المرور"
                type="password"
                required
            />

            <div class="flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showCreateModal', false)">
                    إلغاء
                </flux:button>

                <flux:button type="submit" variant="primary" wire:loading.attr="disabled">
                    حفظ الموظف
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal wire:model="showEditModal" class="max-w-lg" dir="rtl">
        <form wire:submit="updateUser" class="space-y-5">
            <div>
                <flux:heading size="lg">تعديل بيانات الموظف</flux:heading>
                <flux:text class="mt-1">تحديث الاسم والبريد الإلكتروني والدور.</flux:text>
            </div>

            <flux:input
                wire:model="name"
                label="الاسم"
                type="text"
                required
            />

            <flux:input
                wire:model="email"
                label="البريد الإلكتروني"
                type="email"
                required
            />

            <flux:select wire:model="role" label="الدور" required>
                @foreach ($roles as $availableRole)
                    <option value="{{ $availableRole }}">
                        {{ $this->roleLabel($availableRole) }}
                    </option>
                @endforeach
            </flux:select>

            <div class="flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showEditModal', false)">
                    إلغاء
                </flux:button>

                <flux:button type="submit" variant="primary" wire:loading.attr="disabled">
                    حفظ التعديلات
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal wire:model="showPasswordModal" class="max-w-lg" dir="rtl">
        <form wire:submit="updatePassword" class="space-y-5">
            <div>
                <flux:heading size="lg">تعيين كلمة مرور جديدة</flux:heading>
                <flux:text class="mt-1">سيتم إنهاء الجلسات النشطة للموظف عند تغيير كلمة المرور.</flux:text>
            </div>

            <flux:input
                wire:model="password"
                label="كلمة المرور الجديدة"
                type="password"
                required
            />

            <flux:input
                wire:model="password_confirmation"
                label="تأكيد كلمة المرور الجديدة"
                type="password"
                required
            />

            <div class="flex items-center justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showPasswordModal', false)">
                    إلغاء
                </flux:button>

                <flux:button type="submit" variant="primary" wire:loading.attr="disabled">
                    تحديث كلمة المرور
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>
