# 旧积分余额截止展示规则

北京时间2027-01-01 00:00:00起，`flm`、`eflm`、`rgp`的当前余额显示0。截止判断为Unix秒1798732800，不依赖服务器默认时区。2026-12-31 23:59:59仍显示原值。

实现位于`Sources/LegacyPointsDisplay.php`，仅处理输出值。数据库资产、历史流水和导出原值不修改，不执行清零SQL。`sflm`、Merit、RLP/RSP、卡牌不在本次范围。

覆盖位置：

- `Sources/Profile.php`：个人资料的flm/eflm。
- `Sources/Display.php`：帖子作者的flm当前余额。
- `Sources/Send.php`：打赏页的flm_amount；sflm_amount保留。
- `Sources/ExchangeCenter.php`：旧兑换页当前flm余额。
- `Sources/Point.php`：旧转移页当前flm余额，即使目前菜单入口被注释也覆盖。
- `Themes/default/Profile.template.php`、`Display.template.php`、`Send.template.php`：最终渲染时再次判断截止，覆盖已有上下文中的原余额。两个帖子余额位置均处理。

本地论坛代码未发现直接展示rgp余额的位置，公共函数支持rgp；后续新增余额展示也应调用该函数。历史打赏明细、兑换申请、转移记录、导出和sflm管理统计保持原值。余额展示为0不等于修改内部原始余额或自动关闭所有旧转账业务。

## 验证

```bash
php tests/legacy_points_display.php
php tests/legacy_points_display.php profile
```

测试在最后有效秒、截止瞬间和截止次日验证余额处理、只读数据组装、真实SMF模板渲染及原数据保留，并注入旧上下文验证模板能屏蔽缓存余额。两种模板按SMF实际流程分进程加载，测试不连接数据库。

## 部署

需要同时部署新增公共函数与所有调用文件，并重新加载适用的PHP/OPcache。配套IM修改须部署到IM项目。若生产环境使用其他主题或额外插件，需检查其余额输出；当前仓库仅有default主题。App/浏览器已有页面需刷新；如启用CDN或整页缓存，应同步刷新缓存，单靠后端代码不能修改已发送的页面。本地测试不代替生产环境联调。
