<template>
  <div class="admin-pc">
    <h1 class="admin-page-title">用户协议设置</h1>

    <div class="admin-card">
      <div class="admin-tip" style="margin-bottom:14px">
        用于小程序上架审核与用户查看。内容会同步到小程序「用户使用协议」页面及注册页的协议入口（配置键：SETUP_YS）。
      </div>

      <div class="admin-form-row" style="align-items:flex-start">
        <label style="padding-top:8px">协议内容</label>
        <textarea v-model="content" rows="18" style="flex:1;min-width:0;line-height:1.8" placeholder="请输入用户协议内容，支持换行；每一行将作为一个段落展示"></textarea>
      </div>

      <div style="margin-top:18px;display:flex;gap:12px;align-items:center;flex-wrap:wrap">
        <button type="button" style="background:#fff;color:#409eff;border:1px solid #dcdfe6" :disabled="saving" @click="loadTemplate">载入推荐模板</button>
        <button :disabled="saving" @click="save">{{ saving ? '保存中...' : '保存用户协议' }}</button>
        <a href="/h5/#/agreement" target="_blank" style="margin-left:4px">预览用户协议页面</a>
      </div>
    </div>
  </div>
</template>

<script>
import { adminApi } from '../../admin/api';

const KEY = 'SETUP_YS';

const TEMPLATE = [
  '欢迎使用文明随手拍（以下简称“本应用”）。本用户使用协议（以下简称“本协议”）是您与本应用运营方之间就使用本应用服务所订立的协议。请您在使用前仔细阅读并理解本协议的全部内容。',
  '一、服务说明',
  '1. 本应用是一款倡导文明行为、记录身边的文明与不文明现象的照片分享平台。',
  '2. 用户可以通过拍摄并上传照片参与文明随手拍活动，经审核通过后获得相应积分奖励。',
  '3. 积分可用于在本应用积分商城兑换礼品或参与其他活动。',
  '二、用户注册与账号',
  '1. 使用本应用部分功能前，您需要完成注册并同意本协议及《隐私政策》。',
  '2. 您应保证注册信息真实、准确、完整，如有变更请及时更新。',
  '3. 账号仅限本人使用，请妥善保管，因账号泄露造成的损失由用户自行承担。',
  '三、用户行为规范',
  '1. 您上传的照片及文字内容应真实、合法，不得包含违法违规、低俗色情、侵犯他人权益的内容。',
  '2. 不得利用本应用从事任何违法活动或干扰本应用正常运行。',
  '3. 对不文明行为进行拍摄时，请遵守相关法律法规，尊重他人合法权益。',
  '四、内容版权与授权',
  '1. 您对您上传的内容享有著作权，同时授予本应用为展示、推广之目的在全世界范围内免费、非独占的使用权。',
  '2. 本应用尊重并保护知识产权，如您认为内容侵犯您的合法权益，请联系我们处理。',
  '五、积分规则',
  '1. 积分的获取、使用及有效期以本应用内公示的规则为准。',
  '2. 运营方有权根据运营需要对积分规则进行调整，并通过应用内公告告知。',
  '六、隐私政策',
  '本应用高度重视用户隐私保护，具体请查阅《隐私政策》。',
  '七、免责声明',
  '1. 因不可抗力、网络故障等原因导致服务中断，本应用将在合理范围内尽力减少损失，但不承担相应责任。',
  '2. 用户因违反本协议导致的损失由用户自行承担。',
  '八、协议更新',
  '本应用有权根据法律法规及运营需要修订本协议，修订后的协议一经公布即生效。继续使用本应用即视为您接受修订后的协议。',
  '九、联系我们',
  '如您对本协议有任何疑问，请通过应用内提供的联系方式与我们联系。',
].join('\n');

export default {
  name: 'AdminAgreement',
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
    loadTemplate() {
      if (this.content.trim() && !window.confirm('载入模板会覆盖当前内容，是否继续？')) return;
      this.content = TEMPLATE;
      if (this.$toast) this.$toast('已载入推荐模板，请确认后保存');
    },
    async save() {
      if (!this.content.trim()) { this.$toast('请输入用户协议内容'); return; }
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
