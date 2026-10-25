<?php
require_once __DIR__ . '/announcement_auth.php';
if (!class_exists('Announcement')) {
    require_once __DIR__ . '/../classes/Announcement.php'; // adjust the path if different
}

if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
$csrf      = $_SESSION['csrf'];
$canManage = announcement_can_manage();

$annModel      = new Announcement();
$announcements = $annModel->getActive();
if (!is_array($announcements)) $announcements = [];

// Category order and look
$annCategories = ['General', 'Health Advisory', 'Schedule', 'Urgent'];

$annStyles = [
    'General'         => ['icon' => '📢', 'accent' => '#d69e2e', 'bg' => '#ffffff', 'text' => '#070707', 'hint' => 'Campus-wide news and reminders'],
    'Health Advisory' => ['icon' => '🩺', 'accent' => '#38a169', 'bg' => '#ffffff', 'text' => '#070707', 'hint' => 'Health tips, outbreaks, and precautions'],
    'Schedule'        => ['icon' => '🗓️', 'accent' => '#3182ce', 'bg' => '#ffffff', 'text' => '#070707', 'hint' => 'Clinic hours, check-ups, and events'],
    'Urgent'          => ['icon' => '🚨', 'accent' => '#e53e3e', 'bg' => '#ffffff', 'text' => '#070707', 'hint' => 'Needs immediate attention'],
];

// Count per category (for filter chips)
$annCounts = array_fill_keys($annCategories, 0);
foreach ($announcements as $a) {
    $c = $a['category'] ?? 'General';
    if (isset($annCounts[$c])) $annCounts[$c]++;
}
?>

<style>
    .ann-wrap        { margin-bottom:24px; position:relative; z-index:5; }

    /* Header */
    .ann-hero        { display:flex; justify-content:space-between; align-items:center; gap:14px; flex-wrap:wrap;
                       background:#ffffff; color:#1a202c; border:1px solid #e2e8f0;
                       border-radius:16px; padding:18px 22px; margin-bottom:16px;
                       box-shadow:0 2px 10px rgba(0,0,0,.06); }
    .ann-hero h2     { margin:0; font-size:20px; font-weight:800; letter-spacing:.2px; }
    .ann-hero p      { margin:4px 0 0; font-size:13px; color:#718096; }
    .ann-add-btn     { background:#667eea; color:#fff; border:none; padding:10px 18px; border-radius:10px; font-size:13px; font-weight:700;
                       cursor:pointer; position:relative; z-index:10; pointer-events:auto; transition:transform .15s, box-shadow .15s;
                       box-shadow:0 2px 8px rgba(102,126,234,.35); }
    .ann-add-btn:hover { transform:translateY(-1px); background:#5a6fd6; box-shadow:0 4px 12px rgba(102,126,234,.4); }

    .ann-hero-btns   { display:flex; gap:10px; flex-wrap:wrap; align-items:center; }
    .ann-admin-link  { display:inline-block; background:#fff; color:#553c9a; border:1px solid #cbd5e0;
                       padding:9px 16px; border-radius:10px; font-size:13px; font-weight:700; text-decoration:none;
                       transition:background .15s; }
    .ann-admin-link:hover { background:#f7fafc; border-color:#a0aec0; color:#553c9a; }
    button.ann-admin-link { cursor:pointer; font-family:inherit; }
    .ann-admin-tag   { background:#edf2f7; color:#2d3748; padding:8px 14px; border-radius:10px; font-size:12px; font-weight:700; }

    /* Admin login modal */
    .ann-modal       { position:fixed; inset:0; background:rgba(15,23,42,.55); z-index:10000; display:none;
                       align-items:center; justify-content:center; padding:16px; }
    .ann-modal.open  { display:flex; animation:annFade .15s ease; }
    @keyframes annFade { from { opacity:0; } to { opacity:1; } }
    .ann-modal-box   { background:#fff; border-radius:18px; width:380px; max-width:100%; padding:26px 24px 22px;
                       box-shadow:0 20px 50px rgba(0,0,0,.3); }
    .ann-modal-ico   { width:54px; height:54px; border-radius:16px; margin:0 auto 10px; display:flex; align-items:center; justify-content:center;
                       font-size:26px; background:linear-gradient(135deg,#667eea,#764ba2); color:#fff; }
    .ann-modal-box h3 { margin:0; text-align:center; font-size:18px; color:#2d3748; }
    .ann-modal-box .sub { margin:4px 0 14px; text-align:center; font-size:13px; color:#718096; }
    .ann-modal-box label { display:block; font-size:13px; font-weight:600; margin:12px 0 5px; color:#2d3748; }
    .ann-modal-box input[type=text], .ann-modal-box input[type=password] {
        width:100%; padding:10px 12px; border:1px solid #cbd5e0; border-radius:10px; font-size:14px; box-sizing:border-box; font-family:inherit; }
    .ann-modal-box input:focus { outline:none; border-color:#667eea; box-shadow:0 0 0 3px rgba(102,126,234,.2); }
    .ann-pass-wrap   { position:relative; }
    .ann-pass-wrap input { padding-right:62px !important; }
    .ann-pass-toggle { position:absolute; right:8px; top:50%; transform:translateY(-50%); background:none; border:none;
                       font-size:12px; font-weight:700; color:#667eea; cursor:pointer; padding:4px 6px; }
    .ann-login-msg   { min-height:18px; margin-top:10px; font-size:13px; color:#c53030; text-align:center; }
    .ann-login-actions { display:flex; gap:10px; margin-top:12px; }
    .ann-login-actions button { flex:1; padding:10px; border-radius:10px; border:none; font-weight:700; cursor:pointer; font-size:14px; }
    .ann-login-go    { background:linear-gradient(135deg,#667eea,#764ba2); color:#fff; }
    .ann-login-go:disabled { opacity:.6; cursor:wait; }
    .ann-login-x     { background:#edf2f7; color:#2d3748; }
    .ann-login-note  { margin-top:12px; font-size:11.5px; color:#a0aec0; text-align:center; }

    /* Filter chips */
    .ann-filters     { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:16px; }
    .ann-chip        { border:1px solid #e2e8f0; background:#fff; color:#4a5568; padding:6px 14px; border-radius:999px;
                       font-size:13px; font-weight:600; cursor:pointer; transition:all .15s; }
    .ann-chip:hover  { border-color:#a0aec0; }
    .ann-chip.active { background:#2d3748; border-color:#2d3748; color:#fff; }
    .ann-chip .n     { display:inline-block; min-width:18px; margin-left:6px; padding:0 6px; border-radius:999px;
                       background:rgba(0,0,0,.08); font-size:11px; text-align:center; }
    .ann-chip.active .n { background:rgba(255,255,255,.22); }

    /* Form */
    .ann-form        { display:none; background:#fff; border:1px solid #e2e8f0; border-radius:16px; padding:20px; margin-bottom:18px;
                       box-shadow:0 4px 14px rgba(0,0,0,.06); }
    .ann-form.open   { display:block; animation:annIn .2s ease; }
    @keyframes annIn { from { opacity:0; transform:translateY(-6px); } to { opacity:1; transform:none; } }
    .ann-form h3     { margin:0 0 4px; font-size:16px; color:#2d3748; }
    .ann-form .sub   { margin:0 0 6px; font-size:13px; color:#718096; }
    .ann-form label  { display:block; font-size:13px; font-weight:600; margin:12px 0 5px; color:#2d3748; }
    .ann-form input[type=text], .ann-form input[type=date], .ann-form select, .ann-form textarea {
        width:100%; padding:10px 12px; border:1px solid #cbd5e0; border-radius:10px; font-size:14px; box-sizing:border-box;
        font-family:inherit; background:#fff; transition:border-color .15s, box-shadow .15s; }
    .ann-form input:focus, .ann-form select:focus, .ann-form textarea:focus {
        outline:none; border-color:#667eea; box-shadow:0 0 0 3px rgba(102,126,234,.2); }
    .ann-form textarea { min-height:110px; resize:vertical; }
    .ann-row         { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
    .ann-hint        { font-size:12px; color:#718096; margin-top:4px; min-height:16px; }
    .ann-check       { display:flex !important; align-items:center; gap:8px; margin-top:14px; font-size:13px; cursor:pointer; }
    .ann-actions     { display:flex; gap:10px; margin-top:18px; }
    .ann-save        { background:linear-gradient(135deg,#48bb78,#38a169); color:#fff; border:none; padding:10px 20px; border-radius:10px;
                       font-weight:700; cursor:pointer; transition:transform .15s; }
    .ann-save:hover  { transform:translateY(-1px); }
    .ann-save:disabled { opacity:.6; cursor:wait; }
    .ann-cancel      { background:#edf2f7; color:#2d3748; border:none; padding:10px 20px; border-radius:10px; cursor:pointer; font-weight:600; }
    .ann-cancel:hover { background:#e2e8f0; }
    .ann-msg-box     { margin-top:12px; font-size:13px; }
    .ann-msg-box.err { color:#c53030; }

    /* Cards */
    .ann-list        { display:grid; gap:14px; }
    .ann-card        { position:relative; display:flex; gap:14px; padding:16px 18px; border-radius:16px;
                       background:var(--bg); border:1px solid color-mix(in srgb, var(--accent) 30%, transparent);
                       border-left:6px solid var(--accent); box-shadow:0 2px 10px rgba(0,0,0,.06);
                       transition:transform .15s, box-shadow .15s; }
    .ann-card:hover  { transform:translateY(-2px); box-shadow:0 8px 20px rgba(0,0,0,.1); }
    .ann-card.pinned { box-shadow:0 6px 18px rgba(0,0,0,.14); }
    .ann-card.urgent { animation:annPulse 2.4s ease-in-out infinite; }
    @keyframes annPulse { 0%,100% { box-shadow:0 2px 10px rgba(229,62,62,.15); } 50% { box-shadow:0 4px 20px rgba(229,62,62,.38); } }
    .ann-icon        { flex:0 0 46px; height:46px; width:46px; border-radius:12px; display:flex; align-items:center; justify-content:center;
                       font-size:22px; background:#fff; border:1px solid color-mix(in srgb, var(--accent) 35%, transparent); }
    .ann-body        { flex:1; min-width:0; }
    .ann-head        { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
    .ann-badge       { color:#fff; font-size:11px; font-weight:800; padding:3px 11px; border-radius:999px; text-transform:uppercase; letter-spacing:.5px; background:var(--accent); }
    .ann-pin         { font-size:12px; font-weight:700; color:var(--tx); }
    .ann-tools       { margin-left:auto; display:flex; gap:6px; }
    .ann-tools button{ background:rgba(255,255,255,.85); border:1px solid rgba(0,0,0,.12); border-radius:8px; font-size:12px; font-weight:600;
                       padding:4px 10px; cursor:pointer; color:#2d3748; }
    .ann-tools button:hover { background:#fff; border-color:rgba(0,0,0,.3); }
    .ann-title       { margin:8px 0 4px; font-size:17px; font-weight:800; color:var(--tx); line-height:1.3; }
    .ann-msg         { margin:0 0 10px; font-size:14px; line-height:1.6; color:#2d3748; word-wrap:break-word; }
    .ann-meta        { display:flex; flex-wrap:wrap; gap:6px 14px; font-size:12px; color:#718096; }
    .ann-meta span   { display:inline-flex; align-items:center; gap:4px; }

    .ann-none        { text-align:center; padding:36px 16px; border:2px dashed #e2e8f0; border-radius:16px; color:#a0aec0; background:#fafafa; }
    .ann-none .big   { font-size:34px; margin-bottom:6px; }
    .ann-none strong { display:block; color:#718096; font-size:15px; margin-bottom:2px; }

    @media (max-width:600px) {
        .ann-row { grid-template-columns:1fr; }
        .ann-icon { display:none; }
        .ann-hero { padding:16px; }
    }
</style>

<div class="ann-wrap" id="annWrap"
     data-endpoint="<?= htmlspecialchars('handlers/announcement_action.php') ?>"
     data-auth-endpoint="<?= htmlspecialchars('handlers/admin_auth.php') ?>"
     data-csrf="<?= htmlspecialchars($csrf) ?>">

    <!-- Header -->
    <div class="ann-hero">
        <div>
            <h2>📢 Clinic Announcements</h2>
            <p>Stay updated with the latest news, health advisories, and schedules from the school clinic.</p>
        </div>
        <div class="ann-hero-btns">
            <?php if ($canManage): ?>
                <button type="button" class="ann-add-btn" id="annToggle"
                        onclick="document.getElementById('annForm').classList.toggle('open');">
                    + New Announcement
                </button>
                <span class="ann-admin-tag">⚙️ Admin mode</span>
                <button type="button" class="ann-admin-link" id="annLogoutBtn">Logout</button>
            <?php else: ?>
                <button type="button" class="ann-admin-link" id="annLoginOpen">🔒 Admin Login</button>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($canManage): ?>
    <!-- Create form (admin only) -->
    <form class="ann-form" id="annForm" autocomplete="off" onsubmit="return false;">
        <input type="hidden" name="action" value="create">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">

        <h3>Create Announcement</h3>
        <p class="sub">This will be visible to everyone using the clinic system.</p>

        <label for="annTitle">Title</label>
        <input type="text" id="annTitle" name="title" maxlength="150" placeholder="e.g. Free Dental Check-up This Friday" required>

        <label for="annMessage">Message</label>
        <textarea id="annMessage" name="message" placeholder="Write the full details of the announcement here..." required></textarea>

        <div class="ann-row">
            <div>
                <label for="annCategory">Category</label>
                <select id="annCategory" name="category">
                    <?php foreach ($annCategories as $c): ?>
                        <option value="<?= htmlspecialchars($c) ?>"><?= $annStyles[$c]['icon'] . ' ' . htmlspecialchars($c) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="ann-hint" id="annCatHint"><?= htmlspecialchars($annStyles['General']['hint']) ?></div>
            </div>
            <div>
                <label for="annExpires">Expires on (optional)</label>
                <input type="date" id="annExpires" name="expires_at" min="<?= date('Y-m-d') ?>">
                <div class="ann-hint">Leave blank to keep it posted until archived.</div>
            </div>
        </div>

        <label class="ann-check"><input type="checkbox" name="is_pinned" value="1"> 📌 Pin to top</label>

        <div class="ann-actions">
            <button type="submit" class="ann-save" id="annSave">Post Announcement</button>
            <button type="button" class="ann-cancel" id="annCancel"
                    onclick="var f=document.getElementById('annForm'); f.classList.remove('open'); f.reset(); document.getElementById('annFormMsg').textContent='';">
                Cancel
            </button>
        </div>
        <div class="ann-msg-box" id="annFormMsg"></div>
    </form>
    <?php endif; ?>

    <!-- Category filters -->
    <?php if (!empty($announcements)): ?>
    <div class="ann-filters" id="annFilters">
        <button type="button" class="ann-chip active" data-filter="all">All<span class="n"><?= count($announcements) ?></span></button>
        <?php foreach ($annCategories as $c): ?>
            <button type="button" class="ann-chip" data-filter="<?= htmlspecialchars($c) ?>">
                <?= $annStyles[$c]['icon'] . ' ' . htmlspecialchars($c) ?><span class="n"><?= (int) $annCounts[$c] ?></span>
            </button>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Announcement list -->
    <div class="ann-list" id="annList">
        <?php if (empty($announcements)): ?>
            <div class="ann-none">
                <div class="big">📭</div>
                <strong>No active announcements</strong>
                New announcements from the clinic will appear here.
            </div>
        <?php endif; ?>

        <?php foreach ($announcements as $a):
            $cat = $a['category'] ?? 'General';
            $s   = $annStyles[$cat] ?? $annStyles['General'];
            $isPinned = !empty($a['is_pinned']);
        ?>
            <div class="ann-card <?= $isPinned ? 'pinned' : '' ?> <?= $cat === 'Urgent' ? 'urgent' : '' ?>"
                 data-cat="<?= htmlspecialchars($cat) ?>"
                 style="--accent:<?= $s['accent'] ?>; --bg:<?= $s['bg'] ?>; --tx:<?= $s['text'] ?>;">
                <div class="ann-icon"><?= $s['icon'] ?></div>
                <div class="ann-body">
                    <div class="ann-head">
                        <span class="ann-badge"><?= htmlspecialchars($cat) ?></span>
                        <?php if ($isPinned): ?><span class="ann-pin">📌 Pinned</span><?php endif; ?>

                        <?php if ($canManage): ?>
                        <span class="ann-tools">
                            <button type="button" data-ann-act="pin" data-id="<?= (int) $a['announcement_id'] ?>">
                                <?= $isPinned ? 'Unpin' : 'Pin' ?>
                            </button>
                            <button type="button" data-ann-act="archive" data-id="<?= (int) $a['announcement_id'] ?>">Archive</button>
                        </span>
                        <?php endif; ?>
                    </div>

                    <p class="ann-title"><?= htmlspecialchars($a['title']) ?></p>
                    <p class="ann-msg"><?= nl2br(htmlspecialchars($a['message'])) ?></p>

                    <div class="ann-meta">
                        <span> <?= date('M d, Y', strtotime($a['created_at'])) ?></span>
                        <?php if (!empty($a['posted_by'])): ?><span> Posted by <?= htmlspecialchars($a['posted_by']) ?></span><?php endif; ?>
                        <?php if (!empty($a['expires_at'])): ?><span> Until <?= date('M d, Y', strtotime($a['expires_at'])) ?></span><?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php if (!$canManage): ?>
<!-- Admin login modal -->
<div class="ann-modal" id="annLoginModal" aria-hidden="true">
    <div class="ann-modal-box" role="dialog" aria-modal="true" aria-labelledby="annLoginTitle">
        <div class="ann-modal-ico">🔒</div>
        <h3 id="annLoginTitle">Admin Login</h3>
        <p class="sub">Only the clinic administrator can manage announcements.</p>

        <form id="annLoginForm" autocomplete="off">
            <label for="annLoginUser">Username</label>
            <input type="text" id="annLoginUser" name="username" autocomplete="off" required>

            <label for="annLoginPass">Password</label>
            <div class="ann-pass-wrap">
                <input type="password" id="annLoginPass" name="password" autocomplete="off" required>
                <button type="button" class="ann-pass-toggle" id="annPassToggle">Show</button>
            </div>

            <div class="ann-login-msg" id="annLoginMsg"></div>

            <div class="ann-login-actions">
                <button type="button" class="ann-login-x" id="annLoginClose">Cancel</button>
                <button type="submit" class="ann-login-go" id="annLoginGo">Log in</button>
            </div>
        </form>
        <div class="ann-login-note">Staff, nurses, and doctors do not have access to this section.</div>
    </div>
</div>
<?php endif; ?>

<!-- Admin login / logout (works for everyone) -->
<script>
(function () {
    if (window.__annAuthBound) return;
    window.__annAuthBound = true;

    function wrap() { return document.getElementById('annWrap'); }

    function authUrl() {
        var w = wrap();
        var base = (window.CLINIC_BASE || '.').replace(/\/$/, '');
        return base + '/' + (w ? w.dataset.authEndpoint : 'handlers/admin_auth.php');
    }

    async function authPost(fd) {
        var res = await fetch(authUrl(), { method: 'POST', body: fd });
        var text = await res.text();
        var json;
        try { json = JSON.parse(text); }
        catch (e) {
            var snip = text.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 220);
            throw new Error('Server error (' + res.status + '): ' + (snip || 'empty response') + ' [' + authUrl() + ']');
        }
        if (!json.success) throw new Error(json.message || 'Failed');
        return json;
    }

    function modal() { return document.getElementById('annLoginModal'); }

    function openModal() {
        var m = modal();
        if (!m) return;
        m.classList.add('open');
        m.setAttribute('aria-hidden', 'false');
        var msg = document.getElementById('annLoginMsg');
        if (msg) msg.textContent = '';
        setTimeout(function () { var u = document.getElementById('annLoginUser'); if (u) u.focus(); }, 50);
    }

    function closeModal() {
        var m = modal();
        if (!m) return;
        m.classList.remove('open');
        m.setAttribute('aria-hidden', 'true');
        var f = document.getElementById('annLoginForm');
        if (f) f.reset();
        var p = document.getElementById('annLoginPass');
        if (p) p.type = 'password';
        var t = document.getElementById('annPassToggle');
        if (t) t.textContent = 'Show';
    }

    document.addEventListener('click', async function (e) {
        var t = e.target;
        if (!t || !t.closest) return;

        if (t.closest('#annLoginOpen')) { openModal(); return; }
        if (t.closest('#annLoginClose')) { closeModal(); return; }
        if (t.id === 'annLoginModal') { closeModal(); return; } // click on dark backdrop

        if (t.closest('#annPassToggle')) {
            var p = document.getElementById('annLoginPass');
            var show = p.type === 'password';
            p.type = show ? 'text' : 'password';
            t.closest('#annPassToggle').textContent = show ? 'Hide' : 'Show';
            return;
        }

        if (t.closest('#annLogoutBtn')) {
            if (!confirm('Log out of admin mode?')) return;
            var fd = new FormData();
            fd.append('action', 'logout');
            fd.append('csrf', wrap().dataset.csrf);
            try { await authPost(fd); window.location.reload(); }
            catch (err) { alert(err.message); }
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeModal();
    });

    document.addEventListener('submit', async function (e) {
        var form = e.target;
        if (!form || form.id !== 'annLoginForm') return;
        e.preventDefault();

        var msg = document.getElementById('annLoginMsg');
        var btn = document.getElementById('annLoginGo');
        msg.textContent = '';
        btn.disabled = true;
        btn.textContent = 'Checking...';

        var fd = new FormData(form);
        fd.append('action', 'login');
        fd.append('csrf', wrap().dataset.csrf);

        try {
            await authPost(fd);
            window.location.reload();
        } catch (err) {
            msg.textContent = err.message;
            document.getElementById('annLoginPass').value = '';
            btn.disabled = false;
            btn.textContent = 'Log in';
        }
    });
})();
</script>

<!-- Filters (everyone) -->
<script>
(function () {
    var box = document.getElementById('annFilters');
    if (!box || box.dataset.bound) return;
    box.dataset.bound = '1';

    box.addEventListener('click', function (e) {
        var chip = e.target.closest ? e.target.closest('.ann-chip') : null;
        if (!chip) return;
        var f = chip.dataset.filter;

        box.querySelectorAll('.ann-chip').forEach(function (c) { c.classList.toggle('active', c === chip); });
        document.querySelectorAll('#annList .ann-card').forEach(function (card) {
            card.style.display = (f === 'all' || card.dataset.cat === f) ? '' : 'none';
        });
    });
})();
</script>

<?php if ($canManage): ?>
<!-- Admin actions -->
<script>
(function () {
    // Avoid double listeners if the script runs twice
    if (window.__annBound) return;
    window.__annBound = true;

    var hints = <?= json_encode(array_map(function ($s) { return $s['hint']; }, $annStyles)) ?>;

    document.addEventListener('change', function (e) {
        if (e.target && e.target.id === 'annCategory') {
            var h = document.getElementById('annCatHint');
            if (h) h.textContent = hints[e.target.value] || '';
        }
    });

    function cfg() {
        var w = document.getElementById('annWrap');
        if (!w) return null;
        var base = (window.CLINIC_BASE || '.').replace(/\/$/, '');
        return { endpoint: base + '/' + w.dataset.endpoint, csrf: w.dataset.csrf };
    }

    async function send(data) {
        var c = cfg();
        var res = await fetch(c.endpoint, { method: 'POST', body: data });
        var text = await res.text();
        var json;
        try { json = JSON.parse(text); }
        catch (e) {
            var snip = text.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 220);
            throw new Error('Server error (' + res.status + '): ' + (snip || 'empty response') + ' [' + c.endpoint + ']');
        }
        if (!res.ok || !json.success) throw new Error(json.message || 'Failed');
        return json;
    }

    // Post new announcement
    document.addEventListener('submit', async function (e) {
        var form = e.target;
        if (!form || form.id !== 'annForm') return;
        e.preventDefault();

        var msgBox = document.getElementById('annFormMsg');
        var btn = document.getElementById('annSave');
        msgBox.className = 'ann-msg-box';
        msgBox.textContent = 'Saving...';
        btn.disabled = true;

        try {
            await send(new FormData(form));
            window.location.reload();
        } catch (err) {
            msgBox.className = 'ann-msg-box err';
            msgBox.textContent = err.message;
            btn.disabled = false;
        }
    });

    // Pin / Archive
    document.addEventListener('click', async function (e) {
        var btn = e.target.closest ? e.target.closest('[data-ann-act]') : null;
        if (!btn) return;
        var act = btn.dataset.annAct;
        if (act === 'archive' && !confirm('Archive this announcement? It will no longer be shown.')) return;

        var fd = new FormData();
        fd.append('action', act);
        fd.append('id', btn.dataset.id);
        fd.append('csrf', cfg().csrf);

        try {
            await send(fd);
            window.location.reload();
        } catch (err) {
            alert(err.message);
        }
    });
})();
</script>
<?php endif; ?>