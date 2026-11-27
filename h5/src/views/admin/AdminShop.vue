<template>
  <div class="admin-pc">
    <h1 class="admin-page-title">采集审核</h1>

    <div class="admin-toolbar">
      <select v-model="status">
        <option value="">全部状态</option>
        <option value="0">待审核</option>
        <option value="1">已通过</option>
        <option value="2">已驳回</option>
      </select>
      <input v-model.trim="keyword" placeholder="搜索店名/电话" @keyup.enter="load(1)" />
      <button @click="load(1)">查询</button>
      <span class="admin-tip">共 {{ total }} 条</span>
    </div>

    <table class="admin-table">
      <thead>
        <tr>
          <th style="width:60px">ID</th>
          <th>店铺名称</th>
          <th>店主电话</th>
          <th>位置</th>
          <th>图片/视频</th>
          <th style="width:90px">状态</th>
          <th style="width:150px">提交时间</th>
          <th style="width:160px">操作</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="item in list" :key="item.id">
          <td>{{ item.id }}</td>
          <td>
            <div>{{ item.shop_name }}</div>
            <div v-if="item.reject_reason" class="admin-tip">驳回：{{ item.reject_reason }}</div>
          </td>
          <td>{{ item.phone }}</td>
          <td>{{ item.lat }}, {{ item.lng }}</td>
          <td>
            <div v-if="item.media && item.media.length" class="admin-thumbs">
              <img v-for="m in item.media" :key="m.id" :src="m.url" @click="openMedia(m)" />
            </div>
            <span v-else class="admin-tip">无</span>
          </td>
          <td :class="'admin-status-' + item.status">{{ statusText(item.status) }}</td>
          <td>{{ item.add_time_desc }}</td>
          <td class="admin-table-actions">
            <template v-if="item.status == 0">
              <button class="btn-sm" @click="audit(item, 1)">通过</button>
              <button class="btn-sm btn-danger" @click="audit(item, 2)">驳回</button>
            </template>
            <button v-else class="btn-sm btn-ghost" @click="detail(item)">详情</button>
          </td>
        </tr>
        <tr v-if="!list.length">
          <td colspan="8" class="admin-empty">暂无采集记录</td>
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
  name: 'AdminShop',
  data() {
    return { list: [], status: '', keyword: '', page: 1, pages: 1, total: 0 };
  },
  mounted() { this.load(1); },
  methods: {
    statusText(status) {
      return status == 0 ? '待审核' : status == 1 ? '已通过' : '已驳回';
    },
    async load(page) {
      this.page = page;
      try {
        const res = await adminApi.shopList({ page, limit: 20, status: this.status, keyword: this.keyword });
        this.list = res.list || [];
        this.total = res.total || 0;
        this.pages = Math.max(1, Math.ceil(this.total / (res.limit || 20)));
      } catch (e) { /* 已提示 */ }
    },
    async audit(item, status) {
      const data = { id: item.id, status };
      if (status === 2) {
        const reason = window.prompt('请输入驳回原因');
        if (!reason) return;
        data.reject_reason = reason;
      } else {
        const reward = window.prompt('发放余额（积分）', '10');
        if (reward === null) return;
        data.score = Number(reward) || 0;
      }
      if (!window.confirm(status === 1 ? '确认通过审核并发放余额？' : '确认驳回该记录？')) return;
      try {
        await adminApi.shopAudit(data);
        this.$toast('操作成功');
        this.load(this.page);
      } catch (e) { /* 已提示 */ }
    },
    async detail(item) {
      try {
        const res = await adminApi.shopDetail(item.id);
        window.alert('店铺：' + (res.shop_name || '') + '\n电话：' + (res.phone || '') + '\n状态：' + this.statusText(res.status) + '\n驳回原因：' + (res.reject_reason || '无'));
      } catch (e) { /* 已提示 */ }
    },
    openMedia(m) {
      if (m && m.url) window.open(m.url, '_blank');
    },
  },
};
</script>
