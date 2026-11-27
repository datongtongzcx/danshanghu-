<template>
  <div class="admin-pc">
    <h1 class="admin-page-title">财务打款</h1>

    <div class="admin-toolbar">
      <select v-model="status">
        <option value="0">待打款</option>
        <option value="1">已打款</option>
        <option value="">全部</option>
      </select>
      <button @click="load(1)">查询</button>
      <span class="admin-tip">共 {{ total }} 条</span>
    </div>

    <table class="admin-table">
      <thead>
        <tr>
          <th style="width:60px">ID</th>
          <th>用户</th>
          <th style="width:100px">金额</th>
          <th>收款信息</th>
          <th style="width:90px">状态</th>
          <th style="width:150px">申请时间</th>
          <th style="width:140px">操作</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="item in list" :key="item.id">
          <td>{{ item.id }}</td>
          <td>{{ item.user_name || ('用户#' + item.user_id) }}</td>
          <td style="font-weight:700;color:#e8590c">¥ {{ item.amount }}</td>
          <td>
            <div>{{ payText(item.pay_type) }}：{{ item.pay_account }}（{{ item.pay_name }}）</div>
            <div v-if="item.pay_qrcode"><a :href="item.pay_qrcode" target="_blank">查看收款二维码</a></div>
          </td>
          <td :class="item.status == 0 ? 'admin-status-0' : 'admin-status-1'">{{ item.status == 0 ? '待打款' : '已打款' }}</td>
          <td>{{ item.add_time_desc }}</td>
          <td class="admin-table-actions">
            <button v-if="item.status == 0" class="btn-sm" @click="markPaid(item)">标记已打款</button>
            <span v-else class="admin-tip">已完成</span>
          </td>
        </tr>
        <tr v-if="!list.length">
          <td colspan="7" class="admin-empty">暂无打款记录</td>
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
  name: 'AdminWithdraw',
  data() {
    return { list: [], status: '0', page: 1, pages: 1, total: 0 };
  },
  mounted() { this.load(1); },
  methods: {
    payText(type) { return type == 1 ? '微信' : type == 2 ? '支付宝' : '收款方式'; },
    async load(page) {
      this.page = page;
      try {
        const res = await adminApi.withdrawList({ page, limit: 20, status: this.status });
        this.list = res.list || [];
        this.total = res.total || 0;
        this.pages = Math.max(1, Math.ceil(this.total / (res.limit || 20)));
      } catch (e) { /* 已提示 */ }
    },
    async markPaid(item) {
      if (!window.confirm('确认已线下打款？确认后将扣减用户余额并写流水。')) return;
      try {
        await adminApi.markPaid(item.id);
        this.$toast('已标记打款');
        this.load(this.page);
      } catch (e) { /* 已提示 */ }
    },
  },
};
</script>
