import { getBaseUrl, setBaseUrl, clearBaseUrl } from '../config';

export { getBaseUrl, setBaseUrl, clearBaseUrl };

const TOKEN_KEY = 'takephoto_h5_token';
const USER_KEY = 'takephoto_h5_user';

export function getToken() {
  return localStorage.getItem(TOKEN_KEY) || '';
}

export function setToken(token) {
  if (token) localStorage.setItem(TOKEN_KEY, token);
  else localStorage.removeItem(TOKEN_KEY);
}

export function getUser() {
  try {
    return JSON.parse(localStorage.getItem(USER_KEY) || 'null');
  } catch (e) {
    return null;
  }
}

export function setUser(user) {
  if (user) localStorage.setItem(USER_KEY, JSON.stringify(user));
  else localStorage.removeItem(USER_KEY);
}

export function isLogin() {
  return !!getToken();
}

function toast(msg) {
  if (typeof window !== 'undefined' && window.__h5Toast) window.__h5Toast(msg);
}

export async function request(path, options = {}) {
  const { method = 'GET', data, body, auth = true, loading = false } = options;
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

  if (auth && getToken()) headers.token = getToken();

  let url = getBaseUrl().replace(/\/+$/, '') + '/' + path.replace(/^\/+/, '');
  if (method === 'GET' && data && !(data instanceof FormData)) {
    const query = new URLSearchParams(data).toString();
    if (query) url += '?' + query;
  }

  let res;
  try {
    res = await fetch(url, { method, headers, body: payload });
  } catch (e) {
    toast('网络异常，无法连接服务器');
    throw e;
  }
  let result;
  try {
    result = await res.json();
  } catch (e) {
    toast('接口返回格式异常（HTTP ' + res.status + '），请检查 API 地址');
    throw new Error('接口返回格式异常，请检查 API 地址');
  }

  if (result.code !== 0) {
    toast(result.msg || '请求失败');
    const err = new Error(result.msg || '请求失败');
    err.code = result.code;
    err.result = result;
    throw err;
  }
  return result.data;
}

export const api = {
  login: (phone) => request('passport/loginPhone', { method: 'POST', data: { phone }, auth: false }),
  userInfo: () => request('user/info'),
  getPayInfo: () => request('user/getPayInfo'),
  savePayInfo: (data) => request('user/savePayInfo', { method: 'POST', data }),
  uploadImage: (file) => {
    const fd = new FormData();
    fd.append('file', file);
    return request('upload/image', { method: 'POST', body: fd });
  },
  submitShop: (data) => request('shop/submit', { method: 'POST', data }),
  shopMyList: (params) => request('shop/myList', { data: params }),
  homeList: () => request('home/list', { auth: false }),
  setupGet: (key) => request('home/setup_get', { data: { key }, auth: false }),
  geocode: (lat, lng) => request('home/geocode', { data: { lat, lng }, auth: false }),
  newsList: (params) => request('news/list', { data: params, auth: false }),
};
