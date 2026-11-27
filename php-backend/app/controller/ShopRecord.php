<?php

namespace app\controller;

use app\model\ShopRecord as ShopRecordModel;
use app\service\ShopService;
use think\facade\Log;

class ShopRecord extends Base
{
    /**
     * 提交采集记录
     * POST { shop_name, phone, lat, lng, shop_lat, shop_lng, media:[{url,type,duration}] }
     * 也兼容前端分别传 images:[图片URL] / videos:[{url,duration}] 或 videos:[视频URL]
     */
    public function submit()
    {
        $uid = $this->userId();
        if (!$uid) {
            return $this->fail('未登录');
        }

        $data = $this->params();

        if (empty($data['media'])) {
            $media = [];
            foreach ((array)($data['images'] ?? []) as $img) {
                $media[] = [
                    'url'      => is_array($img) ? (string)($img['url'] ?? '') : (string)$img,
                    'type'     => 1,
                    'duration' => 0,
                ];
            }
            foreach ((array)($data['videos'] ?? []) as $video) {
                if (is_array($video)) {
                    $media[] = [
                        'url'      => (string)($video['url'] ?? ($video['file_path'] ?? '')),
                        'type'     => 2,
                        'duration' => (int)($video['duration'] ?? 0),
                    ];
                } else {
                    $media[] = [
                        'url'      => (string)$video,
                        'type'     => 2,
                        'duration' => (int)($data['video_duration'] ?? 0),
                    ];
                }
            }
            if ($media) {
                $data['media'] = $media;
            }
        }

        try {
            $id = ShopService::submitRecord($uid, $data);
            return $this->ok(['id' => $id], 'ok');
        } catch (\RuntimeException $e) {
            return $this->fail($e->getMessage());
        } catch (\Throwable $e) {
            Log::error('[shop] submit fail: ' . $e->getMessage());
            return $this->fail('提交失败，请稍后重试');
        }
    }

    /**
     * 我的提交记录（仅提交信息与审核状态，不返回任何视频/图片）
     * GET { page, limit, status? }
     */
    public function myList()
    {
        $uid = $this->userId();
        if (!$uid) {
            return $this->fail('未登录');
        }

        $params = $this->params();
        $page = max(1, (int)($params['page'] ?? 1));
        $limit = min(50, max(1, (int)($params['limit'] ?? 20)));

        $where = [['user_id', '=', $uid]];
        if (isset($params['status']) && $params['status'] !== '') {
            $where[] = ['status', '=', (int)$params['status']];
        }

        $query = ShopRecordModel::where($where);
        $total = (clone $query)->count();
        $list = $query
            ->field('id,shop_name,phone,lat,lng,status,reject_reason,score,add_time,audit_time')
            ->order('id', 'desc')
            ->page($page, $limit)
            ->select()
            ->toArray();

        foreach ($list as &$row) {
            $status = (int)$row['status'];
            $text = $status === 1 ? '审核通过' : ($status === 2 ? '审核驳回' : '待审核');
            $row['status_text'] = $text;
            $row['video_status'] = $status;
            $row['video_status_text'] = $text;
            $row['add_time_text'] = !empty($row['add_time']) ? date('Y-m-d H:i', (int)$row['add_time']) : '';
            $row['audit_time_text'] = !empty($row['audit_time']) ? date('Y-m-d H:i', (int)$row['audit_time']) : '';
            $row['phone'] = (string)$row['phone'];
        }
        unset($row);

        return $this->page($list, $total, $page, $limit);
    }
}
