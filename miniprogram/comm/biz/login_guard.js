/**
 * 全局登录守卫
 *
 * 需求：未登录时，进入任意页面、执行任意操作都立即跳到登录页；
 *       登录成功后统一回到首页。
 *
 * 三层防护：
 * 1. installPageGuard() 包装全局 Page，拦截所有页面的 onLoad/onShow 与自定义方法（覆盖「任意操作」）
 * 2. initPage() 兜底（全局包装不可用时，仍覆盖主要业务页）
 * 3. callCloud() 兜底（覆盖自定义组件等绕过页面方法的请求）
 *
 * 只依赖底层缓存模块，避免与 passport_biz / cloud_helper 形成循环依赖。
 */

const cacheHelper = require('../../helper/cache_helper.js');
const constants = require('../constants.js');

const LOGIN_PAGE = '/projects/takephoto/pages/my/login/my_login';
const HOME_PAGE = '/projects/takephoto/pages/default/index/default_index';

// 登录接口本身必须放行，否则无法登录
const LOGIN_FREE_ROUTES = ['passport/login', 'passport/loginPhone'];

// 不包装的标准生命周期（避免破坏分享、下拉、页面卸载等行为）
const LIFE_CYCLE = [
	'onLoad', 'onShow', 'onReady', 'onHide', 'onUnload',
	'onPullDownRefresh', 'onReachBottom', 'onPageScroll', 'onResize',
	'onTabItemTap', 'onShareAppMessage', 'onShareTimeline', 'onAddToFavorites'
];

let installed = false;
let lastRedirectAt = 0;

/** token 里的 id 可能是数字，统一字符串化判断 */
function isLogin() {
	const token = cacheHelper.get(constants.CACHE_TOKEN);
	const id = token && token.id;
	return String(id === undefined || id === null ? '' : id).length > 0;
}

function isLoginFree(name, path) {
	return LOGIN_FREE_ROUTES.indexOf(name) >= 0 || LOGIN_FREE_ROUTES.indexOf(path) >= 0;
}

function isLoginPage(route) {
	return typeof route === 'string' && route.indexOf('pages/my/login/my_login') >= 0;
}

function currentRoute() {
	try {
		const pages = getCurrentPages();
		return pages.length ? (pages[pages.length - 1].route || '') : '';
	} catch (e) {
		return '';
	}
}

/**
 * 校验登录态；未登录立即 reLaunch 到登录页并返回 false。
 * 已在登录页时只返回 false，避免自己跳自己形成循环。
 * 800ms 节流，避免 onLoad/onShow/多次点击触发重复跳转。
 */
function requireLogin(route) {
	if (isLogin()) return true;
	if (isLoginPage(route || currentRoute())) return false;

	const now = Date.now();
	if (now - lastRedirectAt < 800) return false;
	lastRedirectAt = now;
	wx.reLaunch({
		url: LOGIN_PAGE,
		fail: function () { lastRedirectAt = 0; }
	});
	return false;
}

/** 包装全局 Page：所有页面方法与 onLoad/onShow 前置校验 */
function installPageGuard() {
	if (installed) return;
	if (typeof Page !== 'function') return;

	const originPage = Page;
	const wrappedPage = function (options) {
		const out = Object.assign({}, options);

		// 普通方法（含各类 bindtap 事件）：操作前立即校验
		Object.keys(out).forEach(function (key) {
			const fn = out[key];
			if (typeof fn !== 'function' || LIFE_CYCLE.indexOf(key) >= 0) return;
			out[key] = function () {
				if (isLoginPage(this && this.route)) return fn.apply(this, arguments);
				if (!requireLogin(this && this.route)) return;
				return fn.apply(this, arguments);
			};
		});

		// 页面加载 / 显示：未登录直接跳走，不再执行原逻辑（避免未登录就发请求或静默登录）
		['onLoad', 'onShow'].forEach(function (key) {
			const origin = options[key];
			if (typeof origin !== 'function') return;
			out[key] = function () {
				if (isLoginPage(this && this.route)) return origin.apply(this, arguments);
				if (!requireLogin(this && this.route)) return;
				return origin.apply(this, arguments);
			};
		});

		return originPage(out);
	};

	try {
		Page = wrappedPage;
		installed = (Page === wrappedPage);
	} catch (e) {
		installed = false;
	}
}

module.exports = {
	LOGIN_PAGE,
	HOME_PAGE,
	isLogin,
	isLoginFree,
	isLoginPage,
	requireLogin,
	installPageGuard
};
