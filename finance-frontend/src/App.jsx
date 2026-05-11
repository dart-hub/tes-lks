import { useEffect, useMemo, useState } from "react";

const API_BASE = "http://127.0.0.1:8000/api";
const TOKEN_KEY = "pm_token";

export default function App() {
  const [token, setToken] = useState(localStorage.getItem(TOKEN_KEY) || "");
  const [user, setUser] = useState(null);
  const [wallets, setWallets] = useState([]);
  const [categories, setCategories] = useState([]);
  const [currencies, setCurrencies] = useState([]);
  const [transactions, setTransactions] = useState([]);
  const [month, setMonth] = useState("");
  const [year, setYear] = useState("");

  const [form, setForm] = useState({ email: "test@example.com", password: "", name: "", password_confirmation: "" });
  const [walletForm, setWalletForm] = useState({ name: "", currency: "IDR" });
  const [trxForm, setTrxForm] = useState({ wallet_id: "", category_id: "", amount: "", date: "", note: "" });
  const [transfer, setTransfer] = useState({ from_wallet_id: "", to_wallet_id: "", amount: "", date: "", note: "" });

  async function api(path, options = {}) {
    const headers = { "Content-Type": "application/json", ...(options.headers || {}) };
    if (token) headers.Authorization = `Bearer ${token}`;
    const response = await fetch(`${API_BASE}${path}`, { ...options, headers });
    if (response.status === 401) throw new Error("Unauthorized");
    if (!response.ok) throw new Error(await response.text());
    return response.json();
  }

  async function bootstrap() {
    const [nextUser, nextWallets, nextCategories, nextCurrencies, nextTrx] = await Promise.all([
      api("/user"),
      api("/wallets"),
      api("/categories"),
      api("/currencies"),
      api("/transactions"),
    ]);
    setUser(nextUser);
    setWallets(nextWallets);
    setCategories(nextCategories);
    setCurrencies(nextCurrencies);
    setTransactions(nextTrx);
    if (!trxForm.wallet_id && nextWallets[0]) setTrxForm((prev) => ({ ...prev, wallet_id: String(nextWallets[0].id) }));
    if (!trxForm.category_id && nextCategories[0]) setTrxForm((prev) => ({ ...prev, category_id: String(nextCategories[0].id) }));
  }

  useEffect(() => {
    if (!token) return;
    bootstrap().catch(() => {
      setToken("");
      localStorage.removeItem(TOKEN_KEY);
    });
  }, [token]);

  useEffect(() => {
    const onKey = async (e) => {
      if (e.key.toLowerCase() === "n" && token) {
        document.getElementById("quick-amount")?.focus();
      }
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "s" && token) {
        e.preventDefault();
        if (trxForm.wallet_id && trxForm.category_id && trxForm.amount && trxForm.date) {
          await onAddTransaction();
        }
      }
    };
    window.addEventListener("keydown", onKey);
    return () => window.removeEventListener("keydown", onKey);
  }, [token, trxForm]);

  const filteredTransactions = useMemo(() => {
    return transactions.filter((t) => {
      const d = new Date(t.date);
      const passMonth = month ? d.getMonth() + 1 === Number(month) : true;
      const passYear = year ? d.getFullYear() === Number(year) : true;
      return passMonth && passYear;
    });
  }, [transactions, month, year]);

  const summary = useMemo(() => {
    const income = filteredTransactions.filter((t) => t.category?.type === "income").reduce((s, t) => s + Number(t.amount), 0);
    const expense = filteredTransactions.filter((t) => t.category?.type === "expense").reduce((s, t) => s + Number(t.amount), 0);
    return { income, expense };
  }, [filteredTransactions]);

  async function onLogin() {
    const data = await api("/auth/login", { method: "POST", body: JSON.stringify({ email: form.email, password: form.password }) });
    setToken(data.token);
    localStorage.setItem(TOKEN_KEY, data.token);
  }

  async function onRegister() {
    const data = await api("/auth/register", { method: "POST", body: JSON.stringify(form) });
    setToken(data.token);
    localStorage.setItem(TOKEN_KEY, data.token);
  }

  async function onLogout() {
    await api("/auth/logout", { method: "POST" }).catch(() => {});
    setToken("");
    setUser(null);
    localStorage.removeItem(TOKEN_KEY);
  }

  async function onAddWallet() {
    await api("/wallets", { method: "POST", body: JSON.stringify(walletForm) });
    setWalletForm({ name: "", currency: walletForm.currency || "IDR" });
    await bootstrap();
  }

  async function onRenameWallet(id, name) {
    const next = prompt("New wallet name", name);
    if (!next) return;
    await api(`/wallets/${id}`, { method: "PUT", body: JSON.stringify({ name: next }) });
    await bootstrap();
  }

  async function onAddTransaction() {
    await api("/transactions", {
      method: "POST",
      body: JSON.stringify({
        wallet_id: Number(trxForm.wallet_id),
        category_id: Number(trxForm.category_id),
        amount: Number(trxForm.amount),
        date: trxForm.date,
        note: trxForm.note,
      }),
    });
    setTrxForm((prev) => ({ ...prev, amount: "", note: "" }));
    await bootstrap();
  }

  async function onDeleteTransaction(id) {
    await api(`/transactions/${id}`, { method: "DELETE" });
    await bootstrap();
  }

  async function onTransfer() {
    await api("/wallets/transfer", {
      method: "POST",
      body: JSON.stringify({
        from_wallet_id: Number(transfer.from_wallet_id),
        to_wallet_id: Number(transfer.to_wallet_id),
        amount: Number(transfer.amount),
        date: transfer.date,
        note: transfer.note,
      }),
    });
    setTransfer({ from_wallet_id: "", to_wallet_id: "", amount: "", date: "", note: "" });
    await bootstrap();
  }

  if (!token) {
    return (
      <main>
        <section className="card">
          <h2>Login</h2>
          <div className="row">
            <input placeholder="Email" value={form.email} onChange={(e) => setForm((p) => ({ ...p, email: e.target.value }))} />
            <input placeholder="Password" type="password" value={form.password} onChange={(e) => setForm((p) => ({ ...p, password: e.target.value }))} />
            <button onClick={() => onLogin().catch((e) => alert(e.message))}>Login</button>
          </div>
          <h3>Register</h3>
          <div className="row">
            <input placeholder="Name" value={form.name} onChange={(e) => setForm((p) => ({ ...p, name: e.target.value }))} />
            <input placeholder="Email" value={form.email} onChange={(e) => setForm((p) => ({ ...p, email: e.target.value }))} />
            <input placeholder="Password" type="password" value={form.password} onChange={(e) => setForm((p) => ({ ...p, password: e.target.value }))} />
            <input placeholder="Confirm Password" type="password" value={form.password_confirmation} onChange={(e) => setForm((p) => ({ ...p, password_confirmation: e.target.value }))} />
            <button onClick={() => onRegister().catch((e) => alert(e.message))}>Register</button>
          </div>
        </section>
      </main>
    );
  }

  return (
    <>
      <header>
        <h1>PintarMenabung</h1>
        <button onClick={onLogout}>Logout</button>
      </header>
      <main>
        <section className="card">
          <h2>Overview</h2>
          <p>{user ? `Hi, ${user.name}` : ""}</p>
          <p>Total Balance: <b>Rp{Math.round(wallets.reduce((s, w) => s + Number(w.balance), 0))}</b></p>
          <p className="muted">Shortcut: `N` focus amount, `Ctrl/Cmd + S` submit quick transaction</p>
        </section>

        <section className="card">
          <h3>Add Wallet</h3>
          <div className="row">
            <input placeholder="Wallet name" value={walletForm.name} onChange={(e) => setWalletForm((p) => ({ ...p, name: e.target.value }))} />
            <select value={walletForm.currency} onChange={(e) => setWalletForm((p) => ({ ...p, currency: e.target.value }))}>
              {currencies.map((c) => <option key={c.code} value={c.code}>{`${c.code} - ${c.name}`}</option>)}
            </select>
            <button onClick={() => onAddWallet().catch((e) => alert(e.message))}>Add Wallet</button>
          </div>
        </section>

        <section className="card">
          <h3>Wallet Detail</h3>
          <table><thead><tr><th>Name</th><th>Currency</th><th className="right">Balance</th><th>Action</th></tr></thead>
            <tbody>
              {wallets.map((w) => (
                <tr key={w.id}>
                  <td>{w.name}</td>
                  <td>{w.currency}</td>
                  <td className="right">{w.balance}</td>
                  <td><button onClick={() => onRenameWallet(w.id, w.name).catch((e) => alert(e.message))}>Edit Name</button></td>
                </tr>
              ))}
            </tbody>
          </table>
        </section>

        <section className="card">
          <h3>Transfer Antar Wallet</h3>
          <div className="row">
            <select value={transfer.from_wallet_id} onChange={(e) => setTransfer((p) => ({ ...p, from_wallet_id: e.target.value }))}>
              <option value="">From wallet</option>
              {wallets.map((w) => <option key={w.id} value={w.id}>{w.name}</option>)}
            </select>
            <select value={transfer.to_wallet_id} onChange={(e) => setTransfer((p) => ({ ...p, to_wallet_id: e.target.value }))}>
              <option value="">To wallet</option>
              {wallets.map((w) => <option key={w.id} value={w.id}>{w.name}</option>)}
            </select>
            <input type="number" min="1" placeholder="Amount" value={transfer.amount} onChange={(e) => setTransfer((p) => ({ ...p, amount: e.target.value }))} />
            <input type="date" value={transfer.date} onChange={(e) => setTransfer((p) => ({ ...p, date: e.target.value }))} />
            <input placeholder="Note" value={transfer.note} onChange={(e) => setTransfer((p) => ({ ...p, note: e.target.value }))} />
            <button onClick={() => onTransfer().catch((e) => alert(e.message))}>Transfer</button>
          </div>
        </section>

        <section className="card">
          <h3>Add Transaction</h3>
          <div className="row">
            <select value={trxForm.wallet_id} onChange={(e) => setTrxForm((p) => ({ ...p, wallet_id: e.target.value }))}>
              {wallets.map((w) => <option key={w.id} value={w.id}>{w.name}</option>)}
            </select>
            <select value={trxForm.category_id} onChange={(e) => setTrxForm((p) => ({ ...p, category_id: e.target.value }))}>
              {categories.map((c) => <option key={c.id} value={c.id}>{`${c.name} (${c.type})`}</option>)}
            </select>
            <input id="quick-amount" type="number" min="1" placeholder="Amount" value={trxForm.amount} onChange={(e) => setTrxForm((p) => ({ ...p, amount: e.target.value }))} />
            <input type="date" value={trxForm.date} onChange={(e) => setTrxForm((p) => ({ ...p, date: e.target.value }))} />
            <input placeholder="Note" value={trxForm.note} onChange={(e) => setTrxForm((p) => ({ ...p, note: e.target.value }))} />
            <button onClick={() => onAddTransaction().catch((e) => alert(e.message))}>Add</button>
          </div>
        </section>

        <section className="card">
          <h3>Filter Transaction by Month/Year</h3>
          <div className="row">
            <select value={month} onChange={(e) => setMonth(e.target.value)}>
              <option value="">All months</option>
              {Array.from({ length: 12 }).map((_, i) => <option key={i + 1} value={i + 1}>{i + 1}</option>)}
            </select>
            <input type="number" placeholder="Year" value={year} onChange={(e) => setYear(e.target.value)} />
          </div>
          <p>Income: Rp{Math.round(summary.income)} | Expense: Rp{Math.round(summary.expense)}</p>
          <table><thead><tr><th>Date</th><th>Wallet</th><th>Category</th><th className="right">Amount</th><th>Action</th></tr></thead>
            <tbody>
              {filteredTransactions.map((t) => (
                <tr key={t.id}>
                  <td>{t.date}</td>
                  <td>{t.wallet?.name || "-"}</td>
                  <td>{t.category?.name || "-"}</td>
                  <td className="right">{t.amount}</td>
                  <td><button className="danger" onClick={() => onDeleteTransaction(t.id).catch((e) => alert(e.message))}>Delete</button></td>
                </tr>
              ))}
            </tbody>
          </table>
        </section>
      </main>
    </>
  );
}
