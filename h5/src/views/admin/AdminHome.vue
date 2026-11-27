<template>
  <div class="admin-pc">
    <h1 class="admin-page-title">后台总览</h1>

    <div class="admin-stats">
      <div class="admin-stat-card">
        <div class="admin-stat-label">待审核采集</div>
        <div class="admin-stat-value">{{ pendingShop }}</div>
      </div>
      <div class="admin-stat-card">
        <div class="admin-stat-label">待打款</div>
        <div class="admin-stat-value">{{ pendingWithdraw }}</div>
      </div>
      <div class="admin-stat-card">
        <div class="admin-stat-label">用户总数</div>
        <div class="admin-stat-value">{{ totalUser }}</div>
      </div>
    </div>

    <div class="admin-card" style="margin-top:16px">
      <div class="admin-card-title">快捷入口</div>
      <div class="admin-quick">
        <router-link to="/admin/shop"><b>采集审核</b><span>审核用户提交的店铺采集与发放余额</span></router-link>
        <router-link to="/admin/withdraw"><b>财务打款</b><span>查看待打款记录并标记已打款</span></router-link>
        <router-link to="/admin/user"><b>用户管理</b><span>禁用/启用用户，调整积分</span></router-link>
        <router-link to="/admin/score"><b>积分流水</b><span>查看积分与余额变动记录</span></router-link>
        <router-link to="/admin/setup"><b>采集配置</b><span>设置采集奖励积分与基准坐标</span></router-link>
        <a href="/h5/" target="_blank"><b>用户体验版</b><span>在新窗口打开 H5 体验版</span></a>
      </div>
    </div>
  </div>
</template>

<script>
import { adminApi } from '../../admin/api';

export default {
  name: 'AdminHome',
  data() {
    return { pendingShop: 0, pendingWithdraw: 0, totalUser: 0 };
  },
  async mounted() {
    try {
      const shop = await adminApi.shopList({ page: 1, limit: 1, status: 0 });
      this.pendingShop = shop.total || 0;
    } catch (e) { /* 已提示 */ }
    try {
      const withdraw = await adminApi.withdrawList({ page: 1, limit: 1, status: 0 });
      this.pendingWithdraw = withdraw.total || 0;
    } catch (e) { /* 已提示 */ }
    try {
      const user = await adminApi.userList({ page: 1, limit: 1 });
      this.totalUser = user.total || 0;
    } catch (e) { /* 已提示 */ }
  },
};
</script>
