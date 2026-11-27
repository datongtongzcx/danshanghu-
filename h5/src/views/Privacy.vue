<template>
  <div class="page privacy-page">
    <div class="topbar"><router-link to="/home">‹ 返回</router-link><span class="title">隐私政策</span></div>
    <div class="card">
      <h2 style="margin-top:0">隐私政策</h2>
      <div v-if="nodes.length">
        <p v-for="(node, idx) in nodes" :key="idx" style="line-height:1.9;white-space:pre-wrap">{{ node.val }}</p>
      </div>
      <div v-else class="tip">隐私政策内容尚未配置。</div>
    </div>
  </div>
</template>

<script>
import { api } from '../api';

export default {
  name: 'Privacy',
  data() {
    return { nodes: [] };
  },
  async mounted() {
    try {
      const res = await api.setupGet('SETUP_PRIVACY');
      if (Array.isArray(res)) this.nodes = res;
      else if (res && res.val) this.nodes = [res];
    } catch (e) { /* 已提示 */ }
  },
};
</script>
