<?php

namespace app\controller;

use app\model\Goods as GoodsModel;

class Goods extends Base
{
    /** 把扁平商品记录转换为前端所需结构 */
    private function formatGoods(array $item): array
    {
        $pic    = json_decode($item['GOODS_PIC'] ?? '', true) ?: [];
        $detail = json_decode($item['GOODS_CONTENT'] ?? '', true) ?: [];
        $stock  = (int)($item['stock'] ?? 0);
        $sold   = (int)($item['sold_cnt'] ?? 0);

        return [
            'id'               => $item['id'],
            '_id'              => $item['id'],
            'GOODS_TITLE'      => $item['GOODS_TITLE'] ?? '',
            'GOODS_DESC'       => $item['GOODS_DESC'] ?? '',
            'GOODS_PIC'        => $pic,
            'GOODS_CONTENT'    => $detail,
            'GOODS_STATUS'     => (int)($item['GOODS_STATUS'] ?? 1),
            'GOODS_SORT'       => (int)($item['GOODS_SORT'] ?? 0),
            'score_price'      => (int)($item['score_price'] ?? 0),
            'stock'            => $stock,
            'sold_cnt'         => $sold,
            // 前端 wxml 使用以下兼容字段
            'GOODS_OBJ'        => [
                'cover'  => $pic,
                'score'  => (int)($item['score_price'] ?? 0),
                'detail' => $detail,
            ],
            'GOODS_SALE_CNT'   => $sold,
            'GOODS_CATE_NAME'  => '',
            'GOODS_QR'         => '',
            'leave'            => max(0, $stock - $sold),
        ];
    }

    /** 商品列表：仅 GOODS_STATUS=1 */
    public function list()
    {
        $p     = $this->params();
        $page  = max(1, (int)($p['page'] ?? 1));
        $limit = min(50, max(1, (int)($p['limit'] ?? 10)));

        $where = [['GOODS_STATUS', '=', 1]];

        $total = GoodsModel::where($where)->count();
        $rows  = GoodsModel::where($where)
            ->order('GOODS_SORT', 'desc')
            ->order('id', 'desc')
            ->page($page, $limit)
            ->select()
            ->toArray();

        $list = array_map([$this, 'formatGoods'], $rows);

        return $this->page($list, $total, $page, $limit);
    }

    /** 商品详情：仅 GOODS_STATUS=1 */
    public function detail()
    {
        $p  = $this->params();
        $id = (int)($p['id'] ?? 0);
        if ($id <= 0) {
            return $this->fail('缺少 id');
        }

        $goods = GoodsModel::where('id', $id)->where('GOODS_STATUS', 1)->find();
        if (!$goods) {
            return $this->fail('商品不存在或已下架');
        }

        return $this->ok($this->formatGoods($goods->toArray()));
    }
}
