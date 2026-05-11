<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PintarMenabung - Smart Finance</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        [x-cloak] { display: none !important; }
        .glass { background: rgba(255, 255, 255, 0.7); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.2); }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 font-sans" x-data="financeApp()" x-init="init()">

    <!-- Auth Section -->
    <template x-if="!isLoggedIn">
        <div class="min-h-screen flex items-center justify-center p-4 bg-gradient-to-br from-sky-500 to-indigo-600">
            <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl p-8">
                <h1 class="text-3xl font-black text-center text-sky-600 mb-2">PintarMenabung</h1>
                <p class="text-slate-400 text-center mb-8 text-sm">Manage your wealth smarter, not harder.</p>
                
                <div class="space-y-4">
                    <template x-if="authView === 'login'">
                        <div class="space-y-4">
                            <input type="email" x-model="auth.email" placeholder="Email Address" class="w-full px-5 py-3 rounded-xl border border-slate-100 bg-slate-50 outline-none focus:ring-2 focus:ring-sky-500">
                            <input type="password" x-model="auth.password" placeholder="Password" class="w-full px-5 py-3 rounded-xl border border-slate-100 bg-slate-50 outline-none focus:ring-2 focus:ring-sky-500">
                            <button @click="login()" class="w-full bg-sky-500 text-white font-bold py-3 rounded-xl shadow-lg hover:bg-sky-600 transition">Log In</button>
                            <p class="text-center text-xs text-slate-400">Don't have an account? <a href="#" @click="authView = 'register'" class="text-sky-500 font-bold">Sign Up</a></p>
                        </div>
                    </template>
                    
                    <template x-if="authView === 'register'">
                        <div class="space-y-4">
                            <input type="text" x-model="auth.name" placeholder="Full Name" class="w-full px-5 py-3 rounded-xl border border-slate-100 bg-slate-50 outline-none focus:ring-2 focus:ring-sky-500">
                            <input type="email" x-model="auth.email" placeholder="Email Address" class="w-full px-5 py-3 rounded-xl border border-slate-100 bg-slate-50 outline-none focus:ring-2 focus:ring-sky-500">
                            <input type="password" x-model="auth.password" placeholder="Password" class="w-full px-5 py-3 rounded-xl border border-slate-100 bg-slate-50 outline-none focus:ring-2 focus:ring-sky-500">
                            <button @click="register()" class="w-full bg-indigo-500 text-white font-bold py-3 rounded-xl shadow-lg hover:bg-indigo-600 transition">Create Account</button>
                            <p class="text-center text-xs text-slate-400">Already have an account? <a href="#" @click="authView = 'login'" class="text-sky-500 font-bold">Log In</a></p>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </template>

    <!-- App Section -->
    <template x-if="isLoggedIn">
        <div class="flex h-screen overflow-hidden">
            <!-- Sidebar -->
            <aside class="w-64 bg-white border-r border-slate-100 flex flex-col p-6">
                <div class="text-2xl font-black text-sky-500 mb-10">PINTAR<span class="text-slate-800">SAVING</span></div>
                <nav class="flex-1 space-y-2">
                    <button @click="currentTab = 'overview'" :class="currentTab === 'overview' ? 'bg-sky-50 text-sky-600' : 'text-slate-400 hover:bg-slate-50'" class="w-full flex items-center gap-3 px-4 py-3 rounded-xl font-bold transition">
                        <span>📊</span> Overview
                    </button>
                    <button @click="currentTab = 'wallets'" :class="currentTab === 'wallets' ? 'bg-sky-50 text-sky-600' : 'text-slate-400 hover:bg-slate-50'" class="w-full flex items-center gap-3 px-4 py-3 rounded-xl font-bold transition">
                        <span>💳</span> Wallets
                    </button>
                    <button @click="currentTab = 'reports'" :class="currentTab === 'reports' ? 'bg-sky-50 text-sky-600' : 'text-slate-400 hover:bg-slate-50'" class="w-full flex items-center gap-3 px-4 py-3 rounded-xl font-bold transition">
                        <span>📈</span> Reports
                    </button>
                </nav>
                <div class="pt-6 border-t border-slate-100">
                    <button @click="logout()" class="w-full flex items-center gap-3 px-4 py-3 text-red-500 font-bold hover:bg-red-50 rounded-xl transition">
                        <span>🚪</span> Logout
                    </button>
                </div>
            </aside>

            <!-- Main Content -->
            <main class="flex-1 overflow-y-auto bg-slate-50 p-8">
                <!-- Header -->
                <div class="flex justify-between items-center mb-8">
                    <div>
                        <h2 class="text-2xl font-black text-slate-800" x-text="'Welcome, ' + user.name + '!'"></h2>
                        <p class="text-slate-400 text-sm">Here's what's happening with your money.</p>
                    </div>
                    <div class="flex gap-3">
                        <button @click="openModal('transaction')" class="bg-sky-500 text-white font-bold px-6 py-3 rounded-xl shadow-lg hover:bg-sky-600 transition">+ New Transaction</button>
                    </div>
                </div>

                <!-- Tabs Content -->
                <div x-show="currentTab === 'overview'" class="space-y-8">
                    <!-- Cards Grid -->
                    <div class="grid grid-cols-3 gap-6">
                        <div class="bg-gradient-to-br from-sky-500 to-indigo-600 p-6 rounded-[2rem] text-white shadow-xl">
                            <p class="text-sky-100 text-xs font-bold uppercase tracking-wider mb-1">Total Balance</p>
                            <h3 class="text-3xl font-black" x-text="formatCurrency(totalBalance)"></h3>
                            <div class="mt-4 text-xs bg-white/20 w-fit px-3 py-1 rounded-full">+12% from last month</div>
                        </div>
                        <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-slate-100">
                            <p class="text-slate-400 text-xs font-bold uppercase tracking-wider mb-1">Monthly Income</p>
                            <h3 class="text-3xl font-black text-green-500" x-text="formatCurrency(monthlyIncome)"></h3>
                        </div>
                        <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-slate-100">
                            <p class="text-slate-400 text-xs font-bold uppercase tracking-wider mb-1">Monthly Expense</p>
                            <h3 class="text-3xl font-black text-red-500" x-text="formatCurrency(monthlyExpense)"></h3>
                        </div>
                    </div>

                    <!-- Wallets & Transactions -->
                    <div class="grid grid-cols-3 gap-8">
                        <div class="col-span-1 space-y-6">
                            <div class="flex justify-between items-center">
                                <h4 class="font-black text-slate-800">My Wallets</h4>
                                <button @click="openModal('wallet')" class="text-sky-500 text-sm font-bold">+ Add</button>
                            </div>
                            <div class="space-y-4">
                                <template x-for="wallet in wallets" :key="wallet.id">
                                    <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm flex justify-between items-center">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 bg-slate-50 rounded-full flex items-center justify-center">💳</div>
                                            <div>
                                                <p class="font-bold text-sm text-slate-800" x-text="wallet.name"></p>
                                                <p class="text-[10px] text-slate-400" x-text="wallet.currency"></p>
                                            </div>
                                        </div>
                                        <p class="font-black text-sm" x-text="formatCurrency(wallet.balance)"></p>
                                    </div>
                                </template>
                            </div>
                        </div>
                        <div class="col-span-2 space-y-6">
                            <h4 class="font-black text-slate-800">Recent Transactions</h4>
                            <div class="bg-white rounded-[2rem] shadow-sm border border-slate-100 overflow-hidden">
                                <table class="w-full text-left">
                                    <thead class="bg-slate-50 text-[10px] uppercase font-black text-slate-400">
                                        <tr>
                                            <th class="px-6 py-4">Transaction</th>
                                            <th class="px-6 py-4">Category</th>
                                            <th class="px-6 py-4 text-right">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-50">
                                        <template x-for="tx in transactions" :key="tx.id">
                                            <tr class="hover:bg-slate-50 transition cursor-pointer">
                                                <td class="px-6 py-4">
                                                    <p class="font-bold text-sm text-slate-800" x-text="tx.note || 'Untitled'"></p>
                                                    <p class="text-[10px] text-slate-400" x-text="tx.date"></p>
                                                </td>
                                                <td class="px-6 py-4">
                                                    <span class="px-3 py-1 rounded-full text-[10px] font-bold" :class="tx.category.type === 'income' ? 'bg-green-100 text-green-600' : 'bg-red-100 text-red-600'" x-text="tx.category.name"></span>
                                                </td>
                                                <td class="px-6 py-4 text-right font-black" :class="tx.category.type === 'income' ? 'text-green-500' : 'text-red-500'" x-text="(tx.category.type === 'income' ? '+' : '-') + formatCurrency(tx.amount)"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>

        <!-- Modal Wallet -->
        <div x-show="modals.wallet" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
            <div @click.away="modals.wallet = false" class="bg-white w-full max-w-md rounded-3xl p-8 shadow-2xl">
                <h3 class="text-xl font-black mb-6">Create New Wallet</h3>
                <div class="space-y-4">
                    <input type="text" x-model="formWallet.name" placeholder="Wallet Name (e.g. Savings)" class="w-full px-5 py-3 rounded-xl border border-slate-100 bg-slate-50 outline-none focus:ring-2 focus:ring-sky-500">
                    <select x-model="formWallet.currency" class="w-full px-5 py-3 rounded-xl border border-slate-100 bg-slate-50 outline-none focus:ring-2 focus:ring-sky-500">
                        <option value="IDR">Indonesian Rupiah (IDR)</option>
                        <option value="USD">US Dollar (USD)</option>
                    </select>
                    <div class="flex gap-3 pt-4">
                        <button @click="saveWallet()" class="flex-1 bg-sky-500 text-white font-bold py-3 rounded-xl hover:bg-sky-600">Save Wallet</button>
                        <button @click="modals.wallet = false" class="flex-1 bg-slate-100 text-slate-500 font-bold py-3 rounded-xl hover:bg-slate-200">Cancel</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Transaction -->
        <div x-show="modals.transaction" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
            <div @click.away="modals.transaction = false" class="bg-white w-full max-w-md rounded-3xl p-8 shadow-2xl">
                <h3 class="text-xl font-black mb-6">Record Transaction</h3>
                <div class="space-y-4">
                    <select x-model="formTx.wallet_id" class="w-full px-5 py-3 rounded-xl border border-slate-100 bg-slate-50 outline-none focus:ring-2 focus:ring-sky-500">
                        <option value="">Select Wallet</option>
                        <template x-for="w in wallets" :key="w.id">
                            <option :value="w.id" x-text="w.name"></option>
                        </template>
                    </select>
                    <select x-model="formTx.category_id" class="w-full px-5 py-3 rounded-xl border border-slate-100 bg-slate-50 outline-none focus:ring-2 focus:ring-sky-500">
                        <option value="">Select Category</option>
                        <template x-for="c in categories" :key="c.id">
                            <option :value="c.id" x-text="c.name + ' (' + c.type + ')'"></option>
                        </template>
                    </select>
                    <input type="number" x-model="formTx.amount" placeholder="Amount" class="w-full px-5 py-3 rounded-xl border border-slate-100 bg-slate-50 outline-none focus:ring-2 focus:ring-sky-500">
                    <input type="date" x-model="formTx.date" class="w-full px-5 py-3 rounded-xl border border-slate-100 bg-slate-50 outline-none focus:ring-2 focus:ring-sky-500">
                    <input type="text" x-model="formTx.note" placeholder="Short note..." class="w-full px-5 py-3 rounded-xl border border-slate-100 bg-slate-50 outline-none focus:ring-2 focus:ring-sky-500">
                    
                    <div class="flex gap-3 pt-4">
                        <button @click="saveTransaction()" class="flex-1 bg-sky-500 text-white font-bold py-3 rounded-xl hover:bg-sky-600">Add Data</button>
                        <button @click="modals.transaction = false" class="flex-1 bg-slate-100 text-slate-500 font-bold py-3 rounded-xl hover:bg-slate-200">Cancel</button>
                    </div>
                </div>
            </div>
        </div>
    </template>

    <script>
        function financeApp() {
            return {
                isLoggedIn: false,
                authView: 'login',
                currentTab: 'overview',
                token: localStorage.getItem('api_token'),
                user: JSON.parse(localStorage.getItem('user')) || {},
                auth: { name: '', email: '', password: '' },
                
                wallets: [],
                transactions: [],
                categories: [],
                totalBalance: 0,
                monthlyIncome: 0,
                monthlyExpense: 0,
                
                modals: { wallet: false, transaction: false },
                formWallet: { name: '', currency: 'IDR' },
                formTx: { wallet_id: '', category_id: '', amount: '', date: new Date().toISOString().split('T')[0], note: '' },

                async init() {
                    if (this.token) {
                        this.isLoggedIn = true;
                        await this.loadData();
                    }
                },

                async login() {
                    try {
                        const res = await fetch('/api/auth/login', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(this.auth)
                        });
                        const data = await res.json();
                        if (data.token) {
                            this.token = data.token;
                            this.user = data.user;
                            localStorage.setItem('api_token', this.token);
                            localStorage.setItem('user', JSON.stringify(this.user));
                            this.isLoggedIn = true;
                            this.loadData();
                        } else {
                            alert(data.message || 'Login failed');
                        }
                    } catch (e) { alert('API Error'); }
                },

                async register() {
                    try {
                        const res = await fetch('/api/auth/register', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(this.auth)
                        });
                        const data = await res.json();
                        if (data.token) {
                            this.token = data.token;
                            this.user = data.user;
                            localStorage.setItem('api_token', this.token);
                            localStorage.setItem('user', JSON.stringify(this.user));
                            this.isLoggedIn = true;
                            this.loadData();
                        }
                    } catch (e) { alert('Registration failed'); }
                },

                logout() {
                    localStorage.clear();
                    this.isLoggedIn = false;
                    window.location.reload();
                },

                async loadData() {
                    const headers = { 'Authorization': `Bearer ${this.token}`, 'Accept': 'application/json' };
                    
                    // Fetch Wallets
                    const wRes = await fetch('/api/wallets', { headers });
                    this.wallets = await wRes.json();
                    
                    // Fetch Transactions
                    const tRes = await fetch('/api/transactions', { headers });
                    this.transactions = await tRes.json();

                    // Fetch Categories
                    const cRes = await fetch('/api/categories', { headers });
                    this.categories = await cRes.json();

                    this.calculateTotals();
                },

                calculateTotals() {
                    this.totalBalance = this.wallets.reduce((acc, w) => acc + parseFloat(w.balance), 0);
                    this.monthlyIncome = this.transactions
                        .filter(t => t.category.type === 'income')
                        .reduce((acc, t) => acc + parseFloat(t.amount), 0);
                    this.monthlyExpense = this.transactions
                        .filter(t => t.category.type === 'expense')
                        .reduce((acc, t) => acc + parseFloat(t.amount), 0);
                },

                formatCurrency(val) {
                    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(val);
                },

                openModal(type) {
                    this.modals[type] = true;
                },

                async saveWallet() {
                    const res = await fetch('/api/wallets', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Authorization': `Bearer ${this.token}`, 'Accept': 'application/json' },
                        body: JSON.stringify(this.formWallet)
                    });
                    if(res.ok) {
                        this.modals.wallet = false;
                        this.loadData();
                        this.formWallet = { name: '', currency: 'IDR' };
                    }
                },

                async saveTransaction() {
                    const res = await fetch('/api/transactions', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Authorization': `Bearer ${this.token}`, 'Accept': 'application/json' },
                        body: JSON.stringify(this.formTx)
                    });
                    if(res.ok) {
                        this.modals.transaction = false;
                        this.loadData();
                        this.formTx = { wallet_id: '', category_id: '', amount: '', date: new Date().toISOString().split('T')[0], note: '' };
                    }
                }
            }
        }
    </script>
</body>
</html>
