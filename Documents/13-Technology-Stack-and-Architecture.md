# سند معماری تکنولوژی و قوانین پیاده‌سازی

**نسخه:** ۱.۰  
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

> این ترکیب به عنوان **استک رسمی** پروژه hamarehOffice قفل شده است و تغییر آن نیاز به تصمیم رسمی دارد.

---

## ۲. معماری کلی سیستم

- **سبک معماری:** Modular Monolith
- ارتباط بین ماژول‌ها از طریق Service / Event / Interface انجام می‌شود.
- سیستم Multi-tenancy منطقی بر اساس `agency_id` (Single Database).
- تسک‌های سیستمی بر اساس معماری **Event-Driven** با لایه Rule Engine سبک پیاده‌سازی می‌شوند.
- Frontend به صورت SPA-like از طریق Inertia کار می‌کند (بدون رفرش کامل صفحه).

---

## ۳. قوانین Backend (Laravel)

### ۳.۱ ساختار پوشه‌ها
- ماژول‌ها به صورت Feature/Module جدا شوند (مثال: `app/Modules/Users`, `app/Modules/Sales`, ...).
- هر ماژول می‌تواند شامل: Models, Actions, Events, Listeners, Policies, Requests باشد.
- از Action classes به جای Controllerهای چاق استفاده شود.

### ۳.۲ قوانین کدنویسی
- تمام منطق کسب‌وکار در لایه Application/Domain باشد، نه در Controller.
- Validation از طریق Form Request انجام شود.
- Permissionها همیشه در Backend چک شوند (Policy یا Middleware).
- Soft Delete در تمام مدل‌های اصلی اجباری است.
- تمام مدل‌های عملیاتی باید `agency_id` داشته باشند (nullable برای داده‌های مرکزی).
- از UUID به عنوان Primary Key استفاده شود.
- تغییرات موجودی فقط از طریق `stock_movements` مجاز است.

### ۳.۳ Event و تسک سیستمی
- رویدادهای مهم سیستم (OrderCreated, ProformaIssued و ...) باید Event داشته باشند.
- تسک‌های سیستمی فقط از طریق Event + Rule ایجاد شوند.
- ایجاد تسک باید Idempotent باشد.

### ۳.۴ API و پاسخ‌ها
- در صورت نیاز به API جدا، ساختار استاندارد Success/Error رعایت شود.
- Pagination، Filtering و Sorting یکپارچه باشد.

---

## ۴. قوانین Frontend (Inertia + Vue 3 + Tailwind + shadcn-vue)

### ۴.۱ اصول کلی
- تمام صفحات از طریق Inertia رندر شوند.
- از Composition API و `<script setup>` استفاده شود.
- TypeScript به شدت توصیه می‌شود.
- کامپوننت‌های UI از **shadcn-vue** کپی و سفارشی شوند (مالکیت کامل کد).

### ۴.۲ ساختار پیشنهادی
```
resources/js/
├── Components/          # کامپوننت‌های عمومی و shadcn
├── Layouts/             # Layoutهای اصلی (App, Auth, Mobile)
├── Pages/               # صفحات Inertia (به تفکیک ماژول)
├── Composables/         # منطق قابل استفاده مجدد
├── Types/               # تایپ‌های TypeScript
└── lib/                 # utilityها
```

### ۴.۳ قوانین UI و UX
- طراحی **Mobile-First** باشد.
- نسخه موبایل باید حس اپلیکیشن بدهد (Bottom Navigation، صفحات تمام‌صفحه، ترنزیشن نرم).
- از PWA در صورت امکان پشتیبانی شود.
- دسترسی‌ها (Permission) هم در Frontend برای UX چک شوند، اما منبع حقیقت Backend است.
- از Hard-code کردن متن‌ها و وضعیت‌ها خودداری شود (آمادگی چندزبانه).

### ۴.۴ shadcn-vue
- کامپوننت‌ها کپی می‌شوند و در پروژه نگهداری می‌شوند.
- تغییر ظاهر و رفتار کامپوننت‌ها آزاد است.
- از نسخه‌های به‌روز shadcn-vue استفاده شود.

---

## ۵. قوانین Database (خلاصه + ارجاع)

جزئیات کامل در سند `11-Database-and-Data-Rules.md` آمده است. خلاصه قوانین کلیدی:

- Primary Key: **UUID**
- Soft Delete اجباری
- `agency_id` برای ایزوله‌سازی داده‌ها
- Audit Log برای موجودیت‌های حساس
- هیچ به‌روزرسانی مستقیمی روی مقدار موجودی مجاز نیست
- نام‌گذاری جداول و فیلدها: snake_case

---

## ۶. قوانین مشترک پیاده‌سازی

1. قبل از شروع هر ماژول، سند معماری مربوط به آن ماژول مطالعه شود.
2. مجوزهای جدید باید به `03-Permissions-Catalog.md` اضافه شوند.
3. تسک‌های سیستمی جدید باید به `05-System-Tasks-Pool.md` اضافه شوند.
4. کد باید خوانا، قابل نگهداری و مطابق با استانداردهای لاراول و Vue باشد.
5. تست برای منطق‌های حیاتی (موجودی، سفارش، دسترسی، مالی) نوشته شود.
6. از Hard-code کردن شناسه‌ها، وضعیت‌ها و مجوزها خودداری شود.

---

## ۷. تصمیم‌های قفل‌شده

| موضوع                        | تصمیم نهایی                                      |
|-----------------------------|--------------------------------------------------|
| استک Frontend               | Inertia + Vue 3 + Tailwind + **shadcn-vue**     |
| استک Backend                | Laravel 11                                       |
| دیتابیس                     | MySQL + Single Database + agency_id              |
| Primary Key                 | UUID                                             |
| معماری                      | Modular Monolith                                 |
| نسخه موبایل                 | Mobile-First + حس اپلیکیشن                       |

---

**این سند مرجع اصلی تکنولوژی و قوانین پیاده‌سازی پروژه است.**

هرگونه تغییر در استک یا قوانین معماری باید با توافق ثبت شود.
