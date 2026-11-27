const cloudHelper = require('../../../../../helper/cloud_helper.js');
const ProjectBiz = require('../../../biz/project_biz.js');
const PassportBiz = require('../../../../../comm/biz/passport_biz.js');

Page({
	data: {
		accountText: '未登录',
		total: '0.00',
		pending: '0.00',
		payFilled: false,
	},

	onLoad: function (options) {
		ProjectBiz.initPage(this);
	},

	onShow: function () {
		if (!PassportBiz.isLogin()) {
			// 未登录 → 手机号一键登录页
			wx.reLaunch({ url: '/projects/takephoto/pages/my/login/my_login' });
			return;
		}
		this._loadUser();
		this._loadPayStatus();
	},

	// 用户信息：手机号 + 收益
	_loadUser: async function () {
		try {
			let user = await cloudHelper.callCloudData('passport/my_detail', {}, { title: 'bar' });
			if (!user) return;

			let account = user.USER_MOBILE || user.USER_NAME || '用户';
			let total = Number(user.USER_BALANCE || 0);
			this.setData({
				accountText: account,
				total: total.toFixed(2),
			});
		} catch (err) { }
	},

	// 收款信息填写状态
	_loadPayStatus: async function () {
		try {
			let pay = await cloudHelper.callCloudData('getPayInfo', {});
			this.setData({
				payFilled: !!(pay && pay.PAY_ACCOUNT),
			});
		} catch (err) { }
	},

	// 返回发帖（首页）
	goPost: function () {
		wx.reLaunch({ url: '/projects/takephoto/pages/default/index/default_index' });
	},

	// 提交记录
	goRecords: function () {
		wx.navigateTo({ url: '/projects/takephoto/pages/shop/my_list/shop_my_list' });
	},

	// 收款信息
	goPay: function () {
		wx.navigateTo({ url: '/projects/takephoto/pages/my/pay/pay' });
	},

	goAgreement: function () {
		wx.navigateTo({ url: '/projects/takephoto/pages/about/index/about_index?key=SETUP_YS' });
	},

	goPrivacy: function () {
		wx.navigateTo({ url: '/projects/takephoto/pages/about/index/about_index?key=SETUP_PRIVACY' });
	},

	// 退出登录
	bindLogout: function () {
		wx.showModal({
			title: '温馨提示',
			content: '确定要退出登录吗？',
			success: (res) => {
				if (!res.confirm) return;
				PassportBiz.clearToken();
				wx.reLaunch({ url: '/projects/takephoto/pages/my/login/my_login' });
			},
		});
	},
});
