> **Terjemahan mesin.** Dokumen ini diterjemahkan secara otomatis dan belum diperiksa oleh penutur asli. Acuan resminya adalah [versi bahasa Inggris](../en/README.md).

[中文](../../../README.md) · [English](../en/README.md) · [한국어](../ko/README.md) · [Русский](../ru/README.md) · [Deutsch](../de/README.md) · [Français](../fr/README.md) · [Español](../es/README.md) · [Português](../pt/README.md) · [العربية](../ar/README.md) · [हिन्दी](../hi/README.md) · [বাংলা](../bn/README.md) · **Bahasa Indonesia** · [日本語](../ja/README.md)

# XHProf Profiler Performa

![PHP](https://img.shields.io/badge/PHP-%3E%3D%208.0-777bb4) ![CI](https://github.com/erikwang2013/xhprof-webman/actions/workflows/ci.yml/badge.svg) ![Release](https://img.shields.io/github/v/release/erikwang2013/xhprof-webman) ![License](https://img.shields.io/badge/license-MIT-blue)

Plugin profiling performa kode yang kompatibel dengan webman / Laravel / ThinkPHP / Hyperf / Yii2 / Yii3 / Symfony / Slim 4 / WordPress / Joomla, Drupal, dan PHP murni (tanpa framework).

Mengumpulkan data profiling lewat ekstensi xhprof dan menyimpannya di Redis. Pengembang dapat dengan cepat membuka laporan analisis performa melalui browser untuk menemukan hambatan performa kode.

![Maskot proyek: nyala api kecil](../../../docs/images/pet.svg)

Api kecil yang sama juga menjadi ikon situs, ikon merek di kiri atas, dan ikon pengurutan tabel di halaman report (`src/html/pet.svg`, `src/html/images/sort_*.svg`, disajikan di bawah prefiks `assets_url`).

**Riwayat Request**

![Riwayat Request](images/runs-list.png)

**Laporan satu eksekusi**

![Laporan satu eksekusi](images/run-report.png)

**Membandingkan dua eksekusi** — di daftar Riwayat Request centang tepat dua baris (satu kotak centang per baris, pilih-semua ada di header) lalu klik "Bandingkan yang dipilih" untuk membuka tampilan diff. Kedua sisi diurutkan menurut waktu (run1 = eksekusi yang lebih awal, run2 = eksekusi yang lebih akhir, tidak bergantung pada urutan daftar saat ini); warnanya bermakna perbaikan / regresi "dari run1 ke run2", dan tautan "Balikkan Laporan" di dalam halaman dapat menukar kedua sisi kapan saja.

**Ekspor untuk konsumsi mesin** — bilah aksi halaman report menyediakan ekspor JSON / CSV (tersedia untuk eksekusi tunggal, perbandingan, dan tampilan agregat); `?format=json` tanpa parameter `run` mengembalikan **JSON daftar eksekusi** (tiap entri memuat run_id, metadata request, dan informasi kepala sesuai cakupan daftar), sehingga skrip pemantauan / dasbor bisa mengambil run_id tanpa perlu mengurai HTML lagi. Permintaan ekspor yang membawa `symbol=` mengembalikan 400 — ekspor tidak punya tampilan satu fungsi, dan diam-diam memberi tabel datar penuh lebih buruk daripada error.

## Persyaratan

- PHP >= 8.0 (CI mencakup 8.0–8.6)
- ekstensi xhprof
- ekstensi redis
- server Redis

## Framework yang Kompatibel dan Versi Minimum

| Framework | Versi minimum | PHP minimum | Kelas entri | Cara memasang |
|-----------|----------------|-------------|-------------|--------------|
| webman | `workerman/webman ^2.1` | 8.0 | `Webman\XhprofMiddleware` | Daftarkan middleware global di `config/middleware.php` |
| Laravel | `laravel/framework ^9.0\|^10.0\|^11.0\|^12.0\|^13.0` | 8.0 | `Laravel\Middleware` | Di 11+ tambahkan lewat `->withMiddleware()` di `bootstrap/app.php`; di 10 dan ke bawah daftarkan middleware global di `app/Http/Kernel.php` |
| ThinkPHP | `topthink/framework ^6.0\|^8.0` | 8.0 | `Thinkphp\Middleware` | Daftarkan middleware global di `app/middleware.php` |
| Hyperf | `hyperf/framework ^3.0` | 8.0 | `Hyperf\Middleware` | Terdaftar otomatis lewat ConfigProvider |
| Yii3 | `yiisoft/middleware-dispatcher ^5.0` | 8.1 | `Yii3\XhprofMiddleware` | Daftarkan di `config/web/di/application.php`, harus paling depan di daftar middleware |
| Symfony | `symfony/http-kernel ^6.4\|^7.0\|^8.0` | 8.1 (6.4) / 8.2 (7.x) / 8.4 (8.x) | `Symfony\XhprofListener` | Tambahkan tag `kernel.event_subscriber` di `config/services.yaml` |
| Slim 4 | `slim/slim ^4.12` | 8.0 | `Slim\XhprofMiddleware` | `$app->add(...)`, harus ditambahkan paling akhir |
| WordPress | 6.4+ | 8.0 | `Wordpress\XhprofPlugin` | Salin ke `wp-content/mu-plugins/` |
| Joomla | 4.4 / 5.x | 8.1 | `Joomla\Extension\Xhprof` | Salin ke `plugins/system/`, pasang lewat Discover |
| Drupal | 10.x / 11.x | 8.1 (10.x) / 8.3 (11.x) | modul `xhprof` (`Drupal\XhprofMiddleware`) | Modul standar, cukup diaktifkan |
| PHP murni (tanpa framework) | — (tanpa paket eksternal) | 8.0 | `Native\XhprofBootstrap` | Satu baris di atas berkas entri, `XhprofBootstrap::start()`, tanpa mendaftarkan controller atau route |
| Yii2 | `yiisoft/yii2 ^2.0` | 8.0 | `Yii2\XhprofBootstrap` | Daftarkan di array `bootstrap` pada `config/web.php`, tanpa mendaftarkan controller atau route |

Semua kelas entri berada di bawah prefiks namespace `ErikWang2013\Xhprof\` (dihilangkan di atas).  Tidak satu pun dari dua belas yang meminta Anda mendaftarkan controller atau route: halaman report dan aset statis dilayani oleh kelas entri itu sendiri (pada Drupal, oleh route modul).

Paket ini mendeklarasikan `php >= 8.0`, tetapi komponen `yiisoft/*` yang diandalkan Yii3 mensyaratkan **PHP 8.1+**, jadi **Yii3 tidak bisa dipakai di PHP 8.0**; Symfony 7.x dan Drupal 11.x juga butuh versi PHP yang lebih tinggi. Langkah pemasangan terperinci ada di "Konfigurasi Framework" di bawah.

## Instalasi

Pasang ekstensi xhprof dari PECL (2.3.x untuk PHP 8):

```sh
pecl install xhprof
```

Tambahkan konfigurasi xhprof di php.ini:

```ini
[xhprof]
extension=xhprof.so
xhprof.output_dir=/tmp/xhprof
```

Pasang lewat Composer:

```sh
composer require aaron-dev/xhprof-webman
```

### Mulai Cepat

Jalur terpendek dalam tiga langkah:

1. **Pasang ekstensi** — `pecl install xhprof`, lalu tambahkan bagian `[xhprof]` di php.ini (`extension=xhprof.so`, `xhprof.output_dir=/tmp/xhprof`).
2. **Jalankan Redis** — `redis-server --daemonize yes`; atau pakai instans yang sudah ada (parameter koneksi ada di sub-array `redis` pada `config/xhprof.php` tiap framework).
3. **Pasang dan buka halaman report** — `composer require aaron-dev/xhprof-webman`, pasang kelas entri di salah satu framework mengikuti "Konfigurasi Framework", lakukan satu request bisnis lalu buka `http://<situs Anda>/xhprof`.

> **Tidak ingin memasang apa pun?** `demo/` menyertakan demo docker compose yang siap pakai (entri PHP murni, tanpa framework): `cd demo && docker compose up -d`, lalu buka `http://127.0.0.1:8080/xhprof` untuk melihat halaman report sungguhan; penjelasannya ada di `demo/README.md`.

### Pemecahan Masalah

| Gejala | Yang dicek lebih dulu |
|---------|-------------|
| Halaman report kosong dan daftar tidak berisi catatan | Apakah `enable` bernilai `true`; apakah `sample_rate` diubah ke `0` (maka hanya request dengan header `X-Xhprof-Token` yang disampling); apakah `<key_prefix>:run_id` kosong di Redis |
| Halaman report mengembalikan 403 / 401 | 403: `ip_allowlist` memblokir IP saat ini (atau IP request berasal dari header penerusan sementara `trusted_proxies` kosong), atau `auth_token` dikonfigurasi dan URL tidak membawa `?token=`; 401 disertai dialog kredensial browser: `auth_basic` dikonfigurasi dan nama pengguna/kata sandi yang dimasukkan tidak cocok |
| Error tidak bisa terhubung ke Redis | Apakah ekstensi redis terpasang (`php -m` memuat `redis`), apakah Redis berjalan, apakah host / port / password / database pada sub-array `redis` cocok dengan instansnya |
| Ekstensi terpasang tapi request bisnis tidak tersimpan | Apakah kelas entri benar-benar terpasang (lihat "Konfigurasi Framework"); apakah path request mengenai `ignore_url_arr`; apakah `max_runs_per_minute` sudah mencapai batas (kelebihannya tidak disampling sampai menit berikutnya) |
| Halaman report bisa dibuka tapi CSS/JS-nya 404 | Apakah prefiks `assets_url` cocok dengan path deployment; apakah reverse proxy juga meneruskan prefiks itu ke aplikasi |

---

## Konfigurasi Framework

### Webman

**1. Daftarkan middleware global** — `config/middleware.php`:

```php
return [
    '' => [
        ErikWang2013\Xhprof\Webman\XhprofMiddleware::class,
    ],
];
```

**2. Halaman report dan aset statis** — **tidak perlu controller atau pendaftaran route**: sebelum profiling dimulai middleware memeriksa path request: kecocokan pada path report `/xhprof` langsung mengembalikan halaman report, dan kecocokan pada path aset (prefiks dibaca dari opsi `assets_url`, default `/xhprof-assets`) langsung mengembalikan aset statisnya.

**3. Konfigurasi** — Lihat `config/plugin/aaron-dev/xhprof/xhprof.php`.

---

### Laravel

**1. Daftarkan middleware** — di Laravel 11 ke atas (skeleton ramping-nya tidak lagi punya `app/Http/Kernel.php`) di `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->append(\ErikWang2013\Xhprof\Laravel\Middleware::class);
})
```

Di Laravel 10 dan ke bawah Anda tetap menambahkan `\ErikWang2013\Xhprof\Laravel\Middleware::class` ke array `protected $middleware` di `app/Http/Kernel.php`.

**2. Halaman report dan aset statis** — **tidak perlu controller atau pendaftaran route**: sebelum profiling dimulai middleware memeriksa path request: kecocokan pada path report `/xhprof` langsung mengembalikan halaman report, dan kecocokan pada path aset (prefiks dibaca dari opsi `assets_url`, default `/xhprof-assets`) langsung mengembalikan aset statisnya.

**3. Publikasikan konfigurasi**:

```sh
php artisan vendor:publish --tag=xhprof-config
```

Berkas konfigurasi ada di `config/xhprof.php`. Laravel mendukung penemuan otomatis ServiceProvider.

**4. CLI dan antrean** (nyalakan `sample_cli` dulu bila perlu; default mati) — kedua jenis entry point tanpa request HTTP berjalan di dalam jendela sampling:

- **Worker antrean**: di `AppServiceProvider::boot()`, sambungkan keempat event ke listener bawaan paket — satu jendela per pesan, jadi worker yang berjalan terus-menerus tetap tercakup:

```php
use ErikWang2013\Xhprof\Laravel\XhprofQueueListener;
use Illuminate\Queue\Events\{JobProcessing, JobProcessed, JobFailed, JobExceptionOccurred};

Event::listen(JobProcessing::class, [XhprofQueueListener::class, 'onJobProcessing']);
Event::listen(JobProcessed::class, [XhprofQueueListener::class, 'onJobProcessed']);
Event::listen(JobFailed::class, [XhprofQueueListener::class, 'onJobFailed']);
Event::listen(JobExceptionOccurred::class, [XhprofQueueListener::class, 'onJobExceptionOccurred']);
```

- **Perintah artisan**: `xhprof:profile` didaftarkan otomatis oleh paket (Laravel menemukan ServiceProvider secara otomatis) — langsung pakai:

```sh
php artisan xhprof:profile "migrate --force"
```

- **Skrip kustom / tugas terjadwal**: untuk entry point non-artisan (skrip PHP Anda sendiri, tugas berupa closure), bungkus badan tugasnya:

```php
\ErikWang2013\Xhprof\Laravel\XhprofCli::start();
try { /* your logic */ } finally { \ErikWang2013\Xhprof\Laravel\XhprofCli::stop(); }
```

Jendela dibuka dan ditutup per tugas (tugas anak yang dikirim secara sinkron akan bersarang, jadi hanya tugas terluar yang dicatat), dan `request_uri` run yang tersimpan dicatat sebagai `cli:<nama skrip>`.

---

### ThinkPHP

**1. Daftarkan middleware** — `app/middleware.php`:

```php
return [
    \ErikWang2013\Xhprof\Thinkphp\Middleware::class,
];
```

**2. Halaman report dan aset statis** — **tidak perlu controller atau pendaftaran route**: sebelum profiling dimulai middleware memeriksa path request: kecocokan pada path report `/xhprof` langsung mengembalikan halaman report, dan kecocokan pada path aset (prefiks dibaca dari opsi `assets_url`, default `/xhprof-assets`) langsung mengembalikan aset statisnya.

**3. Konfigurasi** — Salin `vendor/aaron-dev/xhprof-webman/src/Thinkphp/config/xhprof.php` ke `config/xhprof.php` proyek. Adapter mengakses Redis lewat `Cache::store('redis')` dari ThinkPHP, jadi tambahkan juga store `redis` di `config/cache.php` bagian `stores` (`'type' => 'redis'`, host/port sesuai lingkungan Anda); proyek ThinkPHP 8 yang bersih secara default hanya punya store `file`, dan tanpanya plugin diam-diam melewati penyimpanan.

**Terverifikasi**: setelah tiga langkah di atas pada proyek ThinkPHP 8.1.4 yang bersih, `php think service:discover` keluar dengan kode 0, request bisnis tersimpan dan halaman report `/xhprof` berjalan, tanpa bentrok dengan fungsi helper global framework.

---

### Hyperf

**1. Pendaftaran middleware otomatis** — ConfigProvider otomatis menambahkan middleware ke antrean middleware HTTP.

**2. Halaman report dan aset statis** — **tidak perlu controller atau pendaftaran route**: sebelum profiling dimulai middleware memeriksa path request: kecocokan pada path report `/xhprof` langsung mengembalikan halaman report, dan kecocokan pada path aset (prefiks dibaca dari opsi `assets_url`, default `/xhprof-assets`) langsung mengembalikan aset statisnya.

**3. Publikasikan konfigurasi**:

```sh
php bin/hyperf.php vendor:publish aaron-dev/xhprof-webman
```

Hasil konfigurasi ada di `config/autoload/xhprof.php`.

---

### Yii3

**1. Daftarkan middleware** — `config/web/di/application.php`:

```php
use ErikWang2013\Xhprof\Yii3\XhprofMiddleware;
use Yiisoft\Middleware\Dispatcher\MiddlewareDispatcher;

return [
    MiddlewareDispatcher::class => [
        'class' => MiddlewareDispatcher::class,
        // elemen pertama adalah middleware paling luar (jalan paling awal, selesai paling akhir)
        'withMiddlewares()' => [[
            XhprofMiddleware::class,
            // ... middleware lain
        ]],
    ],
];
```

Dua kesalahan yang mudah terjadi (keduanya sudah diukur):

- **Jangan** tulis `'__construct()' => ['middlewares' => [...]]`: `MiddlewareDispatcher::__construct()` hanya menerima `MiddlewareFactory` dan `EventDispatcherInterface` opsional — **tidak ada** parameter `middlewares`. Daftar middleware hanya bisa disuntikkan lewat **metode instance** `withMiddlewares()`.
- **Jangan** taruh instance (`new XhprofMiddleware(...)`) ke dalam `withMiddlewares()`: definisi hanya menerima class-string, definisi array, atau callable. Kalau diberi instance, pendaftaran tidak melaporkan apa pun dan `dispatch()` melempar `TypeError` (`MiddlewareFactory::create()` bertipe `callable|array|string`).

**2. Halaman report dan aset statis** — **tidak perlu controller atau pendaftaran route**: `XhprofMiddleware` adalah middleware PSR-15. Sebelum profiling dimulai ia memeriksa path request: jika kena path report `/xhprof` ia langsung mengembalikan halaman report, dan jika kena path aset (prefiks default `/xhprof-assets`) ia langsung mengembalikan aset statisnya. Respons halaman report membawa `Content-Type: text/html; charset=UTF-8` eksplisit dari kelas entri: respons PSR-7 tidak punya nilai default dan pengirim respons Yii3 tidak menambahkannya, jadi tanpa itu browser menampilkan laporan HTML sebagai teks biasa.

**3. Konfigurasi** — nilai default ada di dalam paket pada `src/Yii3/config/xhprof.php`; lihat "Referensi Konfigurasi" untuk daftar kolomnya. Untuk menimpanya, suntikkan `$config` lewat DI:

```php
XhprofMiddleware::class => [
    'class' => XhprofMiddleware::class,
    '__construct()' => [
        'config' => [
            'enable' => true,
            'auth_token' => 'your-token',
            'redis' => [
                'host' => '127.0.0.1',
                'port' => 6379,
                'password' => '',
                'database' => 0,
                'timeout' => 1.0,
            ],
        ],
    ],
],
```

Sub-array `redis` khusus untuk Yii3: kalau tidak ada `CacheInterface` yang disuntikkan, middleware memakainya untuk berbicara langsung dengan phpredis. Biarkan `assets_url` boleh prefiks apa pun: tautan CSS/JS halaman report dan `StaticController` membaca opsi yang sama (default `/xhprof-assets`). Keterbatasan yang tersisa saat deployment di subdirektori ada di [Verifikasi dan Keterbatasan yang Diketahui](#verifikasi-dan-keterbatasan-yang-diketahui).

**4. Syarat versi** — komponen `yiisoft/*` yang diandalkan Yii3 mensyaratkan PHP >= 8.1. Walaupun paket ini mendeklarasikan `php >= 8.0`, integrasi Yii3 tidak bisa dipakai di PHP 8.0.

---

### Symfony

**1. Daftarkan event subscriber** — `config/services.yaml`:

```yaml
services:
    ErikWang2013\Xhprof\Symfony\XhprofListener:
        tags:
            - { name: kernel.event_subscriber }
```

**2. Halaman report dan aset statis** — **tidak perlu controller atau pendaftaran route**: sebelum profiling dimulai listener memeriksa path request: jika kena path report `/xhprof` ia langsung mengembalikan halaman report, dan jika kena path aset (prefiks default `/xhprof-assets`) ia langsung mengembalikan aset statisnya.

**3. Konfigurasi** — nilai default ada di dalam paket pada `src/Symfony/config/xhprof.php`; lihat "Referensi Konfigurasi" untuk daftar kolomnya.

**4. Sub-request dan cadangan exception** — ia mendengarkan `kernel.request` (prioritas 10000) dan `kernel.response` (prioritas -10000). `isMainRequest()` menyaring sub-request ESI/fragment, yang kalau tidak akan menghentikan profiling terlalu dini; `register_shutdown_function` yang idempoten juga didaftarkan saat request dimulai — kalau HttpKernel melempar ulang exception, `kernel.response` tidak pernah menyala, dan tanpa cadangan itu status profiling akan bocor ke request berikutnya.

---

### Slim 4

**1. Daftarkan middleware** — `public/index.php`:

```php
use ErikWang2013\Xhprof\Slim\XhprofMiddleware;

$app->addRoutingMiddleware();

// harus ditambahkan paling akhir: tumpukan middleware Slim bersifat LIFO, makin akhir ditambahkan = makin luar = makin awal jalan
$app->add(new XhprofMiddleware(
    $app->getResponseFactory()
));
```

Tiga argumen konstruktor lainnya semuanya opsional; hilangkan saja untuk memakai nilai default bawaan paket:

- Argumen 2, `array $config`: array konfigurasi Anda, digabungkan di atas `src/Slim/config/xhprof.php` bawaan paket memakai `array_replace` (penggantian utuh — key berupa list seperti `ignore_url_arr` tidak pernah digabung secara rekursif).
- Argumen 3, `CacheInterface $cache`: kalau dihilangkan, ia malas melakukan `new \Redis()` (konstruktornya sengaja tidak pernah menyentuh ext-redis, agar ekstensi yang hilang tidak meledak saat adapter sedang dibangun). Untuk menyuntikkan koneksi sendiri, kirim `new \ErikWang2013\Xhprof\Slim\Adapter\RedisAdapter($redis)`, atau objek apa pun yang mengimplementasikan `ErikWang2013\Xhprof\Core\Contract\CacheInterface`.
- Argumen 4, `LoggerInterface $logger`: kalau dihilangkan, nilainya `new \ErikWang2013\Xhprof\Slim\Adapter\LogAdapter()` dan **log dibuang diam-diam** (Slim tidak membawa logger PSR-3). Untuk merekamnya, kirim `new LogAdapter($psrLogger)`, dengan `$psrLogger` adalah logger PSR-3 yang sudah Anda punya.

**Jangan** tulis `$app->add(XhprofMiddleware::class)`: `CallableResolver` milik Slim mengubah class string itu menjadi `new XhprofMiddleware($container)` — hanya memberikan container, dan menunda penyelesaiannya sampai waktu request. Akibatnya `add()` tidak melaporkan apa pun dan request pertama melempar `TypeError` — mode kegagalan yang paling sulit didiagnosis. Selalu pakai `new` eksplisit seperti di atas.

**2. Halaman report dan aset statis** — **tidak perlu controller atau pendaftaran route**: sebelum profiling dimulai middleware memeriksa path request: jika kena path report `/xhprof` ia langsung mengembalikan halaman report, dan jika kena path aset (prefiks default `/xhprof-assets`) ia langsung mengembalikan aset statisnya.

**3. Konfigurasi** — nilai default ada di dalam paket pada `src/Slim/config/xhprof.php`; lihat "Referensi Konfigurasi" untuk daftar kolomnya.

**4. Urutan pemasangan** — tumpukan middleware Slim bersifat LIFO (diukur dengan dua middleware, urutan eksekusinya `B:before → A:before → A:after → B:after`): makin akhir Anda `add()`, makin luar posisinya dan makin awal ia jalan. Jadi xhprof harus ditambahkan **paling akhir**, dan **setelah `addRoutingMiddleware()`** — kalau tidak, `/xhprof` tidak ada di tabel routing, RoutingMiddleware lebih dulu melempar `HttpNotFoundException`, dan request tidak pernah sampai ke middleware. Respons halaman report membawa `Content-Type: text/html; charset=UTF-8` eksplisit dari kelas entri: respons PSR-7 tidak punya nilai default dan `ResponseEmitter` milik Slim tidak menambahkannya, jadi tanpa itu browser menampilkan laporan HTML sebagai teks biasa.

---

### WordPress

**1. Pasang mu-plugin** — salin berkas bootstrap dari paket ke `wp-content/mu-plugins/`:

```sh
cp vendor/aaron-dev/xhprof-webman/wordpress/xhprof-webman.php wp-content/mu-plugins/
```

`wordpress/xhprof-webman.php` membawa header plugin dan mem-boot `Wordpress\XhprofPlugin`. mu-plugin dimuat otomatis — tidak ada yang perlu diaktifkan di wp-admin.

**2. Halaman report dan aset statis** — **tidak perlu controller atau pendaftaran route**: sebelum profiling dimulai kelas entri memeriksa path request: jika kena path report `/xhprof` ia langsung mengembalikan halaman report, dan jika kena path aset (prefiks default `/xhprof-assets`) ia langsung mengembalikan aset statisnya.

**3. Konfigurasi** — nilai default ada di dalam paket pada `src/Wordpress/config/xhprof.php`; lihat "Referensi Konfigurasi" untuk daftar kolomnya. Pakai `ignore_url_arr` untuk mengecualikan path berfrekuensi tinggi seperti `wp-cron.php` dan `admin-ajax.php`.

Untuk menimpa konfigurasi (alamat Redis, `auth_token`, …), definisikan konstanta di `wp-config.php` (mu-plugin dimuat cukup belakangan sehingga konstanta sudah tersedia):

```php
define('XHPROF_WEBMAN_CONFIG', [
    'auth_token' => 'your-token',
    'redis' => ['host' => '127.0.0.1', 'port' => 6379, 'password' => '', 'database' => 0],
]);
```

Sebagai alternatif, pasang filter `xhprof_webman_config` (dari tema atau plugin): filter ini ditumpuk di atas konstanta, dengan bentuk array yang sama.

**4. Batas struktural jendela profiling** — jendelanya adalah `plugins_loaded` → `shutdown`, yang **tidak mencakup** bootstrap `wp-settings.php` maupun pemuatan plugin itu sendiri. Itu batas struktural WordPress: pekerjaan yang dilakukan pada fase tersebut tidak bisa diprofilkan.

---

### Joomla

**1. Pasang plugin** — salin direktori `joomla/` dari paket ke `plugins/system/xhprof/` situs:

```sh
cp -r vendor/aaron-dev/xhprof-webman/joomla/ plugins/system/xhprof/
```

Direktori `joomla/` di paket *adalah* pluginnya: manifes `xhprof.xml`, `services/provider.php`, dan `src/Extension/Xhprof.php`. Kelas entrinya adalah `ErikWang2013\Xhprof\Joomla\Extension\Xhprof` (sebuah `CMSPlugin`). Setelah menyalin, jalankan Discover di "System → Manage → Extensions → Discover" lalu pasang/aktifkan.

**2. Halaman report dan aset statis** — **tidak perlu controller atau pendaftaran route**: sebelum profiling dimulai plugin memeriksa path request: jika kena path report `/xhprof` ia langsung mengembalikan halaman report, dan jika kena path aset (prefiks default `/xhprof-assets`) ia langsung mengembalikan aset statisnya.

**3. Konfigurasi** — nilai default ada di dalam paket pada `src/Joomla/config/xhprof.php`; lihat "Referensi Konfigurasi" untuk daftar kolomnya. **Trade-off yang diketahui**: konfigurasi dibaca dari berkas config paket, bukan dari parameter plugin — parameter plugin butuh pembacaan database, sedangkan konfigurasi dibaca pada setiap request.

**4. Batas profiling** — jendelanya adalah `ApplicationEvents::AFTER_INITIALISE` → `ApplicationEvents::AFTER_RESPOND`; `register_shutdown_function` yang idempoten juga didaftarkan di `AFTER_INITIALISE`, karena `AFTER_RESPOND` tidak dijamin tercapai pada jalur exception — tanpa cadangan itu status profiling akan bocor ke request berikutnya.

---

### Drupal

**1. Aktifkan modul** — `drupal/xhprof/` di dalam paket adalah modul Drupal standar (`xhprof.info.yml` / `xhprof.routing.yml` / `xhprof.services.yml`). Letakkan di `modules/custom/xhprof/` situs Anda, lalu aktifkan di halaman "Extend" (atau dengan `drush en xhprof`).

**2. Halaman report dan aset statis** — Drupal adalah **satu-satunya dari dua belas framework yang lewat jalur «modul + route»**: `xhprof.routing.yml` mendaftarkan path report `/xhprof` dan path aset `/xhprof-assets`, yang secara default dilayani controller modul; sebelas kelas entri lainnya memintas sendiri sebelum profiling dimulai dan melayani halaman report beserta aset statisnya tanpa mendaftarkan route. **Dengan prefiks `assets_url` kustom, aset dilayani middleware**: path route aset modul ditulis mati di `xhprof.routing.yml` (`/xhprof-assets/{file}`) dan tidak akan pernah cocok dengan prefiks lain.

**3. Konfigurasi** — konfigurasinya adalah config bertipe tingkat modul: nilai default ada di `drupal/xhprof/config/install/xhprof.settings.yml`, dengan skemanya di `drupal/xhprof/config/schema/xhprof.schema.yml`. Lihat "Referensi Konfigurasi" untuk daftar kolomnya.

**4. Pendaftaran middleware** — daftarkan layanan middleware di `xhprof.services.yml` milik modul:

```yaml
services:
  xhprof.http_middleware:
    class: ErikWang2013\Xhprof\Drupal\XhprofMiddleware
    arguments: ['@config.factory', '@logger.factory']
    tags:
      - { name: http_middleware, priority: 1000 }
```

Kernel dalam **diberikan otomatis sebagai argumen konstruktor ke-0** oleh `StackedKernelPass` milik Drupal — **jangan menulisnya sendiri**: kalau ditulis, akan ada dua kernel dalam, yang gagal saat kompilasi container di Drupal <= 11.2.x (termasuk seluruh 10.x) dan melempar TypeError pada setiap request di 11.3.0 ke atas. Profiling berhenti di dalam `finally`.

**5. Catatan**

- `priority: 1000` menempatkan middleware **di luar page cache** (prioritas tertinggi yang sudah ada di core adalah negotiation: 400 di D10, 500 di D11, sedangkan page cache 200), jadi **request yang dilayani dari page cache Drupal tetap diprofilkan**. Untuk alat profiling, itu perilaku yang diinginkan, tetapi pengguna perlu mengetahuinya.
- Cache-nya bekerja langsung tanpa penyetelan: middleware memakai adapter Redis bawaan paket ini (paket ini bergantung keras pada ext-redis), dan ia juga menerima argumen `CacheInterface` opsional lewat `arguments` di `services.yml` untuk menimpanya. Kalau cache tidak tersedia, penyimpanan yang gagal ditelan oleh `XhprofProfiler::stop()` menjadi satu baris log — **tidak ada error yang dilempar**.
- Request ke halaman report `/xhprof` dan ke `/xhprof-assets/*` **tidak diprofilkan**: middleware melewati profiling berdasarkan path sebelum `xhprofStart()`. Responsnya tetap dihasilkan oleh Controller di `xhprof.routing.yml` (**ini bukan short-circuit**). Jadi meskipun `ignore_url_arr` diisi `[]` (tidak menyaring apa pun), kedua request itu tidak pernah muncul di laporan.

### PHP murni (tanpa framework)

Untuk aplikasi tanpa framework yang hanya punya satu front controller (`public/index.php` dan sejenisnya).

**1. Tambahkan satu baris di bagian atas berkas entri**:

```php
\ErikWang2013\Xhprof\Native\XhprofBootstrap::start();
```

Untuk mengubah konfigurasi, berikan array-nya pada baris ini (set key-nya sama dengan sebelas yang lain; nilai default ada di `src/Native/config/xhprof.php`):

```php
\ErikWang2013\Xhprof\Native\XhprofBootstrap::start([
    'enable' => true,
    'auth_token' => 'xxx',
]);
```

Argumen kedua dan ketiga adalah titik injeksi opsional: `CacheInterface $cache` dan `LoggerInterface $logger` (default: adapter Redis paket ini dan `error_log`). Nilai kembaliannya adalah instans entri untuk request ini (`stop()` idempoten); panggil untuk berhenti lebih awal di proses yang sama.

**2. Halaman report dan aset statis** — **tidak perlu controller atau pendaftaran route**: sebelum profiling dimulai baris ini memeriksa path request: kecocokan pada path report `/xhprof` langsung mengembalikan halaman report (dengan `Content-Type: text/html; charset=UTF-8` dan `Cache-Control: no-cache, private`; `auth_token` tetap berlaku), dan kecocokan pada path aset (prefiks dibaca dari opsi `assets_url`, default `/xhprof-assets`) langsung mengembalikan aset statisnya. **Biayanya ditulis terang-terangan**: setelah kedua path itu dilayani, terjadilah `exit` — sisa request tersebut (route setelah baris ini, bootstrap container, mulai sesi, dan logika penutup yang didaftarkan aplikasi sendiri) tidak dijalankan.

**3. Jendela profiling = baris ini → shutdown proses** (yang didaftarkan adalah `register_shutdown_function`). **Batasnya apa adanya**: tidak mencakup kode **sebelum** baris ini (autoload composer, bootstrap front controller), juga bukan yang dikerjakan proses/ekstensi lain (parsing request di php-fpm, pemrosesan di sisi nginx). Akhir normal, `exit`, serta Error / exception yang tak tertangkap semuanya sampai ke titik akhir; `SIGKILL` / OOM killer tidak — status profiling hilang bersama proses dan tidak tertinggal untuk request berikutnya. Untuk mempersempit cakupan gunakan opsi `ignore_url_arr` (kecocokan substring pada `uri()`, berlaku tanpa mengubah kode).

**4. Jalankan sekali sungguhan dengan `php -S`**:

```sh
# Di bagian atas public/index.php ada XhprofBootstrap::start(), dan berkas itu adalah front controller-nya
php -S 127.0.0.1:8000 -t public public/index.php
```

Buka `http://127.0.0.1:8000/` untuk menghasilkan data, lalu `http://127.0.0.1:8000/xhprof` untuk halaman report — keduanya di proses yang sama, dan asetnya ikut terverifikasi.

---

### Yii2

Untuk Yii2 (`yiisoft/yii2 ^2.0`, PHP >= 8.0). **Ini bukan framework yang sama dengan Yii3**: Yii3 adalah penulisan ulang berbasis PSR-15, sedangkan Yii2 punya `yii\web\Request` / `Response` serta siklus hidup aplikasinya sendiri, jadi kelas entrinya juga terpisah.

**1. Daftarkan kelas bootstrap** — `config/web.php`:

```php
'bootstrap' => [
    [
        'class' => \ErikWang2013\Xhprof\Yii2\XhprofBootstrap::class,
        'config' => ['auth_token' => 'xxx'],   // opsional; lihat src/Yii2/config/xhprof.php
    ],
],
```

Ini bentuk standar untuk titik ekstensi resmi Yii2, `yii\base\BootstrapInterface`: key `config` pada definisi array itu diberikan oleh container ke kelas entri sebagai **properti publik** (`cache` / `logger` juga titik injeksi dengan cara yang sama — kirim sebuah instans untuk menggantikan adapter Redis default atau `error_log`).

**2. Halaman report dan aset statis** — **tidak perlu controller, tidak perlu route, dan tidak perlu mengubah urlManager**: kelas bootstrap memeriksa path request pada `Application::EVENT_BEFORE_REQUEST`, langsung melayani halaman report pada path report `/xhprof` lalu mengakhiri request, dan melayani aset statis pada prefiks aset (dibaca dari opsi `assets_url`, default `/xhprof-assets`). Kedua path ini memintas sebelum profiling dimulai.

**3. Jendela profiling = `EVENT_BEFORE_REQUEST` → `EVENT_AFTER_REQUEST`.** Perhatikan bahwa Yii2 memicu `EVENT_AFTER_REQUEST` **sebelum** respons dikirim (`run()` di `base/Application.php`), jadi pengiriman respons itu sendiri tidak masuk ke dalam jendela ini. **Jalur exception bersandar pada cadangan shutdown**: `run()` hanya menangkap `ExitException`, sehingga throwable lain dari kode Anda membuat `EVENT_AFTER_REQUEST` tidak pernah menyala — karena itu kelas entri juga mendaftarkan `register_shutdown_function` sebagai cadangan saat mulai sampling (bentuk yang sama dengan Symfony / Joomla).

**4. Aplikasi console tidak tersentuh** — `yii\console\Application` tidak menimpa `run()`, jadi perintah CLI (cron, migrasi, antrean) **tetap** memicu `EVENT_BEFORE_REQUEST`; kelas entri lebih dulu memeriksa `instanceof yii\web\Application` di `bootstrap()` dan tidak memasang hook apa pun untuk console.

**5. IP klien mengikuti semantik framework itu sendiri** — `getRealIp()` mendelegasikan ke `Request::getUserIP()`: secara default Yii2 menyaring header penerusan seperti `X-Forwarded-For` lewat `secureHeaders` (nilai default amannya), jadi di belakang reverse proxy Anda mendapatkan `REMOTE_ADDR`. Untuk mencatat IP klien yang sebenarnya, konfigurasikan `trustedHosts` pada komponen request aplikasi (setelah dikonfigurasi, Yii2 mengembalikan alamat pertama yang tidak tepercaya dengan menelusuri dari kanan ke kiri — sengaja berbeda dari adapter lain, yang selalu mengambil entri pertama). Itu keputusan keamanan framework itu sendiri; paket ini tidak menentukan siapa yang boleh dipercaya sebuah situs.

**6. Konfigurasi** — nilai default ada di `src/Yii2/config/xhprof.php` dan ditimpa dengan key `config` dari langkah 1; sub-array `redis` yang opsional (dipakai untuk terhubung langsung ke phpredis bila tidak ada `cache` yang disuntikkan) memakai key yang sama seperti framework lain: `host` / `port` / `password` / `database` / `timeout`.

---

## Referensi Konfigurasi

Semua framework berbagi opsi konfigurasi berikut:

| Konfigurasi | Tipe | Default | Deskripsi |
|--------|------|---------|-------------|
| `enable` | bool | `true` | Aktifkan/nonaktifkan profiling |
| `sample_rate` | float | `1.0` | Sampling proporsional: tiap request direkam dengan probabilitas ini (mis. `0.05` = 5% request disampling); `1.0` = semua request disampling, `<=0` atau `false` = tidak ada yang disampling |
| `trigger_token` | string\|null | `null` | Sampling sesuai permintaan: setelah diisi, request yang membawa header `X-Xhprof-Token: <nilai tersebut>` **selalu disampling** (mengabaikan `sample_rate`, bahkan `0`); `null` atau string kosong = mati, header itu diabaikan sepenuhnya. Hanya header, **tidak menerima query** (query akan tertulis ke log akses dan `Referer`). Ia bisa memaksa sampling penuh atas request apa pun, jadi kuncinya harus string acak yang cukup panjang dan hanya diberikan kepada orang tepercaya |
| `auth_basic` | string\|null | `null` | Kredensial HTTP Basic (`user:password`, dipisah pada titik dua pertama; kata sandi boleh mengandung titik dua). Hubungannya dengan `auth_token` adalah **atau**: salah satu dikonfigurasi berarti berlaku, salah satu lolos berarti diterima; keduanya tidak dikonfigurasi = tanpa autentikasi. **Apache+CGI/FastCGI menghapus header `Authorization` secara default** (perlu `CGIPassAuth On`, 2.4.13+); nginx+php-fpm tidak terpengaruh |
| `ip_allowlist` | array | `[]` | Allowlist IP halaman report, dicocokkan **persis byte per byte**: tidak mendukung rentang CIDR dan tidak menormalkan IPv6 (`2001:0db8::1` dan `2001:db8::1` adalah dua string yang berbeda). Kosong = mati; nilai yang bukan array = tolak semua (fail closed, satu entri log error). Nilainya berasal dari `getRealIp()`, pahami bersama `trusted_proxies` |
| `trusted_proxies` | array | `[]` | **Deklarasi deployment, bukan penegakan teknis**: hanya setelah menyatakan "ada proxy tepercaya di depan saya", `ip_allowlist` menerima IP klien yang diambil dari `X-Forwarded-For`/`X-Real-IP`. Sebagian besar adapter mengambil header penerusan tanpa syarat — deklarasi ini **tidak** menahan XFF palsu, jadi aman hanya bila berada di belakang proxy yang Anda kendalikan |
| `webhook_url` | string\|null | `null` | Setelah run lambat (`wt >= view_wtred`) tersimpan, POST JSON (`run_id`/`uri`/`wt`/`ct`/`ip`/`time`) ke alamat ini. Kosong = tidak dikirim. **Bukan antrean**: tidak menunggu respons, tanpa percobaan ulang dan tanpa kompensasi di disk; endpoint yang lambat atau mati hanya kehilangan satu notifikasi ini |
| `sample_cli` | bool | `false` | Sampling juga berlaku untuk CLI/tanpa request HTTP: bila `true`, `request_uri` run yang tersimpan dicatat sebagai `cli:<nama skrip>`; `false` = selalu diabaikan (default, termasuk worker antrean dan tugas terjadwal). Apakah ia berlaku bergantung pada entry point-nya: Laravel sudah mendukungnya secara bawaan (listener antrean + `XhprofCli`, lihat bagian Laravel), entry point PHP murni memang bekerja dalam bentuk CLI (tanpa ketergantungan HTTP); entry point framework lain khusus HTTP, perlu dibungkus sendiri |
| `symbol_lookup_url` | string\|null | `null` | Templat tautan kode sumber: halaman report merender `<templat>?symbol=<nama fungsi urlencoded>`; `null`/kosong = tanpa tautan |
| `max_runs_per_minute` | int\|null | `null` | Anggaran adaptif: maksimum berapa catatan yang direkam per menit (dihitung per menit; kelebihannya tidak disampling); `null`/non-positif = mati. Bila cache tidak tersedia/melempar exception, fail-open (tetap mengikuti `sample_rate`); **sampling terpicu tidak dibatasi olehnya** |
| `time_limit` | int | `0` | Hanya profilkan request yang melebihi n detik, 0 berarti semua |
| `log_num` | int | `1000` | Jumlah maksimum rekaman |
| `view_wtred` | int | `3` | Sorot merah baris dengan waktu respons > n detik |
| `ignore_url_arr` | array | `["/xhprof"]` | Path URL yang diabaikan |
| `assets_url` | string | `/xhprof-assets` | Prefiks URL aset statis |
| `auth_token` | string\|null | `null` | Kalau diisi, halaman report mensyaratkan `?token=xxx`. **Default `null` berarti tanpa autentikasi**: halaman report dan aset statisnya diambil alih kelas entri **sebelum** autentikasi aplikasi host berjalan (trade-off-nya dibahas di "Halaman report dan aset statis"), jadi tanpa token siapa pun yang bisa menjangkau path itu dapat membaca URI request, IP sumber, dan nama fungsi dari semua run — deployment publik dan multi-tenant **wajib** mengisinya; kalau tidak diisi, setiap render mencatat satu peringatan log |
| `key_prefix` | string | `xhprof` | Prefiks key Redis; isi nilai berbeda per proyek bila berbagi satu Redis |
| `log_ttl` | int | `604800` | Masa simpan data dalam detik (default 7 hari) |
| `locale` | string\|null | `null` | Bahasa halaman report: `zh_CN`/`en`/`ko`/`ru`/`de`/`fr`/`es`/`pt`/`ar`/`hi`/`bn`/`id`/`ja`; `null` = ikuti `Accept-Language` peramban, kalau tidak ada yang cocok pakai bahasa Mandarin; `?lang=xx` menimpanya untuk satu permintaan |

Keterbatasan yang diketahui dari opsi-opsi ini pada tiap framework tercantum di [Verifikasi dan Keterbatasan yang Diketahui](#verifikasi-dan-keterbatasan-yang-diketahui).

Menurunkan `sample_rate` adalah satu-satunya cara menekan overhead secara proporsional (`0.05` = hanya merekam 5% request); `ignore_url_arr` tetap mengecualikan seluruh path, dan keduanya bisa digabungkan. Keputusannya diambil sekali per request di titik masuk sampling dan tidak memengaruhi cara run yang sudah ada dibaca maupun masa simpannya. Nilai tidak valid (mis. `'5%'`, `'disabled'`) diperlakukan sebagai `1.0`: mengambil sampel berlebih lebih baik daripada diam-diam tidak merekam apa pun, yang akan membuat halaman report tampak rusak.

Untuk membersihkan data profil: kalau hanya ingin mengosongkan halaman daftar, pakai `DEL <prefix>:run_id` — key datanya akan kedaluwarsa sendiri lewat `log_ttl`, dan id menggantung yang tertinggal di indeks akan dilewati oleh daftar; kalau ingin membersihkan semuanya, pindai `<prefix>:request_log:*` dan `<prefix>:xhprof_log:*` lalu hapus bersama daftar indeksnya (`DEL` tidak menerima wildcard, jadi daftarkan dulu key-nya dengan `redis-cli --scan --pattern '<prefix>:*'` lalu hapus — jangan pakai `KEYS`). Daftar indeks sengaja tidak diberi TTL: ukurannya dibatasi `log_num`, dan isinya hanya pointer ke key data (`<prefix>` adalah nilai `key_prefix` yang dikonfigurasi untuk proyek ini).

**Sampling terpicu (`trigger_token`)**

Trigger sesuai permintaan dan sampling proporsional adalah dua poros yang independen — trigger dinilai lebih dulu, undian menyusul: dengan `trigger_token` terisi, produksi bisa menekan `sample_rate` sampai `0` (normalnya tidak menyampling apa pun), dan saat perlu menelusuri masalah cukup kirim satu request dengan header `X-Xhprof-Token`, request itu akan disampling penuh. Perbandingan kunci memakai `hash_equals` dengan waktu konstan; kunci hanya diterima lewat header request, jangan lewat query (query akan tertulis ke log akses, `Referer`, dan riwayat browser). Trigger tidak melewati `ignore_url_arr` (request halaman report/aset statis tetap dilewati meski membawa kunci), dan `enable: false` tetap menjadi sakelar utama.

**Autentikasi halaman report (`auth_token` dan `auth_basic`)**

`auth_token` (`?token=xxx`) dan `auth_basic` (HTTP Basic) berhubungan **atau**: salah satu dikonfigurasi berarti berlaku, salah satu lolos berarti diterima; keduanya tidak dikonfigurasi = tanpa autentikasi (default, setiap render mencatat satu peringatan log). Kredensial Basic berbentuk `user:password` (dipisah pada titik dua pertama; kata sandi boleh mengandung titik dua, dan bagian nama pengguna maupun kata sandi sama-sama dibandingkan dengan `hash_equals`); bila Basic dikonfigurasi dan pemeriksaannya gagal, responsnya 401 dengan `WWW-Authenticate` — inilah satu-satunya pemicu dialog kredensial browser — sedangkan kegagalan yang hanya memakai token mengembalikan 403. **Tidak mengaktifkan autentikasi secara default adalah keputusan yang disengaja**: halaman report diambil alih kelas entri **sebelum** autentikasi aplikasi host berjalan, jadi tanpa konfigurasi siapa pun yang bisa menjangkau path itu dapat membaca URI request, IP sumber, dan nama fungsi dari semua run — deployment publik dan multi-tenant **wajib** mengonfigurasi salah satunya. **Jebakan deployment**: Apache + CGI/FastCGI menghapus header `Authorization` secara default, sehingga Basic tidak akan pernah cocok (gejalanya terus 401) — perlu `CGIPassAuth On` (2.4.13+) atau variabel penerusan yang setara; nginx + php-fpm tidak terpengaruh.

**Allowlist IP dan proksi tepercaya (`ip_allowlist` / `trusted_proxies`)**

Allowlist dicocokkan **persis byte per byte**: tidak mendukung rentang CIDR dan tidak menormalkan IPv6 (`2001:0db8::1` dan `2001:db8::1` adalah dua string yang berbeda); kosong = mati; nilai yang bukan array **menolak semuanya** dan mencatat satu entri log error (fail closed — mematikannya secara diam-diam sama dengan diam-diam melepas satu lapis kontrol keamanan). Nilai yang diperiksa berasal dari `getRealIp()` milik adapter, sementara sebagian besar adapter mengambil header penerusan **tanpa syarat** begitu melihat `X-Forwarded-For` / `X-Real-IP`: membandingkannya langsung berarti klien mana pun bisa melaporkan alamatnya sendiri dan melewati allowlist. Karena itu ada `trusted_proxies`: bila nilai IP datang dari header penerusan, deklarasi `trusted_proxies` yang tidak kosong disyaratkan, kalau tidak request ditolak dan dicatat. **Ini deklarasi deployment, bukan penegakan teknis**: mendeklarasikannya pun tidak menahan XFF palsu, dan aman hanya bila aplikasi benar-benar berjalan di belakang proxy yang Anda kendalikan — hop perantara mana yang tepercaya adalah tanggung jawab konfigurasi proxy Anda. Gerbang allowlist berjalan sebelum verifikasi kredensial (penolakan berarti 403).

**Webhook request lambat (`webhook_url`)**

Setelah run dengan waktu respons `wt >= view_wtred` tersimpan, muatan JSON (field: `run_id` / `uri` / `wt` / `ct` / `ip` / `time`) di-POST ke alamat ini. Kosong = tidak dikirim. **Ia bukan antrean**: fire-and-forget — menyambung, menulis request, lalu menutup koneksi; tidak menunggu respons dan tidak membaca status code, tanpa percobaan ulang dan tanpa kompensasi di disk; endpoint yang lambat atau mati hanya kehilangan satu notifikasi ini (timeout koneksi ditekan ke 200ms, tetapi resolusi DNS tidak dibatasi itu). Kegagalan apa pun hanya mencatat satu entri log error dan tidak pernah memengaruhi request bisnis. Halaman daftar menandai merah dengan `>` yang ketat, sedangkan kondisi webhook adalah `>=` — beda satu tingkat di batasnya.

**Anggaran adaptif (`max_runs_per_minute`)**

Maksimum berapa catatan yang direkam per menit: yang dihitung adalah **jumlah request yang sampai ke titik masuk sampling** (termasuk yang tidak terpilih — penilaiannya dilakukan sebelum undian); kelebihannya tidak disampling dan otomatis kembali ke nol pada menit berikutnya; `null`/non-positif = mati. Hitungannya lewat cache: akan muncul key `<key_prefix>:budget:<YmdHi>` di Redis (mis. `xhprof:budget:202610032316`), diberi TTL 120 detik saat incr pertama lalu kedaluwarsa kembali ke nol dengan sendirinya — melihatnya saat memeriksa operasional adalah hal yang normal. Bila cache tidak tersedia/melempar exception, **fail-open**: sampling tetap mengikuti `sample_rate`, dan mekanisme anggaran tidak pernah membuat request gagal atau menghentikan sampling secara diam-diam. **Sampling terpicu tidak dibatasi olehnya**: orang yang membawa kunci untuk menelusuri masalah tidak boleh dihalangi anggaran (urutan penilaian: trigger → anggaran → undian).

**Pengalih bahasa halaman report**

Dropdown di kanan navigasi mencantumkan 13 bahasa dengan **nama masing-masing** (`_meta.name` tiap katalog, misalnya 한국어, 日本語). Tautan setiap opsi dibuat dari **string kueri halaman saat ini** (`XhprofLib::report_url()`), jadi `?token=`, urutan, `run`, dan parameter lain ikut terbawa; mengganti bahasa **tidak meninggalkan tampilan saat ini** — di laporan eksekusi Anda tetap berada di eksekusi yang sama.

**Area diagnosis halaman report**

Kartu paling atas di badan laporan adalah "Kesimpulan Diagnosis" (tepat di bawah keterangan eksekusi): pertama "Mengapa lambat" (maksimal 3 penyebab), lalu "Temuan lain" (maksimal 3 pemeriksaan). Tautan "lihat" setelah tiap kesimpulan membuka halaman detail metode tersebut; rekursi (R4) punya tautan hanya bila nama polos benar-benar ada di tabel simbol — xhprof menjabarkan rekursi menjadi `fib@1`/`fib@2`, dan bila hanya nama terjabar yang tersisa, halaman detail tidak menemukan `fib`. Enam aturan dan ambangnya:

- **R1** waktu sendiri ≥ 10% dari total waktu request;
- **R2** jumlah panggilan ≥ 1000;
- **R3** panggilan satu relasi ≥ 500 **dan** waktu sendiri fungsi yang dipanggil ≥ 5% dari total waktu request;
- **R4** simbol yang sama muncul pada ≥ 2 kedalaman berbeda (rekursi);
- **R5** memori puncak sendiri ≥ 30% dari puncak global;
- **R6** waktu sendiri > waktu total (`excl_wt > wt`, mustahil secara logika) — probe integritas data yang tidak pernah menyala pada data yang sehat.

Ambangnya dipatok sebagai konstanta di `src/Core/Analysis/Analyzer.php`, dan saat ini **tidak ada opsi konfigurasi** yang bisa mengubahnya atau mematikan area ini (`enable` dimatikan berarti tidak ada sampling, jadi tidak ada yang bisa didiagnosis). Area ini **hanya muncul di tampilan eksekusi tunggal tingkat atas**: baik tampilan diff maupun halaman detail metode tidak merendernya — `$symbol_tab`/`$totals` yang dikirim ke sana bukan nilai satu eksekusi (dalam mode diff nilainya adalah selisih run2 − run1).

---

## Inisialisasi Manual

Kalau deteksi framework otomatis gagal, Anda bisa menyuntikkan adapter secara manual:

```php
use ErikWang2013\Xhprof\Core\Xhprof;

Xhprof::bootstrap(
    new MyRequestAdapter($request),
    new MyResponseAdapter($response),
    new MyConfigAdapter(),
    new MyCacheAdapter(),
    new MyLoggerAdapter()
);
```

**Selain keempat framework yang dikenali `autoDetect()`, delapan framework lainnya (Yii2 / Yii3 / Symfony / Slim 4 / WordPress / Joomla / Drupal / PHP murni) tidak boleh memanggil `Xhprof::bootstrap()` tanpa argumen** — tanpa argumen ia melewati `autoDetect()`, yang hanya mengenal cabang webman / Laravel / ThinkPHP / Hyperf dan melempar `Unsupported framework` untuk kedelapan framework ini. Kirimkan kelima adapter secara eksplisit seperti pada contoh di atas (kelas entri yang disertakan tiap framework sudah melakukannya untuk Anda).

---

## Arsitektur dan Desain

Core menjangkau framework lewat tepat 5 kontrak, semuanya di `src/Core/Contract/`:

| Kontrak | Metode | Tujuan |
|----------|---------|---------|
| `RequestInterface` | `get()` `all()` `method()` `header()` `host()` `uri()` `url()` `getRealIp()` | Membaca data request, mencocokkan path report, menyusun tautan halaman report |
| `ResponseInterface` | `withBody()` `withHeaders()` `withStatus()` `file()` `send()` | Mengeluarkan halaman report, aset statis, dan 400/403 |
| `ConfigInterface` | `get()` | Membaca konfigurasi plugin: `get('xhprof')` untuk seluruh blok, `get('xhprof.assets_url')` untuk satu daun |
| `CacheInterface` | `get()` `set()` `mget()` `incr()` `lPush()` `rPop()` `lRange()` `del()` `decr()` | Baca dan tulis Redis |
| `LoggerInterface` | `error()` | Peringatan untuk ekstensi yang hilang dan penyimpanan yang gagal |

Setiap framework menyediakan 5 adapter yang mengimplementasikan kontrak-kontrak ini, didaftarkan ke Core oleh `Xhprof::bootstrap()`. Semua yang spesifik framework tetap berada di dalam direktori `src/<Fw>/` milik framework itu sendiri.

**Hanya dua coupling ke framework yang tersisa di Core**:

1. Rantai `class_exists()` di `Xhprof::autoDetect()` (`Webman\App` → `Illuminate\Foundation\Application` → `think\App` → `Hyperf\Context\ApplicationContext`), yang hanya dicapai oleh `bootstrap()` tanpa argumen.
2. Sakelar korutin Hyperf yang di-hardcode: `Xhprof::markHyperfContext()` plus pemeriksaan keberadaan `\Hyperf\Context\Context`, yang menentukan apakah adapter masuk ke properti statis seluruh proses atau ke Context korutin.

**Kedelapan framework lainnya tidak pernah lewat `autoDetect()` — semuanya memakai injeksi eksplisit**: setiap kelas entri membangun sendiri 5 adapter-nya dan mengirimkannya ke `Xhprof::bootstrap($req, $res, $cfg, $cache, $log)`. Alasannya, objek request PSR-7 / bawaan framework hanya bisa diperoleh dari pipeline request, jadi `bootstrap()` tanpa argumen memang tidak mungkin bekerja; manfaat keduanya, `autoDetect()` tetap beku pada empat framework yang sekarang.

![Arsitektur](./images/architecture.svg)

Diagram pertama adalah **strukturnya**: kelas entri dari kedua belas framework, 5 kontraknya, tiga lapisan Core, dan satu-satunya dua coupling yang tersisa.

![Alasan desain](./images/design.svg)

Diagram kedua adalah **penalarannya**: lima trade-off yang disusun sebagai keputusan / alasan / biaya, dengan judul "perubahan pada `src/Core/` dari 8 framework susulan = 0".

---

## Siklus Hidup Request

Satu request yang diprofilkan:

1. **Sebelum profiling dimulai**, kelas entri memeriksa path: jika kena path report, halaman report langsung dikembalikan; jika kena path aset, aset statisnya langsung dikembalikan. Kedua path ini tidak diprofilkan, dan keduanya tidak masuk ke alur di bawah.
2. `XhprofProfiler::isEnabled()` membaca `enable` dari konfigurasi; kalau profiling mati atau ada ekstensi yang hilang, seluruh blok dilewati.
3. `Xhprof::xhprofStart()` → `XhprofProfiler::start()` → `xhprof_enable(XHPROF_FLAGS_NO_BUILTINS + XHPROF_FLAGS_CPU + XHPROF_FLAGS_MEMORY)`.
4. Logika bisnis berjalan.
5. `finally { Xhprof::xhprofStop(); }` → `xhprof_disable()`, lalu `XHProfRunsDefault::save_run()` menulis ke Redis. Memakai `finally` dan bukan pernyataan biasa, supaya exception yang dilempar tetap membersihkan status profiling dan menyimpan run-nya.
6. Browser membuka halaman report; `Xhprof::index()` membaca kembali datanya dari Redis dan merendernya.

![Siklus hidup](./images/lifecycle.svg)

| Framework | Profiling mulai | Profiling berakhir |
|-----------|-----------------|----------------|
| webman / Laravel / ThinkPHP / Hyperf | Masuk middleware (`process()` / `handle()`) | `finally` |
| Yii3 / Slim 4 | PSR-15 `process()` | `finally` |
| Symfony | `kernel.request` (prioritas 10000) | `kernel.response` (prioritas -10000), plus cadangan shutdown |
| WordPress | `plugins_loaded` | `shutdown` |
| Joomla | `onAfterInitialise` | `onAfterRespond`, plus cadangan shutdown |
| Drupal | `http_middleware` (prioritas 1000, terluar) | `finally` |
| PHP murni (tanpa framework) | Satu baris `XhprofBootstrap::start()` di atas berkas entri | Shutdown proses (`register_shutdown_function`), plus `stop()` untuk berhenti lebih awal |
| Yii2 | `EVENT_BEFORE_REQUEST` | `EVENT_AFTER_REQUEST` (dipicu sebelum respons dikirim), plus cadangan shutdown |

---

## Struktur Proyek

```
xhprof-webman/
├── src/
│   ├── Core/                     # Tanpa ketergantungan framework: kontrak, halaman report, Redis, aset
│   │   ├── Contract/             # 5 antarmuka kontrak
│   │   ├── XhprofLib/            # rendering laporan dan penyimpanan run (dari phacility/xhprof)
│   │   ├── Xhprof.php            # fasad statis: bootstrap() / index()
│   │   ├── XhprofProfiler.php    # xhprof_enable/disable dan konfigurasi
│   │   ├── StaticController.php  # aset statis /xhprof-assets
│   │   ├── MiddlewareTrait.php   # pembungkus profiling bersama untuk Laravel / ThinkPHP
│   │   └── RedisAdapterTrait.php # implementasi adapter Redis bersama
│   ├── Webman/ Laravel/ Thinkphp/ Hyperf/            # 4 framework yang sudah ada
│   ├── Yii3/ Symfony/ Slim/ Wordpress/ Joomla/ Drupal/   # 6 framework baru
│   ├── Yii2/                     # Yii2: kelas entri BootstrapInterface dan 5 adapter
│   ├── Native/                   # PHP murni (tanpa framework): kelas entri dan 5 adapter
│   └── html/                     # aset halaman report (css / js / images / pet.svg ikon situs dan ikon merek)
├── wordpress/                    # berkas bootstrap mu-plugin (dengan header plugin)
├── joomla/                       # plugin Joomla (CMSPlugin + manifes)
├── drupal/xhprof/                # modul Drupal standar (info / routing / services + controller)
├── tools/contracts/              # loop verifikasi mandiri: signature dan semantik terhadap paket framework asli (`legacy-symfony64/` dan `legacy-symfony8/` adalah dua leg versi lama)
├── tools/i18n/                   # rantai alat terjemahan untuk README dan ketiga SVG (generate / check / selftest)
├── docs/i18n/                    # 12 hasil terjemahan (Inggris, Korea, Rusia, Jerman, Prancis, Spanyol, Portugis, Arab, Hindi, Bengali, Indonesia, Jepang)
├── tests/                        # PHPUnit: test adapter, test wiring, test Core, paritas struktural di 14 README
├── demo/                         # demo docker compose (entri PHP murni, lihat halaman report tanpa memasang apa pun)
└── docs/images/                  # diagram README
```

Kecuali Drupal, setiap direktori `src/<Fw>/` memiliki bentuk yang sama:

```
src/<Fw>/
├── Adapter/{Request,Response,Config,Redis,Log}Adapter.php
├── <EntryClass>.php
└── config/xhprof.php             # 19 key konfigurasi yang sama seperti framework lain
```

`src/Drupal/` adalah satu-satunya pengecualian: ia tidak punya direktori `config/` — konfigurasinya berada di config bertipe tingkat modul (`drupal/xhprof/config/install/xhprof.settings.yml`).

---

## Verifikasi dan Keterbatasan yang Diketahui

**Apa yang sudah dibuktikan secara mekanis**

| Butir | Caranya |
|------|-----|
| Perilaku adapter dan wiring kelas entri | `tests/Unit/Adapter/*Test.php`: aktif → tersimpan / nonaktif → tidak tersimpan / exception bisnis → tetap tersimpan lewat `finally` |
| Kedua belas framework berbagi satu set key konfigurasi | tes paritas konfigurasi (set key, bukan byte per byte; komentar boleh berbeda) |
| Kedua README saling mencerminkan | tes paritas README: membandingkan urutan judul `##` / `###` dan jumlah blok kode |
| Metode yang dipanggil adapter benar-benar ada | loop verifikasi `tools/contracts/` (job CI tersendiri, **tiga leg**: leg utama memasang paket terbaru tiap framework, proyek terpisah `tools/contracts/legacy-symfony64` menjalankan case Symfony yang sama terhadap 6.4, dan leg ketiga, `tools/contracts/legacy-symfony8`, menjalankan Symfony 8.1 + Laravel 13 (PHP 8.6)): memasang paket framework asli (`drupal/core` asli untuk Drupal, dua paket rilis CMS asli untuk Joomla) dan memastikan lewat reflection bahwa setiap metode / konstanta / fungsi global ada **untuk sepuluh framework yang masuk loop** (Slim / Symfony / Yii3 / Yii2 / Joomla / WordPress / Drupal / Laravel / Webman / ThinkPHP); PHP murni / Hyperf tidak masuk loop, masing-masing dengan alasan berbeda — lihat di bawah |
| Semantik adapter | Loop yang sama menginstansiasi objek request dan response asli lalu menjalankan adapter-nya, dengan dua invarian: `uri()` tidak membawa scheme/host, dan `withHeaders()` tetap berlaku setelah `file()`. Jumlah SKIP loop adalah konstanta beku (2 di leg utama, 0 di leg 6.4, 0 di leg 8) dan keduanya ada di Joomla: jalur baca asli `#__extensions.params` dan bentuk installer, keduanya butuh database atau installer untuk dijalankan; selain itu setiap case punya batas bawah jumlah asersi yang dibekukan per leg (mencegah penyusutan lewat penyuntingan: early return atau pembungkusan kondisional yang menjalankan lebih sedikit asersi padahal statusnya tetap PASS akan merah) |


**Baseline tes**: PHPUnit menjalankan 1216 tests pada PHP 8.5.6 dan PHP 8.6.1, phpstan tidak melaporkan error; matriks tes CI mencakup 8.2–8.6, sedangkan lint dan smoke PHP 8.0 mencakup 8.0–8.6.

**Tidak diverifikasi otomatis (jangan baca ini sebagai «semuanya sudah tercakup»)**

| Butir | Kenapa tidak |
|------|---------|
| **Wiring** setiap framework (apakah hook-nya benar-benar terpasang, apakah event-nya benar-benar menyala) | Unit test memakai stub; wiring saat ini hanya bisa dipastikan lewat smoke test manual |
| Dua sub-item Joomla yang tersisa | Dua hal yang masih belum terjangkau loop, dan keduanya karena alasan yang sama (butuh database atau installer): jalur baca asli `#__extensions.params` (`PluginHelper::getPlugin()` → `bootPlugin()`) dan bentuk installer (namespacemap tertulis, `bootPlugin()` menemukan kelasnya) |
| Konfigurasi otomatis `kernel.event_subscriber` Symfony | Membutuhkan kompilasi container asli |
| Cakap-silang state statis di proses berjalan lama | **Sudah diisolasi per coroutine**: state render per request, saat backend berada dalam konteks coroutine, disimpan ke dalam Context milik lingkungan itu (Hyperf / workerman terdeteksi otomatis, lihat `Xhprof::coroutineContextClass()`); di luar bentuk coroutine ia tetap memakai statis tingkat proses (FPM memang satu proses per request). Verifikasi: Hyperf lewat tes coroutine yang benar-benar menyerahkan kendali; coroutine workerman dipatok di kartu Webman pada loop verifikasi memakai server asli + dua request TCP asli yang saling berselang-seling (selagi A ditangguhkan, B merender satu halaman penuh, dan saat A bangun ia tetap memegang run / bahasa / kolom metrik miliknya sendiri) |
| Cakap-silang **sampling** di bawah coroutine Hyperf yang bersamaan | ekstensi xhprof dan sakelar sampling keduanya tingkat proses: ketika dua coroutine di worker yang sama berselang-seling di titik I/O, yang lebih dulu `stop` mengambil datanya (`stop` kedua adalah no-op idempoten), run yang selesai belakangan dibuang dan run yang tersimpan mencampur rekaman eksekusi kedua coroutine. State render sudah diisolasi (baris di atas); state sampling tidak bisa (semantik ekstensi). Bila butuh data yang bersih, ketatkan `sample_rate` atau matikan sampling untuk skenario itu |
| Cakap-silang state statis di bawah Laravel Octane (Swoole) | Pohon dependensi Octane tidak memuat workerman/workerman, jadi `Workerman\Coroutine` secara struktural tidak ada dan backend sisi Webman tidak bisa dipakai ulang; yang dibutuhkan Octane adalah backend ketiga, `\Swoole\Coroutine::getContext()` (sekitar 10 baris plus satu cabang `class_exists`), dan baru akan dikerjakan setelah ada lingkungan Swoole |
| I/O Redis asli, rendering browser, overhead profiling di bawah beban nyata | I/O Redis asli **kini ada di dalam loop** (`cases/Redis.php`: phpredis asli + permintaan Slim asli dari awal sampai akhir — permintaan → penyimpanan → halaman daftar → halaman laporan); rendering browser dan overhead di bawah beban nyata tetap di luar cakupan unit test dan loop |
| Signature dan semantik adapter untuk PHP murni / Hyperf | keduanya tidak masuk loop verifikasi (loop mencakup sepuluh framework), dengan alasan yang berbeda: **PHP murni tidak punya paket pihak ketiga untuk dipasang** — loop membandingkan terhadap paket framework asli, dan untuk PHP murni paket itu tidak ada, jadi semantik adapter-nya dicakup oleh `tests/Unit/Adapter/NativeTest.php` lewat superglobal asli dan uji bolak-balik `php -S` sungguhan (permukaan observasi yang lebih kuat daripada CLI milik loop); **Hyperf bisa dipasang tetapi tidak bisa berjalan di sana**: benar-benar memanggil `Context::set()` melempar `Class "Swoole\Coroutine" not found` — CI loop hanya memasang xhprof+redis, dan runtime coroutine ext-swoole yang hilang adalah **prasyarat berjalan**, bukan masalah kemampuan dipasang, jadi stub-nya tetap ditulis tangan di dalam paket, di `tests/Stubs/framework-stubs.php`, tanpa pembandingan dengan paket asli |

**Daftar periksa smoke manual (tiga langkah per framework)**

| Langkah | Tindakan | Yang diharapkan |
|------|--------|----------|
| 1 | Pasang kelas entri seperti dijelaskan di "Konfigurasi Framework" | Tidak ada error |
| 2 | Buka URL aplikasi mana pun | Panjang key `xhprof:run_id` di Redis naik 1 |
| 3 | Buka `/xhprof` | Halaman report ter-render dengan gayanya; `/xhprof-assets/js/xhprof_report.js` mengembalikan 200 |

**Smoke test PHP murni**: jalankan server bawaan dengan `php -S 127.0.0.1:8000 -t public public/index.php` (langkah 4 di "PHP murni"), lalu lakukan ketiga langkahnya — halaman report dan aset berada di **proses yang sama** dengan request bisnis, jadi langkah 3 bisa langsung diverifikasi.

**Keterbatasan yang diketahui: `request_uri` yang ditampilkan di daftar tidak punya port**

Kontrak `host()` berarti "hanya host, tanpa port" (R-2), dan kedua belas framework mematuhinya — hanya implementasinya yang berbeda: `getHost()` dari PSR-7 tidak pernah membawa port, Joomla / WordPress memotongnya sendiri dengan `parse_url`, dan Webman / ThinkPHP butuh argumen ketat `host(true)` (nilai default mengembalikan header `Host` apa adanya, termasuk port). `request_uri` yang ditampilkan di daftar disusun sebagai `host() . uri()` (`src/Core/XhprofLib/Utils/XHProfRunsDefault.php`), jadi pada port non-standar (misalnya `:8080`) **teks** baris itu tidak menampilkan port. **Tautannya sendiri tidak terpengaruh**: tautan di daftar dan di laporan semuanya dibuat `XhprofLib::report_url()` sebagai URL relatif (hanya path + query), membuka halaman yang benar, dan tidak bergantung pada `host()`.

**`assets_url` kini mendukung prefiks khusus**

Prefiks aset bukan lagi konstanta yang di-hardcode: `src/Core/StaticController.php` mencocokkan path aset dengan opsi `assets_url` (default `/xhprof-assets`, garis miring di akhir opsional). Keterbatasan yang tersisa saat deployment di subdirektori adalah keterbatasan Drupal di bawah. **Kedua belas framework mengikuti opsi ini**: sebelas kelas entri memintas jalur aset sendiri sebelum profiling dimulai dan melayaninya, sedangkan Drupal melayani prefiks default lewat route modul + controller dan menyerahkan prefiks kustom ke middleware. **Batas**: Laravel, Hyperf, Webman, dan ThinkPHP tidak lagi perlu controller atau route — middleware berjalan lebih dulu, jadi controller dan dua route yang didaftarkan menurut petunjuk lama hanya tertutupi: tidak error dan tidak pernah lagi tersentuh.

**Keterbatasan yang diketahui: penjaga path gagal kalau Drupal berada di subdirektori**

Kalau Drupal dipasang di bawah subdirektori (misalnya `/sites/app/xhprof`), penjaga path tidak bisa mencocokkan URI yang membawa base path, sehingga perilakunya jatuh kembali ke "diprofilkan tetapi tidak disimpan" (dengan konfigurasi default, `ignore_url_arr` yang menangkapnya).

**Kompatibilitas Symfony 6.4**

Kompatibilitas Symfony 6.4 sudah diukur (dari situlah dua over-fit yang tak terlihat di 7.4 diperbaiki: properti `Request` tidak membawa deklarasi tipe native di 6.4, dan charset yang ditambahkan `prepare()` berbeda huruf besar-kecilnya). **Ketiga leg berjalan di CI**: leg utama 7.x, proyek terpisah `tools/contracts/legacy-symfony64`, yang menjalankan file case yang sama tanpa menyalinnya, dan leg `tools/contracts/legacy-symfony8` (Symfony 8.1 + Laravel 13, PHP 8.6) — dan ketiganya juga ada di gate tag.

---

## Penulis

[erik](https://erik.xyz)

Paket ini dirilis dengan lisensi MIT (lihat `LICENSE`); `src/Core/XhprofLib/**`, `src/html/js/xhprof_report.js`, dan `src/html/css/xhprof.css` berasal dari [phacility/xhprof](https://github.com/phacility/xhprof) (Apache-2.0) dan tetap tunduk pada ketentuannya; daftar pustaka front-end pihak ketiga ada di `NOTICE`.

## Dukung Open Source

<p align="center">
  <img src="../../../docs/weixinpay.png" alt="WeChat Pay" width="130" height="130" title="WeChat Pay" />
  <img src="../../../docs/alipay.png" alt="Alipay" width="130" height="130" title="Alipay" />
</p>

---

Plugin ini merujuk pada [phacility/xhprof](https://github.com/phacility/xhprof) dan [xiexianbo123/xhprof](https://github.com/xiexianbo123/xhprof).

<!-- pet-expressions:start -->
## Ekspresi hewan peliharaan proyek · nyala kecil

- ![Senyum](../../../docs/pet-expressions/smile.svg) **Senyum** `:emoji-smile:`
- ![Kegembiraan](../../../docs/pet-expressions/joy.svg) **Kegembiraan** `:emoji-joy:`
- ![Menangis](../../../docs/pet-expressions/cry.svg) **Menangis** `:emoji-cry:`
- ![Murung](../../../docs/pet-expressions/depressed.svg) **Murung** `:emoji-depressed:`
- ![Ketakutan](../../../docs/pet-expressions/terrified.svg) **Ketakutan** `:emoji-terrified:`
- ![Marah](../../../docs/pet-expressions/angry.svg) **Marah** `:emoji-angry:`
- ![Genit](../../../docs/pet-expressions/coquettish.svg) **Genit** `:emoji-coquettish:`
- ![Imut](../../../docs/pet-expressions/cute.svg) **Imut** `:emoji-cute:`
- ![Menyenangkan](../../../docs/pet-expressions/pleasing.svg) **Menyenangkan** `:emoji-pleasing:`
- ![Mengetuk](../../../docs/pet-expressions/knocking.svg) **Mengetuk** `:emoji-knocking:`
- ![Facepalm](../../../docs/pet-expressions/facepalm.svg) **Facepalm** `:emoji-facepalm:`
- ![Menjulurkan lidah](../../../docs/pet-expressions/tongue.svg) **Menjulurkan lidah** `:emoji-tongue:`

> 12 bentuk ekspresi berwarna dan beranimasi: Senyum / Kegembiraan / Menangis / Murung / Ketakutan / Marah / Genit / Imut / Menyenangkan / Mengetuk / Facepalm / Menjulurkan lidah. Setiap SVG membawa ekspresinya sendiri, efek emosi, dan animasi keseluruhan, serta menghormati `prefers-reduced-motion`.

Dalam kode, gunakan `ErikWang2013\Xhprof\Core\Mascot`: `Mascot::svg()` mengembalikan bentuk default, `Mascot::form('smile')` mengembalikan ekspresi bernama, dan `Mascot::forms()` mencantumkan `default` serta 12 ekspresi dengan nama Tionghoa/Inggris dan shortcode.
<!-- pet-expressions:end -->

<!-- assets-license:start -->
## Lisensi Aset Visual

Hewan peliharaan proyek, gambar, ikon, dan ekspresi (termasuk file SVG / PNG di `docs/pet-expressions/`) **bukan aset open-source**. Semua hak dilindungi oleh penulis. Tanpa izin tertulis sebelumnya, dilarang menyalin, memodifikasi, mendistribusikan ulang, mengirimkan secara publik, atau menggunakan secara komersial; penggunaan komersial memerlukan lisensi komersial. Lihat [ASSETS-LICENSE.md](../../../ASSETS-LICENSE.md); kontak: **erik@erik.xyz**.

> Bagian kode tetap berada di bawah `LICENSE` repositori; aset pihak ketiga (misalnya Go Gopher yang ditandai secara eksplisit) tetap memakai lisensi aslinya.
<!-- assets-license:end -->
