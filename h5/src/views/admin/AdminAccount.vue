<template>
  <div class="admin-pc">
    <h1 class="admin-page-title">账号与角色管理</h1>

    <div class="admin-toolbar">
      <button @click="openAdd">新增管理员</button>
      <span class="admin-tip">超级管理员可新增、编辑、删除管理员；普通/项目管理员仅可查看。</span>
    </div>

    <table class="admin-table">
      <thead>
        <tr>
          <th style="width:60px">ID</th>
          <th>账号</th>
          <th>姓名/备注</th>
          <th style="width:120px">角色</th>
          <th style="width:90px">状态</th>
          <th style="width:120px">登录次数</th>
          <th style="width:170px">最后登录</th>
          <th style="width:160px">操作</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="item in list" :key="item.id">
          <td>{{ item.id }}</td>
          <td>{{ item.ADMIN_NAME }}</td>
          <td>{{ item.ADMIN_DESC || '-' }}</td>
          <td>{{ roleText(item.ADMIN_TYPE) }}</td>
          <td :class="item.ADMIN_STATUS == 1 ? 'admin-status-1' : 'admin-status-2'">{{ item.ADMIN_STATUS == 1 ? '正常' : '禁用' }}</td>
          <td>{{ item.ADMIN_LOGIN_CNT }}</td>
          <td>{{ formatTime(item.ADMIN_LOGIN_TIME) }}</td>
          <td class="admin-table-actions">
            <button class="btn-sm btn-ghost" @click="openEdit(item)">编辑</button>
            <button class="btn-sm btn-danger" @click="remove(item)">删除</button>
          </td>
        </tr>
        <tr v-if="!list.length">
          <td colspan="8" class="admin-empty">暂无管理员</td>
        </tr>
      </tbody>
    </table>

    <div class="admin-pager">
      <button class="btn-sm btn-ghost" :disabled="page <= 1" @click="load(page - 1)">上一页</button>
      <span>第 {{ page }} / {{ pages }} 页</span>
      <button class="btn-sm btn-ghost" :disabled="page >= pages" @click="load(page + 1)">下一页</button>
    </div>

    <div class="admin-card" style="max-width:900px">
      <div class="admin-card-title">角色菜单权限</div>
      <div class="admin-tip" style="margin-bottom:14px">
        选择角色后勾选该角色可见的后台菜单；超级管理员始终拥有全部菜单。保存后重新登录或刷新后台即可生效。
      </div>

      <div class="admin-toolbar">
        <label style="width:110px">配置角色</label>
        <select v-model.number="permissionRole" style="width:180px" @change="loadRolePermission">
          <option :value="1">超级管理员</option>
          <option :value="0">普通管理员</option>
          <option :value="2">项目管理员</option>
        </select>
      </div>

      <div class="admin-perm-grid">
        <label v-for="menu in ADMIN_MENUS" :key="menu.key" class="admin-perm-item">
          <input type="checkbox" :value="menu.key" v-model="permissionChecked" :disabled="permissionRole === 1" />
          <span>{{ menu.title }}</span>
        </label>
      </div>

      <div style="margin-top:16px">
        <button :disabled="permissionRole === 1 || savingPermission" @click="savePermission">
          {{ savingPermission ? '保存中...' : '保存角色权限' }}
        </button>
      </div>
    </div>

    <div v-if="dialog.show" class="admin-dialog-mask">
      <div class="admin-dialog">
        <div class="admin-dialog-title">{{ dialog.id ? '编辑管理员' : '新增管理员' }}</div>
        <div class="admin-form-row"><label>账号</label><input v-model.trim="dialog.ADMIN_NAME" :disabled="!!dialog.id" /></div>
        <div class="admin-form-row"><label>密码</label><input v-model.trim="dialog.password" type="password" :placeholder="dialog.id ? '不填则不修改' : '请输入密码'" /></div>
        <div class="admin-form-row">
          <label>姓名/备注</label>
          <input v-model.trim="dialog.ADMIN_DESC" />
        </div>
        <div class="admin-form-row">
          <label>角色</label>
          <select v-model.number="dialog.ADMIN_TYPE">
            <option :value="0">普通管理员</option>
            <option :value="1">超级管理员</option>
            <option :value="2">项目管理员</option>
          </select>
        </div>
        <div class="admin-form-row">
          <label>状态</label>
          <select v-model.number="dialog.ADMIN_STATUS">
            <option :value="1">正常</option>
            <option :value="0">禁用</option>
          </select>
        </div>
        <div style="margin-top:18px;text-align:right">
          <button class="btn-sm btn-ghost" @click="dialog.show = false">取消</button>
          <button class="btn-sm" style="margin-left:8px" :disabled="saving" @click="save">{{ saving ? '保存中...' : '保存' }}</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { adminApi } from '../../admin/api';
import {
  ADMIN_MENUS, ROLE_OPTIONS, defaultRoleMenus, loadRoleMenus, saveRoleMenus,
} from '../../admin/permission';

export default {
  name: 'AdminAccount',
  data() {
    return {
      ADMIN_MENUS,
      ROLE_OPTIONS,
      list: [], page: 1, pages: 1, total: 0, saving: false,
      dialog: { show: false, id: 0, ADMIN_NAME: '', password: '', ADMIN_DESC: '', ADMIN_TYPE: 0, ADMIN_STATUS: 1 },
      permissionRole: 0,
      permissionChecked: [],
      roleMenus: defaultRoleMenus(),
      savingPermission: false,
    };
  },
  async mounted() {
    this.load(1);
    await this.loadRolePermission();
  },
  methods: {
    roleText(type) {
      const item = this.ROLE_OPTIONS.find(r => r.type == type);
      return item ? item.name : '普通管理员';
    },
    async loadRolePermission() {
      this.roleMenus = await loadRoleMenus();
      const key = String(this.permissionRole);
      this.permissionChecked = (this.roleMenus[key] || []).slice();
    },
    async savePermission() {
      this.savingPermission = true;
      try {
        this.roleMenus[String(this.permissionRole)] = this.permissionChecked.slice();
        await saveRoleMenus(this.roleMenus);
        this.$toast('角色菜单权限已保存，刷新后台后生效');
      } catch (e) { /* 已提示 */ } finally { this.savingPermission = false; }
    },
    formatTime(t) { return t ? new Date(t * 1000).toLocaleString() : '-'; },
    async load(page) {
      this.page = page;
      try {
        const res = await adminApi.adminList({ page, limit: 20 });
        this.list = res.list || [];
        this.total = res.total || 0;
        this.pages = Math.max(1, Math.ceil(this.total / (res.limit || 20)));
      } catch (e) { /* 已提示 */ }
    },
    openAdd() {
      this.dialog = { show: true, id: 0, ADMIN_NAME: '', password: '', ADMIN_DESC: '', ADMIN_TYPE: 0, ADMIN_STATUS: 1 };
    },
    openEdit(item) {
      this.dialog = {
        show: true, id: item.id, ADMIN_NAME: item.ADMIN_NAME, password: '',
        ADMIN_DESC: item.ADMIN_DESC || '', ADMIN_TYPE: Number(item.ADMIN_TYPE || 0), ADMIN_STATUS: Number(item.ADMIN_STATUS || 1),
      };
    },
    async save() {
      if (!this.dialog.ADMIN_NAME) { this.$toast('请输入账号'); return; }
      if (!this.dialog.id && !this.dialog.password) { this.$toast('请输入密码'); return; }
      this.saving = true;
      try {
        const data = {
          username: this.dialog.ADMIN_NAME,
          ADMIN_DESC: this.dialog.ADMIN_DESC,
          ADMIN_TYPE: this.dialog.ADMIN_TYPE,
          ADMIN_STATUS: this.dialog.ADMIN_STATUS,
        };
        if (this.dialog.password) data.password = this.dialog.password;
        if (this.dialog.id) {
          data.id = this.dialog.id;
          await adminApi.adminEdit(data);
        } else {
          await adminApi.adminAdd(data);
        }
        this.$toast('保存成功');
        this.dialog.show = false;
        this.load(this.page);
      } catch (e) { /* 已提示 */ } finally { this.saving = false; }
    },
    async remove(item) {
      if (!window.confirm('确定删除管理员「' + item.ADMIN_NAME + '」吗？')) return;
      try {
        await adminApi.adminDelete(item.id);
        this.$toast('删除成功');
        this.load(this.page);
      } catch (e) { /* 已提示 */ }
    },
  },
};
</script>
