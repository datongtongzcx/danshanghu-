<?php

namespace app\service;

use think\facade\Db;

/**
 * 店铺采集业务：定位防作弊 + 媒体校验 + 事务写入
 * 表名不带前缀，bx_ 由 config/database.php 统一配置
 */
class ShopService
{
    /** 允许的采集半径（米） */
    public const MAX_DISTANCE = 50;
    /** 视频时长范围（秒） */
    public const VIDEO_MIN = 10;
    public const VIDEO_MAX = 60;
    /** 单次提交媒体数量上限 */
    public const MEDIA_MAX = 9;

    /**
     * 提交采集记录
     * @param int   $userId 用户ID
     * @param array $data   shop_name / phone / lat / lng / shop_lat / shop_lng / media[]
     * @return int 新增记录ID
     * @throws \RuntimeException 校验不通过
     */
    public static function submitRecord($userId, $data)
    {
        $userId = (int)$userId;
        if ($userId <= 0) {
            throw new \RuntimeException('未登录');
        }
        $data = is_array($data) ? $data : [];

        $shopName = trim((string)($data['shop_name'] ?? ($data['name'] ?? '')));
        $phone    = trim((string)($data['phone'] ?? ($data['tel'] ?? '')));
        $media    = $data['media'] ?? ($data['medias'] ?? ($data['mediaList'] ?? []));

        if ($shopName === '') {
            throw new \RuntimeException('请填写店铺名');
        }
        if (mb_strlen($shopName) > 50) {
            throw new \RuntimeException('店铺名过长');
        }
        if ($phone === '' || !preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) {
            throw new \RuntimeException('联系电话格式不正确');
        }
        if (!isset($data['lat'], $data['lng']) || !is_numeric($data['lat']) || !is_numeric($data['lng'])) {
            throw new \RuntimeException('缺少定位信息');
        }

        $lat = (float)$data['lat'];
        $lng = (float)$data['lng'];
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            throw new \RuntimeException('定位坐标不合法');
        }

        // 基准点：优先用前端传的店铺坐标，否则读 bx_setup 配置
        $baseLat = (float)($data['shop_lat'] ?? ($data['base_lat'] ?? 0));
        $baseLng = (float)($data['shop_lng'] ?? ($data['base_lng'] ?? 0));
        if ($baseLat == 0.0 && $baseLng == 0.0) {
            $baseLat = (float)(Db::name('setup')->where('key', 'shop_lat')->value('value') ?: 0);
            $baseLng = (float)(Db::name('setup')->where('key', 'shop_lng')->value('value') ?: 0);
        }

        $distance = 0;
        if ($baseLat != 0.0 || $baseLng != 0.0) {
            $distance = (int)round(self::getDistance($lat, $lng, $baseLat, $baseLng));
            if ($distance > self::MAX_DISTANCE) {
                throw new \RuntimeException('定位超出采集范围，请在店铺 ' . self::MAX_DISTANCE . ' 米内提交');
            }
        }

        // 媒体校验：1图 / 2视频，视频时长 10-60 秒
        if (!is_array($media) || count($media) < 1) {
            throw new \RuntimeException('请至少上传一张图片或一段视频');
        }
        if (count($media) > self::MEDIA_MAX) {
            throw new \RuntimeException('媒体文件最多 ' . self::MEDIA_MAX . ' 个');
        }

        $rows = [];
        $now  = time();
        foreach ($media as $item) {
            $item = is_array($item) ? $item : ['url' => $item];
            $url  = trim((string)($item['url'] ?? ($item['file_path'] ?? ($item['path'] ?? ''))));
            if ($url === '') {
                throw new \RuntimeException('媒体文件路径不能为空');
            }
            if (!preg_match('#^(https?://|/uploads/)#i', $url)) {
                throw new \RuntimeException('媒体文件地址不合法');
            }

            $type = (int)($item['type'] ?? 1);
            if (!in_array($type, [1, 2], true)) {
                throw new \RuntimeException('媒体类型不合法');
            }

            $duration = 0;
            if ($type === 2) {
                $duration = (int)($item['duration'] ?? 0);
                if ($duration < self::VIDEO_MIN || $duration > self::VIDEO_MAX) {
                    throw new \RuntimeException('视频时长需为 ' . self::VIDEO_MIN . '-' . self::VIDEO_MAX . ' 秒');
                }
            }

            $rows[] = [
                'file_path' => $url,
                'type'      => $type,
                'duration'  => $duration,
            ];
        }

        // 简单防刷：同一用户当天同名店铺不可重复提交（待审/已通过）
        $today = strtotime(date('Y-m-d'));
        $dup = Db::name('shop_record')
            ->where('user_id', $userId)
            ->where('shop_name', $shopName)
            ->where('add_time', '>=', $today)
            ->whereIn('status', [0, 1])
            ->find();
        if ($dup) {
            throw new \RuntimeException('该店铺今日已提交，请勿重复采集');
        }

        $score = (int)(Db::name('setup')->where('key', 'shop_score')->value('value') ?: 10);

        Db::startTrans();
        try {
            $recordId = Db::name('shop_record')->insertGetId([
                'user_id'       => $userId,
                'shop_name'     => $shopName,
                'lat'           => $lat,
                'lng'           => $lng,
                'shop_lat'      => $baseLat,
                'shop_lng'      => $baseLng,
                'distance'      => $distance,
                'phone'         => $phone,
                'status'        => 0,
                'reject_reason' => '',
                'score'         => $score,
                'audit_time'    => 0,
                'add_time'      => $now,
                'edit_time'     => $now,
            ]);

            foreach ($rows as &$row) {
                $row['record_id'] = $recordId;
                $row['add_time']  = $now;
            }
            unset($row);

            Db::name('shop_media')->insertAll($rows);

            Db::commit();
            return $recordId;
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /** Haversine：返回两点球面距离（米） */
    public static function getDistance($lat1, $lng1, $lat2, $lng2)
    {
        $r = 6371000.0;

        $radLat1 = deg2rad((float)$lat1);
        $radLat2 = deg2rad((float)$lat2);
        $dLat    = $radLat2 - $radLat1;
        $dLng    = deg2rad((float)$lng2 - (float)$lng1);

        $a = sin($dLat / 2) ** 2
            + cos($radLat1) * cos($radLat2) * sin($dLng / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $r * $c;
    }
}
