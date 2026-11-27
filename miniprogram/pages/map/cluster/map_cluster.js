/**
 * 已拍地图：顶部工具栏 + 底部全屏地图（点聚合）
 *
 * 核心逻辑：
 * 1. onReady 里通过 wx.createMapContext('mapCluster', this) 获取 MapContext。
 *    <map> 是原生组件，onLoad 时节点尚未渲染，createMapContext 拿到的是
 *    空上下文，后续 initMarkerCluster / addMarkers 会静默失败；
 *    onReady 表示页面（含原生组件）首次渲染完成，上下文才有效。
 * 2. 先 initMarkerCluster 开启点聚合（gridSize:60, zoomOnClick:true）。
 * 3. 在 complete 回调里用 addMarkers 注入数据，每条 marker 带 joinCluster:true。
 * 4. 省 / 市两级联动（区域数据严格来自 region_data.js 的用户清单）。
 * 5. 点击具体店铺弹窗显示名称及归属；点击聚合点（找不到 id）忽略。
 *
 * 不依赖腾讯地图 Key，纯微信原生 <map> + 本地区域数据。
 */

const { REGIONS, ALL_CENTER } = require('./region_data.js');

// 模拟店铺业态，用于生成演示数据
const SHOP_TYPES = ['便利店', '奶茶店', '水果店', '小吃铺', '咖啡馆', '药店', '生鲜超市', '面馆'];

/**
 * 生成模拟「已拍店铺」：每个地级市 1 家。
 * 直辖市在清单里市列表为空数组，直接用省级中心生成 1 家（city 记为省名）。
 * 坐标为市中心附近确定性偏移，真实业务换成后端接口即可。
 */
function buildAllShops() {
	const list = [];
	let id = 1;
	for (let p = 0; p < REGIONS.length; p++) {
		const province = REGIONS[p];
		if (province.cities.length === 0) {
			list.push({
				id: id++,
				name: province.name.replace(/[省市]$/, '') + SHOP_TYPES[p % SHOP_TYPES.length],
				province: province.name,
				city: province.name,
				lat: province.lat,
				lng: province.lng,
			});
			continue;
		}
		for (let c = 0; c < province.cities.length; c++) {
			const city = province.cities[c];
			const angle = (c + 1) * 1.7 + p * 0.1;
			const radius = 0.008 + (c % 3) * 0.006;
			list.push({
				id: id++,
				name: city.name.replace(/市$/, '') + SHOP_TYPES[(p + c) % SHOP_TYPES.length],
				province: province.name,
				city: city.name,
				lat: city.lat + Math.sin(angle) * radius,
				lng: city.lng + Math.cos(angle) * radius,
			});
		}
	}
	return list;
}
const ALL_SHOPS = buildAllShops();

/**
 * 构建 picker 的两列数据：省 / 市。
 * 索引 0 固定为「不限」，regionIndex 的 p/c 为 0 时表示该层级不限，
 * 大于 0 时对应 REGIONS[p-1] / cities[c-1]。
 */
function buildRange(p) {
	const provinces = ['不限'].concat(REGIONS.map(r => r.name));
	let cities = ['不限'];
	if (p > 0) {
		cities = cities.concat(REGIONS[p - 1].cities.map(ci => ci.name));
	}
	return [provinces, cities];
}

// 初始层级：浙江省 / 杭州市（从数据中动态查找，避免写死索引）
const INIT_P = REGIONS.findIndex(r => r.name === '浙江省') + 1;
const INIT_C = INIT_P > 0
	? REGIONS[INIT_P - 1].cities.findIndex(c => c.name === '杭州市') + 1
	: 0;

Page({
	data: {
		// 省市两级联动
		regionRange: buildRange(INIT_P),
		regionIndex: [INIT_P, Math.max(INIT_C, 0)],
		regionText: INIT_P > 0 && INIT_C > 0 ? '浙江省 · 杭州市' : '全部区域',

		// 当前区域统计
		shopCount: 0,

		// 搜索框
		searchVal: '',

		// 地图初始中心 + 缩放
		longitude: 120.1551,
		latitude: 30.2741,
		scale: 11,
	},

	/** ★ MapContext 必须在 onReady 获取，不能在 onLoad ★ */
	onReady: function () {
		this.mapCtx = wx.createMapContext('mapCluster', this);

		// 先初始化点聚合（务必在 addMarkers 之前）
		this.mapCtx.initMarkerCluster({
			enableDefaultStyle: true, // 使用微信默认聚合样式
			zoomOnClick: true,        // 点击聚合点自动放大
			gridSize: 60,             // 聚合网格大小(px)
			complete: () => {
				// 初始化成功后再注入数据
				this.refreshMarkers();
			},
		});
	},

	/** 按当前省 / 市筛选店铺，并计算地图中心与缩放级别 */
	getRegionState: function (p, c) {
		if (p === 0) {
			// 全部区域：展示全部店铺，正好用点聚合防止重叠
			return { shops: ALL_SHOPS, center: ALL_CENTER, scale: 4, text: '全部区域' };
		}

		const province = REGIONS[p - 1];
		let shops = ALL_SHOPS.filter(s => s.province === province.name);
		let center = { lng: province.lng, lat: province.lat };
		let scale = 7;
		let text = province.name;

		if (c > 0) {
			const city = province.cities[c - 1];
			shops = shops.filter(s => s.city === city.name);
			center = { lng: city.lng, lat: city.lat };
			scale = 12;
			text = province.name + ' · ' + city.name;
		}
		return { shops, center, scale, text };
	},

	/** 清空旧标记点并注入当前区域的店铺（每条带 joinCluster:true） */
	refreshMarkers: function (shops) {
		if (!this.mapCtx) return;
		const list = shops || this.shopList || [];
		this.shopList = list; // 供 bindmarkertap 反查

		const markers = list.map(shop => ({
			id: shop.id,
			latitude: shop.lat,
			longitude: shop.lng,
			width: 32,
			height: 32,
			iconPath: '/images/shop-icon.png',
			joinCluster: true, // ★ 必须：参与点聚合
		}));

		// clear:true 先清空旧区域的点，再一次性注入，避免两次异步调用产生竞态
		this.mapCtx.addMarkers({
			markers: markers,
			clear: true,
			complete: res => console.log('addMarkers complete:', res),
		});

		this.setData({ shopCount: list.length });
	},

	/** 应用某个区域：更新中心点、缩放、文案、标记点 */
	applyRegion: function (p, c) {
		const state = this.getRegionState(p, c);
		this.setData({
			regionIndex: [p, c],
			regionRange: buildRange(p),
			regionText: state.text,
			longitude: state.center.lng,
			latitude: state.center.lat,
			scale: state.scale,
		});
		this.currentCenter = state.center;
		this.refreshMarkers(state.shops);
	},

	// ===== 顶部交互 =====

	/** picker 滚动「省」列时联动「市」列 */
	onRegionColumnChange: function (e) {
		const column = Number(e.detail.column);
		const value = Number(e.detail.value);
		if (column !== 0) return; // 市列无需联动

		this.setData({
			regionIndex: [value, 0], // 换省后市重置为「不限」
			regionRange: buildRange(value),
		});
	},

	/** picker 点击「确定」后应用所选省 / 市 */
	onRegionChange: function (e) {
		const v = e.detail.value || [0, 0];
		this.applyRegion(Number(v[0]) || 0, Number(v[1]) || 0);
	},

	// 搜索输入
	onSearchInput: function (e) {
		this.setData({ searchVal: e.detail.value });
	},

	/** 查询：按店名 / 省 / 市匹配，定位到第一个结果所在区域 */
	onQuery: function () {
		const kw = (this.data.searchVal || '').trim();
		if (!kw) {
			wx.showToast({ title: '请输入省 / 市或店铺名', icon: 'none' });
			return;
		}

		const hit = ALL_SHOPS.find(s =>
			s.name.indexOf(kw) >= 0 || s.province.indexOf(kw) >= 0 || s.city.indexOf(kw) >= 0
		);
		if (!hit) {
			wx.showToast({ title: '未找到匹配的已拍店铺', icon: 'none' });
			return;
		}

		const p = REGIONS.findIndex(r => r.name === hit.province) + 1;
		const c = p > 0 ? REGIONS[p - 1].cities.findIndex(ci => ci.name === hit.city) + 1 : 0;
		this.applyRegion(Math.max(p, 0), Math.max(c, 0));
		wx.showToast({ title: '已定位：' + hit.name, icon: 'none' });
	},

	// 拍店需求按钮
	onRequirement: function () {
		wx.showModal({
			title: '拍店需求',
			content: '在此发布/查看需要拍摄的店铺需求（演示）',
			showCancel: false,
			confirmText: '知道了',
		});
	},

	/** 悬浮「重新定位」：回到当前所选区域中心 */
	onRelocation: function () {
		if (!this.mapCtx) return;
		const idx = this.data.regionIndex;
		const state = this.getRegionState(idx[0], idx[1]);
		this.setData({
			longitude: state.center.lng,
			latitude: state.center.lat,
			scale: state.scale,
		});
	},

	// ===== 地图点击 =====

	/** 监听 bindmarkertap：具体店铺弹窗，聚合点忽略 */
	onMarkerTap: function (e) {
		const markerId = e.detail.markerId;
		const shop = (this.shopList || []).find(s => s.id === markerId);
		if (!shop) {
			// 聚合点：微信已按 zoomOnClick 自动放大，这里不弹窗
			return;
		}
		const region = shop.city === shop.province
			? shop.province
			: shop.province + ' ' + shop.city;
		wx.showModal({
			title: '店铺信息',
			content: '店铺名称：' + shop.name + '\n所在区域：' + region,
			showCancel: false,
			confirmText: '知道了',
		});
	},
});
