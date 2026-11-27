<template>
  <div class="page login-page">
    <div class="brand">拍店宝</div>
    <div class="subtitle">文明随手拍 · 采集赚钱</div>

    <div class="card">
      <div class="card-title">手机号登录</div>
      <input v-model.trim="phone" type="tel" maxlength="11" placeholder="请输入手机号" />
      <div class="tip">首次登录将自动创建体验账号，无需验证码</div>
      <button class="btn-block" style="margin-top:14px" :disabled="loading" @click="doLogin">
        {{ loading ? '登录中...' : '登录 / 注册' }}
      </button>
      <div class="agreement-links">登录即代表同意<router-link to="/agreement">《用户使用协议》</router-link>和<router-link to="/privacy">《隐私政策》</router-link></div>
    </div>

    <div class="card">
      <div class="card-title">接口地址（测试用）</div>
      <input v-model="baseUrl" placeholder="留空表示与当前页面同源" />
      <div class="tip">前后端同域部署无需填写。仅在后端为独立域名时才填完整地址。</div>
      <div style="display:flex;gap:10px;margin-top:10px">
        <button class="btn-ghost" @click="saveBase">保存地址</button>
        <button class="btn-ghost" @click="resetBase">恢复同源</button>
      </div>
    </div>
  </div>
</template>

<script>
import { api, setToken, setUser, getBaseUrl, setBaseUrl, clearBaseUrl } from '../api';

export default {
  name: 'Login',
  data() {
    return { phone: '', baseUrl: getBaseUrl(), loading: false };
  },
  methods: {
    saveBase() {
      setBaseUrl(this.baseUrl.trim());
      this.baseUrl = getBaseUrl();
      this.$toast('接口地址已保存');
    },
    resetBase() {
      clearBaseUrl();
      this.baseUrl = getBaseUrl();
      this.$toast('已恢复同源，请刷新页面');
    },
    async doLogin() {
      if (!/^1\d{10}$/.test(this.phone)) {
        this.$toast('请输入正确的手机号');
        return;
      }
      this.loading = true;
      try {
        const res = await api.login(this.phone);
        setToken(res.token && (res.token.token || res.token));
        setUser(res.user || null);
        this.$toast('登录成功');
        const redirect = this.$route.query.redirect || '/home';
        this.$router.replace(redirect);
      } catch (e) {
        // 错误提示已由 request 弹出
      } finally {
        this.loading = false;
      }
    },
  },
};
</script>

<style scoped>
.login-page { padding-top: 70px; }
.brand { text-align: center; font-size: 34px; font-weight: 800; color: var(--primary); }
.subtitle { text-align: center; color: var(--muted); margin: 6px 0 30px; }
.agreement-links { margin-top: 12px; text-align: center; font-size: 12px; color: var(--muted); }
.agreement-links a { color: var(--primary); text-decoration: none; }
</style>
