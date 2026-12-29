> **Tradução automática.** Este documento foi traduzido automaticamente e não passou por revisão de um falante nativo; em caso de dúvida, vale a [versão em inglês](../en/README.md).

[中文](../../../README.md) · [English](../en/README.md) · [한국어](../ko/README.md) · [Русский](../ru/README.md) · [Deutsch](../de/README.md) · [Français](../fr/README.md) · [Español](../es/README.md) · **Português** · [العربية](../ar/README.md) · [हिन्दी](../hi/README.md) · [বাংলা](../bn/README.md) · [Bahasa Indonesia](../id/README.md) · [日本語](../ja/README.md)

# Plugin de profiling de performance XHProf

![PHP](https://img.shields.io/badge/PHP-%3E%3D%208.0-777bb4) ![CI](https://github.com/erikwang2013/xhprof-webman/actions/workflows/ci.yml/badge.svg) ![Release](https://img.shields.io/github/v/release/erikwang2013/xhprof-webman) ![License](https://img.shields.io/badge/license-MIT-blue)

Um plugin de profiling de performance de código compatível com webman / Laravel / ThinkPHP / Hyperf / Yii2 / Yii3 / Symfony / Slim 4 / WordPress / Joomla / Drupal e PHP puro (sem framework).

Coleta dados de profiling pela extensão xhprof e os guarda no Redis. O desenvolvedor acessa rapidamente relatórios de análise de performance pelo navegador para identificar gargalos de performance no código.

![Mascote do projeto: pequena chama](../../../docs/images/pet.svg)

A mesma chama também é o ícone do site, o ícone da marca no canto superior esquerdo e os ícones de ordenação das tabelas da página de relatório (`src/html/pet.svg`, `src/html/images/sort_*.svg`, servida sob o prefixo `assets_url`).

**Registro de Requisições**

![Registro de Requisições](images/runs-list.png)

**Relatório de uma execução**

![Relatório de uma execução](images/run-report.png)

**Comparando duas execuções** — na lista de Registro de Requisições marque exatamente duas linhas (uma caixa de seleção por linha, o "selecionar tudo" no cabeçalho) e clique em "Comparar selecionados" para abrir a visualização diff. Os dois lados são ordenados por tempo (run1 = a execução mais antiga, run2 = a mais recente, independentemente de como a lista está ordenada no momento); as cores significam melhoria / regressão "de run1 para run2", e o link "Inverter Relatório de …" na própria página troca os lados a qualquer momento.

**Exportação para máquinas** — a barra de ações da página de relatório oferece exportação em JSON / CSV (disponível para uma execução única, uma comparação e uma visualização agregada); `?format=json` sem o parâmetro `run` devolve a **lista de execuções em JSON** (cada entrada com o run_id, os metadados da requisição e os números de cabeçalho do escopo da lista), para que um script de monitoramento ou um painel colete run_ids sem parsear HTML. Uma requisição de exportação com `symbol=` retorna 400 — a exportação não tem visualização de função única, e devolver em silêncio uma tabela completa seria pior que um erro.

## Requisitos

- PHP >= 8.0 (CI cobre 8.0–8.6)
- extensão xhprof
- extensão redis
- servidor Redis

## Frameworks compatíveis e versões mínimas

| Framework | Versão mínima | PHP mínimo | Classe de entrada | Como montar |
|-----------|----------------|-------------|-------------|--------------|
| webman | `workerman/webman ^2.1` | 8.0 | `Webman\XhprofMiddleware` | Registre o middleware global em `config/middleware.php` |
| Laravel | `laravel/framework ^9.0\|^10.0\|^11.0\|^12.0\|^13.0` | 8.0 | `Laravel\Middleware` | No 11+ acrescente via `->withMiddleware()` em `bootstrap/app.php`; no 10 e anteriores registre o middleware global em `app/Http/Kernel.php` |
| ThinkPHP | `topthink/framework ^6.0\|^8.0` | 8.0 | `Thinkphp\Middleware` | Registre o middleware global em `app/middleware.php` |
| Hyperf | `hyperf/framework ^3.0` | 8.0 | `Hyperf\Middleware` | Registrado automaticamente via ConfigProvider |
| Yii3 | `yiisoft/middleware-dispatcher ^5.0` | 8.1 | `Yii3\XhprofMiddleware` | Registre em `config/web/di/application.php`; precisa ser o primeiro da lista de middlewares |
| Symfony | `symfony/http-kernel ^6.4\|^7.0\|^8.0` | 8.1 (6.4) / 8.2 (7.x) / 8.4 (8.x) | `Symfony\XhprofListener` | Adicione a tag `kernel.event_subscriber` em `config/services.yaml` |
| Slim 4 | `slim/slim ^4.12` | 8.0 | `Slim\XhprofMiddleware` | `$app->add(...)`, e precisa ser adicionado por último |
| WordPress | 6.4+ | 8.0 | `Wordpress\XhprofPlugin` | Copie para `wp-content/mu-plugins/` |
| Joomla | 4.4 / 5.x | 8.1 | `Joomla\Extension\Xhprof` | Copie para `plugins/system/` e instale pelo Discover |
| Drupal | 10.x / 11.x | 8.1 (10.x) / 8.3 (11.x) | módulo `xhprof` (`Drupal\XhprofMiddleware`) | Módulo padrão, basta habilitar |
| PHP puro (sem framework) | — (sem pacote externo) | 8.0 | `Native\XhprofBootstrap` | Uma linha no topo do arquivo de entrada, `XhprofBootstrap::start()`, sem registrar controller nem rota |
| Yii2 | `yiisoft/yii2 ^2.0` | 8.0 | `Yii2\XhprofBootstrap` | Registre no array `bootstrap` de `config/web.php`, sem registrar controller nem rota |

Todas as classes de entrada ficam sob o prefixo de namespace `ErikWang2013\Xhprof\` (omitido acima).  Nenhum dos doze precisa que você registre controller ou rota: a página de relatório e os recursos estáticos são servidos pela própria classe de entrada (no caso do Drupal, pela rota do módulo).

Este pacote declara `php >= 8.0`, mas os componentes `yiisoft/*` dos quais o Yii3 depende exigem **PHP 8.1+**, então **o Yii3 não é utilizável no PHP 8.0**; o Symfony 7.x e o Drupal 11.x também precisam de uma versão de PHP mais alta. O passo a passo está em "Configuração por framework", abaixo.

## Instalação

Instale a extensão xhprof a partir do PECL (2.3.x no PHP 8):

```sh
pecl install xhprof
```

Adicione a configuração do xhprof no php.ini:

```ini
[xhprof]
extension=xhprof.so
xhprof.output_dir=/tmp/xhprof
```

Instale via Composer:

```sh
composer require aaron-dev/xhprof-webman
```

### Início rápido

Três passos para o caminho mais curto:

1. **Instale a extensão** — `pecl install xhprof`, e adicione uma seção `[xhprof]` ao php.ini (`extension=xhprof.so`, `xhprof.output_dir=/tmp/xhprof`).
2. **Suba o Redis** — `redis-server --daemonize yes`, ou use uma instância que você já tenha (os parâmetros de conexão ficam no subarray `redis` do `config/xhprof.php` de cada framework).
3. **Integre e abra a página de relatório** — `composer require aaron-dev/xhprof-webman`, monte a classe de entrada em qualquer um dos frameworks seguindo "Configuração por framework", faça uma requisição de negócio e acesse `http://<seu site>/xhprof`.

> **Não quer instalar nada?** O `demo/` traz uma demonstração docker compose pronta para usar (entrada em PHP puro, sem framework): `cd demo && docker compose up -d`, depois abra `http://127.0.0.1:8080/xhprof` para ver uma página de relatório de verdade; instruções em `demo/README.md`.

### Solução de problemas

| Sintoma | Verifique primeiro |
|---------|--------------------|
| A página de relatório fica em branco e a lista não tem execuções | O `enable` está `true`; o `sample_rate` foi posto em `0` (aí só requisições com o cabeçalho `X-Xhprof-Token` são amostradas); a chave `<key_prefix>:run_id` está vazia no Redis |
| A página de relatório retorna 403 / 401 | 403: o `ip_allowlist` está bloqueando o IP atual (ou o IP da requisição veio de um cabeçalho de encaminhamento com o `trusted_proxies` vazio), ou o `auth_token` está configurado e a URL não leva `?token=`; 401 com a caixa de credenciais do navegador: o `auth_basic` está configurado e o usuário/senha informados não conferem |
| Erros de conexão com o Redis | A extensão redis está instalada (`php -m` lista `redis`), o Redis está rodando, e host / port / password / database do subarray `redis` batem com a instância |
| A extensão está instalada, mas as requisições de negócio não são salvas | A classe de entrada está realmente montada (veja "Configuração por framework"); o caminho da requisição cai no `ignore_url_arr`; o `max_runs_per_minute` já bateu no teto (nada é amostrado até o próximo minuto) |
| A página de relatório abre, mas o CSS/JS dá 404 | O prefixo `assets_url` bate com o caminho publicado; o proxy reverso também encaminha esse prefixo para a aplicação |

---

## Configuração por framework

### Webman

**1. Registre o middleware global** — `config/middleware.php`:

```php
return [
    '' => [
        ErikWang2013\Xhprof\Webman\XhprofMiddleware::class,
    ],
];
```

**2. Página de relatório e recursos estáticos** — **não precisa de controller nem de registro de rota**: antes de o profiling começar, o middleware inspeciona o caminho da requisição: um acerto no caminho do relatório `/xhprof` devolve a página de relatório na hora, e um acerto no caminho dos assets (prefixo lido da opção `assets_url`, padrão `/xhprof-assets`) devolve o recurso estático direto.

**3. Configuração** — veja `config/plugin/aaron-dev/xhprof/xhprof.php`.

---

### Laravel

**1. Registre o middleware** — no Laravel 11 e posteriores (o esqueleto slim já não tem `app/Http/Kernel.php`) em `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->append(\ErikWang2013\Xhprof\Laravel\Middleware::class);
})
```

No Laravel 10 e anteriores você ainda acrescenta `\ErikWang2013\Xhprof\Laravel\Middleware::class` ao array `protected $middleware` em `app/Http/Kernel.php`.

**2. Página de relatório e recursos estáticos** — **não precisa de controller nem de registro de rota**: antes de o profiling começar, o middleware inspeciona o caminho da requisição: um acerto no caminho do relatório `/xhprof` devolve a página de relatório na hora, e um acerto no caminho dos assets (prefixo lido da opção `assets_url`, padrão `/xhprof-assets`) devolve o recurso estático direto.

**3. Publique a configuração**:

```sh
php artisan vendor:publish --tag=xhprof-config
```

O arquivo de configuração fica em `config/xhprof.php`. O Laravel descobre o ServiceProvider automaticamente.

**4. CLI e filas** (ative `sample_cli` antes, quando precisar; vem desligado por padrão) — os dois tipos de entrada sem requisição HTTP rodam dentro da janela de amostragem:

- **Workers de fila**: em `AppServiceProvider::boot()`, ligue os quatro eventos ao listener do pacote — uma janela por mensagem (workers residentes não perdem nenhuma):

```php
use ErikWang2013\Xhprof\Laravel\XhprofQueueListener;
use Illuminate\Queue\Events\{JobProcessing, JobProcessed, JobFailed, JobExceptionOccurred};

Event::listen(JobProcessing::class, [XhprofQueueListener::class, 'onJobProcessing']);
Event::listen(JobProcessed::class, [XhprofQueueListener::class, 'onJobProcessed']);
Event::listen(JobFailed::class, [XhprofQueueListener::class, 'onJobFailed']);
Event::listen(JobExceptionOccurred::class, [XhprofQueueListener::class, 'onJobExceptionOccurred']);
```

- **Comandos artisan**: `xhprof:profile` é registrado automaticamente pelo pacote (o Laravel descobre o ServiceProvider) — é só usar:

```sh
php artisan xhprof:profile "migrate --force"
```

- **Scripts próprios / tarefas agendadas**: para entradas que não são artisan (scripts PHP próprios, tarefas em closure) envolva o corpo numa camada:

```php
\ErikWang2013\Xhprof\Laravel\XhprofCli::start();
try { /* your logic */ } finally { \ErikWang2013\Xhprof\Laravel\XhprofCli::stop(); }
```

A janela abre e fecha por tarefa (uma subtarefa despachada de forma síncrona aninha, então só a tarefa mais externa é registrada), e o `request_uri` de uma execução salva é registrado como `cli:<nome do script>`.

---

### ThinkPHP

**1. Registre o middleware** — `app/middleware.php`:

```php
return [
    \ErikWang2013\Xhprof\Thinkphp\Middleware::class,
];
```

**2. Página de relatório e recursos estáticos** — **não precisa de controller nem de registro de rota**: antes de o profiling começar, o middleware inspeciona o caminho da requisição: um acerto no caminho do relatório `/xhprof` devolve a página de relatório na hora, e um acerto no caminho dos assets (prefixo lido da opção `assets_url`, padrão `/xhprof-assets`) devolve o recurso estático direto.

**3. Configuração** — copie `vendor/aaron-dev/xhprof-webman/src/Thinkphp/config/xhprof.php` para o `config/xhprof.php` do projeto. O adaptador acessa o Redis via `Cache::store('redis')` do ThinkPHP, então também é preciso adicionar um store `redis` em `config/cache.php` dentro de `stores` (`'type' => 'redis'`, com host/porta do seu ambiente); um projeto ThinkPHP 8 limpo traz só um store `file`, e sem ele o plugin ignora silenciosamente a gravação.

**Verificado**: depois dos três passos acima num projeto ThinkPHP 8.1.4 limpo, `php think service:discover` termina com código 0, os pedidos de negócio são salvos e a página de relatório `/xhprof` funciona, sem conflito com as funções auxiliares globais do framework.

---

### Hyperf

**1. Registro automático do middleware** — o ConfigProvider adiciona o middleware à fila de middlewares HTTP automaticamente.

**2. Página de relatório e recursos estáticos** — **não precisa de controller nem de registro de rota**: antes de o profiling começar, o middleware inspeciona o caminho da requisição: um acerto no caminho do relatório `/xhprof` devolve a página de relatório na hora, e um acerto no caminho dos assets (prefixo lido da opção `assets_url`, padrão `/xhprof-assets`) devolve o recurso estático direto.

**3. Publique a configuração**:

```sh
php bin/hyperf.php vendor:publish aaron-dev/xhprof-webman
```

A configuração é gravada em `config/autoload/xhprof.php`.

---

### Yii3

**1. Registre o middleware** — `config/web/di/application.php`:

```php
use ErikWang2013\Xhprof\Yii3\XhprofMiddleware;
use Yiisoft\Middleware\Dispatcher\MiddlewareDispatcher;

return [
    MiddlewareDispatcher::class => [
        'class' => MiddlewareDispatcher::class,
        // o primeiro elemento é o middleware mais externo (executa primeiro, termina por último)
        'withMiddlewares()' => [[
            XhprofMiddleware::class,
            // ... other middlewares
        ]],
    ],
];
```

Dois erros fáceis de cometer (ambos medidos):

- **Não** escreva `'__construct()' => ['middlewares' => [...]]`: o `MiddlewareDispatcher::__construct()` aceita apenas um `MiddlewareFactory` e um `EventDispatcherInterface` opcional — **não existe** parâmetro `middlewares`. A lista de middlewares só pode ser injetada pelo **método de instância** `withMiddlewares()`.
- **Não** coloque uma instância (`new XhprofMiddleware(...)`) dentro de `withMiddlewares()`: as definições aceitam apenas uma string de classe, um array de definição ou um callable. Com uma instância, o registro não reporta nada e o `dispatch()` lança um `TypeError` (o `MiddlewareFactory::create()` é tipado como `callable|array|string`).

**2. Página de relatório e recursos estáticos** — **não precisa de controller nem de registro de rota**: o `XhprofMiddleware` é um middleware PSR-15. Antes de o profiling começar ele inspeciona o caminho da requisição: um acerto no caminho do relatório `/xhprof` devolve a página de relatório na hora, e um acerto no caminho de assets (prefixo padrão `/xhprof-assets`) devolve o recurso estático direto. A resposta da página de relatório carrega um `Content-Type: text/html; charset=UTF-8` explícito, vindo da classe de entrada: respostas PSR-7 não têm um valor padrão e o emissor de respostas do Yii3 não adiciona nenhum, então sem isso o navegador renderiza o relatório HTML como texto puro.

**3. Configuração** — os padrões ficam no pacote, em `src/Yii3/config/xhprof.php`; veja "Referência de configuração" para os campos. Para sobrescrevê-los, injete `$config` via DI:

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

O subarray `redis` é específico do Yii3: quando nenhum `CacheInterface` é injetado, o middleware o usa para falar diretamente com o phpredis. Deixe `assets_url` pode ser qualquer prefixo: os links de CSS/JS da página de relatório e o `StaticController` leem a mesma opção (padrão `/xhprof-assets`). As limitações restantes em implantação num subdiretório estão em [Verificação e limitações conhecidas](#verificação-e-limitações-conhecidas).

**4. Requisito de versão** — os componentes `yiisoft/*` dos quais o Yii3 depende exigem PHP >= 8.1. Apesar de este pacote declarar `php >= 8.0`, a integração com o Yii3 não pode ser usada no PHP 8.0.

---

### Symfony

**1. Registre o event subscriber** — `config/services.yaml`:

```yaml
services:
    ErikWang2013\Xhprof\Symfony\XhprofListener:
        tags:
            - { name: kernel.event_subscriber }
```

**2. Página de relatório e recursos estáticos** — **não precisa de controller nem de registro de rota**: antes de o profiling começar o listener inspeciona o caminho da requisição: um acerto no caminho do relatório `/xhprof` devolve a página de relatório na hora, e um acerto no caminho de assets (prefixo padrão `/xhprof-assets`) devolve o recurso estático direto.

**3. Configuração** — os padrões ficam no pacote, em `src/Symfony/config/xhprof.php`; veja "Referência de configuração" para os campos.

**4. Sub-requisições e fallback de exceção** — ele escuta em `kernel.request` (prioridade 10000) e `kernel.response` (prioridade -10000). O `isMainRequest()` filtra sub-requisições de ESI/fragmento, que de outro modo encerrariam o profiling cedo demais; um `register_shutdown_function` idempotente também é registrado quando a requisição começa — se o HttpKernel relançar uma exceção, o `kernel.response` nunca dispara, e sem esse fallback o estado de profiling vazaria para a requisição seguinte.

---

### Slim 4

**1. Registre o middleware** — `public/index.php`:

```php
use ErikWang2013\Xhprof\Slim\XhprofMiddleware;

$app->addRoutingMiddleware();

// precisa ser adicionado por último: a pilha de middlewares do Slim é LIFO; adicionado depois = mais por fora = executa primeiro
$app->add(new XhprofMiddleware(
    $app->getResponseFactory()
));
```

Os três argumentos restantes do construtor são todos opcionais; omita-os para usar os padrões do pacote:

- Argumento 2, `array $config`: o seu array de configuração, mesclado sobre o `src/Slim/config/xhprof.php` do pacote com `array_replace` (substituição do valor inteiro — chaves de lista, como `ignore_url_arr`, nunca são mescladas recursivamente).
- Argumento 3, `CacheInterface $cache`: se for omitido, ele faz um `new \Redis()` preguiçoso (o construtor deliberadamente nunca toca na ext-redis, então uma extensão ausente não explode enquanto o adaptador é construído). Para injetar a sua própria conexão, passe `new \ErikWang2013\Xhprof\Slim\Adapter\RedisAdapter($redis)`, ou qualquer objeto que implemente `ErikWang2013\Xhprof\Core\Contract\CacheInterface`.
- Argumento 4, `LoggerInterface $logger`: se for omitido, é `new \ErikWang2013\Xhprof\Slim\Adapter\LogAdapter()` e **os logs são descartados em silêncio** (o Slim não traz nenhum logger PSR-3). Para registrá-los, passe `new LogAdapter($psrLogger)`, onde `$psrLogger` é um logger PSR-3 que você já tenha.

**Não escreva `$app->add(XhprofMiddleware::class)`**: o `CallableResolver` do Slim transforma essa string de classe em `new XhprofMiddleware($container)` — passando apenas o container e adiando a resolução para o momento da requisição. O resultado é que o `add()` não reporta nada e a primeira requisição lança um `TypeError` — o modo de falha mais difícil de diagnosticar. Use sempre o `new` explícito mostrado acima.

**2. Página de relatório e recursos estáticos** — **não precisa de controller nem de registro de rota**: antes de o profiling começar o middleware inspeciona o caminho da requisição: um acerto no caminho do relatório `/xhprof` devolve a página de relatório na hora, e um acerto no caminho de assets (prefixo padrão `/xhprof-assets`) devolve o recurso estático direto.

**3. Configuração** — os padrões ficam no pacote, em `src/Slim/config/xhprof.php`; veja "Referência de configuração" para os campos.

**4. Ordem de montagem** — a pilha de middlewares do Slim é LIFO (medido com dois middlewares, a ordem de execução é `B:before → A:before → A:after → B:after`): quanto mais tarde você chama `add()`, mais por fora ele fica e mais cedo ele executa. Então o xhprof precisa ser adicionado **por último**, e **depois do `addRoutingMiddleware()`** — caso contrário `/xhprof` não está na tabela de rotas, o RoutingMiddleware lança `HttpNotFoundException` primeiro e a requisição nunca chega ao middleware. A resposta da página de relatório carrega um `Content-Type: text/html; charset=UTF-8` explícito, vindo da classe de entrada: respostas PSR-7 não têm um valor padrão e o `ResponseEmitter` do Slim não adiciona nenhum, então sem isso o navegador renderiza o relatório HTML como texto puro.

---

### WordPress

**1. Instale o mu-plugin** — copie o arquivo de bootstrap do pacote para `wp-content/mu-plugins/`:

```sh
cp vendor/aaron-dev/xhprof-webman/wordpress/xhprof-webman.php wp-content/mu-plugins/
```

O `wordpress/xhprof-webman.php` traz um cabeçalho de plugin e inicializa o `Wordpress\XhprofPlugin`. Os mu-plugins são carregados automaticamente — não há nada para habilitar no wp-admin.

**2. Página de relatório e recursos estáticos** — **não precisa de controller nem de registro de rota**: antes de o profiling começar a classe de entrada inspeciona o caminho da requisição: um acerto no caminho do relatório `/xhprof` devolve a página de relatório na hora, e um acerto no caminho de assets (prefixo padrão `/xhprof-assets`) devolve o recurso estático direto.

**3. Configuração** — os padrões ficam no pacote, em `src/Wordpress/config/xhprof.php`; veja "Referência de configuração" para os campos. Use `ignore_url_arr` para excluir caminhos de alta frequência, como `wp-cron.php` e `admin-ajax.php`.

Para sobrescrever a configuração (endereço do Redis, `auth_token`, …) defina uma constante no `wp-config.php` (o mu-plugin é carregado tarde o suficiente para que a constante já esteja disponível):

```php
define('XHPROF_WEBMAN_CONFIG', [
    'auth_token' => 'your-token',
    'redis' => ['host' => '127.0.0.1', 'port' => 6379, 'password' => '', 'database' => 0],
]);
```

Como alternativa, registre um hook no filtro `xhprof_webman_config` (a partir de um tema ou plugin): ele é aplicado por cima da constante, com o mesmo formato de array.

**4. Um limite estrutural da janela de profiling** — a janela é `plugins_loaded` → `shutdown`, e ela **não inclui** o bootstrap do `wp-settings.php` nem o carregamento dos próprios plugins. Esse é um limite estrutural do WordPress: o trabalho feito nessa fase não pode ser perfilado.

---

### Joomla

**1. Instale o plugin** — copie o diretório `joomla/` do pacote para o `plugins/system/xhprof/` do site:

```sh
cp -r vendor/aaron-dev/xhprof-webman/joomla/ plugins/system/xhprof/
```

O diretório `joomla/` do pacote *é* o plugin: o manifesto `xhprof.xml`, o `services/provider.php` e o `src/Extension/Xhprof.php`. A classe de entrada é `ErikWang2013\Xhprof\Joomla\Extension\Xhprof` (um `CMSPlugin`). Depois de copiar, rode o Discover em "Sistema → Gerenciar → Extensões → Discover" e instale/habilite o plugin.

**2. Página de relatório e recursos estáticos** — **não precisa de controller nem de registro de rota**: antes de o profiling começar o plugin inspeciona o caminho da requisição: um acerto no caminho do relatório `/xhprof` devolve a página de relatório na hora, e um acerto no caminho de assets (prefixo padrão `/xhprof-assets`) devolve o recurso estático direto.

**3. Configuração** — os padrões ficam no pacote, em `src/Joomla/config/xhprof.php`; veja "Referência de configuração" para os campos. **Trade-off conhecido**: ele lê o arquivo de configuração do pacote em vez de ler os parâmetros do plugin — parâmetros de plugin exigem uma leitura no banco de dados, e a configuração é lida a cada requisição.

**4. Fronteiras do profiling** — a janela é `ApplicationEvents::AFTER_INITIALISE` → `ApplicationEvents::AFTER_RESPOND`; um `register_shutdown_function` idempotente também é registrado em `AFTER_INITIALISE`, porque não há garantia de que `AFTER_RESPOND` seja alcançado no caminho de exceção — sem esse fallback o estado de profiling vazaria para a requisição seguinte.

---

### Drupal

**1. Habilite o módulo** — o `drupal/xhprof/` do pacote é um módulo Drupal padrão (`xhprof.info.yml` / `xhprof.routing.yml` / `xhprof.services.yml`). Coloque-o em `modules/custom/xhprof/` do seu site e habilite-o na página "Extend" (ou com `drush en xhprof`).

**2. Página de relatório e recursos estáticos** — o Drupal é **o único dos doze frameworks que segue o formato «módulo + rotas»**: o `xhprof.routing.yml` registra o caminho do relatório `/xhprof` e o dos recursos `/xhprof-assets`, servidos por padrão pelo controller do módulo; as outras onze classes de entrada fazem curto-circuito antes de o profiling começar e servem a página de relatório e os recursos estáticos sem registrar rotas. **Com um prefixo `assets_url` próprio, os recursos passam ao middleware**: o path da rota de recursos do módulo é fixo no `xhprof.routing.yml` (`/xhprof-assets/{file}`) e nunca casa com outro prefixo.

**3. Configuração** — a configuração é config tipada de nível de módulo: os padrões ficam em `drupal/xhprof/config/install/xhprof.settings.yml`, com o schema em `drupal/xhprof/config/schema/xhprof.schema.yml`. Veja "Referência de configuração" para os campos.

**4. Registro do middleware** — registre o serviço do middleware no `xhprof.services.yml` do módulo:

```yaml
services:
  xhprof.http_middleware:
    class: ErikWang2013\Xhprof\Drupal\XhprofMiddleware
    arguments: ['@config.factory', '@logger.factory']
    tags:
      - { name: http_middleware, priority: 1000 }
```

O kernel interno é **inserido automaticamente como argumento 0 do construtor** pelo `StackedKernelPass` do Drupal — **não o escreva você mesmo**: fazer isso gera dois kernels internos, o que falha na compilação do container no Drupal <= 11.2.x (incluindo todo o 10.x) e lança um TypeError a cada requisição no 11.3.0 e acima. O profiling para no `finally`.

**5. Observações**

- `priority: 1000` coloca o middleware **fora do cache de página** (a maior prioridade que já existe no core é a de negociação: 400 no D10, 500 no D11, enquanto o cache de página é 200), então **requisições servidas pelo cache de página do Drupal ainda são perfiladas**. Para uma ferramenta de profiling esse é o comportamento pretendido, mas o usuário deve saber disso.
- O cache funciona sem nenhuma configuração: o middleware usa por padrão o adaptador Redis que acompanha este pacote (o pacote depende obrigatoriamente da ext-redis), e também aceita um argumento opcional `CacheInterface` via `arguments` no `services.yml` para sobrescrevê-lo. Se o cache estiver indisponível, uma gravação que falhou é engolida pelo `XhprofProfiler::stop()` em uma única linha de log — **nenhum erro é levantado**.
- Requisições para a página de relatório `/xhprof` e para `/xhprof-assets/*` **não são perfiladas**: o middleware pula o profiling por caminho antes do `xhprofStart()`. A resposta ainda é produzida pelo Controller do `xhprof.routing.yml` (**isto não é um curto-circuito**). Portanto, mesmo com `ignore_url_arr` definido como `[]` (não filtrando nada), essas duas requisições nunca aparecem no relatório.

### PHP puro (sem framework)

Para aplicações sem framework, com apenas um front controller (como `public/index.php`).

**1. Adicione uma linha no topo do arquivo de entrada**:

```php
\ErikWang2013\Xhprof\Native\XhprofBootstrap::start();
```

Para mudar a configuração, passe o array nessa mesma linha (o conjunto de chaves é o mesmo das outras onze; os padrões ficam em `src/Native/config/xhprof.php`):

```php
\ErikWang2013\Xhprof\Native\XhprofBootstrap::start([
    'enable' => true,
    'auth_token' => 'xxx',
]);
```

O segundo e o terceiro argumentos são pontos de injeção opcionais: `CacheInterface $cache` e `LoggerInterface $logger` (por padrão, o adaptador Redis deste pacote e `error_log`). O valor de retorno é a instância de entrada desta requisição (`stop()` é idempotente); chame-o para parar mais cedo no mesmo processo.

**2. Página de relatório e recursos estáticos** — **não precisa de controller nem de registro de rota**: esta linha inspeciona o caminho da requisição antes de o profiling começar: um acerto no caminho do relatório `/xhprof` devolve a página de relatório na hora (com `Content-Type: text/html; charset=UTF-8` e `Cache-Control: no-cache, private`; `auth_token` continua valendo), e um acerto no caminho dos assets (o prefixo é lido da opção `assets_url`, padrão `/xhprof-assets`) devolve o recurso estático direto. **O custo está escrito às claras**: depois de atender esses dois caminhos há um `exit` — o resto da requisição (as rotas após esta linha, o bootstrap do contêiner, o início da sessão e a lógica de encerramento registrada pela própria aplicação) não roda.

**3. Janela de profiling = esta linha → encerramento do processo** (o que se registra é `register_shutdown_function`). **Os limites, como são**: não inclui o código **anterior** a esta linha (autoload do composer, bootstrap do front controller) nem o que outros processos ou extensões fazem (a análise da requisição no php-fpm, o tratamento do lado do nginx). Fim normal, `exit` e Error / exceções não capturados chegam ao ponto de parada; `SIGKILL` / OOM killer não — o estado do profiling some com o processo e não fica para a próxima requisição. Para estreitar o escopo há a opção `ignore_url_arr` (correspondência de subcadeia sobre `uri()`, vale sem mexer no código).

**4. Rode de verdade uma vez com `php -S`**:

```sh
# No topo de public/index.php há XhprofBootstrap::start(), e esse arquivo é o front controller
php -S 127.0.0.1:8000 -t public public/index.php
```

Acesse `http://127.0.0.1:8000/` para gerar dados e depois `http://127.0.0.1:8000/xhprof` para ver o relatório — os dois no mesmo processo, e os assets também ficam verificados.

---

### Yii2

Para o Yii2 (`yiisoft/yii2 ^2.0`, PHP >= 8.0). **Este não é o mesmo framework que o Yii3**: o Yii3 é a reescrita PSR-15, enquanto o Yii2 traz os seus próprios `yii\web\Request` / `Response` e o seu próprio ciclo de vida da aplicação, então ele tem a sua própria classe de entrada.

**1. Registre a classe de bootstrap** — `config/web.php`:

```php
'bootstrap' => [
    [
        'class' => \ErikWang2013\Xhprof\Yii2\XhprofBootstrap::class,
        'config' => ['auth_token' => 'xxx'],   // opcional; o conjunto de chaves está em src/Yii2/config/xhprof.php
    ],
],
```

Essa é a forma padrão do ponto de extensão do próprio Yii2, o `yii\base\BootstrapInterface`: a chave `config` da definição em array é atribuída à classe de entrada como **propriedade pública** pelo contêiner (`cache` / `logger` são pontos de injeção da mesma forma — passe uma instância para substituir o adaptador Redis padrão ou o `error_log`).

**2. Página de relatório e recursos estáticos** — **sem controller, sem rota e sem mexer no urlManager**: a classe de bootstrap inspeciona o caminho da requisição em `Application::EVENT_BEFORE_REQUEST`, serve a página de relatório direto no caminho do relatório `/xhprof` e encerra a requisição, e serve os recursos estáticos no prefixo de assets (lido da opção `assets_url`, padrão `/xhprof-assets`). Os dois caminhos fazem curto-circuito antes de o profiling começar.

**3. Janela de profiling = `EVENT_BEFORE_REQUEST` → `EVENT_AFTER_REQUEST`.** Observe que o Yii2 dispara o `EVENT_AFTER_REQUEST` **antes** de a resposta ser enviada (o `run()` em `base/Application.php`), então o envio da resposta não está dentro da janela. **O caminho de exceção depende do fallback de shutdown**: o `run()` só captura `ExitException`, então qualquer outro throwable lançado pelo seu código faz o `EVENT_AFTER_REQUEST` nunca disparar — por isso a classe de entrada registra um `register_shutdown_function` como fallback quando começa a amostrar (a mesma forma do Symfony / Joomla).

**4. Aplicações de console não são afetadas** — o `yii\console\Application` não sobrescreve o `run()`, então comandos de CLI (cron, migrations, filas) **disparam** o `EVENT_BEFORE_REQUEST`; a classe de entrada checa `instanceof yii\web\Application` primeiro no `bootstrap()` e não pendura nenhum hook nos consoles.

**5. O IP do cliente segue a semântica do próprio framework** — o `getRealIp()` delega ao `Request::getUserIP()`: por padrão o Yii2 filtra cabeçalhos de encaminhamento como o `X-Forwarded-For` por meio de `secureHeaders` (o padrão seguro dele), então atrás de um proxy reverso o que se obtém é o `REMOTE_ADDR`. Para registrar o IP real do cliente, configure `trustedHosts` no componente request da aplicação (depois de configurado, o Yii2 devolve o primeiro endereço não confiável andando da direita para a esquerda — deliberadamente diferente dos outros adaptadores, que sempre pegam a primeira entrada). Essa é uma decisão de segurança do próprio framework; este pacote não decide em quem um site deve confiar.

**6. Configuração** — os padrões ficam em `src/Yii2/config/xhprof.php` e são sobrescritos com a chave `config` do passo 1; o subarray `redis` opcional (usado para falar direto com o phpredis quando nenhum `cache` é injetado) aceita as mesmas chaves dos outros frameworks: `host` / `port` / `password` / `database` / `timeout`.

---

## Referência de configuração

Todos os frameworks compartilham estas opções de configuração:

| Config | Tipo | Padrão | Descrição |
|--------|------|---------|-------------|
| `enable` | bool | `true` | Habilita/desabilita o profiling |
| `sample_rate` | float | `1.0` | Amostragem proporcional: cada requisição é registrada com essa probabilidade (por exemplo, `0.05` = 5% das requisições); `1.0` = amostrar tudo, `<=0` ou `false` = não amostrar nada |
| `trigger_token` | string\|null | `null` | Amostragem sob demanda: quando definido, qualquer requisição com o cabeçalho `X-Xhprof-Token: <valor>` é **sempre amostrada** (ignora o `sample_rate`, mesmo `0`); `null` ou string vazia = desligado, o cabeçalho é totalmente ignorado. Só o cabeçalho, **nunca na query**. Ele consegue forçar a amostragem completa de qualquer requisição, então use um valor aleatório longo e compartilhe só com pessoas confiáveis |
| `auth_basic` | string\|null | `null` | Credencial HTTP Basic (`user:password`, separada no primeiro dois-pontos; a senha pode conter dois-pontos). É uma relação **ou** com o `auth_token`: qualquer um dos dois configurado já vale, qualquer um que passe libera; nenhum dos dois = sem autenticação. **Apache+CGI/FastCGI remove o cabeçalho `Authorization` por padrão** (precisa de `CGIPassAuth On`, 2.4.13+); nginx+php-fpm não é afetado |
| `ip_allowlist` | array | `[]` | Lista de IPs permitidos na página de relatório, comparada **byte a byte**: sem faixas CIDR e sem normalização de IPv6 (`2001:0db8::1` e `2001:db8::1` são duas strings diferentes). Vazio = desligado; um valor que não seja array rejeita tudo (fail closed, uma linha de log de erro). O valor vem de `getRealIp()` e precisa ser lido junto com o `trusted_proxies` |
| `trusted_proxies` | array | `[]` | **Uma declaração de implantação, não imposição técnica**: só depois de declarar "há um proxy confiável na minha frente" o `ip_allowlist` aceita um IP de cliente vindo de `X-Forwarded-For`/`X-Real-IP`. A maioria dos adaptadores usa os cabeçalhos de encaminhamento incondicionalmente — declarar isto **não** impede um XFF forjado, então só é seguro atrás de um proxy sob seu controle |
| `webhook_url` | string\|null | `null` | Depois de uma execução lenta (`wt >= view_wtred`) ser salva, faz POST de um JSON (`run_id`/`uri`/`wt`/`ct`/`ip`/`time`) para este endereço. Vazio = nada é enviado. **Não é uma fila**: não espera resposta, não tem retentativas nem compensação em disco; um endpoint lento ou fora do ar só perde esta notificação |
| `sample_cli` | bool | `false` | Amostrar também CLI / requisições sem HTTP: com `true`, o `request_uri` de uma execução salva é registrado como `cli:<nome do script>`; `false` = sempre ignorado (o padrão, incluindo workers de fila e tarefas agendadas). Se ela faz efeito depende da entrada: o Laravel já traz suporte embutido (listener de fila + `XhprofCli`, veja a seção do Laravel), a entrada de PHP puro trabalha em CLI por natureza (sem dependência de HTTP); a entrada dos demais frameworks é só HTTP e precisa de uma camada manual |
| `symbol_lookup_url` | string\|null | `null` | Modelo de link para o código-fonte: a página de relatório renderiza `<modelo>?symbol=<nome da função codificado para URL>`; `null`/vazio = sem link |
| `max_runs_per_minute` | int\|null | `null` | Orçamento adaptativo: no máximo quantas execuções são salvas por minuto (contador por minuto; acima disso nada é amostrado); `null`/não positivo = desligado. Quando o cache está indisponível ou lança exceção, ele falha aberto (fail open — a amostragem segue o `sample_rate` normalmente); **a amostragem por gatilho não está sujeita a ele** |
| `time_limit` | int | `0` | Perfila apenas requisições acima de n segundos; 0 significa todas |
| `log_num` | int | `1000` | Número máximo de registros |
| `view_wtred` | int | `3` | Destaca em vermelho as linhas com tempo de resposta > n segundos |
| `ignore_url_arr` | array | `["/xhprof"]` | Caminhos de URL a ignorar |
| `assets_url` | string | `/xhprof-assets` | Prefixo de URL dos recursos estáticos |
| `auth_token` | string\|null | `null` | Quando definido, a página de relatório exige `?token=xxx`. **O padrão `null` significa sem autenticação**: a classe de entrada assume a página de relatório e os recursos estáticos **antes** de a autenticação da aplicação hospedeira rodar (veja o trade-off em "Página de relatório e recursos estáticos"), então sem token qualquer um que alcance esse caminho pode ler a URI da requisição, o IP de origem e os nomes de funções de todas as execuções — implantações públicas e multi-tenant **precisam** defini-lo; quando não definido, cada renderização registra um aviso |
| `key_prefix` | string | `xhprof` | Prefixo das chaves no Redis; use valores distintos por projeto quando compartilhar um mesmo Redis |
| `log_ttl` | int | `604800` | Retenção dos dados em segundos (padrão: 7 dias) |
| `locale` | string\|null | `null` | Idioma da página de relatório: `zh_CN`/`en`/`ko`/`ru`/`de`/`fr`/`es`/`pt`/`ar`/`hi`/`bn`/`id`/`ja`; `null` = seguir o `Accept-Language` do navegador e, sem correspondência, usar chinês; `?lang=xx` sobrescreve em uma requisição |

As limitações conhecidas dessas opções em cada framework estão em [Verificação e limitações conhecidas](#verificação-e-limitações-conhecidas).

Baixar o `sample_rate` é a única forma de cortar a sobrecarga proporcionalmente (`0.05` registra 5% das requisições); o `ignore_url_arr` continua excluindo caminhos inteiros, e os dois se combinam. A decisão acontece uma vez por requisição, no ponto de entrada da amostragem, e não afeta como as execuções existentes são lidas ou retidas. Valores inválidos (por exemplo `'5%'`, `'disabled'`) caem para `1.0`: amostrar a mais é melhor do que não registrar nada em silêncio, o que faria a página de relatório parecer quebrada.

Para limpar os dados de profiling: para esvaziar só a lista use `DEL <prefix>:run_id` — as chaves de dados expiram naturalmente com o `log_ttl`, e os ids órfãos que sobrarem no índice são ignorados pela lista; para limpar tudo, faça uma varredura de `<prefix>:request_log:*` e `<prefix>:xhprof_log:*` e apague essas chaves junto com a lista de índice (o `DEL` não aceita curingas, então primeiro liste as chaves com `redis-cli --scan --pattern '<prefix>:*'` — não use `KEYS`). A lista de índice não tem TTL de propósito: ela é limitada pelo `log_num` e é apenas uma lista de ponteiros para as chaves de dados (o `<prefix>` é o valor de `key_prefix` configurado neste projeto).

**Amostragem por gatilho (`trigger_token`)**

O gatilho sob demanda e a amostragem proporcional são dois eixos independentes — primeiro julga-se o gatilho, depois o sorteio: com o `trigger_token` definido, a produção pode baixar o `sample_rate` para `0` (nada é amostrado na operação normal) e, quando for preciso investigar, enviar uma requisição com o cabeçalho `X-Xhprof-Token`, e essa requisição é amostrada por completo. A chave é comparada com `hash_equals`, de tempo constante; ela só é aceita no cabeçalho da requisição — não a passe na query string (queries acabam em logs de acesso, no `Referer` e no histórico do navegador). O gatilho não contorna o `ignore_url_arr` (requisições da página de relatório e dos recursos estáticos continuam sendo ignoradas mesmo com a chave), e `enable: false` continua sendo o interruptor geral.

**Autenticação da página de relatório (`auth_token` e `auth_basic`)**

`auth_token` (`?token=xxx`) e `auth_basic` (HTTP Basic) são uma relação **ou**: qualquer um dos dois configurado já vale, qualquer um que passe libera; nenhum dos dois = sem autenticação (o padrão, com uma linha de aviso no log a cada renderização). Uma credencial Basic tem o formato `user:password` (separada no primeiro dois-pontos; a senha pode conter dois-pontos, e as duas metades, usuário e senha, são comparadas com `hash_equals`); quando o Basic está configurado e a verificação falha, a resposta é 401 com `WWW-Authenticate` — a única coisa que faz o navegador abrir a caixa de credenciais —, enquanto uma falha só de token retorna 403. **Não autenticar por padrão é uma decisão deliberada**: a classe de entrada assume a página de relatório **antes** de a autenticação da aplicação hospedeira rodar, então sem nada configurado qualquer um que alcance esse caminho pode ler a URI da requisição, o IP de origem e os nomes de funções de todas as execuções — implantações públicas e multi-tenant **precisam** configurar um dos dois. **Armadilha de implantação**: Apache + CGI/FastCGI remove o cabeçalho `Authorization` por padrão, então o Basic nunca vai conferir (a resposta fica 401 para sempre) — precisa de `CGIPassAuth On` (2.4.13+) ou de uma variável encaminhada equivalente; nginx + php-fpm não é afetado.

**Lista de IPs permitidos e proxies confiáveis (`ip_allowlist` / `trusted_proxies`)**

A lista compara **byte a byte**: sem faixas CIDR e sem normalização de IPv6 (`2001:0db8::1` e `2001:db8::1` são duas strings diferentes); vazio = desligado; um valor que não seja array **rejeita tudo** e grava uma linha de erro (fail closed — desligar em silêncio seria largar discretamente uma camada de controle de segurança). O valor verificado vem do `getRealIp()` do adaptador, e a maioria dos adaptadores usa o cabeçalho de encaminhamento **incondicionalmente** ao ver `X-Forwarded-For` / `X-Real-IP`: comparar esse valor direto deixaria qualquer cliente forjar o próprio endereço e contornar a lista. Daí o `trusted_proxies`: quando o valor do IP vem de um cabeçalho de encaminhamento, exige-se uma declaração `trusted_proxies` não vazia, caso contrário a requisição é rejeitada e registrada. **Isto é uma declaração de implantação, não imposição técnica**: declarar não impede um XFF forjado, e só é seguro quando a aplicação realmente roda atrás de um proxy sob seu controle — quais saltos intermediários são confiáveis é responsabilidade da configuração do seu proxy. O portão da lista roda antes da verificação de credenciais (rejeição = 403).

**Webhook de requisições lentas (`webhook_url`)**

Depois que uma execução com tempo de resposta `wt >= view_wtred` é salva, um payload JSON (campos: `run_id` / `uri` / `wt` / `ct` / `ip` / `time`) é enviado por POST para este endereço. Vazio = nada é enviado. **Não é uma fila**: fire-and-forget — conecta, escreve a requisição, fecha o socket, nunca espera resposta e nunca lê o código de status, sem retentativas e sem compensação em disco; um endpoint lento ou fora do ar simplesmente perde esta notificação (o timeout de conexão é espremido para 200ms, mas a resolução DNS não está sujeita a ele). Qualquer falha grava uma linha de erro e nunca afeta a requisição de negócio. A lista destaca linhas com um `>` estrito, enquanto a condição do webhook é `>=` — o limite difere em um nível.

**Orçamento adaptativo (`max_runs_per_minute`)**

No máximo quantas execuções são salvas por minuto: o que se conta é **o número de requisições que chegam ao ponto de entrada da amostragem** (incluindo as que perdem o sorteio — a checagem vem antes do sorteio); acima disso nada é amostrado até o minuto virar; `null`/não positivo = desligado. O contador vive no cache: uma chave `<key_prefix>:budget:<YmdHi>` (por exemplo `xhprof:budget:202610032316`) aparece no Redis, recebe TTL de 120 segundos no primeiro incr e expira de volta a zero sozinha — vê-la numa inspeção de operação é normal. Quando o cache está indisponível ou lança exceção, ele **falha aberto (fail open)**: a amostragem segue o `sample_rate` normalmente, e o mecanismo de orçamento nunca faz uma requisição falhar nem para de amostrar em silêncio. **A amostragem por gatilho não está sujeita a ele**: quem tem a chave para investigar não deveria ficar de fora por causa do orçamento (ordem de decisão: gatilho → orçamento → sorteio).

**Seletor de idioma da página de relatório**

A lista suspensa à direita da navegação enumera os 13 idiomas pelo **próprio nome** (o `_meta.name` de cada catálogo, por exemplo 한국어, 日本語). O link de cada opção é montado a partir da **string de consulta da página atual** (`XhprofLib::report_url()`), então `?token=`, a ordenação, `run` e todos os demais parâmetros seguem junto; trocar de idioma **não sai da visualização atual** — em um relatório de execução você continua na mesma execução.

**Diagnóstico na página de relatório**

O cartão mais alto do corpo do relatório é o de Diagnóstico (logo abaixo da descrição da execução): primeiro Por que está lento (no máximo 3 causas) e depois Outras descobertas (no máximo 3 verificações). O link ver após cada conclusão abre a página de detalhes do método; a recursão (R4) só tem link quando o nome simples está realmente na tabela de símbolos — o xhprof expande a recursão em `fib@1`/`fib@2`, e se só existirem os nomes expandidos, a página de detalhes não encontra `fib`. As seis regras e seus limites:

- **R1** tempo exclusivo ≥ 10% do tempo total da requisição;
- **R2** número de chamadas ≥ 1000;
- **R3** chamadas de uma mesma aresta ≥ 500 **e** tempo exclusivo da função chamada ≥ 5% do tempo total da requisição;
- **R4** um mesmo símbolo aparece em ≥ 2 profundidades diferentes (recursão);
- **R5** pico de memória próprio ≥ 30% do pico global;
- **R6** tempo exclusivo > tempo inclusivo (`excl_wt > wt`, logicamente impossível) — uma sonda de integridade dos dados, que nunca dispara com dados saudáveis.

Os limites são constantes em `src/Core/Analysis/Analyzer.php` e hoje **nenhuma opção de configuração** consegue alterá-los ou desativar o cartão (com `enable` desligado nada é amostrado, logo não há o que diagnosticar). Ele aparece **apenas na visualização de execução única de nível superior**: nem a visualização diff nem a página de detalhes de um método o renderizam — os `$symbol_tab`/`$totals` que recebem não são valores de uma única execução (no modo diff são os incrementos run2 − run1).

---

## Inicialização manual

Se a detecção automática de framework falhar, você pode injetar os adaptadores manualmente:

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

**Além dos quatro frameworks que o `autoDetect()` conhece, os outros oito (Yii2 / Yii3 / Symfony / Slim 4 / WordPress / Joomla / Drupal / PHP puro) não podem chamar o `Xhprof::bootstrap()` sem argumentos** — sem argumentos ele passa pelo `autoDetect()`, que só conhece os ramos webman / Laravel / ThinkPHP / Hyperf e lança `Unsupported framework` nesses oito. Passe os 5 adaptadores explicitamente, como no exemplo acima (a classe de entrada que acompanha cada framework já faz isso por você).

---

## Arquitetura e design

O Core alcança o framework por exatamente 5 contratos, todos em `src/Core/Contract/`:

| Contrato | Métodos | Finalidade |
|----------|---------|---------|
| `RequestInterface` | `get()` `all()` `method()` `header()` `host()` `uri()` `url()` `getRealIp()` | Ler dados da requisição, casar o caminho do relatório, montar links da página de relatório |
| `ResponseInterface` | `withBody()` `withHeaders()` `withStatus()` `file()` `send()` | Emitir a página de relatório, os recursos estáticos e 400/403 |
| `ConfigInterface` | `get()` | Ler a configuração do plugin: `get('xhprof')` para o bloco inteiro, `get('xhprof.assets_url')` para uma folha |
| `CacheInterface` | `get()` `set()` `mget()` `incr()` `lPush()` `rPop()` `lRange()` `del()` `decr()` | Leituras e escritas no Redis |
| `LoggerInterface` | `error()` | Avisos de extensões ausentes e de gravações que falharam |

Cada framework fornece 5 adaptadores que implementam esses contratos, registrados no Core pelo `Xhprof::bootstrap()`. Tudo que é específico de um framework fica dentro do diretório `src/<Fw>/` daquele framework.

**Restam apenas dois acoplamentos a frameworks no Core**:

1. A cadeia de `class_exists()` em `Xhprof::autoDetect()` (`Webman\App` → `Illuminate\Foundation\Application` → `think\App` → `Hyperf\Context\ApplicationContext`), alcançada apenas pelo `bootstrap()` sem argumentos.
2. A chave de corrotina do Hyperf embutida no código: `Xhprof::markHyperfContext()` mais as checagens de existência de `\Hyperf\Context\Context`, que decidem se os adaptadores vão para propriedades estáticas do processo inteiro ou para o Context da corrotina.

**Os outros oito frameworks nunca passam pelo `autoDetect()` — todos usam injeção explícita**: cada classe de entrada constrói os seus próprios 5 adaptadores e os passa para `Xhprof::bootstrap($req, $res, $cfg, $cache, $log)`. A razão é que, em frameworks PSR-7 / com objetos de requisição nativos do framework, o Request/Response só pode ser obtido do pipeline da requisição, então um `bootstrap()` sem argumentos não tem como funcionar por construção; um segundo benefício é que o `autoDetect()` fica congelado nos quatro frameworks atuais.

![Arquitetura](./images/architecture.svg)

O primeiro diagrama é a **estrutura**: a classe de entrada de cada um dos doze frameworks, os 5 contratos, as três camadas do Core e os dois únicos acoplamentos que restam.

![Razões do design](./images/design.svg)

O segundo diagrama é o **raciocínio**: cinco trade-offs dispostos como decisão / motivo / custo, encabeçados por "mudanças em `src/Core/` pelos 8 frameworks adicionados depois = 0".

---

## Ciclo de vida da requisição

Uma requisição perfilada:

1. **Antes de o profiling começar**, a classe de entrada inspeciona o caminho: um acerto no caminho do relatório devolve a página de relatório na hora; um acerto no caminho de assets devolve o recurso estático na hora. Nenhum dos dois caminhos é perfilado, e nenhum dos dois entra no fluxo abaixo.
2. O `XhprofProfiler::isEnabled()` lê `enable` da configuração; se o profiling estiver desligado ou faltar uma extensão, todo o bloco é pulado.
3. `Xhprof::xhprofStart()` → `XhprofProfiler::start()` → `xhprof_enable(XHPROF_FLAGS_NO_BUILTINS + XHPROF_FLAGS_CPU + XHPROF_FLAGS_MEMORY)`.
4. A lógica de negócio executa.
5. `finally { Xhprof::xhprofStop(); }` → `xhprof_disable()`, e então `XHProfRunsDefault::save_run()` grava no Redis. `finally` em vez de um comando solto, para que uma exceção lançada ainda limpe o estado de profiling e salve o run.
6. O navegador abre a página de relatório; o `Xhprof::index()` lê os dados de volta do Redis e os renderiza.

![Ciclo de vida](./images/lifecycle.svg)

| Framework | Profiling começa | Profiling termina |
|-----------|-----------------|----------------|
| webman / Laravel / ThinkPHP / Hyperf | Entrada do middleware (`process()` / `handle()`) | `finally` |
| Yii3 / Slim 4 | PSR-15 `process()` | `finally` |
| Symfony | `kernel.request` (prioridade 10000) | `kernel.response` (prioridade -10000), mais um fallback de shutdown |
| WordPress | `plugins_loaded` | `shutdown` |
| Joomla | `onAfterInitialise` | `onAfterRespond`, mais um fallback de shutdown |
| Drupal | `http_middleware` (prioridade 1000, o mais externo) | `finally` |
| PHP puro (sem framework) | Uma linha `XhprofBootstrap::start()` no topo do arquivo de entrada | Encerramento do processo (`register_shutdown_function`), e `stop()` para parar antes |
| Yii2 | `EVENT_BEFORE_REQUEST` | `EVENT_AFTER_REQUEST` (dispara antes de a resposta ser enviada), mais um fallback de shutdown |

---

## Estrutura do projeto

```
xhprof-webman/
├── src/
│   ├── Core/                     # Agnóstico de framework: contratos, página de relatório, Redis, assets
│   │   ├── Contract/             # as 5 interfaces de contrato
│   │   ├── XhprofLib/            # renderização do relatório e armazenamento de runs (de phacility/xhprof)
│   │   ├── Xhprof.php            # fachada estática: bootstrap() / index()
│   │   ├── XhprofProfiler.php    # xhprof_enable/disable e configuração
│   │   ├── StaticController.php  # recursos estáticos de /xhprof-assets
│   │   ├── MiddlewareTrait.php   # wrapper de profiling compartilhado por Laravel / ThinkPHP
│   │   └── RedisAdapterTrait.php # implementação compartilhada do adaptador Redis
│   ├── Webman/ Laravel/ Thinkphp/ Hyperf/            # os 4 frameworks já existentes
│   ├── Yii3/ Symfony/ Slim/ Wordpress/ Joomla/ Drupal/   # os 6 novos frameworks
│   ├── Yii2/                     # Yii2: classe de entrada BootstrapInterface e 5 adaptadores
│   ├── Native/                   # PHP puro (sem framework): classe de entrada e 5 adaptadores
│   └── html/                     # assets da página de relatório (css / js / images / pet.svg ícone do site e ícone da marca)
├── wordpress/                    # arquivo de bootstrap do mu-plugin (com cabeçalho de plugin)
├── joomla/                       # plugin Joomla (CMSPlugin + manifesto)
├── drupal/xhprof/                # módulo Drupal padrão (info / routing / services + controller)
├── tools/contracts/              # ciclo de verificação independente: assinaturas e semântica contra os pacotes reais dos frameworks (`legacy-symfony64/` e `legacy-symfony8/` são as duas pernas de versões antigas)
├── tools/i18n/                   # cadeia de ferramentas de tradução do README e dos três SVGs (gerar / verificar / autoteste)
├── docs/i18n/                    # os 12 resultados traduzidos (inglês, coreano, russo, alemão, francês, espanhol, português, árabe, hindi, bengali, indonésio, japonês)
├── tests/                        # PHPUnit: testes dos adaptadores, da fiação, do Core, e paridade estrutural dos 14 READMEs
├── demo/                         # demonstração docker compose (entrada em PHP puro, página de relatório sem instalar nada)
└── docs/images/                  # diagramas do README
```

Com exceção do Drupal, todo diretório `src/<Fw>/` tem o mesmo formato:

```
src/<Fw>/
├── Adapter/{Request,Response,Config,Redis,Log}Adapter.php
├── <EntryClass>.php
└── config/xhprof.php             # as mesmas 19 chaves de configuração de todos os outros frameworks
```

O `src/Drupal/` é a única exceção: ele não tem diretório `config/` — a configuração dele fica em config tipada de nível de módulo (`drupal/xhprof/config/install/xhprof.settings.yml`).

---

## Verificação e limitações conhecidas

**O que é provado mecanicamente**

| Item | Como |
|------|-----|
| Comportamento dos adaptadores e do wiring das entradas | `tests/Unit/Adapter/*Test.php`: habilitado → salvo / desabilitado → não salvo / exceção de negócio → ainda assim salvo via `finally` |
| Os doze frameworks compartilham um mesmo conjunto de chaves de configuração | teste de paridade de config (conjuntos de chaves, não byte a byte; os comentários podem diferir) |
| Os dois READMEs espelham um ao outro | teste de paridade do README: compara a sequência de títulos `##` / `###` e o número de blocos de código |
| Os métodos que os adaptadores chamam realmente existem | ciclo de verificação `tools/contracts/` (job próprio de CI, **três pernas**: a perna principal instala os pacotes mais recentes de cada framework, o projeto separado `tools/contracts/legacy-symfony64` roda o mesmo caso do Symfony contra o 6.4, e a terceira, `tools/contracts/legacy-symfony8`, roda Symfony 8.1 + Laravel 13 no PHP 8.6): instala pacotes reais dos frameworks (`drupal/core` real para o Drupal, dois pacotes de versão reais do CMS para o Joomla) e verifica por reflection que cada método / constante / função global existe **para os dez frameworks do ciclo** (Slim / Symfony / Yii3 / Yii2 / Joomla / WordPress / Drupal / Laravel / Webman / ThinkPHP); PHP puro / Hyperf não estão no ciclo, cada um por um motivo diferente — veja abaixo |
| Semântica dos adaptadores | O mesmo ciclo instancia objetos reais de request e response e executa os adaptadores, com dois invariantes: `uri()` não carrega scheme/host, e `withHeaders()` continua valendo depois de `file()`. O número de SKIP do ciclo é uma constante congelada (2 na perna principal, 0 na perna 6.4, 0 na perna 8) e os dois SKIP estão no Joomla: o caminho de leitura real de `#__extensions.params` e o formato do instalador — ambos precisam de banco de dados ou instalador para rodar; cada caso tem ainda um piso congelado de número de asserções por perna (protege contra encolhimento editorial: um retorno antecipado ou um envelope condicional que roda menos asserções enquanto o status continua PASS fica vermelho) |


**Baseline de testes**: PHPUnit passa seus 1216 tests no PHP 8.5.6 e no PHP 8.6.1, phpstan não aponta erros; a matriz de testes do CI cobre 8.2–8.6, e o lint e o smoke de PHP 8.0 cobrem 8.0–8.6.

**Não verificado automaticamente (não leia isto como «tudo está coberto»)**

| Item | Por que não |
|------|---------|
| O **wiring** de cada framework (o hook está mesmo ligado, o evento dispara mesmo) | Os testes unitários usam stubs; hoje o wiring só pode ser confirmado por smoke tests manuais |
| Os dois subitens restantes do Joomla | As duas coisas que o ciclo ainda não alcança, e ambas pelo mesmo motivo (precisam de banco de dados ou instalador): o caminho de leitura real de `#__extensions.params` (`PluginHelper::getPlugin()` → `bootPlugin()`) e o formato do instalador (namespacemap escrito, `bootPlugin()` achando a classe) |
| A autoconfiguração de `kernel.event_subscriber` do Symfony | Exige uma compilação real do container |
| Vazamento de estado estático em processos de longa duração | **Isolado por corrotina**: quando o backend está dentro de um contexto de corrotina, o estado de render por requisição vai para o Context daquele ambiente (Hyperf / workerman detectados automaticamente, veja `Xhprof::coroutineContextClass()`); fora de corrotinas continua estático por processo (o FPM já é um processo por requisição). Verificado: no Hyperf por um teste de corrotina que cede de verdade; nas corrotinas do workerman pela ficha do Webman do ciclo, fixando duas requisições TCP reais intercaladas num servidor real (B renderiza a página inteira enquanto A está suspensa, e A acorda ainda com a sua própria execução / idioma / colunas de métricas) |
| Vazamento da **amostragem** sob corrotinas concorrentes no Hyperf | tanto a extensão xhprof quanto o interruptor de amostragem são de nível de processo: quando duas corrotinas no mesmo worker se intercalam num ponto de I/O, a primeira a parar leva os dados (a segunda parada é um no-op idempotente), a execução que termina depois é descartada e a que foi salva mistura os registros de execução das duas corrotinas. O estado de render está isolado (linha acima); o de amostragem não pode estar (semântica da extensão). Aperte o `sample_rate` ou desligue a amostragem nesse cenário quando precisar de dados limpos |
| Vazamento de estado estático sob o Laravel Octane (Swoole) | a árvore de dependências do Octane não tem workerman/workerman, então `Workerman\Coroutine` estruturalmente não pode existir e o backend do lado do Webman não pode ser reaproveitado; o backend de que o Octane precisa é um terceiro, `\Swoole\Coroutine::getContext()` (~10 linhas mais um ramo `class_exists`), a construir quando houver um ambiente Swoole |
| I/O real no Redis, renderização no navegador, overhead de profiling sob carga real | O I/O real no Redis **agora está no ciclo** (`cases/Redis.php`: phpredis real + uma requisição Slim real de ponta a ponta — requisição → persistência → lista → página do relatório); a renderização no navegador e o overhead sob carga real continuam fora do escopo dos testes unitários e do ciclo |
| Assinaturas e semântica dos adaptadores de PHP puro / Hyperf | esses dois não estão no ciclo de verificação (que cobre dez frameworks), cada um por um motivo diferente: **o PHP puro não tem pacote de terceiros para instalar** — o ciclo compara com pacotes reais dos frameworks, e não existe nenhum para ele, então a semântica dos seus adaptadores é coberta por `tests/Unit/Adapter/NativeTest.php` por meio de superglobais reais e de uma ida e volta real com `php -S` (uma superfície de observação mais forte que a CLI do ciclo); **o Hyperf instala, mas não roda lá**: chamar `Context::set()` de verdade lança `Class "Swoole\Coroutine" not found` — a CI do ciclo instala apenas xhprof+redis, e o runtime de corrotinas ext-swoole ausente é um *pré-requisito de execução*, não um problema de instalabilidade, então seus stubs continuam escritos à mão em `tests/Stubs/framework-stubs.php`, sem comparação com os pacotes reais |

**Checklist manual de smoke (três passos por framework)**

| Passo | Ação | Esperado |
|------|--------|----------|
| 1 | Monte a classe de entrada como descrito em "Configuração por framework" | Nenhum erro |
| 2 | Acesse qualquer URL da aplicação | O tamanho da chave `xhprof:run_id` no Redis aumenta em 1 |
| 3 | Abra `/xhprof` | A página de relatório renderiza com os estilos; `/xhprof-assets/js/xhprof_report.js` retorna 200 |

**Teste de fumaça do PHP puro**: suba o servidor embutido com `php -S 127.0.0.1:8000 -t public public/index.php` (passo 4 de "PHP puro") e faça os três passos — a página de relatório e os recursos ficam no **mesmo processo** das requisições de negócio, então o passo 3 é verificado na hora.

**Limitação conhecida: o `request_uri` exibido na lista não tem porta**

O contrato `host()` significa "só o host, sem porta" (R-2), e os doze frameworks o cumprem — só a implementação difere: o `getHost()` do PSR-7 nunca carrega a porta, Joomla / WordPress a cortam à mão com `parse_url`, e Webman / ThinkPHP precisam do argumento estrito `host(true)` (o padrão devolve o cabeçalho `Host` como está, porta incluída). O `request_uri` exibido na lista é montado como `host() . uri()` (`src/Core/XhprofLib/Utils/XHProfRunsDefault.php`), então numa porta fora do padrão (por exemplo `:8080`) o **texto** dessa linha não mostra a porta. **Os links em si não são afetados**: os da lista e os do relatório são todos montados por `XhprofLib::report_url()` como URLs relativas (só caminho + query), abrem a página certa e não dependem de `host()`.

**O `assets_url` agora aceita um prefixo personalizado**

O prefixo de assets não é mais uma constante fixa: `src/Core/StaticController.php` casa os caminhos de assets com a opção `assets_url` (padrão `/xhprof-assets`, barra final opcional). A limitação restante em implantação num subdiretório é a do Drupal, abaixo. **Os doze frameworks seguem essa opção**: onze classes de entrada fazem curto-circuito no caminho dos recursos antes do início do profiling e os servem, enquanto o Drupal serve o prefixo padrão pela rota do módulo + controller e entrega um prefixo próprio ao middleware. **Limite**: Laravel, Hyperf, Webman e ThinkPHP não precisam mais de controller nem de rotas — o middleware roda antes, então o controller e as duas rotas registrados conforme as instruções antigas ficam apenas sombreados: não dão erro e nunca mais são alcançados.

**Limitação conhecida: a guarda de caminho falha quando o Drupal fica em um subdiretório**

Quando o Drupal é instalado sob um subdiretório (por exemplo `/sites/app/xhprof`), a guarda de caminho não consegue casar uma URI que carrega o caminho base, então o comportamento cai para "perfilado mas não salvo" (com a configuração padrão, o `ignore_url_arr` pega esse caso).

**Compatibilidade com o Symfony 6.4**

A compatibilidade com o Symfony 6.4 foi medida (foi assim que dois over-fits invisíveis no 7.4 foram corrigidos: as propriedades de `Request` não têm declaração de tipo nativa no 6.4, e o charset adicionado por `prepare()` difere em maiúsculas e minúsculas). **Todas as pernas rodam na CI**: a perna principal 7.x, o projeto separado `tools/contracts/legacy-symfony64`, que executa o mesmo arquivo de caso sem copiá-lo, e a perna `tools/contracts/legacy-symfony8` (Symfony 8.1 + Laravel 13, PHP 8.6) — e todas elas também estão no gate de tags.

---

## Autor

[erik](https://erik.xyz)

Este pacote é distribuído sob a licença MIT (ver `LICENSE`); `src/Core/XhprofLib/**`, `src/html/js/xhprof_report.js` e `src/html/css/xhprof.css` derivam do [phacility/xhprof](https://github.com/phacility/xhprof) (Apache-2.0) e permanecem sob esses termos; a lista das bibliotecas front-end de terceiros está em `NOTICE`.

## Apoie o código aberto

<p align="center">
  <img src="../../../docs/weixinpay.png" alt="WeChat Pay" width="130" height="130" title="WeChat Pay" />
  <img src="../../../docs/alipay.png" alt="Alipay" width="130" height="130" title="Alipay" />
</p>

---

Este plugin faz referência a [phacility/xhprof](https://github.com/phacility/xhprof) e [xiexianbo123/xhprof](https://github.com/xiexianbo123/xhprof).

<!-- pet-expressions:start -->
## Expressões do mascote do projeto · pequena chama

- ![Sorriso](../../../docs/pet-expressions/smile.svg) **Sorriso** `:emoji-smile:`
- ![Alegria](../../../docs/pet-expressions/joy.svg) **Alegria** `:emoji-joy:`
- ![Choro](../../../docs/pet-expressions/cry.svg) **Choro** `:emoji-cry:`
- ![Deprimido](../../../docs/pet-expressions/depressed.svg) **Deprimido** `:emoji-depressed:`
- ![Aterrorizado](../../../docs/pet-expressions/terrified.svg) **Aterrorizado** `:emoji-terrified:`
- ![Bravo](../../../docs/pet-expressions/angry.svg) **Bravo** `:emoji-angry:`
- ![Dengoso](../../../docs/pet-expressions/coquettish.svg) **Dengoso** `:emoji-coquettish:`
- ![Fofo](../../../docs/pet-expressions/cute.svg) **Fofo** `:emoji-cute:`
- ![Agradável](../../../docs/pet-expressions/pleasing.svg) **Agradável** `:emoji-pleasing:`
- ![Batendo](../../../docs/pet-expressions/knocking.svg) **Batendo** `:emoji-knocking:`
- ![Facepalm](../../../docs/pet-expressions/facepalm.svg) **Facepalm** `:emoji-facepalm:`
- ![Língua para fora](../../../docs/pet-expressions/tongue.svg) **Língua para fora** `:emoji-tongue:`

> 12 formas de expressão animadas e coloridas: Sorriso / Alegria / Choro / Deprimido / Aterrorizado / Bravo / Dengoso / Fofo / Agradável / Batendo / Facepalm / Língua para fora. Cada SVG traz sua expressão, efeitos emocionais e animação geral, e respeita `prefers-reduced-motion`.

No código, use `ErikWang2013\Xhprof\Core\Mascot`: `Mascot::svg()` retorna a forma padrão, `Mascot::form('smile')` retorna uma expressão nomeada e `Mascot::forms()` lista `default` e as 12 expressões com nomes em chinês/inglês e shortcodes.
<!-- pet-expressions:end -->

<!-- assets-license:start -->
## Licença de recursos visuais

O mascote do projeto, as imagens, os ícones e as expressões (incluindo os arquivos SVG / PNG em `docs/pet-expressions/`) **não são recursos de código aberto**. Todos os direitos são reservados ao autor. Não é permitido copiar, modificar, redistribuir, transmitir publicamente ou usar comercialmente sem permissão prévia por escrito; o uso comercial exige uma licença comercial. Veja [ASSETS-LICENSE.md](../../../ASSETS-LICENSE.md); contato: **erik@erik.xyz**.

> O código continua sob a `LICENSE` do repositório; recursos de terceiros (como o Go Gopher explicitamente indicado) mantêm suas licenças originais.
<!-- assets-license:end -->
