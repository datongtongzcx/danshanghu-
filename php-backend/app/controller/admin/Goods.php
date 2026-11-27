<?php

namespace app\controller\admin;

use think\facade\Db;

/** 商品 CRUD */
class Goods extends Base
{
    public function list()
    {
        $p     = $this->params();
        $page  = max(1, (int)($p['page'] ?? 1));
        $limit = min(50, max(1, (int)($p['limit'] ?? 10)));

        $where = [];
        if (($p['GOODS_STATUS'] ?? '') !== '') {
            $where[] = ['GOODS_STATUS', '=', (int)$p['GOODS_STATUS']];
        }

        $total = Db::name('goods')->where($where)->count();
        $list  = Db::name('goods')->where($where)
            ->order('id', 'desc')->page($page, $limit)->select()->toArray();

        foreach ($list as &$item) {
            $item['GOODS_PIC'] = json_decode($item['GOODS_PIC'] ?? '', true) ?: [];
        }
        unset($item);

        return $this->page($list, $total, $page, $limit);
    }

    public function add()
    {
        $p     = $this->params();
        $title = trim((string)($p['GOODS_TITLE'] ?? ''));
        if ($title === '') {
            return $this->fail('商品名称不能为空');
        }

        $id = Db::name('goods')->insertGetId([
            'GOODS_TITLE'   => $title,
            'GOODS_DESC'    => (string)($p['GOODS_DESC'] ?? ''),
            'GOODS_CONTENT' => $this->toJson($p['GOODS_CONTENT'] ?? []),
            'GOODS_PIC'     => $this->toJson($p['GOODS_PIC'] ?? []),
            'score_price'   => (int)($p['score_price'] ?? 0),
            'stock'         => (int)($p['stock'] ?? 0),
            'sold_cnt'      => 0,
            'GOODS_STATUS'  => (int)($p['GOODS_STATUS'] ?? 1),
            'GOODS_SORT'    => (int)($p['GOODS_SORT'] ?? 0),
            'add_time'      => time(),
            'edit_time'     => time(),
        ]);

        $this->writeLog('goods/add', 'admin/goods/add', $p);
        return $this->ok(['id' => $id], 'ok');
    }

    public function edit()
    {
        $p  = $this->params();
        $id = (int)($p['id'] ?? 0);
        if ($id <= 0 || !Db::name('goods')->where('id', $id)->find()) {
            return $this->fail('商品不存在');
        }

        $intFields  = ['score_price', 'stock', 'GOODS_STATUS', 'GOODS_SORT'];
        $jsonFields = ['GOODS_CONTENT', 'GOODS_PIC'];
        $strFields  = ['GOODS_TITLE', 'GOODS_DESC'];

        $data = [];
        foreach (array_merge($intFields, $jsonFields, $strFields) as $f) {
            if (!array_key_exists($f, $p)) {
                continue;
            }
            if (in_array($f, $jsonFields)) {
                $data[$f] = $this->toJson($p[$f]);
            } elseif (in_array($f, $intFields)) {
                $data[$f] = (int)$p[$f];
            } else {
                $data[$f] = (string)$p[$f];
            }
        }
        if (!$data) {
            return $this->fail('无更新内容');
        }

        $data['edit_time'] = time();
        Db::name('goods')->where('id', $id)->update($data);

        $this->writeLog('goods/edit', 'admin/goods/edit', $p);
        return $this->ok([], 'ok');
    }

    public function delete()
    {
        $p  = $this->params();
        $id = (int)($p['id'] ?? 0);
        if ($id <= 0) {
            return $this->fail('缺少 id');
        }

        Db::name('goods')->where('id', $id)->delete();

        $this->writeLog('goods/delete', 'admin/goods/delete', $p);
        return $this->ok([], 'ok');
    }
}
