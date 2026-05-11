const API_BASE = "http://127.0.0.1:8000/api";
const app = document.getElementById("app");
const logoutBtn = document.getElementById("logoutBtn");
const tokenKey = "pm_token";

const state = {
  token: localStorage.getItem(tokenKey) || "",
  user: null,
  wallets: [],
  categories: [],
  transactions: [],
};

async function api(path, options = {}) {
  const headers = { "Content-Type": "application/json", ...(options.headers || {}) };
  if (state.token) headers.Authorization = `Bearer ${state.token}`;
  const res = await fetch(`${API_BASE}${path}`, { ...options, headers });
  if (res.status === 401) {
    state.token = "";
    localStorage.removeItem(tokenKey);
    renderAuth();
    throw new Error("Unauthorized");
  }
  if (!res.ok) throw new Error(await res.text());
  return res.json();
}

function renderAuth() {
  logoutBtn.style.display = "none";
  app.innerHTML = `
    <section class="card">
      <h2>Login</h2>
      <div class="row">
        <input id="loginEmail" placeholder="Email" value="test@example.com" />
        <input id="loginPassword" placeholder="Password" type="password" />
        <button id="loginBtn">Login</button>
      </div>
      <p>Belum punya akun?</p>
      <div class="row">
        <input id="regName" placeholder="Name" />
        <input id="regEmail" placeholder="Email" />
        <input id="regPassword" placeholder="Password" type="password" />
        <input id="regPasswordConfirmation" placeholder="Confirm Password" type="password" />
        <button id="registerBtn">Register</button>
      </div>
      <small>API: ${API_BASE}</small>
    </section>
  `;
  document.getElementById("loginBtn").onclick = async () => {
    try {
      const data = await api("/auth/login", {
        method: "POST",
        body: JSON.stringify({
          email: document.getElementById("loginEmail").value,
          password: document.getElementById("loginPassword").value,
        }),
      });
      state.token = data.token;
      localStorage.setItem(tokenKey, state.token);
      await bootstrap();
    } catch (e) { alert(`Login gagal: ${e.message}`); }
  };
  document.getElementById("registerBtn").onclick = async () => {
    try {
      const data = await api("/auth/register", {
        method: "POST",
        body: JSON.stringify({
          name: document.getElementById("regName").value,
          email: document.getElementById("regEmail").value,
          password: document.getElementById("regPassword").value,
          password_confirmation: document.getElementById("regPasswordConfirmation").value,
        }),
      });
      state.token = data.token;
      localStorage.setItem(tokenKey, state.token);
      await bootstrap();
    } catch (e) { alert(`Register gagal: ${e.message}`); }
  };
}

function walletOptions() {
  return state.wallets.map((w) => `<option value="${w.id}">${w.name} (${w.currency})</option>`).join("");
}
function categoryOptions(type = "") {
  return state.categories
    .filter((c) => !type || c.type === type)
    .map((c) => `<option value="${c.id}">${c.name} (${c.type})</option>`)
    .join("");
}

function drawChart() {
  const c = document.getElementById("chart");
  if (!c) return;
  const ctx = c.getContext("2d");
  const income = state.transactions
    .filter((t) => t.category?.type === "income")
    .reduce((a, b) => a + Number(b.amount), 0);
  const expense = state.transactions
    .filter((t) => t.category?.type === "expense")
    .reduce((a, b) => a + Number(b.amount), 0);
  const max = Math.max(income, expense, 1);
  ctx.clearRect(0, 0, c.width, c.height);
  ctx.fillStyle = "#16a34a";
  ctx.fillRect(20, c.height - (income / max) * 130 - 20, 80, (income / max) * 130);
  ctx.fillStyle = "#dc2626";
  ctx.fillRect(140, c.height - (expense / max) * 130 - 20, 80, (expense / max) * 130);
  ctx.fillStyle = "#111";
  ctx.fillText("Income", 28, c.height - 4);
  ctx.fillText("Expense", 145, c.height - 4);
}

function renderApp() {
  logoutBtn.style.display = "block";
  const total = state.wallets.reduce((sum, w) => sum + Number(w.balance), 0);
  app.innerHTML = `
    <section class="card">
      <h2>Overview</h2>
      <p>Total Balance: <b>Rp${Math.round(total)}</b></p>
      <div class="row">
        <input id="walletName" placeholder="Wallet name" />
        <input id="walletCurrency" placeholder="Currency" value="IDR" />
        <button id="addWallet">Add Wallet</button>
      </div>
    </section>
    <section class="card">
      <h3>Add Transaction</h3>
      <div class="row">
        <select id="trxWallet">${walletOptions()}</select>
        <select id="trxCategory">${categoryOptions()}</select>
        <input id="trxAmount" type="number" min="1" placeholder="Amount" />
        <input id="trxDate" type="date" />
        <input id="trxNote" placeholder="Note" />
        <button id="addTrx">Add Transaction</button>
      </div>
    </section>
    <section class="card">
      <h3>Wallet List</h3>
      <table><thead><tr><th>Name</th><th>Currency</th><th class="right">Balance</th></tr></thead>
      <tbody>${state.wallets.map((w) => `<tr><td>${w.name}</td><td>${w.currency}</td><td class="right">${w.balance}</td></tr>`).join("")}</tbody></table>
    </section>
    <section class="card">
      <h3>Recent Transactions</h3>
      <table><thead><tr><th>Date</th><th>Wallet</th><th>Category</th><th class="right">Amount</th><th>Action</th></tr></thead>
      <tbody>${state.transactions.slice(0, 12).map((t) => `<tr><td>${t.date}</td><td>${t.wallet?.name || "-"}</td><td>${t.category?.name || "-"}</td><td class="right">${t.amount}</td><td><button class="danger" data-del-trx="${t.id}">Delete</button></td></tr>`).join("")}</tbody></table>
    </section>
    <section class="card">
      <h3>Wallet Detail & Chart</h3>
      <canvas id="chart" width="260" height="180"></canvas>
    </section>
  `;

  document.getElementById("addWallet").onclick = async () => {
    await api("/wallets", {
      method: "POST",
      body: JSON.stringify({
        name: document.getElementById("walletName").value,
        currency: document.getElementById("walletCurrency").value || "IDR",
      }),
    });
    await bootstrap();
  };

  document.getElementById("addTrx").onclick = async () => {
    await api("/transactions", {
      method: "POST",
      body: JSON.stringify({
        wallet_id: Number(document.getElementById("trxWallet").value),
        category_id: Number(document.getElementById("trxCategory").value),
        amount: Number(document.getElementById("trxAmount").value),
        date: document.getElementById("trxDate").value,
        note: document.getElementById("trxNote").value,
      }),
    });
    await bootstrap();
  };

  app.querySelectorAll("[data-del-trx]").forEach((btn) => {
    btn.onclick = async () => {
      await api(`/transactions/${btn.dataset.delTrx}`, { method: "DELETE" });
      await bootstrap();
    };
  });

  drawChart();
}

async function bootstrap() {
  state.user = await api("/user");
  state.wallets = await api("/wallets");
  state.categories = await api("/categories");
  state.transactions = await api("/transactions");
  renderApp();
}

logoutBtn.onclick = async () => {
  if (state.token) await api("/auth/logout", { method: "POST" }).catch(() => {});
  state.token = "";
  localStorage.removeItem(tokenKey);
  renderAuth();
};

if (!state.token) renderAuth();
else bootstrap().catch(() => renderAuth());
