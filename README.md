# 庄园珍宝抽奖系统 (Identity V Style Lottery System)

[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)
[![PHP: 8.2](https://img.shields.io/badge/PHP-8.2-blue.svg)](https://www.php.net/)
[![Docker: Support](https://img.shields.io/badge/Docker-Support-cyan.svg)](https://www.docker.com/)

这是一款深度模仿《第五人格》“抽珍宝”机制的独立抽奖模块，采用 **PHP + MySQL** 开发。系统专为 WordPress 环境共生设计，支持无缝接入现有 WP 用户系统及积分逻辑，具备高性能、原子性事务及完善的后台管理能力。

---

## 🛠 技术栈
- **Frontend**: Tailwind CSS + 原生 JavaScript (哥特暗黑风格设计)
- **Backend**: 原生 PHP (采用 PDO 驱动，严防 SQL 注入)
- **Database**: MySQL 8.0 (字符集 `utf8mb4`，支持完整 Emoji)
- **DevOps**: Docker + Docker Compose (一键式全栈部署)

---

## 🚀 启动指南
1.  **确保环境**: 您的机器需安装 Docker 和 Docker Desktop。
2.  **一键启动**: 在项目根目录下运行以下命令：
    ```bash
    docker compose up --build -d
    ```
3.  **服务入口**:
    - **抽奖前台**: [http://localhost:8080/public/index.php](http://localhost:8080/public/index.php)
    - **管理后台**: [http://localhost:8080/admin/index.php](http://localhost:8080/admin/index.php)
4.  **环境清理**: 如需彻底重置（包含数据），请运行 `docker compose down -v`。

---

## 🧪 测试账号与验证
| 角色 | 账号 | 密码 | 说明 |
| :--- | :--- | :--- | :--- |
| **测试用户** | `demo_user` (ID: 1) | `password123` | 预置 10,000 积分 |
| **管理员** | `admin` | `123456` | 具备完整后台管理权限 |

**自测说明**: 请查阅 [SELF_TEST.md](./SELF_TEST.md) 获取详细的 QA 验收清单。

---

## 🔌 WordPress 集成规范
本项目以“零污染、零侵入”为核心集成原则：

1.  **文件部署**: 将本项目文件夹直接上传至 WordPress 根目录。
2.  **用户对接**: 编辑 `public/index.php`，取消文件头部关于 `wp-load.php` 和 `get_current_user_id()` 的代码注释。
3.  **数据库连接**: 系统会自动复用 WordPress 的数据库链接。
4.  **表结构**: 严禁修改 `wp_users` 或 `wp_usermeta` 原表结构。只需确保积分字段存储在 `wp_usermeta` 表中且 `meta_key` 为 `points`。

---

## ✨ 核心特性

### 1. 深度复刻的抽奖算法
- **加权随机**: 严格执行后台配置的爆率（Percentage-based Weight）。
- **保底机制 (Pity System)**: 
  - 支持 **限定(橙)**、**稀珍(金)**、**珍贵(紫)** 三档独立保底。
  - 触发保底或提前中奖后，相关计数器自动精准重置。
- **并发安全**: 采用数据库事务（ACID），确保“扣分 -> 判定 -> 发奖 -> 记录”全过程原子化。

### 2. 专业化后台管理
- **奖品生命周期**: 支持设置 **上架时间** 与 **下架时间**，非活动期间系统自动隐藏奖品。
- **卡密系统**: 内置卡密库存管理，支持 CSV 格式批量导入，自动防重发放。
- **高价值中奖通知**: 抽中珍稀奖品时，后台看板将实时高亮提醒，并记录进独立的高价值日志表。

### 3. identity V 视觉美学
- **UI/UX**: 采用深色哥特艺术风，通过高斯模糊（Glassmorphism）与分级光晕动效，营造极具质感的交互体验。
- **响应式布局**: 完美适配手机、平板及 PC 端。

---

## 🐳 Docker 架构
- **Container `lottery_app`**: 基于 `php:8.2-apache`，启用 `rewrite` 模块并预装 `pdo_mysql`。
- **Container `lottery_db`**: 基于 `mysql:8.0`，启动时自动执行 `sql/init.sql` 进行结构初始化与数据填充。

---
*© 2026 庄园抽奖系统开发组. 本项目遵循 MIT 协议开源.*
