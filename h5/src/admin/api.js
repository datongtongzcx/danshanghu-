import { getBaseUrl, clearBaseUrl } from '../config';

export { getBaseUrl, clearBaseUrl };

const ADMIN_TOKEN_KEY = 'takephoto_h5_admin_token';
const ADMIN_USER_KEY = 'takephoto_h5_admin_user';

export function getAdminToken() {
  return localStorage.getItem(ADMIN_TOKEN_KEY) || '';
}

export function setAdminToken(token) {
  if (token) localStorage.setItem(ADMIN_TOKEN_KEY, token);
  else localStorage.removeItem(ADMIN_TOKEN_KEY);
}

export function getAdminUser() {
  try {
    return JSON.parse(localStorage.getItem(ADMIN_USER_KEY) || 'null');
  } catch (e) {
    return null;
  }
}

export function setAdminUser(user) {
  if (user) localStorage.setItem(ADMIN_USER_KEY, JSON.stringify(user));
  else localStorage.removeItem(ADMIN_USER_KEY);
}

export function isAdminLogin() {
  return !!getAdminToken();
}

function toast(msg) {
  if (typeof window !== 'undefined' && window.__h5Toast) window.__h5Toast(msg);
}

export async function adminRequest(path, options = {}) {
  const { method = 'GET', data, body, silent = false } = options;
  const headers = {};
  let payload = body;

  if (data !== undefined && body === undefined) {
    if (data instanceof FormData) {
      payload = data;
    } else {
      headers['Content-Type'] = 'application/json';
      payload = JSON.stringify(data);
    }
  }

  if (getAdminToken()) headers.token = getAdminToken();

  let url = getBaseUrl().replace(/\/+$/, '') + '/' + path.replace(/^\/+/, '');
  if (method === 'GET' && data && !(data instanceof FormData)) {
    const query = new URLSearchParams(data).toString();
    if (query) url += '?' + query;
  }

  let res;
  try {
    res = await fetch(url, { method, headers, body: payload });
  } catch (e) {
    console.error('[adminRequest] 请求失败:', url, e);
    if (!silent) toast('网络异常，无法连接服务器');
    throw e;
  }
  let result;
  try {
    result = await res.json();
  } catch (e) {
    console.error('[adminRequest] 返回格式异常:', url, 'HTTP', res.status);
    if (!silent) toast('接口返回格式异常（HTTP ' + res.status + '），请检查 API 地址');
    throw new Error('接口返回格式异常，请检查 API 地址');
  }

  if (result.code !== 0) {
    if (!silent) toast(result.msg || '请求失败');
    const err = new Error(result.msg || '请求失败');
    err.code = result.code;
    if (result.code === -1 && /未登录|过期/.test(result.msg || '')) {
      setAdminToken('');
      setAdminUser(null);
    }
    throw err;
  }
  return result.data;
}

export const adminApi = {
  login: (username, password) => adminRequest('api/admin/login', { method: 'POST', data: { username, password } }),
  info: () => adminRequest('api/admin/info'),
  shopList: (params) => adminRequest('api/admin/shop/list', { data: params }),
  shopDetail: (id) => adminRequest('api/admin/shop/detail', { data: { id } }),
  shopAudit: (data) => adminRequest('api/admin/shop/audit', { method: 'POST', data }),
  shopDelete: (id) => adminRequest('api/admin/shop/delete', { method: 'POST', data: { id } }),
  withdrawList: (params) => adminRequest('api/admin/shop/withdrawList', { data: params }),
  markPaid: (id) => adminRequest('api/admin/shop/markPaid', { method: 'POST', data: { id } }),
  userList: (params) => adminRequest('api/admin/user/list', { data: params }),
  userSetStatus: (id, status) => adminRequest('api/admin/user/set_status', { method: 'POST', data: { id, USER_STATUS: status } }),
  userAdjustScore: (id, score, remark) => adminRequest('api/admin/user/adjust_score', { method: 'POST', data: { id, score, remark } }),
  scoreList: (params) => adminRequest('api/admin/score/list', { data: params }),
  scoreAdjust: (userId, score, remark) => adminRequest('api/admin/score/adjust', { method: 'POST', data: { user_id: userId, score, remark } }),
  adminList: (params) => adminRequest('api/admin/admin/list', { data: params }),
  adminAdd: (data) => adminRequest('api/admin/admin/add', { method: 'POST', data }),
  adminEdit: (data) => adminRequest('api/admin/admin/edit', { method: 'POST', data }),
  adminDelete: (id) => adminRequest('api/admin/admin/delete', { method: 'POST', data: { id } }),
  setupGet: (options) => adminRequest('api/admin/setup/get', options),
  setupSave: (data) => adminRequest('api/admin/setup/save', { method: 'POST', data }),
  saveShopConfig: (data) => adminRequest('api/admin/setup/save_shop_config', { method: 'POST', data }),
};
