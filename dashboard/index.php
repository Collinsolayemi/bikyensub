<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bikyensub — VTU, Bills, Verifications &amp; CAC</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        :root {
            --yp-bg: #121212;
            --yp-surface: #18181b;
            --yp-border: #1e293b;
            --yp-primary: #ff3256;
            --yp-crimson: #f01747;
            --yp-text: #ffffff;
            --yp-muted: #94a3b8;
        }
        body {
            margin: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--yp-bg);
            color: var(--yp-text);
            min-height: 100vh;
        }
        .hidden { display: none !important; }
        .pill-btn {
            background: #fff; color: #111; border: none; border-radius: 26px;
            padding: 10px 20px; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-block;
        }
        .pill-btn-red {
            background: var(--yp-crimson); color: #fff; border: none; border-radius: 26px;
            padding: 11px 22px; font-size: 14px; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-block;
        }

        /* YangaPlug Landing Page */
        .lp-nav {
            display: flex; justify-content: space-between; align-items: center;
            padding: 18px 32px; background: #ffffff; color: #111111;
            position: sticky; top: 0; z-index: 20; border-bottom: 1px solid #e5e7eb;
        }
        .lp-brand { font-size: 20px; font-weight: 700; display: flex; align-items: center; gap: 8px; color: #111; }
        .lp-links { display: flex; gap: 20px; align-items: center; font-size: 14px; font-weight: 500; }
        .lp-links a { color: #374151; text-decoration: none; }
        .lp-hero {
            display: grid; grid-template-columns: 1.1fr 0.9fr; min-height: 480px;
            background: #ffffff; color: #111111;
        }
        .lp-hero-left { padding: 64px 48px; display: flex; flex-direction: column; justify-content: center; }
        .lp-hero-left h1 { font-size: 44px; line-height: 1.15; margin: 0 0 16px; font-weight: 600; color: #111; }
        .lp-hero-left p { font-size: 16px; color: #475569; margin: 0 0 28px; max-width: 500px; line-height: 1.6; }
        .lp-hero-right {
            background: var(--yp-crimson); color: #fff; padding: 48px;
            display: flex; align-items: center; justify-content: center;
        }
        .lp-phone-card {
            background: #121212; border-radius: 24px; padding: 24px; width: 100%; max-width: 320px;
            border: 1px solid #27272a; box-shadow: 0 24px 60px rgba(0,0,0,0.35);
        }
        .lp-section { padding: 64px 32px; max-width: 1140px; margin: 0 auto; }
        .lp-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 18px; }
        .lp-card {
            background: var(--yp-surface); border: 1px solid var(--yp-border); border-radius: 14px; padding: 22px;
        }
        .lp-card h4 { margin: 0 0 8px; font-size: 16px; color: #fff; }
        .lp-card p { margin: 0; font-size: 13px; color: var(--yp-muted); line-height: 1.5; }

        /* Auth Layout */
        .auth-container { max-width: 430px; margin: 0 auto; padding: 64px 20px; }
        .auth-container h3 { font-size: 24px; font-weight: 600; margin: 0 0 6px; }
        .auth-container p.sub { font-size: 15px; color: var(--yp-muted); margin: 0 0 28px; }
        .field { margin-bottom: 16px; }
        .field label { display: block; font-size: 14px; color: var(--yp-text); margin-bottom: 7px; }
        .field input, .field select {
            width: 100%; height: 40px; padding: 6px 12px;
            background: transparent; color: var(--yp-text);
            border: 1px solid var(--yp-border); border-radius: 6px; font-size: 14px;
        }
        .field input:focus, .field select:focus { outline: none; border-color: var(--yp-primary); }
        .field select option { background: #18181b; color: #fff; }
        .btn-yp {
            width: 100%; height: 42px; border: none; border-radius: 6px;
            background: var(--yp-primary); color: #fff; font-size: 14px; font-weight: 500; cursor: pointer; margin-top: 8px;
        }
        .btn-yp:hover { background: var(--yp-crimson); }
        .auth-footer { text-align: center; margin-top: 22px; font-size: 14px; color: var(--yp-muted); }
        .auth-footer a { color: var(--yp-primary); text-decoration: none; font-weight: 500; cursor: pointer; }
        .msg { padding: 10px 12px; border-radius: 6px; font-size: 13px; margin-bottom: 16px; }
        .msg.err { background: rgba(255,50,86,0.15); color: #fda4af; border: 1px solid rgba(255,50,86,0.3); }
        .msg.ok { background: rgba(34,197,94,0.15); color: #86efac; border: 1px solid rgba(34,197,94,0.3); }

        /* Dashboard Shell */
        .dash-shell { display: grid; grid-template-columns: 245px 1fr; min-height: 100vh; }
        .sidebar { background: #0d0d0f; border-right: 1px solid var(--yp-border); padding: 20px 14px; display: flex; flex-direction: column; }
        .brand { font-size: 20px; font-weight: 700; color: #fff; margin-bottom: 22px; display: flex; align-items: center; gap: 10px; padding: 0 6px; }
        .brand-dot { width: 10px; height: 10px; border-radius: 50%; background: var(--yp-primary); }
        .nav-sec { font-size: 11px; text-transform: uppercase; letter-spacing: 0.08em; color: var(--yp-muted); margin: 14px 12px 6px; }
        .nav-btn {
            background: none; border: none; color: var(--yp-muted); text-align: left;
            padding: 9px 12px; border-radius: 8px; font-size: 13.5px; cursor: pointer; margin-bottom: 3px; width: 100%;
        }
        .nav-btn.active, .nav-btn:hover { background: rgba(255,50,86,0.14); color: #fff; }
        .nav-btn.active { border-left: 3px solid var(--yp-primary); }
        .main { padding: 26px 30px; max-width: 1140px; }
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 22px; flex-wrap: wrap; gap: 12px; }
        .wallet-card {
            background: linear-gradient(135deg, var(--yp-crimson), #9f1239);
            border-radius: 16px; padding: 24px; margin-bottom: 22px;
            display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;
        }
        .grid-actions { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 14px; margin-bottom: 22px; }
        .action-card {
            background: var(--yp-surface); border: 1px solid var(--yp-border); border-radius: 12px;
            padding: 18px; cursor: pointer; transition: border-color 0.15s; text-decoration: none; color: inherit; display: block;
        }
        .action-card:hover { border-color: var(--yp-primary); }
        .action-card strong { display: block; font-size: 15px; margin-bottom: 4px; color: #fff; }
        .action-card span { font-size: 12px; color: var(--yp-muted); }
        .panel { background: var(--yp-surface); border: 1px solid var(--yp-border); border-radius: 12px; padding: 24px; max-width: 720px; }
        .table-wrap { overflow-x: auto; background: var(--yp-surface); border: 1px solid var(--yp-border); border-radius: 12px; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; min-width: 560px; }
        th, td { padding: 12px 16px; border-bottom: 1px solid var(--yp-border); text-align: left; }
        th { color: var(--yp-muted); font-weight: 500; }
        @media (max-width: 820px) {
            .lp-hero, .dash-shell { grid-template-columns: 1fr; }
            .lp-links { display: none; }
            .lp-hero-left { padding: 36px 20px; }
            .lp-hero-left h1 { font-size: 32px; }
            .main { padding: 16px; }
        }
    </style>
</head>
<body>

<!-- AUTH VIEW (Opens directly, YangaPlug style) -->
<div id="auth-view" class="auth-container">
    <div style="margin-bottom:20px;"><a href="https://bikyensub.com.ng/" style="color:var(--yp-muted);font-size:13px;text-decoration:none;">&larr; Back to Bikyensub Home</a></div>
    <div id="login-box">
        <h3>Welcome Back</h3>
        <p class="sub">Sign in to your Bikyensub account</p>
        <div id="auth-msg" class="msg hidden"></div>
        <form onsubmit="handleLogin(event)">
            <div class="field"><label>Email Address</label><input type="email" id="login-email" name="email" autocomplete="email" required placeholder="name@example.com"></div>
            <div class="field"><label>Password</label><input type="password" id="login-pass" name="password" autocomplete="current-password" required placeholder="••••••••"></div>
            <button type="submit" class="btn-yp">Continue</button>
        </form>
        <div class="auth-footer">Not registered? <a onclick="toggleAuth(false)">Create an account</a></div>
    </div>

    <div id="register-box" class="hidden">
        <h3>Create New Account</h3>
        <p class="sub">Get started with Bikyensub in minutes</p>
        <div id="reg-msg" class="msg hidden"></div>
        <form onsubmit="handleRegister(event)">
            <div class="field"><label>Full Name</label><input type="text" id="reg-name" required></div>
            <div class="field"><label>Email Address</label><input type="email" id="reg-email" required></div>
            <div class="field"><label>Phone Number</label><input type="text" id="reg-phone" required></div>
            <div class="field"><label>Password</label><input type="password" id="reg-pass" required></div>
            <button type="submit" class="btn-yp">Continue</button>
        </form>
        <div class="auth-footer">Already have an account? <a onclick="toggleAuth(true)">Sign in</a></div>
    </div>
</div>

<!-- DASHBOARD VIEW -->
<div id="dash-view" class="dash-shell hidden">
    <aside class="sidebar">
        <div class="brand"><span class="brand-dot"></span> Bikyensub</div>
        <div class="nav-sec">User Services</div>
        <button class="nav-btn active" onclick="showPanel('overview', this)">Dashboard</button>
        <button class="nav-btn" onclick="showPanel('data', this)">Buy Data</button>
        <button class="nav-btn" onclick="showPanel('airtime', this)">Buy Airtime</button>
        <button class="nav-btn" onclick="showPanel('cable', this)">Cable TV</button>
        <button class="nav-btn" onclick="showPanel('electricity', this)">Electricity</button>
        <button class="nav-btn" onclick="showPanel('verify', this)">NIN &amp; BVN Verify</button>
        <button class="nav-btn" onclick="showPanel('cac', this)">CAC Registration</button>
        <button class="nav-btn" onclick="showPanel('transactions', this)">Transactions</button>

        <div class="nav-sec">Admin &amp; Settings</div>
        <button class="nav-btn" onclick="showPanel('admin-users', this)">Manage Users</button>
        <button class="nav-btn" onclick="showPanel('admin-wallets', this)">Wallets &amp; Monnify</button>
        <button class="nav-btn" onclick="showPanel('admin-plans', this)">Plans &amp; Providers</button>
        <button class="nav-btn" onclick="showPanel('admin-settings', this)">Verification &amp; CAC Settings</button>
        <button class="nav-btn" onclick="showPanel('admin-push', this)">Push Notifications</button>
        <button class="nav-btn" style="margin-top:auto;color:#fda4af;" onclick="logout()">Logout</button>
    </aside>

    <main class="main">
        <div class="topbar">
            <div>
                <h2 style="margin:0;font-size:20px;">Hello, <span id="u-name">User</span></h2>
                <div style="font-size:13px;color:var(--yp-muted);" id="u-email"></div>
            </div>
            <button class="pill-btn" onclick="refreshBalance()">Refresh Balance</button>
        </div>

        <div class="wallet-card">
            <div>
                <div style="font-size:13px;opacity:0.9;">Available Wallet Balance</div>
                <div style="font-size:32px;font-weight:700;margin-top:4px;">&#8358;<span id="w-bal">0.00</span></div>
            </div>
            <div>
                <button class="pill-btn" onclick="fundWallet()">+ Fund Wallet (Monnify)</button>
                <div id="monnify-info" style="font-size:12px;margin-top:8px;"></div>
            </div>
        </div>

        <div id="dash-msg" class="msg hidden"></div>

        <section id="panel-overview">
            <div class="grid-actions">
                <div class="action-card" onclick="showPanel('data')"><strong>Data Bundles</strong><span>SME, CG &amp; Direct</span></div>
                <div class="action-card" onclick="showPanel('airtime')"><strong>Airtime</strong><span>Instant Top-Up</span></div>
                <div class="action-card" onclick="showPanel('cable')"><strong>Cable TV</strong><span>DStv, GOtv, Startimes</span></div>
                <div class="action-card" onclick="showPanel('electricity')"><strong>Electricity</strong><span>Prepaid &amp; Postpaid</span></div>
                <div class="action-card" onclick="showPanel('verify')"><strong>NIN &amp; BVN Verify</strong><span>Slips &amp; History</span></div>
                <div class="action-card" onclick="showPanel('cac')"><strong>CAC Registration</strong><span>Business &amp; Company</span></div>
            </div>
        </section>

        <section id="panel-data" class="panel hidden">
            <h3 style="margin-top:0;">Buy Data</h3>
            <div class="field"><label>Network</label><select id="d-net" onchange="loadPlans()"><option value="mtn">MTN</option><option value="airtel">Airtel</option><option value="glo">Glo</option><option value="9mobile">9mobile</option></select></div>
            <div class="field"><label>Plan</label><select id="d-plan"></select></div>
            <div class="field"><label>Phone</label><input type="text" id="d-phone" placeholder="08012345678"></div>
            <div class="field"><label>PIN</label><input type="password" id="d-pin" maxlength="4"></div>
            <button class="btn-yp" onclick="buyData()">Buy Data</button>
        </section>

        <section id="panel-airtime" class="panel hidden">
            <h3 style="margin-top:0;">Buy Airtime</h3>
            <div class="field"><label>Network</label><select id="a-net"><option value="mtn">MTN</option><option value="airtel">Airtel</option><option value="glo">Glo</option><option value="9mobile">9mobile</option></select></div>
            <div class="field"><label>Phone</label><input type="text" id="a-phone"></div>
            <div class="field"><label>Amount (₦)</label><input type="number" id="a-amt" value="100"></div>
            <div class="field"><label>PIN</label><input type="password" id="a-pin" maxlength="4"></div>
            <button class="btn-yp" onclick="buyAirtime()">Buy Airtime</button>
        </section>

        <section id="panel-cable" class="panel hidden">
            <h3 style="margin-top:0;">Cable TV</h3>
            <div class="field"><label>Provider</label><select id="c-svc" onchange="loadTv()"><option value="dstv">DStv</option><option value="gotv">GOtv</option><option value="startimes">Startimes</option></select></div>
            <div class="field"><label>Plan</label><select id="c-plan"></select></div>
            <div class="field"><label>Smartcard</label><input type="text" id="c-card"></div>
            <div class="field"><label>Phone</label><input type="text" id="c-phone"></div>
            <div class="field"><label>PIN</label><input type="password" id="c-pin" maxlength="4"></div>
            <button class="btn-yp" onclick="buyTv()">Pay Cable TV</button>
        </section>

        <section id="panel-electricity" class="panel hidden">
            <h3 style="margin-top:0;">Electricity</h3>
            <div class="field"><label>Disco</label><select id="e-disco"><option value="ikeja-electric">Ikeja Electric</option><option value="eko-electric">Eko Electric</option><option value="kano-electric">Kano Electric</option></select></div>
            <div class="field"><label>Type</label><select id="e-type"><option value="prepaid">Prepaid</option><option value="postpaid">Postpaid</option></select></div>
            <div class="field"><label>Meter Number</label><input type="text" id="e-meter"></div>
            <div class="field"><label>Amount (₦)</label><input type="number" id="e-amt" value="1000"></div>
            <div class="field"><label>Phone</label><input type="text" id="e-phone"></div>
            <div class="field"><label>PIN</label><input type="password" id="e-pin" maxlength="4"></div>
            <button class="btn-yp" onclick="buyElec()">Pay Electricity</button>
        </section>

        <section id="panel-verify" class="panel hidden">
            <h3 style="margin-top:0;">NIN &amp; BVN Verification</h3>
            <div class="field"><label>Verification Type</label>
                <select id="v-type">
                    <option value="verify_nin|basic">NIN Search (Basic)</option>
                    <option value="verify_nin|regular">NIN Search (Regular)</option>
                    <option value="verify_nin|improved">NIN Search (Improved)</option>
                    <option value="verify_nin|premium">NIN Search (Premium)</option>
                    <option value="verify_bvn|basic">BVN Verification (Basic)</option>
                    <option value="verify_bvn|advanced">BVN Verification (Advanced)</option>
                </select>
            </div>
            <div class="field"><label>NIN / BVN Number</label><input type="text" id="v-num" placeholder="Enter 11-digit NIN or BVN"></div>
            <button class="btn-yp" onclick="runVerify()">Verify &amp; Generate Slip</button>
            <pre id="v-result" style="margin-top:14px;background:#0d0d0f;padding:12px;border-radius:8px;font-size:12px;overflow:auto;"></pre>
        </section>

        <section id="panel-cac" class="panel hidden" style="max-width:900px;">
            <h3 style="margin-top:0;">CAC Business &amp; Company Registration</h3>
            <p style="color:var(--yp-muted);font-size:14px;margin:0 0 16px;">Submit new CAC filings or check the status of your registrations.</p>
            <div class="grid-actions">
                <a href="../easyfinder/dashboard/submit-cac-business.php" target="_blank" class="action-card"><strong>Register Business Name</strong><span>Submit Business CAC</span></a>
                <a href="../easyfinder/dashboard/submit-cac-company.php" target="_blank" class="action-card"><strong>Register Company (LTD)</strong><span>Submit Company CAC</span></a>
                <a href="../easyfinder/dashboard/cac-status.php" target="_blank" class="action-card"><strong>CAC Status &amp; Docs</strong><span>Track filings &amp; download</span></a>
            </div>
        </section>

        <section id="panel-transactions" class="hidden">
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Ref</th><th>Service</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
                    <tbody id="tx-rows"><tr><td colspan="5">Loading...</td></tr></tbody>
                </table>
            </div>
        </section>

        <section id="panel-admin-users" class="panel hidden" style="max-width:900px;">
            <h3 style="margin-top:0;">Admin: Manage Users</h3>
            <div class="grid-actions">
                <a href="../easyfinder/dashboard/manage-user.php" target="_blank" class="action-card"><strong>All Users</strong><span>View &amp; edit accounts</span></a>
                <a href="../easyfinder/dashboard/admin-referrals.php" target="_blank" class="action-card"><strong>Referrals</strong><span>Manage referral rewards</span></a>
                <a href="../easyfinder/dashboard/admin-leaderboard.php" target="_blank" class="action-card"><strong>Leaderboard</strong><span>Top users</span></a>
            </div>
        </section>

        <section id="panel-admin-wallets" class="panel hidden" style="max-width:900px;">
            <h3 style="margin-top:0;">Admin: Wallets &amp; Monnify</h3>
            <div class="grid-actions">
                <a href="../easyfinder/dashboard/admin-wallets.php" target="_blank" class="action-card"><strong>Admin Wallets</strong><span>Manual credit &amp; debit</span></a>
                <a href="../easyfinder/dashboard/admin-fulfilment.php" target="_blank" class="action-card"><strong>Fulfilment Queue</strong><span>Pending &amp; failed orders</span></a>
            </div>
        </section>

        <section id="panel-admin-plans" class="panel hidden" style="max-width:900px;">
            <h3 style="margin-top:0;">Admin: Data Plans &amp; Providers</h3>
            <div class="grid-actions">
                <a href="../easyfinder/dashboard/add-plan.php" target="_blank" class="action-card"><strong>Add / Edit Plans</strong><span>SME, CG &amp; Direct pricing</span></a>
                <a href="../easyfinder/dashboard/add-sub-url.php" target="_blank" class="action-card"><strong>API Providers</strong><span>Bardetech / VTPass routing</span></a>
            </div>
        </section>

        <section id="panel-admin-settings" class="panel hidden" style="max-width:900px;">
            <h3 style="margin-top:0;">Admin: Verification, CAC &amp; System Settings</h3>
            <div class="grid-actions">
                <a href="../easyfinder/dashboard/verification-settings.php" target="_blank" class="action-card"><strong>Verification Pricing</strong><span>NIN &amp; BVN prices</span></a>
                <a href="../easyfinder/dashboard/cac-settings.php" target="_blank" class="action-card"><strong>CAC Settings</strong><span>CAC pricing &amp; rules</span></a>
                <a href="../easyfinder/dashboard/manage-business-cac.php" target="_blank" class="action-card"><strong>Manage Business CAC</strong><span>Approve/update filings</span></a>
                <a href="../easyfinder/dashboard/manage-company-cac.php" target="_blank" class="action-card"><strong>Manage Company CAC</strong><span>Approve/update LTDs</span></a>
            </div>
        </section>

        <section id="panel-admin-push" class="panel hidden">
            <h3 style="margin-top:0;">Admin: Broadcast Push Notification</h3>
            <div class="field"><label>Title</label><input type="text" id="push-title" placeholder="Promo or Service Update"></div>
            <div class="field"><label>Message</label><input type="text" id="push-body" placeholder="Enter broadcast message..."></div>
            <button class="btn-yp" onclick="sendBroadcast()">Send Broadcast Push</button>
            <div style="margin-top:14px;"><a href="../easyfinder/dashboard/admin-notifications.php" target="_blank" style="color:var(--yp-primary);font-size:13px;">Open Notification History &amp; Settings &rarr;</a></div>
        </section>
    </main>
</div>

<script>
const API = 'https://api.bikyensub.com.ng';
const tok = () => localStorage.getItem('bk_token') || '';

function openAuth(showLogin) {
    document.getElementById('auth-view').classList.remove('hidden');
    toggleAuth(showLogin);
}

function backToLanding() {
    window.location.href = '../';
}

function toggleAuth(showLogin) {
    document.getElementById('login-box').classList.toggle('hidden', !showLogin);
    document.getElementById('register-box').classList.toggle('hidden', showLogin);
}

function showMsg(id, txt, ok) {
    const el = document.getElementById(id);
    el.textContent = txt;
    el.className = 'msg ' + (ok ? 'ok' : 'err');
}

async function handleLogin(e) {
    e.preventDefault();
    const res = await fetch(API + '/login.php', {
        method: 'POST', headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({email: document.getElementById('login-email').value, password: document.getElementById('login-pass').value})
    });
    const d = await res.json();
    if (d.success && d.token) {
        localStorage.setItem('bk_token', d.token);
        localStorage.setItem('bk_user', JSON.stringify(d.user || {}));
        initDash();
    } else showMsg('auth-msg', d.message || 'Invalid login', false);
}

async function handleRegister(e) {
    e.preventDefault();
    const fullName = document.getElementById('reg-name').value.trim();
    const parts = fullName.split(/\s+/);
    const sname = parts[0] || fullName;
    const oname = parts.slice(1).join(' ') || sname;
    const res = await fetch(API + '/register.php', {
        method: 'POST', headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            fullName,
            sname,
            oname,
            name: fullName,
            email: document.getElementById('reg-email').value,
            phone: document.getElementById('reg-phone').value,
            password: document.getElementById('reg-pass').value
        })
    });
    const d = await res.json();
    if (d.success) { showMsg('auth-msg', 'Account created! Sign in now.', true); toggleAuth(true); }
    else showMsg('reg-msg', d.message || 'Registration failed', false);
}

function initDash() {
    if (!tok()) return;
    document.getElementById('auth-view').classList.add('hidden');
    document.getElementById('dash-view').classList.remove('hidden');
    const u = JSON.parse(localStorage.getItem('bk_user') || '{}');
    document.getElementById('u-name').textContent = u.name || 'User';
    document.getElementById('u-email').textContent = u.email || '';
    refreshBalance(); loadPlans(); loadTv();
}

function logout() { localStorage.removeItem('bk_token'); localStorage.removeItem('bk_user'); location.reload(); }

function showPanel(p, btn) {
    ['overview','data','airtime','cable','electricity','verify','cac','transactions','admin-users','admin-wallets','admin-plans','admin-settings','admin-push'].forEach(k => {
        document.getElementById('panel-' + k).classList.toggle('hidden', k !== p);
    });
    if (btn) { document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active')); btn.classList.add('active'); }
    if (p === 'transactions') loadTx();
}

async function refreshBalance() {
    const d = await (await fetch(API + '/getBalance.php', {
        method: 'POST', headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({token: tok()})
    })).json();
    if (d.success && d.balance !== undefined) document.getElementById('w-bal').textContent = Number(d.balance).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

async function fundWallet() {
    const d = await (await fetch(API + '/generateBankAccount.php', {
        method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({token: tok()})
    })).json();
    document.getElementById('monnify-info').textContent = d.message || JSON.stringify(d);
}

async function loadPlans() {
    const net = document.getElementById('d-net').value;
    const d = await (await fetch(API + '/getDataPlans.php?network=' + encodeURIComponent(net))).json();
    document.getElementById('d-plan').innerHTML = (d.plans || []).map(p => `<option value="${p.id}">${p.plan_name || p.name} - ₦${p.amount || p.price}</option>`).join('');
}

async function loadTv() {
    const svc = document.getElementById('c-svc').value;
    const d = await (await fetch(API + '/getTvPlans.php?serviceID=' + encodeURIComponent(svc))).json();
    const vars = (d.content && d.content.varations) ? d.content.varations : [];
    document.getElementById('c-plan').innerHTML = vars.map(v => `<option value="${v.variation_code}">${v.name} - ₦${v.variation_amount}</option>`).join('');
}

async function buyData() {
    const d = await (await fetch(API + '/buyData.php', {
        method: 'POST', headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({token: tok(), network: document.getElementById('d-net').value, plan_id: document.getElementById('d-plan').value, phone: document.getElementById('d-phone').value, pin: document.getElementById('d-pin').value})
    })).json();
    showMsg('dash-msg', d.message || JSON.stringify(d), !!d.success); refreshBalance();
}

async function buyAirtime() {
    const d = await (await fetch(API + '/buyAirtime.php', {
        method: 'POST', headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({token: tok(), network: document.getElementById('a-net').value, phone: document.getElementById('a-phone').value, amount: document.getElementById('a-amt').value, pin: document.getElementById('a-pin').value})
    })).json();
    showMsg('dash-msg', d.message || JSON.stringify(d), !!d.success); refreshBalance();
}

async function buyTv() {
    const d = await (await fetch(API + '/tvSub.php', {
        method: 'POST', headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({token: tok(), serviceID: document.getElementById('c-svc').value, variation_code: document.getElementById('c-plan').value, billersCode: document.getElementById('c-card').value, phone: document.getElementById('c-phone').value, pin: document.getElementById('c-pin').value})
    })).json();
    showMsg('dash-msg', d.message || JSON.stringify(d), !!d.success); refreshBalance();
}

async function buyElec() {
    const d = await (await fetch(API + '/purchaseElectricity.php', {
        method: 'POST', headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({token: tok(), serviceID: document.getElementById('e-disco').value, variation_code: document.getElementById('e-type').value, billersCode: document.getElementById('e-meter').value, amount: document.getElementById('e-amt').value, phone: document.getElementById('e-phone').value, pin: document.getElementById('e-pin').value})
    })).json();
    showMsg('dash-msg', d.message || JSON.stringify(d), !!d.success); refreshBalance();
}

async function runVerify() {
    const [action, slipType] = document.getElementById('v-type').value.split('|');
    const num = document.getElementById('v-num').value;
    const body = action === 'verify_nin' ? {token: tok(), nin: num, type: slipType} : {token: tok(), bvn: num, type: slipType};
    const d = await (await fetch(API + '/api.php?action=' + action, {
        method: 'POST', headers: {'Content-Type': 'application/json', 'Authorization': 'Bearer ' + tok()},
        body: JSON.stringify(body)
    })).json();
    document.getElementById('v-result').textContent = JSON.stringify(d, null, 2);
    refreshBalance();
}

async function loadTx() {
    const d = await (await fetch(API + '/getTransactions.php', {
        method: 'POST', headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({token: tok()})
    })).json();
    const rows = d.transactions || d.data || [];
    document.getElementById('tx-rows').innerHTML = rows.length
        ? rows.map(r => `<tr><td>${r.request_id || r.reference || r.id}</td><td>${r.title || r.type || r.service || ''}</td><td>${String(r.amount || 0).includes('N') ? r.amount : '₦' + (r.amount || 0)}</td><td>${r.subtitle || r.status || ''}</td><td>${r.date || r.created_at || ''}</td></tr>`).join('')
        : '<tr><td colspan="5">No transactions yet.</td></tr>';
}

async function sendBroadcast() {
    const d = await (await fetch(API + '/broadcastNotification.php', {
        method: 'POST', headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({token: tok(), title: document.getElementById('push-title').value, body: document.getElementById('push-body').value})
    })).json();
    showMsg('dash-msg', d.message || JSON.stringify(d), !!d.success);
}

if (tok()) initDash();
</script>
</body>
</html>
