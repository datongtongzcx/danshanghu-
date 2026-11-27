 /**
 * Notes: UGC内容校验
 * Ver : CCMiniCloud Framework 2.4.1 ALL RIGHTS RESERVED BY cclinux0730 (wechat)
 * Date:  11-14 07:48:00 
 */

const cloudHelper = require('../helper/cloud_helper.js');
const pageHelper = require('../helper/page_helper.js');
const setting = require('../setting/setting.js');

/**
 * 图片类型校验
 * @param {*} fileName 
 * @param {*} type 
 */
function imgTypeCheck(path, type = ['jpg', 'jpeg', 'png','JPG','JPEG','PNG']) {
	let fmt = path.split(".")[(path.split(".")).length - 1];
	if (type.indexOf(fmt) > -1)
		return true;
	else
		return false;
}

/**
 * 图片大小校验
 * @param {*} size 
 * @param {*} maxSize 
 */
function imgSizeCheck(size, maxSize) {
	return size < maxSize;
}

/**
 * 云函数图片校验（PHP 版已停用，内容安全由后端 imgSecCheck 承担）
 * 保留导出以兼容旧引用，直接放行。
 */
async function imgCheckCloud(path, opt) {
	return true;
}

/**
 * 图像校验
 * @param {*} imgData 
 */
/**
 * 图像内容安全校验
 * PHP 版已由后端 Upload::image() 调用 WechatService::imgSecCheck 统一处理，
 * 前端不再调用 wx.serviceMarket / wx.cloud，直接放行。
 */
async function imgCheck(imgData) {
	return true;
}


module.exports = {
	imgCheck,
	imgCheckCloud,
	imgTypeCheck,
	imgSizeCheck
}