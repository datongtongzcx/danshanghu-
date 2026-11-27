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
			{ label: '待打款', type: 'status', value: 0 },
			{ label: '已打款', type: 'status', value: 1 },
		];
		this.setData({ sortMenus });
	},

	bindPaidTap: async function (e) {
		if (!AdminBiz.isAdmin(this)) return;
		let id = pageHelper.dataset(e, 'id');
		let that = this;

		pageHelper.showConfirm('确认已完成线下打款？将扣减用户余额', async function () {
			try {
				await cloudHelper.callCloudSumbit('admin/withdraw_mark', { id }, { title: '处理中' });
				if (that.data.dataList && that.data.dataList.list) {
					pageHelper.modifyListNode(id, that.data.dataList.list, 'status', 1, 'id');
					that.setData({ dataList: that.data.dataList });
				}
				pageHelper.showSuccToast('已标记打款');
			} catch (err) { }
		});
	},
});
