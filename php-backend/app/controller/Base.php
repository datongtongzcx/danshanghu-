<?php

namespace app\controller;

use think\facade\Request;

/**
 * 控制器基类：统一返回格式 + 请求解析
 * 成功 {code:0, data:..., msg:'ok'}  失败 {code:-1, data:null, msg:'...'}
 */
class Base
{
    protected function ok($data = [], $msg = 'ok')
    {
        return json(['code' => 0, 'data' => $data, 'msg' => $msg]);
    }

    protected function fail($msg = 'fail', $code = -1)
    {
        return json(['code' => $code, 'data' => null, 'msg' => $msg]);
    }

    protected function page($list, $total, $page, $limit)
    {
        return $this->ok([
            'list'  => $list,
            'total' => $total,
            'page'  => $page,
            'limit' => $limit,
        ]);
    }

    // 由 ApiAuth 注入
    protected function userId()
    {
        return request()->uid ?? 0;
    }

    protected function openid()
    {
        return request()->openid ?? '';
    }

    protected function user()
    {
        return request()->user ?? null;
    }

    // 由 AdminAuth 注入
    protected function adminId()
    {
        return request()->adminId ?? 0;
    }

    protected function admin()
    {
        return request()->admin ?? null;
    }

    /**
     * 获取参数，兼容前端把业务参数包在 {data:{...}} 的结构
     */
    protected function params($keys = null)
    {
        $all = Request::param();

        // 兼容浏览器 H5 的 JSON 请求体
        // ThinkPHP 在构造 Request 时已读取 php://input，这里必须从框架缓存中取
        $raw = Request::getInput();
        if ($raw !== '' && $raw !== false && $raw !== null) {
            $json = json_decode($raw, true);
            if (is_array($json)) {
                $all = array_merge($all, $json);
            }
        }

        if (isset($all['data']) && is_array($all['data'])) {
            $all = $all['data'];
        }
        if (empty($keys)) {
            return $all;
        }
        $out = [];
        foreach ((array)$keys as $k) {
            $out[$k] = $all[$k] ?? null;
        }
        return $out;
    }
}
