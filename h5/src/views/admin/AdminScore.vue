<template>
  <div class="admin-pc">
    <h1 class="admin-page-title">积分流水</h1>

    <div class="admin-toolbar">
      <input v-model.trim="userId" placeholder="用户ID（可选）" />
      <input v-model.trim="type" placeholder="类型，如 admin/shop_record" style="width:220px" />
      <button @click="load(1)">查询</button>
      <span class="admin-tip">共 {{ total }} 条</span>
    </div>

    <table class="admin-table">
      <thead>
        <tr>
          <th style="width:60px">ID</th>
          <th style="width:100px">用户ID</th>
          <th>类型</th>
          <th style="width:100px">变动</th>
          <th style="width:120px">变动后余额</th>
          <th>备注</th>
          <th style="width:170px">时间</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="item in list" :key="item.id">
          <td>{{ item.id }}</td>
          <td>{{ item.user_id }}</td>
          <td>{{ item.type }}</td>
          <td :style="{color: item.score >= 0 ? '#16a34a' : '#dc2626', fontWeight: 700}">
            {{ item.score >= 0 ? '+' : '' }}{{ item.score }}
          </td>
          <td>{{ item.balance }}</td>
          <td>{{ item.remark || '-' }}</td>
          <td>{{ formatTime(item.add_time) }}</td>
        </tr>
        <tr v-if="!list.length">
          <td colspan="7" class="admin-empty">暂无流水</td>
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
  name: 'AdminScore',
  data() {
    return { list: [], userId: '', type: '', page: 1, pages: 1, total: 0 };
  },
  mounted() { this.load(1); },
  methods: {
    formatTime(t) { return t ? new Date(t * 1000).toLocaleString() : ''; },
    async load(page) {
      this.page = page;
      try {
        const params = { page, limit: 20 };
        if (this.userId) params.user_id = this.userId;
        if (this.type) params.type = this.type;
        const res = await adminApi.scoreList(params);
        this.list = res.list || [];
        this.total = res.total || 0;
        this.pages = Math.max(1, Math.ceil(this.total / (res.limit || 20)));
      } catch (e) { /* 已提示 */ }
    },
  },
};
</script>
