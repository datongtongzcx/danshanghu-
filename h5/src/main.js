import { createApp } from 'vue';
import App from './App.vue';
import router from './router';
import './styles/global.css';
import './admin/admin_pc.css';

const app = createApp(App);

let toastTimer = null;
app.config.globalProperties.$toast = (msg) => {
  const old = document.getElementById('h5-toast');
  if (old) old.remove();
  if (toastTimer) clearTimeout(toastTimer);
  const el = document.createElement('div');
  el.id = 'h5-toast';
  el.className = 'toast';
  el.textContent = msg;
  document.body.appendChild(el);
  toastTimer = setTimeout(() => el.remove(), 2200);
};

window.__h5Toast = app.config.globalProperties.$toast;

app.config.globalProperties.$loading = (show) => {
  const id = 'h5-loading';
  const old = document.getElementById(id);
  if (show) {
    if (old) return;
    const el = document.createElement('div');
    el.id = id;
    el.className = 'loading-mask';
    el.innerHTML = '<div class="box">处理中...</div>';
    document.body.appendChild(el);
  } else if (old) {
    old.remove();
  }
};

app.use(router).mount('#app');
