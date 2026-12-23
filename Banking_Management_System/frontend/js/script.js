/**
 * ============================================================
 * BANKING MANAGEMENT SYSTEM — Frontend JavaScript
 * ============================================================
 * Modern ES6+ | Async/Await | No jQuery
 * Author: BMS Dev Team
 * ============================================================
 */

'use strict';

/* ============================================================
   1. CONFIGURATION & CONSTANTS
   ============================================================ */
const CONFIG = {
  API_BASE: '/api',                   // Backend API base URL
  TOAST_DURATION: 4000,               // ms before toast auto-dismisses
  DEBOUNCE_DELAY: 400,                // ms debounce for search inputs
  ROWS_PER_PAGE: 10,                  // pagination default
  SUSPICIOUS_THRESHOLD: 100000,       // ₹ amount that flags suspicious
  CURRENCY_LOCALE: 'en-IN',
  CURRENCY_SYMBOL: '₹',
  DATE_LOCALE: 'en-IN',
  MAX_TRANSFER_AMOUNT: 500000,
};

const ROUTES = {
  ACCOUNTS: '/api/accounts',
  TRANSACTIONS: '/api/transactions',
  DEPOSIT: '/api/deposit',
  WITHDRAW: '/api/withdraw',
  TRANSFER: '/api/transfer',
  BENEFICIARIES: '/api/beneficiaries',
  CUSTOMERS: '/api/customers',
  ADMIN_STATS: '/api/admin/stats',
  LOGIN: '/api/auth/login',
  REGISTER: '/api/auth/register',
  LOGOUT: '/api/auth/logout',
  PROFILE: '/api/auth/profile',
};

// Global app state
const AppState = {
  currentUser: null,
  currentPage: 'dashboard',
  accounts: [],
  transactions: [],
  beneficiaries: [],
  txPage: 1,
  txTotalPages: 1,
  txFilters: { account: '', type: '', dateFrom: '', dateTo: '', search: '' },
  txSortCol: 'transaction_date',
  txSortDir: 'desc',
  sidebarCollapsed: false,
  mobileSidebarOpen: false,
  transferStep: 1,
  receiverAccount: null,
};

/* ============================================================
   2. UTILITY FUNCTIONS
   ============================================================ */

/**
 * Generic API call wrapper using fetch()
 * @param {string} url      - Endpoint path (relative or absolute)
 * @param {string} method   - HTTP method
 * @param {object|null} data - Request body payload
 * @returns {Promise<any>}  - Parsed JSON response
 */
async function apiCall(url, method = 'GET', data = null) {
  const options = {
    method,
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
    },
    credentials: 'same-origin', // send session cookies
  };

  if (data && method !== 'GET') {
    options.body = JSON.stringify(data);
  }

  try {
    const response = await fetch(url, options);

    // Session expired — redirect to login
    if (response.status === 401) {
      showToast('Session expired. Please login again.', 'warning');
      setTimeout(() => { window.location.href = '/login'; }, 1500);
      throw new Error('Unauthorized');
    }

    const json = await response.json();

    if (!response.ok) {
      // Use server-sent error message when available
      throw new Error(json.message || json.error || `HTTP ${response.status}`);
    }

    return json;
  } catch (err) {
    if (err.message !== 'Unauthorized') {
      console.error(`[API] ${method} ${url}:`, err.message);
    }
    throw err;
  }
}

/** Build query string from an object, skipping empty values */
function buildQuery(params = {}) {
  const q = Object.entries(params)
    .filter(([, v]) => v !== '' && v !== null && v !== undefined)
    .map(([k, v]) => `${encodeURIComponent(k)}=${encodeURIComponent(v)}`)
    .join('&');
  return q ? `?${q}` : '';
}

/**
 * Debounce utility — delay calling fn until after `delay` ms have elapsed
 * since the last invocation.
 */
function debounce(fn, delay = CONFIG.DEBOUNCE_DELAY) {
  let timer;
  return (...args) => {
    clearTimeout(timer);
    timer = setTimeout(() => fn(...args), delay);
  };
}

/** Format a number as Indian currency (₹ 1,00,000.00) */
function formatCurrency(amount, showSign = false) {
  const num = parseFloat(amount) || 0;
  const formatted = num.toLocaleString(CONFIG.CURRENCY_LOCALE, {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  });
  const prefix = showSign && num > 0 ? '+' : '';
  return `${prefix}${CONFIG.CURRENCY_SYMBOL}${formatted}`;
}

/** Format a date string to DD-MMM-YYYY HH:MM */
function formatDate(dateStr) {
  if (!dateStr) return '—';
  try {
    const d = new Date(dateStr);
    return d.toLocaleString(CONFIG.DATE_LOCALE, {
      day: '2-digit',
      month: 'short',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
      hour12: false,
    });
  } catch {
    return dateStr;
  }
}

/** Format date only (DD-MMM-YYYY) */
function formatDateOnly(dateStr) {
  if (!dateStr) return '—';
  try {
    const d = new Date(dateStr);
    return d.toLocaleDateString(CONFIG.DATE_LOCALE, {
      day: '2-digit', month: 'short', year: 'numeric',
    });
  } catch {
    return dateStr;
  }
}

/** Capitalize first letter of a string */
function capitalize(str) {
  if (!str) return '';
  return str.charAt(0).toUpperCase() + str.slice(1).toLowerCase();
}

/** Generate initials from a full name */
function getInitials(name = '') {
  return name.trim().split(/\s+/).map(w => w[0]).join('').toUpperCase().slice(0, 2);
}

/** Escape HTML to prevent XSS */
function escapeHtml(str) {
  const div = document.createElement('div');
  div.appendChild(document.createTextNode(str ?? ''));
  return div.innerHTML;
}

/** Animate a number counting up to a target value */
function animateCounter(element, targetValue, duration = 1200, isCurrency = false) {
  if (!element) return;
  const start = 0;
  const startTime = performance.now();

  const step = (currentTime) => {
    const elapsed = currentTime - startTime;
    const progress = Math.min(elapsed / duration, 1);
    // Ease out cubic
    const eased = 1 - Math.pow(1 - progress, 3);
    const current = Math.round(start + (targetValue - start) * eased);

    element.textContent = isCurrency ? formatCurrency(current) : current.toLocaleString(CONFIG.CURRENCY_LOCALE);

    if (progress < 1) requestAnimationFrame(step);
    else element.textContent = isCurrency ? formatCurrency(targetValue) : targetValue.toLocaleString(CONFIG.CURRENCY_LOCALE);
  };

  requestAnimationFrame(step);
}

/** Get a DOM element safely */
const $ = (selector, parent = document) => parent.querySelector(selector);
const $$ = (selector, parent = document) => [...parent.querySelectorAll(selector)];

/** Set element's inner HTML safely (with escaping for text nodes) */
function setHTML(el, html) { if (el) el.innerHTML = html; }
function setText(el, text) { if (el) el.textContent = text; }

/* ============================================================
   3. FORM VALIDATORS
   ============================================================ */
const validators = {
  required:      (val) => val.trim() !== '',
  email:         (val) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val.trim()),
  phone:         (val) => /^[0-9+\-\s]{7,20}$/.test(val.trim()),
  password:      (val) => val.length >= 8,
  amount:        (val) => !isNaN(val) && parseFloat(val) > 0 && /^\d+(\.\d{0,2})?$/.test(val.trim()),
  accountNumber: (val) => /^ACC\d{10}$/.test(val.trim()),
  name:          (val) => val.trim().length >= 2,
  pin:           (val) => /^\d{4,6}$/.test(val.trim()),
};

/**
 * Validate a form element and show/clear error
 * @param {HTMLElement} input - Form field
 * @param {string[]} rules    - Validator keys from `validators`
 * @param {object} msgs       - Custom error messages { ruleName: 'message' }
 * @returns {boolean}
 */
function validateField(input, rules, msgs = {}) {
  const val = input.value;
  for (const rule of rules) {
    if (!validators[rule]?.(val)) {
      setFieldError(input, msgs[rule] || `Invalid ${rule}`);
      return false;
    }
  }
  clearFieldError(input);
  return true;
}

function setFieldError(input, message) {
  input.classList.add('is-invalid');
  input.classList.remove('is-valid');
  let errEl = input.parentElement.querySelector('.form-error');
  if (!errEl) {
    errEl = document.createElement('p');
    errEl.className = 'form-error';
    input.parentElement.appendChild(errEl);
  }
  errEl.textContent = `⚠ ${message}`;
}

function clearFieldError(input) {
  input.classList.remove('is-invalid');
  input.classList.add('is-valid');
  const errEl = input.parentElement.querySelector('.form-error');
  if (errEl) errEl.remove();
}

function clearAllErrors(form) {
  $$('.is-invalid, .is-valid', form).forEach(el => el.classList.remove('is-invalid', 'is-valid'));
  $$('.form-error', form).forEach(el => el.remove());
}

/* ============================================================
   4. UI HELPERS — Toasts, Alerts, Modals, Loading
   ============================================================ */

/** Show a toast notification */
function showToast(message, type = 'success', title = '') {
  const container = getOrCreateToastContainer();

  const icons = { success: '✅', error: '❌', warning: '⚠️', info: 'ℹ️' };
  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.setAttribute('role', 'alert');
  toast.innerHTML = `
    <span class="toast-icon">${icons[type] || 'ℹ️'}</span>
    <div>
      ${title ? `<div class="toast-title">${escapeHtml(title)}</div>` : ''}
      <div class="toast-message">${escapeHtml(message)}</div>
    </div>
    <div class="toast-progress"></div>
  `;

  container.appendChild(toast);

  // Auto-dismiss
  const timer = setTimeout(() => dismissToast(toast), CONFIG.TOAST_DURATION);
  toast.addEventListener('click', () => { clearTimeout(timer); dismissToast(toast); });
}

function dismissToast(toast) {
  toast.classList.add('removing');
  toast.addEventListener('animationend', () => toast.remove(), { once: true });
}

function getOrCreateToastContainer() {
  let c = document.getElementById('toast-container');
  if (!c) {
    c = document.createElement('div');
    c.id = 'toast-container';
    c.className = 'toast-container';
    document.body.appendChild(c);
  }
  return c;
}

/** Show inline alert in a container element */
function showAlert(container, message, type = 'success', dismissible = true) {
  if (!container) return;
  const icons = { success: '✅', error: '❌', warning: '⚠️', info: 'ℹ️' };
  const alert = document.createElement('div');
  alert.className = `alert alert-${type}`;
  alert.setAttribute('role', 'alert');
  alert.innerHTML = `
    <span class="alert-icon">${icons[type]}</span>
    <div class="alert-content">${escapeHtml(message)}</div>
    ${dismissible ? `<button class="alert-dismiss" aria-label="Dismiss">×</button>` : ''}
  `;
  if (dismissible) {
    alert.querySelector('.alert-dismiss').addEventListener('click', () => alert.remove());
  }
  container.innerHTML = '';
  container.appendChild(alert);
}

function clearAlert(container) {
  if (container) container.innerHTML = '';
}

/** Generic Confirmation Modal */
const ConfirmModal = {
  el: null,
  callback: null,

  init() {
    // Create modal element if it doesn't exist
    if (!document.getElementById('confirm-modal')) {
      const html = `
        <div id="confirm-modal" class="modal-overlay" role="dialog" aria-modal="true">
          <div class="modal">
            <div class="modal-header">
              <h3 class="modal-title" id="confirm-modal-title">Confirm Action</h3>
              <button class="modal-close" id="confirm-modal-close" aria-label="Close">×</button>
            </div>
            <div class="modal-body" id="confirm-modal-body"></div>
            <div class="modal-footer">
              <button class="btn btn-ghost" id="confirm-modal-cancel">Cancel</button>
              <button class="btn btn-primary" id="confirm-modal-ok">Confirm</button>
            </div>
          </div>
        </div>`;
      document.body.insertAdjacentHTML('beforeend', html);
    }

    this.el = document.getElementById('confirm-modal');
    document.getElementById('confirm-modal-close').addEventListener('click', () => this.hide());
    document.getElementById('confirm-modal-cancel').addEventListener('click', () => this.hide());
    document.getElementById('confirm-modal-ok').addEventListener('click', () => {
      this.hide();
      if (typeof this.callback === 'function') this.callback();
    });
    this.el.addEventListener('click', (e) => { if (e.target === this.el) this.hide(); });
  },

  show(title, bodyHtml, confirmText = 'Confirm', confirmClass = 'btn-primary', onConfirm) {
    document.getElementById('confirm-modal-title').textContent = title;
    document.getElementById('confirm-modal-body').innerHTML = bodyHtml;
    const okBtn = document.getElementById('confirm-modal-ok');
    okBtn.textContent = confirmText;
    okBtn.className = `btn ${confirmClass}`;
    this.callback = onConfirm;
    this.el.classList.add('active');
    okBtn.focus();
  },

  hide() {
    this.el.classList.remove('active');
    this.callback = null;
  }
};

/** Show / hide loading state on a button */
function setButtonLoading(btn, loading, originalText = '') {
  if (!btn) return;
  if (loading) {
    btn.dataset.originalText = btn.innerHTML;
    btn.innerHTML = `<span class="spinner spinner-sm"></span> Loading…`;
    btn.disabled = true;
  } else {
    btn.innerHTML = btn.dataset.originalText || originalText;
    btn.disabled = false;
  }
}

/** Show loading overlay over a card/section */
function showLoading(element) {
  if (!element) return;
  if (element.style.position !== 'relative') element.style.position = 'relative';
  let overlay = element.querySelector('.loading-overlay');
  if (!overlay) {
    overlay = document.createElement('div');
    overlay.className = 'loading-overlay';
    overlay.innerHTML = '<div class="spinner spinner-lg"></div>';
    element.appendChild(overlay);
  }
}
function hideLoading(element) {
  element?.querySelector('.loading-overlay')?.remove();
}

/* ============================================================
   5. SIDEBAR & NAVIGATION
   ============================================================ */

function initSidebar() {
  const sidebar = document.getElementById('sidebar');
  const toggleBtn = document.getElementById('sidebar-toggle-btn');
  const hamburger = document.getElementById('hamburger-btn');
  const mobileOverlay = document.getElementById('mobile-overlay');

  if (!sidebar) return;

  // Desktop collapse/expand
  toggleBtn?.addEventListener('click', () => {
    AppState.sidebarCollapsed = !AppState.sidebarCollapsed;
    sidebar.classList.toggle('collapsed', AppState.sidebarCollapsed);
    document.querySelector('.main-content')?.classList.toggle('sidebar-collapsed', AppState.sidebarCollapsed);
    localStorage.setItem('sidebarCollapsed', AppState.sidebarCollapsed);
    toggleBtn.textContent = AppState.sidebarCollapsed ? '›' : '‹';
  });

  // Restore saved collapse state
  const savedCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
  if (savedCollapsed) {
    AppState.sidebarCollapsed = true;
    sidebar.classList.add('collapsed');
    document.querySelector('.main-content')?.classList.add('sidebar-collapsed');
    if (toggleBtn) toggleBtn.textContent = '›';
  }

  // Mobile hamburger
  hamburger?.addEventListener('click', () => {
    AppState.mobileSidebarOpen = !AppState.mobileSidebarOpen;
    sidebar.classList.toggle('mobile-open', AppState.mobileSidebarOpen);
    mobileOverlay?.classList.toggle('active', AppState.mobileSidebarOpen);
  });

  // Close sidebar on overlay click
  mobileOverlay?.addEventListener('click', closeMobileSidebar);

  // Nav item click — SPA navigation
  $$('.nav-item[data-page]').forEach(item => {
    item.addEventListener('click', () => {
      const page = item.dataset.page;
      navigateTo(page);
      closeMobileSidebar();
    });
  });
}

function closeMobileSidebar() {
  AppState.mobileSidebarOpen = false;
  document.getElementById('sidebar')?.classList.remove('mobile-open');
  document.getElementById('mobile-overlay')?.classList.remove('active');
}

/** Navigate to a page section */
function navigateTo(page) {
  if (AppState.currentPage === page) return;
  AppState.currentPage = page;

  // Update active nav item
  $$('.nav-item').forEach(item => item.classList.toggle('active', item.dataset.page === page));

  // Show/hide page sections
  $$('.page-section').forEach(section => section.classList.toggle('active', section.id === `page-${page}`));

  // Update breadcrumb
  const pageTitle = document.querySelector(`.nav-item[data-page="${page}"]`)?.querySelector('span:last-child')?.textContent || capitalize(page);
  const breadcrumb = document.getElementById('breadcrumb-current');
  if (breadcrumb) breadcrumb.textContent = pageTitle;
  document.title = `${pageTitle} — Banking Management System`;

  // Load page data
  loadPageData(page);

  // Scroll to top
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

/** Load fresh data when navigating to a page */
function loadPageData(page) {
  switch (page) {
    case 'dashboard':     DashboardModule.load();     break;
    case 'accounts':      AccountModule.load();        break;
    case 'deposit':       DepositModule.load();        break;
    case 'withdraw':      WithdrawModule.load();       break;
    case 'transfer':      TransferModule.load();       break;
    case 'transactions':  TransactionModule.load();    break;
    case 'beneficiaries': BeneficiaryModule.load();   break;
    case 'admin':         AdminModule.load();          break;
    default: break;
  }
}

/* ============================================================
   6. AUTH MODULE — Login & Register
   ============================================================ */
const AuthModule = {
  loginForm: null,
  registerForm: null,

  init() {
    this.loginForm    = document.getElementById('login-form');
    this.registerForm = document.getElementById('register-form');

    // Auth tab switching
    $$('.auth-tab').forEach(tab => {
      tab.addEventListener('click', () => {
        const target = tab.dataset.tab;
        $$('.auth-tab').forEach(t => t.classList.toggle('active', t.dataset.tab === target));
        $$('.auth-form-section').forEach(s => s.classList.toggle('active', s.id === `${target}-section`));
        clearAllErrors(document.getElementById(`${target}-section`));
      });
    });

    // Password visibility toggles
    $$('.password-toggle').forEach(btn => {
      btn.addEventListener('click', () => {
        const input = btn.previousElementSibling;
        const isText = input.type === 'text';
        input.type = isText ? 'password' : 'text';
        btn.textContent = isText ? '👁' : '🙈';
      });
    });

    this.loginForm?.addEventListener('submit', (e) => { e.preventDefault(); this.handleLogin(); });
    this.registerForm?.addEventListener('submit', (e) => { e.preventDefault(); this.handleRegister(); });
  },

  async handleLogin() {
    const form   = this.loginForm;
    const email  = $('#login-email', form);
    const pass   = $('#login-password', form);
    const alertC = $('#login-alert');

    // Validate
    const isEmailOk = validateField(email, ['required', 'email'], { required: 'Email is required', email: 'Enter a valid email address' });
    const isPassOk  = validateField(pass,  ['required', 'password'], { required: 'Password is required', password: 'Password must be at least 8 characters' });
    if (!isEmailOk || !isPassOk) return;

    const btn = $('#login-btn', form);
    setButtonLoading(btn, true);
    clearAlert(alertC);

    try {
      const res = await apiCall(ROUTES.LOGIN, 'POST', { email: email.value.trim(), password: pass.value });
      AppState.currentUser = res.user;
      showToast(`Welcome back, ${res.user.name}! 🎉`, 'success');
      // Small delay, then redirect or reveal app
      setTimeout(() => { window.location.href = '/dashboard'; }, 800);
    } catch (err) {
      showAlert(alertC, err.message || 'Invalid email or password.', 'error');
      setButtonLoading(btn, false);
    }
  },

  async handleRegister() {
    const form = this.registerForm;
    const fields = {
      name:     $('#reg-name',     form),
      email:    $('#reg-email',    form),
      phone:    $('#reg-phone',    form),
      password: $('#reg-password', form),
      confirm:  $('#reg-confirm',  form),
    };
    const alertC = $('#register-alert');

    const validations = [
      validateField(fields.name,     ['required', 'name'],     { required: 'Full name is required', name: 'Name must be at least 2 characters' }),
      validateField(fields.email,    ['required', 'email'],    { required: 'Email is required', email: 'Enter a valid email address' }),
      validateField(fields.phone,    ['required', 'phone'],    { required: 'Phone number is required', phone: 'Enter a valid phone number' }),
      validateField(fields.password, ['required', 'password'], { required: 'Password is required', password: 'Password must be at least 8 characters' }),
    ];

    // Confirm password match
    if (fields.password.value !== fields.confirm.value) {
      setFieldError(fields.confirm, 'Passwords do not match');
      validations.push(false);
    } else {
      clearFieldError(fields.confirm);
    }

    if (validations.some(v => !v)) return;

    const btn = $('#register-btn', form);
    setButtonLoading(btn, true);
    clearAlert(alertC);

    try {
      await apiCall(ROUTES.REGISTER, 'POST', {
        name:     fields.name.value.trim(),
        email:    fields.email.value.trim(),
        phone:    fields.phone.value.trim(),
        password: fields.password.value,
      });
      showAlert(alertC, '✅ Account created! Redirecting to login…', 'success');
      setTimeout(() => {
        // Switch to login tab
        document.querySelector('.auth-tab[data-tab="login"]')?.click();
        clearAllErrors(form);
        form.reset();
      }, 1800);
    } catch (err) {
      showAlert(alertC, err.message || 'Registration failed. Please try again.', 'error');
    } finally {
      setButtonLoading(btn, false);
    }
  },

  async logout() {
    try {
      await apiCall(ROUTES.LOGOUT, 'POST');
    } catch { /* ignore */ }
    AppState.currentUser = null;
    window.location.href = '/login';
  }
};

/* ============================================================
   7. DASHBOARD MODULE
   ============================================================ */
const DashboardModule = {
  async load() {
    const section = document.getElementById('page-dashboard');
    if (!section) return;
    showLoading(section);

    try {
      const [summary, recentTx] = await Promise.all([
        apiCall(`${ROUTES.ACCOUNTS}/summary`),
        apiCall(`${ROUTES.TRANSACTIONS}?limit=5&sort=desc`),
      ]);
      this.renderStats(summary);
      this.renderRecentTransactions(recentTx.transactions || []);
    } catch (err) {
      showToast('Failed to load dashboard data.', 'error');
    } finally {
      hideLoading(section);
    }
  },

  renderStats(summary) {
    const stats = [
      { id: 'stat-balance',      value: summary.total_balance,      isCurrency: true  },
      { id: 'stat-accounts',     value: summary.total_accounts,     isCurrency: false },
      { id: 'stat-transactions', value: summary.today_transactions,  isCurrency: false },
      { id: 'stat-available',    value: summary.available_accounts, isCurrency: false },
    ];

    stats.forEach(({ id, value, isCurrency }) => {
      const el = document.getElementById(id);
      if (el) animateCounter(el, value, 1000, isCurrency);
    });

    // Trends
    if (summary.balance_change_pct != null) {
      const trendEl = document.getElementById('balance-trend');
      if (trendEl) {
        const up = summary.balance_change_pct >= 0;
        trendEl.className = `stat-trend ${up ? 'up' : 'down'}`;
        trendEl.innerHTML = `${up ? '↑' : '↓'} ${Math.abs(summary.balance_change_pct)}% <span>vs last month</span>`;
      }
    }
  },

  renderRecentTransactions(transactions) {
    const tbody = document.getElementById('recent-tx-body');
    if (!tbody) return;

    if (!transactions.length) {
      tbody.innerHTML = `<tr><td colspan="5" class="empty-table"><div class="empty-icon">📭</div><p>No recent transactions</p></td></tr>`;
      return;
    }

    tbody.innerHTML = transactions.map(tx => `
      <tr>
        <td class="td-mono">${escapeHtml(tx.reference_number || '—')}</td>
        <td>${formatDate(tx.transaction_date)}</td>
        <td><span class="tx-type tx-type-${tx.transaction_type?.toLowerCase()}">${capitalize(tx.transaction_type)}</span></td>
        <td class="td-amount ${tx.transaction_type === 'Deposit' ? 'amount-credit' : 'amount-debit'}">
          ${formatCurrency(tx.amount)}
        </td>
        <td><span class="badge badge-${tx.status?.toLowerCase()}">${capitalize(tx.status)}</span></td>
      </tr>
    `).join('');
  }
};

/* ============================================================
   8. ACCOUNT MODULE
   ============================================================ */
const AccountModule = {
  async load() {
    const tbody = document.getElementById('accounts-table-body');
    const section = document.getElementById('page-accounts');
    if (!tbody) return;
    showLoading(section);

    try {
      const res = await apiCall(ROUTES.ACCOUNTS);
      AppState.accounts = res.accounts || [];
      this.renderTable(AppState.accounts);
    } catch (err) {
      showToast('Failed to load accounts.', 'error');
    } finally {
      hideLoading(section);
    }
  },

  renderTable(accounts) {
    const tbody = document.getElementById('accounts-table-body');
    if (!tbody) return;

    if (!accounts.length) {
      tbody.innerHTML = `<tr><td colspan="6" class="empty-table"><div class="empty-icon">🏦</div><p>No accounts found</p></td></tr>`;
      return;
    }

    tbody.innerHTML = accounts.map(acc => `
      <tr>
        <td class="td-mono">${escapeHtml(acc.account_number)}</td>
        <td>${escapeHtml(acc.account_type)}</td>
        <td class="td-amount fw-semi">${formatCurrency(acc.balance)}</td>
        <td>${formatDateOnly(acc.created_at)}</td>
        <td><span class="badge badge-${acc.status?.toLowerCase()}">${capitalize(acc.status)}</span></td>
        <td>
          <div class="action-cell">
            <button class="btn btn-sm btn-info" onclick="AccountModule.viewStatement('${acc.account_number}')">📄 Statement</button>
            <button class="btn btn-sm btn-primary" onclick="navigateTo('deposit')">+ Deposit</button>
          </div>
        </td>
      </tr>
    `).join('');
  },

  async viewStatement(accountNumber) {
    navigateTo('transactions');
    // Pre-fill account filter
    setTimeout(() => {
      const sel = document.getElementById('filter-account');
      if (sel) { sel.value = accountNumber; TransactionModule.applyFilters(); }
    }, 300);
  }
};

/* ============================================================
   9. DEPOSIT MODULE
   ============================================================ */
const DepositModule = {
  form: null,

  init() {
    this.form = document.getElementById('deposit-form');
    if (!this.form) return;

    // Account select → show balance
    const accSel = $('#deposit-account', this.form);
    accSel?.addEventListener('change', () => this.updateBalance(accSel.value));

    // Amount real-time validation
    const amtInput = $('#deposit-amount', this.form);
    amtInput?.addEventListener('input', () => {
      if (amtInput.value && !validators.amount(amtInput.value)) {
        setFieldError(amtInput, 'Enter a valid positive amount (max 2 decimal places)');
      } else {
        clearFieldError(amtInput);
      }
    });

    this.form.addEventListener('submit', (e) => { e.preventDefault(); this.handleDeposit(); });
  },

  async load() {
    await this.loadAccounts();
  },

  async loadAccounts() {
    const accSel = document.getElementById('deposit-account');
    if (!accSel) return;

    try {
      if (!AppState.accounts.length) {
        const res = await apiCall(ROUTES.ACCOUNTS);
        AppState.accounts = res.accounts || [];
      }
      accSel.innerHTML = `<option value="">— Select Account —</option>` +
        AppState.accounts
          .filter(a => a.status === 'Active')
          .map(a => `<option value="${escapeHtml(a.account_number)}">${escapeHtml(a.account_number)} (${a.account_type})</option>`)
          .join('');
    } catch {
      showToast('Failed to load accounts.', 'error');
    }
  },

  updateBalance(accountNumber) {
    const acc = AppState.accounts.find(a => a.account_number === accountNumber);
    const display = document.getElementById('deposit-balance-display');
    const balEl   = document.getElementById('deposit-current-balance');
    if (acc && display && balEl) {
      display.style.display = 'flex';
      balEl.textContent = formatCurrency(acc.balance);
    } else if (display) {
      display.style.display = 'none';
    }
  },

  async handleDeposit() {
    const form   = this.form;
    const accSel = $('#deposit-account', form);
    const amtIn  = $('#deposit-amount',  form);
    const descIn = $('#deposit-desc',    form);
    const alertC = document.getElementById('deposit-alert');

    const isAccOk = validateField(accSel, ['required'], { required: 'Please select an account' });
    const isAmtOk = validateField(amtIn,  ['required', 'amount'], { required: 'Amount is required', amount: 'Enter a valid positive amount' });
    if (!isAccOk || !isAmtOk) return;

    const amount = parseFloat(amtIn.value);
    const accNum = accSel.value;

    // Confirmation
    ConfirmModal.show(
      'Confirm Deposit',
      `<div class="confirm-summary">
        <div class="confirm-summary-row"><span class="label">Account</span><span class="value td-mono">${escapeHtml(accNum)}</span></div>
        <div class="confirm-summary-row total"><span class="label">Deposit Amount</span><span class="value amount-credit">${formatCurrency(amount)}</span></div>
        ${descIn?.value ? `<div class="confirm-summary-row"><span class="label">Description</span><span class="value">${escapeHtml(descIn.value)}</span></div>` : ''}
      </div>`,
      'Deposit Funds',
      'btn-success',
      async () => {
        const btn = $('#deposit-btn', form);
        setButtonLoading(btn, true);
        clearAlert(alertC);

        try {
          const res = await apiCall(ROUTES.DEPOSIT, 'POST', {
            account_number: accNum,
            amount,
            description: descIn?.value.trim() || '',
          });

          // Update local account balance
          const acc = AppState.accounts.find(a => a.account_number === accNum);
          if (acc) acc.balance = res.new_balance;

          this.showDepositSuccess(res);
        } catch (err) {
          showAlert(alertC, err.message || 'Deposit failed. Please try again.', 'error');
          setButtonLoading(btn, false);
        }
      }
    );
  },

  showDepositSuccess(res) {
    const container = document.getElementById('deposit-result');
    if (!container) {
      showToast(`Deposit of ${formatCurrency(res.amount)} successful! 🎉`, 'success');
      this.resetForm();
      return;
    }
    container.innerHTML = `
      <div class="success-state animate-bounceIn">
        <div class="success-icon">✅</div>
        <h3>Deposit Successful!</h3>
        <p>Your deposit has been processed successfully.</p>
        <div class="ref-number">Ref: ${escapeHtml(res.reference_number)}</div>
        <div class="mt-4" style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
          <div style="text-align:center;">
            <div class="text-muted text-sm">Amount Deposited</div>
            <div class="stat-value text-success">${formatCurrency(res.amount)}</div>
          </div>
          <div style="text-align:center;">
            <div class="text-muted text-sm">New Balance</div>
            <div class="stat-value">${formatCurrency(res.new_balance)}</div>
          </div>
        </div>
        <button class="btn btn-primary mt-4" onclick="DepositModule.resetForm()">Make Another Deposit</button>
      </div>`;
    container.style.display = 'block';
    document.getElementById('deposit-form-container').style.display = 'none';
    this.updateBalance(res.account_number);
  },

  resetForm() {
    this.form?.reset();
    clearAllErrors(this.form);
    document.getElementById('deposit-result').style.display = 'none';
    document.getElementById('deposit-form-container').style.display = 'block';
    document.getElementById('deposit-balance-display').style.display = 'none';
    clearAlert(document.getElementById('deposit-alert'));
    const btn = document.getElementById('deposit-btn');
    if (btn) { btn.innerHTML = '💰 Deposit Funds'; btn.disabled = false; }
  }
};

/* ============================================================
   10. WITHDRAWAL MODULE
   ============================================================ */
const WithdrawModule = {
  form: null,
  currentBalance: 0,

  init() {
    this.form = document.getElementById('withdraw-form');
    if (!this.form) return;

    const accSel = $('#withdraw-account', this.form);
    const amtIn  = $('#withdraw-amount',  this.form);

    accSel?.addEventListener('change', () => {
      const acc = AppState.accounts.find(a => a.account_number === accSel.value);
      this.currentBalance = acc ? parseFloat(acc.balance) : 0;
      this.updateBalanceDisplay(acc);
    });

    amtIn?.addEventListener('input', () => this.validateWithdrawAmount(amtIn.value));

    this.form.addEventListener('submit', (e) => { e.preventDefault(); this.handleWithdraw(); });
  },

  async load() {
    await this.loadAccounts();
  },

  async loadAccounts() {
    const accSel = document.getElementById('withdraw-account');
    if (!accSel) return;

    try {
      if (!AppState.accounts.length) {
        const res = await apiCall(ROUTES.ACCOUNTS);
        AppState.accounts = res.accounts || [];
      }
      accSel.innerHTML = `<option value="">— Select Account —</option>` +
        AppState.accounts
          .filter(a => a.status === 'Active')
          .map(a => `<option value="${escapeHtml(a.account_number)}">${escapeHtml(a.account_number)} — Bal: ${formatCurrency(a.balance)}</option>`)
          .join('');
    } catch {
      showToast('Failed to load accounts.', 'error');
    }
  },

  updateBalanceDisplay(acc) {
    const display = document.getElementById('withdraw-balance-display');
    const balEl   = document.getElementById('withdraw-current-balance');
    if (acc && display && balEl) {
      display.style.display = 'flex';
      balEl.textContent = formatCurrency(acc.balance);
    } else if (display) {
      display.style.display = 'none';
    }
  },

  validateWithdrawAmount(val) {
    const amtIn  = document.getElementById('withdraw-amount');
    const warn   = document.getElementById('withdraw-warning');

    if (!val) return true;
    if (!validators.amount(val)) {
      setFieldError(amtIn, 'Enter a valid positive amount');
      return false;
    }

    const amount = parseFloat(val);
    if (amount > this.currentBalance) {
      setFieldError(amtIn, `Insufficient funds. Available: ${formatCurrency(this.currentBalance)}`);
      if (warn) warn.style.display = 'none';
      return false;
    }

    clearFieldError(amtIn);

    // Warn if withdrawing > 90% of balance
    if (warn) {
      warn.style.display = amount > this.currentBalance * 0.9 ? 'block' : 'none';
    }
    return true;
  },

  async handleWithdraw() {
    const form   = this.form;
    const accSel = $('#withdraw-account', form);
    const amtIn  = $('#withdraw-amount',  form);
    const alertC = document.getElementById('withdraw-alert');

    const isAccOk = validateField(accSel, ['required'], { required: 'Please select an account' });
    const isAmtOk = validateField(amtIn,  ['required', 'amount'], { required: 'Amount is required', amount: 'Enter a valid amount' });
    if (!isAccOk || !isAmtOk || !this.validateWithdrawAmount(amtIn.value)) return;

    const amount = parseFloat(amtIn.value);
    const accNum = accSel.value;

    ConfirmModal.show(
      'Confirm Withdrawal',
      `<div class="confirm-summary">
        <div class="confirm-summary-row"><span class="label">Account</span><span class="value td-mono">${escapeHtml(accNum)}</span></div>
        <div class="confirm-summary-row"><span class="label">Current Balance</span><span class="value">${formatCurrency(this.currentBalance)}</span></div>
        <div class="confirm-summary-row total"><span class="label">Withdrawal Amount</span><span class="value amount-debit">${formatCurrency(amount)}</span></div>
        <div class="confirm-summary-row"><span class="label">Balance After</span><span class="value fw-bold">${formatCurrency(this.currentBalance - amount)}</span></div>
      </div>`,
      'Withdraw',
      'btn-danger',
      async () => {
        const btn = $('#withdraw-btn', form);
        setButtonLoading(btn, true);
        clearAlert(alertC);

        try {
          const res = await apiCall(ROUTES.WITHDRAW, 'POST', { account_number: accNum, amount });

          const acc = AppState.accounts.find(a => a.account_number === accNum);
          if (acc) acc.balance = res.new_balance;
          this.currentBalance = res.new_balance;

          showToast(`Withdrawal of ${formatCurrency(amount)} successful!`, 'success');
          showAlert(alertC,
            `✅ Withdrawal successful! New balance: <strong>${formatCurrency(res.new_balance)}</strong>. Ref: <code>${escapeHtml(res.reference_number)}</code>`,
            'success', false);
          form.reset();
          clearAllErrors(form);
          document.getElementById('withdraw-balance-display').style.display = 'none';
          document.getElementById('withdraw-warning').style.display = 'none';
        } catch (err) {
          showAlert(alertC, err.message || 'Withdrawal failed. Please try again.', 'error');
        } finally {
          setButtonLoading(btn, false);
        }
      }
    );
  }
};

/* ============================================================
   11. FUND TRANSFER MODULE (Multi-step)
   ============================================================ */
const TransferModule = {
  form: null,

  init() {
    this.form = document.getElementById('transfer-form');
    if (!this.form) return;

    // Receiver account lookup on blur
    const receiverInput = document.getElementById('transfer-receiver');
    receiverInput?.addEventListener('blur', debounce(() => this.lookupReceiver(receiverInput.value), 300));
    receiverInput?.addEventListener('input', () => {
      document.getElementById('receiver-card').classList.remove('visible');
      AppState.receiverAccount = null;
    });

    // Source account change
    const srcSel = document.getElementById('transfer-from');
    srcSel?.addEventListener('change', () => {
      const acc = AppState.accounts.find(a => a.account_number === srcSel.value);
      const balEl = document.getElementById('transfer-from-balance');
      if (balEl) balEl.textContent = acc ? formatCurrency(acc.balance) : '—';
    });

    this.form.addEventListener('submit', (e) => { e.preventDefault(); this.handleTransferStep1(); });
    document.getElementById('transfer-confirm-btn')?.addEventListener('click', () => this.handleTransferConfirm());
    document.getElementById('transfer-back-btn')?.addEventListener('click', () => this.goToStep(1));
    document.getElementById('transfer-new-btn')?.addEventListener('click', () => this.resetTransfer());
  },

  async load() {
    await this.loadAccounts();
    this.goToStep(1);
  },

  async loadAccounts() {
    const srcSel = document.getElementById('transfer-from');
    if (!srcSel) return;
    try {
      if (!AppState.accounts.length) {
        const res = await apiCall(ROUTES.ACCOUNTS);
        AppState.accounts = res.accounts || [];
      }
      srcSel.innerHTML = `<option value="">— Select Source Account —</option>` +
        AppState.accounts
          .filter(a => a.status === 'Active')
          .map(a => `<option value="${escapeHtml(a.account_number)}">${escapeHtml(a.account_number)} (${a.account_type}) — ${formatCurrency(a.balance)}</option>`)
          .join('');
    } catch {
      showToast('Failed to load accounts.', 'error');
    }
  },

  async lookupReceiver(accNum) {
    const card  = document.getElementById('receiver-card');
    const nameEl = document.getElementById('receiver-name');
    const typeEl = document.getElementById('receiver-type');
    if (!card) return;

    if (!accNum || !validators.accountNumber(accNum)) {
      card.classList.remove('visible');
      return;
    }

    try {
      const res = await apiCall(`${ROUTES.ACCOUNTS}/lookup?account_number=${encodeURIComponent(accNum)}`);
      AppState.receiverAccount = res.account;
      if (nameEl) nameEl.textContent = res.account.holder_name;
      if (typeEl) typeEl.textContent = res.account.account_type;
      card.classList.add('visible');
    } catch {
      card.classList.remove('visible');
      AppState.receiverAccount = null;
      const inp = document.getElementById('transfer-receiver');
      if (inp) setFieldError(inp, 'Account not found or not active');
    }
  },

  handleTransferStep1() {
    const srcSel  = document.getElementById('transfer-from');
    const recvIn  = document.getElementById('transfer-receiver');
    const amtIn   = document.getElementById('transfer-amount');
    const noteIn  = document.getElementById('transfer-note');

    const isSrcOk  = validateField(srcSel, ['required'], { required: 'Select a source account' });
    const isRecvOk = validateField(recvIn, ['required', 'accountNumber'], { required: 'Enter receiver account', accountNumber: 'Format: ACCXXXXXXXXXX (10 digits after ACC)' });
    const isAmtOk  = validateField(amtIn,  ['required', 'amount'], { required: 'Amount is required', amount: 'Enter a valid amount' });
    if (!isSrcOk || !isRecvOk || !isAmtOk) return;

    // Check same account
    if (srcSel.value === recvIn.value) {
      setFieldError(recvIn, 'Cannot transfer to the same account');
      return;
    }

    const srcAcc = AppState.accounts.find(a => a.account_number === srcSel.value);
    const amount = parseFloat(amtIn.value);

    if (srcAcc && amount > parseFloat(srcAcc.balance)) {
      setFieldError(amtIn, `Insufficient balance. Available: ${formatCurrency(srcAcc.balance)}`);
      return;
    }

    if (!AppState.receiverAccount) {
      setFieldError(recvIn, 'Please wait for receiver account verification');
      return;
    }

    // Populate confirm screen
    this.populateConfirmSummary({
      fromAcc: srcSel.value,
      toAcc:   recvIn.value,
      receiver: AppState.receiverAccount,
      amount,
      note: noteIn?.value.trim() || '',
      balanceAfter: srcAcc ? parseFloat(srcAcc.balance) - amount : null,
    });

    this.goToStep(2);
  },

  populateConfirmSummary(details) {
    const summary = document.getElementById('transfer-summary');
    if (!summary) return;
    summary.innerHTML = `
      <div class="confirm-summary">
        <div class="confirm-summary-row"><span class="label">From Account</span><span class="value td-mono">${escapeHtml(details.fromAcc)}</span></div>
        <div class="confirm-summary-row"><span class="label">To Account</span><span class="value td-mono">${escapeHtml(details.toAcc)}</span></div>
        <div class="confirm-summary-row"><span class="label">Receiver Name</span><span class="value fw-semi">${escapeHtml(details.receiver.holder_name)}</span></div>
        <div class="confirm-summary-row"><span class="label">Account Type</span><span class="value">${escapeHtml(details.receiver.account_type)}</span></div>
        <div class="confirm-summary-row total"><span class="label">Transfer Amount</span><span class="value amount-debit">${formatCurrency(details.amount)}</span></div>
        ${details.balanceAfter !== null ? `<div class="confirm-summary-row"><span class="label">Balance After Transfer</span><span class="value fw-bold">${formatCurrency(details.balanceAfter)}</span></div>` : ''}
        ${details.note ? `<div class="confirm-summary-row"><span class="label">Note</span><span class="value">${escapeHtml(details.note)}</span></div>` : ''}
      </div>`;
    // Store details for confirm step
    this.pendingTransfer = details;
  },

  async handleTransferConfirm() {
    if (!this.pendingTransfer) return;

    const btn    = document.getElementById('transfer-confirm-btn');
    const alertC = document.getElementById('transfer-alert');
    setButtonLoading(btn, true);
    clearAlert(alertC);

    try {
      const res = await apiCall(ROUTES.TRANSFER, 'POST', {
        from_account: this.pendingTransfer.fromAcc,
        to_account:   this.pendingTransfer.toAcc,
        amount:       this.pendingTransfer.amount,
        note:         this.pendingTransfer.note,
      });

      // Update local balance
      const src = AppState.accounts.find(a => a.account_number === this.pendingTransfer.fromAcc);
      if (src) src.balance = res.new_balance;

      this.showTransferSuccess(res);
      this.goToStep(3);
    } catch (err) {
      showAlert(alertC, err.message || 'Transfer failed. Please try again.', 'error');
      setButtonLoading(btn, false);
    }
  },

  showTransferSuccess(res) {
    const el = document.getElementById('transfer-success-ref');
    if (el) el.textContent = res.reference_number;
    const amtEl = document.getElementById('transfer-success-amount');
    if (amtEl) amtEl.textContent = formatCurrency(res.amount);
    showToast(`Transfer of ${formatCurrency(res.amount)} successful! 🎉`, 'success');
  },

  goToStep(step) {
    AppState.transferStep = step;
    $$('[data-transfer-step]').forEach(el => {
      el.style.display = parseInt(el.dataset.transferStep) === step ? 'block' : 'none';
    });
    $$('.step').forEach(s => {
      const n = parseInt(s.dataset.stepNum);
      s.classList.toggle('active', n === step);
      s.classList.toggle('done', n < step);
    });
  },

  resetTransfer() {
    this.form?.reset();
    clearAllErrors(this.form);
    AppState.receiverAccount = null;
    this.pendingTransfer = null;
    document.getElementById('receiver-card')?.classList.remove('visible');
    document.getElementById('transfer-from-balance').textContent = '—';
    document.getElementById('transfer-alert') && clearAlert(document.getElementById('transfer-alert'));
    this.goToStep(1);
  }
};

/* ============================================================
   12. TRANSACTION HISTORY MODULE
   ============================================================ */
const TransactionModule = {
  allTransactions: [],

  async load() {
    const section = document.getElementById('page-transactions');
    if (!section) return;
    showLoading(section);

    try {
      await this.loadAccountsFilter();
      await this.fetchTransactions();
    } catch (err) {
      showToast('Failed to load transactions.', 'error');
    } finally {
      hideLoading(section);
    }
  },

  async loadAccountsFilter() {
    const sel = document.getElementById('filter-account');
    if (!sel) return;
    if (!AppState.accounts.length) {
      const res = await apiCall(ROUTES.ACCOUNTS);
      AppState.accounts = res.accounts || [];
    }
    sel.innerHTML = `<option value="">All Accounts</option>` +
      AppState.accounts.map(a => `<option value="${escapeHtml(a.account_number)}">${escapeHtml(a.account_number)}</option>`).join('');
  },

  async fetchTransactions() {
    const params = {
      page:      AppState.txPage,
      per_page:  CONFIG.ROWS_PER_PAGE,
      sort:      `${AppState.txSortCol}:${AppState.txSortDir}`,
      account:   AppState.txFilters.account,
      type:      AppState.txFilters.type,
      date_from: AppState.txFilters.dateFrom,
      date_to:   AppState.txFilters.dateTo,
      search:    AppState.txFilters.search,
    };

    const tbody = document.getElementById('tx-table-body');
    if (tbody) showLoading(tbody.closest('.card') || tbody);

    try {
      const res = await apiCall(`${ROUTES.TRANSACTIONS}${buildQuery(params)}`);
      this.allTransactions = res.transactions || [];
      AppState.txTotalPages = res.total_pages || 1;
      this.renderTable(this.allTransactions);
      this.renderPagination(res.current_page, res.total_pages, res.total_count);
    } finally {
      const card = document.getElementById('tx-table-body')?.closest('.card');
      if (card) hideLoading(card);
    }
  },

  renderTable(transactions) {
    const tbody = document.getElementById('tx-table-body');
    if (!tbody) return;

    if (!transactions.length) {
      tbody.innerHTML = `<tr><td colspan="7" class="empty-table"><div class="empty-icon">📂</div><p>No transactions found</p></td></tr>`;
      return;
    }

    tbody.innerHTML = transactions.map(tx => `
      <tr class="${parseFloat(tx.amount) > CONFIG.SUSPICIOUS_THRESHOLD ? 'row-suspicious' : ''}">
        <td class="td-mono">${escapeHtml(tx.reference_number || '—')}</td>
        <td>${formatDate(tx.transaction_date)}</td>
        <td class="td-mono">${escapeHtml(tx.account_number)}</td>
        <td><span class="tx-type tx-type-${tx.transaction_type?.toLowerCase()}">${capitalize(tx.transaction_type)}</span></td>
        <td class="td-amount ${tx.transaction_type === 'Deposit' ? 'amount-credit' : 'amount-debit'}">${formatCurrency(tx.amount)}</td>
        <td>${formatCurrency(tx.balance_after)}</td>
        <td><span class="badge badge-${tx.status?.toLowerCase()}">${capitalize(tx.status)}</span></td>
      </tr>
    `).join('');
  },

  renderPagination(current, total, totalCount) {
    const container = document.getElementById('tx-pagination');
    if (!container) return;

    const info = document.getElementById('tx-pagination-info');
    if (info) info.textContent = `Page ${current} of ${total} (${totalCount} records)`;

    let html = `<button class="page-btn" onclick="TransactionModule.goToPage(${current - 1})" ${current === 1 ? 'disabled' : ''}>‹</button>`;

    // Show limited page buttons
    const range = paginationRange(current, total);
    range.forEach(p => {
      if (p === '…') {
        html += `<span class="page-btn" style="cursor:default;border:none">…</span>`;
      } else {
        html += `<button class="page-btn ${p === current ? 'active' : ''}" onclick="TransactionModule.goToPage(${p})">${p}</button>`;
      }
    });

    html += `<button class="page-btn" onclick="TransactionModule.goToPage(${current + 1})" ${current === total ? 'disabled' : ''}>›</button>`;
    container.innerHTML = html;
  },

  goToPage(page) {
    if (page < 1 || page > AppState.txTotalPages) return;
    AppState.txPage = page;
    this.fetchTransactions();
  },

  applyFilters() {
    AppState.txFilters = {
      account:  document.getElementById('filter-account')?.value  || '',
      type:     document.getElementById('filter-type')?.value     || '',
      dateFrom: document.getElementById('filter-date-from')?.value || '',
      dateTo:   document.getElementById('filter-date-to')?.value  || '',
      search:   document.getElementById('tx-search')?.value       || '',
    };
    AppState.txPage = 1;
    this.fetchTransactions();
  },

  resetFilters() {
    ['filter-account','filter-type','filter-date-from','filter-date-to','tx-search'].forEach(id => {
      const el = document.getElementById(id);
      if (el) el.value = '';
    });
    AppState.txFilters = { account: '', type: '', dateFrom: '', dateTo: '', search: '' };
    AppState.txPage = 1;
    this.fetchTransactions();
  },

  sortBy(col) {
    if (AppState.txSortCol === col) {
      AppState.txSortDir = AppState.txSortDir === 'asc' ? 'desc' : 'asc';
    } else {
      AppState.txSortCol = col;
      AppState.txSortDir = 'desc';
    }
    // Update header classes
    $$('.data-table thead th.sortable').forEach(th => {
      th.classList.remove('sorted-asc', 'sorted-desc');
      if (th.dataset.col === col) {
        th.classList.add(AppState.txSortDir === 'asc' ? 'sorted-asc' : 'sorted-desc');
      }
    });
    this.fetchTransactions();
  },

  exportCSV() {
    if (!this.allTransactions.length) {
      showToast('No data to export.', 'warning');
      return;
    }
    const headers = ['Reference', 'Date', 'Account', 'Type', 'Amount', 'Balance After', 'Status'];
    const rows = this.allTransactions.map(tx => [
      tx.reference_number,
      formatDate(tx.transaction_date),
      tx.account_number,
      tx.transaction_type,
      tx.amount,
      tx.balance_after,
      tx.status,
    ]);
    const csv = [headers, ...rows].map(r => r.map(v => `"${String(v).replace(/"/g, '""')}"`).join(',')).join('\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url  = URL.createObjectURL(blob);
    const a    = document.createElement('a');
    a.href     = url;
    a.download = `transactions_${new Date().toISOString().slice(0,10)}.csv`;
    a.click();
    URL.revokeObjectURL(url);
    showToast('Transactions exported successfully!', 'success');
  }
};

/* ============================================================
   13. BENEFICIARY MODULE
   ============================================================ */
const BeneficiaryModule = {
  form: null,

  init() {
    this.form = document.getElementById('add-beneficiary-form');
    this.form?.addEventListener('submit', (e) => { e.preventDefault(); this.addBeneficiary(); });
  },

  async load() {
    const tbody = document.getElementById('beneficiary-table-body');
    const section = document.getElementById('page-beneficiaries');
    if (!tbody) return;
    showLoading(section);

    try {
      const res = await apiCall(ROUTES.BENEFICIARIES);
      AppState.beneficiaries = res.beneficiaries || [];
      this.renderTable(AppState.beneficiaries);
    } catch {
      showToast('Failed to load beneficiaries.', 'error');
    } finally {
      hideLoading(section);
    }
  },

  renderTable(beneficiaries) {
    const tbody = document.getElementById('beneficiary-table-body');
    if (!tbody) return;

    if (!beneficiaries.length) {
      tbody.innerHTML = `<tr><td colspan="4" class="empty-table"><div class="empty-icon">👥</div><p>No beneficiaries added yet</p></td></tr>`;
      return;
    }

    tbody.innerHTML = beneficiaries.map((b, i) => `
      <tr>
        <td>
          <div style="display:flex;align-items:center;gap:10px;">
            <div class="beneficiary-avatar" style="width:36px;height:36px;font-size:14px;">${getInitials(b.name)}</div>
            <span class="fw-medium">${escapeHtml(b.name)}</span>
          </div>
        </td>
        <td class="td-mono">${escapeHtml(b.account_number)}</td>
        <td>${escapeHtml(b.bank_name || 'BMS Bank')}</td>
        <td>
          <div class="action-cell">
            <button class="btn btn-sm btn-primary" onclick="BeneficiaryModule.quickTransfer('${escapeHtml(b.account_number)}', '${escapeHtml(b.name)}')">↔ Transfer</button>
            <button class="btn btn-sm btn-danger" onclick="BeneficiaryModule.deleteBeneficiary(${b.id}, '${escapeHtml(b.name)}')">🗑 Delete</button>
          </div>
        </td>
      </tr>
    `).join('');
  },

  async addBeneficiary() {
    const form    = this.form;
    const nameIn  = $('#ben-name', form);
    const accIn   = $('#ben-account', form);
    const alertC  = document.getElementById('beneficiary-alert');

    const isNameOk = validateField(nameIn, ['required', 'name'], { required: 'Name is required', name: 'Enter a valid name' });
    const isAccOk  = validateField(accIn,  ['required', 'accountNumber'], { required: 'Account number is required', accountNumber: 'Format: ACCXXXXXXXXXX' });
    if (!isNameOk || !isAccOk) return;

    const btn = $('#add-ben-btn', form);
    setButtonLoading(btn, true);
    clearAlert(alertC);

    try {
      // First verify account exists
      await apiCall(`${ROUTES.ACCOUNTS}/lookup?account_number=${encodeURIComponent(accIn.value)}`);

      const res = await apiCall(ROUTES.BENEFICIARIES, 'POST', {
        name: nameIn.value.trim(),
        account_number: accIn.value.trim(),
      });

      AppState.beneficiaries.push(res.beneficiary);
      this.renderTable(AppState.beneficiaries);
      form.reset();
      clearAllErrors(form);
      showAlert(alertC, `✅ ${escapeHtml(nameIn.value)} added as a beneficiary.`, 'success');
    } catch (err) {
      showAlert(alertC, err.message || 'Failed to add beneficiary.', 'error');
    } finally {
      setButtonLoading(btn, false);
    }
  },

  deleteBeneficiary(id, name) {
    ConfirmModal.show(
      'Delete Beneficiary',
      `<p>Are you sure you want to remove <strong>${escapeHtml(name)}</strong> from your beneficiaries?</p>`,
      'Delete',
      'btn-danger',
      async () => {
        try {
          await apiCall(`${ROUTES.BENEFICIARIES}/${id}`, 'DELETE');
          AppState.beneficiaries = AppState.beneficiaries.filter(b => b.id !== id);
          this.renderTable(AppState.beneficiaries);
          showToast(`${name} removed from beneficiaries.`, 'success');
        } catch (err) {
          showToast(err.message || 'Failed to delete beneficiary.', 'error');
        }
      }
    );
  },

  quickTransfer(accountNumber, name) {
    navigateTo('transfer');
    setTimeout(() => {
      const inp = document.getElementById('transfer-receiver');
      if (inp) {
        inp.value = accountNumber;
        inp.dispatchEvent(new Event('blur'));
      }
    }, 400);
    showToast(`Transfer to ${name} — fill in your details.`, 'info');
  }
};

/* ============================================================
   14. ADMIN MODULE
   ============================================================ */
const AdminModule = {
  currentTab: 'customers',

  init() {
    $$('.admin-tab').forEach(tab => {
      tab.addEventListener('click', () => {
        const target = tab.dataset.adminTab;
        this.switchTab(target);
      });
    });

    // Customer search
    const custSearch = document.getElementById('admin-customer-search');
    custSearch?.addEventListener('input', debounce(() => this.searchCustomers(custSearch.value), 300));
  },

  async load() {
    this.switchTab(this.currentTab);
  },

  switchTab(tab) {
    this.currentTab = tab;
    $$('.admin-tab').forEach(t => t.classList.toggle('active', t.dataset.adminTab === tab));
    $$('.admin-tab-content').forEach(c => c.classList.toggle('active', c.id === `admin-tab-${tab}`));

    switch (tab) {
      case 'customers':    this.loadCustomers();    break;
      case 'accounts':     this.loadAllAccounts();  break;
      case 'transactions': this.loadAllTx();        break;
      case 'statistics':   this.loadStatistics();   break;
    }
  },

  async loadCustomers() {
    const tbody = document.getElementById('admin-customers-body');
    if (!tbody) return;
    tbody.innerHTML = `<tr><td colspan="6" class="text-center"><div class="spinner"></div></td></tr>`;

    try {
      const res = await apiCall(ROUTES.CUSTOMERS);
      this.renderCustomersTable(res.customers || []);
    } catch {
      showToast('Failed to load customers.', 'error');
    }
  },

  renderCustomersTable(customers) {
    const tbody = document.getElementById('admin-customers-body');
    if (!tbody) return;
    if (!customers.length) {
      tbody.innerHTML = `<tr><td colspan="6" class="empty-table"><div class="empty-icon">👥</div><p>No customers found</p></td></tr>`;
      return;
    }
    tbody.innerHTML = customers.map(c => `
      <tr>
        <td>${c.customer_id}</td>
        <td>
          <div style="display:flex;align-items:center;gap:8px;">
            <div class="user-avatar" style="width:30px;height:30px;font-size:11px;">${getInitials(c.name)}</div>
            <div>
              <div class="fw-medium text-sm">${escapeHtml(c.name)}</div>
              <div class="text-xs text-muted">${escapeHtml(c.email)}</div>
            </div>
          </div>
        </td>
        <td>${escapeHtml(c.phone || '—')}</td>
        <td>${formatDateOnly(c.created_at)}</td>
        <td>${c.account_count || 0}</td>
        <td>
          <div class="action-cell">
            <button class="btn btn-sm btn-info" onclick="AdminModule.viewCustomer(${c.customer_id})">👁 View</button>
          </div>
        </td>
      </tr>
    `).join('');
  },

  searchCustomers: debounce(async function(query) {
    try {
      const res = await apiCall(`${ROUTES.CUSTOMERS}?search=${encodeURIComponent(query)}`);
      AdminModule.renderCustomersTable(res.customers || []);
    } catch { /* silent */ }
  }, 400),

  async loadAllAccounts() {
    const tbody = document.getElementById('admin-accounts-body');
    if (!tbody) return;
    tbody.innerHTML = `<tr><td colspan="6" class="text-center"><div class="spinner"></div></td></tr>`;

    try {
      const res = await apiCall(`${ROUTES.ACCOUNTS}?admin=true`);
      const accounts = res.accounts || [];
      tbody.innerHTML = accounts.map(acc => `
        <tr>
          <td class="td-mono">${escapeHtml(acc.account_number)}</td>
          <td>${escapeHtml(acc.holder_name || acc.customer_name || '—')}</td>
          <td>${escapeHtml(acc.account_type)}</td>
          <td class="td-amount fw-semi">${formatCurrency(acc.balance)}</td>
          <td><span class="badge badge-${acc.status?.toLowerCase()}">${capitalize(acc.status)}</span></td>
          <td>
            <div class="action-cell">
              ${acc.status !== 'Active'  ? `<button class="btn btn-sm btn-success" onclick="AdminModule.changeAccountStatus('${acc.account_number}', 'Active')">✅ Activate</button>` : ''}
              ${acc.status !== 'Frozen'  ? `<button class="btn btn-sm btn-warning" onclick="AdminModule.changeAccountStatus('${acc.account_number}', 'Frozen')">❄ Freeze</button>` : ''}
              ${acc.status !== 'Closed'  ? `<button class="btn btn-sm btn-danger"  onclick="AdminModule.changeAccountStatus('${acc.account_number}', 'Closed')">🔒 Close</button>` : ''}
            </div>
          </td>
        </tr>
      `).join('') || `<tr><td colspan="6" class="empty-table"><p>No accounts found</p></td></tr>`;
    } catch {
      showToast('Failed to load accounts.', 'error');
    }
  },

  changeAccountStatus(accountNumber, status) {
    const labels = { Active: 'activate', Frozen: 'freeze', Closed: 'close' };
    ConfirmModal.show(
      `${capitalize(labels[status])} Account`,
      `<p>Are you sure you want to <strong>${labels[status]}</strong> account <code>${escapeHtml(accountNumber)}</code>?</p>`,
      capitalize(labels[status]),
      status === 'Active' ? 'btn-success' : (status === 'Frozen' ? 'btn-warning' : 'btn-danger'),
      async () => {
        try {
          await apiCall(`${ROUTES.ACCOUNTS}/${encodeURIComponent(accountNumber)}/status`, 'PATCH', { status });
          showToast(`Account ${accountNumber} ${status.toLowerCase()} successfully.`, 'success');
          this.loadAllAccounts();
        } catch (err) {
          showToast(err.message || 'Failed to update account status.', 'error');
        }
      }
    );
  },

  async loadAllTx() {
    const tbody = document.getElementById('admin-tx-body');
    if (!tbody) return;
    tbody.innerHTML = `<tr><td colspan="7" class="text-center"><div class="spinner"></div></td></tr>`;

    try {
      const res = await apiCall(`${ROUTES.TRANSACTIONS}?admin=true&limit=50`);
      const txs  = res.transactions || [];
      tbody.innerHTML = txs.map(tx => {
        const isSuspicious = parseFloat(tx.amount) > CONFIG.SUSPICIOUS_THRESHOLD;
        return `<tr class="${isSuspicious ? 'row-suspicious' : ''}">
          <td class="td-mono">${escapeHtml(tx.reference_number)}</td>
          <td>${formatDate(tx.transaction_date)}</td>
          <td class="td-mono">${escapeHtml(tx.account_number)}</td>
          <td>${escapeHtml(tx.customer_name || '—')}</td>
          <td><span class="tx-type tx-type-${tx.transaction_type?.toLowerCase()}">${capitalize(tx.transaction_type)}</span></td>
          <td class="td-amount fw-semi">${formatCurrency(tx.amount)}${isSuspicious ? ' <span class="suspicious-badge">⚠ HIGH</span>' : ''}</td>
          <td><span class="badge badge-${tx.status?.toLowerCase()}">${capitalize(tx.status)}</span></td>
        </tr>`;
      }).join('') || `<tr><td colspan="7" class="empty-table"><p>No transactions</p></td></tr>`;
    } catch {
      showToast('Failed to load transactions.', 'error');
    }
  },

  async loadStatistics() {
    try {
      const res = await apiCall(ROUTES.ADMIN_STATS);
      this.renderStats(res.stats || {});
    } catch {
      showToast('Failed to load statistics.', 'error');
    }
  },

  renderStats(stats) {
    // Update mini stat cards
    const statMap = {
      'admin-stat-customers':    stats.total_customers,
      'admin-stat-accounts':     stats.total_accounts,
      'admin-stat-transactions': stats.total_transactions,
      'admin-stat-volume':       stats.total_volume,
    };
    Object.entries(statMap).forEach(([id, val]) => {
      const el = document.getElementById(id);
      if (el) el.textContent = id.includes('volume') ? formatCurrency(val || 0) : (val || 0).toLocaleString();
    });

    // CSS Bar chart for monthly volumes
    const chartEl = document.getElementById('monthly-chart');
    if (chartEl && stats.monthly_data?.length) {
      const max = Math.max(...stats.monthly_data.map(d => d.volume), 1);
      chartEl.innerHTML = stats.monthly_data.map(d => {
        const pct = Math.round((d.volume / max) * 100);
        return `
          <div class="bar-item">
            <div class="bar-value">${formatCurrency(d.volume)}</div>
            <div class="bar" style="height:${pct}%"></div>
            <div class="bar-label">${d.month}</div>
          </div>`;
      }).join('');
    }

    // Type distribution
    const distEl = document.getElementById('type-distribution');
    if (distEl && stats.type_distribution) {
      distEl.innerHTML = Object.entries(stats.type_distribution).map(([type, count]) => `
        <div class="confirm-summary-row">
          <span class="label"><span class="tx-type tx-type-${type.toLowerCase()}">${capitalize(type)}</span></span>
          <span class="value fw-bold">${count.toLocaleString()}</span>
        </div>`).join('');
    }
  },

  viewCustomer(id) {
    showToast(`Loading customer #${id} profile…`, 'info');
    // Could open a modal or navigate to a details page
  }
};

/* ============================================================
   15. PAGINATION HELPER
   ============================================================ */
function paginationRange(current, total, delta = 2) {
  const range = [];
  const left  = Math.max(2, current - delta);
  const right = Math.min(total - 1, current + delta);

  range.push(1);
  if (left > 2) range.push('…');
  for (let i = left; i <= right; i++) range.push(i);
  if (right < total - 1) range.push('…');
  if (total > 1) range.push(total);

  return range;
}

/* ============================================================
   16. PROFILE / HEADER MODULE
   ============================================================ */
const ProfileModule = {
  async load() {
    try {
      const res = await apiCall(ROUTES.PROFILE);
      AppState.currentUser = res.user;
      this.updateUI(res.user);
    } catch { /* user might not be logged in */ }
  },

  updateUI(user) {
    if (!user) return;
    const initials = getInitials(user.name);

    // Sidebar user info
    $$('.sidebar-user-name').forEach(el => el.textContent = user.name);
    $$('.sidebar-user-role').forEach(el => el.textContent = user.role || 'Customer');
    $$('.sidebar-avatar').forEach(el => el.textContent = initials);

    // Header user
    const headerName = document.getElementById('header-user-name');
    const headerAvatar = document.getElementById('header-user-avatar');
    if (headerName) headerName.textContent = user.name;
    if (headerAvatar) headerAvatar.textContent = initials;

    // Show/hide admin nav items
    if (user.role === 'admin') {
      $$('.admin-only').forEach(el => el.style.display = '');
    }
  }
};

/* ============================================================
   17. QUICK ACTIONS
   ============================================================ */
function initQuickActions() {
  const qaMap = {
    'qa-deposit':  'deposit',
    'qa-withdraw': 'withdraw',
    'qa-transfer': 'transfer',
    'qa-history':  'transactions',
  };
  Object.entries(qaMap).forEach(([id, page]) => {
    document.getElementById(id)?.addEventListener('click', () => navigateTo(page));
  });
}

/* ============================================================
   18. TRANSACTION FILTERS & SEARCH
   ============================================================ */
function initTransactionFilters() {
  document.getElementById('apply-tx-filters')?.addEventListener('click', () => TransactionModule.applyFilters());
  document.getElementById('reset-tx-filters')?.addEventListener('click', () => TransactionModule.resetFilters());
  document.getElementById('export-tx-csv')?.addEventListener('click', () => TransactionModule.exportCSV());

  // Debounced search
  const searchInput = document.getElementById('tx-search');
  if (searchInput) {
    searchInput.addEventListener('input', debounce(() => {
      AppState.txFilters.search = searchInput.value;
      AppState.txPage = 1;
      TransactionModule.fetchTransactions();
      searchInput.parentElement.classList.toggle('has-value', !!searchInput.value);
    }, CONFIG.DEBOUNCE_DELAY));

    document.querySelector('.clear-search')?.addEventListener('click', () => {
      searchInput.value = '';
      searchInput.parentElement.classList.remove('has-value');
      AppState.txFilters.search = '';
      TransactionModule.fetchTransactions();
    });
  }

  // Sortable column headers
  $$('.data-table thead th.sortable').forEach(th => {
    th.addEventListener('click', () => TransactionModule.sortBy(th.dataset.col));
  });
}

/* ============================================================
   19. GLOBAL EVENT LISTENERS
   ============================================================ */
function initGlobalListeners() {
  // Logout button
  document.getElementById('logout-btn')?.addEventListener('click', (e) => {
    e.preventDefault();
    ConfirmModal.show('Logout', '<p>Are you sure you want to log out?</p>', 'Logout', 'btn-danger', () => AuthModule.logout());
  });

  // ESC key closes modals
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      ConfirmModal.hide?.();
      // Close any active modal overlays
      $$('.modal-overlay.active').forEach(m => m.classList.remove('active'));
    }
  });

  // Keyboard navigation hint for sidebar nav items
  $$('.nav-item[data-page]').forEach(item => {
    item.setAttribute('role', 'menuitem');
    item.setAttribute('tabindex', '0');
    item.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        item.click();
      }
    });
  });
}

/* ============================================================
   20. INITIALIZATION
   ============================================================ */
function initApp() {
  // Check which page we're on
  const isAuthPage   = document.body.classList.contains('auth-page-body');
  const isAppPage    = document.body.classList.contains('app-page-body');
  const isDashboard  = document.getElementById('page-dashboard');

  if (isAuthPage) {
    AuthModule.init();
    return;
  }

  if (!isDashboard && !isAppPage) return;

  // Initialize all modules
  ConfirmModal.init();
  initSidebar();
  initGlobalListeners();
  initQuickActions();
  initTransactionFilters();
  AuthModule.init();
  DepositModule.init();
  WithdrawModule.init();
  TransferModule.init();
  BeneficiaryModule.init();
  AdminModule.init();

  // Load profile then navigate to default page
  ProfileModule.load().then(() => {
    // Determine initial page from URL hash or default to dashboard
    const hash = window.location.hash.replace('#', '') || 'dashboard';
    navigateTo(hash);
  });

  // Update hash on navigation
  const origNavigateTo = navigateTo;
  window.navigateTo = function(page) {
    origNavigateTo(page);
    history.replaceState(null, '', `#${page}`);
  };

  // Handle browser back/forward
  window.addEventListener('hashchange', () => {
    const hash = window.location.hash.replace('#', '') || 'dashboard';
    if (hash !== AppState.currentPage) navigateTo(hash);
  });

  console.log('[BMS] App initialized ✅');
}

// Boot when DOM is ready
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initApp);
} else {
  initApp();
}

/* ============================================================
   21. EXPOSE GLOBAL HELPERS (called from inline HTML onclick)
   ============================================================ */
window.navigateTo         = navigateTo;
window.DashboardModule    = DashboardModule;
window.AccountModule      = AccountModule;
window.DepositModule      = DepositModule;
window.WithdrawModule     = WithdrawModule;
window.TransferModule     = TransferModule;
window.TransactionModule  = TransactionModule;
window.BeneficiaryModule  = BeneficiaryModule;
window.AdminModule        = AdminModule;
window.AuthModule         = AuthModule;
window.formatCurrency     = formatCurrency;
window.showToast          = showToast;
