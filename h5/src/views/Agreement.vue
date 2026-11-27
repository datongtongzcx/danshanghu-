<template>
  <div class="page privacy-page">
    <div class="topbar"><router-link to="/home">‹ 返回</router-link><span class="title">用户使用协议</span></div>
    <div class="card">
      <h2 style="margin-top:0">用户使用协议</h2>
      <div v-if="nodes.length">
        <p v-for="(node, idx) in nodes" :key="idx" style="line-height:1.9;white-space:pre-wrap">{{ node.val }}</p>
      </div>
      <div v-else class="tip">用户使用协议内容尚未配置。</div>
    </div>
  </div>
</template>

<script>
import { api } from '../api';

function normalize(raw) {
  if (!raw) return [];
  let data = raw;
  if (typeof raw === 'string') {
    try { data = JSON.parse(raw); } catch (e) { return [{ val: raw }]; }
  }
  if (Array.isArray(data)) {
    return data.map(n => (typeof n === 'string' ? { val: n } : n)).filter(n => n && n.val);
  }
  if (data && data.val) return [data];
  return [];
}

export default {
  name: 'Agreement',
  data() {
    return { nodes: [] };
  },
  async mounted() {
    try {
      this.nodes = normalize(await api.setupGet('SETUP_YS'));
    } catch (e) { /* 已提示 */ }
  },
};
</script>
