const cloudHelper = require('../../../../../helper/cloud_helper.js');
const ProjectBiz = require('../../../biz/project_biz.js');

Page({
  data: {
    payType: 1,        // 1=微信 2=支付宝
    account: '',
    name: '',
    qrcode: '',        // 收款二维码完整 URL
    uploading: false,  // 上传中防重复点击
    isLoad: false,
  },

  onLoad: function (options) {
    ProjectBiz.initPage(this);
    this._loadPayInfo();
  },

  /* 回显已有收款信息 */
  _loadPayInfo: async function () {
    const opts = { title: 'bar' };
    const info = await cloudHelper.callCloudData('getPayInfo', {}, opts);
    if (info) {
      this.setData({
        payType: info.PAY_TYPE ? parseInt(info.PAY_TYPE) : 1,
        account: info.PAY_ACCOUNT || '',
        name: info.PAY_NAME || '',
        qrcode: info.PAY_QRCODE || '',
      });
    }
    this.setData({ isLoad: true });
  },

  /* 收款方式切换 */
  onPayTypeChange: function (e) {
    this.setData({ payType: parseInt(e.detail.value) });
  },

  onAccountInput: function (e) { this.setData({ account: e.detail.value }); },
  onNameInput: function (e) { this.setData({ name: e.detail.value }); },

  /* ========== 收款二维码 ========== */
  /* 选图后立即上传，data.qrcode 保存完整 URL */
  onChooseQrcode: function () {
    if (this.data.uploading) return;
    const that = this;
    wx.chooseMedia({
      count: 1,
      mediaType: ['image'],
      sourceType: ['album', 'camera'],
      sizeType: ['original'],
      success: async function (res) {
        const file = res.tempFiles && res.tempFiles[0];
        if (!file || !file.tempFilePath) return;

        that.setData({ uploading: true });
        wx.showLoading({ title: '上传中', mask: true });
        let errMsg = '';
        try {
          const url = await cloudHelper.uploadImage(file.tempFilePath, { dir: 'pay_qrcode', prefix: 'qr_' });
          that.setData({ qrcode: url });
        } catch (err) {
          errMsg = (err && err.message) || '上传失败';
        }
        wx.hideLoading();
        that.setData({ uploading: false });
        if (errMsg) {
          setTimeout(function () { wx.showToast({ title: errMsg, icon: 'none' }); }, 200);
        }
      },
    });
  },

  /* 点击预览大图 */
  onPreviewQrcode: function () {
    const url = this.data.qrcode;
    if (!url) return;
    wx.previewImage({ urls: [url], current: url });
  },

  /* 删除已上传的二维码 */
  onDeleteQrcode: function () {
    const that = this;
    wx.showModal({
      title: '提示',
      content: '确定删除已上传的收款二维码吗？',
      success: function (r) {
        if (r.confirm) that.setData({ qrcode: '' });
      },
    });
  },

  /* 保存 */
  saveTap: async function () {
    const d = this.data;
    if (d.uploading) {
      wx.showToast({ title: '二维码上传中，请稍候', icon: 'none' });
      return;
    }
    if (!d.payType) {
      wx.showToast({ title: '请选择收款方式', icon: 'none' });
      return;
    }
    if (!d.account.trim()) {
      wx.showToast({
        title: d.payType == 1 ? '请输入微信号' : '请输入支付宝账号',
        icon: 'none',
      });
      return;
    }
    if (!d.name.trim()) {
      wx.showToast({ title: '请填写收款人姓名', icon: 'none' });
      return;
    }

    const params = {
      payType: d.payType,
      account: d.account.trim(),
      name: d.name.trim(),
      qrcode: d.qrcode.trim(),
    };

    try {
      await cloudHelper.callCloudSumbit('savePayInfo', params, { title: '保存中' });
      wx.showToast({ title: '保存成功', icon: 'success' });
      setTimeout(function () { wx.navigateBack(); }, 800);
    } catch (e) {
      // 错误提示已由 callCloudSumbit 弹出
    }
  },
});
