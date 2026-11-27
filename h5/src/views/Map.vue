<template>
  <div>
    <div class="topbar"><router-link to="/home">‹ 返回</router-link><span class="title">已拍地图</span></div>
    <div class="page">
      <div class="card">
        <div class="card-title">采集记录</div>
        <div v-if="list.length === 0" class="tip">暂无记录。H5 体验版暂不接入地图选点，完整地图见小程序端。</div>
        <div v-for="item in list" :key="item.id" style="padding:10px 0;border-bottom:1px solid #f0f0f0">
          <div style="font-weight:600">{{ item.title || item.shop_name }}</div>
          <div class="tip">{{ item.address || '' }} {{ item.add_time ? new Date(item.add_time * 1000).toLocaleString() : '' }}</div>
        </div>
      </div>
      <div class="card">
        <div class="card-title">说明</div>
        <div class="tip">
          此 H5 版本用于手机浏览器体验和测试，支持发帖采集、收款信息、个人中心。<br />
          地图聚合与点选功能请使用微信小程序版本。
        </div>
      </div>
      <div style="height:70px"></div>
    </div>
    <div class="tabbar">
      <router-link to="/home">📷 发帖</router-link>
      <router-link to="/map" class="active">🗺️ 地图</router-link>
      <router-link to="/my">👤 我的</router-link>
    </div>
  </div>
</template>

<script>
export default {
  name: 'MapView',
  data() {
    return { list: [] };
  },
};
</script>
