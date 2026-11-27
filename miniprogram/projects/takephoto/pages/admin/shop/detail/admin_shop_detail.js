const AdminBiz = require('../../../../../../comm/biz/admin_biz.js');
const pageHelper = require('../../../../../../helper/page_helper.js');
const cloudHelper = require('../../../../../../helper/cloud_helper.js');

Page({

	data: {
		isLoad: false,
		id: 0,
		record: null,
	},

	onLoad: function (options) {
		if (!AdminBiz.isAdmin(this)) return;
		if (options && options.id) {
			this.setData({ id: options.id });
			this._load();
		}
	},

	_load: async function () {
		let params = { id: this.data.id };
		let res = await cloudHelper.callCloudData('admin/shop_detail', params, { title: 'bar' });
		if (res) {
			this.setData({ record: res, isLoad: true });
		}
	},

	preview: function (e) {
		let url = pageHelper.dataset(e, 'url');
		if (!url) return;
		let urls = (this.data.record.media || [])
			.filter(m => m.type == 1)
			.map(m => m.file_path);
		if (!urls.length) urls = [url];
		wx.previewImage({ current: url, urls: urls });
	},

	bindPassTap: async function () {
		let params = { id: this.data.id, status: 1 };
		try {
			await cloudHelper.callCloudSumbit('admin/shop_audit', params, { title: '审核中' });
			wx.showToast({ title: '已通过', icon: 'success' });
			setTimeout(function () { wx.navigateBack(); }, 800);
		} catch (e) { }
	},

	bindRejectTap: async function () {
		let that = this;
		wx.showModal({
			title: '驳回',
			editable: true,
			placeholderText: '请填写驳回原因',
			success: async function (r) {
				if (!r.confirm) return;
				let reason = (r.content || '').trim();
				if (!reason) {
					wx.showToast({ title: '请填写驳回原因', icon: 'none' });
					return;
				}
				let params = { id: that.data.id, status: 2, reject_reason: reason };
				try {
					await cloudHelper.callCloudSumbit('admin/shop_audit', params, { title: '审核中' });
					wx.showToast({ title: '已驳回', icon: 'success' });
					setTimeout(function () { wx.navigateBack(); }, 800);
				} catch (e) { }
			}
		});
	},
});
