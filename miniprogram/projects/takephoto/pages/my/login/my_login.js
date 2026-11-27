const cloudHelper = require('../../../../../helper/cloud_helper.js');
const PassportBiz = require('../../../../../comm/biz/passport_biz.js');

Page({
	data: {
		logging: false,
		manualMode: false,
		isDevtools: false,
		phone: '',
	},

	onLoad: function () {
		// 开发者工具/测试 APPID 无法使用微信手机号快捷验证，隐藏一键登录并展开手动登录
		try {
			const info = wx.getSystemInfoSync();
			if (info.platform === 'devtools' || info.appId === 'touristappid') {
				this.setData({ manualMode: true, isDevtools: true });
			}
		} catch (e) { }
	},

	// 拿 wx.login code（换取 openid 用）
	_loginCode: function () {
		return new Promise((resolve) => {
			wx.login({
				success: (r) => resolve((r && r.code) || ''),
				fail: () => resolve(''),
			});
		});
	},

	_doLogin: async function (params) {
		if (this.data.logging) return;
		this.setData({ logging: true });
		wx.showLoading({ title: '登录中', mask: true });
		try {
			const res = await cloudHelper.callCloudSumbit('passport/loginPhone', params, { title: '登录中' });
			if (res && res.data && res.data.token) {
				PassportBiz.clearToken();
				PassportBiz.setToken(res.data.token);
				wx.hideLoading();
				// 登录成功后统一回到首页
				wx.reLaunch({ url: '/projects/takephoto/pages/default/index/default_index' });
			} else {
				wx.hideLoading();
			}
		} catch (err) {
			// 错误提示已由 callCloudSumbit 弹出
			wx.hideLoading();
		} finally {
			this.setData({ logging: false });
		}
	},

	/** 手机号一键登录（真机 + 正式 APPID） */
	onGetPhone: async function (e) {
		if (!e.detail || e.detail.errMsg !== 'getPhoneNumber:ok' || !e.detail.code) {
			// 授权失败/开发者工具：切手动登录
			this.setData({ manualMode: true });
			wx.showToast({ title: '当前环境不支持快捷登录，请手动输入手机号', icon: 'none', duration: 2500 });
			return;
		}
		const loginCode = await this._loginCode();
		await this._doLogin({ loginCode, phoneCode: e.detail.code });
	},

	showManual: function () {
		this.setData({ manualMode: true });
	},

	goAgreement: function () {
		wx.navigateTo({ url: '/projects/takephoto/pages/about/index/about_index?key=SETUP_YS' });
	},

	goPrivacy: function () {
		wx.navigateTo({ url: '/projects/takephoto/pages/about/index/about_index?key=SETUP_PRIVACY' });
	},

	bindInput: function (e) {
		this.setData({ phone: e.detail.value });
	},

	/** 手动手机号登录（开发者工具 / 测试号兜底） */
	onManualLogin: async function () {
		const phone = (this.data.phone || '').trim();
		if (!/^1\d{10}$/.test(phone)) {
			wx.showToast({ title: '请输入正确的手机号', icon: 'none' });
			return;
		}
		const loginCode = await this._loginCode();
		await this._doLogin({ loginCode, phone });
	},
});
