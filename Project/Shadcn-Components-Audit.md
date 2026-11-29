# بررسی نصب کامپوننت‌های shadcn-vue

**تاریخ بررسی:** ۲۹ نوامبر ۲۰۲۶  
**مبنای بررسی:** فهرست محلی فایل‌ها و وابستگی‌های ارائه‌شده در خروجی ترمینال؛ مقایسه با فهرست رسمی shadcn-vue.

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

در `components.json` مقدار `rtl` برابر `false` است. برای رابط فارسی باید RTL بررسی و به‌صورت اصولی فعال شود؛ صرف تغییر این مقدار کافی نیست و لازم است CSS و کامپوننت‌های موجود نیز از نظر جهت بررسی شوند.

### وابستگی‌های UI

خروجی وابستگی‌ها هم‌زمان این بسته‌ها را نشان می‌دهد:
- `reka-ui` و `radix-vue`
- `@lucide/vue` و `lucide-vue-next`

پیش از حذف هر بسته باید importهای واقعی بررسی شوند. حذف خودکار انجام نشود.

### Tailwind

پروژه از `tailwindcss 3.4.19` استفاده می‌کند. قبل از نصب دسته‌ای کامپوننت‌های رجیستری جدید باید سازگاری نسخهٔ CLI و کلاس‌های تولیدشده با Tailwind 3 بررسی شود. ارتقا به Tailwind 4 نباید ضمنی یا بدون برنامه انجام شود.

## دستور تکمیل کامپوننت‌های غایب

CLI رسمی shadcn-vue گزینهٔ `add --all` دارد. برای جلوگیری از نصب مجدد/تغییر فایل‌های موجود، روش محدودتر این است که فقط موارد غایب اضافه شوند.

پس از commit یا backup تغییرات محلی، در ریشهٔ پروژه اجرا شود:

```bash
npx shadcn-vue@latest add attachment bubble code-block data-table date-picker input-otp marker message message-scroller pin-input questionnaire toast trace typography
```

این دستور باید در محیط توسعه پروژه اجرا شود؛ در صورت استفاده از Node روی میزبان، این با قانون Docker پروژه مغایرت دارد و راهکار نهایی باید اجرای CLI در کانتینر Node پروژه باشد. در حال حاضر از اینجا دسترسی مستقیم به working tree محلی ندارم و این دستور را روی دستگاه کاربر اجرا نکرده‌ام.

پس از نصب:
1. تغییرات فایل‌ها و `package.json` را با `git diff` بررسی کن.
2. اجرا کن: `npm run build` (یا دستور build موجود در `package.json`).
3. صفحهٔ برنامه را باز کن و Console/Network را بررسی کن.
4. نتیجه و هر خطای dependency را به این گزارش اضافه کن.

## منابع

- فهرست رسمی کامپوننت‌ها: https://shadcn-vue.com/docs/components
- راهنمای CLI و گزینهٔ `add --all`: https://shadcn-vue.com/docs/cli
- پیکربندی `components.json`: https://shadcn-vue.com/docs/components-json
