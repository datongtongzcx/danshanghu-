<template>
  <div class="admin-pc">
    <h1 class="admin-page-title">隐私条款设置</h1>

    <div class="admin-card">
      <div class="admin-tip" style="margin-bottom:14px">
        用于小程序上架审核与用户查看。内容会同步到小程序「关于我们」页面中的「隐私政策」入口。
      </div>

      <div class="admin-form-row" style="align-items:flex-start">
        <label style="padding-top:8px">条款内容</label>
        <textarea v-model="content" rows="16" style="flex:1;min-width:0;line-height:1.8" placeholder="请输入隐私政策内容，支持换行"></textarea>
      </div>

      <div style="margin-top:18px">
        <button :disabled="saving" @click="save">{{ saving ? '保存中...' : '保存隐私条款' }}</button>
        <a href="/h5/#/privacy" target="_blank" style="margin-left:16px">预览隐私政策页面</a>
      </div>
    </div>
  </div>
</template>

<script>
import { adminApi } from '../../admin/api';

const KEY = 'SETUP_PRIVACY';

export default {
  name: 'AdminPrivacy',
  data() {
    return { content: '', saving: false };
  },
  async mounted() {
    try {
      const res = await adminApi.setupGet();
      const raw = res && res[KEY];
      if (!raw) {
        this.content = '';
        return;
      }
      let nodes = raw;
      if (typeof raw === 'string') {
        try { nodes = JSON.parse(raw); } catch (e) { nodes = [{ type: 'text', val: raw }]; }
      }
      if (Array.isArray(nodes)) {
        this.content = nodes.map(n => n.val || '').join('\n');
      } else {
        this.content = String(nodes);
      }
    } catch (e) { /* 已提示 */ }
  },
  methods: {
    async save() {
      if (!this.content.trim()) { this.$toast('请输入隐私条款内容'); return; }
      this.saving = true;
      try {
        const nodes = this.content.split(/\n+/).filter(v => v.trim()).map(v => ({ type: 'text', val: v.trim() }));
        await adminApi.setupSave({ key: KEY, value: nodes });
        this.$toast('保存成功');
      } catch (e) { /* 已提示 */ } finally { this.saving = false; }
    },
  },
};
</script>
