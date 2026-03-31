# Power Filter 技术开发文档

> 版本: 1.0.0  
> 最后更新: 2026-03-31  
> 适用对象: 开发者、代码审核人员

---

## 目录

1. [系统架构](#1-系统架构)
2. [目录结构](#2-目录结构)
3. [核心类参考](#3-核心类参考)
4. [数据库结构](#4-数据库结构)
5. [API参考](#5-api参考)
6. [Hooks参考](#6-hooks参考)
7. [前端JavaScript](#7-前端javascript)
8. [缓存系统](#8-缓存系统)
9. [安全性](#9-安全性)
10. [测试指南](#10-测试指南)
11. [代码规范](#11-代码规范)
12. [扩展开发](#12-扩展开发)

---

## 1. 系统架构

### 1.1 架构图

```
┌─────────────────────────────────────────────────────────────────┐
│                        WordPress Core                            │
└─────────────────────────────────────────────────────────────────┘
                                │
                                ▼
┌─────────────────────────────────────────────────────────────────┐
│                      Power Filter Plugin                         │
│  ┌─────────────────────────────────────────────────────────┐    │
│  │                    power-filter.php                      │    │
│  │                    (主入口/引导)                          │    │
│  └─────────────────────────────────────────────────────────┘    │
│                                │                                 │
│          ┌─────────────────────┼─────────────────────┐          │
│          ▼                     ▼                     ▼          │
│  ┌──────────────┐      ┌──────────────┐      ┌──────────────┐  │
│  │   includes/  │      │    admin/    │      │integrations/ │  │
│  │   核心类     │      │   后台管理   │      │  第三方集成   │  │
│  └──────────────┘      └──────────────┘      └──────────────┘  │
│          │                     │                     │          │
│          ▼                     ▼                     ▼          │
│  ┌──────────────────────────────────────────────────────────┐  │
│  │                       模块加载器                          │  │
│  └──────────────────────────────────────────────────────────┘  │
│                                │                                 │
│          ┌─────────┬───────────┼───────────┬─────────┐         │
│          ▼         ▼           ▼           ▼         ▼         │
│     ┌────────┐ ┌────────┐ ┌────────┐ ┌────────┐ ┌────────┐    │
│     │Filter  │ │ Query  │ │ AJAX   │ │Frontend│ │  SEO   │    │
│     │Manager │ │Process │ │Handler │ │Render  │ │Module  │    │
│     └────────┘ └────────┘ └────────┘ └────────┘ └────────┘    │
│                                │                                 │
│                                ▼                                 │
│  ┌──────────────────────────────────────────────────────────┐  │
│  │                     Cache Layer                           │  │
│  │  (Object Cache + Transients)                              │  │
│  └──────────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────────┘
                                │
                                ▼
┌─────────────────────────────────────────────────────────────────┐
│                    WordPress Database                            │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐          │
│  │ wp_posts     │  │ wp_postmeta  │  │ wp_options   │          │
│  │ (Filter Sets)│  │ (Settings)   │  │ (Cache)      │          │
│  └──────────────┘  └──────────────┘  └──────────────┘          │
└─────────────────────────────────────────────────────────────────┘
```

### 1.2 请求流程

#### 前端过滤请求流程

```
┌──────────┐    ┌──────────┐    ┌──────────┐    ┌──────────┐
│  用户    │───▶│  事件    │───▶│  收集    │───▶│  AJAX    │
│  操作    │    │  触发    │    │  参数    │    │  请求    │
└──────────┘    └──────────┘    └──────────┘    └──────────┘
                                                      │
                                                      ▼
┌──────────┐    ┌──────────┐    ┌──────────┐    ┌──────────┐
│  更新    │◀───│  HTML    │◀───│  查询    │◀───│  验证    │
│  DOM     │    │  生成    │    │  执行    │    │  Nonce   │
└──────────┘    └──────────┘    └──────────┘    └──────────┘
                                     │
                                     ▼
                              ┌──────────┐
                              │  缓存    │
                              │  检查    │
                              └──────────┘
```

### 1.3 类依赖关系

```
Power_Filter (主类)
    │
    ├── PF_Filter_Set_Manager
    │       └── PF_Filter_Item
    │
    ├── PF_Query_Processor
    │       └── PF_Filter_Item
    │
    ├── PF_Ajax_Handler
    │       ├── PF_Query_Processor
    │       └── PF_Frontend
    │
    ├── PF_Frontend
    │       └── PF_Filter_Item
    │
    ├── PF_SEO / PF_Advanced_SEO
    │       └── PF_Query_Processor
    │
    ├── PF_Cache
    │
    └── PF_Admin (仅后台)
            ├── PF_Filter_Set_Editor
            └── PF_Settings
```

---

## 2. 目录结构

```
power-filter/
├── power-filter.php              # 主插件文件
├── uninstall.php                 # 卸载清理脚本
├── composer.json                 # Composer配置
├── phpunit.xml                   # PHPUnit配置
├── README.md                     # 项目说明
│
├── includes/                     # 核心类目录
│   ├── class-filter-set.php      # 过滤器集管理
│   ├── class-filter-item.php     # 单个过滤器
│   ├── class-query-processor.php # 查询处理器
│   ├── class-ajax-handler.php    # AJAX处理
│   ├── class-frontend.php        # 前端渲染
│   ├── class-widget.php          # WordPress小工具
│   ├── class-seo.php             # 基础SEO
│   ├── class-advanced-seo.php    # 高级SEO
│   ├── class-cache.php           # 缓存系统
│   └── helper-functions.php      # 辅助函数
│
├── admin/                        # 后台管理
│   ├── class-admin.php           # 主后台类
│   ├── class-filter-set-editor.php # 过滤器编辑器
│   └── class-settings.php        # 设置页面
│
├── integrations/                 # 第三方集成
│   ├── class-elementor.php       # Elementor入口
│   └── elementor/                # Elementor小部件
│       ├── class-widget-filters.php
│       ├── class-widget-results.php
│       ├── class-widget-sorting.php
│       └── class-widget-chips.php
│
├── assets/                       # 静态资源
│   ├── css/
│   │   ├── power-filter.css      # 前端样式
│   │   ├── admin.css             # 后台样式
│   │   └── elementor-editor.css  # Elementor编辑器样式
│   ├── js/
│   │   ├── power-filter.js       # 前端脚本
│   │   └── admin.js              # 后台脚本
│   ├── images/
│   │   └── spinner.gif           # 加载动画
│   └── xml/
│       └── sitemap.xsl           # 站点地图样式
│
├── templates/                    # 模板文件
│   ├── item.php                  # 通用结果项
│   ├── item-post.php             # 文章结果项
│   └── item-product.php          # 产品结果项
│
├── tests/                        # 测试文件
│   ├── test-power-filter.php     # 单元测试
│   └── bootstrap.php             # 测试引导
│
└── docs/                         # 文档
    ├── FEATURE_SPECIFICATION.md  # 功能说明书
    └── TECHNICAL_DOCUMENTATION.md # 技术文档
```

---

## 3. 核心类参考

### 3.1 Power_Filter (主类)

**文件**: `power-filter.php`

**职责**: 插件初始化、依赖加载、钩子注册

**属性**:
```php
public $filter_sets;      // PF_Filter_Set_Manager 实例
public $query_processor;  // PF_Query_Processor 实例
public $ajax;            // PF_Ajax_Handler 实例
public $frontend;        // PF_Frontend 实例
public $admin;           // PF_Admin 实例 (仅后台)
public $seo;             // PF_SEO 实例
```

**方法**:
```php
public static function get_instance()  // 获取单例
private function __construct()         // 私有构造
private function load_dependencies()   // 加载依赖
private function init_hooks()          // 初始化钩子
public function init()                 // 初始化
public function enqueue_scripts()      // 加载前端资源
```

**使用示例**:
```php
// 获取插件实例
$plugin = power_filter();

// 访问组件
$filter_set = $plugin->filter_sets->get($set_id);
```

### 3.2 PF_Filter_Set_Manager

**文件**: `includes/class-filter-set.php`

**职责**: 管理过滤器集的CRUD操作

**方法**:
```php
public function get($set_id)                    // 获取过滤器集
public function get_all()                       // 获取所有过滤器集
public function get_post_types()                // 获取可用文章类型
public function get_taxonomies($post_type)      // 获取分类法
public function get_filter_types()              // 获取过滤器类型
public function get_view_types()                // 获取视图类型
public function duplicate($set_id)              // 复制过滤器集
public function export($set_id)                 // 导出为JSON
public function import($data)                   // 从JSON导入
```

**返回数据结构**:
```php
[
    'id' => 123,
    'title' => '产品过滤器',
    'post_type' => 'product',
    'filters' => [
        [
            'id' => 'pf_abc123',
            'type' => 'taxonomy',
            'source' => 'product_cat',
            'label' => '产品分类',
            'view_type' => 'checkbox',
            'show_count' => true,
            'hierarchical' => true,
            'hide_empty' => true,
        ]
    ],
    'settings' => [
        'layout' => 'vertical',
        'submission_mode' => 'auto',
        'ajax_enabled' => true,
        'show_count' => true,
        'show_chips' => true,
        'show_search' => false,
        'show_sorting' => true,
        'mobile_mode' => 'popup',
        'url_mode' => 'query',
    ],
    'display_settings' => [
        'results_selector' => '.products',
        'pagination_selector' => '.pagination',
        'result_count_selector' => '.result-count',
    ],
]
```

### 3.3 PF_Filter_Item

**文件**: `includes/class-filter-item.php`

**职责**: 单个过滤器的配置和渲染

**属性**:
```php
public $id;              // 过滤器ID
public $type;            // 类型: taxonomy, meta, date, author, search
public $source;          // 来源: 分类法名/元数据键
public $label;           // 显示标签
public $view_type;       // 视图类型
public $options;         // 自定义选项
public $hierarchical;    // 是否分层
public $show_count;      // 显示计数
public $hide_empty;      // 隐藏空项
public $min_value;       // 最小值(范围)
public $max_value;       // 最大值(范围)
public $step;            // 步进值
```

**方法**:
```php
public function __construct($args = [])        // 构造函数
public function get_active_values()            // 获取当前选中值
public function get_param_name()               // 获取URL参数名
public function get_options()                  // 获取可用选项
public function get_query_args($values)        // 生成查询参数
public function render()                       // 渲染HTML
```

**支持的视图类型**:
```php
'checkbox'       => render_checkboxes()
'radio'          => render_radios()
'select'         => render_select()
'multi_select'   => render_multi_select()
'label'          => render_labels()
'color'          => render_colors()
'image'          => render_images()
'range_slider'   => render_range_slider()
'range_input'    => render_range_input()
'date_range'     => render_date_range()
'rating'         => render_rating()
```

### 3.4 PF_Query_Processor

**文件**: `includes/class-query-processor.php`

**职责**: 处理过滤查询

**方法**:
```php
public function process_main_query($query)           // 处理主查询
public function get_filtered_posts($set_id, $args)   // 获取过滤结果
public function get_active_filters()                 // 获取活跃过滤器
public function has_active_filters()                 // 检查是否有活跃过滤器
public function get_filter_counts($filter, $set_id)  // 获取过滤器计数
public function get_price_range($post_type)          // 获取价格范围
public function get_meta_range($meta_key, $type)     // 获取元数据范围
```

**示例用法**:
```php
$processor = power_filter()->query_processor;

// 检查是否有活跃过滤器
if ($processor->has_active_filters()) {
    $active = $processor->get_active_filters();
}

// 获取过滤后的文章
$posts = $processor->get_filtered_posts($set_id, [
    'posts_per_page' => 12,
    'paged' => 1,
]);
```

### 3.5 PF_Ajax_Handler

**文件**: `includes/class-ajax-handler.php`

**职责**: 处理AJAX请求

**注册的AJAX动作**:
```php
wp_ajax_pf_filter          => handle_filter_request()
wp_ajax_nopriv_pf_filter   => handle_filter_request()
wp_ajax_pf_get_filter_options => get_filter_options()
wp_ajax_nopriv_pf_get_filter_options => get_filter_options()
wp_ajax_pf_load_more       => handle_load_more()
wp_ajax_nopriv_pf_load_more => handle_load_more()
```

**请求参数**:
```php
$_POST['set_id']    // 过滤器集ID
$_POST['page']      // 页码
$_POST['filters']   // 过滤器参数数组
$_POST['orderby']   // 排序字段
$_POST['order']     // 排序方向
$_POST['nonce']     // 安全令牌
```

**响应格式**:
```json
{
  "success": true,
  "data": {
    "html": "<div>...</div>",
    "pagination": "<div>...</div>",
    "result_count": "Showing 1-12 of 156 results",
    "found_posts": 156,
    "max_num_pages": 13
  }
}
```

### 3.6 PF_Cache

**文件**: `includes/class-cache.php`

**职责**: 缓存管理

**常量**:
```php
const GROUP_FILTERS = 'pf_filters';   // 过滤器配置缓存组
const GROUP_COUNTS = 'pf_counts';     // 计数缓存组
const GROUP_RESULTS = 'pf_results';   // 结果缓存组
const GROUP_OPTIONS = 'pf_options';   // 选项缓存组
```

**方法**:
```php
public function get($key, $group)              // 获取缓存
public function set($key, $value, $group, $ttl) // 设置缓存
public function delete($key, $group)           // 删除缓存
public function clear_group($group)            // 清除组缓存
public function clear_all()                    // 清除所有缓存
public function get_stats()                    // 获取统计
public function warmup($set_id)                // 预热缓存
```

**使用示例**:
```php
$cache = PF_Cache::get_instance();

// 获取缓存
$data = $cache->get('set_123', PF_Cache::GROUP_FILTERS);

// 设置缓存 (1小时)
$cache->set('set_123', $data, PF_Cache::GROUP_FILTERS, HOUR_IN_SECONDS);

// 清除结果缓存
$cache->clear_group(PF_Cache::GROUP_RESULTS);
```

### 3.7 PF_Advanced_SEO

**文件**: `includes/class-advanced-seo.php`

**职责**: 高级SEO功能

**方法**:
```php
public function add_schema_markup()      // 添加Schema.org
public function add_open_graph_tags()    // 添加OG标签
public function add_twitter_card_tags()  // 添加Twitter卡片
public function add_hreflang_tags()      // 添加多语言标签
public function modify_robots($robots)   // 修改robots
```

---

## 4. 数据库结构

### 4.1 自定义文章类型

**pf_filter_set**: 存储过滤器集

```
┌─────────────────┬─────────────────┐
│ 字段            │ 描述            │
├─────────────────┼─────────────────┤
│ ID              │ 文章ID          │
│ post_title      │ 过滤器集标题    │
│ post_status     │ 状态            │
│ post_author     │ 作者            │
│ post_date       │ 创建日期        │
└─────────────────┴─────────────────┘
```

### 4.2 Post Meta

| meta_key | 类型 | 描述 |
|----------|------|------|
| `post_type` | string | 目标文章类型 |
| `filters` | serialized array | 过滤器配置 |
| `layout` | string | 布局模式 |
| `submission_mode` | string | 提交模式 |
| `ajax_enabled` | string (1/0) | AJAX开关 |
| `show_count` | string (1/0) | 显示计数 |
| `show_chips` | string (1/0) | 显示标签 |
| `show_search` | string (1/0) | 显示搜索 |
| `show_sorting` | string (1/0) | 显示排序 |
| `mobile_mode` | string | 移动端模式 |
| `url_mode` | string | URL模式 |
| `results_selector` | string | 结果选择器 |
| `pagination_selector` | string | 分页选择器 |

### 4.3 Options

| option_name | 描述 |
|-------------|------|
| `power_filter_settings` | 全局设置 |
| `power_filter_options` | 其他选项 |
| `_transient_pf_*` | 临时缓存数据 |

---

## 5. API参考

### 5.1 辅助函数

**includes/helper-functions.php**

```php
// 获取过滤器集
function pf_get_filter_set($set_id): array|null

// 获取所有过滤器集
function pf_get_filter_sets(): array

// 渲染过滤器
function pf_render_filters($set_id, $args = []): string

// 渲染结果容器
function pf_render_results($set_id): string

// 渲染排序
function pf_render_sorting($set_id): string

// 渲染活跃标签
function pf_render_chips($set_id): string

// 检查是否有活跃过滤器
function pf_has_active_filters(): bool

// 获取活跃过滤器
function pf_get_active_filters(): array

// 获取价格范围 (WooCommerce)
function pf_get_price_range($post_type = 'product'): array|null

// 获取元数据范围
function pf_get_meta_range($meta_key, $post_type = 'post'): array

// 清理过滤器值
function pf_sanitize_filter_value($value, $type = 'text'): mixed

// 生成唯一ID
function pf_generate_unique_id($prefix = 'pf_'): string

// 检查WooCommerce是否激活
function pf_is_woocommerce_active(): bool

// 获取插件选项
function pf_get_option($key, $default = ''): mixed

// 更新插件选项
function pf_update_option($key, $value): bool
```

### 5.2 短代码

**[power_filter]**

| 参数 | 类型 | 默认值 | 描述 |
|------|------|--------|------|
| set_id | int | 0 | 过滤器集ID |
| layout | string | vertical | 布局模式 |

**[power_filter_results]**

| 参数 | 类型 | 默认值 | 描述 |
|------|------|--------|------|
| set_id | int | 0 | 过滤器集ID |

**[power_filter_sorting]**

| 参数 | 类型 | 默认值 | 描述 |
|------|------|--------|------|
| set_id | int | 0 | 过滤器集ID |

**[power_filter_chips]**

| 参数 | 类型 | 默认值 | 描述 |
|------|------|--------|------|
| set_id | int | 0 | 过滤器集ID |

### 5.3 REST API

**暂无REST API端点** (可在后续版本添加)

---

## 6. Hooks参考

### 6.1 Actions

**过滤器执行**:
```php
// 过滤前触发
do_action('pf_before_filter', $set_id, $filters);

// 过滤后触发
do_action('pf_after_filter', $set_id, $query);

// 过滤器集保存后
do_action('pf_filter_set_saved', $set_id, $data);

// 过滤器集删除后
do_action('pf_filter_set_deleted', $set_id);
```

**缓存相关**:
```php
// 缓存清除后
do_action('pf_cache_cleared', $group);

// 缓存预热后
do_action('pf_cache_warmed', $set_id);
```

**SEO相关**:
```php
// Schema生成前
do_action('pf_before_schema', $data);

// Meta标签输出后
do_action('pf_after_meta_tags', $type);
```

### 6.2 Filters

**过滤器类型**:
```php
// 修改可用过滤器类型
add_filter('pf_filter_types', function($types) {
    $types['custom_type'] = __('Custom Type', 'power-filter');
    return $types;
});
```

**视图类型**:
```php
// 修改可用视图类型
add_filter('pf_view_types', function($types) {
    $types['custom_view'] = __('Custom View', 'power-filter');
    return $types;
});
```

**查询参数**:
```php
// 修改查询参数
add_filter('pf_query_args', function($args, $set_id) {
    // 添加自定义条件
    $args['meta_query'][] = [
        'key' => 'custom_field',
        'value' => 'specific_value',
    ];
    return $args;
}, 10, 2);
```

**结果HTML**:
```php
// 修改结果HTML
add_filter('pf_results_html', function($html, $set_id, $query) {
    // 自定义处理
    return $html;
}, 10, 3);
```

**SEO标题**:
```php
// 修改SEO标题
add_filter('pf_seo_title', function($title, $data) {
    return $title . ' | Custom Suffix';
}, 10, 2);
```

**计数**:
```php
// 修改过滤器计数
add_filter('pf_filter_counts', function($counts, $filter, $set_id) {
    // 自定义计数逻辑
    return $counts;
}, 10, 3);
```

**AJAX响应**:
```php
// 修改AJAX响应数据
add_filter('pf_ajax_response', function($response, $set_id) {
    $response['data']['custom_field'] = 'custom_value';
    return $response;
}, 10, 2);
```

**缓存TTL**:
```php
// 修改缓存时间
add_filter('pf_cache_ttl', function($ttl, $group) {
    if ($group === 'pf_counts') {
        return 10 * MINUTE_IN_SECONDS;
    }
    return $ttl;
}, 10, 2);
```

### 6.3 完整示例

**添加自定义过滤器类型**:
```php
// 注册新过滤器类型
add_filter('pf_filter_types', function($types) {
    $types['location'] = __('Location (Geographic)', 'power-filter');
    return $types;
});

// 处理查询参数
add_filter('pf_query_args', function($args, $filter) {
    if ($filter->type === 'location') {
        // 自定义地理位置查询
        $args['meta_query'][] = [
            'key' => 'latitude',
            'value' => [$min_lat, $max_lat],
            'type' => 'DECIMAL(10,6)',
            'compare' => 'BETWEEN',
        ];
    }
    return $args;
}, 10, 2);
```

---

## 7. 前端JavaScript

### 7.1 全局对象

**powerFilter**:
```javascript
{
    ajaxUrl: string,      // AJAX URL
    nonce: string,        // 安全令牌
    spinner: string,      // 加载动画URL
    needsSlider: boolean, // 是否需要滑块
    i18n: {
        noResults: string,
        loading: string,
        clearAll: string,
        apply: string
    }
}
```

### 7.2 PowerFilter对象

**assets/js/power-filter.js**

**方法**:
```javascript
// 初始化
PowerFilter.init()

// 绑定事件
PowerFilter.bindEvents()

// 初始化范围滑块
PowerFilter.initRangeSliders()

// 初始化移动端
PowerFilter.initMobileFilters()

// 提交过滤器 (AJAX)
PowerFilter.submitFilters(setId)

// 加载指定页
PowerFilter.loadPage(setId, page)

// 清除所有过滤器
PowerFilter.clearFilters(setId)

// 更新活跃标签
PowerFilter.updateChips(setId, filters)

// 更新浏览器URL
PowerFilter.updateURL(filters)

// 打开移动端弹窗
PowerFilter.openMobilePopup()

// 关闭移动端弹窗
PowerFilter.closeMobilePopup()

// 获取提交模式
PowerFilter.getSubmissionMode(setId)
```

### 7.3 事件

**自定义事件**:
```javascript
// 过滤更新后触发
$(document).on('pf_filter_updated', function(e, setId, data) {
    console.log('Filter updated:', setId, data);
});

// 过滤器加载后触发
$(document).on('pf_filters_loaded', function(e, setId) {
    console.log('Filters loaded:', setId);
});

// 移动端弹窗打开
$(document).on('pf_mobile_popup_opened', function(e) {
    console.log('Mobile popup opened');
});
```

### 7.4 使用示例

**手动触发过滤**:
```javascript
// 获取PowerFilter实例
var pf = window.PowerFilter;

// 提交特定过滤器集
pf.submitFilters(123);

// 清除过滤器
pf.clearFilters(123);

// 加载第2页
pf.loadPage(123, 2);
```

**监听过滤完成**:
```javascript
$(document).on('pf_filter_updated', function(e, setId, data) {
    // data包含: html, pagination, result_count, found_posts, max_num_pages
    console.log('Found posts:', data.found_posts);
});
```

---

## 8. 缓存系统

### 8.1 缓存层级

```
┌─────────────────────────────────────────────┐
│              缓存层级架构                    │
├─────────────────────────────────────────────┤
│                                             │
│  ┌─────────────────────────────────────┐   │
│  │        Object Cache (内存)          │   │
│  │    - 最快访问                       │   │
│  │    - 请求级别                       │   │
│  │    - 需要持久化缓存插件              │   │
│  └─────────────────────────────────────┘   │
│                    ↑↓                       │
│  ┌─────────────────────────────────────┐   │
│  │       Transient (数据库)            │   │
│  │    - 持久化存储                     │   │
│  │    - TTL支持                        │   │
│  │    - 自动过期清理                   │   │
│  └─────────────────────────────────────┘   │
│                                             │
└─────────────────────────────────────────────┘
```

### 8.2 缓存键命名

```php
// 过滤器集
pf_filters_set_{id}

// 过滤器计数
pf_counts_{set_id}_{hash}

// 查询结果
pf_results_{query_hash}
```

### 8.3 缓存失效触发器

| 触发器 | 清除的缓存组 |
|--------|-------------|
| 文章保存/删除 | GROUP_COUNTS, GROUP_RESULTS |
| 分类法变更 | GROUP_COUNTS |
| 过滤器集更新 | 所有组 |
| 库存变化 (WooCommerce) | GROUP_COUNTS, GROUP_RESULTS |
| 手动清除 | 指定组或全部 |

### 8.4 性能优化建议

```php
// 1. 使用对象缓存插件 (Redis/Memcached)
// 2. 设置合理的TTL
$cache->set($key, $value, $group, HOUR_IN_SECONDS);

// 3. 批量预热缓存
foreach ($set_ids as $id) {
    $cache->warmup($id);
}

// 4. 监控缓存统计
$stats = $cache->get_stats();
error_log("Cache transients: " . $stats['transients']);
```

---

## 9. 安全性

### 9.1 输入验证

```php
// 所有用户输入都经过验证和清理
$set_id = absint($_POST['set_id']);
$orderby = sanitize_key($_POST['orderby']);
$order = sanitize_key($_POST['order']);

// 验证排序方向
if (!in_array($order, ['ASC', 'DESC'], true)) {
    $order = 'DESC';
}

// 数组深度验证
if (is_array($filters)) {
    $filters = array_map('sanitize_text_field', $filters);
}
```

### 9.2 Nonce验证

```php
// AJAX请求验证
public function handle_filter_request() {
    if (!check_ajax_referer('power_filter_nonce', 'nonce', false)) {
        wp_send_json_error([
            'message' => __('Security verification failed', 'power-filter')
        ], 403);
    }
    // ...
}

// 后台操作验证
if (!wp_verify_nonce($_GET['_wpnonce'], 'pf_duplicate_' . $post_id)) {
    wp_die(__('Security check failed', 'power-filter'));
}
```

### 9.3 权限检查

```php
// 检查用户权限
if (!current_user_can('edit_post', $post_id)) {
    wp_die(__('You do not have permission', 'power-filter'));
}

// 导入操作需要管理权限
if (isset($_POST['pf_import']) && current_user_can('manage_options')) {
    // ...
}
```

### 9.4 SQL注入防护

```php
// 使用$wpdb->prepare()
$min_price = $wpdb->get_var($wpdb->prepare(
    "SELECT MIN(CAST(meta_value AS UNSIGNED))
    FROM {$wpdb->postmeta}
    WHERE meta_key = %s
    AND meta_value != ''",
    '_price'
));
```

### 9.5 XSS防护

```php
// 所有输出都经过转义
echo esc_html($title);
echo esc_attr($value);
echo esc_url($url);

// HTML内容使用wp_kses
echo wp_kses($html, [
    'div' => ['class' => []],
    'span' => ['class' => []],
]);
```

---

## 10. 测试指南

### 10.1 环境要求

```bash
# PHP版本
PHP >= 7.4

# WordPress版本
WordPress >= 5.8

# PHPUnit版本
PHPUnit >= 9.0
```

### 10.2 安装测试环境

```bash
# 1. 安装Composer依赖
cd power-filter
composer install

# 2. 配置WordPress测试库
# 参考https://make.wordpress.org/core/handbook/testing/automated-testing/phpunit/
```

### 10.3 运行测试

```bash
# 运行所有测试
composer test
# 或
vendor/bin/phpunit

# 运行单个测试文件
vendor/bin/phpunit tests/test-power-filter.php

# 运行特定测试方法
vendor/bin/phpunit --filter test_get_filter_set
```

### 10.4 测试用例清单

**tests/test-power-filter.php**:

| 测试方法 | 描述 |
|----------|------|
| `test_get_filter_set` | 测试获取过滤器集 |
| `test_get_filter_set_not_found` | 测试不存在的过滤器集 |
| `test_filter_item_render` | 测试过滤器渲染 |
| `test_filter_item_select` | 测试下拉视图 |
| `test_filter_item_labels` | 测试标签视图 |
| `test_query_processor` | 测试查询处理器 |
| `test_cache` | 测试缓存读写 |
| `test_cache_stats` | 测试缓存统计 |
| `test_cache_clear_group` | 测试缓存清除 |
| `test_ajax_nonce_verification` | 测试AJAX安全验证 |
| `test_helper_functions` | 测试辅助函数 |
| `test_seo_title` | 测试SEO标题生成 |
| `test_filter_active_values` | 测试活跃值获取 |
| `test_filter_query_args` | 测试查询参数生成 |
| `test_filter_set_duplicate` | 测试过滤器集复制 |
| `test_filter_set_export_import` | 测试导入导出 |

### 10.5 代码覆盖率

```bash
# 生成覆盖率报告
vendor/bin/phpunit --coverage-html coverage/

# 查看报告
open coverage/index.html
```

---

## 11. 代码规范

### 11.1 WordPress编码标准

本项目遵循WordPress PHP编码标准。

```bash
# 检查代码风格
composer lint

# 自动修复
composer lint-fix
```

### 11.2 命名约定

| 类型 | 约定 | 示例 |
|------|------|------|
| 类名 | PascalCase + PF_前缀 | `PF_Filter_Item` |
| 方法名 | snake_case | `get_active_values()` |
| 函数名 | snake_case + pf_前缀 | `pf_get_filter_set()` |
| 变量名 | snake_case | `$filter_set` |
| 常量 | UPPER_SNAKE | `POWER_FILTER_VERSION` |
| 钩子 | pf_前缀 | `pf_before_filter` |

### 11.3 文件组织

```php
<?php
/**
 * 文件描述
 * 
 * 详细说明
 */

// 防止直接访问
if (!defined('ABSPATH')) {
    exit;
}

/**
 * 类描述
 */
class PF_Class_Name {
    
    /**
     * 属性描述
     * 
     * @var string
     */
    private $property;
    
    /**
     * 方法描述
     * 
     * @param int $id 参数描述
     * @return array 返回值描述
     */
    public function method_name($id) {
        // 实现
    }
}
```

### 11.4 注释标准

```php
/**
 * 获取过滤器集
 * 
 * 根据ID获取过滤器集的完整配置数据。
 * 数据从缓存或数据库中加载。
 * 
 * @since 1.0.0
 * @access public
 * 
 * @param int $set_id 过滤器集ID
 * @return array|null 过滤器集数据，不存在则返回null
 */
public function get($set_id) {
    // ...
}
```

---

## 12. 扩展开发

### 12.1 创建自定义过滤器类型

**步骤1**: 注册过滤器类型

```php
add_filter('pf_filter_types', function($types) {
    $types['my_custom'] = __('My Custom Filter', 'my-plugin');
    return $types;
});
```

**步骤2**: 添加配置选项

```php
add_action('pf_filter_config_fields', function($filter, $index) {
    if ($filter['type'] === 'my_custom') {
        ?>
        <tr>
            <th><?php _e('Custom Option', 'my-plugin'); ?></th>
            <td>
                <input type="text" name="pf_filters[<?php echo $index; ?>][custom_option]" 
                       value="<?php echo esc_attr($filter['custom_option'] ?? ''); ?>">
            </td>
        </tr>
        <?php
    }
});
```

**步骤3**: 处理查询

```php
add_filter('pf_query_args', function($args, $filter, $values) {
    if ($filter->type === 'my_custom') {
        $args['meta_query'][] = [
            'key' => $filter->source,
            'value' => $values,
            'compare' => '=',
        ];
    }
    return $args;
}, 10, 3);
```

**步骤4**: 添加视图渲染

```php
add_filter('pf_filter_view_method', function($method, $view_type, $filter) {
    if ($filter->type === 'my_custom') {
        return 'render_my_custom_view';
    }
    return $method;
}, 10, 3);
```

### 12.2 创建自定义视图类型

```php
// 注册视图类型
add_filter('pf_view_types', function($types) {
    $types['my_view'] = __('My Custom View', 'my-plugin');
    return $types;
});

// 渲染方法
add_action('pf_render_view_my_view', function($filter) {
    $options = $filter->get_options();
    $active = $filter->get_active_values();
    
    echo '<div class="pf-my-custom-view">';
    foreach ($options as $option) {
        $is_active = in_array($option['value'], $active);
        printf(
            '<button class="%s" data-value="%s">%s</button>',
            $is_active ? 'active' : '',
            esc_attr($option['value']),
            esc_html($option['label'])
        );
    }
    echo '</div>';
});
```

### 12.3 集成第三方页面构建器

**Divi模块示例**:

```php
class PF_Divi_Module extends ET_Builder_Module {
    public $slug = 'pf_filters';
    public $vb_support = 'on';
    
    public function init() {
        $this->name = __('Power Filter', 'power-filter');
    }
    
    public function get_fields() {
        return [
            'set_id' => [
                'label' => __('Filter Set', 'power-filter'),
                'type' => 'select',
                'options' => $this->get_filter_sets(),
            ],
        ];
    }
    
    public function render($attrs, $content, $render_slug) {
        return pf_render_filters($attrs['set_id']);
    }
}

new PF_Divi_Module();
```

### 12.4 添加REST API端点

```php
add_action('rest_api_init', function() {
    register_rest_route('power-filter/v1', '/filter', [
        'methods' => 'POST',
        'callback' => 'pf_rest_filter_handler',
        'permission_callback' => '__return_true',
        'args' => [
            'set_id' => [
                'required' => true,
                'validate_callback' => function($param) {
                    return is_numeric($param);
                },
            ],
        ],
    ]);
});

function pf_rest_filter_handler($request) {
    $set_id = $request->get_param('set_id');
    // 处理逻辑...
    return new WP_REST_Response($data, 200);
}
```

---

## 附录

### A. 调试指南

**启用调试模式**:
```php
// wp-config.php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);

// 插件调试
add_filter('pf_debug_mode', '__return_true');
```

**日志记录**:
```php
// 使用辅助函数
pf_debug_log('Filter processed', ['set_id' => 123, 'count' => 45]);

// 直接使用WordPress函数
error_log('[Power Filter] ' . $message);
```

### B. 常见问题排查

| 问题 | 可能原因 | 解决方案 |
|------|----------|----------|
| AJAX返回403 | Nonce验证失败 | 检查nonce生成和验证 |
| 过滤器不显示 | 文章类型不匹配 | 检查post_type设置 |
| 计数不准确 | 缓存过期 | 清除缓存组 pf_counts |
| SEO标题不更新 | 第三方SEO冲突 | 检查过滤器优先级 |
| 加载缓慢 | 缓存未启用 | 启用缓存系统 |

### C. 性能检查清单

- [ ] 启用对象缓存
- [ ] 设置合理TTL
- [ ] 使用批量计数查询
- [ ] 压缩CSS/JS
- [ ] 图片懒加载
- [ ] 减少过滤器数量
- [ ] 使用CDN

---

**文档版本**: 1.0  
**最后更新**: 2026-03-31  
**维护者**: Power Filter Team  
**反馈**: https://github.com/0000wei/power-filter/issues
