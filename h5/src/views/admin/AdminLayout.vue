<template>
  <div class="admin-pc admin-layout">
    <aside class="admin-side">
      <div class="admin-side-logo">拍店宝<span>管理后台</span></div>
      <nav class="admin-side-nav">
        <router-link v-for="menu in menus" :key="menu.key" :to="menu.path">{{ menu.title }}</router-link>
      </nav>
    </aside>

    <section class="admin-main">
      <header class="admin-header">
        <div class="admin-header-title">拍店宝管理后台</div>
        <div class="admin-header-user">
          {{ admin ? admin.ADMIN_NAME : '管理员' }}
          <a href="javascript:;" @click="logout">退出登录</a>
        </div>
      </header>
      <main class="admin-content">
        <router-view />
      </main>
    </section>
  </div>
</template>

<script>
import { adminApi, getAdminUser, setAdminToken, setAdminUser } from '../../admin/api';
import { ADMIN_MENUS, loadRoleMenus, filterMenusByRole } from '../../admin/permission';

export default {
  name: 'AdminLayout',
  data() {
    return { admin: getAdminUser(), menus: [] };
  },
  async mounted() {
    try {
      const info = await adminApi.info();
      if (info) {
        this.admin = info;
        setAdminUser(info);
      }
    } catch (e) { /* 已提示 */ }
    await this.refreshMenus();
  },
  methods: {
    async refreshMenus() {
      const roleMenus = await loadRoleMenus();
      this.menus = filterMenusByRole(ADMIN_MENUS, roleMenus, this.admin ? this.admin.ADMIN_TYPE : 0);
    },
    logout() {
      if (!window.confirm('确定退出管理后台吗？')) return;
      setAdminToken('');
      setAdminUser(null);
      this.$router.replace('/admin/login');
    },
  },
};
</script>
