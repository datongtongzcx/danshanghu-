<?php

namespace app\controller\admin;

use think\facade\Db;

/** 公告 CRUD：严格使用 NEWS_* 字段，时间列 add_time / edit_time */
class News extends Base
{
    public function list()
    {
        $p     = $this->params();
        $page  = max(1, (int)($p['page'] ?? 1));
        $limit = min(50, max(1, (int)($p['limit'] ?? 10)));

        $where = [];
        if (($p['NEWS_TYPE'] ?? '') !== '') {
            $where[] = ['NEWS_TYPE', '=', (int)$p['NEWS_TYPE']];
        }
        if (($p['NEWS_STATUS'] ?? '') !== '') {
            $where[] = ['NEWS_STATUS', '=', (int)$p['NEWS_STATUS']];
        }

        $total = Db::name('news')->where($where)->count();
        $list  = Db::name('news')->where($where)
            ->order('id', 'desc')->page($page, $limit)->select()->toArray();

        foreach ($list as &$item) {
            $item['NEWS_CONTENT'] = json_decode($item['NEWS_CONTENT'] ?? '', true) ?: [];
            $item['NEWS_PIC']     = json_decode($item['NEWS_PIC'] ?? '', true) ?: [];
        }
        unset($item);

        return $this->page($list, $total, $page, $limit);
    }

    public function add()
    {
        $p     = $this->params();
        $title = trim((string)($p['NEWS_TITLE'] ?? ''));
        if ($title === '') {
            return $this->fail('标题不能为空');
        }

        $id = Db::name('news')->insertGetId([
            'NEWS_TITLE'   => $title,
            'NEWS_DESC'    => (string)($p['NEWS_DESC'] ?? ''),
            'NEWS_CONTENT' => $this->toJson($p['NEWS_CONTENT'] ?? []),
            'NEWS_PIC'     => $this->toJson($p['NEWS_PIC'] ?? []),
            'NEWS_TYPE'    => (int)($p['NEWS_TYPE'] ?? 0),
            'NEWS_STATUS'  => (int)($p['NEWS_STATUS'] ?? 1),
            'NEWS_SORT'    => (int)($p['NEWS_SORT'] ?? 0),
            'add_time'     => time(),
            'edit_time'    => time(),
        ]);

        $this->writeLog('news/add', 'admin/news/add', $p);
        return $this->ok(['id' => $id], 'ok');
    }

    public function edit()
    {
        $p  = $this->params();
        $id = (int)($p['id'] ?? 0);
        if ($id <= 0 || !Db::name('news')->where('id', $id)->find()) {
            return $this->fail('公告不存在');
        }

        $intFields  = ['NEWS_TYPE', 'NEWS_STATUS', 'NEWS_SORT'];
        $jsonFields = ['NEWS_CONTENT', 'NEWS_PIC'];
        $strFields  = ['NEWS_TITLE', 'NEWS_DESC'];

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
        Db::name('news')->where('id', $id)->update($data);

        $this->writeLog('news/edit', 'admin/news/edit', $p);
        return $this->ok([], 'ok');
    }

    public function delete()
    {
        $p  = $this->params();
        $id = (int)($p['id'] ?? 0);
        if ($id <= 0) {
            return $this->fail('缺少 id');
        }

        Db::name('news')->where('id', $id)->delete();

        $this->writeLog('news/delete', 'admin/news/delete', $p);
        return $this->ok([], 'ok');
    }
}
