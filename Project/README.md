# Project – فضای کاری اجرایی hamarehOffice

این پوشه مخصوص **اجرا، هماهنگی و پیشرفت عملی پروژه** است.

---

## نام و هویت محصول

- **نام فارسی محصول:** هماره‌یار
- **شرکت مالک و توسعه‌دهنده:** هماره
- **معرفی کوتاه:** سامانه یکپارچه مدیریت و عملیات سازمانی
- در رابط کاربری از «هماره‌یار» به‌عنوان نام محصول استفاده می‌شود؛ «هماره» نام شرکت است.
- نام فنی مخزن و پروژه می‌تواند hamarehOffice باقی بماند.

## خلاصه قوانین و تصمیم‌های قفل‌شده (برای مرجع سریع)

### تکنولوژی نهایی
- **Backend:** Laravel 11
- **Frontend:** Inertia.js + Vue 3 + TypeScript + Tailwind CSS + **shadcn-vue**
- **Database:** MySQL (Single Database + `agency_id`)
- **Primary Key:** UUID
- **معماری:** Modular Monolith
- **نسخه موبایل:** Mobile-First + حس اپلیکیشن
- **محیط اجرا:** **Docker با کانتینرهای Linux** (اجباری – ترجیحاً Laravel Sail)

### اصول مهم
- تمام کارها از طریق **گیت** پیش می‌رود.
- من فایل‌ها را آماده و در مخزن commit می‌کنم.
- تو با دستورهایی که می‌دهم پروژه را روی لوکال دریافت و اجرا می‌کنی.
- بازخورد می‌دهی و با هم جلو می‌رویم.
- هیچ تغییر بزرگی بدون ثبت در اسناد و گیت انجام نمی‌شود.
- **کل پروژه باید داخل Docker (Linux Containers) اجرا شود.** اجرای مستقیم روی ویندوز یا هاست بدون Docker مجاز نیست.

### اسناد اصلی مرجع
| سند | مسیر |
|------|------|
| معرفی پروژه و اولویت‌ها | `Documents/01-Project-Introduction.md` |
| کاربران و دسترسی‌ها | `Documents/02-Module-Users-Access.md` |
| کاتالوگ مجوزها | `Documents/03-Permissions-Catalog.md` |
| تسک و گردش‌کار | `Documents/04-Module-Tasks-Workflow.md` |
| استخر تسک‌های سیستمی | `Documents/05-System-Tasks-Pool.md` |
| محصولات، تولید، انبار، سفارشات | `Documents/06-*.md` |
| مالی | `Documents/07-Module-Finance.md` |
| نمایندگی‌ها | `Documents/08-Module-Agencies.md` |
| بازاریابی | `Documents/09-Module-Marketing.md` |
| مدیریت اسناد | `Documents/10-Module-Documents.md` |
| قوانین دیتابیس | `Documents/11-Database-and-Data-Rules.md` |
| قوانین کدنویسی و معماری | `Documents/12-Coding-and-Architecture-Rules.md` |
| **تکنولوژی و قوانین پیاده‌سازی** | `Documents/13-Technology-Stack-and-Architecture.md` |
| **گزارش پیشرفت محیط توسعه** | `Project/Development-Progress.md` |
| **ممیزی نصب کامپوننت‌های shadcn-vue** | `Project/Shadcn-Components-Audit.md` |
| **فارسی‌سازی، RTL و تاریخ شمسی** | `Project/Persian-Localization-and-Jalali.md` |

---

## نحوه همکاری (اجباری)

1. من تغییرات را در گیت آماده و commit می‌کنم.
2. به تو دستور مناسب `git pull` (یا clone) می‌دهم.
3. تو پروژه را روی لوکال (از طریق Docker) اجرا می‌کنی و بازخورد می‌دهی.
4. بر اساس بازخورد ادامه می‌دهیم.

**همیشه با گیت پیش می‌رویم.**

---

## وضعیت فعلی پروژه

- تمام اسناد معماری ماژول‌ها نوشته شده.
- استک تکنولوژی قفل شده (شامل Docker).
- Setup اولیه Laravel + Inertia + Vue + shadcn-vue در محیط محلی راه‌اندازی شده و صفحه اصلی نمایش داده می‌شود.
- جزئیات رفع مشکلات راه‌اندازی و کارهای باقی‌مانده در `Project/Development-Progress.md` ثبت شده است.
- ممیزی اولیه کامپوننت‌های shadcn-vue در `Project/Shadcn-Components-Audit.md` ثبت شده؛ نصب همهٔ کامپوننت‌ها هنوز تکمیل/تأیید نشده است.
- زیرساخت اولیه فارسی‌سازی و RTL و قالب‌بندی تاریخ شمسی در شاخه کاری `feature/persian-rtl-jalali` ثبت شده است؛ تقویم انتخاب تاریخ شمسی هنوز نیازمند پیاده‌سازی و تست دوطرفه است.
- شروع پیاده‌سازی ماژول کاربران و دسترسی‌ها در همین شاخه انجام شده است: مدل‌های UUID کاربر/نقش/مجوز، Migrationهای پایه، ورود امن مبتنی بر Session و قالب اولیه داشبورد. وضعیت اجرا و گام بعدی در `Project/Development-Progress.md` ثبت شده است.

---

برای شروع کار اجرایی، از اینجا جلو می‌رویم.
