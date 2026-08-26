# Sakurairo 自定义维护记录

## 首页右侧栏

首页文章列表右侧增加个人资料、公告、标签云和网站资讯卡片，仅在启用设置且 `is_home()` 时输出。

### 文件

- `inc/blog-custom/bootstrap.php`：模块入口、资源加载、资料与链接数据。
- `inc/blog-custom/settings.php`：集中注册“首页右侧栏”主题设置。
- `inc/blog-custom/stats.php`：内容计数、标签、运行时间、字数、浏览量及缓存失效。
- `inc/blog-custom/home-sidebar.php`：四张卡片的渲染模板。
- `inc/blog-custom/assets/home-sidebar.css`：双栏与卡片的亮色、深色和响应式样式。
- `functions.php`：加载 `inc/blog-custom/bootstrap.php`。
- `index.php`：文章列表和分页后调用 `sakurairo_bc_home_sidebar` Hook。

### 设置与缓存

设置项使用 `sakurairo_bc_` 前缀：`enabled`、`profile_background`、`avatar_source`、`profile_intro`、`primary_button_text`、`primary_button_url`、`announcement`、`start_date`、`sticky`、`tag_limit`。

统计缓存键为 `sakurairo_bc_home_stats_v1`，保存文章、删除、移入或移出回收站以及保存主题选项时失效。文章、分类、标签计数分别链接到 `/timeline/`、`/categories/`、`/tag/`。

### 上游合并检查

- 检查 `functions.php` 顶部的模块加载入口是否仍在。
- 检查 `index.php` 的首页文章列表结构，确保 Hook 仍位于分页之后、`#primary` 结束之前。
- 若上游调整首页宽度、文章卡片或移动端断点，同步复核 `home-sidebar.css`。

## 文章时间轴模板

模板名称为“文章时间轴模板”，入口是 `user/page-timeline.php`，与 `user/page-archive.php` 相互独立。

### 文件

- `user/page-timeline.php`：WordPress 页面模板声明及模块调用入口。
- `inc/blog-custom/timeline/query.php`：样式加载、封面回退、分页参数、文章查询和缩略图回退。
- `inc/blog-custom/timeline/render.php`：年份分组、文章项目、空状态和分页渲染。
- `inc/blog-custom/timeline/style.css`：时间轴卡片、深色模式和响应式样式。
- `inc/blog-custom/timeline/placeholder.svg`：主题封面配置不可用时的本地兜底图。

### 查询、分页与图片

时间轴使用独立 `WP_Query`，只查询当前分页的已发布普通文章，按发布日期倒序排列。每页数量读取 WordPress 的 `posts_per_page`，页码同时兼容 `paged` 和静态页面的 `page` 查询变量，分页由 `paginate_links()` 生成，结束后调用 `wp_reset_postdata()`。

缩略图优先使用文章特色图片。缺失时，每次请求只计算一次 Sakurairo 的 `DEFAULT_FEATURE_IMAGE()` 并在缺图文章间复用；主题没有可用回退地址时使用本地 `placeholder.svg`。页面封面同样优先使用特色图片，缺失时通过时间轴模块限定的 WordPress 图片过滤器复用主题随机封面或本地兜底图。

### 上游文件与合并检查

时间轴功能没有修改 Sakurairo 上游 PHP 模板或 `functions.php`；业务入口全部来自新增页面模板。

- 合并上游后确认 WordPress 仍会扫描 `user/` 目录中的页面模板。
- 若上游修改 `header.php` 中 `the_headPattern()` 的调用方式，复核无特色图片页面的封面过滤器。
- 若上游更改深色模式类名、主题变量或 `860px` 断点，复核 `style.css`。
- 保持时间轴页面不调用首页的 `sakurairo_bc_home_sidebar` Hook。
