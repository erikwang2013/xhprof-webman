<?php
/*
 * Derived from phacility/xhprof — Copyright (c) 2009 Facebook.
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *     http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 *
 * CHANGES FROM UPSTREAM: namespaced under ErikWang2013\Xhprof\Core\XhprofLib,
 * twelve-framework adapters in place of the original PHP superglobals, an i18n
 * layer, and the fixes recorded in this repository's history. The rest of this
 * package (everything outside src/Core/XhprofLib/) is the MIT-licensed work of
 * this project — see LICENSE and NOTICE.
 */

declare(strict_types=1);

namespace ErikWang2013\Xhprof\Core\XhprofLib\Display;

use ErikWang2013\Xhprof\Core\Analysis\Analyzer;
use ErikWang2013\Xhprof\Core\Analysis\Finding;
use ErikWang2013\Xhprof\Core\XhprofLib\Utils\XhprofLib;
use ErikWang2013\Xhprof\Core\XhprofLib\Utils\XHProfRunsDefault;
use ErikWang2013\Xhprof\Core\I18n\I18n;
use ErikWang2013\Xhprof\Core\Xhprof;

class XhprofDisplay
{

  public static function base_path()
  {
    // 实现搬到 XhprofLib::report_path()：链接现在统一由 XhprofLib::report_url() 拼，
    // 而它是 Utils 层（不能反向依赖 Display）。这里保留同名入口是为了既有调用点
    // 与测试不必改，转义策略只有一处。
    return XhprofLib::report_path();
  }

  public static $sort_col = "wt";
  public static $diff_mode = false;
  public static $display_calls = true;


  public static $sortable_columns = array(
    "fn" => 1,
    "ct" => 1,
    "wt" => 1,
    "excl_wt" => 1,
    "ut" => 1,
    "excl_ut" => 1,
    "st" => 1,
    "excl_st" => 1,
    "mu" => 1,
    "excl_mu" => 1,
    "pmu" => 1,
    "excl_pmu" => 1,
    "cpu" => 1,
    "excl_cpu" => 1,
    "samples" => 1,
    "excl_samples" => 1
  );

  public static $vwbar;
  public static $vbar;
  public static  $vbbar;
  public static  $vrbar;
  public static  $vgbar;

  public static $descriptions = array(
    "fn" => "函数/方法名",
    "ct" =>  "调用<br>次数",
    "Calls%" => "调用<br>次数<br>占比",

    "wt" => "总耗时<br>(微秒)",
    "IWall%" => "总耗时<br>占比",
    "excl_wt" => "自身耗时<br>(微秒)",
    "EWall%" => "自身耗时<br>占比",

    "ut" => "Incl. User<br>(microsecs)",
    "IUser%" => "IUser%",
    "excl_ut" => "Excl. User<br>(microsec)",
    "EUser%" => "EUser%",

    "st" => "Incl. Sys <br>(microsec)",
    "ISys%" => "ISys%",
    "excl_st" => "Excl. Sys <br>(microsec)",
    "ESys%" => "ESys%",

    "cpu" => "总<br>CPU时间<br>(微秒)",
    "ICpu%" => "总<br>CPU时间<br>占比",
    "excl_cpu" => "自身<br>CPU时间<br>(微秒)",
    "ECpu%" => "自身<br>CPU时间<br>占比",

    "mu" => "总<br>内存占用<br>(bytes)",
    "IMUse%" => "总<br>内存占用<br>占比",
    "excl_mu" => "自身<br>内存占用<br>(bytes)",
    "EMUse%" => "自身<br>内存占用<br>占比",

    "pmu" => "总<br>内存峰值<br>(bytes)",
    "IPMUse%" => "总<br>内存峰值<br>占比",
    "excl_pmu" => "自身<br>内存峰值<br>(bytes)",
    "EPMUse%" => "自身<br>内存峰值<br>占比",

    "samples" => "Incl. Samples",
    "ISamples%" => "ISamples%",
    "excl_samples" => "Excl. Samples",
    "ESamples%" => "ESamples%",
  );

  public static $format_cbk = array(
    "fn" => "",
    "ct" => "XhprofDisplay::xhprof_count_format",
    "Calls%" => "XhprofDisplay::xhprof_percent_format",
    "wt" => "XhprofDisplay::xhprof_num_format",
    "IWall%" => "XhprofDisplay::xhprof_percent_format",
    "excl_wt" => "XhprofDisplay::xhprof_num_format",
    "EWall%" => "XhprofDisplay::xhprof_percent_format",

    "ut" => "XhprofDisplay::xhprof_num_format",
    "IUser%" => "XhprofDisplay::xhprof_percent_format",
    "excl_ut" => "XhprofDisplay::xhprof_num_format",
    "EUser%" => "XhprofDisplay::xhprof_percent_format",

    "st" => "XhprofDisplay::xhprof_num_format",
    "ISys%" => "XhprofDisplay::xhprof_percent_format",
    "excl_st" => "XhprofDisplay::xhprof_num_format",
    "ESys%" => "XhprofDisplay::xhprof_percent_format",

    "cpu" => "XhprofDisplay::xhprof_num_format",
    "ICpu%" => "XhprofDisplay::xhprof_percent_format",
    "excl_cpu" => "XhprofDisplay::xhprof_num_format",
    "ECpu%" => "XhprofDisplay::xhprof_percent_format",

    "mu" => "XhprofDisplay::xhprof_num_format",
    "IMUse%" => "XhprofDisplay::xhprof_percent_format",
    "excl_mu" => "XhprofDisplay::xhprof_num_format",
    "EMUse%" => "XhprofDisplay::xhprof_percent_format",

    "pmu" => "XhprofDisplay::xhprof_num_format",
    "IPMUse%" => "XhprofDisplay::xhprof_percent_format",
    "excl_pmu" => "XhprofDisplay::xhprof_num_format",
    "EPMUse%" => "XhprofDisplay::xhprof_percent_format",

    "samples" => "XhprofDisplay::xhprof_num_format",
    "ISamples%" => "XhprofDisplay::xhprof_percent_format",
    "excl_samples" => "XhprofDisplay::xhprof_num_format",
    "ESamples%" => "XhprofDisplay::xhprof_percent_format",
  );


  public static $diff_descriptions = array(
    "fn" => "Function Name",
    "ct" =>  "Calls Diff",
    "Calls%" => "Calls<br>Diff%",

    "wt" => "Incl. Wall<br>Diff<br>(microsec)",
    "IWall%" => "IWall<br> Diff%",
    "excl_wt" => "Excl. Wall<br>Diff<br>(microsec)",
    "EWall%" => "EWall<br>Diff%",

    "ut" => "Incl. User Diff<br>(microsec)",
    "IUser%" => "IUser<br>Diff%",
    "excl_ut" => "Excl. User<br>Diff<br>(microsec)",
    "EUser%" => "EUser<br>Diff%",

    "cpu" => "Incl. CPU Diff<br>(microsec)",
    "ICpu%" => "ICpu<br>Diff%",
    "excl_cpu" => "Excl. CPU<br>Diff<br>(microsec)",
    "ECpu%" => "ECpu<br>Diff%",

    "st" => "Incl. Sys Diff<br>(microsec)",
    "ISys%" => "ISys<br>Diff%",
    "excl_st" => "Excl. Sys Diff<br>(microsec)",
    "ESys%" => "ESys<br>Diff%",

    "mu" => "Incl.<br>MemUse<br>Diff<br>(bytes)",
    "IMUse%" => "IMemUse<br>Diff%",
    "excl_mu" => "Excl.<br>MemUse<br>Diff<br>(bytes)",
    "EMUse%" => "EMemUse<br>Diff%",

    "pmu" => "Incl.<br> PeakMemUse<br>Diff<br>(bytes)",
    "IPMUse%" => "IPeakMemUse<br>Diff%",
    "excl_pmu" => "Excl.<br>PeakMemUse<br>Diff<br>(bytes)",
    "EPMUse%" => "EPeakMemUse<br>Diff%",

    "samples" => "Incl. Samples Diff",
    "ISamples%" => "ISamples Diff%",
    "excl_samples" => "Excl. Samples Diff",
    "ESamples%" => "ESamples Diff%",
  );

  public static $stats = array();
  public static $pc_stats = array();
  public static $totals = 0;
  public static $totals_1 = 0;
  public static $totals_2 = 0;
  public static $metrics = null;

  /**
   * 本次请求的渲染状态：`$stats`/`$pc_stats`/`$totals`/`$totals_1`/`$totals_2`/
   * `$sort_col`/`$metrics`/`$diff_mode`/`$display_calls` 这九个量是**按请求**算出来的
   * （见 XhprofLib::init_metrics() 与 profiler_report()），却存在进程级静态属性里——
   * 常驻 worker 里两个协程并发渲染时互相覆盖。
   *
   * 覆盖是**可达**的，不是理论风险：单 run 报告的渲染链在 `init_metrics()` 写完、
   * 列头/行渲染读之前，还有一次真 I/O —— `full_report()` 里的
   * `XhprofLib::getRequestLog()`（一次 Redis GET）。协程在那里让出，隔壁请求把这九个量
   * 覆盖成它自己的，本请求接着渲染出的就是**另一份数据的列头配自己的行**：表头多出
   * 本 run 没采集的指标列、行渲染对未采集指标报 `Undefined array key`、百分比分母
   * 换成别人的 totals、行序按别人的排序列重排。复现见
   * tests/Unit/Lib/RenderStateCoroutineTest.php（让出点钉在那次 request_log 读上）。
   *
   * 隔离方式与 `I18n::$locale`、`Xhprof` 的五个适配器同一套：有协程后端就读写它
   * （后端由 `Xhprof::coroutineContextClass()` 定：Hyperf 的 Context / workerman 的
   * Context，每协程一份存储），否则读写上面那些静态属性——一个请求一个进程（或
   * workerman 的 Select 事件循环，请求本就串行）时，静态属性本来就是请求级的。
   * **这里只隔离了这九个量**：`$descriptions`/
   * `$sortable_columns`/`$format_cbk`/`$diff_descriptions` 与 `$vwbar`/`$vbar`/
   * `$vbbar`/`$vrbar`/`$vgbar` 是常量（每次请求写入的值都相同），继续共享。
   *
   * **绕过本类读写 `$stats` 等属性（含测试夹具、`XhprofLib` 之外的调用方）在后端生效时
   * 会静默失效**：写进去没人读（读的是协程 Context），读出来是别人或上一次的值。新增
   * 写入点请走 set_render_state()。
   */
  private const RENDER_KEY = 'xhprof.display';

  /**
   * 取本协程的渲染状态量。有协程后端就读它（没写过就是下面那个默认值），否则读静态
   * 属性——两条路的默认值逐字相同。
   *
   * @return mixed
   */
  private static function state(string $name, mixed $default)
  {
    $ctx = Xhprof::coroutineContextClass();
    if ($ctx !== null) {
      $state = $ctx::get(self::RENDER_KEY);
      return is_array($state) && array_key_exists($name, $state) ? $state[$name] : $default;
    }
    return self::$$name;
  }

  /**
   * 写本协程的渲染状态（**只更新传入的键**）。有协程后端就写它，否则写静态属性。
   *
   * 键名与属性名逐个对应（`'stats' => self::$stats`）：这是本类内部契约，拼错在两条路上
   * 都会当场炸（静态那条是 `self::$$name` 的 Error，后端那条是下面那句异常）——
   * 静默写进一个没人读的键正是这次要消灭的那类 bug。
   *
   * @param array<string, mixed> $values
   */
  public static function set_render_state(array $values): void
  {
    foreach ($values as $name => $value) {
      if (!property_exists(self::class, (string) $name)) {
        throw new \InvalidArgumentException("XhprofDisplay::set_render_state(): unknown render state key '$name'");
      }
    }
    $ctx = Xhprof::coroutineContextClass();
    if ($ctx !== null) {
      $state = $ctx::get(self::RENDER_KEY);
      $ctx::set(self::RENDER_KEY, $values + (is_array($state) ? $state : array()));
      return;
    }
    foreach ($values as $name => $value) {
      self::$$name = $value;
    }
  }

  /** @return list<string> 本次请求要显示的列（`fn`, `ct`, `Calls%`, 各指标及 I/E 百分比列） */
  public static function stats(): array
  {
    return (array) self::state('stats', array());
  }

  /** @return list<string> 与 stats() 同源，但去掉 I/E 百分比列（父/子表的 colspan 用它） */
  public static function pc_stats(): array
  {
    return (array) self::state('pc_stats', array());
  }

  /** @return array<string, int>|int 本次 run 的合计值（百分比的分母），未采样时为 0 */
  public static function totals()
  {
    return self::state('totals', 0);
  }

  /** @return array<string, int>|int diff 报告里 run1 的合计值 */
  public static function totals_1()
  {
    return self::state('totals_1', 0);
  }

  /** @return array<string, int>|int diff 报告里 run2 的合计值 */
  public static function totals_2()
  {
    return self::state('totals_2', 0);
  }

  /**
   * 本次请求的排序列。初值是字面量 `wt`，**不是**上一次请求留下的值——
   * 常驻 worker 下继承排序列会让 sort_cbk 取到本次 run 没采集的指标。
   */
  public static function sort_col(): string
  {
    return (string) self::state('sort_col', 'wt');
  }

  /** @return list<string>|null 本次 run 实际采集到的指标（ut/st/samples 永不采集） */
  public static function metrics(): ?array
  {
    $metrics = self::state('metrics', null);
    return is_array($metrics) ? $metrics : null;
  }

  public static function diff_mode(): bool
  {
    return (bool) self::state('diff_mode', false);
  }

  /** 有没有采集调用次数（`wt` 存在即视为有），决定表里有没有 Calls 两列 */
  public static function display_calls(): bool
  {
    return (bool) self::state('display_calls', true);
  }

  /**
   * Generate references to required stylesheets & javascript.
   *
   * If the calling script (such as index.php) resides in
   * a different location that than 'xhprof_html' directory the
   * caller must provide the URL path to 'xhprof_html' directory
   * so that the correct location of the style sheets/javascript
   * can be specified in the generated HTML.
   *
   */
  /**
   * 把 JS 要用的文案编成一行注入脚本。**DataTable 那批取数组而不是自己去读词表**，
   * 这样单测能把敌意值直接喂进来（词表本身要塞进 `</script>` 得改仓库文件，测不了）；
   * 其余单条文案（目前只有 runsAggregate）由本函数自己按当前语言取。
   *
   * 两道防护，缺一不可：
   *  - `JSON_HEX_TAG/AMP/APOS/QUOT` 把 `<`/`>`/`&`/引号写成 `\uXXXX`，值里带
   *    `</script>` 也提前结束不了这个块（JS 解码回来照常）；
   *  - **另外** `json_encode` 默认就把 `/` 转成 `\/`，所以 `</script>` 还有这一层。
   *    两者叠加才对——只留 HEX 标志的变异体在旧测试下是全绿的，所以有专门的用例压着。
   *  - `JSON_INVALID_UTF8_SUBSTITUTE`：词表里混进非法 UTF-8 时，`json_encode` 默认返回
   *    **false**，拼出来就是 `window.xpI18n = ;`（整个 inline script 语法错）。加上它
   *    退化成 U+FFFD，DataTables 顶多显示一个替换字符。
   */
  public static function xpI18nScript(array $data_table_i18n): string
  {
    return '<script>window.xpI18n = '
      . json_encode(
          array(
            'dataTable' => $data_table_i18n,
            // 「对比选中」按钮在选中 >2 条时换上的聚合文案。按钮的静态 HTML 在
            // Utils 层的 list_runs() 里渲染（Display 不能反向依赖它），JS 只能自己换字。
            'runsAggregate' => I18n::t('runs.aggregate'),
          ),
          JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
              | JSON_INVALID_UTF8_SUBSTITUTE
      )
      . ';</script>';
  }

  public static function xhprof_include_js_css($ui_dir_url_path = null)
  {

    if (!is_string($ui_dir_url_path) || $ui_dir_url_path === '') {
      $request = Xhprof::getRequest();
      $url = $request !== null ? $request->url() : '';
      $ui_dir_url_path = $url !== '' ? rtrim(dirname($url), '/\\') : '';
    }
    // 资源前缀会被拼进单引号属性：转义引号/尖括号，避免异常 URL 逃出属性。
    $ui_dir_url_path = htmlspecialchars($ui_dir_url_path, ENT_QUOTES, 'UTF-8');

    // style sheets
    // 站点图标 = 项目宠物（同一份图形在 docs/images/pet.svg，改一处要同步另一处）。
    // 与下面的 css/js 一样属于**资源链接**：不参与 `?token=`/`?lang=` 的传播，
    // 故和它们放在一起（XhprofTest 那条「每个内部链接都要带 token」只看跳到报告页
    // 自身的链接，资源链接不在其列）。
    $echo_page = "<link href='$ui_dir_url_path/pet.svg' rel='icon' type='image/svg+xml' />";
    $echo_page .= "<link href='$ui_dir_url_path/css/xhprof.css' rel='stylesheet' " .
      " type='text/css' />";
    $echo_page .= "<link href='$ui_dir_url_path/css/bootstrap.css' rel='stylesheet' " .
      " type='text/css' />";
    $echo_page .= "<link href='$ui_dir_url_path/css/dataTables.bootstrap.css' rel='stylesheet' type='text/css' />";

    // 报告页 JS 要用的文案：请求记录表的 DataTable 界面文案（分页/搜索/“没有匹配结果”）。
    // 以 JSON 注入而不是一堆 data-* 属性 —— JS 只认一个数据来源，加一个字符串只改这里。
    // 用 t()（原始文案）+ json_encode，不要用 plain()：那是给 HTML 上下文转义的，
    // 会把 `&` 变成 `&amp;` 显示给用户。HEX 标志把 `<`/`>`/`&`/引号转成 \uXXXX，
    // 词表里万一混进 `</script>` 也跑不出这个 <script> 块（JS 里解码回来照常）。
    $data_table_i18n = array();
    foreach (array(
        'processing' => 'runs.dt.processing',
        'loadingRecords' => 'runs.dt.loadingRecords',
        'lengthMenu' => 'runs.dt.lengthMenu',
        'zeroRecords' => 'runs.dt.zeroRecords',
        'emptyTable' => 'runs.dt.emptyTable',
        'info' => 'runs.dt.info',
        'infoEmpty' => 'runs.dt.infoEmpty',
        'infoFiltered' => 'runs.dt.infoFiltered',
        // 千位分隔符（`sInfoThousands`）**是刻意不传的**，别顺手加回来：
        // 这个分页器只出现在运行列表页，而**列表页的表体数字一律是英式**——wt/mu
        // 是 PHP 浮点的裸字符串（`0.1234`）、没有千位分隔，本页也没有任何走
        // `$format_cbk` 的单元格。给 DataTables 传本地分隔符就会造出同一页两种写法
        // （pt 的译者实测报回过这个形状：表里 123,456、分页行 1.234）。
        // 报告页（run 详情）的数字才本地化：走 `$format_cbk`/`xhprof_num_format()`，
        // 与 `num.thousands`/`num.decimal` 成对，见那两处。
        'search' => 'runs.dt.search',
        'first' => 'runs.dt.first',
        'previous' => 'runs.dt.previous',
        'next' => 'runs.dt.next',
        'last' => 'runs.dt.last',
        'sortAsc' => 'runs.dt.sortAsc',
        'sortDesc' => 'runs.dt.sortDesc',
    ) as $js_key => $catalog_key) {
        $data_table_i18n[$js_key] = I18n::t($catalog_key);
    }
    $echo_page .= self::xpI18nScript($data_table_i18n);

    // javascript —— 顺序有意义：这两个 <script> 都没有 defer/async，浏览器按文档顺序
    // **同步**执行，而 xhprof_report.js 的顶层就是 `$(document).ready(...)`。jQuery 排在
    // 它后面 = `$` 未定义 → ReferenceError，该脚本剩余部分不再执行，搜索按钮的点击处理器
    // 与请求列表的 DataTable（分页/排序/搜索）全都注册不上，且页面不报错、看起来「就是没反应」。
    $echo_page .= "<script src='$ui_dir_url_path/jquery/jquery-3.7.1.min.js'></script>";
    $echo_page .= "<script src='$ui_dir_url_path/js/xhprof_report.js'></script>";
    $echo_page .= "<script src='$ui_dir_url_path/js/jquery.dataTables.min.js'></script>";
    $echo_page .= "<script src='$ui_dir_url_path/js/dataTables.bootstrap.js'></script>";
    return $echo_page;
  }


  /**
   * 页面数字的千位/小数分隔符（`num.thousands` / `num.decimal` 一对，逐语言）。
   *
   * 只服务**给人看的 HTML**（`$format_cbk`、计数/百分比格式化、汇总表的直接调用点）。
   * CSV/JSON 导出走 `Xhprof::exportReport()` 自己的机器口径，不经过这里；
   * 运行列表页也刻意保持英式（表体是 PHP 浮点的裸字符串，DataTables 分页行不传
   * `sInfoThousands` —— 两边一起看才是同一页只有一种写法，见 xhprof_include_js_css）。
   *
   * 具体实现（含坏词表兜底）住在 `I18n::numberFormat()`：诊断区文案（Analyzer）
   * 要印同一套分隔符，两边共用一处，免得 Analysis 层反向依赖 Display。
   */
  public static function xhprof_num_format($num, $decimals = 0)
  {
    return I18n::numberFormat($num, $decimals);
  }

  public static function xhprof_count_format($num)
  {
    $num = round($num, 3);
    if (round($num) == $num) return XhprofDisplay::xhprof_num_format($num);
    return XhprofDisplay::xhprof_num_format($num, 3);
  }

  public static function xhprof_percent_format($s, $precision = 1)
  {
    // 小数点也随语言（de/fr/ru 等用逗号）。注意只换小数点、不加千位分隔符——
    // 与改动前逐字等价（sprintf 本来就不分组），只是小数点的来源从写死变成词表。
    $text = sprintf('%.' . $precision . 'f', 100 * $s);
    $decimal = I18n::numberSeparators()[0];
    if ($decimal !== '.') {
      $text = str_replace('.', $decimal, $text);
    }
    return $text . '%';
  }

  /**
   * Implodes the text for a bunch of actions (such as links, forms,
   * into a HTML list and returns the text.
   */
  public static function xhprof_render_actions($actions)
  {
    $out = array();
    if (count($actions)) {
      $out[] = '<ul class="xhprof_actions">';
      foreach ($actions as $action) {
        $out[] = '<li>' . $action . '</li>';
      }
      $out[] = '</ul>';
    }

    return implode('', $out);
  }


  public static function xhprof_render_link(
    $content,
    $href,
    $class = '',
    $id = '',
    $title = '',
    $target = '',
    $onclick = '',
    $style = '',
    $access = '',
    $onmouseover = '',
    $onmouseout = '',
    $onmousedown = ''
  ) {

    if (!$content) return '';
    $link = '<span';
    if ($href) $link = '<a href="' . ($href) . '"';
    if ($class)  $link .= ' class="' . ($class) . '"';
    if ($id) $link .= ' id="' . ($id) . '"';
    if ($title) $link .= ' title="' . ($title) . '"';
    if ($target) $link .= ' target="' . ($target) . '"';
    if ($onclick && $href) $link .= ' onclick="' . ($onclick) . '"';
    if ($style && $href) $link .= ' style="' . ($style) . '"';
    if ($access && $href) $link .= ' accesskey="' . ($access) . '"';
    if ($onmouseover) $link .= ' onmouseover="' . ($onmouseover) . '"';
    if ($onmouseout) $link .= ' onmouseout="' . ($onmouseout) . '"';
    if ($onmousedown) $link .= ' onmousedown="' . ($onmousedown) . '"';

    $link .= '>';
    $link .= $content;
    if ($href) {
      $link .= '</a>';
    } else {
      $link .= '</span>';
    }

    return $link;
  }


  public static function sort_cbk($a, $b)
  {
    $sort_col = XhprofDisplay::sort_col();
    $diff_mode = XhprofDisplay::diff_mode();
    if ($sort_col == "fn") {
      $left = strtoupper($a["fn"]);
      $right = strtoupper($b["fn"]);
      if ($left == $right) return 0;
      return ($left < $right) ? -1 : 1;
    } else {
      // 作为 usort 回调不能抛异常：$sort_col 是 public static，任何调用方都可能把它
      // 设成本次 run 未采集的指标（如 ut/st/samples），此时取值为 null，
      // abs(null) 在 PHP 8 下抛 TypeError。
      $left = $a[$sort_col] ?? 0;
      $right = $b[$sort_col] ?? 0;
      if ($diff_mode) {
        $left = abs($left);
        $right = abs($right);
      }
      if ($left == $right)  return 0;
      return ($left > $right) ? -1 : 1;
    }
  }


  /**
   * 表格列头文案：按 `col.<统计项>` 从当前语言词表取，已转义、保留 `<br>` 折行。
   *
   * `$descriptions` 那张字面量表**运行时已不读它**（这里全走词表）；它留给
   * `I18nTest` 当 zh 源钉着（与该表的 zh_CN 逐字相同，改一边不改另一边测试会红）。
   * 取不到时 I18n::t() 逐级回落到中文源，不会因为某份词表漏了一条就白掉一列。
   */
  public static function col_text($stat)
  {
    return I18n::html('col.' . $stat);
  }

  public static function stat_description($stat)
  {
    // 两种模式现在都走词表：普通列头是 `col.<统计项>`，diff 列头是 `diffcol.<统计项>`
    // （diff 的字面量仍留在 $diff_descriptions 里，由 I18nTest 钉住与 en 词表逐字相同）。
    // 取不到时 I18n::t() 逐级回落中文源，不会白掉一列——比原先 `?? ''` 的静默空串好。
    return XhprofDisplay::diff_mode()
      ? I18n::html('diffcol.' . $stat)
      : XhprofDisplay::col_text($stat);
  }

  public static function profiler_report(
    $url_params,
    $rep_symbol,
    $run1,
    $run1_desc,
    $run1_data,
    $run2 = 0,
    $run2_desc = "",
    $run2_data = array()
  ) {
    $totals = 0;
    $totals_1 = 0;
    $totals_2 = 0;

    $diff_mode = XhprofDisplay::diff_mode();

    // 搜索未命中的候选池要在 xhprof_trim_run() **之前**留一份：裁剪保留的只有精确符号
    // 与 main() 的直系子边，拿裁剪后的符号表当候选池，搜 "STR" 连 strlen() 都列不出来
    // （它是 foo() 的子边，裁剪后整条边被丢掉）。PHP 数组赋值是写时复制，这里不产生拷贝。
    $search_pool_data = $run1_data;
    if (!empty($rep_symbol)) {
      $run1_data = XhprofLib::xhprof_trim_run($run1_data, array($rep_symbol));
      if ($diff_mode) $run2_data = XhprofLib::xhprof_trim_run($run2_data, array($rep_symbol));
    }
    $symbol_tab = XhprofLib::xhprof_compute_flat_info($run1_data, $totals);
    XhprofDisplay::set_render_state(array('totals' => $totals));
    if ($diff_mode) {
      $run_delta = XhprofLib::xhprof_compute_diff($run1_data, $run2_data);
      $symbol_tab  = XhprofLib::xhprof_compute_flat_info($run_delta, $totals);
      $symbol_tab1 = XhprofLib::xhprof_compute_flat_info($run1_data, $totals_1);
      $symbol_tab2 = XhprofLib::xhprof_compute_flat_info($run2_data, $totals_2);
      XhprofDisplay::set_render_state(array(
        'totals' => $totals,
        'totals_1' => $totals_1,
        'totals_2' => $totals_2,
      ));
    }
    // 模板 + 两个**已转义**的参数（run_id 来自查询串、描述来自缓存）
    $run1_txt = '<b>' . sprintf(
      I18n::plain('diff.run'),
      htmlspecialchars((string) $run1, ENT_QUOTES, 'UTF-8'),
      htmlspecialchars((string) $run1_desc, ENT_QUOTES, 'UTF-8')
    ) . '</b>';

    $base_url_params = XhprofLib::xhprof_array_unset(XhprofLib::xhprof_array_unset($url_params, 'symbol'), 'all');
    if ($diff_mode) {
      $diff_text = I18n::plain('common.diff');
      $base_url_params = XhprofLib::xhprof_array_unset($base_url_params, 'run1');
      $base_url_params = XhprofLib::xhprof_array_unset($base_url_params, 'run2');
      $run1_link = XhprofDisplay::xhprof_render_link(
        sprintf(I18n::plain('diff.viewRun'), htmlspecialchars((string) $run1, ENT_QUOTES, 'UTF-8')),
        // 统一走 report_url()：手拼 `"$base_path?" . http_build_query(...)` 的
        // 查询串不转义，裸 `&` 会被 HTML 解析器当实体起头（`copy_x` → `©_x`），
        // 把相邻参数改名（详见 XhprofLib::report_url() 的说明）。
        XhprofLib::report_url(array('run' => $run1), array(), $base_url_params)
      );
      $run2_txt = '<b>' . sprintf(
        I18n::plain('diff.run'),
        htmlspecialchars((string) $run2, ENT_QUOTES, 'UTF-8'),
        htmlspecialchars((string) $run2_desc, ENT_QUOTES, 'UTF-8')
      ) . '</b>';

      $run2_link = XhprofDisplay::xhprof_render_link(
        sprintf(I18n::plain('diff.viewRun'), htmlspecialchars((string) $run2, ENT_QUOTES, 'UTF-8')),
        XhprofLib::report_url(array('run' => $run2), array(), $base_url_params)
      );
    } else {
      $diff_text = I18n::plain('common.run');
    }

    // set up the action links for operations that can be done on this report
    $links = array();
    if ($diff_mode) {
      $inverted_params = $url_params;
      $inverted_params['run1'] = $url_params['run2'];
      $inverted_params['run2'] = $url_params['run1'];

      // view the different runs or invert the current diff
      $links[] = $run1_link;
      $links[] = $run2_link;
      $links[] = XhprofDisplay::xhprof_render_link(
        sprintf(I18n::plain('diff.invert'), I18n::plain($diff_mode ? 'common.diff' : 'common.run')),
        // $inverted_params 就是完整视图参数（run1/run2 已互换），起点直接用它；
        // 值为 null 的键 http_build_query() 天然跳过，与「删除」同义。
        XhprofLib::report_url($inverted_params, array())
      );
    }


    // 只读导出入口（`?format=json|csv` 的实现在 Xhprof::index()，位于鉴权与参数
    // 白名单**之后**：token/basic 与 IP 白名单对导出同样有效）。只在整份报告的视图里给：
    // 导出忽略 symbol（拿到的是整个 run），挂在函数详情页上会误导。
    // 链接文字直接用格式名——JSON/CSV 是格式标识、不是待翻译文案（先例：IP）。
    if (empty($rep_symbol)) {
      foreach (array('json', 'csv') as $fmt) {
        $links[] = XhprofDisplay::xhprof_render_link(
          strtoupper($fmt),
          // run/run1/run2/source 都在 $url_params 里：单 run 走 run=，diff 走 run1/run2=，
          // 与入口的派发条件一一对应。token/lang 照旧随 base 传播。
          XhprofLib::report_url(array('format' => $fmt), array(), $url_params)
        );
      }
    }

    // 搜索框没有可见 label，只有 placeholder —— 读屏器不把 placeholder 当名字，
    // 于是这个控件在读屏里是"未命名文本框"。aria-label 复用 search.placeholder
    // 的键（不新增文案，见 nav.language 那个同样的 title+aria-label 形状）。
    $links[] = '<div class="xp-search"><input type="text" class="xhprof-search-input" placeholder="'
      . I18n::plain('search.placeholder') . '" aria-label="' . I18n::plain('search.placeholder')
      . '" id="xhprofFuncSearch"><button type="button" id="funcSub">'
      . I18n::plain('search.button') . '</button></div>';
    $echo_page = XhprofDisplay::xhprof_render_actions($links);
    // 这两个描述此前只 sprintf 了却从不输出，导致聚合报告的
    // "Aggregated Report for N runs..." 等说明性文案被静默丢弃。
    $echo_page .= '<div style="padding:10px 20px 0;color:#555;font-size:13px">'
      . $run1_txt
      . ($diff_mode ? ' &nbsp;|&nbsp; ' . $run2_txt : '')
      . '</div>';

    // 诊断只在顶层单 run 视图显示。
    // 守卫不是"限制"，它是让四个入参**同时**正确的那个条件：在 !$diff_mode && empty($rep_symbol) 下，
    // $symbol_tab/$totals 是单 run 值；$run1_data 未被改写（xhprof_trim_run 只发生在
    // !empty($rep_symbol) 那一半分支里）；$base_url_params 仍带着 run。
    // 去掉守卫，四个里三个静默变错——diff 模式把 $symbol_tab/$totals 换成 run2-run1 的
    // 增量，而 $run1_data 仍是单 run 边表，于是增量做分母、原始边表做分子，R3 标题里
    // 会出现负耗时。两个数据参数是**无声**错的、不是响亮错的：Analyzer 里
    // `$total <= 0` 的提前返回只能拦住"全负"这一种情况。
    // 也别顺手换成别的局部变量：$run_delta/$symbol_tab1/$symbol_tab2/$inverted_params
    // 都是 diff-only、单 run 路径上**未定义**；$run2_data 虽已定义但那是空数组
    // （非 diff 模式压根没有第二个 run）；路径由 report_url() 自己取；
    // $run1 是 id，它该待在 $url_params['run'] 里（当参数数组传会拼出 `?<runid>=…`）。
    //
    // - 函数详情页回答的是"这个函数为什么慢"，不是"这次请求为什么慢"，故守 $rep_symbol。
    // 传 $base_url_params（已 unset symbol/all），不要传 $url_params：
    // 1) 它是本页既有的"跳回本报告"标准形状——show_nav() 与 full_report() 里
    //    那句 $base_url_params 用的都是它，传它让诊断链接与页面上其他链接结构一致，而不是特例；
    // 2) 它不含 symbol，故 xhprof_array_set(...) 结果恰好一个 symbol 键；传原始
    //    $url_params 则要靠该助手的**覆盖**语义来保证正确，等于依赖助手行为而非入参形状；
    // 3) 非 diff 模式下它带 run —— 这正是 render_diagnosis 第二个参数存在的理由。
    // （传 $url_params 也只是 URL 多一个无用的 all=1：全仓库唯一读 all 的地方是
    //   full_report() 里那句 `if (!empty($url_params['all']))`，符号详情页不读它。
    //   故属"不必"而非"错误"。）
    // 注：此处刻意不写行号——本特性里同一个位置被三个 agent 在三个时刻读成 866/867/882，
    //     引用代码片段比引用行号稳。
    if (!$diff_mode && empty($rep_symbol)) {
      $findings = Analyzer::analyze($symbol_tab, $run1_data, $totals);
      $echo_page .= XhprofDisplay::render_diagnosis($findings, $base_url_params);
      // 关键路径与诊断同一个守卫、同一份「四个入参同时正确」的条件：$run1_data 在这里
      // 才是这一份报告的原始单 run 边表。diff 模式里它仍是单 run 边表，而 totals 是增量
      // ——链上的占比会变成「增量的占比」，故不显示（与诊断同样的数据完整性理由）。
      $echo_page .= XhprofDisplay::render_critical_path($run1_data);
      // 火焰图：与诊断/关键路径同一个守卫、同一份数据完整性理由（这里的 $run1_data 才是
      // 原始单 run 边表）。模块零文案、零 JS、零依赖，空 run / 无 main() / 该指标全 0 时
      // 返回空串，整卡不输出。帧链接与其它内部链接同源（report_url 已做属性安全，
      // FlameGraph 原样写 href，不二次转义）。占比用 number_format 定点输出——不吃
      // precision ini（`*100 . '%'` 在那个 ini 前有前科）。
      // 指标白名单：只放行 xhprof_get_possible_metrics() 里这四项，且本次 run 必须真的
      // 采集到。非法值（含数组形态 `?flamemetric[]=wt`）与未采集的指标一律回落到默认，
      // 绝不因为一个查询串参数把整张卡片搞没——渲染空串等于卡片消失，用户连切回去的
      // 入口都没有。默认仍是 wt；wt 没采集时退到第一个可用指标（samples-only 的 run）。
      $flame_whitelist = array_values(array_intersect(
          array('wt', 'cpu', 'mu', 'pmu'),
          array_keys(XhprofLib::xhprof_get_possible_metrics())
      ));
      $flame_metrics = array_values(array_intersect($flame_whitelist, (array) XhprofDisplay::metrics()));
      $flame_metric = $flame_metrics === array() ? 'wt'
          : (in_array('wt', $flame_metrics, true) ? 'wt' : $flame_metrics[0]);
      $requested_metric = Xhprof::getRequest()->get('flamemetric');
      if (is_string($requested_metric) && in_array($requested_metric, $flame_metrics, true)) {
        $flame_metric = $requested_metric;
      }
      $flame = FlameGraph::renderWithStats(
          $run1_data,
          $flame_metric,
          FlameGraph::DEFAULT_MAX_FRAMES,
          static function (string $fn) use ($base_url_params): string {
              return XhprofLib::report_url(array('symbol' => $fn), array(), $base_url_params);
          }
      );
      if ($flame['svg'] !== '') {
        // 指标切换行：当前指标加粗，其余是指向 ?flamemetric=<m> 的链接（同一个 run，
        // 只换图）。标签复用已翻译的列头 col.<m>（含单位），不新增词条。
        // 内存（mu/pmu）是 inclusive 口径（含子调用），选中时补一句说明——1 个新键。
        $metric_switch = array();
        foreach ($flame_metrics as $m) {
          $label = I18n::plain('col.' . $m);
          $metric_switch[] = ($m === $flame_metric)
              ? '<b>' . $label . '</b>'
              : XhprofDisplay::xhprof_render_link(
                  $label,
                  XhprofLib::report_url(array('flamemetric' => $m), array(), $url_params)
              );
        }
        if ($flame_metric === 'mu' || $flame_metric === 'pmu') {
          $metric_switch[] = I18n::plain('flame.muInclusive');
        }
        // 三档色带图例：阈值取 FlameGraph 的公开常量（不抄第二份数字），颜色与
        // FlameGraph::fillColor() 同一组 CSS 变量（那里是真源，字面量只是兜底）。
        // 档值是纯数字，故零新词条。
        $flame_legend = '';
        foreach (array(
            array(FlameGraph::SHARE_HOT, 'var(--xp-orange, #bc4c00)'),
            array(FlameGraph::SHARE_WARM, 'var(--xp-accent, #0969da)'),
        ) as $tier) {
          $flame_legend .= '<span style="margin-right:12px"><span style="display:inline-block;'
            . 'width:10px;height:10px;border-radius:2px;vertical-align:-1px;background:' . $tier[1]
            . '"></span> ≥' . number_format($tier[0] * 100, 0) . '%</span>';
        }
        $flame_legend .= '<span><span style="display:inline-block;width:10px;height:10px;'
          . 'border-radius:2px;vertical-align:-1px;background:var(--xp-text-muted, #57606a)"></span> &lt;'
          . number_format(FlameGraph::SHARE_WARM * 100, 0) . '%</span>';
        $echo_page .= '<div class="xp-main"><div class="xp-card">'
          . '<div class="xp-card-title">' . I18n::plain('flame.title') . '</div>'
          . '<div style="padding:12px 20px">' . $flame['svg']
          . '<p style="margin:8px 0 0;color:#666;font-size:12px">' . implode(' | ', $metric_switch) . '</p>'
          . '<p style="margin:4px 0 0;color:#666;font-size:12px">' . $flame_legend . '</p>'
          . '<p style="margin:4px 0 0;color:#666;font-size:12px">'
          . sprintf(
              I18n::plain('flame.note'),
              $flame['frames'],
              number_format($flame['pruned_pct'] * 100, 1, I18n::t('num.decimal'), '')
          )
          . '</p></div></div></div>';
      }
    }

    // data tables
    if (!empty($rep_symbol)) {
      if (!isset($symbol_tab[$rep_symbol])) {
        $echo_page .= '<div class="xp-main"><div class="xp-card"><p class="xp-card-title">'
          . str_replace(
              '%s',
              '<b>' . htmlspecialchars($rep_symbol, ENT_QUOTES, 'UTF-8') . '</b>',
              I18n::plain('symbol.notFound')
          )
          . '</p>';

        // 精确未命中时补一张「包含该串」的候选列表（子串、忽略大小写），每条链到详情页。
        // 只在符号表适用的视图里给（单 run/聚合）：diff 的 $symbol_tab 是增量表，
        // 拿它当「有哪些函数」的索引语义不对，保持原卡片。
        // 候选池 = 裁剪前的整份 run（$search_pool_data），顺序沿用那张符号表自身。
        // 截断到 30 条，防止把整张表铺进一张卡片（文案里写明这个上限）。
        if (!$diff_mode) {
          $pool_totals = 0;
          $pool = XhprofLib::xhprof_compute_flat_info($search_pool_data, $pool_totals);
          $matches = array();
          foreach (array_keys($pool) as $fn) {
            if (stripos((string) $fn, (string) $rep_symbol) !== false) {
              $matches[] = (string) $fn;
              if (count($matches) >= 30) break;
            }
          }
          if ($matches) {
            $echo_page .= '<div class="xp-card-title">'
              . str_replace(
                  '%s',
                  '<b>' . htmlspecialchars($rep_symbol, ENT_QUOTES, 'UTF-8') . '</b>',
                  I18n::plain('search.matches')
              )
              . '</div><ul class="xp-search-matches">';
            foreach ($matches as $fn) {
              $echo_page .= '<li>' . XhprofDisplay::xhprof_render_link(
                htmlspecialchars($fn, ENT_QUOTES, 'UTF-8'),
                XhprofLib::report_url(array('symbol' => $fn), array(), $url_params)
              ) . '</li>';
            }
            $echo_page .= '</ul>';
          }
        }

        $echo_page .= '</div></div>';
        // 符号不存在时必须就此返回：继续往下会把 null 传进 symbol_report()，
        // 在 round()/算术处抛 TypeError，整页 500。
        return $echo_page;
      }

      /* single public static function report with parent/child information */
      if ($diff_mode) {
        // 符号可能只存在于其中一个 run（新增/删除的函数，恰是 diff 模式的目标场景）。
        // 用零值行代替 null：既消除下游海量 "array offset on null" warning，
        // 又让 diff 语义正确——run1 未出现即 0，差额正是 run2 的实际值。
        $zero = array('ct' => 0);
        foreach (XhprofDisplay::metrics() as $metric) {
          $zero[$metric] = 0;
          $zero["excl_" . $metric] = 0;
        }
        $info1 = $symbol_tab1[$rep_symbol] ?? $zero;
        $info2 = $symbol_tab2[$rep_symbol] ?? $zero;
        $echo_page .= XhprofDisplay::symbol_report(
          $url_params,
          $run_delta,
          $symbol_tab[$rep_symbol],
          $rep_symbol,
          $run1,
          $info1,
          $run2,
          $info2
        );
      } else {
        $echo_page .= XhprofDisplay::symbol_report(
          $url_params,
          $run1_data,
          $symbol_tab[$rep_symbol],
          $rep_symbol,
          $run1
        );
      }
    } else {
      /* flat top-level report of all public static functions */
      $echo_page .= XhprofDisplay::full_report($url_params, $symbol_tab, $run1, $run2);
    }
    return $echo_page;
  }

  /**
   * Given a number, returns the td class to use for display.
   *
   * For instance, negative numbers in diff reports comparing two runs (run1 & run2)
   * represent improvement from run1 to run2. We use green to display those deltas,
   * and red for regression deltas.
   *
   * 非数值（diff 的 per-call 行在任一侧 ct=0 时是 `common.na` 的文案，如 'N/A'）
   * 没有可判的方向，**必须是中性 class**：PHP 8 下 `'N/A' <= 0` 是 false（非数字串与
   * int 比较时 int 转成串按字典序比），旧写法把 N/A 单元格染成红色 VRBAR——等于把
   * 「没数据」报成「性能退化」。
   */
  public static function get_print_class($num, $bold)
  {
    $vbar = XhprofDisplay::$vbar;
    $vbbar = XhprofDisplay::$vbbar;
    $vrbar = XhprofDisplay::$vrbar;
    $vgbar = XhprofDisplay::$vgbar;
    $diff_mode = XhprofDisplay::diff_mode();

    if ($bold && $diff_mode && is_numeric($num)) {
      $class = ($num <= 0) ? $vgbar : $vrbar;   // green (improvement) / red (regression)
    } elseif ($bold && !$diff_mode) {
      $class = $vbbar;  // blue
    } else {
      $class = $vbar;   // default (black)，非数值的加粗格也落在这一档
    }

    return $class;
  }

  /**
   * Prints a <td> element with a numeric value.
   */
  public static function print_td_num($num, $fmt_func, $bold = false, $attributes = null)
  {

    $class = XhprofDisplay::get_print_class($num, $bold);
    if (!empty($fmt_func) && is_numeric($num)) {
      if (is_string($fmt_func) && str_starts_with($fmt_func, 'XhprofDisplay::')) {
        $fmt_func = [self::class, substr($fmt_func, strlen('XhprofDisplay::'))];
      }
      $num = call_user_func($fmt_func, $num);
    }
    return "<td $attributes $class>$num</td>\n";
  }

  /**
   * Prints a <td> element with a pecentage.
   */
  public static function print_td_pct($numer, $denom, $bold = false, $attributes = null)
  {
    $class = XhprofDisplay::get_print_class($numer, $bold);
    // `%` 是百分号不是 sprintf 占位符（写进词表就成了格式说明符），故拼在文案后面
    $pct = I18n::plain('common.na') . '%';
    // 调用方会传入 'N/A'（无调用次数的均值）等非数值占位符；
    // 直接 abs()/除法在 PHP 8 下抛 TypeError，故统一在此收口。
    if (is_numeric($numer) && is_numeric($denom) && $denom != 0) {
      $pct = XhprofDisplay::xhprof_percent_format($numer / abs($denom));
    }
    return "<td $attributes $class>$pct</td>\n";
  }

  /**
   * Print "flat" data corresponding to one public static function.
   *
   *
   */
  public static function print_function_info($url_params, $info, int $row_index = 0)
  {
    $totals = XhprofDisplay::totals();
    $sort_col = XhprofDisplay::sort_col();
    $metrics = XhprofDisplay::metrics();
    $format_cbk = XhprofDisplay::$format_cbk;
    $display_calls = XhprofDisplay::display_calls();

    $echo_page = "";
    $echo_page .= ($row_index % 2 === 0) ? '<tr>' : '<tr class="xp-tr-alt">';

    $href = XhprofLib::report_url(array('symbol' => $info["fn"]), array(), $url_params);

    $echo_page .= '<td>';
    $echo_page .= XhprofDisplay::xhprof_render_link(htmlspecialchars($info["fn"], ENT_QUOTES, 'UTF-8'), $href);
    $echo_page .= XhprofDisplay::print_source_link($info);
    $echo_page .= "</td>\n";

    if ($display_calls) {
      // Call Count..
      $echo_page .= XhprofDisplay::print_td_num($info["ct"], $format_cbk["ct"], ($sort_col == "ct"));
      $echo_page .= XhprofDisplay::print_td_pct($info["ct"], $totals["ct"], ($sort_col == "ct"));
    }

    // Other metrics..
    foreach ($metrics as $metric) {
      // Inclusive metric
      $echo_page .= XhprofDisplay::print_td_num(
        $info[$metric],
        $format_cbk[$metric],
        ($sort_col == $metric)
      );
      $echo_page .= XhprofDisplay::print_td_pct(
        $info[$metric],
        $totals[$metric],
        ($sort_col == $metric)
      );

      // Exclusive Metric
      $echo_page .= XhprofDisplay::print_td_num(
        $info["excl_" . $metric],
        $format_cbk["excl_" . $metric],
        ($sort_col == "excl_" . $metric)
      );
      $echo_page .= XhprofDisplay::print_td_pct(
        $info["excl_" . $metric],
        $totals[$metric],
        ($sort_col == "excl_" . $metric)
      );
    }

    $echo_page .= "</tr>\n";
    return $echo_page;
  }

  /**
   * 渲染诊断结论卡片。
   *
   * $title / $detail 由 Analyzer 以纯文本产出，HTML 转义**只在这里做一次**——
   * 符号名来自 profile 数据，动态调用（call_user_func、$obj->$method()）
   * 可以让请求影响它，不转义就是反射型 XSS。
   *
   * 顺序：先由 severity 分区（主区在前），分区内保持 Analyzer 给出的顺序，
   * **不要重排**：$score 是各规则自己的量纲（微秒 / 次数 / 深度 / 字节），跨规则不可比。
   *
   * @param Finding[] $findings
   * @param array     $url_params 当前查询参数，用于生成带 run 的详情页链接
   */
  public static function render_diagnosis(array $findings, array $url_params): string
  {
    $main = array();
    $supplement = array();
    foreach ($findings as $f) {
      if (!$f instanceof Finding) continue;
      if ($f->severity === Finding::SEVERITY_MAIN) {
        $main[] = $f;
      } else {
        $supplement[] = $f;
      }
    }

    $echo_page = '<div class="xp-main"><div class="xp-card">'
      . '<div class="xp-card-title">' . I18n::plain('diag.title') . '</div>';

    if (!$main && !$supplement) {
      // 空白会让人以为功能坏了，所以显式说明并列出阈值
      // 列全所有规则的阈值：空态的意义就是让用户区分"没超阈值"与"没分析"
      // 阈值一并进词表：空态的意义是让用户分清「没超阈值」与「没分析」，
      // 所以五个数都得印出来，模板里用 %s 占位、字面百分号写成 %%。
      $echo_page .= '<p style="padding:12px 20px;color:#666">'
        . sprintf(
            I18n::plain('diag.empty'),
            Analyzer::SHARE_THRESHOLD * 100,
            Analyzer::CALL_COUNT_THRESHOLD,
            Analyzer::EDGE_COUNT_THRESHOLD,
            Analyzer::EDGE_SHARE_THRESHOLD * 100,
            Analyzer::PMU_SHARE_THRESHOLD * 100
        ) . '</p>'
        . '</div></div>';
      return $echo_page;
    }

    if ($main) {
      $echo_page .= '<div class="xp-card-title">' . I18n::plain('diag.whySlow') . '</div>'
        . '<ul style="list-style:none;margin:0;padding:0">';
      foreach ($main as $f) {
        $echo_page .= XhprofDisplay::diagnosis_item($f, $url_params);
      }
      $echo_page .= '</ul>';
    }

    // 同一个 symbol 可能同时出现在两个区，**这不是 bug**，别去"修"：
    // 主区按 symbol 去重，补充区故意不去重——R4 在没有裸名可指时 symbol 是空串，
    // 对补充区去重会把这类递归结论折叠成一条。
    // 于是一个函数可以既是"为什么慢"里的 R1、又是"其他发现"里的 R6，
    // 页面上就是两条标题不同、却指向同一详情页的链接——这两条结论本来就各说各话。
    if ($supplement) {
      $echo_page .= '<div class="xp-card-title">' . I18n::plain('diag.otherFindings') . '</div>'
        . '<ul style="list-style:none;margin:0;padding:0">';
      foreach ($supplement as $f) {
        $echo_page .= XhprofDisplay::diagnosis_item($f, $url_params);
      }
      $echo_page .= '</ul>';
    }

    return $echo_page . '</div></div>';
  }

  /**
   * 关键路径卡：从 main() 起，每步走 wt 绝对值最大的子边（visited 防环），
   * 渲染成 `main() → a() → b()`，每步带该边占总耗时（main() 的 wt）的比例。
   *
   * 算法照搬被删除的 CallGraph 里那段 critical-path 走法
   * （`git show 1cdf7b2^:src/Core/XhprofLib/Utils/CallGraph.php`）：
   * 同款「第一个候选先占位」+ 严格大于比较 —— 并列时保留边表里的先者，与旧行为一致。
   * 纯列表：无 SVG、无 JS。
   *
   * $run1_data 的口径与 render_diagnosis 相同：只在 !$diff_mode && empty($rep_symbol)
   * 的单 run/聚合视图里调用（那里它才是这份报告的原始边表）。
   */
  public static function render_critical_path(array $run1_data): string
  {
    $total = (float) ($run1_data['main()']['wt'] ?? 0);

    $children = array();
    foreach ($run1_data as $edge => $info) {
      list($parent, $child) = XhprofLib::xhprof_parse_parent_child($edge);
      if ($parent === null) continue;   // 节点行（"main()"），不是调用边
      $children[$parent][] = $child;
    }

    $steps = array();
    if ($total > 0) {
      $visited = array('main()' => true);
      $node = 'main()';
      while (true) {
        $best = null;
        $best_wt = 0.0;
        foreach ($children[$node] ?? array() as $child) {
          if (isset($visited[$child])) continue;
          $wt = abs((float) ($run1_data[XhprofLib::xhprof_build_parent_child_key($node, $child)]['wt'] ?? 0));
          if ($best === null || $wt > $best_wt) {
            $best = $child;
            $best_wt = $wt;
          }
        }
        if ($best === null) break;
        $visited[$best] = true;
        $steps[] = array('fn' => $best, 'ratio' => $best_wt / $total);
        $node = $best;
      }
    }

    $echo_page = '<div class="xp-main"><div class="xp-card">'
      . '<div class="xp-card-title">' . I18n::plain('path.title') . '</div>';
    if (!$steps) {
      $echo_page .= '<p class="xp-card-note">' . I18n::plain('path.empty') . '</p></div></div>';
      return $echo_page;
    }

    // 函数名来自 profile 数据（动态调用可影响它），逐个转义；链上只有 main() 是字面量。
    $echo_page .= '<div class="xp-path"><b>main()</b>';
    foreach ($steps as $step) {
      $echo_page .= '<span class="xp-path-step"><span class="xp-path-arrow">→</span> '
        . htmlspecialchars($step['fn'], ENT_QUOTES, 'UTF-8')
        . '<span class="xp-path-ratio">' . XhprofDisplay::xhprof_percent_format($step['ratio']) . '</span></span>';
    }
    return $echo_page . '</div></div></div>';
  }

  private static function diagnosis_item(Finding $f, array $url_params): string
  {
    $title = htmlspecialchars($f->title, ENT_QUOTES, 'UTF-8');
    $detail = htmlspecialchars($f->detail, ENT_QUOTES, 'UTF-8');
    $rule = htmlspecialchars($f->rule, ENT_QUOTES, 'UTF-8');

    $link = '';
    if ($f->symbol !== '') {
      $href = XhprofLib::report_url(array('symbol' => $f->symbol), array(), $url_params);
      $link = ' ' . XhprofDisplay::xhprof_render_link(I18n::plain('diag.view'), $href);
    }

    // class 不是装饰：全限定名/生成式命名（Illuminate\…\{closure}）在 CSS 默认断行规则下
    // 整段没有断点，窄视口里会溢出 .xp-card 的 overflow:hidden 被静默裁掉（无滚动条），
    // 用户看到的是被截断的函数名。断行规则写在样式表里，不在行内——见 .xp-diag-item。
    return '<li class="xp-diag-item" style="padding:6px 20px"><b>[' . $rule . ']</b> ' . $title . $link
      . '<br><span style="color:#666;font-size:12px">' . $detail . '</span></li>';
  }

  /**
   * 一张表的表头行（`$stats` 与 `$pc_stats` 两处的循环逐字相同，抽成一处）。
   *
   * 排序列要带标记，这件事以前两个循环都没做：`td.sorted` 规则在样式表里
   * 从未被任何代码命中，列头看不出「现在按哪列排、哪个方向」。
   * `aria-sort` 给读屏器，`class="sorted"` 走样式表（th.sorted）。
   * **方向**：fn 列按名称升序（`sort_cbk` 走 strtoupper 比较），其余列一律降序
   * （diff 模式下按绝对值降序，方向仍是降序）。
   *
   * 数据格刻意**不**加 `.sorted`：diff 模式下格子的红/绿由 vrbar/vgbar 拥有语义，
   * 而 `td.sorted` 与它们权重相同、位置在样式表更后面，加上去会把红绿覆盖成强调色。
   */
  private static function render_header_row($stats, $sortable_columns, $vwbar, $url_params): string
  {
    $sort_col = XhprofDisplay::sort_col();
    $echo_page = '';
    foreach ($stats as $stat) {
      $desc = XhprofDisplay::stat_description($stat);
      $sorted = ($stat === $sort_col);
      $classes = array();
      if ($stat !== "fn" && $vwbar !== '') $classes[] = 'vwbar';
      if ($sorted) $classes[] = 'sorted';
      $attr = $classes === array() ? '' : ' class="' . implode(' ', $classes) . '"';
      if ($sorted) {
        $attr .= ' aria-sort="' . ($stat === 'fn' ? 'ascending' : 'descending') . '"';
      }
      if (array_key_exists($stat, $sortable_columns)) {
        $header = XhprofDisplay::xhprof_render_link(
          $desc,
          XhprofLib::report_url(array('sort' => $stat), array(), $url_params)
        );
      } else {
        $header = $desc;
      }
      // scope="col"：表头是列头不是行头，读屏器按它把数据格与列关联起来
      $echo_page .= "<th$attr scope=\"col\"><nobr>$header</th>";
    }
    return $echo_page;
  }

  /**
   * Print non-hierarchical (flat-view) of profiler data.
   *
   *
   */
  public static function print_flat_data($url_params, $title, $flat_data, $limit)
  {

    $stats = XhprofDisplay::stats();
    $sortable_columns = XhprofDisplay::$sortable_columns;
    $vwbar = XhprofDisplay::$vwbar;
    $size  = count($flat_data);
    if (!$limit) {              // no limit
      $limit = $size;
      $display_link = "";
    } else {
      $display_link = XhprofDisplay::xhprof_render_link(
        ' [ <b class=bubble>' . I18n::plain('flat.displayAll') . ' </b>]',
        XhprofLib::report_url(array('all' => 1), array(), $url_params)
      );
    }


    $echo_page = '<div class="xp-card"><div class="xp-card-title">' . htmlspecialchars(strip_tags($title), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . ' ' . $display_link . '</div>';
    // tabindex="0"：.xp-table-wrap 是 overflow-x:auto 的横向滚动容器，键盘用户要能
    // 聚焦它再用方向键滚动（不可聚焦的滚动区域在纯键盘下够不到右侧的列）
    $echo_page .= '<div class="xp-table-wrap" tabindex="0"><table class="xp-table">';
    $echo_page .= '<thead><tr>';

    $echo_page .= XhprofDisplay::render_header_row($stats, $sortable_columns, $vwbar, $url_params);
    $echo_page .= "</tr></thead>\n<tbody>";

    if ($limit >= 0) {
      $limit = min($size, $limit);
      for ($i = 0; $i < $limit; $i++) {
        $echo_page .= XhprofDisplay::print_function_info($url_params, $flat_data[$i], $i);
      }
    } else {
      // if $limit is negative, print abs($limit) items starting from the end
      $limit = min($size, abs($limit));
      for ($i = 0; $i < $limit; $i++) {
        $echo_page .= XhprofDisplay::print_function_info($url_params, $flat_data[$size - $i - 1], $i);
      }
    }
    $echo_page .= '</tbody></table></div>';
    if ($display_link) {
      $echo_page .= '<div style="padding: 16px 20px">' . $display_link . '</div>';
    }
    $echo_page .= '</div>';
    return $echo_page;
  }

  /**
   * Generates a tabular report for all public static functions. This is the top-level report.
   *
   *
   */
  public static function full_report($url_params, $symbol_tab, $run1, $run2)
  {
    $vwbar = XhprofDisplay::$vwbar;
    $totals = XhprofDisplay::totals();
    $totals_1 = XhprofDisplay::totals_1();
    $totals_2 = XhprofDisplay::totals_2();
    $metrics = XhprofDisplay::metrics();
    $diff_mode = XhprofDisplay::diff_mode();
    $sort_col = XhprofDisplay::sort_col();
    $format_cbk = XhprofDisplay::$format_cbk;
    $display_calls = XhprofDisplay::display_calls();

    $echo_page = '<div class="xp-main">';
    $possible_metrics = XhprofLib::xhprof_get_possible_metrics();
    $echo_page .= '<div class="xp-summary">';
    if ($diff_mode) {
      $base_url_params = XhprofLib::xhprof_array_unset(
        XhprofLib::xhprof_array_unset(
          $url_params,
          'run1'
        ),
        'run2'
      );
      $href1 = XhprofLib::report_url(array('run' => $run1), array(), $base_url_params);
      $href2 = XhprofLib::report_url(array('run' => $run2), array(), $base_url_params);

      $echo_page .= '<h3 style="margin:0 0 12px 0;font-size:15px">' . I18n::plain('diff.summary') . '</h3>';
      $echo_page .= '<table class="xp-table"><tr>';
      $echo_page .= "<th scope=\"col\"></th>";
      $echo_page .= "<th $vwbar scope=\"col\">" . XhprofDisplay::xhprof_render_link(sprintf(I18n::plain('diff.runShort'), htmlspecialchars((string) $run1, ENT_QUOTES, 'UTF-8')), $href1) . "</th>";
      $echo_page .= "<th $vwbar scope=\"col\">" . XhprofDisplay::xhprof_render_link(sprintf(I18n::plain('diff.runShort'), htmlspecialchars((string) $run2, ENT_QUOTES, 'UTF-8')), $href2) . "</th>";
      $echo_page .= "<th $vwbar scope=\"col\">" . I18n::plain('common.diff') . "</th>";
      $echo_page .= "<th $vwbar scope=\"col\">" . I18n::plain('diff.diffPct') . "</th>";
      $echo_page .= '</tr>';

      if ($display_calls) {
        $echo_page .= '<tr>';
        $echo_page .= "<td>" . I18n::plain('diff.callCount') . "</td>";
        $echo_page .= XhprofDisplay::print_td_num($totals_1["ct"], $format_cbk["ct"]);
        $echo_page .= XhprofDisplay::print_td_num($totals_2["ct"], $format_cbk["ct"]);
        $echo_page .= XhprofDisplay::print_td_num($totals_2["ct"] - $totals_1["ct"], $format_cbk["ct"], true);
        $echo_page .= XhprofDisplay::print_td_pct($totals_2["ct"] - $totals_1["ct"], $totals_1["ct"], true);
        $echo_page .= '</tr>';
      }

      foreach ($metrics as $metric) {
        $m = $metric;
        $echo_page .= '<tr>';
        $echo_page .= "<td>" . str_replace("<br>", " ", XhprofDisplay::col_text($m)) . "</td>";
        $echo_page .= XhprofDisplay::print_td_num($totals_1[$m], $format_cbk[$m]);
        $echo_page .= XhprofDisplay::print_td_num($totals_2[$m], $format_cbk[$m]);
        $echo_page .= XhprofDisplay::print_td_num($totals_2[$m] - $totals_1[$m], $format_cbk[$m], true);
        $echo_page .= XhprofDisplay::print_td_pct($totals_2[$m] - $totals_1[$m], $totals_1[$m], true);
        $echo_page .= '</tr>';
      }
      $echo_page .= '</table>';

    } else {
      $request_info = XhprofLib::getRequestLog(Xhprof::getRequest()->get('run'));
      if (!is_array($request_info)) {
        $request_info = array();
      }
      // 坏 request_log（字段是数组/非数值）逐字段回退为空，避免 TypeError 把整页打成 503
      $raw_uri = isset($request_info['request_uri']) && is_string($request_info['request_uri'])
        ? $request_info['request_uri'] : null;
      $request_uri = $raw_uri !== null
        ? htmlspecialchars(urldecode($raw_uri), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : "";
      $method = isset($request_info['method']) && is_string($request_info['method'])
        ? $request_info['method'] : "";
      $create_time = isset($request_info['create_time']) && is_numeric($request_info['create_time'])
        ? (int) $request_info['create_time'] : 0;
      $create_time_text = "";
      if ($create_time > 0) {
        $create_time_text = date('Y-m-d H:i:s', $create_time);
      }
      $ip = isset($request_info['ip']) && is_string($request_info['ip']) ? $request_info['ip'] : "";

      $echo_page .= '<table class="xp-table"><tr>';
      $echo_page .= "<td colspan='8' style='text-align:center;font-weight:600'>{$request_uri}</td>";
      $echo_page .= "</tr><tr>";
      $echo_page .= "<td>" . I18n::plain('run.col.method') . "</td><td>" . htmlspecialchars($method, ENT_QUOTES, 'UTF-8') . "</td>";
      $echo_page .= "<td>" . I18n::plain('run.col.time') . "</td><td>{$create_time_text}</td>";
      $echo_page .= "<td>" . I18n::plain('run.col.ip') . "</td><td>" . htmlspecialchars($ip, ENT_QUOTES, 'UTF-8') . "</td>";
      if ($display_calls) {
        $echo_page .= "<td>" . I18n::plain('run.col.totalCalls') . "</td><td>" . XhprofDisplay::xhprof_num_format($totals['ct']) . "</td>";
      }
      $echo_page .= "</tr><tr>";
      foreach ($metrics as $metric) {
        $echo_page .= "<td>" . str_replace("<br>", " ", XhprofDisplay::stat_description($metric)) . "</td>";
        // 单位（microsecs/bytes/samples）也进词表：它出现在汇总表里，和列头一样是给人看的。
        // 键名由单位本身派生（unit.xxx），词表里没有就原样输出——不硬编码第二张映射表。
        $unit = (string) $possible_metrics[$metric][1];
        $echo_page .= "<td>" . XhprofDisplay::xhprof_num_format($totals[$metric]) . " "
          . (I18n::has('unit.' . $unit) ? I18n::plain('unit.' . $unit) : $unit) . "</td>";
      }
      // 两条「同 URI」入口，共用一个居中的格子：
      //  1) 「与上次运行对比」：同一 request_uri 的上一条 run 与本条直接开 diff。
      //     uri 用**落库的原串**（`$request_info['request_uri']`），不是上面那份已经
      //     urldecode + htmlspecialchars 的展示串——findPreviousRunForUri() 是逐字比较，
      //     拿解码过的串在 uri 带 %xx/空格时会对不上（它自己注释里也钉了这一条）。
      //     找不到就不显示（首次运行、列表被清、本页是聚合 run=a,b 查不到 request_log）。
      //     链接里 `run` 必须置 null 删掉：Xhprof.php 的 dispatch 里 `if ($run)` 先于
      //     `run1 && run2`，URL 里留着 run 会盖过 diff，点进去还是单跑页。
      //  2) 「该请求地址的其他运行」（A4 生产者半截）：回列表页并带上 `requrl`
      //     （URL 编码交给 report_url()->http_build_query()；值必须是这份逐字原串——
      //     列表页 JS 拿它预填搜索框，与落库、搜索子串匹配是同一形态）。
      //     这里正是 VIEW_PARAMS 防传播设计要绕的一步：report_url() 默认摘掉视图参数
      //     （含 requrl），所以把 requrl 作为 **params** 显式传入——params 在 drop 之后才
      //     落到查询串上，参数据此保住；run/all 等仍被摘掉，链接才落到列表页而不是继续
      //     停在单跑页。**别把 requrl 移出 VIEW_PARAMS**：默认 drop 表是全页面链接的
      //     传播规则，动它会顺带把它塞进 symbol/sort/导出等所有别的链接。
      $cur_run = Xhprof::getRequest()->get('run');
      $run_nav_links = array();
      if (is_string($raw_uri) && $raw_uri !== '') {
        $run_nav_links[] = XhprofDisplay::xhprof_render_link(
          I18n::plain('run.otherRuns'),
          XhprofLib::report_url(array('requrl' => $raw_uri))
        );
      }
      if (is_string($cur_run) && $cur_run !== ''
        && is_string($raw_uri) && $raw_uri !== ''
        && $create_time > 0) {
        $prev_run = XHProfRunsDefault::findPreviousRunForUri($raw_uri, $create_time);
        if ($prev_run !== null) {
          $run_nav_links[] = XhprofDisplay::xhprof_render_link(
            I18n::plain('run.previous'),
            XhprofLib::report_url(
              array('run' => null, 'run1' => $prev_run, 'run2' => $cur_run),
              array(),
              $url_params
            )
          );
        }
      }
      if ($run_nav_links) {
        $echo_page .= '<tr><td colspan="8" style="text-align:center">'
          . implode(' | ', $run_nav_links) . '</td></tr>';
      }
      $echo_page .= "</tr></table>";
    }
    $echo_page .= '</div>';



    $flat_data = array();
    foreach ($symbol_tab as $symbol => $info) {
      $tmp = $info;
      $tmp["fn"] = $symbol;
      $flat_data[] = $tmp;
    }

    usort($flat_data, [self::class, 'sort_cbk']);

    //  print("<br>");
    $all = false;
    $limit = 100;
    if (!empty($url_params['all'])) {
      $all = true;
      $limit = 0;    // display all rows
    }

    $desc = str_replace("<br>", " ", XhprofDisplay::col_text($sort_col));
    // 标题进词表，`%s` 由 sprintf 填。这里用 t()（原始文案）而不是 plain()：
    // 下游 print_flat_data() 会对整串 strip_tags + htmlspecialchars，用转义过的
    // 文案会被二次转义。`$desc` 是 col_text() 的转义结果，但列头里没有特殊字符。
    if ($diff_mode) {
      $title = sprintf(I18n::t('flat.title.diff'), $desc);
      if ($all) $title = sprintf(I18n::t('flat.title.diffAll'), $desc);
    } else {
      $title = sprintf(I18n::t('flat.title.top'), $limit, $desc);
      if ($all)  $title = sprintf(I18n::t('flat.title.sorted'), $desc);
    }
    $echo_page .= XhprofDisplay::print_flat_data($url_params, $title, $flat_data, $limit);
    $echo_page .= '</div>';
    return $echo_page;
  }


  /**
   * 父/子行上的数据属性，供将来的悬浮提示实现使用。
   *
   * **这里曾经还有一个 `onmouseover="return …RowToolTip(this, 'wt')"`，已删除**：
   * `onmouseover` 的返回值会被浏览器丢弃（只有 `return false` 在个别事件上有意义），
   * 所以它从来不是触发器 —— 真正缺的是**消费端**。
   *
   * 现状核对过（别凭印象）：消费端那两个 JS 函数（`ParentRowToolTip`/
   * `ChildRowToolTip`）已于 2026-10 作为死代码删除（无触发点、无调用方）；
   * 它们依赖的全局量（`diff_mode`/`func_name`/`metrics_desc`/`func_metrics`/
   * `metrics_col`…）仍照旧注入在父/子表上方那段内联 `<script>` 里（见
   * `symbol_report()` 末尾）。原版依赖的 `jquery.tooltip.js` 不在加载列表里
   * （`xhprof_include_js_css()` 只加载 5 个脚本），且该插件用了 jQuery 1.x 的
   * `$.browser.msie`，与 jQuery 3 不兼容。
   *
   * 也就是说：恢复父/子悬浮提示是一个特性（要一个消费端 + 浮层样式 + 13 语言的
   * 文案——原 JS 里那两句英文已随死代码删除），不是把这一行加回来就行的修复。
   * 数据属性保留，`type`/`metric` 正是那个特性需要的输入；本方法因此只返回数据属性。
   */
  public static function get_tooltip_attributes($type, $metric)
  {
    return "type='$type' metric='$metric'";
  }

  /**
   * Print info for a parent or child public static function in the
   * parent & children report.
   *
   *
   */
  public static function pc_info($info, $base_ct, $base_info, $parent)
  {
    $sort_col = XhprofDisplay::sort_col();
    $metrics = XhprofDisplay::metrics();
    $format_cbk = XhprofDisplay::$format_cbk;
    $display_calls = XhprofDisplay::display_calls();
    $type = "Child";
    if ($parent) $type = "Parent";
    $echo_page = "";
    if ($display_calls) {
      $mouseoverct = XhprofDisplay::get_tooltip_attributes($type, "ct");
      /* call count */
      $echo_page .= XhprofDisplay::print_td_num($info["ct"], $format_cbk["ct"], ($sort_col == "ct"), $mouseoverct);
      $echo_page .= XhprofDisplay::print_td_pct($info["ct"], $base_ct, ($sort_col == "ct"), $mouseoverct);
    }

    /* Inclusive metric values  */
    foreach ($metrics as $metric) {
      $echo_page .= XhprofDisplay::print_td_num(
        $info[$metric],
        $format_cbk[$metric],
        ($sort_col == $metric),
        XhprofDisplay::get_tooltip_attributes($type, $metric)
      );
      $echo_page .= XhprofDisplay::print_td_pct(
        $info[$metric],
        $base_info[$metric],
        ($sort_col == $metric),
        XhprofDisplay::get_tooltip_attributes($type, $metric)
      );
    }
    return $echo_page;
  }

  public static function print_pc_array(
    $url_params,
    $results,
    $base_ct,
    $base_info,
    $parent,
    $run1,
    $run2
  ) {
    // 这里的 "public static " 是移植时一次全局替换留下的残留（把 `function` 当成 PHP
    // 关键字替换了，连字符串也没放过）：它插在 `function` 前面，把下面那句复数拼接
    // `.'s'` 的语义也打断了（读起来是 "Child public static functions"）。上游原句就是
    // `Child function` / `Parent function` + 复数后缀。
    // 单复数拆成两个键：`.'s'` 是英语的构词法，日/韩/中文没有复数后缀，
    // 俄语三种形式、阿拉伯语六种——拼接后缀在别的语言里只会印出错东西。
    $many = count($results) > 1;
    $title = I18n::plain($parent
      ? ($many ? 'pc.parentMany' : 'pc.parent')
      : ($many ? 'pc.childMany' : 'pc.child'));
    $colspan = count(XhprofDisplay::pc_stats());
    $echo_page = "<tr class=\"xp-pc-section-title\"><td colspan=\"{$colspan}\">";
    $echo_page .= "<b>" . $title . "</b>";
    $echo_page .= "</td></tr>";

    $odd_even = 0;
    foreach ($results as $info) {
      $href = XhprofLib::report_url(array('symbol' => $info["fn"]), array(), $url_params);

      $odd_even = 1 - $odd_even;
      if ($odd_even) {
        $echo_page .= '<tr>';
      } else {
        $echo_page .= '<tr bgcolor="#e5e5e5">';
      }

      $echo_page .= "<td>" . XhprofDisplay::xhprof_render_link(htmlspecialchars($info["fn"], ENT_QUOTES, 'UTF-8'), $href);
      $echo_page .= XhprofDisplay::print_source_link($info);
      $echo_page .= "</td>";
      $echo_page .= XhprofDisplay::pc_info($info, $base_ct, $base_info, $parent);
      $echo_page .= "</tr>";
    }
    return $echo_page;
  }

  public static function print_source_link($info)
  {
    $echo_page = "";
    if (strncmp($info['fn'], 'run_init', 8) && $info['fn'] !== 'main()') {
      if (is_string(Xhprof::$symbol_lookup_url) && Xhprof::$symbol_lookup_url !== '') {
        $link = XhprofDisplay::xhprof_render_link(
          I18n::plain('sym.source'),
          htmlspecialchars(
            Xhprof::$symbol_lookup_url . '?symbol=' . rawurlencode($info["fn"]),
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
          )
        );
        $echo_page .= ' (' . $link . ')';
      }
    }
    return $echo_page;
  }


  /**
   * Generates a report for a single public static function/symbol.
   *
   *
   */
  public static function symbol_report(
    $url_params,
    $run_data,
    $symbol_info,
    $rep_symbol,
    $run1,
    $symbol_info1 = null,
    $run2 = 0,
    $symbol_info2 = null
  ) {
    $vwbar = XhprofDisplay::$vwbar;
    $vbar = XhprofDisplay::$vbar;
    $totals = XhprofDisplay::totals();
    $pc_stats = XhprofDisplay::pc_stats();
    $sortable_columns = XhprofDisplay::$sortable_columns;
    $metrics = XhprofDisplay::metrics();
    $diff_mode = XhprofDisplay::diff_mode();
    $format_cbk = XhprofDisplay::$format_cbk;
    $sort_col = XhprofDisplay::sort_col();
    $display_calls = XhprofDisplay::display_calls();

    $echo_page = '<div class="xp-main"><div class="xp-card">';
    $possible_metrics = XhprofLib::xhprof_get_possible_metrics();
    $diff_text = "";
    $regr_impr = "";
    if ($diff_mode) {
      // 颜色标记留在代码里，只把词交给译者
      $diff_text = I18n::plain('common.diff');
      $regr_impr = "<i style='color:red'>" . I18n::plain('common.regression')
        . "</i>/<i style='color:green'>" . I18n::plain('common.improvement') . "</i>";
    }

    if ($diff_mode) {

      $base_url_params = XhprofLib::xhprof_array_unset(
        XhprofLib::xhprof_array_unset(
          $url_params,
          'run1'
        ),
        'run2'
      );
      $href1 = XhprofLib::report_url(array('run' => $run1), array(), $base_url_params);
      $href2 = XhprofLib::report_url(array('run' => $run2), array(), $base_url_params);

      $echo_page .= "<h3 align=center>"
        . sprintf(I18n::plain('pc.summary'), $regr_impr, htmlspecialchars($rep_symbol, ENT_QUOTES, 'UTF-8'))
        . "<br><br></h3>";
      $echo_page .= '<table border=1 cellpadding=2 cellspacing=1 width="30%" '
        . 'rules=rows bordercolor="#bdc7d8" align=center>' . "\n";
      $echo_page .= '<tr bgcolor="#bdc7d8" align=right>';
      $echo_page .= "<th align=left scope=\"col\">" . htmlspecialchars($rep_symbol, ENT_QUOTES, 'UTF-8') . "</th>";
      $echo_page .= "<th $vwbar scope=\"col\"><a href=" . $href1 . ">" . sprintf(I18n::plain('diff.runShort'), htmlspecialchars((string) $run1, ENT_QUOTES, 'UTF-8')) . "</a></th>";
      $echo_page .= "<th $vwbar scope=\"col\"><a href=" . $href2 . ">" . sprintf(I18n::plain('diff.runShort'), htmlspecialchars((string) $run2, ENT_QUOTES, 'UTF-8')) . "</a></th>";
      $echo_page .= "<th $vwbar scope=\"col\">" . I18n::plain('common.diff') . "</th>";
      $echo_page .= "<th $vwbar scope=\"col\">" . I18n::plain('diff.diffPct') . "</th>";
      $echo_page .= '</tr>';
      $echo_page .= '<tr>';

      if ($display_calls) {
        $echo_page .= "<td>" . I18n::plain('diff.callCount') . "</td>";
        $echo_page .= XhprofDisplay::print_td_num($symbol_info1["ct"], $format_cbk["ct"]);
        $echo_page .= XhprofDisplay::print_td_num($symbol_info2["ct"], $format_cbk["ct"]);
        $echo_page .= XhprofDisplay::print_td_num(
          $symbol_info2["ct"] - $symbol_info1["ct"],
          $format_cbk["ct"],
          true
        );
        $echo_page .= XhprofDisplay::print_td_pct(
          $symbol_info2["ct"] - $symbol_info1["ct"],
          $symbol_info1["ct"],
          true
        );
        $echo_page .= '</tr>';
      }


      foreach ($metrics as $metric) {
        $m = $metric;

        // Inclusive stat for metric
        $echo_page .= '<tr>';
        $echo_page .= "<td>" . str_replace("<br>", " ", XhprofDisplay::col_text($m)) . "</td>";
        $echo_page .= XhprofDisplay::print_td_num($symbol_info1[$m], $format_cbk[$m]);
        $echo_page .= XhprofDisplay::print_td_num($symbol_info2[$m], $format_cbk[$m]);
        $echo_page .= XhprofDisplay::print_td_num($symbol_info2[$m] - $symbol_info1[$m], $format_cbk[$m], true);
        $echo_page .= XhprofDisplay::print_td_pct($symbol_info2[$m] - $symbol_info1[$m], $symbol_info1[$m], true);
        $echo_page .= '</tr>';

        // AVG (per call) Inclusive stat for metric
        $echo_page .= '<tr>';
        $echo_page .= "<td>" . sprintf(
          I18n::plain('pc.perCall'),
          str_replace("<br>", " ", XhprofDisplay::col_text($m))
        ) . "</td>";
        $avg_info1 = I18n::plain('common.na');
        $avg_info2 = I18n::plain('common.na');
        if (($symbol_info1['ct'] ?? 0) > 0) $avg_info1 = ($symbol_info1[$m] / $symbol_info1['ct']);
        if (($symbol_info2['ct'] ?? 0) > 0) $avg_info2 = ($symbol_info2[$m] / $symbol_info2['ct']);
        // 任一侧 ct 为 0 时 avg 保持 common.na 的文案（字符串），不能直接相减：
        // PHP 8 下 float - 'N/A' 抛 TypeError。
        $avg_diff = (is_numeric($avg_info1) && is_numeric($avg_info2))
          ? ($avg_info2 - $avg_info1)
          : I18n::plain('common.na');
        $echo_page .= XhprofDisplay::print_td_num($avg_info1, $format_cbk[$m]);
        $echo_page .= XhprofDisplay::print_td_num($avg_info2, $format_cbk[$m]);
        $echo_page .= XhprofDisplay::print_td_num($avg_diff, $format_cbk[$m], true);
        $echo_page .= XhprofDisplay::print_td_pct($avg_diff, $avg_info1, true);
        $echo_page .= '</tr>';

        // Exclusive stat for metric
        $m = "excl_" . $metric;
        $echo_page .= '<tr style="border-bottom: 1px solid black;">';
        $echo_page .= "<td>" . str_replace("<br>", " ", XhprofDisplay::col_text($m)) . "</td>";
        $echo_page .= XhprofDisplay::print_td_num($symbol_info1[$m], $format_cbk[$m]);
        $echo_page .= XhprofDisplay::print_td_num($symbol_info2[$m], $format_cbk[$m]);
        $echo_page .= XhprofDisplay::print_td_num($symbol_info2[$m] - $symbol_info1[$m], $format_cbk[$m], true);
        $echo_page .= XhprofDisplay::print_td_pct($symbol_info2[$m] - $symbol_info1[$m], $symbol_info1[$m], true);
        $echo_page .= '</tr>';
      }
      $echo_page .= '</table>';
    }

    $echo_page .= "<h4><center>";
    // 两个模板而不是一个「%s 可能是空串」的：非 diff 模式下 $regr_impr 是空串，
    // 单模板会印出 "Parent/Child  report"（多一个空格）/「 的父/子报告」这种残句。
    $symbol_html = '<b>' . htmlspecialchars($rep_symbol, ENT_QUOTES, 'UTF-8') . '</b>';
    $echo_page .= $regr_impr === ''
      ? sprintf(I18n::plain('pc.report'), $symbol_html)
      : sprintf(I18n::plain('pc.reportDiff'), $regr_impr, $symbol_html);

    $echo_page .= "</center></h4>";

    $echo_page .= '<div class="xp-table-wrap" tabindex="0"><table class="xp-table xp-pc-section">';
    $echo_page .= '<thead><tr>';

    $echo_page .= XhprofDisplay::render_header_row($pc_stats, $sortable_columns, $vwbar, $url_params);
    $echo_page .= "</tr></thead><tbody>";

    $echo_page .= "<tr class=\"xp-pc-current\"><td colspan=\"" . (count($pc_stats)) . "\">";
    $echo_page .= "<b>" . I18n::plain('pc.current') . "</b>";
    $echo_page .= "</td></tr>";

    $echo_page .= "<tr>";
    // make this a self-reference to facilitate copy-pasting snippets to e-mails
    $echo_page .= "<td><a href=''>" . htmlspecialchars($rep_symbol, ENT_QUOTES, 'UTF-8') . "</a>";
    $echo_page .= XhprofDisplay::print_source_link(array('fn' => $rep_symbol));
    $echo_page .= "</td>";

    if ($display_calls) {
      // Call Count
      $echo_page .= XhprofDisplay::print_td_num($symbol_info["ct"], $format_cbk["ct"]);
      $echo_page .= XhprofDisplay::print_td_pct($symbol_info["ct"], $totals["ct"]);
    }

    // Inclusive Metrics for current public static function
    foreach ($metrics as $metric) {
      $echo_page .= XhprofDisplay::print_td_num($symbol_info[$metric], $format_cbk[$metric], ($sort_col == $metric));
      $echo_page .= XhprofDisplay::print_td_pct($symbol_info[$metric], $totals[$metric], ($sort_col == $metric));
    }
    $echo_page .= "</tr>";
    $echo_page .= "<tr class=\"xp-excl-row\">";
    $echo_page .= "<td style='text-align:right'>"
      . sprintf(I18n::plain('pc.exclusive'), $diff_text === '' ? '' : ' ' . $diff_text)
      . "</td>";

    if ($display_calls) {
      // Call Count
      $echo_page .= "<td $vbar></td>";
      $echo_page .= "<td $vbar></td>";
    }

    // Exclusive Metrics for current public static function
    foreach ($metrics as $metric) {
      $echo_page .= XhprofDisplay::print_td_num(
        $symbol_info["excl_" . $metric],
        $format_cbk["excl_" . $metric],
        ($sort_col == $metric),
        XhprofDisplay::get_tooltip_attributes("Child", $metric)
      );
      $echo_page .= XhprofDisplay::print_td_pct(
        $symbol_info["excl_" . $metric],
        $symbol_info[$metric],
        ($sort_col == $metric),
        XhprofDisplay::get_tooltip_attributes("Child", $metric)
      );
    }
    $echo_page .= "</tr>";

    // list of callers/parent public static functions
    $results = array();
    $base_ct = 0;
    if ($display_calls) $base_ct = $symbol_info["ct"];
    // 先初始化：$metrics 为空（损坏的 run / 无指标）时下面的循环不执行，
    // 后面两个 print_pc_array() 仍会把这个变量传下去。未初始化变量在
    // error_reporting 升异常的宿主上就是一条 warning → 整页 500。
    $base_info = array();
    foreach ($metrics as $metric) {
      $base_info[$metric] = $symbol_info[$metric];
    }
    foreach ($run_data as $parent_child => $info) {
      list($parent, $child) = XhprofLib::xhprof_parse_parent_child($parent_child);
      if (($child == $rep_symbol) && ($parent)) {
        $info_tmp = $info;
        $info_tmp["fn"] = $parent;
        $results[] = $info_tmp;
      }
    }
    usort($results, [self::class, 'sort_cbk']);

    if (count($results) > 0) {
      $echo_page .= XhprofDisplay::print_pc_array(
        $url_params,
        $results,
        $base_ct,
        $base_info,
        true,
        $run1,
        $run2
      );
    }

    // list of callees/child public static functions
    $results = array();
    $base_ct = 0;
    foreach ($run_data as $parent_child => $info) {
      list($parent, $child) = XhprofLib::xhprof_parse_parent_child($parent_child);
      if ($parent == $rep_symbol) {
        $info_tmp = $info;
        $info_tmp["fn"] = $child;
        $results[] = $info_tmp;
        if ($display_calls) $base_ct += $info["ct"];
      }
    }
    usort($results, [self::class, 'sort_cbk']);

    if (count($results)) {
      $echo_page .= XhprofDisplay::print_pc_array(
        $url_params,
        $results,
        $base_ct,
        $base_info,
        false,
        $run1,
        $run2
      );
    }

    $echo_page .= "</tbody></table></div>";
    $echo_page .= '</div></div>';

    // These will be used for pop-up tips/help.
    // Related javascript code is in: xhprof_report.js
    $echo_page .= "\n";
    $echo_page .= '<script language="javascript">' . "\n";
    $echo_page .= "var func_name = " . json_encode($rep_symbol, JSON_INVALID_UTF8_SUBSTITUTE) . ";\n";
    $echo_page .= "var total_child_ct  = " . $base_ct . ";\n";
    if ($display_calls) $echo_page .= "var func_ct   = " . $symbol_info["ct"] . ";\n";
    $echo_page .= "var func_metrics = new Array();\n";
    $echo_page .= "var metrics_col  = new Array();\n";
    $echo_page .= "var metrics_desc  = new Array();\n";
    if ($diff_mode) {
      $echo_page .= "var diff_mode = true;\n";
    } else {
      $echo_page .= "var diff_mode = false;\n";
    }
    $column_index = 3; // First three columns are Func Name, Calls, Calls%
    foreach ($metrics as $metric) {
      $echo_page .= "func_metrics[\"" . $metric . "\"] = " . round($symbol_info[$metric]) . ";\n";
      $echo_page .= "metrics_col[\"" . $metric . "\"] = " . $column_index . ";\n";
      $echo_page .= "metrics_desc[\"" . $metric . "\"] = \"" . $possible_metrics[$metric][2] . "\";\n";

      // each metric has two columns..
      $column_index += 2;
    }
    $echo_page .= '</script>';
    $echo_page .= "\n";
    return  $echo_page;
  }

  /**
   * Generate the profiler report for a single run.
   *
   *
   */
  public static function profiler_single_run_report(
    $url_params,
    $xhprof_data,
    $run_desc,
    $rep_symbol,
    $sort,
    $run
  ) {

    XhprofLib::init_metrics($xhprof_data, $rep_symbol, $sort, false);

    return XhprofDisplay::profiler_report(
      $url_params,
      $rep_symbol,
      $run,
      $run_desc,
      $xhprof_data
    );
  }



  /**
   * Generate the profiler report for diff mode (delta between two runs).
   *
   *
   */
  public static function profiler_diff_report(
    $url_params,
    $xhprof_data1,
    $run1_desc,
    $xhprof_data2,
    $run2_desc,
    $rep_symbol,
    $sort,
    $run1,
    $run2
  ) {


    // Initialize what metrics we'll display based on data in Run2
    XhprofLib::init_metrics($xhprof_data2, $rep_symbol, $sort, true);
    return XhprofDisplay::profiler_report(
      $url_params,
      $rep_symbol,
      $run1,
      $run1_desc,
      $xhprof_data1,
      $run2,
      $run2_desc,
      $xhprof_data2
    );
  }



  public static function displayXHProfReport(
    $url_params,
    $source,
    $run,
    $wts,
    $symbol,
    $sort,
    $run1,
    $run2
  ) {

    $data = XhprofDisplay::show_nav($url_params);
    if ($run) {                              // specific run to display?
      $runs_array = explode(",", $run);
      if (count($runs_array) == 1) {
        $xhprof_data = XHProfRunsDefault::get_run(
          $runs_array[0],
          $source,
          $description
        );
      } else {
        $wts_array = null;
        if (!empty($wts)) $wts_array  = explode(",", $wts);
        $datas = XhprofLib::xhprof_aggregate_runs(
          $runs_array,
          $wts_array,
          $source,
          false
        );
        $xhprof_data = $datas['raw'];
        $description = $datas['description'];
      }

      if ($xhprof_data === false || $xhprof_data === null) {
        return XhprofDisplay::no_data_page($data) . XhprofDisplay::render_footer();
      }

      $data .= XhprofDisplay::profiler_single_run_report(
        $url_params,
        $xhprof_data,
        $description,
        $symbol,
        $sort,
        $run
      );
    } else if ($run1 && $run2) {                  // diff report for two runs

      // run1/run2 也允许是逗号串（Xhprof 的入口白名单逐 id 校验、放行逗号）：语义是
      // 「各自先聚合成一份边表，再对比」。整串直接交给 get_run() 会被它的 run_id 正则
      // 拒掉 → false → 只剩导航条的空白页（此前这条路径正是如此）。
      $xhprof_data1 = XhprofDisplay::run_data_for_diff($run1, $source, $description1);
      $xhprof_data2 = XhprofDisplay::run_data_for_diff($run2, $source, $description2);
      // falsy 而不是 === false：聚合一个都读不到时 xhprof_aggregate_runs() 的 raw 是 null
      // （get_run 单条读不到才是 false），两种「数据不在了」都要走同一张空态卡。
      if (!$xhprof_data1 || !$xhprof_data2) {
        return XhprofDisplay::no_data_page($data) . XhprofDisplay::render_footer();
      }
      $data .= XhprofDisplay::profiler_diff_report(
        $url_params,
        $xhprof_data1,
        $description1,
        $xhprof_data2,
        $description2,
        $symbol,
        $sort,
        $run1,
        $run2
      );
    } else {
      $data .= XHProfRunsDefault::list_runs();
    }
    // 页脚挂在**本函数的每个出口**而不是 index() 里：`</body>` 由 index() 收尾（围栏外），
    // 报告页（列表页/单跑页/diff 页/空态页）的 HTML 全部从这里出去，收口在这里最省事，
    // 也不会漏掉任何一个分支（导出走 index() 的 format 分支，压根不到这里）。
    return $data . XhprofDisplay::render_footer();
  }

  /**
   * diff 一侧的边表：run 可以是单个 id，也可以是逗号串（各自聚合再对比）。
   *
   * 聚合权重一律 1：`wts` 是 `run=` 那一路的参数（一张权重表对应 `run=` 的 id 列表），
   * 描述不了 run1/run2 两张表。描述文案沿用聚合引擎的 `agg.*` 词条（聚合结果里自带）。
   * 读不到数据返回 false/null，兜底由调用方做（见 no_data_page）。
   */
  private static function run_data_for_diff($run_id, $source, &$description)
  {
    if (strpos((string) $run_id, ',') === false) {
      return XHProfRunsDefault::get_run($run_id, $source, $description);
    }
    $datas = XhprofLib::xhprof_aggregate_runs(explode(',', (string) $run_id), null, $source, false);
    $description = $datas['description'];
    return $datas['raw'];
  }

  /**
   * 「数据已不存在」空态卡。
   *
   * 无数据时优雅降级（run_id 格式合法但缓存里没有 / 聚合后一个有效 run 都没有 /
   * diff 的任一侧读不到），不进入渲染管线。但**不能只留一条导航条**：用户看到的是
   * 一个几乎空白的页面，读起来像「报告坏了」，而事实只是这条记录过期了（默认 TTL 7 天）。
   */
  private static function no_data_page(string $nav_html): string
  {
    return $nav_html . '<div class="xp-main"><div class="xp-card">'
      . '<div class="xp-card-title">' . I18n::plain('report.title') . '</div>'
      . '<div class="xp-card-note">' . I18n::plain('report.noData') . '</div>'
      . '</div></div>';
  }

  /**
   * 页脚版权行（`footer.credit`）。displayXHProfReport 的每个出口都拼它，
   * 落在 `</body>`（index() 加，围栏外）之前的最后一块。
   *
   * 词表值就是给人看的整行文案，品牌+URL 语言无关、13 份逐字同值（同 `runs.col.ip`
   * 的 `IP` 类先例，I18nTest 的逐字守卫只看含汉字的源值）。这里把值与代码里同一个
   * URL 字面量做替换、只给 URL 本身套链接——**不用** %s 占位符：那要求 13 份译者
   * 都正确保留占位符才不掉链接，而这一行本来就不该被翻译。词表若被改坏到没有这个
   * URL，就退化成一行纯文本（页脚仍在，测试会红在缺链接上）。
   * 样式与上方火焰图说明同一档弱化灰（--xp-text-muted 定义在 xhprof.css），
   * 外链与导航条 GitHub 链接同式。
   */
  public static function render_footer(): string
  {
    $url = 'https://erik.xyz';
    $credit = I18n::plain('footer.credit');
    if (strpos($credit, $url) !== false) {
      $credit = str_replace(
        $url,
        '<a href="' . $url . '" target="_blank" rel="noopener">' . $url . '</a>',
        $credit
      );
    }
    return '<div style="padding:14px 0 22px;text-align:center;color:var(--xp-text-muted);font-size:12px">'
      . $credit . '</div>';
  }

  public static function show_nav($url_params)
  {
    $base_url_params = XhprofLib::xhprof_array_unset($url_params, 'symbol');
    // 「运行报告」列表页的链接：起点是已裁掉 symbol 的视图参数（保留 run 之外的
    // token/lang 等），查询串转义由 report_url() 统一负责。
    $top_link_query_string = XhprofLib::report_url(array(), array(), $base_url_params);
    $li_html = "";
    // 文案逐条取词表再拼接：导航是「首页 | 运行报告 | 方法详情」这种 HTML 片段，
    // 不是整串独立文案，不能整段丢给译者（会让 href 一起被改写）。
    //
    // 「首页」的 href 必须由 report_url() 生成：裸 $base_path 会把整个查询串丢掉，
    // 于是 `?token=xxx`（配了鉴权就 403）与 `?lang=xx`（选了语言又退回浏览器语言）
    // 都传不过去。report_url() 默认摘掉视图参数，所以「首页」不会停在原 run 上。
    $home_href = XhprofLib::report_url();
    $nav_home = '<li><a href="' . $home_href . '">' . I18n::plain('nav.home') . '</a></li>';
    if (isset($url_params['run']) && isset($url_params['symbol'])) {
      $li_html = $nav_home
        . '<li><a href="' . $top_link_query_string . '">' . I18n::plain('nav.runs') . '</a></li>'
        . '<li class="active"><span>' . I18n::plain('nav.symbol') . '</span></li>';
    } else if (isset($url_params['run'])) {
      $li_html = $nav_home
        . '<li class="active"><a href="' . $top_link_query_string . '">' . I18n::plain('nav.runs') . '</a></li>';
    } else {
      $li_html = '<li class="active"><a href="' . $home_href . '">' . I18n::plain('nav.home') . '</a></li>';
    }

    // 语言切换器：13 种语言此前在报告页上**没有任何入口**（只能靠 ?lang=／配置／浏览器
    // 协商），而语言参数现在会随链接传播，所以一个下拉就能把整站语言换掉。
    //
    // 用 `<select onchange="location.href=this.value">`，不用表单也不用外部 JS：
    // 表单会把 `?token=` 丢掉（鉴权就 403），而外部 JS 在脚本没加载时控件就废了。
    // 每个 option 的值都由 report_url() 生成，**drop 表传空**：切换语言是留在当前视图上
    // 换文案，不是导航到别处 —— 用默认的 VIEW_PARAMS 会把 run/sort/wts/source 一并摘掉，
    // 于是在 run 报告页上换个语言就被弹回 run 列表（并丢掉选好的排序）。
    // token 与其余参数照样保留。
    // 标签用**各语言的自称**（词表 `_meta.name`，如「한국어」），不必翻译。
    $lang_options = '';
    foreach (I18n::AVAILABLE as $code) {
        $meta = I18n::catalogOf($code)['_meta'] ?? null;
        $name = is_array($meta) && isset($meta['name']) ? (string) $meta['name'] : $code;
        $lang_options .= '<option value="' . XhprofLib::report_url(array('lang' => $code), array()) . '"'
            . ($code === I18n::locale() ? ' selected' : '') . '>'
            . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</option>';
    }
    $switcher = '<select class="xp-lang" title="' . I18n::plain('nav.language')
        . '" aria-label="' . I18n::plain('nav.language')
        . '" onchange="location.href=this.value">' . $lang_options . '</select>';

    return '<nav class="xp-nav"><div class="xp-nav-inner">'
      . '<a href="' . $home_href . '" class="xp-brand"><span class="xp-brand-icon"></span>' . I18n::plain('nav.brand') . '</a>'
      . '<ul class="xp-nav-links">' . $li_html . '</ul>'
      . '<div class="xp-nav-extra">' . $switcher
      . '<a href="https://github.com/erikwang2013/xhprof-webman" target="_blank" rel="noopener" title="GitHub">GitHub</a></div>'
      . '</div></nav>';
  }
}
