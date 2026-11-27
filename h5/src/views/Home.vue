<template>
  <div class="home-page">
    <div class="topbar home-topbar">
      <span class="title">拍店宝</span>
      <span class="capsule">
        <span class="capsule-dots">•••</span>
        <span class="capsule-sep"></span>
        <span class="capsule-minus">−</span>
        <span class="capsule-sep"></span>
        <span class="capsule-circle">◉</span>
      </span>
    </div>
    <div class="sub-nav">
      <router-link to="/map">已拍地图</router-link>
      <router-link to="/shop-records">提交记录</router-link>
      <router-link to="/pay">收款信息</router-link>
      <router-link to="/my">个人中心</router-link>
    </div>

    <div class="page">
      <div class="card loc-card">
        <div class="row">
          <span class="label"><span class="req">*</span>店铺位置</span>
          <div class="loc-btns">
            <button class="mini-btn" :disabled="locating" @click="getLocation">获取线索</button>
            <button class="mini-btn" @click="chooseManual">实地拍摄</button>
          </div>
        </div>
        <input v-model.trim="addressText" class="field-input" type="text" placeholder="请输入店铺地址" />
        <div v-if="location" class="loc-box">
          <div>{{ location.address || 'GPS 定位坐标' }}</div>
          <div class="tip">经度 {{ location.lng }}　纬度 {{ location.lat }}</div>
        </div>
        <div class="hint-box">
          <div class="hint-gray">获取地址后请查看下方拍店审核标准（各类APP公众号及朋友介绍）</div>
          <div class="hint-gray">H5 浏览器在 HTTP 下可能无法定位，可用 [实地拍摄]</div>
        </div>
      </div>

      <div class="card">
        <div class="row">
          <span class="label"><span class="req">*</span>店主电话</span>
        </div>
        <div class="input-with-btn">
          <input v-model.trim="phone" class="field-input" type="tel" maxlength="11" placeholder="请输入店主电话" />
          <button class="mini-btn" @click="getPhone">获取电话</button>
        </div>
      </div>

      <div class="card">
        <div class="card-title">店铺照片（4张）</div>
        <div class="photo-grid">
          <div v-for="(slot, idx) in images" :key="idx" class="photo-cell">
            <img v-if="slot.url" :src="slot.url" />
            <div v-else class="photo-add" @click="pickImage(idx)">
              <span class="plus-box">+</span>
              <span class="photo-title">{{ slot.title }}</span>
              <span v-if="slot.sub" class="photo-sub">{{ slot.sub }}</span>
            </div>
            <span v-if="slot.url" class="photo-del" @click="slot.url = ''">×</span>
            <input :ref="'img' + idx" type="file" accept="image/*" style="display:none" @change="onImage($event, idx)" />
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-title">店铺视频（10~60秒）</div>
        <div v-if="video.url">
          <video :src="video.url" controls style="width:100%;height:180px;border-radius:8px"></video>
          <button class="btn-ghost" style="margin-top:8px" @click="video.url = ''">删除视频</button>
        </div>
        <div v-else class="photo-add" @click="$refs.videoFile.click()">
          <span class="plus-box">+</span>
          <span class="photo-title">上传视频 (10s~60s)</span>
        </div>
        <input ref="videoFile" type="file" accept="video/*" style="display:none" @change="onVideo" />
      </div>

      <button class="btn-block" :disabled="submitting" @click="submit">
        {{ submitting ? '提交中...' : '发帖' }}
      </button>
      <div style="height:70px"></div>
    </div>
  </div>
</template>

<script>
import { api, getUser } from '../api';

const SLOT_TITLES = [
  { title: '电话张贴图', sub: '' },
  { title: '店铺正面照', sub: '（请注意遮挡电话）' },
  { title: '店铺侧面照', sub: '（请注意遮挡电话）' },
  { title: '店铺内部照', sub: '（请注意遮挡电话）' },
];

export default {
  name: 'Home',
  data() {
    return {
      location: null,
      addressText: '',
      phone: '',
      images: SLOT_TITLES.map(s => ({ title: s.title, sub: s.sub, url: '' })),
      video: { url: '', duration: 0 },
      locating: false,
      submitting: false,
    };
  },
  methods: {
    getLocation() {
      if (!navigator.geolocation) {
        this.$toast('当前浏览器不支持定位，请手动填写');
        return;
      }
      this.locating = true;
      navigator.geolocation.getCurrentPosition(
        async (pos) => {
          const lat = pos.coords.latitude;
          const lng = pos.coords.longitude;
          try {
            const geo = await api.geocode(lat, lng);
            this.location = {
              lat: lat,
              lng: lng,
              address: geo.address || 'GPS 实时定位',
              name: geo.name || '',
            };
            this.addressText = geo.name || geo.address || 'GPS 实时定位';
            this.$toast('定位成功');
          } catch (e) {
            this.location = { lat: lat, lng: lng, address: 'GPS 实时定位', name: '' };
            this.addressText = 'GPS 实时定位（请手动补充详细地址）';
            this.$toast('已定位，请手动补充详细地址');
          } finally {
            this.locating = false;
          }
        },
        () => {
          this.locating = false;
          this.$toast('定位失败，请手动填写地址');
        },
        { enableHighAccuracy: true, timeout: 10000 }
      );
    },
    getPhone() {
      if (!this.location) { this.$toast('请先获取店铺位置'); return; }
      const val = window.prompt('请输入店主电话', this.phone || '');
      if (val === null) return;
      const phone = String(val).trim();
      if (!/^1\d{10}$/.test(phone)) { this.$toast('手机号格式不正确'); return; }
      this.phone = phone;
    },
    chooseManual() {
      const addr = window.prompt('请输入店铺地址', this.addressText || '');
      if (!addr) return;
      const lat = Number(window.prompt('请输入纬度', this.location ? this.location.lat : '30.2741'));
      const lng = Number(window.prompt('请输入经度', this.location ? this.location.lng : '120.1551'));
      if (!isFinite(lat) || !isFinite(lng)) {
        this.$toast('经纬度格式不正确');
        return;
      }
      this.location = { lat, lng, address: addr };
      this.addressText = addr;
    },
    pickImage(idx) {
      const ref = this.$refs['img' + idx];
      if (ref && ref[0]) ref[0].click();
    },
    async upload(file) {
      if (!file) return '';
      const res = await api.uploadImage(file);
      return res.url || '';
    },
    async onImage(e, idx) {
      const file = e.target.files && e.target.files[0];
      if (!file) return;
      try {
        this.$loading(true);
        this.images[idx].url = await this.upload(file);
      } catch (err) {
        // 已提示
      } finally {
        this.$loading(false);
        e.target.value = '';
      }
    },
    async onVideo(e) {
      const file = e.target.files && e.target.files[0];
      if (!file) return;
      try {
        this.$loading(true);
        const url = await this.upload(file);
        const duration = await this.readVideoDuration(file);
        this.video = { url, duration };
      } catch (err) {
        // 已提示
      } finally {
        this.$loading(false);
        e.target.value = '';
      }
    },
    readVideoDuration(file) {
      return new Promise((resolve) => {
        const v = document.createElement('video');
        v.preload = 'metadata';
        v.onloadedmetadata = () => resolve(Math.round(v.duration || 0));
        v.onerror = () => resolve(0);
        v.src = URL.createObjectURL(file);
      });
    },
    async submit() {
      if (!this.location) { this.$toast('请先获取店铺位置'); return; }
      if (!/^1\d{10}$/.test(this.phone)) { this.$toast('请输入正确的店主电话'); return; }
      const empty = this.images.find(s => !s.url);
      if (empty) { this.$toast('请上传：' + empty.title); return; }
      if (!this.video.url) { this.$toast('请上传视频'); return; }

      const media = this.images.map(s => ({ url: s.url, type: 1, duration: 0 }));
      media.push({ url: this.video.url, type: 2, duration: this.video.duration || 0 });

      this.submitting = true;
      try {
        await api.submitShop({
          shop_name: this.addressText || (getUser() && getUser().USER_NAME) || this.location.address || '实地采集',
          phone: this.phone,
          lat: this.location.lat,
          lng: this.location.lng,
          media,
        });
        const goRecords = window.confirm('提交成功！是否查看提交记录？');
        this.images.forEach(s => { s.url = ''; });
        this.video = { url: '', duration: 0 };
        this.phone = '';
        this.location = null;
        this.addressText = '';
        if (goRecords) this.$router.push('/shop-records');
      } catch (e) {
        // 已提示
      } finally {
        this.submitting = false;
      }
    },
  },
};
</script>

<style scoped>
.home-topbar { height: 47px; min-height: 47px; justify-content: center; position: relative; padding: 0 16px; }
.home-topbar .title { flex: none; font-size: 17px; font-weight: 600; }
.capsule {
  position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
  display: inline-flex; align-items: center; height: 32px; padding: 0 11px;
  border: 1px solid rgba(0,0,0,.08); border-radius: 16px;
  background: rgba(255,255,255,.92); color: #333; font-size: 13px; line-height: 1;
}
.capsule-dots { letter-spacing: 1px; }
.capsule-sep { width: 1px; height: 15px; background: rgba(0,0,0,.15); margin: 0 9px; }
.capsule-minus { font-size: 16px; }
.capsule-circle { font-size: 15px; }

.sub-nav { display: flex; justify-content: center; align-items: center; background: #fff; padding: 14px 0; box-shadow: 0 2px 8px rgba(0,0,0,.05); }
.sub-nav a { color: var(--primary); font-size: 14px; font-weight: 600; text-decoration: none; padding: 0 10px; }
.sub-nav a:active { opacity: .7; }

.page { padding: 0 24px; }
.card { padding: 24px; }
.row { display: flex; align-items: center; justify-content: space-between; }
.label { font-size: 14px; color: #333; font-weight: 600; }
.req { color: var(--primary); margin-right: 4px; font-weight: 600; }

.mini-btn {
  margin: 0; height: 32px; line-height: 32px; padding: 0 16px;
  background: var(--primary); color: #fff; border: none; border-radius: 6px;
  font-size: 12px; font-weight: 600; white-space: nowrap; cursor: pointer;
}
.mini-btn:disabled { opacity: .55; }
.loc-btns { display: flex; align-items: center; gap: 8px; }

.field-input {
  width: 100%; height: 44px; line-height: 44px; padding: 0 12px; margin-top: 12px;
  border: 1px solid #ededed; border-radius: 8px; font-size: 14px; color: #333;
  background: #fff; outline: none; box-sizing: border-box;
}
.input-with-btn { display: flex; align-items: center; }
.input-with-btn .field-input { flex: 1; min-width: 0; }
.input-with-btn .mini-btn { margin-top: 12px; margin-left: 8px; }

.loc-box { margin-top: 12px; padding: 12px; background: var(--primary-light); border: 1px solid #ffddbb; border-radius: 8px; color: #b64700; }
.hint-box { margin-top: 12px; }
.hint-gray { color: #999; font-size: 12px; line-height: 1.6; }
.phone-show { margin-top: 10px; color: var(--primary); font-size: 15px; font-weight: 600; }

.photo-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; }
.photo-add { background: #fff; border: 1px dashed #d9d9d9; border-radius: 8px; }
.plus-box { width: 42px; height: 42px; line-height: 38px; text-align: center; font-size: 30px; font-weight: 300; color: #bbb; border: 2px solid #bbb; border-radius: 8px; }
.photo-title { margin-top: 10px; font-size: 13px; color: #555; }
.photo-sub { margin-top: 4px; font-size: 11px; color: #999; }
</style>
