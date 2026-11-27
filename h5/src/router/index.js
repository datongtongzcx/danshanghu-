import { createRouter, createWebHashHistory } from 'vue-router';
import { isLogin } from '../api';
import Login from '../views/Login.vue';
import Home from '../views/Home.vue';
import Pay from '../views/Pay.vue';
import My from '../views/My.vue';
import MapView from '../views/Map.vue';
import ShopRecords from '../views/ShopRecords.vue';
import Privacy from '../views/Privacy.vue';
import Agreement from '../views/Agreement.vue';
import adminRoutes, { adminGuard } from '../admin/router';

const routes = [
  ...adminRoutes,
  {
    path: '/',
    redirect: function () {
      return typeof window !== 'undefined' && window.location.pathname.indexOf('/admin') >= 0
        ? '/admin/login'
        : '/home';
    },
  },
  { path: '/login', name: 'login', component: Login, meta: { public: true } },
  { path: '/privacy', name: 'privacy', component: Privacy, meta: { public: true } },
  { path: '/agreement', name: 'agreement', component: Agreement, meta: { public: true } },
  { path: '/home', name: 'home', component: Home },
  { path: '/pay', name: 'pay', component: Pay },
  { path: '/my', name: 'my', component: My },
  { path: '/map', name: 'map', component: MapView },
  { path: '/shop-records', name: 'shopRecords', component: ShopRecords },
];

const router = createRouter({
  history: createWebHashHistory(),
  routes,
});

router.beforeEach(async (to, from, next) => {
  if (to.path.indexOf('/admin') === 0) {
    const ok = await adminGuard(to, next);
    if (ok) next();
    return;
  }
  if (!to.meta.public && !isLogin()) {
    next({ path: '/login', query: { redirect: to.fullPath } });
    return;
  }
  next();
});

export default router;
