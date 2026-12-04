# پالت و اصول رنگ — laraveldocs

> منبع اصلی: `public/css/docs.css` → `:root`  
> این فایل مرجع رنگ‌های بخش عمومی سایت است. قبل از اضافه‌کردن هر رنگ جدید، اول ببین از توکن‌های موجود قابل ساختن است یا نه.

---

## خلاصه‌ی یک‌خطی

- **یک رنگ برند:** آبی آسمانی (`--primary: #0ea5e9`)
- **بقیه‌ی رابط:** خاکستری‌های خنثی و نزدیک به هم
- **سبز/قرمز:** فقط برای وضعیت (موفق/خطا)، نه تزئین
- **پس‌زمینه‌های رنگی بزرگ و گرادیان‌های UI:** ممنوع
- **قانون کلی:** ۸۰٪ خنثی، ۱۵٪ سطوح و بوردرها، ۵٪ آبی برند

---

## ۱) توکن‌های اصلی رنگ

| توکن | Hex | RGB | نقش | نمونه استفاده |
|---|---|---|---|---|
| `--bg` | `#FFFFFF` | `255,255,255` | پس‌زمینه اصلی | بدنه، کارت، دکمه پیش‌فرض |
| `--fg` | `#09090B` | `9,9,11` | متن اصلی / آیکون اصلی | تیترها، لیبل دکمه، متن فعال |
| `--body-fg` | `#3F3F46` | `63,63,70` | متن پاراگراف | بدنه‌ی مستندات |
| `--muted-fg` | `#71717A` | `113,113,122` | متن ثانویه | تاریخ، متا، لینک فوتر، منوی غیرفعال |
| `--faint` | `#A1A1AA` | `161,161,170` | متن سطح سه / غیرفعال | Placeholder، آیکون کم‌اهمیت، متن disabled |
| `--muted` | `#F4F4F5` | `244,244,245` | سطح ملایم / هاور | هاور دکمه، چیپ، پس‌زمینه‌ی ملایم |
| `--border` | `#E4E4E7` | `228,228,231` | بوردر پیش‌فرض | کارت، ورودی، جداکننده‌ی اصلی |
| `--border-important` | `#27272A` | `39,39,42` | بوردر مهم / تأکیدی | کادر عکس، بنر کوکی |
| `--border-soft` | `#F4F4F5` | `244,244,245` | جداکننده‌ی خیلی ملایم | خطوط داخلی جدول |
| `--primary` | `#0EA5E9` | `14,165,233` | رنگ برند / Accent | بوردر فعال، نشانگر، Focus عمومی |
| `--primary-strong` | `#0284C7` | `2,132,199` | Accent تیره‌تر | متن لینک فعال TOC، متن دکمه Accent |
| `--primary-soft` | `#E0F2FE` | `224,242,254` | پس‌زمینه‌ی Accent ملایم | پلتفرم فعلی، هاور دکمه Accent |
| `--code-bg` | `#F6F6F7` | `246,246,247` | سطح کد | Pre / Code Block |

### توکن‌های غیررنگی مرتبط

```css
--radius: 8px;      /* کارت، باکس، بنر */
--header-h: 48px;
--sidebar-w: 280px;
--font-sans: 'Vazirmatn', 'Segoe UI', Tahoma, sans-serif;
--font-mono: 'Cascadia Code', 'JetBrains Mono', Consolas, 'Courier New', monospace;
```

**قاعده:** دکمه‌ها و چیپ‌ها `border-radius: 9999px` دارند؛ کارت‌ها و باکس‌ها `var(--radius)` (۸px). بین این دو، شعاع‌های عجیب (۱۲، ۱۵، ۲۰) فقط برای مدیا/ویدیو استفاده شود.

---

## ۲) رنگ‌های تکمیلی که در CSS استفاده می‌شوند

این‌ها توکن رسمی نیستند، ولی در کامپوننت‌ها دیده می‌شوند. اگر لازم شد، به‌جای هاردکد، یک توکن معنادار تعریف کن.

| Hex | RGB | نقش | محدوده |
|---|---|---|---|
| `#D4D4D8` | `212,212,216` | بوردر هاور / اسکرول‌بار | دکمه‌ها، Blockquote، اسکرول‌بار |
| `#FAFAFA` | `250,250,250` | سطح ملایم | Blockquote، فوتر جستجو، برخی جدول‌ها |
| `#FBFBFC` | `251,251,252` | سطح کد | Pre / Code Block |
| `#18181B` | `24,24,27` | متن کد / مشکی نرم | Code Block |
| `#BAE6FD` | `186,230,253` | پس‌زمینه‌ی Selection | انتخاب متن |
| `#0C4A6E` | `12,74,110` | متن Selection | انتخاب متن |
| `#2B2D35` | `43,45,53` | بوردر بنر تیره | Promo Banner |
| `#18191D` | `24,25,29` | پس‌زمینه‌ی بنر تیره | Promo Banner |
| `#3F424E` | `63,66,78` | بوردر هاور بنر تیره | Promo Banner |
| `#000000` → `#151718` | — | گرادیان نشان برند | فقط برند مارک |
| `#DC2626` | `220,38,38` | خطا | فرم گزارش، پیام خطا |
| `#16A34A` | `22,163,74` | موفق | پیام موفقیت |
| `#15803D` | `21,128,61` | موفق تیره / کپی شد | دکمه کپی کد |
| `#FF3131` → `#E11D48` → `#BE123C` | — | گرادیان دکمه پخش ویدیو | فقط مدیا |
| `#0D0D11` | `13,13,17` | پس‌زمینه‌ی پلیر ویدیو | فقط مدیا |

**قانون:** رنگ‌های تیره/گرادیانی بالا فقط برای مدیا و بنر تبلیغاتی هستند. آن‌ها را به دکمه، کارت، فرم یا متن عمومی وارد نکن.

---

## ۳) کنتراست‌ها (WCAG)

نسبت‌های محاسبه‌شده برای تصمیم‌گیری سریع:

| ترکیب | نسبت | وضعیت |
|---|---:|---|
| `--fg` روی `--bg` | **19.90:1** | AAA |
| `--body-fg` روی `--bg` | **10.44:1** | AAA |
| `--muted-fg` روی `--bg` | **4.83:1** | AA (متن معمولی) |
| `--muted-fg` روی `--muted` | **4.40:1** | مرزی؛ برای متن ثانویه‌ی کم‌اهمیت |
| `--faint` روی `--bg` | **2.56:1** | ❌ برای متن بدنه نه؛ فقط disabled/تزئینی |
| `--primary` روی `--bg` | **2.77:1** | ❌ برای متن نه؛ فقط بوردر/نشانگر |
| `--primary-strong` روی `--bg` | **4.10:1** | زیر AA؛ فقط متن بزرگ (≥18.66px bold / 24px) یا آیکون |
| سفید روی `--primary` | **2.77:1** | ❌ متن سفید کوچک روی آبی روشن نگذار |
| سفید روی `--primary-strong` | **4.10:1** | فقط متن بزرگ/بولد |
| `--primary-strong` روی `--primary-soft` | **3.57:1** | فقط متن بزرگ/آیکون؛ برای متن معمولی `--fg` |
| `--fg` روی `--primary-soft` | **17.34:1** | AAA |
| `--body-fg` روی `--muted` | **9.50:1** | AAA |
| `--border` روی `--bg` | **1.27:1** | جداکننده‌ی تزئینی؛ برای مرز کنترل‌های حساس، تیره‌تر لازم است |
| `#DC2626` روی `--bg` | **4.83:1** | AA |
| `#16A34A` روی `--bg` | **3.30:1** | ❌ متن کوچک نه؛ از `#15803D` (5.02:1) استفاده کن |
| `#BAE6FD` / `#0C4A6E` (Selection) | **7.13:1** | AAA |
| `#FAFAFA` روی `#18191D` (Promo) | **16.83:1** | AAA |

> اگر برای متن معمولی به آبی نیاز داری، `#0369A1` (کنتراست **5.93:1** روی سفید) گزینه‌ی امن‌تری از `--primary-strong` است. آن را به‌عنوان یک توکن جدید مثل `--primary-text` تعریف کن، نه هاردکد.

---

## ۴) اصول استفاده (تا شبیه «مهد کودک» نشه)

### الف) نسبت رنگ‌ها
- **۸۰٪ خنثی:** سفید، خاکستری‌های `muted` و `border`
- **۱۵٪ سطوح:** `--muted`، `--primary-soft`، `#FAFAFA`
- **۵٪ برند:** آبی فقط برای اکشن اصلی، حالت فعال، فوکوس و یک CTA

اگر در یک صفحه بیش از **دو رنگ غیرخنثی** دیدی، احتمالاً زیادی است.

### ب) سلسله‌مراتب متن
- تیتر و متن اصلی: `--fg`
- پاراگراف: `--body-fg`
- متا/تاریخ/لیبل ثانویه: `--muted-fg`
- Placeholder/disabled: `--faint`
- **هرگز** `--faint` را برای پاراگراف یا لینک اصلی استفاده نکن.

### ج) بوردر و شعاع
- بوردر پیش‌فرض: `1px solid var(--border)`
- بوردر مهم/تأکیدی: `1px solid var(--border-important)` برای کادر عکس و بنر کوکی؛ نه برای همه‌ی کارت‌ها
- هاور: `#D4D4D8`
- جداکننده‌ی خیلی ملایم: `var(--border-soft)`
- فوکوس: `2px` با رنگ `var(--fg)` برای دکمه‌ها؛ برای لینک‌های عمومی `var(--primary)` (در صورت نیاز یکسان‌سازی شود)
- شعاع: کارت `8px`، دکمه/چیپ `9999px`، مدیا `12px`
- از شعاع‌های ۱۲/۱۵/۲۰ برای کارت‌های معمولی استفاده نکن.

### د) دکمه‌ها
1. **دکمه پیش‌فرض**
   - پس‌زمینه: `--bg`
   - بوردر: `--border`
   - متن: `--fg`
   - هاور: `--muted` + بوردر `#D4D4D8`
2. **دکمه Accent (Outline)**
   - بوردر: `--primary`
   - متن: `--primary-strong`
   - هاور: `--primary-soft` + بوردر `--primary-strong`
   - این الگو برای «پذیرفتن» بنر کوکی و CTAهای ثانویه مناسب است.
3. **دکمه Filled**
   - فقط برای CTA اصلی صفحه (مثلاً «خرید»)
   - پس‌زمینه `--primary-strong`، متن سفید **بولد/بزرگ**
   - برای متن کوچک سفید روی آبی روشن ممنوع (کنتراست 2.77).
4. **بنر کوکی**
   - پس‌زمینه `--bg`، بوردر `--border-important`
   - دکمه «پذیرفتن»: Outline آبی (`--primary` + `--primary-strong`)
   - دکمه «فقط ضروری‌ها»: دکمه‌ی پیش‌فرض (`--border` + `--fg`)

### ه) رنگ‌های وضعیت
- خطا: `#DC2626`
- موفق: `#15803D` برای متن؛ `#16A34A` فقط آیکون/پس‌زمینه‌ی بزرگ
- این رنگ‌ها را برای تزئین، آیکون‌های عمومی یا گرادیان استفاده نکن.

### و) مدیا و بنر
- گرادیان قرمز پلیر ویدیو و پس‌زمینه‌ی تیره فقط مخصوص مدیاست.
- بنر تبلیغاتی تیره‌ی خودش را دارد؛ آن را به کارت‌های مستندات منتقل نکن.

### ز) تایپوگرافی
- فونت: Vazirmatn
- وزن‌ها: 400 (بدنه)، 500 (دکمه/لیبل)، 600 (تیتر)
- فاصله‌ی خط بدنه: 1.9
- از ALL CAPS، letter-spacing زیاد و متن رنگ‌ارنگ پرهیز کن.

### ح) قانون افزودن رنگ جدید
1. آیا از توکن‌های موجود قابل ساخت است؟ (روشن/تیره/شفاف)
2. حداقل در **دو کامپوننت** استفاده می‌شود؟
3. کنتراست لازم را دارد؟
4. اسم معنادار بده (`--danger`, `--surface-raised`)، نه اسم ظاهری (`--red2`).
5. آن را در `:root` تعریف کن، نه inline.

---

## ۵) نسخه‌ی قابل کپی توکن‌ها

```css
:root {
    --bg: #ffffff;
    --fg: #09090b;
    --muted: #f4f4f5;
    --muted-fg: #71717a;
    --body-fg: #3f3f46;
    --faint: #a1a1aa;
    --border: #e4e4e7;
    --border-important: #27272a;
    --border-soft: #f4f4f5;
    --primary: #0ea5e9;
    --primary-strong: #0284c7;
    --primary-soft: #e0f2fe;
    --code-bg: #f6f6f7;
    --radius: 8px;
}
```

---

## ۶) چک‌لیست «مهد کودک نشه»

- [ ] در صفحه بیش از یک رنگ Accent غیرخنثی ندارم.
- [ ] برای کارت‌ها پس‌زمینه‌ی رنگی و گرادیان نگذاشتم.
- [ ] از قرمز/سبز فقط برای وضعیت استفاده کردم.
- [ ] متن اصلی `--fg` است، نه `--primary` یا `--faint`.
- [ ] دکمه‌ها یا Outline هستند یا Filled؛ نه چند سبک مختلف در یک صفحه.
- [ ] شعاع‌ها یکدست‌اند (۸ برای کارت، Pill برای دکمه).
- [ ] کنتراست متن روی پس‌زمینه حداقل 4.5:1 است.
- [ ] فوکوس کیبورد قابل دیدن است.
- [ ] برای کادرهای مهم (بنر کوکی، کادر عکس) از `--border-important` استفاده کردم، نه `--border` معمولی.
- [ ] رنگ جدید را به‌جای هاردکد، به توکن تبدیل کردم.
- [ ] تمام buttun ها باید  شبیه این باشه 


button stule allwhere : 

    --bg: #ffffff;
    --fg: #09090b;
    --muted: #f4f4f5;
    --muted-fg: #71717a;
    --body-fg: #3f3f46;
    --faint: #a1a1aa;
    --border: #e4e4e7;
    --border-important: #27272a;
    --border-soft: #f4f4f5;
    --primary: #0ea5e9;
    --primary-strong: #0284c7;
    --primary-soft: #e0f2fe;
    --code-bg: #f6f6f7;
    --header-h: 48px;
    --sidebar-w: 280px;
    --radius: 8px;
    --font-sans: 'Vazirmatn', 'Segoe UI', Tahoma, sans-serif;
    --font-mono: 'Cascadia Code', 'JetBrains Mono', Consolas, 'Courier New', monospace;
    -webkit-font-smoothing: antialiased;
    box-sizing: border-box;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: 32px;
    padding: 0 14px 0 12px;
    border: 1px solid var(--border);
    border-radius: 9999px;
    font-family: var(--font-sans);
    font-size: 12.5px;
    font-weight: 500;
    line-height: 1;
    white-space: nowrap;
    text-decoration: none;
    flex-shrink: 0;
    cursor: pointer;
    transition: background-color 0.15s, border-color 0.15s, color 0.15s;
    background: var(--bg);
    border-color: var(--border);
    color: var(--fg);



    on hover : 
        --bg: #ffffff;
    --fg: #09090b;
    --muted: #f4f4f5;
    --muted-fg: #71717a;
    --body-fg: #3f3f46;
    --faint: #a1a1aa;
    --border: #e4e4e7;
    --border-important: #27272a;
    --border-soft: #f4f4f5;
    --primary: #0ea5e9;
    --primary-strong: #0284c7;
    --primary-soft: #e0f2fe;
    --code-bg: #f6f6f7;
    --header-h: 48px;
    --sidebar-w: 280px;
    --radius: 8px;
    --font-sans: 'Vazirmatn', 'Segoe UI', Tahoma, sans-serif;
    --font-mono: 'Cascadia Code', 'JetBrains Mono', Consolas, 'Courier New', monospace;
    -webkit-font-smoothing: antialiased;
    box-sizing: border-box;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: 32px;
    padding: 0 14px 0 12px;
    border: 1px solid var(--border);
    border-radius: 9999px;
    font-family: var(--font-sans);
    font-size: 12.5px;
    font-weight: 500;
    line-height: 1;
    white-space: nowrap;
    flex-shrink: 0;
    cursor: pointer;
    transition: background-color 0.15s, border-color 0.15s, color 0.15s;
    text-decoration: none;
    border-color: #d4d4d8;
    background: var(--muted);
    color: var(--fg);
