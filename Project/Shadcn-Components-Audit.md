# بررسی نصب کامپوننت‌های shadcn-vue

**تاریخ بررسی:** ۲۹ نوامبر ۲۰۲۶  
**مبنای بررسی:** فهرست محلی فایل‌ها و وابستگی‌هایی که در خروجی ارسالی ترمینال ارائه شد؛ مقایسه با فهرست رسمی Components در shadcn-vue.

## نتیجه

در خروجی محلی، ۵۸ پوشهٔ کامپوننت در مسیر `resources/js/components/ui` مشاهده شد. فهرست رسمی فعلی ۷۲ کامپوننت دارد. بنابراین بر اساس خروجی موجود، ۱۴ کامپوننت در پروژه دیده نمی‌شوند.

> این گزارش بر اساس فهرست فایل‌های ارسالی است، نه بررسی مستقیم working tree سیستم محلی. نصب نهایی و موفقیت build همهٔ کامپوننت‌ها هنوز در محیط محلی تأیید نشده است.

## کامپوننت‌های مشاهده‌شده در پروژه

۵۸ دستهٔ موجود در خروجی:
Accordion, Alert Dialog, Alert, Aspect Ratio, Avatar, Badge, Breadcrumb, Button Group, Button, Calendar, Card, Carousel, Chart, Checkbox, Collapsible, Combobox, Command, Context Menu, Dialog, Drawer, Dropdown Menu, Empty, Field, Form, Hover Card, Input Group, Input, Item, Kbd, Label, Menubar, Native Select, Navigation Menu, Number Field, Pagination, Popover, Progress, Radio Group, Range Calendar, Resizable, Scroll Area, Select, Separator, Sheet, Sidebar, Skeleton, Slider, Sonner, Spinner, Stepper, Switch, Table, Tabs, Tags Input, Textarea, Toggle Group, Toggle, Tooltip.

## کامپوننت‌های غایب در خروجی فعلی

- Attachment
- Bubble
- Code Block
- Data Table
- Date Picker
- Input OTP
- Marker
- Message
- Message Scroller
- Pin Input
- Questionnaire
- Toast
- Trace
- Typography

## نکات پیکربندی و سازگاری

### RTL

در `components.json` مقدار `rtl` برابر `false` است، در حالی که قالب اصلی برنامه با زبان فارسی و جهت RTL تنظیم شده است. این یک ناهماهنگی پیکربندی است و باید در مرحلهٔ اصلاح shadcn-vue به `rtl: true` تبدیل و کامپوننت‌ها با پشتیبانی RTL بررسی شوند.

### وابستگی‌های UI

خروجی وابستگی‌ها هم‌زمان این بسته‌ها را نشان می‌دهد:
- `reka-ui` و `radix-vue`
- `@lucide/vue` و `lucide-vue-next`

این وضعیت لزوماً خطا نیست، چون ممکن است کامپوننت‌های فعلی از نسخه‌ها یا APIهای متفاوت استفاده کنند؛ اما پیش از حذف هر بسته باید importهای واقعی بررسی شوند. حذف خودکار انجام نشود.

### Tailwind

پروژه از `tailwindcss 3.4.19` استفاده می‌کند. قبل از نصب دسته‌ای کامپوننت‌های رجیستری جدید باید سازگاری نسخهٔ خروجی CLI و کلاس‌های تولیدشده با Tailwind 3 بررسی شود. ارتقا به Tailwind 4 نباید ضمنی یا بدون برنامه انجام شود.

## روش پیشنهادی تکمیل

CLI رسمی shadcn-vue از گزینهٔ `add --all` پشتیبانی می‌کند. با این حال، در پروژهٔ فعلی نباید آن را بدون بررسی اجرا کرد، چون:
1. کد موجود قبلاً برای Tailwind 3 و تنظیمات فعلی اصلاح شده است.
2. برخی کامپوننت‌ها ممکن است بازنویسی یا overwrite شوند.
3. باید RTL و وابستگی‌های قدیمی/جدید با هم سازگار شوند.

ابتدا تغییرات محلی را در Git حفظ کن، سپس نسخهٔ CLI و سازگاری Tailwind را تعیین کن و کامپوننت‌های غایب را نصب کن. بعد از نصب، build و صفحهٔ اصلی باید آزمایش شوند.

## منابع

- فهرست رسمی کامپوننت‌ها: https://www.shadcn-vue.com/docs/components
- راهنمای CLI و گزینهٔ `add --all`: https://www.shadcn-vue.com/docs/cli
- پیکربندی `components.json`: https://www.shadcn-vue.com/docs/components-json

