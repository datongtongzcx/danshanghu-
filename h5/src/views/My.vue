<template>
  <div>
    <div class="topbar"><span class="title">个人中心</span></div>
    <div class="page">
      <div class="card">
        <div class="card-title">{{ user ? (user.USER_NAME || user.USER_MOBILE) : '未登录' }}</div>
        <div class="row">
          <div class="grow">
            <div class="tip">可提现余额</div>
            <div style="font-size:26px;font-weight:800;color:var(--primary)">¥ {{ balance }}</div>
          </div>
          <div class="grow">
            <div class="tip">可用积分</div>
            <div style="font-size:26px;font-weight:800;color:var(--primary)">{{ score }}</div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-title">功能</div>
        <div class="row" style="padding:10px 0;border-bottom:1px solid #f0f0f0" @click="$router.push('/home')">📷 去发帖采集 <span class="grow"></span>›</div>
        <div class="row" style="padding:10px 0;border-bottom:1px solid #f0f0f0" @click="$router.push('/map')">🗺️ 已拍地图 <span class="grow"></span>›</div>
        <div class="row" style="padding:10px 0;border-bottom:1px solid #f0f0f0" @click="$router.push('/shop-records')">📋 提交记录 <span class="grow"></span>›</div>
        <div class="row" style="padding:10px 0;border-bottom:1px solid #f0f0f0" @click="$router.push('/agreement')">📄 用户使用协议 <span class="grow"></span>›</div>
        <div class="row" style="padding:10px 0;border-bottom:1px solid #f0f0f0" @click="$router.push('/privacy')">🔒 隐私政策 <span class="grow"></span>›</div>
        <div class="row" style="padding:10px 0" @click="$router.push('/pay')">💰 收款信息 <span class="grow"></span>›</div>
      </div>

      <button class="btn-block btn-ghost" @click="logout">退出登录</button>
      <div style="height:70px"></div>
    </div>

    <div class="tabbar">
      <router-link to="/home">📷 发帖</router-link>
      <router-link to="/map">🗺️ 地图</router-link>
      <router-link to="/my" class="active">👤 我的</router-link>
    </div>
  </div>
</template>

<script>
import { api, getUser, setToken, setUser } from '../api';

export default {
  name: 'My',
  data() {
    return { user: getUser(), balance: '0.00', score: 0 };
  },
  async mounted() {
    try {
      const info = await api.userInfo();
      if (info) {
        this.user = info;
        this.balance = Number(info.USER_BALANCE || 0).toFixed(2);
        this.score = Number(info.score || 0);
      }
    } catch (e) { /* 已提示 */ }
  },
  methods: {
    logout() {
      if (!window.confirm('确定退出登录吗？')) return;
      setToken('');
      setUser(null);
      this.$router.replace('/login');
    },
  },
};
</script>
