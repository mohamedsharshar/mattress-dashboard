# خطة تطوير نظام إدارة المخازن والمبيعات

---

## أ. الوضع الحالي (Current State)

### 1. التحقق من الملاحظات المعروفة (Known Findings)
1. **التسجيل وصلاحيات `viewer` والتحقق من البريد وحساب الأدمن — صحيح:**
   - التسجيل مفتوح في `config/fortify.php` (سطر 146: `Features::registration()`)، و`App\Actions\Fortify\CreateNewUser` ينشئ المستخدم بدون تعيين دور ليأخذ القيمة الافتراضية `viewer` من `database/migrations/2026_09_24_132436_add_inventory_role_to_users_table.php`.
   - دور `viewer` في `config/inventory_permissions.php` (سطور 91-107) يملك حاليًا صلاحيات عرض الموردين والعملاء والمشتريات والمبيعات والتحويلات والجرد.
   - التحقق من البريد غير مُفعّل فعليًا: نموذج `App\Models\User` لا يطبّق `MustVerifyEmail` (السطر معلّق)، و`Features::emailVerification()` غير مفعّلة في `config/fortify.php`، ومسارات `routes/inventory.php` لا تستخدم middleware `verified` أصلاً.
   - `database/seeders/DatabaseSeeder.php` (سطور 15-24) ينشئ `test@example.com` بكلمة مرور `password` ودور `admin`.
2. **واجهات `/manage` للقراءة فقط — صحيح:**
   - مسارات `routes/inventory-ui.php` توجّه إلى `App\Http\Controllers\Inventory\InventoryUiController` الذي يعرض القالب الموحد `resources/views/inventory/table.blade.php` للعرض والبحث فقط، دون نماذج إنشاء أو تعديل أو أزرار تنفيذ. بينما مسارات الكتابة في `routes/inventory.php` ترجع JSON فقط.
3. **لا توجد مخازن أو أرصدة مزروعة ولا ميزة رصيد افتتاحي — صحيح:**
   - `database/seeders/DatabaseSeeder.php` يزرع الكتالوج وقوائم الأسعار فقط. لا توجد شاشة أو خدمة مخصصة للرصيد الافتتاحي (رغم وجود `StockService::adjustTo()`).
4. **إضافات الأسعار ("فارمة" و"قطر") — صحيح جزئيًا (تحتاج تصحيحًا):**
   - الإضافات **مُمَثَّلة بالفعل على جدول `price_lists`** عبر عمودَي `round_addition_price` ("فارمة") و`quarter_addition_price` ("قطر") في `database/migrations/2026_08_23_110040_create_price_lists_table.php` ونموذج `App\Models\PriceList`، ومزروعة بالقيم الصحيحة (750 و2200 ليانسن وبريستيج، و850 و2350 لإنجلندر) في `BedJanssenFullMattressSeeder` و`JanssenPrestigeSeeder` و`EnglanderMattressSeeder`.
   - **النقص الفعلي**: غير مُمَثَّلة على بنود البيع (`sale_items`) ولا توجد أي خدمة أو واجهة لتطبيقها في تسعير البيع.
5. **`custom_meter_price` مخزن بدون تسعير تلقائي — صحيح مع فجوة نقل:**
   - العمود موجود في الجدول القديم `product_lines` فقط، لكن `database/seeders/CatalogSeeder.php` **لا ينقله** إلى `product_variants` أو `price_list_sku_prices`، ولا توجد أي آلية لحساب سعر المقاس الخاص تلقائيًا.
6. **لا توجد شاشات للمرتجعات أو المدفوعات ولا إلغاء — صحيح:**
   - لا توجد مسارات واجهة في `routes/inventory-ui.php` للمرتجعات أو المدفوعات، ولا توجد دوال إلغاء في `InventoryWorkflowService` أو `SaleReservationService` رغم أن الكود يتحقق من `status === 'cancelled'`.
7. **لا توجد إدارة مستخدمين/أدوار ولا تعديل/استيراد قوائم أسعار — صحيح.**
8. **لا توجد مستندات للطباعة ولا كشوف حساب، وتنبيهات المخزون محدودة — صحيح جزئيًا:**
   - لوحة التحكم (`DashboardController` و`resources/views/dashboard.blade.php` سطور 372-425) تعرض بالفعل بطاقة "تنبيه مخزون منخفض" عند `minimum_stock > 0`، لكن لا توجد شاشة لضبط `minimum_stock` ولا تقرير مخصص للتنبيهات.

### 2. ما يعمل حاليًا
- **نواة المخزون (`StockService` و`InventoryWorkflowService` و`SaleReservationService`)**: تعمل داخل `DB::transaction` مع `lockForUpdate()`، وتسجل كل حركة في `stock_movements`، وتدعم الـ idempotency عند إتمام العمليات.
- **سجل التدقيق التلقائي (`AuditObserver` و`InventoryAuditServiceProvider`)**: يسجل `created` / `updated` / `deleted` تلقائيًا على 20 نموذجًا في `audit_logs`.
- **نظام الصلاحيات (`EnsureInventoryPermission`)**: يربط اسم المسار بالصلاحية المطلوبة في `config/inventory_permissions.php`.
- **الكتالوج الموحد**: تم تحويل `ProductLine` إلى `Product` -> `ProductVariant` -> `ProductSku` + `PriceListSkuPrice`.

### 3. أخطاء ومشاكل كود تم رصدها
1. **استخدام `float` في حسابات المال والكميات**: في `app/Services/Inventory/StockService.php`، و`SaleController.php`، و`PurchaseController.php`، و`SalesReturnController.php`، و`PurchaseReturnController.php`، و`PaymentController.php`.
2. **خلل منطقي في `app/Http/Controllers/Inventory/PaymentController.php` (سطور 52-63)**:
   - يجمع كل الدفعات (`sum('amount')`) بغض النظر عن `direction` (`in` أو `out`)، ما يفسد `paid_amount` عند تسجيل استرداد.
   - يعمل بدون `DB::transaction` وبدون `lockForUpdate()`، ولا يمنع الدفع على مستند `cancelled` أو تجاوز الإجمالي.
3. **منطق الأعمال داخل Controllers**: إنشاء الفواتير وحساب المجاميع والخصومات والضرائب مكتوب داخل `SaleController::store` و`PurchaseController::store` و`SalesReturnController::store` و`PurchaseReturnController::store` و`InventoryCountController::store` بدل الخدمات.
4. **ثغرة سباق وتزامن (Race Condition) في `SaleController::complete`**:
   - يفحص `$sale->status === 'reserved'` قبل الدخول في Transaction أو قفل السجل.
5. **غياب التحقق في المرتجعات**: لا يوجد تحقق من أن المرتجع لا يتجاوز الكمية الأصلية المباعة/المشتراة مطروحًا منها المرتجعات السابقة، ولا تحقق من أن المستند الأصلي مكتمل/مستلم.
6. **استدعاء `route('register')` بدون حارس في `resources/views/pages/auth/login.blade.php`**: عند تعطيل التسجيل في Fortify سيتعطل عرض صفحة تسجيل الدخول ما لم يُحاط بشرط `Route::has('register')`.

---

## ب. البنية المستهدفة (Target Structure)

- **`app/Support/Money.php`**: أداة حساب مالي دقيقة (باستخدام `bcmath` أو التحويل لقروش `int`) تمنع `float` نهائيًا في كل الحسابات المالية.
- **`app/Services/Inventory/`**: طبقة منطق الأعمال الوحيدة (تُستدعى من Livewire ومن Controllers معًا):
  - القائمة حاليًا: `StockService`, `SaleReservationService`, `InventoryWorkflowService`.
  - تُضاف تدريجيًا حسب المراحل: `DocumentNumberService`, `PurchaseService`, `SaleService`, `PricingService`, `PaymentService`, `ReturnService`, `CancellationService`, `UserManagementService`, `ReportService`, `PriceListService`.
- **`app/Livewire/Inventory/`**: مكونات Livewire 4 + Flux UI لكل شاشات `/manage/*` (تحت namespace منظّم مثل `Warehouses/`, `Purchases/`, `Sales/`, `Transfers/`, `Counts/`, `Returns/`, `Users/`, `Reports/`).
- **`resources/views/livewire/inventory/`** و **`resources/views/components/inventory/`**: قوالب RTL موحدة بمكونات قابلة لإعادة الاستخدام (جداول، فلاتر، شارات حالة، نماذج، مودالات تأكيد).
- **`resources/views/print/`**: قوالب طباعة نظيفة (`@media print` RTL) للفواتير وكشوف الحساب وأذون التحويل.
- **ملاحظة الحزم**: `livewire/livewire` (`^4.4`) و`livewire/flux` (`^2.13.1`) مثبتان بالفعل، ولن نحتاج حزمًا إضافية إلا إذا طُلِب تصدير Excel/PDF رسمي لاحقًا (ويُستأذن منك قبلها).

---

## ج. خطة التنفيذ المرحلية (Phases)

> **تعديل ترتيب مقترح**: تم تقسيم **المرحلة 4** إلى (`4A` و`4B`) و**المرحلة 5** إلى (`5A` و`5B`) حتى تكون كل مرحلة صغيرة وقابلة للمراجعة والاختبار في جلسة واحدة.

---

### المرحلة 0: خط الأساس والأمان (Baseline & Security)
- **الهدف**: تأمين الوصول للنظام، إغلاق التسجيل المفتوح، تقييد دور `viewer`، وتثبيت خط الأساس للاختبارات الحالية.
- **ما ستتمكن من فعله في المتصفح**:
  - لن يظهر رابط أو صفحة إنشاء حساب للعامة (`/register` مغلق)، وتعمل صفحة تسجيل الدخول (`/login`) بسلاسة بدون أخطاء.
  - تسجيل الدخول بحساب الأدمن المؤمَّن فقط.
  - مستخدم `viewer` يملك فقط `catalog.view` و`warehouses.view`، ولا يرى أي بيانات أخرى في لوحة التحكم (لا مبيعات اليوم ولا مشتريات اليوم ولا آخر المبيعات ولا حركات/تفاصيل حساسة).
  - لا يوجد تحقق من البريد الإلكتروني (النظام داخلي وتُدار حساباته من الأدمن).
- **الملفات**:
  - تعديل: `config/fortify.php` (إزالة `Features::registration()`), `resources/views/pages/auth/login.blade.php` (حماية رابط `route('register')` بشرط `Route::has('register')`), `config/inventory_permissions.php` (حصر صلاحيات `viewer` في `catalog.view` و`warehouses.view` فقط), `app/Http/Controllers/Inventory/DashboardController.php` و`resources/views/dashboard.blade.php` (إخفاء البيانات غير المصرح بها عن `viewer`), `routes/web.php` و`routes/inventory-ui.php` و`routes/settings.php` (إزالة الاعتماد على `verified` لعدم استخدام التحقق من البريد), `app/Models/User.php` (إضافة `is_active`), `database/seeders/DatabaseSeeder.php` (تأمين بيانات الأدمن عبر `env` وعدم ترك كلمة مرور افتراضية في الإنتاج).
  - تعديل اختبار: `tests/Feature/Auth/RegistrationTest.php` (التحقق من إغلاق التسجيل) + اختبارات تسجيل الدخول وصلاحيات `viewer`.
- **قاعدة البيانات**: Migration جديدة لإضافة `is_active` (`boolean`, default `true`) إلى `users` (لاستخدامها أيضًا في المرحلة 1).
- **قواعد العمل والحالات الحدية**:
  - مستخدم غير نشط (`is_active = false`) يُرفض دخوله فورًا.
  - طلب `POST /register` أو `GET /register` يرجع `404`.
  - `login.blade.php` لا ينهار عند غياب `route('register')`.
  - `viewer` ممنوع من عرض أو تعديل الموردين والعملاء والمشتريات والمبيعات (`403`)، ولا يرى إحصائيات المبيعات والمشتريات في لوحة التحكم.
- **الاختبارات الآلية**:
  - تشغيل كل الاختبارات الحالية أولاً للتأكد من نجاحها.
  - `test_login_screen_renders_when_registration_is_disabled`: يثبت أن صفحة `/login` تعمل ولا تنهار بعد إغلاق التسجيل.
  - `test_registration_is_disabled`: يثبت أن مسار التسجيل مغلق.
  - `test_inactive_user_cannot_access_inventory_routes`: يثبت منع المستخدم المعطّل.
  - `test_viewer_only_has_catalog_and_warehouses_view_and_sees_no_sensitive_dashboard_data`: يثبت حصر صلاحيات `viewer` وإخفاء البيانات الأخرى في لوحة التحكم.
- **الاختبار اليدوي**: فتح `/register` والتأكد من عدم توفره، فتح `/login` والتأكد من ظهوره بدون أخطاء، تسجيل الدخول بالأدمن، ثم بمستخدم `viewer` للتأكد من عدم ظهور بيانات المبيعات والمشتريات والموردين والعملاء.
- **المخاطر والاعتماديات**: لا يوجد؛ هذه المرحلة أساس لكل المراحل التالية.

---

### المرحلة 1: إدارة المستخدمين والأدوار (Users & Roles Management)
- **الهدف**: تمكين الأدمن من إنشاء الموظفين وتعيين أدوارهم وتفعيلهم أو تعطيلهم من الواجهة.
- **ما ستتمكن من فعله في المتصفح**:
  - فتح شاشة "المستخدمون" في القائمة الجانبية (تظهر للأدمن فقط).
  - إضافة مستخدم جديد وتحديد دوره (`admin`, `manager`, `warehouse`, `sales`, `viewer`) وتعديل دوره أو تعطيل حسابه.
- **الملفات**:
  - إنشاء: `app/Services/Inventory/UserManagementService.php`, `app/Livewire/Inventory/Users/UsersIndex.php`, `resources/views/livewire/inventory/users/users-index.blade.php`.
  - تعديل: `config/inventory_permissions.php` (إضافة `users.manage`), `routes/inventory-ui.php`, `resources/views/layouts/app/sidebar.blade.php`, `app/Providers/InventoryAuditServiceProvider.php` (مراقبة `User` مع استبعاد `password` و`remember_token` في `AuditObserver.php`).
- **قاعدة البيانات**: لا توجد تغييرات جديدة (تمت إضافة `is_active` في المرحلة 0).
- **قواعد العمل والحالات الحدية**:
  - منع الأدمن من تعطيل حسابه الشخصي أو تخفيض دوره إذا كان هو الأدمن الوحيد النشط.
  - تسجيل تغيير الدور أو التعطيل في `audit_logs` دون تسجيل كلمات المرور.
  - إرسال مزدوج لإنشاء مستخدم بنفس البريد يرفضه التحقق الفريد.
- **الاختبارات الآلية**:
  - `test_admin_can_create_user_and_assign_role`: يثبت الإنشاء وتعيين الدور والتسجيل في `audit_logs`.
  - `test_non_admin_cannot_access_users_management`: يثبت منع غير الأدمن (`403`).
  - `test_admin_cannot_deactivate_or_demote_last_active_admin`: يثبت حماية آخر أدمن.
- **الاختبار اليدوي**: إنشاء موظف مبيعات، تسجيل الدخول به والتأكد من أن القائمة الجانبية وصلاحياته مقتصرة على المبيعات فقط.
- **المخاطر والاعتماديات**: تعتمد على المرحلة 0 (`is_active`).

---

### المرحلة P: إدارة المنتجات والكتالوج (Products & Catalog)
> تنقسم هذه المرحلة إلى جزأين: `P1` (عرض الكتالوج وتفاصيل المنتج) و`P2` (إنشاء وتعديل المنتجات والموديلات والمقاسات).

#### المرحلة P1: عرض الكتالوج وتفاصيل المنتج (Catalog & Product View — للقراءة فقط)
- **الهدف**: استبدال شاشة الكتالوج الثابتة بشاشة Livewire + Flux تفاعلية مع صفحة تفاصيل كاملة لكل منتج.
- **ما ستتمكن من فعله في المتصفح**:
  - تصفح المنتجات في `/manage/catalog` مع البحث بالاسم أو العلامة أو SKU، والتصفية حسب العلامة التجارية والتصنيف، والانتقال لصفحة تفاصيل المنتج.
  - عرض موديلات المنتج (السمك) ومقاساته مرتبة حسب العرض ثم الطول، مع سعر كل مقاس من قائمة الأسعار وإضافات القائمة (فارمة/قطر) والكمية المتاحة والمحجوزة في كل مخزن (لمن يملك `warehouses.view`) دون إظهار أي تكلفة.
- **الملفات**:
  - إنشاء: `app/Livewire/Inventory/Catalog/CatalogIndex.php`, `app/Livewire/Inventory/Catalog/ProductShow.php`, وقوالب Blade الخاصة بهما.
  - تعديل: `app/Http/Controllers/Inventory/InventoryUiController.php` (إزالة `catalog()`), `app/Http/Controllers/Inventory/CatalogController.php` (إزالة `average_cost` وحجب صفوف المخزون عن غير المصرح لهم بـ `warehouses.view`), `routes/inventory-ui.php`, `resources/views/layouts/app/sidebar.blade.php`.
- **الاختبارات الآلية**: اختبارات القائمة والبحث والفلاتر وصفحة المنتج والسعر وإخفاء التكلفة وتحويل الزائر.

#### المرحلة P2: إنشاء وتعديل المنتجات (Catalog Create & Edit)
- **الهدف**: تمكين إنشاء وتعديل المنتجات والموديلات (`ProductVariant`) والمقاسات (`ProductSku`) من الواجهة بصلاحية مخصصة.
- **المخاطر والاعتماديات**: تعتمد على `P1`.

---

### المرحلة 2: المخازن والرصيد الافتتاحي (Warehouses & Opening Stock)
- **الهدف**: تمكين إدارة المخازن وإدخال الأرصدة الافتتاحية والحد الأدنى للمخزون لكل صنف.
- **ما ستتمكن من فعله في المتصفح**:
  - إنشاء وتعديل المخازن وتحديد المخزن الافتراضي وتفعيله/تعطيله من `/manage/warehouses`.
  - فتح شاشة "رصيد افتتاحي" لإدخال كمية وتكلفة افتتاحية وحد أدنى (`minimum_stock`) لمجموعة SKUs في مخزن معين.
  - تصفية شاشة المخزون الحالي `/manage/stock` حسب المخزن أو المنتج أو حالة النقص.
- **الملفات**:
  - إنشاء: `app/Support/Money.php`, `app/Livewire/Inventory/Warehouses/WarehousesIndex.php`, `app/Livewire/Inventory/Stock/OpeningBalanceForm.php`, `app/Livewire/Inventory/Stock/StockIndex.php`, وملفات Blade الخاصة بها.
  - تعديل: `app/Services/Inventory/StockService.php` (إضافة `setMinimumStock` وضبط حساب `average_cost` بدون `float` عبر `Money`), `app/Http/Controllers/Inventory/WarehouseController.php`, `routes/inventory-ui.php`, `config/inventory_permissions.php` (صلاحية `stock.opening_balance`).
- **قاعدة البيانات**: لا يلزم migration جديدة (الجداول `warehouses`, `warehouse_stocks`, `stock_movements` جاهزة).
- **قواعد العمل والحالات الحدية**:
  - كل رصيد افتتاحي يمر عبر `StockService::adjustTo()` أو `increase()` بنوع حركة `opening_balance` داخل `DB::transaction`.
  - منع إدخال رصيد افتتاحي سالب أو أقل من الكمية المحجوزة.
  - حماية من الإرسال المزدوج (تعطيل الزر أثناء الطلب + idempotency key أو فحص الحالة).
- **الاختبارات الآلية**:
  - `test_manager_can_create_and_update_warehouse_via_livewire`: يثبت CRUD المخازن وتفرد `is_default`.
  - `test_opening_balance_updates_stock_and_records_movement`: يثبت زيادة المخزون وتحديث `average_cost` وتسجيل `opening_balance` في `stock_movements`.
  - `test_unauthorized_user_cannot_post_opening_balance`: يثبت منع `viewer` و`sales`.
- **الاختبار اليدوي**: إنشاء مخزن رئيسي ومعرض، إدخال رصيد افتتاحي لعدة مراتب، ومراجعة الرصيد في `/manage/stock` وسجل الحركات `/manage/movements`.
- **المخاطر والاعتماديات**: يجب اعتماد `app/Support/Money.php` هنا ليكون الأساس لكل العمليات المالية اللاحقة.

---

### المرحلة 3: المشتريات والاستلام والمدفوعات (Purchases, Receiving & Payments)
- **الهدف**: نقل دورة الشراء والاستلام وتسجيل مدفوعات الموردين إلى واجهة متكاملة مع إصلاح منطق المدفوعات.
- **ما ستتمكن من فعله في المتصفح**:
  - إنشاء فاتورة شراء (مسودة) باختيار المورد والمخزن وإضافة بنود SKUs والكميات والتكاليف والخصم/الضريبة.
  - استلام فاتورة الشراء بضغطة زر فتزيد الكمية ويتحدث متوسط التكلفة تلقائيًا.
  - تسجيل دفعات للمورد (كاش/تحويل/شيك) ومتابعة المدفوع والمتبقي.
  - إضافة وتعديل الموردين من `/manage/suppliers`.
- **الملفات**:
  - إنشاء: `app/Services/Inventory/DocumentNumberService.php`, `app/Services/Inventory/PurchaseService.php`, `app/Services/Inventory/PaymentService.php`, `app/Livewire/Inventory/Purchases/PurchasesIndex.php`, `app/Livewire/Inventory/Purchases/PurchaseForm.php`, `app/Livewire/Inventory/Purchases/PurchaseShow.php`, `app/Livewire/Inventory/Suppliers/SuppliersIndex.php`.
  - تعديل: `app/Http/Controllers/Inventory/PurchaseController.php` و`PaymentController.php` (لتفويضهما بالكامل إلى `PurchaseService` و`PaymentService`), `routes/inventory-ui.php`.
- **قاعدة البيانات**: لا يلزم تعديل جداول حاليًا.
- **قواعد العمل والحالات الحدية**:
  - `PaymentService` يحسب صافي المدفوع (`in` ناقص `out` حسب نوع المستند) داخل `DB::transaction` مع `lockForUpdate()`.
  - منع دفع مبلغ يتجاوز المتبقي أو الدفع على فاتورة `cancelled`.
  - منع تكرار استلام نفس الفاتورة (idempotent + قفل صف الفاتورة).
- **الاختبارات الآلية**:
  - `test_purchase_creation_and_receive_flow_via_ui`: يثبت إنشاء الشراء واستلامه وتحديث المخزون ومتوسط التكلفة.
  - `test_payment_service_prevents_overpayment_and_handles_refund_direction`: يثبت إصلاح خلل `PaymentController` السابق.
  - `test_double_receive_does_not_duplicate_stock`: يثبت عدم تضاعف المخزون عند النقر المزدوج.
- **الاختبار اليدوي**: إنشاء مورد، عمل فاتورة شراء، استلامها، دفع جزء من قيمتها، والتأكد من المتبقي في صفحة الفاتورة وفي حركات المخزون.
- **المخاطر والاعتماديات**: تعتمد على المرحلة 2 (وجود مخزن).

---

### المرحلة 4A: المبيعات الأساسية والحجز (Sales Core & Reservation)
- **الهدف**: تمكين إنشاء فواتير البيع، وحجز المخزون وإلغاء الحجز وإتمام البيع من الواجهة.
- **ما ستتمكن من فعله في المتصفح**:
  - إضافة وتعديل العملاء من `/manage/customers`.
  - إنشاء فاتورة بيع (مسودة) من `/manage/sales` مع اختيار العميل (أو عميل نقدي) والمخزن والبنود، مع جلب السعر الافتراضي من قائمة الأسعار.
  - حجز البضاعة (`reserve`)، فك الحجز (`release`)، أو إتمام البيع (`complete`) مع رؤية الكمية المتاحة لحظيًا.
- **الملفات**:
  - إنشاء: `app/Services/Inventory/SaleService.php`, `app/Livewire/Inventory/Sales/SalesIndex.php`, `app/Livewire/Inventory/Sales/SaleForm.php`, `app/Livewire/Inventory/Sales/SaleShow.php`, `app/Livewire/Inventory/Customers/CustomersIndex.php`.
  - تعديل: `app/Http/Controllers/Inventory/SaleController.php` (استخدام `SaleService` ووضع فحص الحالة داخل Transaction مقفول), `app/Services/Inventory/SaleReservationService.php`.
- **قاعدة البيانات**: لا يلزم migration في `4A`.
- **قواعد العمل والحالات الحدية**:
  - لا يُسمح بالحجز أو الإتمام إذا كان المتاح (`quantity - reserved_quantity`) أقل من المطلوب (ما لم تُفعّل سياسة البيع حسب الطلب لاحقًا).
  - الإتمام من حالة `reserved` يستهلك المحجوز عبر `StockService::consumeReserved()`.
  - كل حسابات البنود والإجمالي تتم عبر `Money` بدون `float`.
- **الاختبارات الآلية**:
  - `test_sale_reserve_and_complete_via_livewire`: يثبت دورة الحجز ثم الإتمام وخصم المخزون.
  - `test_sale_fails_when_available_stock_is_insufficient`: يثبت منع البيع/الحجز عند نقص المتاح.
  - `test_concurrent_complete_uses_lock_and_is_idempotent`: يثبت أمان الإرسال المزدوج.
- **الاختبار اليدوي**: إنشاء عميل، إنشاء فاتورة، حجزها ومراقبة عمود "محجوز" في `/manage/stock`، ثم إتمامها.
- **المخاطر والاعتماديات**: تعتمد على المرحلتين 2 و3.

---

### المرحلة 4B: المقاسات الخاصة والإضافات والتحصيل والطباعة (Custom Sizes, Surcharges, Payments & Invoice)
- **الهدف**: دعم تسعير المقاسات الخاصة وإضافات "فارمة" (`price_lists.round_addition_price`) و"قطر" (`price_lists.quarter_addition_price`)، وتحصيل مدفوعات المبيعات، وطباعة الفاتورة.
- **ما ستتمكن من فعله في المتصفح**:
  - اختيار نوع المرتبة (عادي / فارمة / قطر) في بند البيع لتُضاف قيمة الزيادة تلقائيًا من `price_lists.round_addition_price` أو `price_lists.quarter_addition_price`.
  - إدخال مقاس خاص (طول × عرض) لموديل له `custom_meter_price` ليُحسب السعر تلقائيًا وفق المعادلة المعتمدة.
  - تحصيل دفعة من العميل داخل صفحة الفاتورة، وطباعة فاتورة بيع عربية RTL منظمة.
- **الملفات**:
  - إنشاء: `app/Services/Inventory/PricingService.php`, `app/Http/Controllers/Inventory/PrintController.php`, `resources/views/print/sale-invoice.blade.php`.
  - تعديل: `database/seeders/CatalogSeeder.php` (للمستقبل: نقل `custom_meter_price`), `app/Models/ProductVariant.php`, `app/Models/SaleItem.php`, `app/Services/Inventory/SaleService.php`, `app/Livewire/Inventory/Sales/SaleForm.php`, `app/Livewire/Inventory/Sales/SaleShow.php`.
- **قاعدة البيانات**:
  - Migration 1: إضافة `custom_meter_price` (`decimal(14,2)`, nullable) إلى `product_variants` (وملؤها من `product_lines` في migration بيانات آمنة).
  - Migration 2: إضافة `shape_type` (`string(20)`, default `'standard'`) و`surcharge_amount` (`decimal(14,2)`, default `0`) و`custom_width_cm` / `custom_length_cm` (nullable) إلى `sale_items` (وجعل `product_sku_id` nullable إذا أُجيز البيع لمقاس خاص غير مسجل كـ SKU — بناءً على إجابتك).
- **قواعد العمل والحالات الحدية**:
  - الإضافات (`round_addition_price` / `quarter_addition_price`) والسعر الخاص تُجمَّد قيمتهما داخل `sale_items` وقت البيع حتى لا تتأثر الفواتير القديمة عند تحديث الأسعار مستقبلاً.
  - التحصيل يمر عبر `PaymentService` ولا يتجاوز `total_amount`.
  - **ملاحظة حاسمة**: معادلة حساب المقاس الخاص (`custom_meter_price`) لا تزال غير مؤكدة ويجب اعتمادها منك قبل بدء تنفيذ المرحلة 4B.
- **الاختبارات الآلية**:
  - `test_pricing_service_applies_farma_and_qatr_surcharges`: يثبت قراءة `price_lists.round_addition_price` و`price_lists.quarter_addition_price` وحساب +750/+2200 و+850/+2350 بدقة.
  - `test_pricing_service_calculates_custom_size_price`: يثبت معادلة المقاس الخاص المعتمدة.
  - `test_sale_invoice_print_route_renders_and_respects_permissions`: يثبت صلاحية الطباعة ومحتوى الفاتورة.
- **الاختبار اليدوي**: عمل فاتورة بمرتبة "فارمة" وأخرى بمقاس خاص، تحصيل دفعة، ثم الضغط على "طباعة الفاتورة".
- **المخاطر والاعتماديات**: **موقوفة على اعتمادك** لمعادلة المقاس الخاص والإجابة على أسئلة القسم (د) حول "فارمة" و"قطر" والبيع بدون مخزون.

---

### المرحلة 5A: التحويلات والجرد (Transfers & Stock Counts)
- **الهدف**: توفير واجهات إنشاء وإتمام تحويلات المخازن وجلسات الجرد الفعلي.
- **ما ستتمكن من فعله في المتصفح**:
  - إنشاء إذن تحويل من مخزن لآخر وإتمامه مع انتقال التكلفة المتوسطة وتسجيل `transfer_out` و`transfer_in`.
  - فتح جلسة جرد لمخزن، إدخال الكميات الفعلية المعدودة، ومراجعة الفروقات قبل الاعتماد النهائي.
- **الملفات**:
  - إنشاء: `app/Services/Inventory/TransferService.php`, `app/Services/Inventory/InventoryCountService.php`, `app/Livewire/Inventory/Transfers/*`, `app/Livewire/Inventory/Counts/*`, `resources/views/print/transfer.blade.php`.
  - تعديل: `app/Http/Controllers/Inventory/StockTransferController.php`, `app/Http/Controllers/Inventory/InventoryCountController.php`, `routes/inventory-ui.php`.
- **قاعدة البيانات**: لا يلزم migration جديدة.
- **قواعد العمل والحالات الحدية**:
  - منع التحويل لنفس المخزن، ومنع التحويل بكمية تتجاوز المتاح (بعد خصم المحجوز).
  - منع اعتماد جرد يخفض الكمية إلى ما دون `reserved_quantity`.
- **الاختبارات الآلية**:
  - `test_transfer_moves_stock_and_preserves_average_cost`: يثبت خصم المصدر وزيادة الوجهة.
  - `test_inventory_count_cannot_reduce_below_reserved_quantity`: يثبت حماية الكمية المحجوزة.
- **الاختبار اليدوي**: تحويل مرتبتين من المخزن الرئيسي للمعرض، وعمل جرد وتعديل كمية صنف ومراقبة حركة `inventory_count`.
- **المخاطر والاعتماديات**: تعتمد على المرحلة 2.

---

### المرحلة 5B: المرتجعات وإلغاء العمليات (Returns & Cancellations)
- **الهدف**: إتاحة مرتجعات المبيعات والمشتريات وإلغاء الفواتير والتحويلات بأمان محاسبي ومخزني.
- **ما ستتمكن من فعله في المتصفح**:
  - إنشاء وإتمام مرتجع مبيعات (مع خيار إعادة للمخزون `restock` أو إثباته كتالف) ومرتجع مشتريات.
  - إلغاء مسودة أو فاتورة/تحويل وفق قواعد الأمان، مع تسجيل حركة عكسية عند الحاجة.
- **الملفات**:
  - إنشاء: `app/Services/Inventory/ReturnService.php`, `app/Services/Inventory/CancellationService.php`, `app/Livewire/Inventory/Returns/*`.
  - تعديل: `config/inventory_permissions.php` (إضافة صلاحيات `sales.cancel`, `purchases.cancel`, `transfers.cancel`), `app/Http/Controllers/Inventory/SalesReturnController.php`, `PurchaseReturnController.php`, `routes/inventory-ui.php`, `sidebar.blade.php`.
- **قاعدة البيانات**: Migration جديدة لإضافة `cancelled_at` (`timestamp`, nullable) و`cancellation_reason` (`text`, nullable) و`cancelled_by` (`foreignId` -> `users`) على `sales`, `purchases`, `stock_transfers`.
- **قواعد العمل والحالات الحدية**:
  - **التحقق من المرتجعات**: لا تتجاوز الكمية المرتجعة الكمية الأصلية ناقص المرتجعات المكتملة/المسودة السابقة؛ ولا يُنشأ مرتجع لفاتورة غير مكتملة.
  - **إلغاء فاتورة بيع**:
    - `draft`: يُلغى مباشرة.
    - `reserved`: يفك الحجز عبر `SaleReservationService::release()` ثم يتحول إلى `cancelled`.
    - `completed`: إما يُمنع الإلغاء ويُفرض استخدام "مرتجع مبيعات" (الموصى به محاسبيًا) أو يُعكس المخزون بحركة `sale_cancel` — وتُمنع العملية أو يُسجل رد نقدي إذا كان هناك مدفوعات `paid_amount > 0` (حسب إجابتك).
  - **إلغاء شراء `received`**: يُمنع إذا تم استهلاك المخزون وبقي أقل من الكمية المشتراة.
- **الاختبارات الآلية**:
  - `test_sales_return_cannot_exceed_sold_quantity`: يثبت منع المرتجع الزائد.
  - `test_cancel_reserved_sale_releases_stock`: يثبت فك الحجز عند الإلغاء.
  - `test_cancel_completed_sale_with_payments_is_blocked_or_reversed`: يثبت حماية المدفوعات عند الإلغاء.
- **الاختبار اليدوي**: عمل مرتجع جزئي لفاتورة بيع، وإلغاء فاتورة محجوزة ومراقبة تحرر الرصيد المحجوز.
- **المخاطر والاعتماديات**: تعتمد على `3`, `4A`, `5A`.

---

### المرحلة 6: التقارير وتنبيهات المخزون وتحديث قوائم الأسعار (Reports, Alerts & Price Lists)
- **الهدف**: توفير كشوف الحساب وتقارير الأداء وإدارة تنبيهات المخزون وتحديث قوائم الأسعار.
- **ما ستتمكن من فعله في المتصفح**:
  - عرض وطباعة كشف حساب عميل أو مورد (فواتير + مرتجعات + مدفوعات + رصيد متبقٍ).
  - عرض تقارير المبيعات والمشتريات والأرباح التقديرية وتقرير المخزون المنخفض (مع إمكانية تعديل `minimum_stock`).
  - عرض وتعديل أسعار قوائم الأسعار وإضافات الفارمة/القطر وسعر المتر المخصوص، أو استيراد تحديث أسعار من CSV.
- **الملفات**:
  - إنشاء: `app/Services/Inventory/ReportService.php`, `app/Services/Inventory/PriceListService.php`, `app/Livewire/Inventory/Reports/*`, `app/Livewire/Inventory/PriceLists/*`, `resources/views/print/statement.blade.php`.
  - تعديل: `config/inventory_permissions.php` (`reports.view`, `price_lists.manage`), `routes/inventory-ui.php`, `sidebar.blade.php`.
- **قاعدة البيانات**: لا يلزم migration جديدة.
- **قواعد العمل والحالات الحدية**:
  - كشف الحساب يحسب الرصيد بدقة عبر `Money` ويطابق مجموع الفواتير ناقص المرتجعات والمدفوعات.
  - استيراد الأسعار يتم داخل `DB::transaction` مع معاينة الأخطاء قبل الحفظ، ولا يغير أسعار الفواتير السابقة.
- **الاختبارات الآلية**:
  - `test_customer_statement_calculates_running_balance_accurately`: يثبت دقة كشف الحساب.
  - `test_price_list_update_does_not_alter_completed_sales`: يثبت ثبات الفواتير التاريخية.
  - `test_low_stock_report_lists_items_at_or_below_minimum`: يثبت دقة التنبيهات.
- **الاختبار اليدوي**: طباعة كشف حساب عميل، تحديث سعر صنف في قائمة أسعار والتأكد من ظهوره في الفواتير الجديدة فقط.
- **المخاطر والاعتماديات**: المرحلة الأخيرة وتعتمد على اكتمال كل الحركات السابقة.

---

## د. أسئلة مفتوحة لك (Open Questions)

قبل أن نبدأ التنفيذ (وخاصة لضبط المرحلة 4B و5B)، أرجو توضيح النقاط التالية:

1. **معنى "فارمة" و"قطر" وآلية حسابهما**:
   - هل "فارمة" (`round_addition_price`) تعني مرتبة دائرية/بدوران، و"قطر" (`quarter_addition_price`) تعني مقاسًا غير منتظم/مقصوص الزوايا (أو قطر دائرة)؟
   - وهل الزيادة (+750 / +850 و+2200 / +2350) تُضاف **مرة واحدة على كل مرتبة** بغض النظر عن المقاس، وهل تنطبق أيضًا على المقاسات الخاصة أم على المقاسات القياسية فقط؟
2. **معادلة سعر المقاس الخاص (`custom_meter_price`)**:
   - في القوائم يظهر "المتر المخصوص" (مثال: `3860` لماريوت بالقطن 22 سم، بينما مقاس `100*200` بـ `7010`). هل المعادلة هي: `(العرض بالمتر × الطول بالمتر) × سعر المتر المخصوص` أم معادلة أخرى؟ وهل يوجد تقريب للسعر (مثلاً لأقرب 5 أو 10 جنيهات)؟ *(يجب اعتماد المعادلة منك قبل المرحلة 4B).*
3. **البيع بدون رصيد (التصنيع حسب الطلب / Made to Order)**:
   - المقاسات الخاصة والأشكال (فارمة/قطر) غالبًا لا تكون مخزنة مسبقًا. هل يُسمح بإنشاء فاتورة بيع لطلب تفصيل بدون رصيد مخزني (أو بتسجيله كطلب قيد التصنيع ثم استلامه)، أم يجب دائمًا توفر رصيد في المخزن قبل البيع؟
4. **عدد المخازن والمعارض (Showrooms)**:
   - كم مخزنًا ومعرضًا لديكم تقريبًا؟ وهل المعرض يبيع من رصيده الفعلي فقط أم يسجل الفاتورة وتخرج البضاعة من المخزن الرئيسي؟
5. **الخصومات وصلاحياتها**:
   - هل يوجد حد أقصى للخصم المسموح لموظف المبيعات (نسبة مئوية أو مبلغ) يتطلب موافقة المدير بعده، أم أن الخصم مفتوح للمستخدم المصرح له؟
6. **البيع الآجل (Credit Sales)**:
   - هل يُسمح بالبيع الآجل (دفع جزء أو بدون دفع)؟ وهل يقتصر على العملاء المسجلين أم يُسمح به للعميل النقدي؟ وهل يوجد حد ائتماني (Credit Limit) لكل عميل؟
7. **إلغاء فاتورة مكتملة بعد الدفع**:
   - عند إلغاء فاتورة بيع مكتملة أو مرتجع، هل تفضل **منع إلغاء الفاتورة المكتملة** والاكتفاء بشاشة "مرتجع مبيعات" (الأصح محاسبيًا)، أم السماح بالإلغاء الكامل مع عكس المخزون والمدفوعات؟
