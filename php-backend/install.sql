-- ============================================================
-- 文明随手拍小程序 - MySQL 初始化脚本
-- 字符集: utf8mb4 / 引擎: InnoDB / 兼容 MySQL 5.7 与 8.0
-- 说明:
--   1. 所有 JSON 类字段统一用 TEXT 存储(便于 5.7 兼容)
--   2. 所有时间字段用 INT 存储 Unix 时间戳(0 表示空)
--   3. 执行前请先创建并 USE 自己的数据库, 例如:
--        CREATE DATABASE takephoto DEFAULT CHARSET utf8mb4;
--        USE takephoto;
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- 1. bx_admin 管理员
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `bx_admin`;
CREATE TABLE `bx_admin` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键',
  `ADMIN_NAME`       VARCHAR(50)  NOT NULL DEFAULT '' COMMENT '管理员登录名',
  `ADMIN_PASSWORD`   VARCHAR(100) NOT NULL DEFAULT '' COMMENT '登录密码(bcrypt哈希)',
  `ADMIN_DESC`       VARCHAR(100) NOT NULL DEFAULT '' COMMENT '管理员备注/称呼',
  `ADMIN_TYPE`       TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '类型 1=超级管理员 0=普通管理员',
  `ADMIN_STATUS`     TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态 1=正常 0=禁用',
  `ADMIN_LOGIN_CNT`  INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '登录次数',
  `ADMIN_LOGIN_TIME` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '最近登录时间(时间戳)',
  `ADMIN_TOKEN`      VARCHAR(100) NOT NULL DEFAULT '' COMMENT '登录令牌',
  `ADMIN_TOKEN_TIME` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '令牌过期时间(时间戳)',
  `add_time`         INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建时间(时间戳)',
  `edit_time`        INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '修改时间(时间戳)',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_name` (`ADMIN_NAME`),
  KEY `idx_status` (`ADMIN_STATUS`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='管理员表';

-- ------------------------------------------------------------
-- 2. bx_user 小程序用户
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `bx_user`;
CREATE TABLE `bx_user` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键',
  `USER_OPENID`      VARCHAR(100) NOT NULL DEFAULT '' COMMENT '微信openid(唯一)',
  `USER_NAME`        VARCHAR(50)  NOT NULL DEFAULT '' COMMENT '昵称/姓名',
  `USER_MOBILE`      VARCHAR(20)  NOT NULL DEFAULT '' COMMENT '手机号',
  `USER_STATUS`      TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '状态 0=待审核 1=正常 8=未通过 9=禁用',
  `USER_SCORE_TOTAL` INT NOT NULL DEFAULT 0 COMMENT '累计获得积分',
  `USER_SCORE_USED`  INT NOT NULL DEFAULT 0 COMMENT '已使用积分',
  `USER_FORMS`       TEXT COMMENT '注册扩展表单数据(JSON)',
  `USER_SOURCE`      VARCHAR(20)  NOT NULL DEFAULT '' COMMENT '来源标识',
  `USER_TOKEN`       VARCHAR(100) NOT NULL DEFAULT '' COMMENT '登录令牌',
  `USER_TOKEN_TIME`  INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '令牌过期时间(时间戳)',
  `PAY_TYPE`         TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '收款方式 0=未设置 1=微信 2=支付宝',
  `PAY_ACCOUNT`      VARCHAR(100) NOT NULL DEFAULT '' COMMENT '收款账号(微信号/支付宝账号)',
  `PAY_NAME`         VARCHAR(50)  NOT NULL DEFAULT '' COMMENT '收款人姓名(需与实名一致)',
  `PAY_QRCODE`       VARCHAR(255) NOT NULL DEFAULT '' COMMENT '收款二维码图片URL',
  `USER_BALANCE`     DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT '可提现余额(财务打款后扣减)',
  `add_time`         INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '注册时间(时间戳)',
  `edit_time`        INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '修改时间(时间戳)',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_openid` (`USER_OPENID`),
  KEY `idx_status` (`USER_STATUS`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='小程序用户表';

-- ------------------------------------------------------------
-- 3. bx_news 公告/资讯
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `bx_news`;
CREATE TABLE `bx_news` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键',
  `NEWS_TITLE`   VARCHAR(200) NOT NULL DEFAULT '' COMMENT '标题',
  `NEWS_DESC`    VARCHAR(255) NOT NULL DEFAULT '' COMMENT '简介',
  `NEWS_CONTENT` TEXT COMMENT '正文内容(富文本JSON数组)',
  `NEWS_PIC`     TEXT COMMENT '封面/配图(JSON数组)',
  `NEWS_TYPE`    TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '分类 1=公告通知 2=项目总结',
  `NEWS_STATUS`  TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态 1=正常 0=停用',
  `NEWS_SORT`    INT NOT NULL DEFAULT 0 COMMENT '排序(越大越靠前)',
  `add_time`     INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建时间(时间戳)',
  `edit_time`    INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '修改时间(时间戳)',
  PRIMARY KEY (`id`),
  KEY `idx_type` (`NEWS_TYPE`),
  KEY `idx_status` (`NEWS_STATUS`),
  KEY `idx_sort` (`NEWS_SORT`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='公告资讯表';

-- ------------------------------------------------------------
-- 4. bx_activity 活动/任务
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `bx_activity`;
CREATE TABLE `bx_activity` (
  `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键',
  `ACTIVITY_TITLE`    VARCHAR(200) NOT NULL DEFAULT '' COMMENT '活动/任务标题',
  `ACTIVITY_DESC`     VARCHAR(255) NOT NULL DEFAULT '' COMMENT '简介',
  `ACTIVITY_OBJ`      TEXT COMMENT '扩展对象(JSON: cover/score/person/tel/desc等)',
  `ACTIVITY_PIC`      TEXT COMMENT '封面图(JSON数组)',
  `ACTIVITY_START`    INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '开始时间(时间戳)',
  `ACTIVITY_END`      INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '结束时间(时间戳)',
  `ACTIVITY_START_DAY` CHAR(10)   NOT NULL DEFAULT '' COMMENT '开始日期(Y-M-D)用于按天检索',
  `ACTIVITY_ADD_MONTH` CHAR(7)    NOT NULL DEFAULT '' COMMENT '添加月份(Y-M)',
  `join_cnt`          INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '已报名人数',
  `join_limit`        INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '报名上限(0=不限)',
  `score_reward`      INT NOT NULL DEFAULT 0 COMMENT '完成奖励积分',
  `ACTIVITY_STATUS`   TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态 1=进行中 0=已结束/停用',
  `ACTIVITY_SORT`     INT NOT NULL DEFAULT 0 COMMENT '排序(越大越靠前)',
  `add_time`          INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建时间(时间戳)',
  `edit_time`         INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '修改时间(时间戳)',
  PRIMARY KEY (`id`),
  KEY `idx_status` (`ACTIVITY_STATUS`),
  KEY `idx_sort` (`ACTIVITY_SORT`),
  KEY `idx_day` (`ACTIVITY_START_DAY`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='活动任务表';

-- ------------------------------------------------------------
-- 5. bx_activity_join 报名/上报记录
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `bx_activity_join`;
CREATE TABLE `bx_activity_join` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键',
  `activity_id` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '关联活动id',
  `user_id`    INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '关联用户id',
  `openid`     VARCHAR(100) NOT NULL DEFAULT '' COMMENT '微信openid',
  `form_data`  TEXT COMMENT '报名表单数据(JSON)',
  `status`     TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '状态 0=待审核 1=通过 9=不通过',
  `remark`     VARCHAR(255) NOT NULL DEFAULT '' COMMENT '审核备注',
  `add_time`   INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '报名时间(时间戳)',
  `audit_time` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '审核时间(时间戳)',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_au` (`activity_id`, `user_id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_activity` (`activity_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='活动报名记录表';

-- ------------------------------------------------------------
-- 6. bx_fav 收藏
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `bx_fav`;
CREATE TABLE `bx_fav` (
  `id`        INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键',
  `user_id`   INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '用户id',
  `openid`    VARCHAR(100) NOT NULL DEFAULT '' COMMENT '微信openid',
  `fav_type`  VARCHAR(20)  NOT NULL DEFAULT '' COMMENT '收藏类型(news/activity等)',
  `fav_id`    INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '被收藏对象id',
  `add_time`  INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '收藏时间(时间戳)',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_uf` (`user_id`, `fav_type`, `fav_id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='收藏表';

-- ------------------------------------------------------------
-- 7. bx_score 积分流水
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `bx_score`;
CREATE TABLE `bx_score` (
  `id`        INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键',
  `user_id`   INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '用户id',
  `openid`    VARCHAR(100) NOT NULL DEFAULT '' COMMENT '微信openid',
  `score`     INT NOT NULL DEFAULT 0 COMMENT '变动积分(正加负减)',
  `balance`   INT NOT NULL DEFAULT 0 COMMENT '变动后余额',
  `type`      VARCHAR(20)  NOT NULL DEFAULT '' COMMENT '类型(login/activity/exchange/admin等)',
  `remark`    VARCHAR(255) NOT NULL DEFAULT '' COMMENT '说明',
  `rel_id`    INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '关联id',
  `add_time`  INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '发生时间(时间戳)',
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='积分流水表';

-- ------------------------------------------------------------
-- 8. bx_goods 商品
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `bx_goods`;
CREATE TABLE `bx_goods` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键',
  `GOODS_TITLE`  VARCHAR(200) NOT NULL DEFAULT '' COMMENT '商品名称',
  `GOODS_DESC`   VARCHAR(255) NOT NULL DEFAULT '' COMMENT '简介',
  `GOODS_CONTENT` TEXT COMMENT '详情(富文本JSON)',
  `GOODS_PIC`    TEXT COMMENT '封面图(JSON数组)',
  `score_price`  INT NOT NULL DEFAULT 0 COMMENT '兑换所需积分',
  `stock`        INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '库存',
  `sold_cnt`     INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '已兑换数量',
  `GOODS_STATUS` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态 1=上架 0=下架',
  `GOODS_SORT`   INT NOT NULL DEFAULT 0 COMMENT '排序(越大越靠前)',
  `add_time`     INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建时间(时间戳)',
  `edit_time`    INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '修改时间(时间戳)',
  PRIMARY KEY (`id`),
  KEY `idx_status` (`GOODS_STATUS`),
  KEY `idx_sort` (`GOODS_SORT`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='商品表';

-- ------------------------------------------------------------
-- 9. bx_order 兑换订单
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `bx_order`;
CREATE TABLE `bx_order` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键',
  `order_no`      VARCHAR(40)  NOT NULL DEFAULT '' COMMENT '订单号(唯一)',
  `user_id`       INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '用户id',
  `openid`        VARCHAR(100) NOT NULL DEFAULT '' COMMENT '微信openid',
  `goods_id`      INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '商品id',
  `goods_title`   VARCHAR(200) NOT NULL DEFAULT '' COMMENT '商品名称快照',
  `goods_pic`     VARCHAR(255) NOT NULL DEFAULT '' COMMENT '商品图片快照',
  `score_price`   INT NOT NULL DEFAULT 0 COMMENT '单价积分',
  `num`           INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '数量',
  `total_score`   INT NOT NULL DEFAULT 0 COMMENT '总积分',
  `contact_name`  VARCHAR(50)  NOT NULL DEFAULT '' COMMENT '联系人',
  `contact_mobile` VARCHAR(20) NOT NULL DEFAULT '' COMMENT '联系电话',
  `contact_addr`  VARCHAR(255) NOT NULL DEFAULT '' COMMENT '收货地址',
  `status`        TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '状态 0=待发货 1=已发货 9=已取消',
  `express_no`    VARCHAR(100) NOT NULL DEFAULT '' COMMENT '快递单号',
  `remark`        VARCHAR(255) NOT NULL DEFAULT '' COMMENT '备注',
  `add_time`      INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '下单时间(时间戳)',
  `edit_time`     INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '更新时间(时间戳)',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_order` (`order_no`),
  KEY `idx_user` (`user_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='兑换订单表';

-- ------------------------------------------------------------
-- 10. bx_log 后台操作日志
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `bx_log`;
CREATE TABLE `bx_log` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键',
  `admin_id`   INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '管理员id',
  `admin_name` VARCHAR(50)  NOT NULL DEFAULT '' COMMENT '管理员名',
  `action`     VARCHAR(50)  NOT NULL DEFAULT '' COMMENT '操作动作',
  `route`      VARCHAR(100) NOT NULL DEFAULT '' COMMENT '请求的路由',
  `params`     TEXT COMMENT '请求参数(JSON)',
  `ip`         VARCHAR(50)  NOT NULL DEFAULT '' COMMENT 'IP地址',
  `add_time`   INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '操作时间(时间戳)',
  PRIMARY KEY (`id`),
  KEY `idx_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='后台操作日志表';

-- ------------------------------------------------------------
-- 11. bx_setup 系统配置
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `bx_setup`;
CREATE TABLE `bx_setup` (
  `id`     INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键',
  `key`    VARCHAR(50)  NOT NULL DEFAULT '' COMMENT '配置键(唯一)',
  `value`  TEXT COMMENT '配置值',
  `remark` VARCHAR(100) NOT NULL DEFAULT '' COMMENT '说明',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_key` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系统配置表';


-- ============================================================
-- 初始化数据
-- ============================================================

-- 默认超级管理员 admin / 123456
-- 密码哈希由标准 bcrypt (cost=10) 对 '123456' 生成, PHP password_verify 可校验
INSERT INTO `bx_admin`
  (`ADMIN_NAME`, `ADMIN_PASSWORD`, `ADMIN_DESC`, `ADMIN_TYPE`, `ADMIN_STATUS`, `add_time`, `edit_time`)
VALUES
  ('admin', '$2a$10$R25pd8YA/1DNC6kmCk1fBO4QmzVdpUIenHpj2tlpm1SjUKFGYaYhK', '超级管理员', 1, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

-- 演示公告 1 条
INSERT INTO `bx_news`
  (`NEWS_TITLE`, `NEWS_DESC`, `NEWS_CONTENT`, `NEWS_PIC`, `NEWS_TYPE`, `NEWS_STATUS`, `NEWS_SORT`, `add_time`, `edit_time`)
VALUES
  ('欢迎使用文明随手拍', '平台使用须知与公告示例',
   '[{"type":"text","val":"欢迎使用本平台，发现不文明现象请随手拍上报，审核通过可获得积分奖励。"}]',
   '[]', 1, 1, 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

-- 演示活动/任务 1 条
INSERT INTO `bx_activity`
  (`ACTIVITY_TITLE`, `ACTIVITY_DESC`, `ACTIVITY_OBJ`, `ACTIVITY_PIC`,
   `ACTIVITY_START`, `ACTIVITY_END`, `ACTIVITY_START_DAY`, `ACTIVITY_ADD_MONTH`,
   `join_cnt`, `join_limit`, `score_reward`, `ACTIVITY_STATUS`, `ACTIVITY_SORT`, `add_time`, `edit_time`)
VALUES
  ('示例文明监督任务', '交通秩序示例任务',
   '{"cover":[],"score":10,"person":"管理员","tel":"13800000000","desc":[{"type":"text","val":"这是一个示例任务，完成上报可获得积分。"}]}',
   '[]',
   UNIX_TIMESTAMP(), UNIX_TIMESTAMP() + 2592000,
   DATE_FORMAT(NOW(),'%Y-%m-%d'), DATE_FORMAT(NOW(),'%Y-%m'),
   0, 0, 10, 1, 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

-- 演示商品 1 条
INSERT INTO `bx_goods`
  (`GOODS_TITLE`, `GOODS_DESC`, `GOODS_CONTENT`, `GOODS_PIC`,
   `score_price`, `stock`, `sold_cnt`, `GOODS_STATUS`, `GOODS_SORT`, `add_time`, `edit_time`)
VALUES
  ('示例兑换商品', '积分商城示例商品',
   '[{"type":"text","val":"使用积分兑换的示例商品。"}]', '[]',
   100, 50, 0, 1, 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

-- 系统默认配置
INSERT INTO `bx_setup` (`key`, `value`, `remark`) VALUES
  ('site_name',          '文明随手拍小程序', '站点名称'),
  ('client_check_content','0',              '是否开启前端内容安全审核(1开 0关)'),
  ('score_login',        '0',              '登录赠送积分'),
  ('score_activity',     '10',             '完成一次上报奖励积分'),
  ('about',              '<p>关于我们：文明随手拍小程序，鼓励市民参与城市文明建设，共建美好家园。</p>', '关于我们内容'),
  ('SETUP_CONTENT_ABOUT','[{"type":"text","val":"拍店宝是面向街拍采集的实操平台，提供店铺信息采集、任务上报、审核计酬与积分兑换等服务。"},{"type":"text","val":"用户可以通过拍照、录像和填写店铺信息完成采集提交；审核通过后，相应奖励将发放至账户余额。"}]', '关于我们内容'),
  ('SETUP_YS',           '[{"type":"text","val":"欢迎使用拍店宝。本用户使用协议是您与本应用运营方之间就使用本应用服务所订立的协议，请在使用前仔细阅读。"},{"type":"text","val":"一、服务说明：本应用提供店铺信息采集、拍摄任务上报、审核计酬及积分兑换等功能。"},{"type":"text","val":"二、账号与实名：使用部分功能前需完成登录并绑定手机号；涉及结算时需按要求提供真实身份与收款信息。"},{"type":"text","val":"三、用户行为规范：不得提交虚假、重复、违法违规或侵犯他人权益的内容。"},{"type":"text","val":"四、内容授权：您授权本应用为展示、审核、推广之目的在合理范围内使用您上传的内容。"},{"type":"text","val":"五、积分与奖励：积分及报酬规则以应用内公示为准。"},{"type":"text","val":"六、隐私政策：具体请查阅《隐私政策》。"}]', '用户使用协议'),
  ('SETUP_PRIVACY',      '[{"type":"text","val":"拍店宝重视您的个人信息保护。本隐私政策说明我们如何收集、使用和保护您的个人信息。"},{"type":"text","val":"一、收集的信息：包括您主动填写的手机号、姓名、收款信息，以及为完成采集服务所使用的位置信息、照片和视频。"},{"type":"text","val":"二、信息使用：所收集信息用于账号识别、采集审核、任务结算、合规留档及改进服务。"},{"type":"text","val":"三、信息共享：除法律法规要求或为完成结算、审核所必需外，我们不会向第三方提供您的个人信息。"},{"type":"text","val":"四、信息保护：我们采取合理的安全措施保护您的信息。"},{"type":"text","val":"五、您的权利：您可申请查询、更正或删除个人信息；涉及未结算收益的需待结算完成后方可注销。"}]', '隐私政策');

-- ============================================================
-- 追加：店铺采集模块（bx_shop_record / bx_shop_media）
-- 字段风格与 bx_score / bx_activity_join 保持一致（小写 snake_case）
-- ============================================================

-- 1. 店铺采集主表
DROP TABLE IF EXISTS `bx_shop_record`;
CREATE TABLE `bx_shop_record` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键',
  `user_id`       INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '用户ID(bx_user.id)',
  `shop_name`     VARCHAR(100) NOT NULL DEFAULT '' COMMENT '店铺名称',
  `lat`           DECIMAL(10,7) NOT NULL DEFAULT 0 COMMENT '上报定位-纬度',
  `lng`           DECIMAL(10,7) NOT NULL DEFAULT 0 COMMENT '上报定位-经度',
  `shop_lat`      DECIMAL(10,7) NOT NULL DEFAULT 0 COMMENT '采集基准点-纬度',
  `shop_lng`      DECIMAL(10,7) NOT NULL DEFAULT 0 COMMENT '采集基准点-经度',
  `distance`      INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '上报定位与基准点距离(米)',
  `phone`         VARCHAR(20)  NOT NULL DEFAULT '' COMMENT '联系电话',
  `status`        TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '状态 0=待审 1=通过 2=驳回',
  `reject_reason` VARCHAR(255) NOT NULL DEFAULT '' COMMENT '驳回原因',
  `score`         INT NOT NULL DEFAULT 0 COMMENT '审核通过发放积分',
  `withdraw_id`   INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '关联 bx_withdraw.id',
  `audit_time`    INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '审核时间(时间戳)',
  `add_time`      INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '提交时间(时间戳)',
  `edit_time`     INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '修改时间(时间戳)',
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_status` (`status`),
  KEY `idx_add_time` (`add_time`),
  KEY `idx_shop_name` (`shop_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='店铺采集记录主表';

-- 2. 店铺采集媒体表
DROP TABLE IF EXISTS `bx_shop_media`;
CREATE TABLE `bx_shop_media` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键',
  `record_id`  INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '关联 bx_shop_record.id',
  `file_path`  VARCHAR(500) NOT NULL DEFAULT '' COMMENT '文件路径(图片URL/视频URL)',
  `type`       TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '类型 1=图片 2=视频',
  `duration`   INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '视频时长(秒)，图片为0',
  `add_time`   INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建时间(时间戳)',
  PRIMARY KEY (`id`),
  KEY `idx_record` (`record_id`),
  KEY `idx_type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='店铺采集媒体表';

-- 3. 财务打款 / 提现表
DROP TABLE IF EXISTS `bx_withdraw`;
CREATE TABLE `bx_withdraw` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键',
  `user_id`     INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '用户ID(bx_user.id)',
  `openid`      VARCHAR(100) NOT NULL DEFAULT '' COMMENT '微信openid',
  `record_id`   INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '关联采集记录ID',
  `pay_type`    TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '收款方式 1=微信 2=支付宝',
  `pay_account` VARCHAR(100) NOT NULL DEFAULT '' COMMENT '收款账号(微信号/支付宝账号)',
  `pay_name`    VARCHAR(50)  NOT NULL DEFAULT '' COMMENT '收款人姓名',
  `amount`      DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT '打款金额',
  `status`      TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0=待打款 1=已打款',
  `remark`      VARCHAR(255) NOT NULL DEFAULT '' COMMENT '财务备注/驳回原因',
  `add_time`    INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建时间(时间戳)',
  `edit_time`   INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '修改时间(时间戳)',
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='财务打款/提现记录表';

-- 4. 采集模块默认配置（可重复执行）
INSERT IGNORE INTO `bx_setup` (`key`, `value`, `remark`) VALUES
  ('shop_lat',   '0',  '采集基准点纬度(0=未配置，需改为实际坐标)'),
  ('shop_lng',   '0',  '采集基准点经度(0=未配置，需改为实际坐标)'),
  ('shop_score', '10', '店铺采集审核通过奖励积分');
