<template>
  <div class="admin-pc admin-login-page">
    <div class="admin-login-box">
      <div class="admin-login-logo">拍店宝</div>
      <div class="admin-login-title">管理后台登录</div>

      <div class="admin-login-field">
        <label>管理员账号</label>
        <input v-model.trim="username" placeholder="请输入管理员账号" @keyup.enter="doLogin" />
      </div>
      <div class="admin-login-field">
        <label>管理员密码</label>
        <input v-model.trim="password" type="password" placeholder="请输入管理员密码" @keyup.enter="doLogin" />
      </div>

      <button class="admin-login-btn" :disabled="loading" @click="doLogin">
        {{ loading ? '登录中...' : '登 录' }}
      </button>
      <div class="admin-login-tip">默认账号 admin / 123456（以数据库为准）</div>
    </div>
  </div>
</template>

<script>
import { adminApi, setAdminToken, setAdminUser } from '../../admin/api';

export default {
  name: 'AdminLogin',
  data() {
    return { username: '', password: '', loading: false };
  },
  methods: {
    async doLogin() {
      if (!this.username || !this.password) {
        this.$toast('请输入账号密码');
        return;
      }
      this.loading = true;
      try {
        const res = await adminApi.login(this.username, this.password);
        setAdminToken(res.token && (res.token.token || res.token));
        setAdminUser(res.admin || null);
        this.$toast('登录成功');
        this.$router.replace(this.$route.query.redirect || '/admin/home');
      } catch (e) {
        // 已提示
      } finally {
        this.loading = false;
      }
    },
  },
};
</script>
