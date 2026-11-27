<?php

use think\facade\Route;

use app\controller\Passport;
use app\controller\Home;
use app\controller\User;
use app\controller\News;
use app\controller\Activity;
use app\controller\Fav;
use app\controller\Score;
use app\controller\Goods;
use app\controller\Order;
use app\controller\Upload;

use app\controller\admin\Login as AdminLogin;
use app\controller\admin\Admin;
use app\controller\admin\Log as AdminLog;
use app\controller\admin\News as AdminNews;
use app\controller\admin\Activity as AdminActivity;
use app\controller\admin\Goods as AdminGoods;
use app\controller\admin\Order as AdminOrder;
use app\controller\admin\Score as AdminScore;
use app\controller\admin\Setup as AdminSetup;
use app\controller\admin\User as AdminUser;

// ============ 公开接口 ============
Route::get('home/list', [Home::class, 'list']);
// 小程序「关于我们 / 用户协议 / 隐私政策」内容读取
Route::get('home/setup_get', [Home::class, 'setupGet']);
// GPS 逆地理编码：实地拍摄/获取线索 一键自动填入中文地址
Route::get('home/geocode', [Home::class, 'geocode']);

Route::post('passport/login', [Passport::class, 'login']);

Route::get('news/list',   [News::class, 'list']);
Route::get('news/detail', [News::class, 'detail']);

Route::get('activity/list',   [Activity::class, 'list']);
Route::get('activity/detail', [Activity::class, 'detail']);

Route::get('goods/list',   [Goods::class, 'list']);
Route::get('goods/detail', [Goods::class, 'detail']);

Route::get('score/rank', [Score::class, 'rank']);

Route::post('admin/login', [AdminLogin::class, 'login']);

// 浏览器管理后台专用接口前缀（避免与 /admin/ 静态页面目录冲突）
Route::post('api/admin/login', [AdminLogin::class, 'login']);

// ============ 用户端（需登录，ApiAuth 允许 USER_STATUS 0/1）============
Route::post('passport/saveProfile', [Passport::class, 'saveProfile'])->middleware('ApiAuth');
Route::post('passport/register',    [Passport::class, 'register'])->middleware('ApiAuth');
Route::post('passport/edit_base',   [Passport::class, 'editBase'])->middleware('ApiAuth');
Route::post('passport/phone',       [Passport::class, 'phone'])->middleware('ApiAuth');
Route::post('passport/loginPhone',  [Passport::class, 'loginPhone']);
Route::get('user/info',             [User::class, 'info'])->middleware('ApiAuth');
Route::get('user/getPayInfo',      [User::class, 'getPayInfo'])->middleware('ApiAuth');
Route::post('user/savePayInfo',     [User::class, 'savePayInfo'])->middleware('ApiAuth');

Route::post('activity/join',   [Activity::class, 'join'])->middleware('ApiAuth');
Route::get('activity/myJoin',  [Activity::class, 'myJoin'])->middleware('ApiAuth');

Route::post('fav/add',    [Fav::class, 'add'])->middleware('ApiAuth');
Route::post('fav/cancel', [Fav::class, 'cancel'])->middleware('ApiAuth');
Route::get('fav/list',    [Fav::class, 'list'])->middleware('ApiAuth');

Route::get('score/list', [Score::class, 'list'])->middleware('ApiAuth');

Route::post('order/create', [Order::class, 'create'])->middleware('ApiAuth');
Route::get('order/list',    [Order::class, 'list'])->middleware('ApiAuth');
Route::get('order/detail',  [Order::class, 'detail'])->middleware('ApiAuth');
Route::post('order/cancel', [Order::class, 'cancel'])->middleware('ApiAuth');

Route::post('upload/image', [Upload::class, 'image'])->middleware('ApiAuth');

// ============ 后台（需 AdminAuth）============
Route::group('admin', function () {
    Route::get('info', [AdminLogin::class, 'info']);

    Route::get('admin/list',    [Admin::class, 'list']);
    Route::post('admin/add',    [Admin::class, 'add']);
    Route::post('admin/edit',   [Admin::class, 'edit']);
    Route::post('admin/delete', [Admin::class, 'delete']);

    Route::get('log/list', [AdminLog::class, 'list']);

    Route::get('news/list',    [AdminNews::class, 'list']);
    Route::post('news/add',    [AdminNews::class, 'add']);
    Route::post('news/edit',   [AdminNews::class, 'edit']);
    Route::post('news/delete', [AdminNews::class, 'delete']);

    Route::get('activity/list',      [AdminActivity::class, 'list']);
    Route::post('activity/add',      [AdminActivity::class, 'add']);
    Route::post('activity/edit',     [AdminActivity::class, 'edit']);
    Route::post('activity/delete',   [AdminActivity::class, 'delete']);
    Route::get('activity/join_list', [AdminActivity::class, 'joinList']);
    Route::post('activity/audit',    [AdminActivity::class, 'audit']);

    Route::get('goods/list',    [AdminGoods::class, 'list']);
    Route::post('goods/add',    [AdminGoods::class, 'add']);
    Route::post('goods/edit',   [AdminGoods::class, 'edit']);
    Route::post('goods/delete', [AdminGoods::class, 'delete']);

    Route::get('order/list',    [AdminOrder::class, 'list']);
    Route::get('order/detail',  [AdminOrder::class, 'detail']);
    Route::post('order/ship',   [AdminOrder::class, 'ship']);
    Route::post('order/finish', [AdminOrder::class, 'finish']);
    Route::post('order/cancel', [AdminOrder::class, 'cancel']);

    Route::get('score/list',   [AdminScore::class, 'list']);
    Route::post('score/adjust',[AdminScore::class, 'adjust']);

    Route::get('setup/get',       [AdminSetup::class, 'get']);
    Route::post('setup/save',     [AdminSetup::class, 'save']);
    Route::post('setup/setup_qr', [AdminSetup::class, 'setupQr']);
    Route::get('setup/shop_config',      [AdminSetup::class, 'shopConfig']);
    Route::post('setup/save_shop_config', [AdminSetup::class, 'saveShopConfig']);

    Route::get('user/list',          [AdminUser::class, 'list']);
    Route::get('user/detail',        [AdminUser::class, 'detail']);
    Route::post('user/set_status',   [AdminUser::class, 'setStatus']);
    Route::post('user/adjust_score', [AdminUser::class, 'adjustScore']);
})->middleware('AdminAuth');

// ============ 店铺采集模块 ============
Route::post('shop/submit', [\app\controller\ShopRecord::class, 'submit'])->middleware('ApiAuth');
Route::get('shop/myList', [\app\controller\ShopRecord::class, 'myList'])->middleware('ApiAuth');

Route::group('admin', function () {
    Route::get('admin/shop/list',   [\app\controller\admin\ShopRecord::class, 'list']);
    Route::get('admin/shop/detail', [\app\controller\admin\ShopRecord::class, 'detail']);
    Route::post('admin/shop/audit', [\app\controller\admin\ShopRecord::class, 'audit']);
    Route::post('admin/shop/delete',[\app\controller\admin\ShopRecord::class, 'delete']);
    Route::get('admin/shop/withdrawList', [\app\controller\admin\ShopRecord::class, 'withdrawList']);
    Route::post('admin/shop/markPaid',    [\app\controller\admin\ShopRecord::class, 'markPaid']);
})->middleware('AdminAuth');

// ============ 浏览器管理后台 API（/api/admin/*）============
Route::group('api/admin', function () {
    Route::get('info', [AdminLogin::class, 'info']);

    Route::get('shop/list',   [\app\controller\admin\ShopRecord::class, 'list']);
    Route::get('shop/detail', [\app\controller\admin\ShopRecord::class, 'detail']);
    Route::post('shop/audit', [\app\controller\admin\ShopRecord::class, 'audit']);
    Route::post('shop/delete',[\app\controller\admin\ShopRecord::class, 'delete']);
    Route::get('shop/withdrawList', [\app\controller\admin\ShopRecord::class, 'withdrawList']);
    Route::post('shop/markPaid',    [\app\controller\admin\ShopRecord::class, 'markPaid']);

    Route::get('user/list',   [AdminUser::class, 'list']);
    Route::get('user/detail', [AdminUser::class, 'detail']);
    Route::post('user/set_status',   [AdminUser::class, 'setStatus']);
    Route::post('user/adjust_score', [AdminUser::class, 'adjustScore']);

    Route::get('score/list',   [AdminScore::class, 'list']);
    Route::post('score/adjust',[AdminScore::class, 'adjust']);

    Route::get('admin/list',   [Admin::class, 'list']);
    Route::post('admin/add',   [Admin::class, 'add']);
    Route::post('admin/edit',  [Admin::class, 'edit']);
    Route::post('admin/delete',[Admin::class, 'delete']);

    Route::get('setup/get', [AdminSetup::class, 'get']);
    Route::post('setup/save', [AdminSetup::class, 'save']);
    Route::post('setup/save_shop_config', [AdminSetup::class, 'saveShopConfig']);
})->middleware('AdminAuth');
