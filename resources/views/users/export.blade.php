<!doctype html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="utf-8">
  <title>گزارش کاربران هماره‌یار</title>
  <style>
    @font-face { font-family: Vazirmatn; src: url('{{ public_path('build/assets/Vazirmatn-UI-FD-Regular.woff2') }}'); }
    body { font-family: Tahoma, sans-serif; color: #172033; margin: 24px; }
    header { display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; }
    h1 { font-size:20px; margin:0; } p { font-size:11px; color:#64748b; }
    table { border-collapse:collapse; width:100%; font-size:11px; }
    th,td { border:1px solid #dbe1ea; padding:8px; text-align:right; }
    th { background:#f3f0fa; }
    .actions { margin-bottom:16px; }
    button { border:0; border-radius:8px; background:#6d28d9; color:white; padding:9px 16px; font:inherit; cursor:pointer; }
    @media print { body { margin:0; } .actions { display:none; } thead { display:table-header-group; } tr { page-break-inside:avoid; } }
  </style>
</head>
<body>
  <div class="actions"><button onclick="window.print()">چاپ / ذخیره به‌صورت PDF</button></div>
  <header><div><h1>فهرست کاربران هماره‌یار</h1><p>گزارش تهیه‌شده در {{ $printedAt }}</p></div><strong>تعداد: {{ number_format($users->count()) }}</strong></header>
  <table>
    <thead><tr><th>نام</th><th>ایمیل</th><th>کد پرسنلی</th><th>موبایل</th><th>محدوده</th><th>نقش‌ها</th><th>وضعیت</th></tr></thead>
    <tbody>
      @forelse($users as $user)
        <tr>
          <td>{{ trim($user->name.' '.($user->last_name ?? '')) }}</td>
          <td dir="ltr">{{ $user->email }}</td>
          <td dir="ltr">{{ $user->employee_code }}</td>
          <td dir="ltr">{{ $user->phone }}</td>
          <td>{{ $user->agency_id ? 'نمایندگی' : 'شرکت' }}</td>
          <td>{{ $user->roles->pluck('name')->implode('، ') }}</td>
          <td>{{ $user->status === 'active' ? 'فعال' : 'غیرفعال' }}</td>
        </tr>
      @empty
        <tr><td colspan="7">کاربری برای نمایش وجود ندارد.</td></tr>
      @endforelse
    </tbody>
  </table>
  <script>window.addEventListener('load', () => window.print());</script>
</body>
</html>
