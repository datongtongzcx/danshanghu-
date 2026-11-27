/**
 * 前端统一配置
 *
 * API 基地址策略：
 * - 前后端同域部署（当前情况）：VITE_API_BASE 留空，请求使用相对路径 /xxx，天然无跨域
 * - 后端独立域名：在 .env.production 中填写完整地址，如 https://api.example.com（结尾不要加 /）
 *
 * 本地调试覆盖：登录页"接口地址"输入框保存到 localStorage，仅用于开发调试。
 * 使用独立 key，避免旧版本残留的内网地址（如 http://192.168.100.56）继续生效。
 */

// 构建时注入；未配置时为空字符串 = 同源
const envBase = (import.meta.env.VITE_API_BASE || '').replace(/\/+$/, '');

// 新版 key（旧 key: takephoto_h5_api_base 已废弃）
const BASE_KEY = 'takephoto_api_base_v2';
const LEGACY_BASE_KEY = 'takephoto_h5_api_base';

export const API_BASE = envBase;

/** 获取当前 API 基地址：构建配置优先，其次调试覆盖，最后同源 */
export function getBaseUrl() {
  if (API_BASE) return API_BASE;
  return (localStorage.getItem(BASE_KEY) || '').replace(/\/+$/, '');
}

/** 保存调试用 API 基地址（留空即恢复同源） */
export function setBaseUrl(url) {
  const value = (url || '').replace(/\/+$/, '');
  if (value) localStorage.setItem(BASE_KEY, value);
  else localStorage.removeItem(BASE_KEY);
}

/** 清除 API 地址覆盖，恢复同源（含清理旧版残留） */
export function clearBaseUrl() {
  localStorage.removeItem(BASE_KEY);
  localStorage.removeItem(LEGACY_BASE_KEY);
}
