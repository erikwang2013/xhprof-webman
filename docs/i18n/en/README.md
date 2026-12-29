[中文](../../../README.md) · **English** · [한국어](../ko/README.md) · [Русский](../ru/README.md) · [Deutsch](../de/README.md) · [Français](../fr/README.md) · [Español](../es/README.md) · [Português](../pt/README.md) · [العربية](../ar/README.md) · [हिन्दी](../hi/README.md) · [বাংলা](../bn/README.md) · [Bahasa Indonesia](../id/README.md) · [日本語](../ja/README.md)

# XHProf Performance Profiler

![PHP](https://img.shields.io/badge/PHP-%3E%3D%208.0-777bb4) ![CI](https://github.com/erikwang2013/xhprof-webman/actions/workflows/ci.yml/badge.svg) ![Release](https://img.shields.io/github/v/release/erikwang2013/xhprof-webman) ![License](https://img.shields.io/badge/license-MIT-blue)

A code performance profiling plugin compatible with webman / Laravel / ThinkPHP / Hyperf / Yii2 / Yii3 / Symfony / Slim 4 / WordPress / Joomla / Drupal and native PHP (no framework).

Collects profiling data via the xhprof extension and stores it in Redis. Developers can quickly access performance analysis reports through a browser to identify code performance bottlenecks.

![Project pet: a little flame](../../../docs/images/pet.svg)

The same little flame is also the report page's site icon, the top-left brand icon and the tables' sort icons (`src/html/pet.svg`, `src/html/images/sort_*.svg`, served under the `assets_url` prefix).

**Request Log**

![Request Log](images/runs-list.png)

**Single run report**

![Single run report](images/run-report.png)

**Comparing two runs** — in the Request Log list tick exactly two rows (one checkbox per row, select-all in the header) and click "Compare selected" to open the diff view. The two sides are ordered by time (run1 = the earlier run, run2 = the later one, independent of how the list is currently sorted); colours mean improvement / regression "from run1 to run2", and the in-page "Invert" link swaps the sides at any time.

**Export for machines** — the report page's action bar offers JSON / CSV export (available for a single run, a comparison and an aggregate view); `?format=json` without a `run` parameter returns the **runs list as JSON** (each entry with its run_id, request metadata and the list-scope header figures), so a monitoring script or dashboard can pick up run ids without parsing HTML. An export request carrying `symbol=` returns 400 — export has no single-function view, and quietly handing back a full flat table would be worse than an error.

## Requirements

- PHP >= 8.0 (CI covers 8.0–8.6)
- xhprof extension
- redis extension
- Redis server

## Compatible Frameworks and Minimum Versions

| Framework | Minimum version | Minimum PHP | Entry class | How to mount |
|-----------|----------------|-------------|-------------|--------------|
| webman | `workerman/webman ^2.1` | 8.0 | `Webman\XhprofMiddleware` | Register global middleware in `config/middleware.php` |
| Laravel | `laravel/framework ^9.0\|^10.0\|^11.0\|^12.0\|^13.0` | 8.0 | `Laravel\Middleware` | On 11+ append via `->withMiddleware()` in `bootstrap/app.php`; on 10 and below register global middleware in `app/Http/Kernel.php` |
| ThinkPHP | `topthink/framework ^6.0\|^8.0` | 8.0 | `Thinkphp\Middleware` | Register global middleware in `app/middleware.php` |
| Hyperf | `hyperf/framework ^3.0` | 8.0 | `Hyperf\Middleware` | Auto-registered via ConfigProvider |
| Yii3 | `yiisoft/middleware-dispatcher ^5.0` | 8.1 | `Yii3\XhprofMiddleware` | Register in `config/web/di/application.php`, must be first in the middleware list |
| Symfony | `symfony/http-kernel ^6.4\|^7.0\|^8.0` | 8.1 (6.4) / 8.2 (7.x) / 8.4 (8.x) | `Symfony\XhprofListener` | Add the `kernel.event_subscriber` tag in `config/services.yaml` |
| Slim 4 | `slim/slim ^4.12` | 8.0 | `Slim\XhprofMiddleware` | `$app->add(...)`, must be added last |
| WordPress | 6.4+ | 8.0 | `Wordpress\XhprofPlugin` | Copy into `wp-content/mu-plugins/` |
| Joomla | 4.4 / 5.x | 8.1 | `Joomla\Extension\Xhprof` | Copy into `plugins/system/`, install via Discover |
| Drupal | 10.x / 11.x | 8.1 (10.x) / 8.3 (11.x) | `xhprof` module (`Drupal\XhprofMiddleware`) | Standard module, just enable it |
| Native PHP (no framework) | — (no external package) | 8.0 | `Native\XhprofBootstrap` | One line at the top of the entry file, `XhprofBootstrap::start()`, no controller or route to register |
| Yii2 | `yiisoft/yii2 ^2.0` | 8.0 | `Yii2\XhprofBootstrap` | Register in the `bootstrap` array of `config/web.php`, no controller or route to register |

Entry classes all live under the `ErikWang2013\Xhprof\` namespace prefix (omitted above). None of the twelve needs you to register a controller or a route: the entry class serves the report page and the static assets itself (in Drupal's case, the module route does).

This package declares `php >= 8.0`, but the `yiisoft/*` components Yii3 relies on require **PHP 8.1+**, so **Yii3 is not usable on PHP 8.0**; Symfony 7.x and Drupal 11.x likewise need a higher PHP version. Step-by-step setup is in "Framework Configuration" below.

## Installation

Install the xhprof extension from PECL (2.3.x as of PHP 8):

```sh
pecl install xhprof
```

Add xhprof configuration in php.ini:

```ini
[xhprof]
extension=xhprof.so
xhprof.output_dir=/tmp/xhprof
```

Install via Composer:

```sh
composer require aaron-dev/xhprof-webman
```

### Quick Start

The shortest path in three steps:

1. **Install the extension** — `pecl install xhprof`, and add an `[xhprof]` section to php.ini (`extension=xhprof.so`, `xhprof.output_dir=/tmp/xhprof`).
2. **Start Redis** — `redis-server --daemonize yes`, or use an instance you already have (connection settings go in the `redis` sub-array of each framework's `config/xhprof.php`).
3. **Wire it up and open the report page** — `composer require aaron-dev/xhprof-webman`, mount the entry class in any one framework following "Framework Configuration", then make one business request and open `http://<your site>/xhprof`.

> **Don't want to install anything?** `demo/` ships an out-of-the-box docker compose demo (native PHP entry, no framework): `cd demo && docker compose up -d`, then open `http://127.0.0.1:8080/xhprof` for a real report page; see `demo/README.md`.

### Troubleshooting

| Symptom | Check first |
|---------|-------------|
| The report page is blank and the list has no runs | Is `enable` `true`; was `sample_rate` set to `0` (then only requests carrying the `X-Xhprof-Token` header are sampled); is `<key_prefix>:run_id` empty in Redis |
| The report page returns 403 / 401 | 403: `ip_allowlist` is blocking the current IP (or the request IP came from a forwarding header while `trusted_proxies` is empty), or `auth_token` is configured and the URL carries no `?token=`; 401 with a browser credential prompt: `auth_basic` is configured and the username/password entered do not match |
| Errors about connecting to Redis | Is the redis extension installed (`php -m` lists `redis`), is Redis running, do the `redis` sub-array's host / port / password / database match the instance |
| The extension is installed but business requests are not stored | Is the entry class really mounted (see "Framework Configuration"); does the request path hit `ignore_url_arr`; has `max_runs_per_minute` hit its ceiling (nothing is sampled until the next minute) |
| The report page opens but its CSS/JS 404s | Does the `assets_url` prefix match the deployed path; does the reverse proxy forward that prefix to the application too |

---

## Framework Configuration

### Webman

**1. Register global middleware** — `config/middleware.php`:

```php
return [
    '' => [
        ErikWang2013\Xhprof\Webman\XhprofMiddleware::class,
    ],
];
```

**2. Report page and static assets** — **no controller or route registration needed**: before sampling starts the middleware inspects the request path; a hit on the report path `/xhprof` returns the report page, and a hit on the asset path (prefix read from the `assets_url` option, default `/xhprof-assets`) serves the static asset directly.

**3. Configuration** — See `config/plugin/aaron-dev/xhprof/xhprof.php`.

---

### Laravel

**1. Register middleware** — on Laravel 11 and later (the slim skeleton no longer has `app/Http/Kernel.php`) in `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->append(\ErikWang2013\Xhprof\Laravel\Middleware::class);
})
```

On Laravel 10 and below you still append `\ErikWang2013\Xhprof\Laravel\Middleware::class` to the `protected $middleware` array in `app/Http/Kernel.php`.

**2. Report page and static assets** — **no controller or route registration needed**: before sampling starts the middleware inspects the request path; a hit on the report path `/xhprof` returns the report page, and a hit on the asset path (prefix read from the `assets_url` option, default `/xhprof-assets`) serves the static asset directly.

**3. Publish config**:

```sh
php artisan vendor:publish --tag=xhprof-config
```

Config file at `config/xhprof.php`. Laravel supports auto-discovery of ServiceProvider.

**4. CLI and queues** (turn `sample_cli` on first when you need it; off by default) — both entry points without an HTTP request run inside a sampling window:

- **Queue workers**: in `AppServiceProvider::boot()`, wire the four events to the package listener — one window per message, so long-running workers are covered:

```php
use ErikWang2013\Xhprof\Laravel\XhprofQueueListener;
use Illuminate\Queue\Events\{JobProcessing, JobProcessed, JobFailed, JobExceptionOccurred};

Event::listen(JobProcessing::class, [XhprofQueueListener::class, 'onJobProcessing']);
Event::listen(JobProcessed::class, [XhprofQueueListener::class, 'onJobProcessed']);
Event::listen(JobFailed::class, [XhprofQueueListener::class, 'onJobFailed']);
Event::listen(JobExceptionOccurred::class, [XhprofQueueListener::class, 'onJobExceptionOccurred']);
```

- **Artisan commands**: `xhprof:profile` is registered by the package automatically (Laravel auto-discovers the ServiceProvider) — use it as-is:

```sh
php artisan xhprof:profile "migrate --force"
```

- **Custom scripts / scheduled tasks**: for non-artisan entry points (your own PHP scripts, closure tasks) wrap the body:

```php
\ErikWang2013\Xhprof\Laravel\XhprofCli::start();
try { /* your logic */ } finally { \ErikWang2013\Xhprof\Laravel\XhprofCli::stop(); }
```

Windows open and close per task (a synchronously dispatched child job nests, so only the outermost task is recorded), and a stored run's `request_uri` is recorded as `cli:<script name>`.

---

### ThinkPHP

**1. Register middleware** — `app/middleware.php`:

```php
return [
    \ErikWang2013\Xhprof\Thinkphp\Middleware::class,
];
```

**2. Report page and static assets** — **no controller or route registration needed**: before sampling starts the middleware inspects the request path; a hit on the report path `/xhprof` returns the report page, and a hit on the asset path (prefix read from the `assets_url` option, default `/xhprof-assets`) serves the static asset directly.

**3. Configuration** — Copy `vendor/aaron-dev/xhprof-webman/src/Thinkphp/config/xhprof.php` to project `config/xhprof.php`. The adapter reaches Redis through ThinkPHP's `Cache::store('redis')`, so you also need a `redis` store in `config/cache.php` under `stores` (`'type' => 'redis'`, host/port for your environment); a clean ThinkPHP 8 project only ships a `file` store, and without it the plugin silently skips saving.

**Verified**: after following the three steps above in a clean ThinkPHP 8.1.4 project, `php think service:discover` exits 0, business requests are saved and the `/xhprof` report page works, with no conflict with the framework's global helper functions.

---

### Hyperf

**1. Middleware auto-registration** — ConfigProvider automatically adds middleware to the HTTP middleware queue.

**2. Report page and static assets** — **no controller or route registration needed**: before sampling starts the middleware inspects the request path; a hit on the report path `/xhprof` returns the report page, and a hit on the asset path (prefix read from the `assets_url` option, default `/xhprof-assets`) serves the static asset directly.

**3. Publish config**:

```sh
php bin/hyperf.php vendor:publish aaron-dev/xhprof-webman
```

Config output at `config/autoload/xhprof.php`.

---

### Yii3

**1. Register the middleware** — `config/web/di/application.php`:

```php
use ErikWang2013\Xhprof\Yii3\XhprofMiddleware;
use Yiisoft\Middleware\Dispatcher\MiddlewareDispatcher;

return [
    MiddlewareDispatcher::class => [
        'class' => MiddlewareDispatcher::class,
        // the first element is the outermost middleware (runs first, finishes last)
        'withMiddlewares()' => [[
            XhprofMiddleware::class,
            // ... other middlewares
        ]],
    ],
];
```

Two easy mistakes (both measured):

- **Do not** write `'__construct()' => ['middlewares' => [...]]`: `MiddlewareDispatcher::__construct()` accepts only a `MiddlewareFactory` and an optional `EventDispatcherInterface` — there is **no** `middlewares` parameter. The middleware list can only be injected through the **instance method** `withMiddlewares()`.
- **Do not** put an instance (`new XhprofMiddleware(...)`) into `withMiddlewares()`: definitions accept only a class-string, an array definition, or a callable. With an instance, registration reports nothing and `dispatch()` throws a `TypeError` (`MiddlewareFactory::create()` is typed `callable|array|string`).

**2. Report page and static assets** — **no controller or route registration needed**: `XhprofMiddleware` is a PSR-15 middleware. Before profiling starts it inspects the request path: a hit on the report path `/xhprof` returns the report page immediately, and a hit on the asset path (default prefix `/xhprof-assets`) returns the static asset directly. The report page response carries an explicit `Content-Type: text/html; charset=UTF-8` from the entry class: PSR-7 responses have no default and Yii3's response sender does not add one, so without it browsers render the HTML report as plain text.

**3. Configuration** — defaults live in the package at `src/Yii3/config/xhprof.php`; see "Configuration Reference" for the fields. To override them, inject `$config` through DI:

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

The `redis` sub-array is Yii3-specific: when no `CacheInterface` is injected, the middleware uses it to talk to phpredis directly. `assets_url` may be any prefix: the report page's CSS/JS links and `StaticController` read the same option (default `/xhprof-assets`). The remaining limitations under a subdirectory deployment are in [Verification and Known Limitations](#verification-and-known-limitations).

**4. Version requirement** — the `yiisoft/*` components Yii3 relies on require PHP >= 8.1. Although this package declares `php >= 8.0`, the Yii3 integration cannot be used on PHP 8.0.

---

### Symfony

**1. Register the event subscriber** — `config/services.yaml`:

```yaml
services:
    ErikWang2013\Xhprof\Symfony\XhprofListener:
        tags:
            - { name: kernel.event_subscriber }
```

**2. Report page and static assets** — **no controller or route registration needed**: before profiling starts the listener inspects the request path: a hit on the report path `/xhprof` returns the report page immediately, and a hit on the asset path (default prefix `/xhprof-assets`) returns the static asset directly.

**3. Configuration** — defaults live in the package at `src/Symfony/config/xhprof.php`; see "Configuration Reference" for the fields.

**4. Sub-requests and exception fallback** — it listens on `kernel.request` (priority 10000) and `kernel.response` (priority -10000). `isMainRequest()` filters out ESI/fragment sub-requests, which would otherwise stop profiling too early; an idempotent `register_shutdown_function` is also registered when the request starts — if HttpKernel rethrows an exception, `kernel.response` never fires, and without that fallback the profiling state would leak into the next request.

---

### Slim 4

**1. Register the middleware** — `public/index.php`:

```php
use ErikWang2013\Xhprof\Slim\XhprofMiddleware;

$app->addRoutingMiddleware();

// must be added last: Slim's middleware stack is LIFO, added later = further out = runs first
$app->add(new XhprofMiddleware(
    $app->getResponseFactory()
));
```

The remaining three constructor arguments are all optional; omit them to use the packaged defaults:

- Argument 2, `array $config`: your config array, merged over the packaged `src/Slim/config/xhprof.php` with `array_replace` (whole-value replacement — list keys such as `ignore_url_arr` are never merged recursively).
- Argument 3, `CacheInterface $cache`: omitted, it lazily does `new \Redis()` (the constructor deliberately never touches ext-redis, so a missing extension does not blow up while the adapter is being built). To inject your own connection pass `new \ErikWang2013\Xhprof\Slim\Adapter\RedisAdapter($redis)`, or any object implementing `ErikWang2013\Xhprof\Core\Contract\CacheInterface`.
- Argument 4, `LoggerInterface $logger`: omitted, it is `new \ErikWang2013\Xhprof\Slim\Adapter\LogAdapter()` and **logs are silently discarded** (Slim ships no PSR-3 logger). To record them pass `new LogAdapter($psrLogger)`, where `$psrLogger` is a PSR-3 logger you already have.

**Do not write `$app->add(XhprofMiddleware::class)`**: Slim's `CallableResolver` turns that class string into `new XhprofMiddleware($container)` — passing only the container, and deferring resolution until request time. The result is that `add()` reports nothing and the first request throws a `TypeError` — the hardest failure mode to diagnose. Always use the explicit `new` above.

**2. Report page and static assets** — **no controller or route registration needed**: before profiling starts the middleware inspects the request path: a hit on the report path `/xhprof` returns the report page immediately, and a hit on the asset path (default prefix `/xhprof-assets`) returns the static asset directly.

**3. Configuration** — defaults live in the package at `src/Slim/config/xhprof.php`; see "Configuration Reference" for the fields.

**4. Mounting order** — Slim's middleware stack is LIFO (measured with two middlewares, the execution order is `B:before → A:before → A:after → B:after`): the later you `add()`, the further out it sits and the earlier it runs. So xhprof must be added **last**, and **after `addRoutingMiddleware()`** — otherwise `/xhprof` is not in the routing table, RoutingMiddleware throws `HttpNotFoundException` first, and the request never reaches the middleware. The report page response carries an explicit `Content-Type: text/html; charset=UTF-8` from the entry class: PSR-7 responses have no default and Slim's `ResponseEmitter` does not add one, so without it browsers render the HTML report as plain text.

---

### WordPress

**1. Install the mu-plugin** — copy the bootstrap file from the package into `wp-content/mu-plugins/`:

```sh
cp vendor/aaron-dev/xhprof-webman/wordpress/xhprof-webman.php wp-content/mu-plugins/
```

`wordpress/xhprof-webman.php` carries a plugin header and boots `Wordpress\XhprofPlugin`. mu-plugins are loaded automatically — nothing to enable in wp-admin.

**2. Report page and static assets** — **no controller or route registration needed**: before profiling starts the entry class inspects the request path: a hit on the report path `/xhprof` returns the report page immediately, and a hit on the asset path (default prefix `/xhprof-assets`) returns the static asset directly.

**3. Configuration** — defaults live in the package at `src/Wordpress/config/xhprof.php`; see "Configuration Reference" for the fields. Use `ignore_url_arr` to exclude high-frequency paths such as `wp-cron.php` and `admin-ajax.php`.

To override configuration (Redis address, `auth_token`, …) define a constant in `wp-config.php` (the mu-plugin loads late enough that the constant is already available):

```php
define('XHPROF_WEBMAN_CONFIG', [
    'auth_token' => 'your-token',
    'redis' => ['host' => '127.0.0.1', 'port' => 6379, 'password' => '', 'database' => 0],
]);
```

Alternatively hook the `xhprof_webman_config` filter (from a theme or plugin): it is applied on top of the constant, with the same array shape.

**4. A structural limit of the profiling window** — the window is `plugins_loaded` → `shutdown`, which **does not include** the `wp-settings.php` bootstrap or plugin loading itself. That is a structural limit of WordPress: work done in that phase cannot be profiled.

---

### Joomla

**1. Install the plugin** — copy the package's `joomla/` directory into the site's `plugins/system/xhprof/`:

```sh
cp -r vendor/aaron-dev/xhprof-webman/joomla/ plugins/system/xhprof/
```

The package's `joomla/` directory *is* the plugin: the `xhprof.xml` manifest, `services/provider.php`, and `src/Extension/Xhprof.php`. The entry class is `ErikWang2013\Xhprof\Joomla\Extension\Xhprof` (a `CMSPlugin`). After copying, run Discover under "System → Manage → Extensions → Discover" and install/enable it.

**2. Report page and static assets** — **no controller or route registration needed**: before profiling starts the plugin inspects the request path: a hit on the report path `/xhprof` returns the report page immediately, and a hit on the asset path (default prefix `/xhprof-assets`) returns the static asset directly.

**3. Configuration** — defaults live in the package at `src/Joomla/config/xhprof.php`; see "Configuration Reference" for the fields. **Known trade-off**: this reads the package config file rather than plugin parameters — plugin parameters require a database read, and configuration is read on every request.

**4. Profiling boundaries** — the window is `ApplicationEvents::AFTER_INITIALISE` → `ApplicationEvents::AFTER_RESPOND`; an idempotent `register_shutdown_function` is also registered in `AFTER_INITIALISE`, because `AFTER_RESPOND` is not guaranteed to be reached on the exception path — without the fallback the profiling state would leak into the next request.

---

### Drupal

**1. Enable the module** — `drupal/xhprof/` in the package is a standard Drupal module (`xhprof.info.yml` / `xhprof.routing.yml` / `xhprof.services.yml`). Place it at `modules/custom/xhprof/` in your site, then enable it on the "Extend" page (or with `drush en xhprof`).

**2. Report page and static assets** — Drupal is the **one of the twelve that goes through a module + routes**: `xhprof.routing.yml` registers the report path `/xhprof` and the asset path `/xhprof-assets`, served by the module controller by default; the other eleven entry classes short-circuit before sampling starts and serve the report page and the static assets themselves, registering no routes. **With a custom `assets_url` prefix the middleware serves the assets instead**: the module asset route path is hardcoded in `xhprof.routing.yml` (`/xhprof-assets/{file}`) and never matches another prefix.

**3. Configuration** — configuration is module-level typed config: defaults live in `drupal/xhprof/config/install/xhprof.settings.yml`, with the schema in `drupal/xhprof/config/schema/xhprof.schema.yml`. See "Configuration Reference" for the fields.

**4. Middleware registration** — register the middleware service in the module's `xhprof.services.yml`:

```yaml
services:
  xhprof.http_middleware:
    class: ErikWang2013\Xhprof\Drupal\XhprofMiddleware
    arguments: ['@config.factory', '@logger.factory']
    tags:
      - { name: http_middleware, priority: 1000 }
```

The inner kernel is **prepended automatically as constructor argument 0** by Drupal's `StackedKernelPass` — **do not write it yourself**: doing so yields two inner kernels, which fails at container compile time on Drupal <= 11.2.x (including all of 10.x) and throws a TypeError on every request on 11.3.0 and above. Profiling stops in `finally`.

**5. Notes**

- `priority: 1000` places the middleware **outside the page cache** (core's highest existing priority is negotiation: 400 on D10, 500 on D11, while the page cache is 200), so **requests served from Drupal's page cache are still profiled**. For a profiling tool that is the intended behaviour, but users should know it.
- The cache works out of the box: the middleware defaults to the Redis adapter shipped with this package (the package hard-depends on ext-redis), and it also accepts an optional `CacheInterface` argument via `arguments` in `services.yml` to override it. If the cache is unavailable, a failed save is swallowed by `XhprofProfiler::stop()` into a single log line — **no error is raised**.
- Requests to the report page `/xhprof` and to `/xhprof-assets/*` are **not profiled**: the middleware skips profiling by path before `xhprofStart()`. The response is still produced by the Controller in `xhprof.routing.yml` (**this is not a short-circuit**). So even with `ignore_url_arr` set to `[]` (filtering nothing), these two requests never show up in the report.

### Native PHP (no framework)

For an application with no framework and nothing but a front controller (`public/index.php` and the like).

**1. One line at the top of the entry file**:

```php
\ErikWang2013\Xhprof\Native\XhprofBootstrap::start();
```

To change configuration, pass an array into that line (same key set as the other eleven; defaults live in `src/Native/config/xhprof.php`):

```php
\ErikWang2013\Xhprof\Native\XhprofBootstrap::start([
    'enable' => true,
    'auth_token' => 'xxx',
]);
```

The optional 2nd and 3rd arguments are injection points — `CacheInterface $cache` and `LoggerInterface $logger` (defaults: this package's Redis adapter and `error_log`). The return value is this request's entry instance (`stop()` is idempotent), which you call to stop sampling early inside the same process.

**2. Report page and static assets** — **no controller and no route to register**: before sampling starts, that line inspects the request path. The report path `/xhprof` is answered with the report page (carrying `Content-Type: text/html; charset=UTF-8` and `Cache-Control: no-cache, private`, with `auth_token` honoured as usual), and the asset path (prefix from the `assets_url` option, default `/xhprof-assets`) is answered with the static assets. **The cost is stated plainly**: both paths end in `exit` — the rest of this request (routing after that line, container boot, session start, and any request-shutdown logic your application registered) does not run.

**3. The sampling window = that line → process shutdown** (it registers a `register_shutdown_function`). **The boundaries, plainly**: it does not cover the code **before** that line (composer autoload, the front controller's boot), nor what other processes and extensions do (php-fpm's request parsing, anything on the nginx side). Normal termination, `exit`, and uncaught errors/exceptions all reach the stop point; `SIGKILL` and the OOM killer do not — the sampling state disappears with the process, so it is never left over for the next request. Narrow the window with the `ignore_url_arr` option (substring match against `uri()`, effective without a code change).

**4. Take it for a real run with `php -S`**:

```sh
# public/index.php has XhprofBootstrap::start() at the top and doubles as the router
php -S 127.0.0.1:8000 -t public public/index.php
```

Visit `http://127.0.0.1:8000/` to produce data, then `http://127.0.0.1:8000/xhprof` for the report — the two share one process, so the assets are verified in the same run.

---

### Yii2

For Yii2 (`yiisoft/yii2 ^2.0`, PHP >= 8.0). **This is not the same framework as Yii3**: Yii3 is the PSR-15 rewrite, while Yii2 ships its own `yii\web\Request` / `Response` and application lifecycle, so it gets its own entry class.

**1. Register the bootstrap class** — `config/web.php`:

```php
'bootstrap' => [
    [
        'class' => \ErikWang2013\Xhprof\Yii2\XhprofBootstrap::class,
        'config' => ['auth_token' => 'xxx'],   // optional; see src/Yii2/config/xhprof.php
    ],
],
```

This is the standard shape for Yii2's own extension point, `yii\base\BootstrapInterface`: the `config` key of the array definition is assigned to the entry class as a **public property** by the container (`cache` / `logger` are injection points the same way — pass an instance to replace the default Redis adapter or `error_log`).

**2. Report page and static assets** — **no controller, no route, no urlManager change**: the bootstrap class inspects the request path on `Application::EVENT_BEFORE_REQUEST`, serves the report page directly on the report path `/xhprof` and ends the request, and serves the static assets on the asset prefix (read from the `assets_url` option, default `/xhprof-assets`). Both paths short-circuit before sampling starts.

**3. Sampling window = `EVENT_BEFORE_REQUEST` → `EVENT_AFTER_REQUEST`.** Note that Yii2 triggers `EVENT_AFTER_REQUEST` **before** the response is sent (`run()` in `base/Application.php`), so sending the response is not inside the window. **The exception path relies on the shutdown fallback**: `run()` only catches `ExitException`, so any other throwable from your code means `EVENT_AFTER_REQUEST` never fires — the entry class therefore registers a `register_shutdown_function` fallback when it starts sampling (the same shape as Symfony / Joomla).

**4. Console applications are untouched** — `yii\console\Application` does not override `run()`, so CLI commands (cron, migrations, queues) **do** trigger `EVENT_BEFORE_REQUEST`; the entry class checks `instanceof yii\web\Application` in `bootstrap()` first and attaches no hooks for consoles.

**5. Client IP follows the framework's own semantics** — `getRealIp()` delegates to `Request::getUserIP()`: by default Yii2 filters forwarding headers such as `X-Forwarded-For` out via `secureHeaders` (its secure default), so behind a reverse proxy you get `REMOTE_ADDR`. To record the real client IP, configure `trustedHosts` on the application's request component (once configured, Yii2 returns the first untrusted address walking right to left — deliberately different from the other adapters, which always take the first entry). That is the framework's own security decision; this package does not decide whom a site should trust.

**6. Configuration** — defaults live in `src/Yii2/config/xhprof.php` and are overridden with the `config` key from step 1; the optional `redis` sub-array (used to connect to phpredis directly when no `cache` is injected) takes the same keys as the other frameworks: `host` / `port` / `password` / `database` / `timeout`.

---

## Configuration Reference

All frameworks share these configuration options:

| Config | Type | Default | Description |
|--------|------|---------|-------------|
| `enable` | bool | `true` | Enable/disable profiling |
| `sample_rate` | float | `1.0` | Proportional sampling: each request is recorded with this probability (e.g. `0.05` = 5% of requests); `1.0` = sample everything, `<=0` or `false` = sample nothing |
| `trigger_token` | string\|null | `null` | On-demand sampling: once set, any request carrying the header `X-Xhprof-Token: <value>` is **always sampled** (ignores `sample_rate`, even `0`); `null` or empty = off, the header is ignored entirely. Header only, **never a query parameter**. It can force full sampling of any request, so use a long random value and share it only with trusted people |
| `auth_basic` | string\|null | `null` | HTTP Basic credential (`user:password`, split at the first colon; the password may contain colons). It is an **or** relationship with `auth_token`: either one configured is enforced, either one passing lets you in; neither configured = no authentication. **Apache+CGI/FastCGI strips the `Authorization` header by default** (needs `CGIPassAuth On`, 2.4.13+); nginx+php-fpm is unaffected |
| `ip_allowlist` | array | `[]` | Report page IP allowlist, matched **byte for byte**: no CIDR ranges, no IPv6 normalisation (`2001:0db8::1` and `2001:db8::1` are two different strings). Empty = off; a value that is not an array rejects everything (fail closed, one error log entry). The value comes from `getRealIp()` and must be read together with `trusted_proxies` |
| `trusted_proxies` | array | `[]` | **A deployment declaration, not technical enforcement**: only after declaring "there is a trusted proxy in front of me" will `ip_allowlist` accept a client IP taken from `X-Forwarded-For`/`X-Real-IP`. Most adapters take forwarding headers unconditionally — declaring this does **not** stop a forged XFF, so it is only safe behind a proxy you control |
| `webhook_url` | string\|null | `null` | After a slow run (`wt >= view_wtred`) is stored, POST JSON (`run_id`/`uri`/`wt`/`ct`/`ip`/`time`) to this address. Empty = nothing is sent. **Not a queue**: it does not wait for a response, has no retries and no on-disk fallback; a slow or dead endpoint just loses this one notification |
| `sample_cli` | bool | `false` | Also sample CLI / requests without HTTP: when `true`, a stored run's `request_uri` is recorded as `cli:<script name>`; `false` = always ignored (the default, including queue workers and scheduled tasks). Whether it takes effect depends on the entry point: Laravel ships built-in support (queue listener + `XhprofCli`, see the Laravel section), the native PHP entry works in CLI by design (no HTTP dependency); the other frameworks' entries are HTTP-only and need a manual wrap |
| `symbol_lookup_url` | string\|null | `null` | Source-link template: the report page renders `<template>?symbol=<urlencoded function name>`; `null`/empty = no link |
| `max_runs_per_minute` | int\|null | `null` | Adaptive budget: at most this many runs are recorded per minute (a per-minute counter; beyond it nothing is sampled); `null`/non-positive = off. When the cache is unavailable or throws it fails open (sampling follows `sample_rate` as usual); **triggered sampling is not subject to it** |
| `time_limit` | int | `0` | Only profile requests exceeding n seconds, 0 means all |
| `log_num` | int | `1000` | Maximum number of records |
| `view_wtred` | int | `3` | Highlight rows with response time > n seconds in red |
| `ignore_url_arr` | array | `["/xhprof"]` | URL paths to ignore |
| `assets_url` | string | `/xhprof-assets` | Static asset URL prefix |
| `auth_token` | string\|null | `null` | When set, report page requires `?token=xxx`. **Default `null` means no authentication**: the entry class takes over the report page and its static assets **before** the host application's authentication runs (see the trade-off under "Report Page and Static Assets"), so with no token anyone who can reach that path can read every run's request URI, source IP and function names — public and multi-tenant deployments **must** set it; when unset, each render logs one warning |
| `key_prefix` | string | `xhprof` | Redis key prefix; set distinct values per project when sharing one Redis |
| `log_ttl` | int | `604800` | Data retention in seconds (default 7 days) |
| `locale` | string\|null | `null` | Report page language: `zh_CN`/`en`/`ko`/`ru`/`de`/`fr`/`es`/`pt`/`ar`/`hi`/`bn`/`id`/`ja`; `null` = follow the browser's `Accept-Language`, falling back to Chinese; `?lang=xx` overrides it for a single request |

Known limitations of these options on each framework are listed in [Verification and Known Limitations](#verification-and-known-limitations).

Lowering `sample_rate` is the only way to cut overhead proportionally (`0.05` records 5% of requests); `ignore_url_arr` still excludes whole paths, and the two combine. The decision happens once per request at the sampling entry point and does not affect how existing runs are read or retained. Invalid values (e.g. `'5%'`, `'disabled'`) fall back to `1.0`: over-sampling beats silently recording nothing, which would make the report page look broken.

To purge profiling data: to empty just the list page use `DEL <prefix>:run_id` — the data keys expire on their own via `log_ttl`, and dangling ids left in the index are skipped by the list; to purge everything, scan `<prefix>:request_log:*` and `<prefix>:xhprof_log:*` and delete them together with the index list (`DEL` takes no wildcards, so list the keys with `redis-cli --scan --pattern '<prefix>:*'` first — don't use `KEYS`). The index list carries no TTL on purpose: it is bounded by `log_num` and is only a pointer list to the data keys (`<prefix>` is the `key_prefix` value configured for this project).

**Triggered sampling (`trigger_token`)**

On-demand triggering and proportional sampling are two independent axes — the trigger is judged first, the dice second: with `trigger_token` set, production can push `sample_rate` down to `0` (sampling nothing at all in normal operation) and, when you need to investigate, send one request with the `X-Xhprof-Token` header, and that request is sampled in full. The key is compared with the constant-time `hash_equals`; it is accepted on the request header only — do not pass it in the query string (queries end up in access logs, `Referer` and browser history). A trigger does not bypass `ignore_url_arr` (report page and static asset requests are still skipped even with the key), and `enable: false` remains the master switch.

**Report page authentication (`auth_token` and `auth_basic`)**

`auth_token` (`?token=xxx`) and `auth_basic` (HTTP Basic) are an **or** relationship: either one configured is enforced, either one passing lets you in; neither configured = no authentication (the default, with one warning log entry per render). A Basic credential looks like `user:password` (split at the first colon; the password may contain colons, and both the username and the password halves are compared with `hash_equals`); when Basic is configured and the check fails the response is 401 with `WWW-Authenticate` — the only thing that makes a browser pop up its credential prompt — while a token-only failure returns 403. **Not authenticating by default is a deliberate decision**: the entry class takes over the report page **before** the host application's own authentication runs, so with nothing configured anyone who can reach that path can read every run's request URI, source IP and function names — public and multi-tenant deployments **must** configure one of the two. **Deployment trap**: Apache + CGI/FastCGI strips the `Authorization` header by default, so Basic can never match (it just keeps returning 401) — it needs `CGIPassAuth On` (2.4.13+) or an equivalent forwarded variable; nginx + php-fpm is unaffected.

**IP allowlist and trusted proxies (`ip_allowlist` / `trusted_proxies`)**

The allowlist matches **byte for byte**: no CIDR ranges and no IPv6 normalisation (`2001:0db8::1` and `2001:db8::1` are two different strings); empty = off; a value that is not an array **rejects everything** and logs one error entry (fail closed — silently turning off would quietly drop a layer of security control). The value being checked comes from the adapter's `getRealIp()`, and most adapters take the forwarding header **unconditionally** when they see `X-Forwarded-For` / `X-Real-IP`: matching that value directly would let any client forge its own address and walk around the allowlist. Hence `trusted_proxies`: when the IP value happens to come from a forwarding header, a non-empty `trusted_proxies` declaration is required, otherwise the request is rejected and logged. **This is a deployment declaration, not technical enforcement**: declaring it does not stop a forged XFF, and it is only safe when the app really runs behind a proxy you control — which hops in between are trustworthy is your proxy configuration's responsibility. The allowlist gate runs before credential verification (rejection is 403).

**Slow-request webhook (`webhook_url`)**

After a run whose response time is `wt >= view_wtred` has been stored, a JSON payload (fields: `run_id` / `uri` / `wt` / `ct` / `ip` / `time`) is POSTed to this address. Empty = nothing is sent. **It is not a queue**: fire-and-forget — connect, write the request, close the socket, never wait for a response and never read the status code, with no retries and no on-disk fallback; a slow or dead endpoint simply loses this one notification (the connect timeout is squeezed to 200ms, though DNS resolution is not subject to it). Any failure logs one error entry and never affects the business request. The list page highlights rows with a strict `>`, while the webhook condition is `>=` — the boundary differs by one notch.

**Adaptive budget (`max_runs_per_minute`)**

At most this many runs are recorded per minute: what is counted is **the number of requests reaching the sampling entry point** (including those that lose the draw — it is judged before the dice), beyond which nothing is sampled until the minute rolls over; `null`/non-positive = off. The counter lives in the cache: a `<key_prefix>:budget:<YmdHi>` key (e.g. `xhprof:budget:202610032316`) appears in Redis, given a 120-second TTL on its first incr and expiring back to zero on its own — seeing it during an operations check is normal. When the cache is unavailable or throws, it **fails open**: sampling follows `sample_rate` as usual, and the budget mechanism never makes a request fail or silently stops sampling altogether. **Triggered sampling is not subject to it**: someone holding the token to investigate should not be locked out by the budget (decision order: trigger → budget → dice).

**Language switcher on the report page**

The dropdown on the right of the navigation bar lists the 13 languages by their **own names** (the `_meta.name` of each catalog, e.g. 한국어, 日本語). Each option's link is built from **the current page's query string** (`XhprofLib::report_url()`), so `?token=`, the sort order, `run` and every other parameter travel with it; switching language **never leaves the current view** — changing it on a run report keeps you on that same run.

**Diagnosis card on the report page**

The topmost card in the report body is "Diagnosis" (below the action bar and the run description): first "Why it is slow" (at most 3 attribution findings), then "Other findings" (at most 3 health checks). The "view" link after each finding opens that method's detail page; recursion (R4) carries a link only when the bare name really is in the symbol table — xhprof expands recursion into `fib@1`/`fib@2`, and if only the expanded names exist, looking `fib` up would miss. The six rules and their thresholds:

- **R1** exclusive time ≥ 10% of the request total;
- **R2** call count ≥ 1000;
- **R3** a single edge is called ≥ 500 times **and** the callee's exclusive time ≥ 5% of the request total;
- **R4** the same symbol appears at ≥ 2 different depths (recursion);
- **R5** exclusive peak memory ≥ 30% of the global peak;
- **R6** exclusive time > inclusive time (`excl_wt > wt`, logically impossible) — a data-integrity probe that never fires on healthy data.

The thresholds are constants in `src/Core/Analysis/Analyzer.php`, and **no configuration option** can change or disable the card today (with `enable` off nothing is sampled, so there is nothing to diagnose). It appears **only on the top-level single-run view**: neither the diff view nor the function detail page renders it — the `$symbol_tab`/`$totals` passed there are not single-run values (in diff mode they are the run2 − run1 deltas), so an analysis built on them would be meaningless.

---

## Manual Initialization

If automatic framework detection fails, you can manually inject adapters:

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

**Apart from the four frameworks `autoDetect()` knows, the other eight (Yii2 / Yii3 / Symfony / Slim 4 / WordPress / Joomla / Drupal / native PHP) must not call the no-argument `Xhprof::bootstrap()`** — with no arguments it goes through `autoDetect()`, which only knows the webman / Laravel / ThinkPHP / Hyperf branches and throws `Unsupported framework` on those eight. Pass all 5 adapters explicitly as in the example above (the entry class shipped with each framework already does this for you).

---

## Architecture and Design

Core reaches the framework through exactly 5 contracts, all of them in `src/Core/Contract/`:

| Contract | Methods | Purpose |
|----------|---------|---------|
| `RequestInterface` | `get()` `all()` `method()` `header()` `host()` `uri()` `url()` `getRealIp()` | Read request data, match the report path, build report-page links |
| `ResponseInterface` | `withBody()` `withHeaders()` `withStatus()` `file()` `send()` | Emit the report page, static assets, and 400/403 |
| `ConfigInterface` | `get()` | Read plugin config: `get('xhprof')` for the whole block, `get('xhprof.assets_url')` for a leaf |
| `CacheInterface` | `get()` `set()` `mget()` `incr()` `lPush()` `rPop()` `lRange()` `del()` `decr()` | Redis reads and writes |
| `LoggerInterface` | `error()` | Warnings for missing extensions and failed saves |

Each framework provides 5 adapters implementing these contracts, registered into Core by `Xhprof::bootstrap()`. Everything framework-specific stays inside that framework's own `src/<Fw>/` directory.

**Only two framework couplings remain in Core**:

1. The `class_exists()` chain in `Xhprof::autoDetect()` (`Webman\App` → `Illuminate\Foundation\Application` → `think\App` → `Hyperf\Context\ApplicationContext`), reached only by the no-argument `bootstrap()`.
2. The hardcoded Hyperf coroutine switch: `Xhprof::markHyperfContext()` plus the `\Hyperf\Context\Context` existence checks, which decide whether adapters go into process-wide static properties or the coroutine Context.

**The other eight frameworks never go through `autoDetect()` — they all use explicit injection**: each entry class constructs its own 5 adapters and passes them to `Xhprof::bootstrap($req, $res, $cfg, $cache, $log)`. The reason is that PSR-7 / framework-native request objects can only be obtained from the request pipeline, so a no-argument `bootstrap()` cannot work by construction; a second benefit is that `autoDetect()` stays frozen at its current four frameworks.

![Architecture](./images/architecture.svg)

The first diagram is the **structure**: each of the twelve frameworks' entry class, the 5 contracts, Core's three layers, and the only two couplings left.

![Design rationale](./images/design.svg)

The second diagram is the **reasoning**: five trade-offs laid out as decision / reason / cost, headed by "changes to `src/Core/` from the 8 frameworks added later = 0".

---

## Request Lifecycle

One profiled request:

1. **Before profiling starts**, the entry class inspects the path: a hit on the report path returns the report page immediately; a hit on the asset path returns the static asset immediately. Neither path is profiled, and neither enters the flow below.
2. `XhprofProfiler::isEnabled()` reads `enable` from the config; if profiling is off or an extension is missing, the whole block is skipped.
3. `Xhprof::xhprofStart()` → `XhprofProfiler::start()` → `xhprof_enable(XHPROF_FLAGS_NO_BUILTINS + XHPROF_FLAGS_CPU + XHPROF_FLAGS_MEMORY)`.
4. Business logic runs.
5. `finally { Xhprof::xhprofStop(); }` → `xhprof_disable()`, then `XHProfRunsDefault::save_run()` writes to Redis. `finally` rather than a plain statement, so that a thrown exception still clears the profiling state and saves the run.
6. The browser opens the report page; `Xhprof::index()` reads the data back from Redis and renders it.

![Lifecycle](./images/lifecycle.svg)

| Framework | Profiling starts | Profiling ends |
|-----------|-----------------|----------------|
| webman / Laravel / ThinkPHP / Hyperf | Middleware entry (`process()` / `handle()`) | `finally` |
| Yii3 / Slim 4 | PSR-15 `process()` | `finally` |
| Symfony | `kernel.request` (priority 10000) | `kernel.response` (priority -10000), plus a shutdown fallback |
| WordPress | `plugins_loaded` | `shutdown` |
| Joomla | `onAfterInitialise` | `onAfterRespond`, plus a shutdown fallback |
| Drupal | `http_middleware` (priority 1000, outermost) | `finally` |
| Native PHP (no framework) | One line at the top of the entry file, `XhprofBootstrap::start()` | Process shutdown (`register_shutdown_function`), with `stop()` available to stop earlier |
| Yii2 | `EVENT_BEFORE_REQUEST` | `EVENT_AFTER_REQUEST` (fires before the response is sent), plus a shutdown fallback |

---

## Project Structure

```
xhprof-webman/
├── src/
│   ├── Core/                     # Framework-agnostic: contracts, report page, Redis, assets
│   │   ├── Contract/             # the 5 contract interfaces
│   │   ├── XhprofLib/            # report rendering and run storage (from phacility/xhprof)
│   │   ├── Xhprof.php            # static facade: bootstrap() / index()
│   │   ├── XhprofProfiler.php    # xhprof_enable/disable and config
│   │   ├── StaticController.php  # /xhprof-assets static assets
│   │   ├── MiddlewareTrait.php   # shared profiling wrapper for Laravel / ThinkPHP
│   │   └── RedisAdapterTrait.php # shared Redis adapter implementation
│   ├── Webman/ Laravel/ Thinkphp/ Hyperf/            # the existing 4 frameworks
│   ├── Yii3/ Symfony/ Slim/ Wordpress/ Joomla/ Drupal/   # the 6 new frameworks
│   ├── Yii2/                     # Yii2: BootstrapInterface entry class + 5 adapters
│   ├── Native/                   # native PHP (no framework): entry class + 5 adapters
│   └── html/                     # report page assets (css / js / images / pet.svg site icon and brand icon)
├── wordpress/                    # mu-plugin bootstrap file (with plugin header)
├── joomla/                       # Joomla plugin (CMSPlugin + manifest)
├── drupal/xhprof/                # standard Drupal module (info / routing / services + controller)
├── tools/contracts/              # standalone verification loop: checks signatures and semantics against real framework packages (`legacy-symfony64/` and `legacy-symfony8/` are the two older-version legs)
├── tools/i18n/                   # translation toolchain for the README and the three SVGs (generate / check / selftest)
├── docs/i18n/                    # the 12 translated deliverables (English, Korean, Russian, German, French, Spanish, Portuguese, Arabic, Hindi, Bengali, Indonesian, Japanese)
├── tests/                        # PHPUnit: adapter tests, wiring tests, Core tests, structural parity across all 14 READMEs
├── demo/                         # docker compose demo (native PHP entry, report page without installing anything)
└── docs/images/                  # README diagrams
```

Except for Drupal, every `src/<Fw>/` directory has the same shape:

```
src/<Fw>/
├── Adapter/{Request,Response,Config,Redis,Log}Adapter.php
├── <EntryClass>.php
└── config/xhprof.php             # the same 19 config keys as every other framework
```

`src/Drupal/` is the one exception: it has no `config/` directory — its configuration lives in module-level typed config (`drupal/xhprof/config/install/xhprof.settings.yml`).

---

## Verification and Known Limitations

**What is mechanically proven**

| Item | How |
|------|-----|
| Adapter and entry-wiring behaviour | `tests/Unit/Adapter/*Test.php`: enabled → saved / disabled → not saved / business exception → still saved via `finally` |
| All twelve frameworks share one config key set | config parity test (key sets, not byte-for-byte; comments may differ) |
| The two READMEs mirror each other | README parity test: compares the `##` / `###` heading sequence and the number of code blocks |
| Every method the adapter calls really exists | `tools/contracts/` verification loop (its own CI job, **three legs**: the main leg installs each framework's latest packages, the separate `tools/contracts/legacy-symfony64` project runs the same Symfony case against 6.4, and the third one, `tools/contracts/legacy-symfony8`, runs Symfony 8.1 + Laravel 13 on PHP 8.6): it installs real framework packages (real `drupal/core` for Drupal, two real CMS release packages for Joomla) and asserts via reflection that every method / constant / global function exists **for the ten frameworks in the loop** (Slim / Symfony / Yii3 / Yii2 / Joomla / WordPress / Drupal / Laravel / Webman / ThinkPHP); native PHP / Hyperf are not in the loop, for different reasons each — see below |
| Adapter semantics are correct | The same loop instantiates real request and response objects and runs the adapters, including two invariants: `uri()` carries no scheme/host, and `withHeaders()` still applies after `file()`. The loop's SKIP count is a frozen constant (2 on the main leg, 0 on the 6.4 leg, 0 on the 8 leg) and both skips sit in Joomla: the real read path of `#__extensions.params` and the installer shape, each of which needs a database or an installer to run; each case additionally has a per-leg frozen assertion-count floor (guards editorial shrinkage: an early return or a conditional wrap that runs fewer assertions while status stays PASS goes red) |


**Test baseline**: PHPUnit's 1216 tests pass on PHP 8.5.6 and PHP 8.6.1, phpstan reports no errors; the CI test matrix covers 8.2–8.6, lint and the PHP 8.0 smoke check cover 8.0–8.6.

**Not automatically verified (do not read this as "everything is covered")**

| Item | Why not |
|------|---------|
| Every framework's **wiring** (is the hook really attached, does the event really fire) | Unit tests use stubs; wiring can currently only be confirmed by manual smoke tests |
| Joomla's remaining two sub-items | The two things the loop still cannot reach, and both for the same reason (they need a database or an installer): the real read path of `#__extensions.params` (`PluginHelper::getPlugin()` → `bootPlugin()`) and the installer shape (namespace map written, `bootPlugin()` able to find the class) |
| Symfony's `kernel.event_subscriber` auto-configuration | Requires a real container compile |
| Static-state crosstalk in long-running processes | **Isolated per coroutine**: when the backend is inside a coroutine context, the per-request render state goes into that context's Context (Hyperf / workerman auto-detected, see `Xhprof::coroutineContextClass()`); outside coroutines it stays process-static (FPM is one process per request anyway). Verified: Hyperf by a genuinely yielding coroutine test; workerman coroutines by the loop's Webman card, pinning two interleaved real TCP requests on a real server (B renders a whole page while A is suspended, and A wakes up still holding its own run / locale / metric columns) |
| **Sampling** crosstalk under concurrent Hyperf coroutines | both the xhprof extension and the sampling switch are process-level: when two coroutines on the same worker interleave at an I/O point, the first one to stop takes the data (the second stop is an idempotent no-op), the later run is dropped and the stored one mixes both coroutines' execution records. Render state is isolated (row above); sampling state cannot be (extension semantics). Tighten `sample_rate` or disable sampling for that scenario when you need clean data |
| Static-state crosstalk under Laravel Octane (Swoole) | Octane's dependency tree has no workerman/workerman, so `Workerman\Coroutine` structurally cannot exist and the Webman side's backend cannot be reused; the backend Octane needs is a third one, `\Swoole\Coroutine::getContext()` (~10 lines plus one `class_exists` branch), to be built once a Swoole environment is available |
| Real Redis I/O, browser rendering, profiling overhead under real load | Real Redis I/O is **in the loop** (`cases/Redis.php`: real phpredis + a real Slim request end to end — hit → persist → list page → report page); browser rendering and profiling overhead under real load stay outside the scope of unit tests and the loop |
| Adapter signatures and semantics for native PHP / Hyperf | these two are not in the verification loop (it covers ten frameworks), for different reasons: **native PHP has no third-party package to install** — the loop compares against real framework packages, and none exists for it, so its adapter semantics are covered by `tests/Unit/Adapter/NativeTest.php` through real superglobals and a real `php -S` round trip (a stronger observation surface than the loop's CLI); **Hyperf installs but cannot run there**: actually calling `Context::set()` throws `Class "Swoole\Coroutine" not found` — the loop's CI installs only xhprof+redis, and the missing ext-swoole coroutine runtime is a *runtime prerequisite* rather than an installability problem, so its stubs stay hand-written in `tests/Stubs/framework-stubs.php`, with no real-package comparison |

**Manual smoke checklist (three steps per framework)**

| Step | Action | Expected |
|------|--------|----------|
| 1 | Mount the entry class as described in "Framework Configuration" | No errors |
| 2 | Hit any application URL | The length of the `xhprof:run_id` key in Redis goes up by 1 |
| 3 | Open `/xhprof` | The report page renders with its styles; `/xhprof-assets/js/xhprof_report.js` returns 200 |

**Smoke-testing native PHP**: start the built-in server with `php -S 127.0.0.1:8000 -t public public/index.php` (step 4 under "Native PHP") and run the same three steps — the report page and the assets share the **same process** as the business request, so step 3 verifies them directly.

**Known limitation: the `request_uri` shown in the list has no port**

The `host()` contract means "host only, no port" (R-2), and all twelve frameworks honour it — only the implementation differs: PSR-7's `getHost()` never carries the port, Joomla / WordPress `parse_url` it out by hand, and Webman / ThinkPHP need the strict argument `host(true)` (the default returns the `Host` header verbatim, port and all). The `request_uri` shown in the list is built as `host() . uri()` (`src/Core/XhprofLib/Utils/XHProfRunsDefault.php`), so on a non-standard port (e.g. `:8080`) that URL **text** does not show the port. **The links themselves are unaffected**: the links in the list and in the report are all built by `XhprofLib::report_url()` as relative URLs (path + query only), so they open the right page and do not depend on `host()`.

**`assets_url` now supports a custom prefix**

The asset prefix is no longer a hardcoded constant: `src/Core/StaticController.php` matches asset paths against the `assets_url` option (default `/xhprof-assets`, trailing slash optional). **All twelve frameworks follow that option**: eleven entry classes short-circuit before sampling starts and serve the assets themselves, while Drupal serves the default prefix through its module route + controller and hands a custom prefix to the middleware. **Boundary**: Laravel, Hyperf, Webman and ThinkPHP no longer need a controller or routes — the middleware runs first, so a controller and the two routes from the older instructions are merely shadowed: they do not error and are never reached. The remaining limitation under a subdirectory deployment is the Drupal one below.

**Known limitation: the path guard fails when Drupal lives in a subdirectory**

When Drupal is installed under a subdirectory (e.g. `/sites/app/xhprof`), the path guard cannot match a URI that carries the base path, so behaviour falls back to "profiled but not saved" (with the default config, `ignore_url_arr` catches it).

**Symfony 6.4 compatibility**

Symfony 6.4 compatibility has been measured (which is how two over-fits invisible on 7.4 were fixed: `Request` properties carry no native type declaration on 6.4, and the charset added by `prepare()` differs in case). **All legs run in CI**: the main 7.x leg, the separate `tools/contracts/legacy-symfony64` project, which runs the same case file without copying it, and the `tools/contracts/legacy-symfony8` leg (Symfony 8.1 + Laravel 13, PHP 8.6) — and all of them are in the tag gate as well.

---

## Author

[erik](https://erik.xyz)

This package is released under the MIT license (see `LICENSE`); `src/Core/XhprofLib/**`, `src/html/js/xhprof_report.js` and `src/html/css/xhprof.css` are derived from [phacility/xhprof](https://github.com/phacility/xhprof) (Apache-2.0) and keep its terms; the third-party front-end libraries are listed in `NOTICE`.

## Support Open Source

<p align="center">
  <img src="../../../docs/weixinpay.png" alt="WeChat Pay" width="130" height="130" title="WeChat Pay" />
  <img src="../../../docs/alipay.png" alt="Alipay" width="130" height="130" title="Alipay" />
</p>

---

This plugin references [phacility/xhprof](https://github.com/phacility/xhprof) and [xiexianbo123/xhprof](https://github.com/xiexianbo123/xhprof).

<!-- pet-expressions:start -->
## Project pet expressions · Yanyan

- ![Smile](../../../docs/pet-expressions/smile.svg) **Smile** `:emoji-smile:`
- ![Joy](../../../docs/pet-expressions/joy.svg) **Joy** `:emoji-joy:`
- ![Cry](../../../docs/pet-expressions/cry.svg) **Cry** `:emoji-cry:`
- ![Depressed](../../../docs/pet-expressions/depressed.svg) **Depressed** `:emoji-depressed:`
- ![Terrified](../../../docs/pet-expressions/terrified.svg) **Terrified** `:emoji-terrified:`
- ![Angry](../../../docs/pet-expressions/angry.svg) **Angry** `:emoji-angry:`
- ![Coquettish](../../../docs/pet-expressions/coquettish.svg) **Coquettish** `:emoji-coquettish:`
- ![Cute](../../../docs/pet-expressions/cute.svg) **Cute** `:emoji-cute:`
- ![Pleasing](../../../docs/pet-expressions/pleasing.svg) **Pleasing** `:emoji-pleasing:`
- ![Knocking](../../../docs/pet-expressions/knocking.svg) **Knocking** `:emoji-knocking:`
- ![Facepalm](../../../docs/pet-expressions/facepalm.svg) **Facepalm** `:emoji-facepalm:`
- ![Tongue Out](../../../docs/pet-expressions/tongue.svg) **Tongue Out** `:emoji-tongue:`

> 12 animated expression forms: Smile / Joy / Cry / Depressed / Terrified / Angry / Coquettish / Cute / Pleasing / Knocking / Facepalm / Tongue Out. Each SVG carries its own expression, emotion effects and overall motion, and respects `prefers-reduced-motion`.

In code, use `ErikWang2013\Xhprof\Core\Mascot`: `Mascot::svg()` returns the default form, `Mascot::form('smile')` returns a named expression, and `Mascot::forms()` lists `default` and the 12 expressions with their Chinese/English names and shortcodes.
<!-- pet-expressions:end -->

<!-- assets-license:start -->
## Visual Assets License

The project pet, images, icons and expression forms in this project (including the SVG / PNG files under `docs/pet-expressions/`) are **not open-source assets**. All rights are reserved by the author. No copying, modification, redistribution, public transmission or commercial use is permitted without prior written permission; commercial use requires a commercial license. See [ASSETS-LICENSE.md](../../../ASSETS-LICENSE.md); contact **erik@erik.xyz** for licensing.

> The code remains under the repository's `LICENSE`; third-party assets (such as the Go Gopher where explicitly marked) keep their original licenses.
<!-- assets-license:end -->
