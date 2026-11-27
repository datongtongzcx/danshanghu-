<template>
  <div class="admin-pc">
    <h1 class="admin-page-title">采集配置</h1>

    <div class="admin-card" style="max-width:620px">
      <div class="admin-card-title">奖励与定位基准</div>

      <div class="admin-form-row">
        <label>采集积分</label>
        <input v-model.trim="form.shop_score" type="number" placeholder="默认 10" />
      </div>
      <div class="admin-form-row">
        <label>基准纬度</label>
        <input v-model.trim="form.shop_lat" placeholder="0" />
      </div>
      <div class="admin-form-row">
        <label>基准经度</label>
        <input v-model.trim="form.shop_lng" placeholder="0" />
      </div>
      <div class="admin-form-row">
        <label>腾讯地图Key</label>
        <input v-model.trim="form.MAP_QQ_KEY" placeholder="用于实地拍摄 GPS 自动解析地址" />
      </div>

      <div class="admin-tip">审核通过时按此积分给用户增加可提现余额，并生成打款单。</div>
      <div class="admin-tip">「实地拍摄」点击后自动 GPS 定位并解析中文地址，需在腾讯位置服务申请 WebService Key 并开启 WebServiceAPI；未填写时回退为地图选点。</div>

      <div style="margin-top:18px">
        <button :disabled="saving" @click="save">{{ saving ? '保存中...' : '保存配置' }}</button>
      </div>
    </div>
  </div>
</template>

<script>
import { adminApi } from '../../admin/api';

export default {
  name: 'AdminSetup',
  data() {
    return { form: { shop_score: '10', shop_lat: '0', shop_lng: '0', MAP_QQ_KEY: '' }, saving: false };
  },
  async mounted() {
    try {
      const res = await adminApi.setupGet();
      if (res) this.form = {
        shop_score: res.shop_score || '10',
        shop_lat: res.shop_lat || '0',
        shop_lng: res.shop_lng || '0',
        MAP_QQ_KEY: res.MAP_QQ_KEY || '',
      };
    } catch (e) { /* 已提示 */ }
  },
  methods: {
    async save() {
      this.saving = true;
      try {
        await adminApi.saveShopConfig(this.form);
        this.$toast('保存成功');
      } catch (e) { /* 已提示 */ } finally { this.saving = false; }
    },
  },
};
</script>
