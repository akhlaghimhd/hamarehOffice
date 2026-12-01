# سند معماری تکنولوژی و قوانین پیاده‌سازی

**نسخه:** ۱.۱  
**تاریخ:** ۲۹ نوامبر ۲۰۲۶  
**وضعیت:** نهایی و قفل‌شده

---

## ۱. تکنولوژی نهایی (قفل‌شده)

| لایه              | تکنولوژی                                      | نسخه / توضیح                  |
|-------------------|-----------------------------------------------|-------------------------------|
| Backend           | Laravel                                       | ۱۱                            |
| Frontend Bridge   | Inertia.js                                    | نسخه ۲                        |
| Frontend Framework| Vue                                           | ۳ (Composition API)           |
| Language          | TypeScript                                    | توصیه قوی                     |
| Styling           | Tailwind CSS                                  | آخرین نسخه پایدار             |
| UI Components     | **shadcn-vue**                                | کامپوننت‌های کپی‌شونده و قابل مالکیت |
| Database          | MySQL                                         | ۸.x یا بالاتر                 |
| Authentication    | Laravel Session + Inertia (یا Sanctum در صورت نیاز API) | — |
| Build Tool        | Vite                                          | همراه لاراول                  |
| **محیط اجرا**     | **Docker (Linux Containers)**                 | اجباری                        |

> این ترکیب به عنوان **استک رسمی** پروژه hamarehOffice قفل شده است و تغییر آن نیاز به تصمیم رسمی دارد.

---

## ۲. معماری کلی سیستم

- **سبک معماری:** Modular Monolith
- ارتباط بین ماژول‌ها از طریق Service / Event / Interface انجام می‌شود.
- سیستم Multi-tenancy منطقی بر اساس `agency_id` (Single Database).
- تسک‌های سیستمی بر اساس معماری **Event-Driven** با لایه Rule Engine سبک پیاده‌سازی می‌شوند.
- Frontend به صورت SPA-like از طریق Inertia کار می‌کند (بدون رفرش کامل صفحه).

---

## ۳. قوانین Docker (اجباری)

### ۳.۱ اصول اجرا
- **کل پروژه باید داخل Docker اجرا شود.**
- کانتینرها باید **Linux-based** باشند (نه Windows Containers).
- استفاده از **Laravel Sail** به عنوان محیط استاندارد توسعه توصیه و ترجیح داده می‌شود.
- هیچ سرویسی (PHP، MySQL، Node، Redis و ...) نباید مستقیماً روی سیستم عامل میزبان (Windows یا Linux Host) اجرا شود.

### ۳.۲ الزامات
- فایل `docker-compose.yml` (یا معادل Sail) باید در ریشه پروژه وجود داشته باشد.
- تمام دستورات توسعه (`artisan`, `npm`, `composer`, تست‌ها و ...) از طریق Docker اجرا شوند.
- محیط Production نیز در آینده باید قابلیت استقرار با Docker را داشته باشد (هرچند هدف فعلی هاست اشتراکی است).

### ۳.۳ دلیل این تصمیم
- یکپارچگی محیط توسعه بین اعضای تیم
- جلوگیری از مشکلات سازگاری سیستم‌عامل (مخصوصاً Windows)
- نزدیک بودن محیط توسعه به محیط واقعی
- مدیریت آسان وابستگی‌ها

---

## ۴. قوانین Backend (Laravel)

### ۴.۱ ساختار پوشه‌ها
- ماژول‌ها به صورت Feature/Module جدا شوند (مثال: `app/Modules/Users`, `app/Modules/Sales`, ...).
- هر ماژول می‌تواند شامل: Models, Actions, Events, Listeners, Policies, Requests باشد.
- از Action classes به جای Controllerهای چاق استفاده شود.

### ۴.۲ قوانین کدنویسی
- تمام منطق کسب‌وکار در لایه Application/Domain باشد، نه در Controller.
- Validation از طریق Form Request انجام شود.
- Permissionها همیشه در Backend چک شوند (Policy یا Middleware).
- Soft Delete در تمام مدل‌های اصلی اجباری است.
- تمام مدل‌های عملیاتی باید `agency_id` داشته باشند (nullable برای داده‌های مرکزی).
- از UUID به عنوان Primary Key استفاده شود.
- تغییرات موجودی فقط از طریق `stock_movements` مجاز است.

### ۴.۳ Event و تسک سیستمی
- رویدادهای مهم سیستم (OrderCreated, ProformaIssued و ...) باید Event داشته باشند.
- تسک‌های سیستمی فقط از طریق Event + Rule ایجاد شوند.
- ایجاد تسک باید Idempotent باشد.

### ۴.۴ API و پاسخ‌ها
- در صورت نیاز به API جدا، ساختار استاندارد Success/Error رعایت شود.
- Pagination، Filtering و Sorting یکپارچه باشد.

---

## ۵. قوانین Frontend (Inertia + Vue 3 + Tailwind + shadcn-vue)

### ۵.۱ اصول کلی
- تمام صفحات از طریق Inertia رندر شوند.
- از Composition API و `<script setup>` استفاده شود.
- TypeScript به شدت توصیه می‌شود.
- کامپوننت‌های UI از **shadcn-vue** کپی و سفارشی شوند (مالکیت کامل کد).

### ۵.۲ ساختار پیشنهادی
```
resources/js/
├── Components/          # کامپوننت‌های عمومی و shadcn
├── Layouts/             # Layoutهای اصلی (App, Auth, Mobile)
├── Pages/               # صفحات Inertia (به تفکیک ماژول)
├── Composables/         # منطق قابل استفاده مجدد
├── Types/               # تایپ‌های TypeScript
└── lib/                 # utilityها
```

### ۵.۳ قوانین UI و UX
- طراحی **Mobile-First** باشد.
- نسخه موبایل باید حس اپلیکیشن بدهد (Bottom Navigation، صفحات تمام‌صفحه، ترنزیشن نرم).
- از PWA در صورت امکان پشتیبانی شود.
- دسترسی‌ها (Permission) هم در Frontend برای UX چک شوند، اما منبع حقیقت Backend است.
- از Hard-code کردن متن‌ها و وضعیت‌ها خودداری شود (آمادگی چندزبانه).

### ۵.۴ shadcn-vue
- کامپوننت‌ها کپی می‌شوند و در پروژه نگهداری می‌شوند.
- تغییر ظاهر و رفتار کامپوننت‌ها آزاد است.
- از نسخه‌های به‌روز shadcn-vue استفاده شود.

---

## ۶. قوانین Database (خلاصه + ارجاع)

جزئیات کامل در سند `11-Database-and-Data-Rules.md` آمده است. خلاصه قوانین کلیدی:

- Primary Key: **UUID**
- Soft Delete اجباری
- `agency_id` برای ایزوله‌سازی داده‌ها
- Audit Log برای موجودیت‌های حساس
- هیچ به‌روزرسانی مستقیمی روی مقدار موجودی مجاز نیست
- نام‌گذاری جداول و فیلدها: snake_case

---

## ۷. قوانین مشترک پیاده‌سازی

1. قبل از شروع هر ماژول، سند معماری مربوط به آن ماژول مطالعه شود.
2. مجوزهای جدید باید به `03-Permissions-Catalog.md` اضافه شوند.
3. تسک‌های سیستمی جدید باید به `05-System-Tasks-Pool.md` اضافه شوند.
4. کد باید خوانا، قابل نگهداری و مطابق با استانداردهای لاراول و Vue باشد.
5. تست برای منطق‌های حیاتی (موجودی، سفارش، دسترسی، مالی) نوشته شود.
6. از Hard-code کردن شناسه‌ها، وضعیت‌ها و مجوزها خودداری شود.
7. **تمام اجراها باید از طریق Docker (Linux Containers) انجام شود.**

---

## ۸. تصمیم‌های قفل‌شده

| موضوع                        | تصمیم نهایی                                      |
|-----------------------------|--------------------------------------------------|
| استک Frontend               | Inertia + Vue 3 + Tailwind + **shadcn-vue**     |
| استک Backend                | Laravel 11                                       |
| دیتابیس                     | MySQL + Single Database + agency_id              |
| Primary Key                 | UUID                                             |
| معماری                      | Modular Monolith                                 |
| نسخه موبایل                 | Mobile-First + حس اپلیکیشن                       |
| **محیط اجرا**               | **Docker با کانتینرهای Linux (ترجیحاً Laravel Sail)** |

---

**این سند مرجع اصلی تکنولوژی و قوانین پیاده‌سازی پروژه است.**

هرگونه تغییر در استک یا قوانین معماری باید با توافق ثبت شود.

## ۹. معماری سازمانی و Authorization (تصمیم ۱ دسامبر ۲۰۲۶)

- ساختار سازمانی از Company، Agency، Organizational Unit، User و Membership تشکیل می‌شود.
- قالب نمایندگی حذف شده است؛ ماژول‌های فعال هر نمایندگی مستقیماً در رابطه Agency-Module تنظیم می‌شوند.
- Platform Module یک قابلیت نرم‌افزاری است و با Organizational Unit (بخش سازمانی) متفاوت است.
- Company مالک نمایندگی‌هاست و به تمام ماژول‌های پلتفرم دسترسی مدیریتی در Scope شرکت خود دارد.
- نمایندگی فقط ماژول‌هایی را استفاده می‌کند که شرکت برای آن فعال کرده است.
- Authorization از RBAC به همراه Scope استفاده می‌کند: Permission + Scope + Membership + Module Availability.
- Scopeهای پایه: self, unit, agency, company, system؛ Scope نهایی همیشه با مالکیت داده و ساختار سازمانی محدود می‌شود.
- دسترسی مدیریت کاربران در نمایندگی، فقط کاربران همان نمایندگی را پوشش می‌دهد و هرگز به معنی مدیریت تمام کاربران سیستم نیست.
- تمام این محدودیت‌ها باید در Backend و در queryها، exports و عملیات مستقیم رکورد اعمال شوند.
