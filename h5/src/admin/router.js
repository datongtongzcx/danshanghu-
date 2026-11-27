import { isAdminLogin } from './api';
import { hasMenuPermission, getCachedRoleMenus } from './permission';
import AdminLayout from '../views/admin/AdminLayout.vue';
import AdminLogin from '../views/admin/AdminLogin.vue';
import AdminHome from '../views/admin/AdminHome.vue';
import AdminShop from '../views/admin/AdminShop.vue';
import AdminWithdraw from '../views/admin/AdminWithdraw.vue';
import AdminUser from '../views/admin/AdminUser.vue';
import AdminScore from '../views/admin/AdminScore.vue';
import AdminSetup from '../views/admin/AdminSetup.vue';
import AdminAccount from '../views/admin/AdminAccount.vue';
import AdminPrivacy from '../views/admin/AdminPrivacy.vue';
import AdminAgreement from '../views/admin/AdminAgreement.vue';

const routes = [
  { path: '/admin/login', name: 'adminLogin', component: AdminLogin, meta: { adminPublic: true } },
  {
    path: '/admin',
    component: AdminLayout,
    meta: { admin: true },
    children: [
      { path: '', redirect: '/admin/home' },
      { path: 'home', name: 'adminHome', component: AdminHome, meta: { menu: 'home' } },
      { path: 'shop', name: 'adminShop', component: AdminShop, meta: { menu: 'shop' } },
      { path: 'withdraw', name: 'adminWithdraw', component: AdminWithdraw, meta: { menu: 'withdraw' } },
      { path: 'user', name: 'adminUser', component: AdminUser, meta: { menu: 'user' } },
      { path: 'score', name: 'adminScore', component: AdminScore, meta: { menu: 'score' } },
      { path: 'setup', name: 'adminSetup', component: AdminSetup, meta: { menu: 'setup' } },
      { path: 'account', name: 'adminAccount', component: AdminAccount, meta: { menu: 'account' } },
      { path: 'agreement', name: 'adminAgreement', component: AdminAgreement, meta: { menu: 'agreement' } },
      { path: 'privacy', name: 'adminPrivacy', component: AdminPrivacy, meta: { menu: 'privacy' } },
    ],
  },
];

export default routes;

export async function adminGuard(to, next) {
  if (to.meta && to.meta.admin && !isAdminLogin()) {
    next({ path: '/admin/login', query: { redirect: to.fullPath } });
    return false;
  }

  if (to.meta && to.meta.menu && isAdminLogin()) {
    const roleMenus = getCachedRoleMenus();
    if (roleMenus && !hasMenuPermission(to.meta.menu, roleMenus)) {
      next({ path: '/admin/home' });
      return false;
    }
  }

  return true;
}
