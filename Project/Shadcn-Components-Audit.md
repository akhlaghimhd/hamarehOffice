# بررسی نصب کامپوننت‌های shadcn-vue

**تاریخ بررسی:** ۲۹ نوامبر ۲۰۲۶  
**وضعیت:** ممیزی اولیه؛ نصب کامل و build محلی تأیید نشده است.

## نکتهٔ اصلاحی مهم

دستور نصب قبلی که از `shadcn-vue@latest` برای افزودن مواردی مانند `attachment` استفاده می‌کرد، برای پروژهٔ فعلی مناسب نیست. پروژه از Tailwind CSS 3.4.19 استفاده می‌کند و خطای CLI نشان داده که آیتم `attachment` فقط در رجیستری `new-york-v4` موجود است و نیاز به Tailwind v4 دارد.

**Tailwind پروژه را صرفاً برای رفع این خطا به v4 ارتقا ندهید و `components.json` را هم خالی نکنید.** این تغییر نیازمند برنامهٔ جداگانه و بررسی CSS، config و کامپوننت‌های فعلی است.

## خروجی فایل‌های محلی که بررسی شده بود

در خروجی ترمینال ارائه‌شده، ۵۸ پوشه در `resources/js/components/ui` مشاهده شد. این فهرست به‌تنهایی ثابت نمی‌کند که همهٔ ۵۸ مورد از کاتالوگ استاندارد shadcn-vue هستند یا هر کدام build می‌شوند.

فهرست آن خروجی:
Accordion, Alert Dialog, Alert, Aspect Ratio, Avatar, Badge, Breadcrumb, Button Group, Button, Calendar, Card, Carousel, Chart, Checkbox, Collapsible, Combobox, Command, Context Menu, Dialog, Drawer, Dropdown Menu, Empty, Field, Form, Hover Card, Input Group, Input, Item, Kbd, Label, Menubar, Native Select, Navigation Menu, Number Field, Pagination, Popover, Progress, Radio Group, Range Calendar, Resizable, Scroll Area, Select, Separator, Sheet, Sidebar, Skeleton, Slider, Sonner, Spinner, Stepper, Switch, Table, Tabs, Tags Input, Textarea, Toggle Group, Toggle, Tooltip.

## اصلاح ادعای فهرست «۱۴ کامپوننت غایب»

مواردی مانند Attachment, Bubble, Message, Message Scroller, Marker, Questionnaire و Trace نباید به‌صورت خودکار «کامپوننت‌های استاندارد shadcn-vue که فقط نصب نشده‌اند» تلقی شوند. بعضی از این نام‌ها متعلق به registryهای دیگر، AI UI، نسخهٔ v4 یا کامپوننت‌های سفارشی‌اند. فهرست قبلی ۱۴ مورد، فهرست قابل اتکایی برای اجرای یک دستور نصب دسته‌ای نیست و باید کنار گذاشته شود.

## سازگاری نسخه‌ها

- Tailwind نصب‌شده طبق خروجی قبلی: `3.4.19`.
- CLI/registry جدید ممکن است آیتم‌های `new-york-v4` را انتخاب کند؛ این آیتم‌ها برای Tailwind v4 هستند.
- برای ادامهٔ پروژهٔ Tailwind v3 باید از مستندات v3 و نسخهٔ سازگار CLI استفاده شود. مستندات رسمی v3، نسخهٔ `shadcn-vue@1.0.3` را برای پروژه‌های Tailwind v3 معرفی می‌کند.
- پروژه هم `reka-ui` و هم `radix-vue` را در خروجی وابستگی‌ها نشان داده بود. قبل از حذف یا مهاجرت هر کدام باید importها بررسی شوند.

## مسیر امن ادامه

1. از تغییرات فعلی working tree در Git commit یا backup تهیه شود.
2. با `npx shadcn-vue@1.0.3 --help` و مستندات نسخهٔ v3، سازگاری CLI در محیط پروژه بررسی شود.
3. فقط نام‌هایی از کاتالوگ رسمی v3 اضافه شوند که واقعاً در پروژه وجود ندارند؛ از نام‌های AI/registryهای دیگر به‌عنوان component پایه استفاده نشود.
4. پس از نصب، `git diff` و `npm run build` بررسی شود.
5. نصب و build هر کامپوننت در محیط محلی ثبت شود.

در این مرحله هیچ نصب یا تغییر کدی روی working tree محلی کاربر انجام نشده است.

## منابع

- مستندات CLI: https://v3.shadcn-vue.com/docs/cli
- مستندات components.json نسخهٔ v3: https://v3.shadcn-vue.com/docs/components-json
- راهنمای v3 و Tailwind: https://v3.shadcn-vue.com/docs/installation
- تغییرات رسمی و نسخهٔ Radix CLI: https://v3.shadcn-vue.com/docs/changelog

## نتیجهٔ اجرای CLI پس از اصلاح تنظیمات

**تاریخ:** ۲۹ نوامبر ۲۰۲۶

- فایل `components.json` محلی با پشتیبان `components.json.backup` اصلاح شد.
- اجرای `npx shadcn-vue@1.0.3 info` با موفقیت انجام شد و دیگر خطای `Invalid configuration` رخ نداد.
- CLI پروژهٔ Laravel، فعال بودن TypeScript، فایل Tailwind و مسیرهای alias را به‌درستی تشخیص داد.
- این نتیجه فقط اعتبار تنظیمات را تأیید می‌کند؛ هنوز نصب کامل کاتالوگ یا موفقیت build تأیید نشده است.
- Tailwind همچنان در مسیر نسخهٔ 3 نگه داشته می‌شود.
