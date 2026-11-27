const AdminBiz = require('../../../../../../comm/biz/admin_biz.js');
const pageHelper = require('../../../../../../helper/page_helper.js');
const cloudHelper = require('../../../../../../helper/cloud_helper.js');

Page({

	data: {
		isLoad: false,
	},

	onLoad: function (options) {
		if (!AdminBiz.isAdmin(this)) return;
		this._getSearchMenu();
	},

	onShow: function () { },

	url: function (e) {
		pageHelper.url(e, this);
	},

	bindCommListCmpt: function (e) {
		pageHelper.commListListener(this, e);
	},

	_getSearchMenu: function () {
		let sortMenus = [
			{ label: '全部', type: '', value: '' },
			{ label: '待审核', type: 'status', value: 0 },
			{ label: '已通过', type: 'status', value: 1 },
			{ label: '已驳回', type: 'status', value: 2 },
		];
		this.setData({ sortMenus });
	},

	bindAuditTap: function (e) {
		if (!AdminBiz.isAdmin(this)) return;
		let id = pageHelper.dataset(e, 'id');
		wx.navigateTo({ url: '../detail/admin_shop_detail?id=' + id });
	},
});
