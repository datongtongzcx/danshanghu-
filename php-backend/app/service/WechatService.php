<?php

namespace app\service;

use think\facade\Cache;
use think\facade\Config;
use think\facade\Log;

/**
 * 微信小程序服务端接口封装
 * appid / secret / 接口地址统一从 config('wechat') 读取
 */
class WechatService
{
    private const CURL_OPTS = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
    ];

    private static function appid(): string
    {
        return (string)Config::get('wechat.appid', '');
    }

    private static function secret(): string
    {
        return (string)Config::get('wechat.secret', '');
    }

    /** js_code 换 openid / session_key / unionid */
    public static function code2Session($code)
    {
        $url = Config::get('wechat.login_url');
        $res = self::httpGet($url, [
            'appid'      => self::appid(),
            'secret'     => self::secret(),
            'js_code'    => $code,
            'grant_type' => 'authorization_code',
        ]);

        $data = json_decode($res, true);
        if (!$data || !empty($data['errcode']) || empty($data['openid'])) {
            Log::error('[wechat] code2Session fail: ' . $res);
            return null;
        }

        return [
            'openid'      => $data['openid'],
            'session_key' => $data['session_key'] ?? '',
            'unionid'     => $data['unionid'] ?? '',
        ];
    }

    /** cgi-bin/token，Cache 缓存 expires_in - 200 秒 */
    public static function accessToken()
    {
        $key   = Config::get('wechat.access_token_key', 'wx_access_token');
        $token = Cache::get($key);
        if ($token) {
            return $token;
        }

        $url = Config::get('wechat.token_url');
        $res = self::httpGet($url, [
            'grant_type' => 'client_credential',
            'appid'      => self::appid(),
            'secret'     => self::secret(),
        ]);

        $data = json_decode($res, true);
        if (!$data || !empty($data['errcode']) || empty($data['access_token'])) {
            Log::error('[wechat] accessToken fail: ' . $res);
            return null;
        }

        $ttl = max(1, (int)($data['expires_in'] ?? 7200) - 200);
        Cache::set($key, $data['access_token'], $ttl);

        return $data['access_token'];
    }

    /** 手机号快速验证：getPhoneNumber 的 code 换手机号 */
    public static function getPhoneNumber($code)
    {
        $token = self::accessToken();
        if (!$token) {
            return null;
        }

        $url = 'https://api.weixin.qq.com/wxa/business/getuserphonenumber?access_token=' . $token;
        $res = self::httpPostRaw($url, json_encode(['code' => (string)$code]), [
            'Content-Type: application/json',
        ]);
        if ($res === false) {
            return null;
        }

        $data = json_decode($res, true);
        if (!$data || !empty($data['errcode']) || empty($data['phone_info']['purePhoneNumber'])) {
            Log::error('[wechat] getPhoneNumber fail: ' . $res);
            return null;
        }

        return (string)$data['phone_info']['purePhoneNumber'];
    }

    /** 文本安全检测 v2：errcode=0 且 result.suggest=pass 才通过 */
    public static function msgSecCheck($openid, $content): bool
    {
        $token = self::accessToken();
        if (!$token) {
            return false;
        }

        $url = Config::get('wechat.msg_sec_check_url');
        $res = self::httpPost($url . '?access_token=' . $token, [
            'version' => 2,
            'openid'  => $openid,
            'scene'   => 2,
            'content' => $content,
        ]);

        $data = json_decode($res, true);
        if (!$data || ($data['errcode'] ?? -1) != 0) {
            Log::error('[wechat] msgSecCheck fail: ' . $res);
            return false;
        }
        return (($data['result']['suggest'] ?? '') === 'pass');
    }

    /** 图片安全检测：multipart 上传 media */
    public static function imgSecCheck($filePath, $openid): bool
    {
        $token = self::accessToken();
        if (!$token) {
            return false;
        }
        if (!is_file($filePath)) {
            Log::error('[wechat] imgSecCheck file not exist: ' . $filePath);
            return false;
        }

        $url = Config::get('wechat.img_sec_check_url');
        $url .= '?access_token=' . $token . '&openid=' . urlencode($openid);

        $res = self::httpPost($url, [
            'media' => new \CURLFile($filePath),
        ], false);

        $data = json_decode($res, true);
        if (!$data || ($data['errcode'] ?? -1) != 0) {
            Log::error('[wechat] imgSecCheck fail: ' . $res);
            return false;
        }
        if (isset($data['result']['suggest'])) {
            return $data['result']['suggest'] === 'pass';
        }
        return true;
    }

    /** 生成小程序码，返回二进制图片内容 */
    public static function getUnlimited($scene, $page, $width = 430)
    {
        $token = self::accessToken();
        if (!$token) {
            return null;
        }

        $url = Config::get('wechat.wxacode_url');
        $body = json_encode([
            'scene' => (string)$scene,
            'page'  => (string)$page,
            'width' => (int)$width,
        ], JSON_UNESCAPED_UNICODE);

        $res = self::httpPostRaw($url . '?access_token=' . $token, $body, [
            'Content-Type: application/json',
        ]);
        if ($res === false) {
            return null;
        }

        $json = json_decode($res, true);
        if (is_array($json) && isset($json['errcode'])) {
            Log::error('[wechat] getUnlimited fail: ' . $res);
            return null;
        }
        return $res;
    }

    private static function httpGet($url, $params = [])
    {
        if (!empty($params)) {
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($params);
        }
        $ch = curl_init();
        curl_setopt_array($ch, self::CURL_OPTS);
        curl_setopt($ch, CURLOPT_URL, $url);
        $res = curl_exec($ch);
        if ($res === false) {
            Log::error('[wechat] httpGet curl error: ' . curl_error($ch) . ' url=' . $url);
        }
        curl_close($ch);
        return $res;
    }

    private static function httpPost($url, $data = [], $json = true)
    {
        $ch = curl_init();
        curl_setopt_array($ch, self::CURL_OPTS);
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        if ($json) {
            $body = is_array($data) ? json_encode($data, JSON_UNESCAPED_UNICODE) : $data;
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        } else {
            $body = $data;
        }
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        $res = curl_exec($ch);
        if ($res === false) {
            Log::error('[wechat] httpPost curl error: ' . curl_error($ch) . ' url=' . $url);
        }
        curl_close($ch);
        return $res;
    }

    private static function httpPostRaw($url, $raw, $headers = [])
    {
        $ch = curl_init();
        curl_setopt_array($ch, self::CURL_OPTS);
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $raw);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $res = curl_exec($ch);
        if ($res === false) {
            Log::error('[wechat] httpPostRaw curl error: ' . curl_error($ch) . ' url=' . $url);
        }
        curl_close($ch);
        return $res;
    }
}
