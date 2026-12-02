// Node-RED settings for MOS. The editor's one admin is read from ADMIN_FILE on every
// sign-in, so mos-account can set or change it without a restart.
const fs = require('fs');
const bcrypt = require('bcryptjs');

const ADMIN_FILE = '/data/mos-admin.json';

function readAdmin() {
  try {
    return JSON.parse(fs.readFileSync(ADMIN_FILE, 'utf8'));
  } catch {
    return null;
  }
}

function adminNamed(username) {
  const admin = readAdmin();
  return admin && admin.username === username ? admin : null;
}

module.exports = {
  flowFile: 'flows.json',
  flowFilePretty: true,
  uiPort: 1880,
  credentialSecret: process.env.NODE_RED_CREDENTIAL_SECRET,

  adminAuth: {
    type: 'credentials',
    async users(username) {
      return adminNamed(username) ? { username, permissions: '*' } : null;
    },
    async authenticate(username, password) {
      const admin = adminNamed(username);
      if (!admin || !(await bcrypt.compare(password, admin.hash))) return null;
      return { username, permissions: '*' };
    },
  },

  telemetry: { enabled: false, updateNotification: false },
  diagnostics: { enabled: true, ui: true },
  runtimeState: { enabled: false, ui: false },

  logging: {
    console: { level: 'info', metrics: false, audit: false },
  },

  exportGlobalContextKeys: false,
  externalModules: {},

  editorTheme: {
    tours: false,
    projects: { enabled: false },
    codeEditor: { lib: 'monaco' },
  },

  functionExternalModules: true,
  functionTimeout: 0,
  debugMaxLength: 1000,
};
