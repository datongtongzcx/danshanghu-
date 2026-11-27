<template>
  <div class="admin-pc">
    <h1 class="admin-page-title">用户管理</h1>

    <div class="admin-toolbar">
      <select v-model="status">
        <option value="">全部状态</option>
        <option value="0">待审</option>
        <option value="1">正常</option>
        <option value="8">未通过</option>
        <option value="9">禁用</option>
      </select>
      <input v-model.trim="keyword" placeholder="昵称/手机号/openid" @keyup.enter="load(1)" />
      <button @click="load(1)">查询</button>
      <span class="admin-tip">共 {{ total }} 人</span>
    </div>

    <table class="admin-table">
      <thead>
        <tr>
          <th style="width:60px">ID</th>
          <th>用户</th>
          <th>手机号</th>
          <th style="width:90px">状态</th>
          <th style="width:120px">可用积分</th>
          <th style="width:120px">总积分</th>
          <th style="width:120px">已用积分</th>
          <th style="width:180px">操作</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="item in list" :key="item.id">
          <td>{{ item.id }}</td>
          <td>{{ item.USER_NAME || ('用户#' + item.id) }}</td>
          <td>{{ item.USER_MOBILE || '-' }}</td>
          <td :class="'admin-status-' + item.USER_STATUS">{{ statusText(item.USER_STATUS) }}</td>
          <td>{{ item.score }}</td>
          <td>{{ item.USER_SCORE_TOTAL }}</td>
          <td>{{ item.USER_SCORE_USED }}</td>
          <td class="admin-table-actions">
            <button class="btn-sm btn-ghost" @click="adjust(item)">调整积分</button>
            <button v-if="item.USER_STATUS != 9" class="btn-sm btn-danger" @click="setStatus(item, 9)">禁用</button>
            <button v-else class="btn-sm" @click="setStatus(item, 1)">启用</button>
          </td>
        </tr>
        <tr v-if="!list.length">
          <td colspan="8" class="admin-empty">暂无用户</td>
        </tr>
      </tbody>
    </table>

    <div class="admin-pager">
      <button class="btn-sm btn-ghost" :disabled="page <= 1" @click="load(page - 1)">上一页</button>
      <span>第 {{ page }} / {{ pages }} 页</span>
      <button class="btn-sm btn-ghost" :disabled="page >= pages" @click="load(page + 1)">下一页</button>
    </div>
  </div>
</template>

<script>
import { adminApi } from '../../admin/api';

export default {
  name: 'AdminUser',
  data() {
    return { list: [], status: '', keyword: '', page: 1, pages: 1, total: 0 };
  },
  mounted() { this.load(1); },
  methods: {
    statusText(status) {
      return status == 0 ? '待审' : status == 1 ? '正常' : status == 8 ? '未通过' : status == 9 ? '禁用' : status;
    },
    async load(page) {
      this.page = page;
      try {
        const res = await adminApi.userList({ page, limit: 20, USER_STATUS: this.status, keyword: this.keyword });
        this.list = res.list || [];
        this.total = res.total || 0;
        this.pages = Math.max(1, Math.ceil(this.total / (res.limit || 20)));
      } catch (e) { /* 已提示 */ }
    },
    async setStatus(item, status) {
      if (!window.confirm('确认' + (status == 9 ? '禁用' : '启用') + '该用户？')) return;
      try {
        await adminApi.userSetStatus(item.id, status);
        this.$toast('操作成功');
        this.load(this.page);
      } catch (e) { /* 已提示 */ }
    },
    async adjust(item) {
      const score = window.prompt('积分变动（正数增加，负数减少）', '0');
      if (!score || Number(score) === 0) return;
      const remark = window.prompt('备注', '后台调整积分') || '后台调整积分';
      try {
        await adminApi.userAdjustScore(item.id, Number(score), remark);
        this.$toast('调整成功');
        this.load(this.page);
      } catch (e) { /* 已提示 */ }
    },
  },
};
</script>
