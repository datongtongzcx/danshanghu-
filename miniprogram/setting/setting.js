module.exports = {
	//### 环境相关 
	CLOUD_ID: 'cloud1-3go08kosfd9d453c', // 原云环境ID，PHP 版不再使用，保留兼容

	// PHP 后端域名（不带结尾 /，需HTTPS、已备案，并与 .env 的 APP_URL 一致）
	API_BASE: 'https://star.zsgylsupreme-group.cn',

	// #### 版本信息 
	VER: 'build 2023.10.01',
	COMPANY: '联系作者',

	// #### 系统参数 
	IS_SUB: false,
	IS_DEMO: false,
	MOBILE_CHECK: false,

	IMG_UPLOAD_SIZE: 20,

	// #### 缓存相关
	CACHE_IS_LIST: true,
	CACHE_LIST_TIME: 60 * 30,
}
