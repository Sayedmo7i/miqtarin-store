# MUQTARIN Store (مقترن ستور)

منصة تجارة إلكترونية متعددة المتاجر والتجار لمصر والسعودية والمنتجات الرقمية.

---

## 📁 هيكلية المشروع (Project Structure)

```
miqtarin-store/
├── backend/                  # مشروع Laravel الكامل (لوحة التحكم + متجر الويب + واجهات API)
│   ├── app/                  # النماذج والمتحكمات والخدمات (Controllers, Models, Services, APIs)
│   ├── routes/               # مسارات الويب و API
│   ├── resources/            # واجهات Blade وملفات الترجمة AR/EN
│   ├── public/               # الملفات العامة (هوية مقترن، صور الأقسام، CSS/JS)
│   └── .env.example          # قالب إعدادات البيئة للإنتاج
│
├── mobile-apps/              # تطبيقات الهواتف الذكية (Flutter)
│   ├── customer/             # تطبيق العملاء (Flutter Customer App)
│   ├── seller/               # تطبيق التجار / البائعين (Flutter Seller App)
│   └── deliveryboy/          # تطبيق مناديب التوصيل (Flutter Delivery Boy App)
│
├── database/                 # قاعدة البيانات
│   └── muqtarin_schema.sql   # مخطط قاعدة البيانات الأساسي الجاهز للاستيراد
│
└── docs/                     # التوثيق الفني وخطط النشر
    └── DEPLOYMENT.md         # دليل التشغيل الأول والنشر التلقائي (CD)
```

---

## 🛠 المتطلبات الأساسية للتشغيل

- **الواجهة الخلفية (Backend):**
  - PHP >= 8.1
  - MySQL / MariaDB >= 10.4
  - Apache / Nginx
  - Extensions: BCMath, Ctype, cURL, DOM, Fileinfo, JSON, Mbstring, OpenSSL, PCRE, PDO, Tokenizer, XML, GD/Imagick

- **تطبيقات الموبايل (Flutter Apps):**
  - Flutter SDK 3.x
  - Dart SDK
  - Android Studio / Xcode
