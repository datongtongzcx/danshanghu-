#!/usr/bin/env node
/**
 * 配置 GitHub Actions 自动部署 Secrets
 * 用法：node setup-deploy-secrets.js
 * 需要 GitHub Personal Access Token（repo 权限）
 */
const https = require('https');
const fs = require('fs');
const path = require('path');
const readline = require('readline');

const REPO = 'datongtongzcx/PhotoCheck';
const API_HOST = 'api.github.com';

function request(method, endpoint, headers, body) {
  return new Promise((resolve, reject) => {
    const data = body ? JSON.stringify(body) : null;
    const req = https.request({
      hostname: API_HOST,
      path: endpoint,
      method,
      headers: {
        'Authorization': `Bearer ${headers.token}`,
        'Accept': 'application/vnd.github+json',
        'X-GitHub-Api-Version': '2022-11-28',
        'User-Agent': 'deploy-secrets-setup',
        ...(data ? { 'Content-Type': 'application/json', 'Content-Length': Buffer.byteLength(data) } : {}),
      },
    }, (res) => {
      let chunks = '';
      res.on('data', (c) => (chunks += c));
      res.on('end', () => {
        if (res.statusCode >= 200 && res.statusCode < 300) {
          resolve(chunks ? JSON.parse(chunks) : {});
        } else {
          reject(new Error(`HTTP ${res.statusCode}: ${chunks}`));
        }
      });
    });
    req.on('error', reject);
    if (data) req.write(data);
    req.end();
  });
}

// NaCl sealed box 加密（GitHub Secrets 要求）
let sealedbox;
try {
  sealedbox = require('tweetnacl-sealedbox-js');
} catch (e) {
  console.error('缺少 tweetnacl-sealedbox-js，正在安装...');
  require('child_process').execSync('npm install tweetnacl-sealedbox-js --no-save', { stdio: 'inherit' });
  sealedbox = require('tweetnacl-sealedbox-js');
}

function encryptSecret(plain, publicKeyB64) {
  const key = Buffer.from(publicKeyB64, 'base64');
  const msg = Buffer.from(plain, 'utf8');
  const encrypted = sealedbox.seal(msg, key);
  return Buffer.from(encrypted).toString('base64');
}

async function main() {
  const rl = readline.createInterface({ input: process.stdin, output: process.stdout });
const tokenRaw = await new Promise((resolve) => {
  rl.question('请输入 GitHub Personal Access Token（需 repo 权限）: ', (answer) => {
    resolve(answer);
  });
});
  rl.close();
  const token = (tokenRaw || '').replace(/[\r\n\s]/g, '');
  if (token.length < 10) {
    console.error('Token 无效');
    process.exit(1);
  }

  console.log('获取仓库公钥...');
  const keyInfo = await request('GET', `/repos/${REPO}/actions/secrets/public-key`, { token });
  const { key: publicKey, key_id: keyId } = keyInfo;

  const sshKeyPath = path.join(process.env.USERPROFILE || process.env.HOME, '.ssh', 'id_rsa');
  let sshKey;
  try {
    sshKey = fs.readFileSync(sshKeyPath, 'utf8');
  } catch (e) {
    console.error('无法读取 SSH 私钥:', sshKeyPath);
    process.exit(1);
  }

  const secrets = {
    SERVER_HOST: '101.133.169.126',
    SERVER_USER: 'root',
    SERVER_PORT: '22',
    SERVER_PATH: '/www/wwwroot/star.zsgylsupreme-group.cn',
    SERVER_SSH_KEY: sshKey,
  };

  for (const [name, value] of Object.entries(secrets)) {
    const encrypted = encryptSecret(value, publicKey);
    try {
      await request('PUT', `/repos/${REPO}/actions/secrets/${name}`, { token }, {
        encrypted_value: encrypted,
        key_id: keyId,
      });
      console.log(`  [OK] ${name}`);
    } catch (e) {
      console.error(`  [失败] ${name}: ${e.message}`);
    }
  }

  console.log('\n配置完成。前往仓库 Actions 页面手动触发 Deploy 验证。');
}

main().catch((e) => {
  console.error('错误:', e.message);
  process.exit(1);
});
