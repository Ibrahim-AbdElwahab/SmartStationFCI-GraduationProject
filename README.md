# ⚡ Smart Station — محطات الطاقة الذكية

> Graduation project — Faculty of Computers & Information (FCI)
> منصة ذكية لاكتشاف وحجز محطات شحن السيارات الكهربائية (EV) ومحطات الغاز الطبيعي (CNG) في **الزقازيق – الشرقية**،
> مع تحليل GIS (AHP) لاقتراح أفضل مواقع لإنشاء محطات جديدة للمستثمرين.

[![tests](https://github.com/Ibrahim-AbdElwahab/SmartStationFCI-GraduationProject/actions/workflows/tests.yml/badge.svg)](https://github.com/Ibrahim-AbdElwahab/SmartStationFCI-GraduationProject/actions)

## 🎯 المشكلة والحل

| المشكلة | حل Smart Station |
|---|---|
| السائق لا يعرف أقرب محطة متاحة ولا حجم الزحام فيها | بحث مكاني (PostGIS) بالمسافة والنوع والموصل + حالة الطابور اللحظية |
| طوابير طويلة على محطات الغاز والشحن | **تذكرة طابور إلكترونية** (Electronic Queue Token) مع تقدير زمن الانتظار حسب عدد التذاكر والوحدات المتاحة |
| المستثمر لا يعرف أين يبني محطة جديدة | مواقع مرشحة مرتبة بتحليل **AHP** (درجة ملاءمة الأرض + الإشعاع الشمسي → درجة نهائية من 5) |
| لا توجد جهة تضمن صحة بيانات المحطات | توثيق المحطات بواسطة مدير النظام + تقييمات وشكاوى مع ردود المشغّلين |

## 👥 الأدوار (RBAC)

| الدور | الصلاحيات |
|---|---|
| **Driver** (سائق) | بحث المحطات، أخذ/إلغاء تذكرة طابور، تقييم وشكاوى |
| **Station_Operator** (مشغّل) | تسجيل محطات ووحدات وخدمات، تحديث الطابور، متابعة الحجوزات (check-in)، الرد على الشكاوى |
| **Investor** (مستثمر) | المواقع المرشحة وتحليلات السوق |
| **System_Admin** (مدير) | توثيق المحطات، إدارة المستخدمين، استيراد بيانات GIS، متابعة كل الحجوزات |

## 🧱 التقنيات

Laravel 12 (PHP 8.2+) · Laravel Sanctum (Bearer tokens) · PostgreSQL 16 + **PostGIS** · Vue 3 + Tailwind + Leaflet (واجهة عربية RTL) · PHPUnit · Docker · GitHub Actions

```
┌────────────┐   HTTPS/JSON    ┌──────────────────────┐    SQL/PostGIS    ┌──────────────┐
│ Vue 3 SPA  │ ──────────────► │ Laravel 12 REST API  │ ────────────────► │ PostgreSQL + │
│ (/app)     │ ◄────────────── │ /api/v1 + Sanctum    │ ◄──────────────── │   PostGIS    │
└────────────┘                 └──────────┬───────────┘                   └──────────────┘
                                          │ schedule:run (every minute)
                                          ▼
                                bookings:expire  →  expires unused queue tokens
```

مخطط قاعدة البيانات: [`docs/ERD.md`](docs/ERD.md) · المعمارية: [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) · الـ API: [`docs/API.md`](docs/API.md) · الـ GIS: [`docs/GIS_METHODOLOGY.md`](docs/GIS_METHODOLOGY.md) · النشر: [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) · الاختبارات: [`docs/TESTING_REPORT.md`](docs/TESTING_REPORT.md)

## 🚀 التشغيل السريع (Docker — أمر واحد)

```bash
git clone https://github.com/Ibrahim-AbdElwahab/SmartStationFCI-GraduationProject.git
cd SmartStationFCI-GraduationProject

# عرض/ديمو (debug + أزرار الدخول السريع):
docker compose -f docker-compose.yml -f docker-compose.demo.yml up --build

# تشغيل عادي (debug مغلق + demo مغلق):
docker compose up --build
```

افتح <http://localhost:8000/app> — قاعدة البيانات (PostGIS) والـ migrations وبيانات الديمو تُجهَّز تلقائيًا.

## 🛠️ التشغيل المحلي (بدون Docker)

المتطلبات: PHP ≥ 8.2 (امتداد `pdo_pgsql`) · Composer · PostgreSQL مع **PostGIS** · Node (اختياري).

```bash
composer install
cp .env.example .env
php artisan key:generate

# أنشئ قاعدة البيانات وفعّل PostGIS (مرة واحدة)
createdb smartstation && psql smartstation -c "CREATE EXTENSION IF NOT EXISTS postgis;"
# عدّل DB_* في .env ثم:
php artisan migrate --seed

php artisan serve                 # http://127.0.0.1:8000/app
php artisan schedule:work         # (نافذة ثانية) تنفيذ bookings:expire كل دقيقة
```

### حسابات الديمو (عند `DEMO_MODE=true` فقط)

| الدور | البريد | كلمة المرور |
|---|---|---|
| System_Admin | admin@smartstation.eg | password123 |
| Station_Operator | operator@smartstation.eg | password123 |
| Driver | driver@smartstation.eg | password123 |
| Investor | investor@smartstation.eg | password123 |

في وضع الديمو تظهر أزرار تبديل الدور في أسفل الواجهة وصفحة اختبار الـ API على `/demo`.
**على السيرفر الحقيقي:** `DEMO_MODE=false` و`APP_DEBUG=false`، وغيّر/احذف حسابات الـ seeder، وحدّد `CORS_ALLOWED_ORIGINS`.

## 🗺️ استيراد بيانات GIS

```bash
php artisan gis:import-candidates                       # 11 موقعًا مرشحًا للزقازيق (AHP) + الترتيب
php artisan gis:import stations database/data/stations.geojson   # محطات قائمة + وحدات + خدمات + طابور
php artisan bookings:expire                             # إنهاء التذاكر المنتهية يدويًا
php artisan gis:ahp                                     # أوزان AHP + نسبة الاتساق CR + تحليل الحساسية
```

الأوامر **idempotent** (تشغيلها مرتين لا يكرر البيانات).

## 🧪 الاختبارات

```bash
createdb smartstation_test && psql smartstation_test -c "CREATE EXTENSION IF NOT EXISTS postgis;"
php artisan test
```

> ⚠️ الاختبارات تستخدم `RefreshDatabase` وتمسح قاعدة `smartstation_test` — لا تشغّلها على قاعدة بياناتك الحقيقية.

تغطي: دورة العمل الكاملة للأدوار الأربعة، قواعد التذاكر (طابور ممتلئ، تذكرة مكررة، توثيق المحطة، تقدير الانتظار، انتهاء الصلاحية)،
الأمان (صلاحيات، حسابات موقوفة، إخفاء المحطات غير الموثقة، SQL wildcards، demo-login)، البحث المكاني والإحداثيات الخاطئة،
استيراد GIS، حاسبة AHP، المسافات (Haversine)، وتصنيف الطابور. النتائج الفعلية في [`docs/TESTING_REPORT.md`](docs/TESTING_REPORT.md).

## 🔐 ملاحظات أمنية

- المحطات غير الموثقة (Pending/Rejected) لا تظهر في أي endpoint عام.
- Rate limiting على `login` (10/د) و`register` (5/د).
- التوكنات تنتهي بعد `SANCTUM_TOKEN_EXPIRATION` دقيقة (افتراضي 7 أيام).
- كل مدخلات SQL المكانية عبر bindings، والحجز داخل transaction مع `lockForUpdate`.
- التسجيل العام يسمح فقط بدوري Driver وStation_Operator؛ باقي الأدوار بيد المدير.
- المشغّل لا يستطيع تعديل محطة أو وحدة أو حجز لا يملكها.

## 📂 هيكل المشروع

```
app/Http/Controllers/Api/V1   Auth · Station · StationOperation · Booking · Feedback · GisSite · Investor
app/Services/QueueService.php  تقدير زمن الانتظار وفئة الطابور
app/Support/Geo.php            Haversine
app/Support/Ahp.php            أوزان AHP + CR + حساسية
app/Console/Commands           gis:import · gis:import-candidates · gis:ahp · bookings:expire
database/migrations · seeders · data/*.geojson
resources/views/app.blade.php  الواجهة (Vue 3) — المكتبات محلية في public/vendor
tests/                         Feature + Unit
docs/                          ERD · API · GIS methodology
```

## 👨‍🎓 الفريق

<!-- TODO: أضيفوا أسماء أعضاء الفريق + المشرف + السنة الدراسية -->
| الاسم | الدور |
|---|---|
| … | … |

**المشرف:** …
