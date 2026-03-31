# Power Filter 代码审核指南

> 版本: 1.0.0  
> 目的: 为审核人员提供快速代码审核指南

---

## 快速概览

### 项目信息
- **名称**: Power Filter
- **版本**: 1.0.0
- **代码行数**: ~9,500 行
- **PHP文件数**: 20 个
- **JS文件数**: 2 个
- **CSS文件数**: 3 个

### 功能概述
WordPress/WooCommerce 高级过滤插件，支持多种过滤器类型、AJAX实时过滤、SEO优化、Elementor集成。

---

## 审核清单

### 1. 安全性审核 ⚠️

| 检查项 | 文件位置 | 状态 |
|--------|----------|------|
| SQL注入防护 | `includes/class-query-processor.php` | ✅ 已使用 prepare() |
| XSS防护 | 所有输出位置 | ✅ 使用 esc_* 函数 |
| Nonce验证 | AJAX处理、后台操作 | ✅ 已验证 |
| 权限检查 | 后台管理操作 | ✅ 已检查 |
| 输入验证 | 用户输入处理 | ✅ 已验证 |

**重点审核文件**:
```
includes/class-ajax-handler.php    # AJAX安全
includes/class-query-processor.php # SQL安全
admin/class-admin.php              # 后台安全
```

### 2. 代码质量审核

#### 2.1 命名规范
- [ ] 类名: `PF_Class_Name` (前缀+PascalCase)
- [ ] 函数: `pf_function_name()` (前缀+snake_case)
- [ ] 变量: `$snake_case`
- [ ] 常量: `UPPER_SNAKE_CASE`

#### 2.2 文档注释
- [ ] 文件头注释完整
- [ ] 类注释完整
- [ ] 方法注释包含 @param, @return
- [ ] 复杂逻辑有内联注释

#### 2.3 代码结构
- [ ] 单一职责原则
- [ ] 无重复代码
- [ ] 合理的文件拆分
- [ ] 清晰的依赖关系

### 3. 性能审核

| 检查项 | 实现方式 | 位置 |
|--------|----------|------|
| 缓存 | Object Cache + Transient | `class-cache.php` |
| 批量查询 | 单次SQL获取所有计数 | `get_filter_counts()` |
| 懒加载 | AJAX分页 | `class-ajax-handler.php` |
| 资源优化 | 按需加载CSS/JS | `power-filter.php` |

### 4. 兼容性审核

#### WordPress版本
- 最低要求: 5.8
- PHP最低: 7.4

#### 插件兼容
- [x] WooCommerce
- [x] Elementor
- [x] Yoast SEO
- [x] Rank Math
- [x] WPML
- [x] Polylang

---

## 核心文件审核

### 优先级1: 必须审核

#### `power-filter.php` (主入口)
```php
// 审核要点:
// 1. 常量定义是否安全
// 2. 依赖加载是否完整
// 3. 钩子注册是否正确
// 4. 单例模式实现
```

#### `includes/class-ajax-handler.php` (AJAX处理)
```php
// 审核要点:
// 1. Nonce验证 (第26行)
// 2. 输入验证 (第31-39行)
// 3. SQL安全 (build query部分)
// 4. 输出转义 (render方法)
// 5. 权限检查
```

#### `includes/class-query-processor.php` (查询处理)
```php
// 审核要点:
// 1. SQL注入防护 (所有$wpdb查询)
// 2. 性能优化 (批量查询)
// 3. 缓存使用
// 4. 查询参数验证
```

### 优先级2: 建议审核

#### `includes/class-filter-item.php`
- 过滤器渲染逻辑
- 数据清理
- 层级处理

#### `admin/class-admin.php`
- 后台权限
- 数据保存验证
- 导入/导出安全

#### `includes/class-cache.php`
- 缓存键命名
- TTL设置
- 清理逻辑

### 优先级3: 可选审核

- Elementor小部件
- SEO类
- 前端JS/CSS
- 模板文件

---

## 测试验证

### 手动测试用例

#### 1. 基础功能测试
```
[ ] 创建过滤器集
[ ] 添加过滤器
[ ] 前端显示过滤器
[ ] 执行过滤操作
[ ] AJAX加载结果
[ ] 分页功能
[ ] 清除过滤器
```

#### 2. WooCommerce测试
```
[ ] 价格范围过滤
[ ] 产品分类过滤
[ ] 产品属性过滤
[ ] 库存状态过滤
[ ] 评分过滤
```

#### 3. 安全测试
```
[ ] SQL注入测试 (尝试在URL中注入SQL)
[ ] XSS测试 (尝试注入脚本)
[ ] CSRF测试 (尝试跨站请求)
[ ] 权限测试 (非管理员访问管理功能)
```

### 自动化测试

```bash
# 运行PHPUnit测试
composer test

# 预期结果: 20+ 测试全部通过
```

---

## 常见问题检查

### 1. 内存泄漏
```php
// 检查点:
// - 循环中是否正确重置WP_Query
// - wp_reset_postdata() 是否调用
// - 大数组是否及时unset
```

### 2. 性能问题
```php
// 检查点:
// - 是否使用 posts_per_page => -1
// - 是否有N+1查询
// - 缓存是否有效
```

### 3. 兼容性问题
```php
// 检查点:
// - 是否正确检测插件激活 (class_exists, function_exists)
// - 是否有硬编码的表前缀
// - 是否依赖特定PHP版本特性
```

---

## 审核报告模板

```markdown
# Power Filter 代码审核报告

审核人: [姓名]
日期: [日期]
版本: 1.0.0

## 总体评价
[ ] 通过
[ ] 有条件通过
[ ] 需要修改

## 发现的问题

### 严重问题
1. [描述] - 文件:行号
2. ...

### 中等问题
1. [描述] - 文件:行号
2. ...

### 轻微问题
1. [描述] - 文件:行号
2. ...

## 建议改进
1. ...
2. ...

## 测试结果
- 单元测试: [ ] 通过 / [ ] 失败
- 手动测试: [ ] 通过 / [ ] 失败
- 安全测试: [ ] 通过 / [ ] 失败

## 签名
审核人: ____________
日期: ____________
```

---

## 联系方式

如有审核相关问题，请联系:

- **开发团队**: [GitHub Issues](https://github.com/0000wei/power-filter/issues)
- **文档**: `docs/` 目录

---

**祝审核顺利！** 🎉
