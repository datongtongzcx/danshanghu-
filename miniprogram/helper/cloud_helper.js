/**
 * Notes: 请求类库（PHP 版：wx.request / wx.uploadFile 替代云函数）
 * 返回结构统一为 { code, data, msg }，code=0 成功
 */

const helper = require('./helper.js');
const timeHelper = require('../helper/time_helper.js');
const setting = require('../setting/setting.js');
const constants = require('../comm/constants.js');
const cacheHelper = require('./cache_helper.js');
const loginGuard = require('../comm/biz/login_guard.js');

// 兼容旧引用（PHP 端成功码为 0）
const CODE = {
	SUCC: 0,
	SVR: 500,
	LOGIC: 1600,
	DATA: 1301,
	HEADER: 1302,
	ADMIN_ERROR: 2401,
	WORK_ERROR: 2501
};

/**
 * name -> path 映射表示例
 * 未在此列出的 name 直接当作接口路径使用（如 'passport/login' -> 'passport/login'）
 */
const ROUTE_MAP = {
	'passport/login': 'passport/login',
	'passport/my_detail': 'user/info',
	'passport/edit': 'passport/saveProfile',
	'getPayInfo': 'user/getPayInfo',
	'savePayInfo': 'user/savePayInfo',
	'admin/shop_list': 'admin/shop/list',
	'admin/shop_detail': 'admin/shop/detail',
	'admin/shop_audit': 'admin/shop/audit',
	'admin/shop_delete': 'admin/shop/delete',
	'admin/withdraw_list': 'admin/shop/withdrawList',
	'admin/withdraw_mark': 'admin/shop/markPaid',
	'shop/my_list': 'shop/myList',
	'news/list': 'news/list',
	'news/detail': 'news/detail',
	'activity/list': 'activity/list',
	'activity/detail': 'activity/detail',
	'activity/join': 'activity/join',
	'activity/my_join_list': 'activity/myJoin',
	'score/my_list': 'score/list',
	'score/rank': 'score/rank',
	'goods/list': 'goods/list',
	'goods/detail': 'goods/detail',
	'goods/order': 'order/create',
	'goods/my_order_list': 'order/list',
	'admin/setup_qr': 'admin/setup/setup_qr'
};

function toPath(name) {
	return ROUTE_MAP[name] || name;
}

// 列表/详情类走 GET，其余走 POST
function isGet(path) {
	return /(list|detail|info|rank|get|myJoin|join_list|joinList)$/i.test(path.split('/').pop());
}

function getToken(name) {
	// 后台接口优先读 admin_token；用户端 token 由 PassportBiz 存在 CACHE_TOKEN 键下（带过期时间），兼容旧 'token' 键
	let token = '';
	if (name && name.indexOf('admin/') === 0) {
		token = wx.getStorageSync('admin_token') || cacheHelper.get(constants.CACHE_ADMIN) || '';
	} else {
		token = cacheHelper.get(constants.CACHE_TOKEN) || wx.getStorageSync('token') || '';
	}
	// 登录接口返回的是 { token, status, id, name } 对象，请求头需取其中的 jwt 串
	if (token && typeof token === 'object' && token.token) {
		token = token.token;
	}
	return token;
}

function apiURL(path) {
	return setting.API_BASE.replace(/\/+$/, '') + '/' + path;
}

// 兼容原 dataList 依赖的 size / count 字段
function normalize(result) {
	if (!result || !result.data || !Array.isArray(result.data.list)) return result;
	const d = result.data;
	if (!d.size) d.size = d.limit || 20;
	if (d.count === undefined && d.total !== undefined) {
		d.count = Math.ceil(d.total / (d.size || 20));
	}
	return result;
}

/**
 * 统一请求入口
 * @param {string} name 旧云函数路由名 / 新接口路径
 * @param {object} data 请求参数（GET 自动转 query，POST 转 json body）
 * @param {object} options 可选，兼容原 { title, hint } 加载提示
 */
function callCloud(name, data = {}, options = {}) {
	const path   = toPath(name);

	// 未登录：除登录接口外一律拦截，立即跳登录页，不再发请求
	if (!loginGuard.isLoginFree(name, path) && !loginGuard.requireLogin()) {
		return Promise.reject('请先登录');
	}

	const method = isGet(path) ? 'GET' : 'POST';

	let title = (helper.isDefined(options) && helper.isDefined(options.title)) ? options.title : '加载中';
	let hint  = (helper.isDefined(options) && helper.isDefined(options.hint)) ? options.hint : true;

	if (hint) {
		if (title == 'bar') wx.showNavigationBarLoading();
		else wx.showLoading({ title: title, mask: true });
	}

	return new Promise(function (resolve, reject) {
		wx.request({
			url: apiURL(path),
			method,
			data,
			header: {
				'content-type': 'application/json',
				'token': getToken(name)
			},
			success: function (res) {
				const result = res.data || {};
				if (result.code !== 0) {
					const msg = result.msg || '系统开小差了，请稍后重试';
					if (hint) wx.showModal({ title: '温馨提示', content: msg, showCancel: false });
					reject(msg);
					return;
				}
				resolve(normalize(result));
			},
			fail: function (err) {
				const msg = '网络故障，请稍后重试';
				console.error(err);
				if (hint) wx.showModal({ title: '', content: msg, showCancel: false });
				reject(msg);
			},
			complete: function () {
				if (hint) {
					if (title == 'bar') wx.hideNavigationBarLoading();
					else wx.hideLoading();
				}
			}
		});
	});
}

// 以下保持原签名，内部统一调 callCloud
function callCloudSumbitAsync(route, params = {}, options) {
	if (!helper.isDefined(options)) options = { hint: false };
	if (!helper.isDefined(options.hint)) options.hint = false;
	return callCloud(route, params, options);
}

async function callCloudSumbit(route, params = {}, options = { title: '提交中...' }) {
	if (!helper.isDefined(options)) options = { title: '提交中..' };
	if (!helper.isDefined(options.title)) options.title = '提交中..';
	return await callCloud(route, params, options);
}

async function callCloudData(route, params = {}, options) {
	if (!helper.isDefined(options)) options = { title: '加载中..' };
	if (!helper.isDefined(options.title)) options.title = '加载中..';

	let result = await callCloud(route, params, options).catch(err => null);
	if (result && helper.isDefined(result.data)) {
		result = result.data;
		if (Array.isArray(result)) {
			// 数组处理
		} else if (Object.keys(result).length == 0) {
			result = null;
		}
	}
	return result;
}

async function dataList(that, listName, route, params, options, isReverse = false) {
	if (!helper.isDefined(that.data[listName]) || !that.data[listName]) {
		let data = {};
		data[listName] = {
			page: 1,
			size: 20,
			list: [],
			count: 0,
			total: 0,
			oldTotal: 0
		};
		that.setData(data);
	}

	if (!helper.isDefined(params.isTotal)) params.isTotal = true;

	let page = params.page;
	let count = that.data[listName].count;
	if (page > 1 && page > count) {
		wx.showToast({ duration: 500, icon: 'none', title: '没有更多数据了' });
		return;
	}

	for (let key in params) {
		if (!helper.isDefined(params[key])) delete params[key];
	}

	let oldTotal = 0;
	if (that.data[listName] && that.data[listName].total)
		oldTotal = that.data[listName].total;
	params.oldTotal = oldTotal;

	await callCloud(route, params, options).then(function (res) {
		let dataList = res.data;
		let tList = that.data[listName].list;

		if (dataList.page == 1) {
			tList = res.data.list;
		} else if (dataList.page > that.data[listName].page) {
			if (isReverse) tList = res.data.list.concat(tList);
			else tList = tList.concat(res.data.list);
		} else {
			return;
		}

		dataList.list = tList;
		let listData = {};
		listData[listName] = dataList;
		that.setData(listData);
	}).catch(err => {
		console.log(err);
	});
}

// 图片已是完整 URL，无需再换临时链接
async function getTempFileURLOne(fileID) {
	return fileID || '';
}

/**
 * 临时图片上传：wx.uploadFile -> POST upload/image
 * 返回数组内的临时路径会被替换为完整 URL
 */
async function transTempPics(imgList, dir, id, prefix = '') {
	if (setting.IS_DEMO) return imgList;

	if (prefix && !prefix.endsWith('_')) prefix += '_';
	if (!id) id = timeHelper.time('YMD');

	for (let i = 0; i < imgList.length; i++) {
		let filePath = imgList[i];
		if (!filePath) continue;

		// 仅处理本地临时文件；已是 http(s) 的完整 URL 直接保留
		if (filePath.includes('tmp') || filePath.includes('temp') || filePath.includes('wxfile')) {
			await new Promise(function (resolve) {
				wx.uploadFile({
					url: apiURL('upload/image'),
					filePath,
					name: 'file',
					formData: { dir: dir || '', id: String(id), prefix },
					header: { token: getToken('upload/image') },
					success: function (res) {
						try {
							let body = typeof res.data === 'string' ? JSON.parse(res.data) : res.data;
							if (body && body.code === 0 && body.data && body.data.url) {
								imgList[i] = body.data.url;
							}
						} catch (e) {
							console.error(e);
						}
						resolve();
					},
					fail: function (err) {
						console.error(err);
						resolve();
					}
				});
			});
		}
	}
	return imgList;
}

/**
 * 单图上传：POST upload/image，成功返回完整 URL，失败 reject（带后端 msg）
 * 供收款二维码等「选完即上传」的场景使用
 */
function uploadImage(filePath, formData = {}) {
	return new Promise(function (resolve, reject) {
		wx.uploadFile({
			url: apiURL('upload/image'),
			filePath,
			name: 'file',
			formData,
			header: { token: getToken('upload/image') },
			success: function (res) {
				try {
					const body = typeof res.data === 'string' ? JSON.parse(res.data) : res.data;
					if (body && body.code === 0 && body.data && body.data.url) resolve(body.data.url);
					else reject(new Error((body && body.msg) || '上传失败'));
				} catch (e) { reject(e); }
			},
			fail: function (err) { reject(err || new Error('上传失败')); }
		});
	});
}

async function transRichEditorTempPics(content, dir, id, route) {
	let imgList = [];
	for (let k = 0; k < content.length; k++) {
		if (content[k].type == 'img') imgList.push(content[k].val);
	}

	imgList = await transTempPics(imgList, dir, id, 'rich');

	let imgIdx = 0;
	for (let k = 0; k < content.length; k++) {
		if (content[k].type == 'img') {
			content[k].val = imgList[imgIdx];
			imgIdx++;
		}
	}

	let params = { id, content };
	try {
		await callCloudSumbit(route, params);
		return content;
	} catch (e) {
		console.error(e);
	}
	return [];
}

async function transCoverTempPics(imgList, dir, id, route) {
	imgList = await transTempPics(imgList, dir, id, 'cover');

	let params = { id, imgList };
	try {
		let res = await callCloudSumbit(route, params);
		return res.data.urls;
	} catch (err) {
		console.error(err);
	}
}

async function transFormsTempPics(forms, dir, id, route) {
	wx.showLoading({ title: '提交中...', mask: true });

	let hasImageForms = [];
	for (let k = 0; k < forms.length; k++) {
		if (forms[k].type == 'image') {
			forms[k].val = await transTempPics(forms[k].val, dir, id, 'image');
			hasImageForms.push(forms[k]);
		} else if (forms[k].type == 'content') {
			let contentVal = forms[k].val;
			for (let j in contentVal) {
				if (contentVal[j].type == 'img') {
					let ret = await transTempPics([contentVal[j].val], dir, id, 'content');
					contentVal[j].val = ret[0];
				}
			}
			hasImageForms.push(forms[k]);
		} else if (forms[k].type == 'file') {
			let fileVal = forms[k].val;
			for (let j in fileVal) {
				let ret = await transTempPics([fileVal[j].path], dir, id, 'file');
				fileVal[j].path = ret[0];
			}
			hasImageForms.push(forms[k]);
		}
	}

	if (hasImageForms.length == 0) return;

	let params = { id, hasImageForms };
	try {
		if (route) await callCloudSumbit(route, params);
	} catch (err) {
		console.error(err);
	}
}

// 图片内容安全由 PHP 端 imgSecCheck 负责，前端不再走云开发校验
async function transTempPicOne(img, dir, id, isCheck = true) {
	let imgList = await transTempPics([img], dir, id);
	return imgList.length == 0 ? '' : imgList[0];
}

module.exports = {
	CODE,
	dataList,
	callCloud,
	callCloudSumbit,
	callCloudData,
	callCloudSumbitAsync,
	transTempPics,
	uploadImage,
	transRichEditorTempPics,
	transCoverTempPics,
	transFormsTempPics,
	getTempFileURLOne,
	transTempPicOne
};
