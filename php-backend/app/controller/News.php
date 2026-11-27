<?php

namespace app\controller;

use app\model\News as NewsModel;

class News extends Base
{
    /** 公告列表：仅 NEWS_STATUS=1 */
    public function list()
    {
        $p     = $this->params();
        $page  = max(1, (int)($p['page'] ?? 1));
        $limit = min(50, max(1, (int)($p['limit'] ?? 10)));

        $where = [['NEWS_STATUS', '=', 1]];
        $type  = $p['NEWS_TYPE'] ?? null;
        if ($type !== null && $type !== '') {
            $where[] = ['NEWS_TYPE', '=', (int)$type];
        }

        $total = NewsModel::where($where)->count();
        $list  = NewsModel::where($where)
            ->order('NEWS_SORT', 'desc')
            ->order('id', 'desc')
            ->page($page, $limit)
            ->select()
            ->toArray();

        foreach ($list as &$item) {
            $item['NEWS_CONTENT'] = json_decode($item['NEWS_CONTENT'] ?? '', true) ?: [];
            $item['NEWS_PIC']     = json_decode($item['NEWS_PIC'] ?? '', true) ?: [];
        }
        unset($item);

        return $this->page($list, $total, $page, $limit);
    }

    /** 公告详情：仅 NEWS_STATUS=1 */
    public function detail()
    {
        $p  = $this->params();
        $id = (int)($p['id'] ?? 0);
        if ($id <= 0) {
            return $this->fail('缺少 id');
        }

        $news = NewsModel::where('id', $id)->where('NEWS_STATUS', 1)->find();
        if (!$news) {
            return $this->fail('内容不存在或已下架');
        }

        $data = $news->toArray();
        $data['NEWS_CONTENT'] = json_decode($data['NEWS_CONTENT'] ?? '', true) ?: [];
        $data['NEWS_PIC']     = json_decode($data['NEWS_PIC'] ?? '', true) ?: [];

        return $this->ok($data);
    }
}
