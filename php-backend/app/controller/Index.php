<?php

namespace app\controller;

use think\facade\Db;

class Index extends Base
{
    /** 站点根路径导航页：避免访问 / 时报「控制器不存在」 */
    public function index()
    {
        $h5Exists = is_file(public_path() . 'h5/index.html');
        $apiOk = true;
        $dbMsg = '正常';

        try {
            Db::query('SELECT 1');
        } catch (\Throwable $e) {
            $apiOk = false;
            $dbMsg = '数据库连接失败：' . $e->getMessage();
        }

        $h5Link = $h5Exists
            ? '<a class="item" href="/h5/"><b>拍店宝 H5 体验版</b><span>手机浏览器打开，用于测试和体验</span></a>'
            : '<div class="item disabled"><b>拍店宝 H5 体验版</b><span>尚未部署到 public/h5/</span></div>';

        return <<<HTML
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>拍店宝后台服务</title>
<style>
body{margin:0;background:#f5f6f8;color:#222;font-family:-apple-system,BlinkMacSystemFont,"PingFang SC","Microsoft YaHei",sans-serif}
.wrap{max-width:720px;margin:0 auto;padding:36px 18px}
h1{font-size:26px;margin:0 0 6px;color:#e8590c}
.sub{color:#888;font-size:14px;margin-bottom:26px}
.item{display:block;background:#fff;border-radius:12px;padding:18px 20px;margin-bottom:12px;text-decoration:none;color:#222;box-shadow:0 4px 16px rgba(0,0,0,.05);border-left:4px solid #e8590c}
.item b{display:block;font-size:16px;margin-bottom:6px}
.item span{font-size:13px;color:#888}
.item.disabled{border-left-color:#bbb;opacity:.65}
.status{margin-top:22px;background:#fff;border-radius:12px;padding:18px 20px;font-size:14px;line-height:1.9}
.ok{color:#16a34a}.bad{color:#dc2626}
code{background:#f3f4f6;padding:2px 6px;border-radius:4px}
</style>
</head>
<body>
<div class="wrap">
  <h1>拍店宝后台服务</h1>
  <div class="sub">PHP 接口服务运行中</div>

  {$h5Link}

  <a class="item" href="/home/list"><b>接口自检</b><span>访问 /home/list，返回 JSON 即接口正常</span></a>

  <div class="status">
    <div>数据库连接：<span class="{($apiOk ? 'ok' : 'bad')}">{$dbMsg}</span></div>
    <div>接口根地址：<code>/</code></div>
    <div>提示：管理功能目前在小程序端「管理后台」页面中使用。</div>
  </div>
</div>
</body>
</html>
HTML;
    }
}
