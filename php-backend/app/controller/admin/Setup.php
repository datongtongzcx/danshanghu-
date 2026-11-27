<?php

namespace app\controller\admin;

use app\service\SetupService;
use app\service\WechatService;
use think\facade\Db;

/** 系统配置读取/保存/小程序码生成 */
class Setup extends Base
{
    /** 读取全部配置：key => value */
    public function get()
    {
        $rows = Db::name('setup')->select()->toArray();
        $data = [];
        foreach ($rows as $row) {
            $data[$row['key']] = $row['value'];
        }
        foreach (SetupService::contentDefaults() as $key => $nodes) {
            if (!isset($data[$key]) || $data[$key] === '') {
                $data[$key] = json_encode($nodes, JSON_UNESCAPED_UNICODE);
            }
        }
        return $this->ok($data);
    }

    /** 保存配置：{items:[{key,value}]} 或 {key,value} */
    public function save()
    {
        $p     = $this->params();
        $items = $p['items'] ?? [['key' => $p['key'] ?? '', 'value' => $p['value'] ?? '']];
        if (!is_array($items)) {
            return $this->fail('参数错误');
        }

        foreach ($items as $item) {
            $key = trim((string)($item['key'] ?? ''));
            if ($key === '') {
                continue;
            }
            $value = is_array($item['value'] ?? null)
                ? json_encode($item['value'], JSON_UNESCAPED_UNICODE)
                : (string)($item['value'] ?? '');

            if (Db::name('setup')->where('key', $key)->find()) {
                Db::name('setup')->where('key', $key)->update(['value' => $value]);
            } else {
                Db::name('setup')->insert(['key' => $key, 'value' => $value, 'remark' => '']);
            }
        }

        $this->writeLog('setup/save', 'admin/setup/save', $p);
        return $this->ok([], 'ok');
    }

    /** 生成小程序码，存 public/uploads/qrcode 并返回 URL */
    public function setupQr()
    {
        $p     = $this->params();
        $scene = (string)($p['scene'] ?? 'index');
        $page  = (string)($p['page'] ?? '');
        $width = (int)($p['width'] ?? 430);

        $binary = WechatService::getUnlimited($scene, $page, $width);
        if (!$binary) {
            return $this->fail('小程序码生成失败');
        }

        $dir = public_path() . 'uploads/qrcode/';
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            return $this->fail('上传目录不可写');
        }

        $file = 'qr_' . date('YmdHis') . '_' . mt_rand(1000, 9999) . '.png';
        if (file_put_contents($dir . $file, $binary) === false) {
            return $this->fail('小程序码保存失败');
        }

        $url = request()->domain() . '/uploads/qrcode/' . $file;
        $this->writeLog('setup/qr', 'admin/setup/setup_qr', $p);
        return $this->ok(['url' => $url]);
    }

    /** 读取店铺采集配置：shop_score / shop_lat / shop_lng */
    public function shopConfig()
    {
        $keys = ['shop_score', 'shop_lat', 'shop_lng', 'MAP_QQ_KEY'];
        $rows = Db::name('setup')->whereIn('key', $keys)->select()->toArray();

        $data = [
            'shop_score' => '10',
            'shop_lat'   => '0',
            'shop_lng'   => '0',
            'MAP_QQ_KEY' => '',
        ];
        foreach ($rows as $row) {
            $data[$row['key']] = $row['value'];
        }
        return $this->ok($data);
    }

    /** 保存店铺采集配置：默认积分 + 基准经纬度 */
    public function saveShopConfig()
    {
        $p = $this->params();

        $score = (int)($p['shop_score'] ?? 10);
        if ($score < 0 || $score > 100000) {
            return $this->fail('采集积分需在 0-100000 之间');
        }

        $lat = trim((string)($p['shop_lat'] ?? '0'));
        $lng = trim((string)($p['shop_lng'] ?? '0'));
        if ($lat === '') {
            $lat = '0';
        }
        if ($lng === '') {
            $lng = '0';
        }
        if (!is_numeric($lat) || (float)$lat < -90 || (float)$lat > 90) {
            return $this->fail('纬度不合法(-90~90)');
        }
        if (!is_numeric($lng) || (float)$lng < -180 || (float)$lng > 180) {
            return $this->fail('经度不合法(-180~180)');
        }

        $mapKey = trim((string)($p['MAP_QQ_KEY'] ?? ''));

        $items = [
            'shop_score' => (string)$score,
            'shop_lat'   => $lat,
            'shop_lng'   => $lng,
            'MAP_QQ_KEY' => $mapKey,
        ];

        Db::startTrans();
        try {
            foreach ($items as $key => $value) {
                if (Db::name('setup')->where('key', $key)->find()) {
                    Db::name('setup')->where('key', $key)->update(['value' => $value]);
                } else {
                    Db::name('setup')->insert([
                        'key'    => $key,
                        'value'  => $value,
                        'remark' => '店铺采集配置',
                    ]);
                }
            }
            $this->writeLog('setup/save_shop_config', 'admin/setup/save_shop_config', $p);
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            return $this->fail('保存失败：' . $e->getMessage());
        }

        return $this->ok($items, 'ok');
    }
}
