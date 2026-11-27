import { getAdminUser, adminApi } from './api';

export const ADMIN_ROLE_MENU_KEY = 'ADMIN_ROLE_MENUS';

let roleMenusCache = null;
let roleMenusPromise = null;

export function getCachedRoleMenus() {
  return roleMenusCache;
}

export function clearRoleMenusCache() {
  roleMenusCache = null;
  roleMenusPromise = null;
}

export const ADMIN_MENUS = [
  { key: 'home', title: '总览', path: '/admin/home' },
  { key: 'shop', title: '采集审核', path: '/admin/shop' },
  { key: 'withdraw', title: '财务打款', path: '/admin/withdraw' },
  { key: 'user', title: '用户管理', path: '/admin/user' },
  { key: 'score', title: '积分流水', path: '/admin/score' },
  { key: 'setup', title: '采集配置', path: '/admin/setup' },
  { key: 'account', title: '账号与角色', path: '/admin/account' },
  { key: 'agreement', title: '用户协议', path: '/admin/agreement' },
  { key: 'privacy', title: '隐私条款', path: '/admin/privacy' },
];

export const ROLE_OPTIONS = [
  { type: 1, name: '超级管理员' },
  { type: 0, name: '普通管理员' },
  { type: 2, name: '项目管理员' },
];

const ALL_KEYS = ADMIN_MENUS.map(m => m.key);

export function defaultRoleMenus() {
  return {
    1: ALL_KEYS.slice(),
    0: ['home', 'shop', 'withdraw', 'user', 'agreement', 'privacy'],
    2: ['home', 'shop', 'score', 'setup', 'agreement', 'privacy'],
  };
}

export function normalizeRoleMenus(data) {
  const defaults = defaultRoleMenus();
  if (!data || typeof data !== 'object') return defaults;

  const out = {};
  ROLE_OPTIONS.forEach(r => {
    const key = String(r.type);
    const val = data[key] !== undefined ? data[key] : (data[r.type] !== undefined ? data[r.type] : defaults[key]);
    if (Array.isArray(val)) {
      out[key] = val.filter(k => ALL_KEYS.indexOf(k) >= 0);
    } else if (typeof val === 'string' && val !== '') {
      out[key] = val.split(',').map(k => k.trim()).filter(k => ALL_KEYS.indexOf(k) >= 0);
    } else {
      out[key] = defaults[key].slice();
    }
  });

  // 超级管理员始终拥有全部菜单
  out['1'] = ALL_KEYS.slice();
  return out;
}

export function currentRole() {
  const admin = getAdminUser();
  return admin && admin.ADMIN_TYPE !== undefined ? Number(admin.ADMIN_TYPE) : 0;
}

export function currentRoleKey() {
  return String(currentRole());
}

export function filterMenusByRole(menus, roleMenus, role) {
  const conf = normalizeRoleMenus(roleMenus);
  const keys = conf[String(role === undefined ? currentRole() : role)] || [];
  return menus.filter(m => keys.indexOf(m.key) >= 0);
}

export function hasMenuPermission(menuKey, roleMenus, role) {
  if (!menuKey) return true;
  const conf = normalizeRoleMenus(roleMenus);
  const keys = conf[String(role === undefined ? currentRole() : role)] || [];
  return keys.indexOf(menuKey) >= 0;
}

export async function loadRoleMenus(force = false) {
  if (roleMenusCache && !force) return roleMenusCache;
  if (roleMenusPromise) return roleMenusPromise;

  roleMenusPromise = (async () => {
    try {
      const res = await adminApi.setupGet({ silent: true });
      const raw = res && res[ADMIN_ROLE_MENU_KEY];
      let data = defaultRoleMenus();
      if (raw) {
        if (typeof raw === 'string') {
          try { data = JSON.parse(raw); } catch (e) { data = defaultRoleMenus(); }
        } else {
          data = raw;
        }
      }
      roleMenusCache = normalizeRoleMenus(data);
      return roleMenusCache;
    } catch (e) {
      roleMenusCache = defaultRoleMenus();
      return roleMenusCache;
    } finally {
      roleMenusPromise = null;
    }
  })();

  return roleMenusPromise;
}

export async function saveRoleMenus(data) {
  const normalized = normalizeRoleMenus(data);
  await adminApi.setupSave({ key: ADMIN_ROLE_MENU_KEY, value: normalized });
  clearRoleMenusCache();
  return normalized;
}
