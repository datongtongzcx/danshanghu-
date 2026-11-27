<template>
  <div>
    <div class="topbar"><router-link to="/home">‹ 返回</router-link><span class="title">收款信息</span></div>
    <div class="page">
      <div class="card">
        <div class="card-title">收款方式</div>
        <div class="row">
          <label><input type="radio" value="1" v-model="payType" style="width:auto" /> 微信</label>
          <label><input type="radio" value="2" v-model="payType" style="width:auto" /> 支付宝</label>
        </div>
      </div>
      <div class="card">
        <div class="card-title">收款账号</div>
        <input v-model.trim="account" :placeholder="payType == 1 ? '请输入微信号' : '请输入支付宝账号'" />
      </div>
      <div class="card">
        <div class="card-title">收款人姓名</div>
        <input v-model.trim="name" placeholder="需与实名认证一致" />
      </div>
      <div class="card">
        <div class="card-title">收款二维码</div>
        <div v-if="qrcode" class="row">
          <img :src="qrcode" style="width:110px;height:110px;object-fit:cover;border-radius:8px" @click="preview" />
          <div>
            <button class="btn-ghost" @click="pick">重新上传</button>
            <button class="btn-ghost" style="margin-top:8px" @click="qrcode = ''">删除</button>
          </div>
        </div>
        <div v-else class="photo-add" style="height:110px" @click="pick">
          <span style="font-size:26px">+</span><span>上传收款二维码</span>
        </div>
        <input ref="file" type="file" accept="image/*" style="display:none" @change="onFile" />
      </div>
      <button class="btn-block" :disabled="saving" @click="save">{{ saving ? '保存中...' : '保存' }}</button>
      <div style="height:30px"></div>
    </div>
  </div>
</template>

<script>
import { api } from '../api';

export default {
  name: 'Pay',
  data() {
    return { payType: 1, account: '', name: '', qrcode: '', saving: false };
  },
  async mounted() {
    try {
      const info = await api.getPayInfo();
      if (info) {
        this.payType = info.PAY_TYPE ? Number(info.PAY_TYPE) : 1;
        this.account = info.PAY_ACCOUNT || '';
        this.name = info.PAY_NAME || '';
        this.qrcode = info.PAY_QRCODE || '';
      }
    } catch (e) { /* 已提示 */ }
  },
  methods: {
    pick() { this.$refs.file.click(); },
    async onFile(e) {
      const file = e.target.files && e.target.files[0];
      if (!file) return;
      try {
        this.$loading(true);
        const res = await api.uploadImage(file);
        this.qrcode = res.url || '';
      } catch (err) { /* 已提示 */ } finally {
        this.$loading(false);
        e.target.value = '';
      }
    },
    preview() { if (this.qrcode) window.open(this.qrcode, '_blank'); },
    async save() {
      if (!this.account.trim()) { this.$toast('请输入收款账号'); return; }
      if (!this.name.trim()) { this.$toast('请填写收款人姓名'); return; }
      this.saving = true;
      try {
        await api.savePayInfo({
          payType: Number(this.payType),
          account: this.account.trim(),
          name: this.name.trim(),
          qrcode: this.qrcode.trim(),
        });
        this.$toast('保存成功');
        this.$router.push('/my');
      } catch (e) { /* 已提示 */ } finally { this.saving = false; }
    },
  },
};
</script>
