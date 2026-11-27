const cloudHelper = require('../../../../../helper/cloud_helper.js');
const ProjectBiz = require('../../../biz/project_biz.js');
const setting = require('../../../../../setting/setting.js');

const PAGE_HELPER = require('../../../../../helper/page_helper.js');

Page({
	data: {
		submitting: false,

		// 定位 { lat, lng, address, name }
		location: null,

		// 地址输入框文本（手动输入时可与 location 不同步）
		addressText: '',

		// 店主电话
		phone: '',

		// 四个固定图片槽位
		imgSlots: [
			{ key: 'poster', title: '电话张贴图', sub: '', url: '' },
			{ key: 'front', title: '店铺正面照', sub: '（请注意遮挡电话）', url: '' },
			{ key: 'side', title: '店铺侧面照', sub: '（请注意遮挡电话）', url: '' },
			{ key: 'inside', title: '店铺内部照', sub: '（请注意遮挡电话）', url: '' },
		],

		// 视频 { url, cover, duration }
		video: null,

		uploading: false,
	},

	onLoad: function (options) {
		ProjectBiz.initPage(this);
	},

	/* ========== 顶部导航 ========== */
	goMap: function () {
		wx.showToast({ title: '已拍地图即将上线', icon: 'none' });
	},
	goPay: function () {
		wx.navigateTo({ url: '../../my/pay/pay' });
	},
	goMy: function () {
		wx.navigateTo({ url: '../../index/my_index' });
	},
	goRecords: function () {
		wx.navigateTo({ url: '/projects/takephoto/pages/shop/my_list/shop_my_list' });
	},

	/* ========== 定位 ========== */
	// 实地拍摄：点击后自动 GPS 定位，并经后端逆地理编码直接解析出中文详细地址
	bindGpsTap: function () {
		const that = this;
		wx.showLoading({ title: '定位中', mask: true });
		wx.getLocation({
			type: 'gcj02',
			isHighAccuracy: true,
			success: async function (res) {
				const lat = res.latitude;
				const lng = res.longitude;

				// 优先：基础库直接返回地址则一次点击全自动完成
				if (res.address) {
					wx.hideLoading();
					that.setData({
						location: { lat: lat, lng: lng, address: res.address, name: res.name || '' },
						addressText: res.name || res.address
					});
					wx.showToast({ title: '定位成功', icon: 'success' });
					return;
				}

				// 其次：调用后端逆地理编码，自动解析中文地址（无需手动选点）
				try {
					const geo = await cloudHelper.callCloudData('home/geocode', { lat: lat, lng: lng }, { hint: false });
					if (geo && geo.address) {
						wx.hideLoading();
						that.setData({
							location: { lat: lat, lng: lng, address: geo.address, name: geo.name || '' },
							addressText: geo.name || geo.address
						});
						wx.showToast({ title: '定位成功', icon: 'success' });
						return;
					}
				} catch (e) { /* 走下面的兜底 */ }

				// 兜底：未配置地图 Key 或解析失败时，以当前坐标弹地图选点补全地址
				wx.hideLoading();
				that.setData({
					location: { lat: lat, lng: lng, address: 'GPS实时定位（待确认地址）', name: '' },
					addressText: ''
				});
				wx.chooseLocation({
					latitude: lat,
					longitude: lng,
					success: function (loc) {
						that.setData({
							location: {
								lat: loc.latitude || lat,
								lng: loc.longitude || lng,
								address: loc.address || '',
								name: loc.name || '',
							},
							addressText: loc.name || loc.address || ''
						});
					},
					fail: function () {
						const cur = that.data.location;
						if (cur) {
							that.setData({
								location: { lat: cur.lat, lng: cur.lng, address: 'GPS实时定位', name: '' }
							});
						}
					}
				});
			},
			fail: function () {
				wx.hideLoading();
				wx.showToast({ title: '定位失败，请检查定位授权', icon: 'none' });
			},
		});
	},

	// 线上获取：地图选点
	bindChooseTap: function () {
		const that = this;
		wx.chooseLocation({
			success: function (res) {
				that.setData({
					location: {
						lat: res.latitude,
						lng: res.longitude,
						address: res.address || '',
						name: res.name || '',
					},
					addressText: res.name || res.address || ''
				});
			},
			fail: function () { }
		});
	},

	onAddressInput: function (e) {
		this.setData({ addressText: e.detail.value });
	},

	onPhoneInput: function (e) {
		this.setData({ phone: e.detail.value });
	},

	/* ========== 店主电话 ========== */
	// 店主电话是第三方号码，改为手动录入；不再使用微信「手机号快速验证」
	// （该组件只能取当前微信用户手机号，且未开通/游客模式会报 errorCode:-10000）
	bindGetPhone: function () {
		if (!this.data.location) {
			wx.showToast({ title: '请先获取线索', icon: 'none' });
			return;
		}
		const that = this;
		wx.showModal({
			title: '店主电话',
			editable: true,
			placeholderText: '请输入店主电话',
			success: function (r) {
				if (!r.confirm) return;
				let phone = (r.content || '').trim();
				if (!/^1\d{10}$/.test(phone)) {
					wx.showToast({ title: '手机号格式不正确', icon: 'none' });
					return;
				}
				that.setData({ phone: phone });
			}
		});
	},

	/* ========== 上传 ========== */
	_upload: function (filePath, duration) {
		const url = setting.API_BASE.replace(/\/+$/, '') + '/upload/image';
		let token = wx.getStorageSync('token') || '';
		if (token && typeof token === 'object' && token.token) token = token.token;

		return new Promise(function (resolve, reject) {
			wx.uploadFile({
				url: url,
				filePath: filePath,
				name: 'file',
				formData: duration ? { duration: String(duration) } : {},
				header: { token: token },
				success: function (res) {
					try {
						const body = typeof res.data === 'string' ? JSON.parse(res.data) : res.data;
						if (body && body.code === 0 && body.data) resolve(body.data);
						else reject(new Error((body && body.msg) || '上传失败'));
					} catch (e) { reject(e); }
				},
				fail: function (err) { reject(err || new Error('上传失败')); },
			});
		});
	},

	uploadImg: function (e) {
		if (this.data.uploading) return;
		const key = PAGE_HELPER.dataset(e, 'key');
		const that = this;

		wx.chooseMedia({
			count: 1,
			mediaType: ['image'],
			sourceType: ['album', 'camera'],
			success: async function (res) {
				that.setData({ uploading: true });
				wx.showLoading({ title: '上传中', mask: true });
				try {
					const data = await that._upload(res.tempFiles[0].tempFilePath);
					const slots = that.data.imgSlots.slice();
					const idx = slots.findIndex(s => s.key === key);
					if (idx > -1) {
						slots[idx].url = data.url;
						that.setData({ imgSlots: slots });
					}
				} catch (err) {
					wx.showToast({ title: (err && err.message) || '上传失败', icon: 'none' });
				} finally {
					that.setData({ uploading: false });
					wx.hideLoading();
				}
			},
		});
	},

	uploadVideo: function () {
		if (this.data.uploading || this.data.video) return;
		const that = this;

		wx.chooseMedia({
			count: 1,
			mediaType: ['video'],
			sourceType: ['album', 'camera'],
			maxDuration: 60,
			minDuration: 10,
			success: async function (res) {
				const f = res.tempFiles[0];
				const dur = Math.round(f.duration || 0);
				if (dur < 10 || dur > 60) {
					wx.showToast({ title: '视频时长需为 10~60 秒', icon: 'none' });
					return;
				}

				that.setData({ uploading: true });
				wx.showLoading({ title: '上传中', mask: true });
				try {
					const data = await that._upload(f.tempFilePath, dur);
					that.setData({
						video: {
							url: data.url,
							cover: f.thumbTempFilePath || '',
							duration: data.duration || dur,
						}
					});
				} catch (err) {
					wx.showToast({ title: (err && err.message) || '上传失败', icon: 'none' });
				} finally {
					that.setData({ uploading: false });
					wx.hideLoading();
				}
			},
		});
	},

	delImg: function (e) {
		const key = PAGE_HELPER.dataset(e, 'key');
		const slots = this.data.imgSlots.slice();
		const idx = slots.findIndex(s => s.key === key);
		if (idx > -1) {
			slots[idx].url = '';
			this.setData({ imgSlots: slots });
		}
	},

	delVideo: function () {
		this.setData({ video: null });
	},

	previewImg: function (e) {
		const key = PAGE_HELPER.dataset(e, 'key');
		const slot = this.data.imgSlots.find(s => s.key === key);
		if (!slot || !slot.url) return;
		wx.previewImage({ current: slot.url, urls: [slot.url] });
	},

	previewVideo: function () {
		const v = this.data.video;
		if (!v) return;
		if (wx.previewMedia) {
			wx.previewMedia({ sources: [{ url: v.url, type: 'video' }], current: 0 });
		}
	},

	/* ========== 提交 ========== */
	bindSubmit: async function () {
		const d = this.data;
		if (d.submitting) return;

		if (!d.location) { wx.showToast({ title: '请先获取店铺位置', icon: 'none' }); return; }
		if (!/^1\d{10}$/.test(d.phone)) { wx.showToast({ title: '请填写正确的店主电话', icon: 'none' }); return; }

		const emptySlot = d.imgSlots.find(s => !s.url);
		if (emptySlot) { wx.showToast({ title: '请上传：' + emptySlot.title, icon: 'none' }); return; }
		if (!d.video) { wx.showToast({ title: '请上传 1 个视频 (10s~60s)', icon: 'none' }); return; }

		// 店铺名：用定位地址自动生成（参考样式无店铺名输入框）
		let shopName = d.addressText || d.location.name || d.location.address || '';
		shopName = shopName.replace(/\s+/g, ' ').trim().slice(0, 50);
		if (!shopName) shopName = '实地采集' + (d.location.lng.toFixed(4));

		const media = d.imgSlots.map(s => ({ url: s.url, type: 1, duration: 0 }));
		media.push({ url: d.video.url, type: 2, duration: d.video.duration || 0 });

		const params = {
			shop_name: shopName,
			phone: d.phone,
			lat: d.location.lat,
			lng: d.location.lng,
			media: media,
		};

		this.setData({ submitting: true });
		try {
			await cloudHelper.callCloudSumbit('shop/submit', params, { title: '提交中' });
			wx.showModal({
				title: '提交成功',
				content: '可在提交记录中查看审核状态',
				confirmText: '查看记录',
				cancelText: '返回',
				success: function (res) {
					if (res.confirm) wx.navigateTo({ url: '/projects/takephoto/pages/shop/my_list/shop_my_list' });
					else wx.navigateBack();
				},
			});
		} catch (err) {
			// 错误提示已由 callCloudSumbit 弹出
		} finally {
			this.setData({ submitting: false });
		}
	},
});
