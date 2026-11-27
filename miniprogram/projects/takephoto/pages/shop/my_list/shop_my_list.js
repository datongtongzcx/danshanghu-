const cloudHelper = require('../../../../../helper/cloud_helper.js');
const ProjectBiz = require('../../../biz/project_biz.js');
const PassportBiz = require('../../../../../comm/biz/passport_biz.js');

Page({
	data: {
		list: [],
		page: 1,
		limit: 20,
		total: 0,
		loading: false,
		noMore: false,
		status: '',
		statusMenus: [
			{ label: '全部', value: '' },
			{ label: '待审核', value: '0' },
			{ label: '审核通过', value: '1' },
			{ label: '审核驳回', value: '2' },
		],
	},

	onLoad: function () {
		ProjectBiz.initPage(this);
		if (!PassportBiz.loginMustBackWin(this)) return;
		this.loadList(true);
	},

	onPullDownRefresh: async function () {
		await this.loadList(true);
		wx.stopPullDownRefresh();
	},

	onReachBottom: function () {
		if (!this.data.noMore && !this.data.loading) this.loadList(false);
	},

	bindStatusTap: function (e) {
		const value = e.currentTarget.dataset.value || '';
		if (value === this.data.status) return;
		this.setData({ status: value }, () => this.loadList(true));
	},

	loadList: async function (reset) {
		if (this.data.loading) return;
		const page = reset ? 1 : this.data.page + 1;
		this.setData({ loading: true });

		const res = await cloudHelper.callCloudData('shop/my_list', {
			page: page,
			limit: this.data.limit,
			status: this.data.status,
		});

		if (!res || !Array.isArray(res.list)) {
			this.setData({ loading: false, noMore: true });
			return;
		}

		const list = reset ? res.list : this.data.list.concat(res.list);
		this.setData({
			list: list,
			page: res.page || page,
			total: res.total || 0,
			noMore: list.length >= (res.total || 0),
			loading: false,
		});
	},

	goBack: function () {
		wx.navigateBack({
			delta: 1,
			fail: function () {
				wx.reLaunch({ url: '/projects/takephoto/pages/default/index/default_index' });
			},
		});
	},

	goMy: function () {
		if (PassportBiz.isLogin()) {
			wx.navigateTo({ url: '/projects/takephoto/pages/my/index/my_index' });
		} else {
			wx.navigateTo({ url: '/projects/takephoto/pages/my/login/my_login' });
		}
	},
});
