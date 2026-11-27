/**
 * 前端统一配置
 *
 * API 基地址策略：
 * - 生产构建默认使用正式域名 https://star.zsgylsupreme-group.cn
 * - 也可用 VITE_API_BASE 覆盖（结尾不要加 /）
 * - 开发环境留空 = 同源，便于本地调试
 *
 * 本地调试覆盖：登录页"接口地址"输入框保存到 localStorage，仅用于开发调试。
 * 生产构建会优先使用内置地址，忽略 localStorage 里的旧内网地址。
 */

// 生产默认地址；VITE_API_BASE 可覆盖
const DEFAULT_PROD_BASE = 'https://star.zsgylsupreme-group.cn';
const envBase = (import.meta.env.VITE_API_BASE || (import.meta.env.PROD ? DEFAULT_PROD_BASE : '')).replace(/\/+$/, '');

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
