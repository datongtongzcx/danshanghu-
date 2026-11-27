<?php

namespace app\controller;

use app\model\News as NewsModel;
use app\model\Activity as ActivityModel;
use app\service\SetupService;
use think\facade\Db;

/**
 * 首页聚合接口：返回首页所需的活动列表与最新通知
 * 前端 default_index 调用 home/list
 */
class Home extends Base
{
    public function list()
    {
        // 任务推荐：进行中的活动（最多 8 条）
        $activityList = ActivityModel::where('ACTIVITY_STATUS', 1)
            ->order('ACTIVITY_SORT', 'desc')
            ->order('id', 'desc')
            ->limit(8)
            ->select()
            ->toArray();

        foreach ($activityList as &$item) {
            $item['_id']         = $item['id'];
            $obj                 = json_decode($item['ACTIVITY_OBJ'] ?? '', true) ?: [];
            $item['ACTIVITY_OBJ'] = $obj;
        }
        unset($item);

        // 最新通知：已上线的公告（最多 6 条）
        $newsList = NewsModel::where('NEWS_STATUS', 1)
            ->order('NEWS_SORT', 'desc')
            ->order('id', 'desc')
            ->limit(6)
            ->select()
            ->toArray();

        foreach ($newsList as &$item) {
            $item['_id'] = $item['id'];
            $pics        = json_decode($item['NEWS_PIC'] ?? '', true) ?: [];
            $item['NEWS_PIC'] = is_array($pics) && !empty($pics) ? $pics[0] : '';
            $item['NEWS_ADD_TIME'] = $item['add_time'] ? date('Y-m-d', $item['add_time']) : '';
        }
        unset($item);

        return $this->ok([
            'activityList' => $activityList,
            'newsList'     => $newsList,
        ]);
    }

    /** 读取配置内容（关于我们 / 用户协议 / 隐私政策），供小程序展示 */
    public function setupGet()
    {
        $key = trim((string)($this->params()['key'] ?? ''));
        if ($key === '') {
            return $this->fail('缺少 key');
        }

        $value = Db::name('setup')->where('key', $key)->value('value');
        if ($value === null || $value === '') {
            $default = SetupService::content($key);
            return $this->ok($default ?: []);
        }

        $decoded = json_decode($value, true);
        if (is_array($decoded)) {
            return $this->ok($decoded);
        }

        return $this->ok([['type' => 'text', 'val' => $value]]);
    }

    /**
     * GPS 逆地理编码：经纬度 -> 中文详细地址
     * 供小程序「实地拍摄」/ H5「获取线索」一键自动填入地址使用
     * 使用腾讯位置服务 WebService API，Key 从 setup 表 MAP_QQ_KEY 读取（后台采集配置可填）
     */
    public function geocode()
    {
        $p   = $this->params();
        $lat = $p['lat'] ?? '';
        $lng = $p['lng'] ?? '';

        if (!is_numeric($lat) || !is_numeric($lng)) {
            return $this->fail('坐标格式不正确');
        }
        $lat = (float)$lat;
        $lng = (float)$lng;
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return $this->fail('坐标超出范围');
        }

        $key = trim((string)Db::name('setup')->where('key', 'MAP_QQ_KEY')->value('value'));
        if ($key === '') {
            return $this->fail('未配置地图 Key');
        }

        $url = 'https://apis.map.qq.com/ws/geocoder/v1/'
            . '?location=' . $lat . ',' . $lng
            . '&key=' . rawurlencode($key)
            . '&get_poi=0';

        $raw   = $this->httpGet($url);
        $json  = $raw !== null && $raw !== false ? json_decode($raw, true) : null;
        if (!is_array($json) || (int)($json['status'] ?? 1) !== 0) {
            $msg = is_array($json) ? ($json['message'] ?? '地址解析失败') : '地址解析服务不可用';
            return $this->fail($msg);
        }

        $result  = $json['result'] ?? [];
        $address = (string)($result['address'] ?? '');
        $comp    = is_array($result['address_component'] ?? null) ? $result['address_component'] : [];
        $fmt     = is_array($result['formatted_addresses'] ?? null) ? $result['formatted_addresses'] : [];

        return $this->ok([
            'address'   => $address,
            'name'      => (string)($fmt['recommend'] ?? ''),
            'province'  => (string)($comp['province'] ?? ''),
            'city'      => (string)($comp['city'] ?? ''),
            'district'  => (string)($comp['district'] ?? ''),
            'street'    => (string)($comp['street'] ?? ''),
        ]);
    }

    /** 简单 HTTP GET（file_get_contents，带超时） */
    private function httpGet($url)
    {
        $ctx = stream_context_create([
            'http' => ['timeout' => 8, 'ignore_errors' => true],
        ]);
        return @file_get_contents($url, false, $ctx);
    }
}
