<?php

namespace app\controller;

use app\service\WechatService;
use think\facade\Db;
use think\facade\Env;

class Upload extends Base
{
    private const IMG_EXT    = ['jpg', 'png'];
    private const VIDEO_EXT  = ['mp4'];
    private const IMG_MIME   = ['image/jpeg', 'image/png'];
    private const VIDEO_MIME = ['video/mp4', 'application/mp4', 'application/octet-stream'];

    private const IMG_MAX   = 5 * 1024 * 1024;   // 图片 < 5MB
    private const VIDEO_MAX = 50 * 1024 * 1024;  // 视频 < 50MB

    /**
     * 文件上传：wx.uploadFile -> POST upload/image
     * 支持 jpg/png/mp4，按年月分目录，返回相对路径 /uploads/202611/xxx.mp4
     */
    public function image()
    {
        if (!$this->userId()) {
            return $this->fail('未登录');
        }

        $file = request()->file('file');
        if (!$file) {
            return $this->fail('缺少上传文件');
        }

        $ext     = strtolower((string)$file->getOriginalExtension());
        $isVideo = in_array($ext, self::VIDEO_EXT, true);
        $isImg   = in_array($ext, self::IMG_EXT, true);
        if (!$isVideo && !$isImg) {
            return $this->fail('仅支持 jpg/png/mp4');
        }

        $size = (int)$file->getSize();
        if ($size <= 0) {
            return $this->fail('文件内容为空');
        }
        if ($isVideo && $size >= self::VIDEO_MAX) {
            return $this->fail('视频不能超过 50MB');
        }
        if ($isImg && $size >= self::IMG_MAX) {
            return $this->fail('图片不能超过 5MB');
        }

        $mime = strtolower((string)$file->getMime());
        $allowMime = $isVideo ? self::VIDEO_MIME : self::IMG_MIME;
        if ($mime !== '' && !in_array($mime, $allowMime, true)) {
            return $this->fail('文件类型不合法');
        }

        // 图片内容安全（mp4 不走 imgSecCheck）
        if ($isImg) {
            $check = (int)(Db::name('setup')->where('key', 'client_check_content')->value('value') ?: 0);
            if ($check === 1 && !WechatService::imgSecCheck($file->getPathname(), $this->openid())) {
                return $this->fail('图片未通过内容安全检测');
            }
        }

        // 按年月分目录：uploads/202611/
        $month = date('Ym');
        $dir   = public_path() . 'uploads/' . $month . '/';
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            return $this->fail('上传目录不可写');
        }

        $name  = date('dHis') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $saved = $file->move($dir, $name);
        if (!$saved) {
            return $this->fail('文件保存失败');
        }

        $path = '/uploads/' . $month . '/' . $name;
        $base = rtrim((string)Env::get('APP_URL', ''), '/') ?: request()->domain();

        $data = [
            'path' => $path,                 // 相对路径
            'url'  => $base . $path,         // 完整 URL（兼容原前端 transTempPics 读取 data.url）
            'ext'  => $ext,
            'size' => $size,
            'type' => $isVideo ? 2 : 1,      // 1=图片 2=视频，直接可用于 shop/submit 的 media[].type
        ];

        if ($isVideo) {
            // 优先取前端 formData 传的 duration，其次尝试服务器 ffprobe
            $p        = $this->params();
            $duration = (int)($p['duration'] ?? 0);
            if ($duration <= 0) {
                $duration = $this->probeDuration($dir . $name);
            }
            $data['duration'] = $duration;
            if ($duration <= 0) {
                $data['duration_hint'] = '服务器未安装 ffmpeg/ffprobe，无法读取视频时长；请在提交采集时由前端传入 duration（秒），范围 10-60';
            }
        }

        return $this->ok($data);
    }

    /** 用 ffprobe 读取视频时长（秒），无环境返回 0 */
    private function probeDuration($absPath)
    {
        if (!function_exists('shell_exec')) {
            return 0;
        }
        try {
            $cmd = 'ffprobe -v error -show_entries format=duration'
                 . ' -of default=noprint_wrappers=1:nokey=1 '
                 . escapeshellarg($absPath) . ' 2>/dev/null';
            $raw = @shell_exec($cmd);
            if ($raw === null || $raw === false) {
                return 0;
            }
            $sec = (float)trim($raw);
            return $sec > 0 ? (int)round($sec) : 0;
        } catch (\Throwable $e) {
            return 0;
        }
    }
}
