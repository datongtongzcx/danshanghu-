<?php

namespace app\controller\admin;

use think\facade\Db;

/** 活动 CRUD + 报名列表 + 审核 */
class Activity extends Base
{
    public function list()
    {
        $p     = $this->params();
        $page  = max(1, (int)($p['page'] ?? 1));
        $limit = min(50, max(1, (int)($p['limit'] ?? 10)));

        $where = [];
        if (($p['ACTIVITY_STATUS'] ?? '') !== '') {
            $where[] = ['ACTIVITY_STATUS', '=', (int)$p['ACTIVITY_STATUS']];
        }

        $total = Db::name('activity')->where($where)->count();
        $list  = Db::name('activity')->where($where)
            ->order('id', 'desc')->page($page, $limit)->select()->toArray();

        foreach ($list as &$item) {
            $item['ACTIVITY_OBJ'] = json_decode($item['ACTIVITY_OBJ'] ?? '', true) ?: [];
            $item['ACTIVITY_PIC'] = json_decode($item['ACTIVITY_PIC'] ?? '', true) ?: [];
        }
        unset($item);

        return $this->page($list, $total, $page, $limit);
    }

    public function add()
    {
        $p     = $this->params();
        $title = trim((string)($p['ACTIVITY_TITLE'] ?? ''));
        if ($title === '') {
            return $this->fail('标题不能为空');
        }

        $start = (int)($p['ACTIVITY_START'] ?? 0);
        $id = Db::name('activity')->insertGetId([
            'ACTIVITY_TITLE'     => $title,
            'ACTIVITY_DESC'      => (string)($p['ACTIVITY_DESC'] ?? ''),
            'ACTIVITY_OBJ'       => $this->toJson($p['ACTIVITY_OBJ'] ?? []),
            'ACTIVITY_PIC'       => $this->toJson($p['ACTIVITY_PIC'] ?? []),
            'ACTIVITY_START'     => $start,
            'ACTIVITY_END'       => (int)($p['ACTIVITY_END'] ?? 0),
            'ACTIVITY_START_DAY' => (string)($p['ACTIVITY_START_DAY'] ?? ($start ? date('Y-m-d', $start) : '')),
            'ACTIVITY_ADD_MONTH' => (string)($p['ACTIVITY_ADD_MONTH'] ?? ($start ? date('Y-m', $start) : '')),
            'join_cnt'           => 0,
            'join_limit'         => (int)($p['join_limit'] ?? 0),
            'score_reward'       => (int)($p['score_reward'] ?? 0),
            'ACTIVITY_STATUS'    => (int)($p['ACTIVITY_STATUS'] ?? 1),
            'ACTIVITY_SORT'      => (int)($p['ACTIVITY_SORT'] ?? 0),
            'add_time'           => time(),
            'edit_time'          => time(),
        ]);

        $this->writeLog('activity/add', 'admin/activity/add', $p);
        return $this->ok(['id' => $id], 'ok');
    }

    public function edit()
    {
        $p  = $this->params();
        $id = (int)($p['id'] ?? 0);
        if ($id <= 0 || !Db::name('activity')->where('id', $id)->find()) {
            return $this->fail('活动不存在');
        }

        $intFields  = ['ACTIVITY_START', 'ACTIVITY_END', 'join_limit', 'score_reward', 'ACTIVITY_STATUS', 'ACTIVITY_SORT'];
        $jsonFields = ['ACTIVITY_OBJ', 'ACTIVITY_PIC'];
        $strFields  = ['ACTIVITY_TITLE', 'ACTIVITY_DESC', 'ACTIVITY_START_DAY', 'ACTIVITY_ADD_MONTH'];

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
        Db::name('activity')->where('id', $id)->update($data);

        $this->writeLog('activity/edit', 'admin/activity/edit', $p);
        return $this->ok([], 'ok');
    }

    public function delete()
    {
        $p  = $this->params();
        $id = (int)($p['id'] ?? 0);
        if ($id <= 0) {
            return $this->fail('缺少 id');
        }

        Db::name('activity')->where('id', $id)->delete();

        $this->writeLog('activity/delete', 'admin/activity/delete', $p);
        return $this->ok([], 'ok');
    }

    /** 报名记录列表：status / activity_id 筛选 */
    public function joinList()
    {
        $p     = $this->params();
        $page  = max(1, (int)($p['page'] ?? 1));
        $limit = min(50, max(1, (int)($p['limit'] ?? 10)));

        $where = [];
        if (($p['status'] ?? '') !== '') {
            $where[] = ['status', '=', (int)$p['status']];
        }
        if (($p['activity_id'] ?? '') !== '') {
            $where[] = ['activity_id', '=', (int)$p['activity_id']];
        }

        $total = Db::name('activity_join')->where($where)->count();
        $list  = Db::name('activity_join')->where($where)
            ->order('id', 'desc')->page($page, $limit)->select()->toArray();

        $ids    = array_unique(array_column($list, 'activity_id'));
        $titles = $ids
            ? Db::name('activity')->whereIn('id', $ids)->column('ACTIVITY_TITLE', 'id')
            : [];

        foreach ($list as &$item) {
            $item['activity_title'] = $titles[$item['activity_id']] ?? '';
            $item['form_data']      = json_decode($item['form_data'] ?? '', true) ?: [];
        }
        unset($item);

        return $this->page($list, $total, $page, $limit);
    }

    /** 审核报名：改 status(0待审/1通过/9驳回) + audit_time + remark */
    public function audit()
    {
        $p      = $this->params();
        $id     = (int)($p['id'] ?? 0);
        $status = (int)($p['status'] ?? -1);
        if ($id <= 0 || !in_array($status, [0, 1, 9], true)) {
            return $this->fail('参数错误');
        }
        if (!Db::name('activity_join')->where('id', $id)->find()) {
            return $this->fail('报名记录不存在');
        }

        Db::name('activity_join')->where('id', $id)->update([
            'status'     => $status,
            'audit_time' => time(),
            'remark'     => (string)($p['remark'] ?? ''),
        ]);

        $this->writeLog('activity/audit', 'admin/activity/audit', $p);
        return $this->ok([], 'ok');
    }
}
