<template>
  <div>
    <div class="topbar"><span class="title">提交记录</span></div>
    <div class="page">
      <div class="card filter-card">
        <button v-for="m in statusMenus" :key="m.value" class="filter-btn" :class="{ active: status === m.value }" @click="changeStatus(m.value)">{{ m.label }}</button>
      </div>

      <div v-for="item in list" :key="item.id" class="card record-card">
        <div class="record-head">
          <span class="shop-name">{{ item.shop_name || '实地采集' }}</span>
          <span :class="['status', 'status-' + item.status]">{{ item.video_status_text }}</span>
        </div>
        <div class="info-row"><span class="label">提交时间</span><span class="value">{{ item.add_time_text || '-' }}</span></div>
        <div class="info-row"><span class="label">联系电话</span><span class="value">{{ item.phone || '-' }}</span></div>
        <div v-if="item.status === 1" class="info-row"><span class="label">获得积分</span><span class="value gain">+{{ item.score }}</span></div>
        <div v-if="item.status === 2 && item.reject_reason" class="info-row"><span class="label">驳回原因</span><span class="value reject">{{ item.reject_reason }}</span></div>
        <div class="record-tip">仅展示提交信息与审核状态，不展示视频</div>
      </div>

      <div v-if="!loading && list.length === 0" class="empty">暂无提交记录</div>
      <div v-if="loading" class="empty">加载中...</div>
      <button v-if="!loading && !noMore && list.length" class="btn-block btn-ghost" @click="loadMore">加载更多</button>
      <div v-if="!loading && noMore && list.length" class="no-more">没有更多了</div>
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
import { api } from '../api';

export default {
  name: 'ShopRecords',
  data() {
    return {
      list: [],
      page: 1,
      limit: 20,
      total: 0,
      loading: false,
      noMore: false,
      status: '',
      statusMenus: [
        { label: '全部', value: '' },
        { label: '待审核', value: '0' },
        { label: '审核通过', value: '1' },
        { label: '审核驳回', value: '2' },
      ],
    };
  },
  mounted() {
    this.load(true);
  },
  methods: {
    changeStatus(value) {
      if (value === this.status) return;
      this.status = value;
      this.load(true);
    },
    async load(reset) {
      if (this.loading) return;
      const page = reset ? 1 : this.page + 1;
      this.loading = true;
      try {
        const res = await api.shopMyList({ page, limit: this.limit, status: this.status });
        const rows = res && Array.isArray(res.list) ? res.list : [];
        this.list = reset ? rows : this.list.concat(rows);
        this.page = (res && res.page) || page;
        this.total = (res && res.total) || 0;
        this.noMore = this.list.length >= this.total;
      } catch (e) {
        if (reset) this.list = [];
      } finally {
        this.loading = false;
      }
    },
    loadMore() {
      this.load(false);
    },
  },
};
</script>

<style scoped>
.filter-card { display: flex; gap: 8px; padding: 12px; margin-bottom: 12px; }
.filter-btn { flex: 1; height: 32px; line-height: 32px; border: 1px solid #eee; border-radius: 6px; background: #fff; color: #666; font-size: 13px; }
.filter-btn.active { background: var(--primary); border-color: var(--primary); color: #fff; }

.record-card { margin-bottom: 12px; }
.record-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; }
.shop-name { font-size: 15px; font-weight: 700; color: #222; max-width: 70%; }
.status { font-size: 12px; padding: 4px 10px; border-radius: 12px; }
.status-0 { color: #e08a00; background: #fff3e0; }
.status-1 { color: #179b43; background: #e8f7ed; }
.status-2 { color: #d83b3b; background: #fdecec; }

.info-row { display: flex; align-items: flex-start; font-size: 13px; line-height: 1.6; margin-bottom: 4px; }
.info-row .label { color: #999; width: 76px; flex-shrink: 0; }
.info-row .value { color: #444; flex: 1; }
.info-row .gain { color: var(--primary); }
.info-row .reject { color: #d83b3b; }

.record-tip { margin-top: 10px; padding-top: 10px; border-top: 1px dashed #eee; font-size: 11px; color: #aaa; }
.empty, .no-more { text-align: center; color: #999; font-size: 13px; padding: 30px 0; }
</style>
