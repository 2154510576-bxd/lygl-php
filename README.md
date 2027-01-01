# 旅游信息管理系统（lygl01）

基于 **ThinkPHP 3.2.3 + MySQL 5.6 + Bootstrap** 的前后台一体化旅游信息管理系统，包含面向游客的前台展示与带权限分级的后台管理。

## 功能特性

| 模块 | 说明 |
|---|---|
| 前台首页 | 热门景点推荐、攻略推荐、城市列表、关键字搜索 |
| 景点浏览 | 景点列表、分类筛选、详情与封面图（基于 `message` 表） |
| 旅游攻略 | 攻略列表、按热门/点赞/最新排序、详情与点赞（基于 `guide` 表） |
| 城市浏览 | 城市列表与城市详情（关联景点与攻略） |
| 用户反馈 | 提交反馈、查看反馈列表、管理员回复 |
| 后台鉴权 | 验证码 + Session 鉴权 + IP 白名单，`BaseController` 统一拦截 |
| 后台管理 | 用户管理（角色分级）、城市/景点/攻略 CRUD、图片上传、反馈回复 |

### 权限模型

| 角色 | role | 权限范围 |
|---|---|---|
| 超级管理员 | 1 | 全部后台功能，含用户管理与反馈管理 |
| 普通管理员 | 2 | 城市、景点、攻略管理；不可管理用户与反馈 |

## 技术栈

- **后端**：PHP >= 5.3.0、ThinkPHP 3.2.3（MVC + ORM + 模板引擎）
- **数据库**：MySQL 5.6，7 张表（`city`、`message`、`guide`、`feedback`、`feedback_reply`、`file`、`user`），附完整建表与示例数据 `lygl01.sql`
- **前端**：Bootstrap 3 + ThinkPHP 模板引擎 + jQuery
- **Web 服务器**：Apache（启用 `mod_rewrite`，URL_MODEL = 2 隐藏 `index.php`）

## 目录结构

```
lygl01/
├── index.php                       # 应用入口
├── .htaccess                       # Apache URL 重写
├── lygl01.sql                      # 数据库结构与初始数据
├── 开发文档.md                     # 完整开发文档（38KB，含模块/接口/工具函数说明）
├── Application/
│   ├── Common/                     # 公共函数与全局配置（数据库、盐值、路由）
│   ├── Home/                       # 前台：Controller / Model / View
│   ├── Admin/                      # 后台：Controller / Model / View
│   └── Runtime/                    # 运行时缓存（已加入 .gitignore）
├── Public/Static/                  # CSS / JS / 图片资源
├── Uploads/                        # 运行时上传文件目录
└── ThinkPHP/                       # ThinkPHP 3.2.3 框架核心
```

## 快速运行

环境要求：PHP >= 5.3、MySQL >= 5.6、Apache（开启 `mod_rewrite`）。可用 WampServer / phpStudy 一键搭建。

1. 将项目复制到 Web 根目录（例如 `htdocs/lygl01`）
2. 创建数据库并导入 SQL：
   ```bash
   mysql -u root -p -e "CREATE DATABASE lygl01 DEFAULT CHARSET utf8mb4;"
   mysql -u root -p lygl01 < lygl01.sql
   ```
3. 修改 `Application/Common/Conf/config.php` 中的 `DB_USER` / `DB_PWD` / `DB_HOST`
4. 确保 `Uploads/` 目录对 Web 服务可写
5. 访问：
   - 前台：`http://localhost/lygl01/`
   - 后台：`http://localhost/lygl01/index.php/Admin/User/login`

> 演示账号见 `lygl01.sql` 中的 `user` 表（密码为 MD5 + 盐值 `lygl01` 存储，仓库不含明文口令）；部署到公开环境前请务必修改默认账号密码与盐值。

## 主要实现点

- 后台统一登录拦截：`Application/Admin/Controller/BaseController.class.php`
- 验证码 + Session 鉴权 + IP 白名单：`Application/Admin/Model/UserModel.class.php`
- 公共辅助函数：导航高亮 `is_active()`、Bootstrap 分页适配 `bootstrap_page_style()`、多编码字符串截取 `msubstr()`、反馈表自动建表 `ensure_feedback_tables()`、上传路径转换 `get_file_url()`
- 详细设计、URL 接口清单与 FAQ 见 [开发文档.md](开发文档.md)

## 许可

项目基于 ThinkPHP 3.2.3 构建，框架核心遵循 Apache 2.0 许可（见 `ThinkPHP` 目录内版权声明）。
