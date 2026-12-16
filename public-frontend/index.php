<?php
require_once __DIR__ . '/bootstrap.php';

$IS_DEMO = is_demo();

$doc_root   = rtrim($_SERVER['DOCUMENT_ROOT'], '/');
$script_dir = rtrim(dirname(__FILE__), '/');
$rel        = substr($script_dir, strlen($doc_root));
$APP_BASE   = $rel ?: '';

$IS_TEAM_VIEW = !$IS_DEMO && isset($_GET['team']);
$TEAM_TOKEN   = $IS_TEAM_VIEW ? preg_replace('/[^a-f0-9]/', '', strtolower($_GET['team'] ?? '')) : '';
$MEMBER_KEY   = $IS_TEAM_VIEW ? substr(trim($_GET['key'] ?? ''), 0, 100) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo $IS_DEMO ? 'PACE - Demo' : 'PACE'; ?></title>
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='6' fill='%231e2535'/%3E%3Crect x='5' y='22' width='4' height='6' rx='1' fill='%2322c55e' opacity='0.9'/%3E%3Crect x='11' y='16' width='4' height='12' rx='1' fill='%233b82f6' opacity='0.9'/%3E%3Crect x='17' y='10' width='4' height='18' rx='1' fill='%233b82f6'/%3E%3Crect x='23' y='5' width='4' height='23' rx='1' fill='%2360a5fa' opacity='0.7'/%3E%3Cline x1='5' y1='20' x2='27' y2='4' stroke='%2393c5fd' stroke-width='1' opacity='0.4' stroke-dasharray='2 2'/%3E%3C/svg%3E" />
  <link rel="stylesheet" href="style.css?v=<?php echo filemtime(__DIR__ . '/style.css'); ?>" />
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/react/18.2.0/umd/react.production.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/react-dom/18.2.0/umd/react-dom.production.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/babel-standalone/7.23.2/babel.min.js"></script>
  <script>
    window.IS_DEMO      = <?php echo $IS_DEMO ? 'true' : 'false'; ?>;
    window.IS_TEAM_VIEW = <?php echo $IS_TEAM_VIEW ? 'true' : 'false'; ?>;
    window.TEAM_TOKEN   = <?php echo json_encode($TEAM_TOKEN); ?>;
    window.MEMBER_KEY   = <?php echo json_encode($MEMBER_KEY); ?>;
    window.APP_BASE       = <?php echo json_encode($APP_BASE); ?>;
  </script>
<?php if ($IS_DEMO): ?>
  <script src="mock-api.js"></script>
<?php endif; ?>
<?php if ($IS_DEMO && defined('UMAMI_ENABLED') && UMAMI_ENABLED): ?>
  <script defer src="https://cloud.umami.is/script.js" data-website-id="<?php echo UMAMI_WEBSITE_ID; ?>"></script>
<?php endif; ?>
</head>
<body>

<?php if ($IS_DEMO): ?>
<div class="demo-banner">
  <span>⚠ <strong>Demo version</strong> — all data is fictional. Changes reset when you close the tab.</span>
  <a href="https://github.com/jcracco/" target="_blank" rel="noreferrer" class="demo-banner-link">View on GitHub ↗</a>
</div>
<?php endif; ?>

<div id="root"></div>

<script type="text/babel">
const { useState, useEffect, useRef, useCallback, useMemo } = React;

function LucideIcon({ size = 24, children }) {
  return (
    <svg xmlns="http://www.w3.org/2000/svg" width={size} height={size} viewBox="0 0 24 24"
         fill="none" stroke="currentColor" strokeWidth="2"
         strokeLinecap="round" strokeLinejoin="round"
         style={{display:'inline-block',verticalAlign:'middle'}}>
      {children}
    </svg>
  );
}
const ArrowLeft = ({ size = 24 }) => <LucideIcon size={size}><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></LucideIcon>;
const Share2   = ({ size = 24 }) => <LucideIcon size={size}><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></LucideIcon>;
const LogOut   = ({ size = 24 }) => <LucideIcon size={size}><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></LucideIcon>;
const Settings = ({ size = 24 }) => <LucideIcon size={size}><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></LucideIcon>;
const Sun      = ({ size = 24 }) => <LucideIcon size={size}><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></LucideIcon>;
const Moon     = ({ size = 24 }) => <LucideIcon size={size}><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></LucideIcon>;
const Check     = ({ size = 24 }) => <LucideIcon size={size}><polyline points="20 6 9 17 4 12"/></LucideIcon>;
const RefreshCw = ({ size = 24 }) => <LucideIcon size={size}><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></LucideIcon>;

// ── Mobile ────────────────────────────────────────────────────────────────────
// Single mobile breakpoint: below 768px. The CSS counterpart is the
// "@media (max-width: 767.98px)" block at the end of style.css — keep both in sync.
const MOBILE_QUERY = '(max-width: 767.98px)';
const isMobileNow  = () => window.matchMedia(MOBILE_QUERY).matches;

function useIsMobile() {
  const [mobile, setMobile] = useState(isMobileNow);
  useEffect(() => {
    const mq = window.matchMedia(MOBILE_QUERY);
    const onChange = () => setMobile(mq.matches);
    mq.addEventListener('change', onChange);
    return () => mq.removeEventListener('change', onChange);
  }, []);
  return mobile;
}

// iOS does not shrink 100dvh when the keyboard opens. Expose the visible area as
// CSS vars (--vv-top / --vv-height) so mobile modals stay above the keyboard.
function useVisualViewportVars() {
  useEffect(() => {
    const vv = window.visualViewport;
    if (!vv) return;
    const root = document.documentElement.style;
    const set = () => {
      root.setProperty('--vv-top', `${vv.offsetTop}px`);
      root.setProperty('--vv-height', `${vv.height}px`);
    };
    set();
    vv.addEventListener('resize', set);
    vv.addEventListener('scroll', set);
    return () => { vv.removeEventListener('resize', set); vv.removeEventListener('scroll', set); };
  }, []);
}

// Bottom sheet listing the actions available for an item (replaces hover/row buttons on touch).
function BottomSheet({ title, actions, onClose }) {
  useEffect(() => {
    const onKey = e => { if (e.key === 'Escape') onClose(); };
    document.addEventListener('keydown', onKey);
    return () => document.removeEventListener('keydown', onKey);
  }, []);
  return (
    <div className="sheet-overlay" onClick={e => e.target === e.currentTarget && onClose()}>
      <div className="sheet" role="dialog" aria-label={title}>
        <div className="sheet-title">{title}</div>
        {actions.map(a => (
          <div key={a.label}>
            <button className={`sheet-action${a.tone ? ` sheet-action-${a.tone}` : ''}`} disabled={a.disabled}
              onClick={() => { onClose(); a.onClick(); }}>
              {a.label}
            </button>
            {a.hint && <div className="sheet-hint">{a.hint}</div>}
          </div>
        ))}
        <button className="sheet-action sheet-cancel" onClick={onClose}>Cancel</button>
      </div>
    </div>
  );
}

const IS_DEMO      = window.IS_DEMO;
const IS_TEAM_VIEW = window.IS_TEAM_VIEW;
const TEAM_TOKEN   = window.TEAM_TOKEN;
const MEMBER_KEY   = window.MEMBER_KEY || '';

// ── API helper ────────────────────────────────────────────────────────────────
const API_URL = (window.APP_BASE || '') + '/api.php';

async function api(action, params = {}, method = 'GET') {
  if (IS_DEMO && window._mockApi) return window._mockApi(action, params, method);
  let url = `${API_URL}?action=${action}`;
  const opts = { headers: { 'Content-Type': 'application/json' } };
  if (method === 'POST') {
    opts.method = 'POST';
    opts.body   = JSON.stringify(params);
  } else if (Object.keys(params).length) {
    url += '&' + new URLSearchParams(params).toString();
  }
  const res  = await fetch(url, opts);
  const data = await res.json();
  if (!res.ok) throw new Error(data.error || 'Request failed');
  return data;
}

// ── Routing ───────────────────────────────────────────────────────────────────
function getRouteFromPath() {
  const hash  = window.location.hash.replace(/^#/, '') || '/';
  const match = hash.match(/^\/team\/([a-f0-9]{6})\/?([a-z]+)?$/);
  if (match) return { view: 'team', teamToken: match[1], tab: match[2] || 'sprints' };
  return { view: 'list', teamToken: null, tab: 'sprints' };
}

function pushRoute(view, teamToken = null, tab = 'sprints') {
  const hash = view === 'team' && teamToken ? `/team/${teamToken}/${tab}` : '/';
  window.location.hash = hash;
}

function replaceRoute(view, teamToken = null, tab = 'sprints') {
  const hash = view === 'team' && teamToken ? `/team/${teamToken}/${tab}` : '/';
  const url  = window.location.href.split('#')[0] + '#' + hash;
  window.history.replaceState(null, '', url);
}

// ── Helpers ───────────────────────────────────────────────────────────────────
function previewSprintName(prefix, useYear, yearFmt, numFmt, year, num) {
  const p = prefix || 'Sprint';
  const n = numFmt === 'xx' ? String(num || 1).padStart(2, '0') : String(num || 1);
  if (!useYear) return `${p} ${n}`;
  const y = yearFmt === 'yy' ? String(year || new Date().getFullYear()).slice(-2) : String(year || new Date().getFullYear());
  return `${p} ${y}.${n}`;
}

function halfDayOptions(max) {
  const opts = [];
  for (let v = 0; v <= max; v += 0.5) opts.push(v);
  return opts;
}

function formatSyncAge(syncedAt) {
  const diff = Math.floor((Date.now() - new Date(syncedAt).getTime()) / 1000);
  if (diff < 60)    return 'just now';
  if (diff < 3600)  return `${Math.floor(diff / 60)} minutes ago`;
  if (diff < 86400) return `${Math.floor(diff / 3600)} hours ago`;
  return `${Math.floor(diff / 86400)} days ago`;
}

function safeUrl(url) {
  if (!url) return null;
  try { const u = new URL(url); return (u.protocol === 'http:' || u.protocol === 'https:') ? url : null; }
  catch { return null; }
}

function fmtPct(val) { return `${Math.round(val)}%`; }

// wide: 300px popup (for multi-line help); below: opens under the icon instead of above.
function Tip({ text, children, wide = false, below = false }) {
  const [pos, setPos] = useState(null);
  const ref = useRef(null);
  const pointerType = useRef('mouse');
  function show() {
    if (!ref.current) return;
    const r = ref.current.getBoundingClientRect();
    const half = (wide ? 300 : 230) / 2 + 8; // keep the popup inside the viewport
    const left = Math.min(Math.max(r.left + r.width / 2, half), document.documentElement.clientWidth - half);
    setPos({ top: below ? r.bottom : r.top, left });
  }
  // Touch: open/close on tap, close on any outside tap or scroll. Mouse keeps hover behaviour.
  useEffect(() => {
    if (!pos || pointerType.current === 'mouse') return;
    const close = e => { if (!ref.current?.contains(e.target)) setPos(null); };
    const hide  = () => setPos(null);
    document.addEventListener('pointerdown', close);
    window.addEventListener('scroll', hide, true);
    return () => { document.removeEventListener('pointerdown', close); window.removeEventListener('scroll', hide, true); };
  }, [pos]);
  return (
    <span ref={ref} className="col-tip-wrap"
      onPointerDown={e => { pointerType.current = e.pointerType; }}
      onPointerEnter={e => { if (e.pointerType === 'mouse') { pointerType.current = 'mouse'; show(); } }}
      onPointerLeave={e => { if (e.pointerType === 'mouse') setPos(null); }}
      onClick={e => { if (pointerType.current !== 'mouse') { e.stopPropagation(); pos ? setPos(null) : show(); } }}>
      {children ?? <span className="col-tip">?</span>}
      {pos && (
        <div className={`col-tip-popup${wide ? ' wide' : ''}${below ? ' below' : ''}`} style={{ top: pos.top, left: pos.left }}>
          {text}
        </div>
      )}
    </span>
  );
}

function capacityGauge(planned, capacity) {
  if (planned == null || capacity == null || capacity === 0) return null;
  const ratio = planned / capacity;
  if (ratio < 0.85)  return { color: 'var(--danger)',  label: 'Significantly under', pct: Math.round(ratio * 100) };
  if (ratio < 0.95)  return { color: 'var(--warning)', label: 'Slightly under',       pct: Math.round(ratio * 100) };
  if (ratio <= 1.05) return { color: 'var(--success)', label: 'Good commitment',      pct: Math.round(ratio * 100) };
  if (ratio <= 1.15) return { color: 'var(--warning)', label: 'Slightly over',        pct: Math.round(ratio * 100) };
  return                    { color: 'var(--danger)',  label: 'Significantly over',   pct: Math.round(ratio * 100) };
}

function completionColor(pct) {
  if (pct > 130) return 'var(--danger)';
  if (pct > 110) return 'var(--warning)';
  if (pct >= 90) return 'var(--success)';
  if (pct >= 70) return 'var(--warning)';
  return 'var(--danger)';
}

// ── LoginPage ─────────────────────────────────────────────────────────────────
function LoginPage({ onLogin, theme, onThemeToggle }) {
  const [username, setUsername] = useState(IS_DEMO ? 'demo' : '');
  const [password, setPassword] = useState(IS_DEMO ? 'demo' : '');
  const [error, setError]       = useState('');
  const [loading, setLoading]   = useState(false);

  async function handleSubmit(e) {
    e.preventDefault();
    setLoading(true); setError('');
    try { const r = await api('login', { username, password }, 'POST'); onLogin(r.username || username); }
    catch (err) { setError(err.message); }
    finally { setLoading(false); }
  }

  return (
    <div className="login-wrap">
      <div style={{ position: 'fixed', top: 16, right: 20 }}>
        <button className="theme-toggle" onClick={onThemeToggle}>{theme === 'dark' ? '☀ Light' : '◑ Dark'}</button>
      </div>
      <div className="login-box">
        <div className="login-logo">PACE</div>
        <div className="login-sub">Planning And Capacity Engine</div>
        {error && <div className="login-error">{error}</div>}
        <form onSubmit={handleSubmit}>
          <div className="form-group">
            <label className="form-label">Username</label>
            <input className="form-input" value={username} onChange={e => setUsername(e.target.value)} autoFocus />
          </div>
          <div className="form-group">
            <label className="form-label">Password</label>
            <input className="form-input" type="password" value={password} onChange={e => setPassword(e.target.value)} />
          </div>
          <button className="btn btn-primary" style={{ width: '100%', marginTop: 8 }} disabled={loading}>
            {loading ? 'Signing in…' : 'Sign in'}
          </button>
        </form>
      </div>
    </div>
  );
}

// ── AuthModal ─────────────────────────────────────────────────────────────────
function AuthModal({ urlToken, onSuccess, onClose }) {
  const [mode, setMode]         = useState('member');
  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError]       = useState('');
  const [loading, setLoading]   = useState(false);

  useEffect(() => {
    const onKey = e => { if (e.key === 'Escape') onClose(); };
    document.addEventListener('keydown', onKey);
    return () => document.removeEventListener('keydown', onKey);
  }, []);

  function switchMode(m) { setMode(m); setError(''); setPassword(''); }

  async function handleSubmit(e) {
    e.preventDefault();
    setLoading(true); setError('');
    try {
      if (mode === 'user') {
        await api('login', { username, password }, 'POST');
        onSuccess('user', username);
      } else {
        await api('member_login', { url_token: urlToken, password }, 'POST');
        onSuccess('member');
      }
    } catch (err) { setError(err.message); setLoading(false); }
  }

  return (
    <div className="modal-overlay" onClick={e => e.target === e.currentTarget && onClose()}>
      <div className="modal" style={{ maxWidth: 360 }}>
        <div className="modal-header">
          <div className="modal-title">Log in</div>
          <button className="modal-close" onClick={onClose}>×</button>
        </div>
        <div className="modal-body">
          <div className="auth-mode-toggle">
            <button type="button" className={`auth-mode-btn${mode === 'member' ? ' active' : ''}`} onClick={() => switchMode('member')}>Team Member</button>
            <button type="button" className={`auth-mode-btn${mode === 'user' ? ' active' : ''}`} onClick={() => switchMode('user')}>Owner</button>
          </div>
          {error && <div className="login-error">{error}</div>}
          <form onSubmit={handleSubmit}>
            {mode === 'user' && (
              <div className="form-group">
                <label className="form-label">Username</label>
                <input className="form-input" value={username} onChange={e => setUsername(e.target.value)} autoFocus />
              </div>
            )}
            <div className="form-group">
              <label className="form-label">Password</label>
              <input className="form-input" type="password" value={password} onChange={e => setPassword(e.target.value)} autoFocus={mode === 'member'} />
            </div>
            <button className="btn btn-primary" type="submit" disabled={loading} style={{ width: '100%', marginTop: 8 }}>
              {loading ? 'Logging in…' : 'Log in'}
            </button>
          </form>
        </div>
      </div>
    </div>
  );
}

// ── DeleteConfirmModal ────────────────────────────────────────────────────────
function DeleteConfirmModal({ title, body, onConfirm, onClose }) {
  const [val, setVal] = useState('');
  useEffect(() => {
    const onKey = e => { if (e.key === 'Escape') onClose(); };
    document.addEventListener('keydown', onKey);
    return () => document.removeEventListener('keydown', onKey);
  }, []);
  return (
    <div className="modal-overlay">
      <div className="modal" style={{ maxWidth: 400 }}>
        <div className="modal-header">
          <div className="modal-title">{title}</div>
          <button className="modal-close" onClick={onClose}>×</button>
        </div>
        <div className="modal-body">
          <p style={{ color: 'var(--text-dim)', marginBottom: 16 }}>{body} Type <strong>DELETE</strong> to confirm.</p>
          <input className="form-input" value={val} onChange={e => setVal(e.target.value)} placeholder="DELETE" />
          <div className="modal-actions">
            <button className="btn btn-ghost" onClick={onClose}>Cancel</button>
            <button className="btn btn-danger" onClick={onConfirm} disabled={val !== 'DELETE'}>Delete</button>
          </div>
        </div>
      </div>
    </div>
  );
}

// ── TeamModal ─────────────────────────────────────────────────────────────────
function TeamModal({ team, hasCompletedSprints, onSave, onClose }) {
  const editing = !!team;
  const locked  = editing && !!hasCompletedSprints;
  const curYear = new Date().getFullYear();

  const [mode, setMode] = useState(team?.jira_connected ? 'jira' : 'manual');

  const [form, setForm] = useState(team ? {
    ...team,
    use_year:  !!team.use_year,
    use_dates: !!team.cadence_start_date,
  } : {
    team_name: '', link1_url: '', link1_text: '', link2_url: '', link2_text: '',
    sprint_prefix: 'Sprint', use_year: true, year_format: 'yyyy', number_format: 'xx',
    sprint_duration_weeks: 2, cadence_start_date: '', use_dates: false,
    starting_sprint_year: curYear, starting_sprint_number: 1,
    velocity_window: 5,
    jira_domain: '', jira_email: '', jira_token: '', jira_board_id: '',
    jira_import_count: 5,
  });

  const [saving, setSaving]       = useState(false);
  const [savingMsg, setSavingMsg] = useState('Saving…');
  const [error, setError]         = useState('');
  const [jiraTestStatus, setJiraTestStatus] = useState('idle');
  const [jiraTestResult, setJiraTestResult] = useState(null);
  const [jiraTestError, setJiraTestError]   = useState('');

  const set = (k, v) => setForm(f => ({ ...f, [k]: v }));

  // Sprint name options — manual mode only
  const sprintOptions = useMemo(() => {
    const dur = Math.max(1, parseInt(form.sprint_duration_weeks) || 2);
    const perYear = Math.floor(52 / dur);
    if (!form.use_year) {
      return Array.from({ length: 52 }, (_, i) => ({
        value: `0:${i + 1}`,
        label: previewSprintName(form.sprint_prefix, false, form.year_format, form.number_format, null, i + 1),
        year: null, num: i + 1,
      }));
    }
    const years = [curYear - 1, curYear, curYear + 1];
    return years.flatMap(year =>
      Array.from({ length: perYear }, (_, i) => ({
        value: `${year}:${i + 1}`,
        label: previewSprintName(form.sprint_prefix, true, form.year_format, form.number_format, year, i + 1),
        year, num: i + 1,
      }))
    );
  }, [form.sprint_prefix, form.use_year, form.year_format, form.number_format, form.sprint_duration_weeks]);

  const sprintGroups = useMemo(() => {
    if (!form.use_year) return null;
    const g = {};
    sprintOptions.forEach(o => { (g[o.year] = g[o.year] || []).push(o); });
    return Object.entries(g).sort(([a], [b]) => Number(a) - Number(b));
  }, [sprintOptions, form.use_year]);

  const selectedVal = form.use_year
    ? `${form.starting_sprint_year || curYear}:${form.starting_sprint_number || 1}`
    : `0:${form.starting_sprint_number || 1}`;

  function handleSprintSelect(val) {
    const [yearStr, numStr] = val.split(':');
    set('starting_sprint_number', parseInt(numStr));
    if (form.use_year) set('starting_sprint_year', parseInt(yearStr));
  }

  const previewIdx    = form.use_year ? sprintOptions.findIndex(o => o.year === curYear) : 0;
  const previewLabels = sprintOptions.slice(Math.max(0, previewIdx), Math.max(0, previewIdx) + 2).map(o => o.label);

  async function handleTestJira() {
    setJiraTestStatus('testing');
    try {
      const result = await api('test_jira_connection', {
        domain:   form.jira_domain,
        email:    form.jira_email,
        token:    form.jira_token,
        board_id: String(form.jira_board_id),
      }, 'POST');
      setJiraTestResult(result);
      setJiraTestStatus('ok');
      if (mode === 'jira' && !editing) set('team_name', result.board_name);
    } catch (err) {
      setJiraTestError(err.message);
      setJiraTestStatus('error');
    }
  }

  async function handleSave() {
    setError('');
    if (!form.team_name || !form.sprint_duration_weeks) { setError('Team name and sprint duration are required.'); return; }

    if (mode === 'manual') {
      setSaving(true); setSavingMsg('Saving…');
      try {
        const payload = { ...form };
        if (!form.use_dates) payload.cadence_start_date = '';
        const action = editing ? 'update_team' : 'create_team';
        const result = await api(action, { ...payload, id: team?.id }, 'POST');
        onSave(result.id || team?.id);
      } catch (err) { setError(err.message); }
      finally { setSaving(false); }
      return;
    }

    // Jira mode — edit (shared fields + sprint duration + credentials)
    if (editing) {
      if (!form.jira_domain || !form.jira_email || !form.jira_board_id) {
        setError('Jira domain, email, and board ID are required.'); return;
      }
      setSaving(true); setSavingMsg('Saving…');
      try {
        await api('update_team', { ...form, id: team.id }, 'POST');
        await api('save_jira_connection', {
          id:       team.id,
          domain:   form.jira_domain,
          email:    form.jira_email,
          token:    form.jira_token || '',
          board_id: String(form.jira_board_id),
        }, 'POST');
        onSave(team.id);
      } catch (err) { setError(err.message); }
      finally { setSaving(false); }
      return;
    }

    // Jira mode — create
    if (!form.jira_domain || !form.jira_email || !form.jira_token || !form.jira_board_id) {
      setError('All Jira connection fields are required.'); return;
    }
    if (isNaN(parseInt(form.jira_board_id, 10))) { setError('Board ID must be a number.'); return; }
    if (jiraTestStatus !== 'ok') { setError('Please test the Jira connection before saving.'); return; }

    setSaving(true);
    let createdId = null;

    try {
      setSavingMsg('Creating team…');
      const result = await api('create_team', {
        ...form,
        jira_mode:              true,
        starting_sprint_number: 1,
        starting_sprint_year:   null,
        sprint_prefix:          'Sprint',
        use_year:               0,
        number_format:          'xx',
      }, 'POST');
      createdId = result.id;
    } catch (err) {
      setError(err.message);
      setSaving(false);
      return;
    }

    try {
      setSavingMsg('Saving Jira connection…');
      await api('save_jira_connection', {
        id:       createdId,
        domain:   form.jira_domain,
        email:    form.jira_email,
        token:    form.jira_token,
        board_id: String(form.jira_board_id),
      }, 'POST');
    } catch (err) {
      await api('delete_team', { id: createdId }, 'POST').catch(() => {});
      setError(err.message);
      setSaving(false);
      return;
    }

    try {
      setSavingMsg('Importing sprint history from Jira…');
      await api('sync_jira', {
        id:           createdId,
        import_count: form.jira_import_count || 5,
      }, 'POST');
    } catch (err) {
      setError('Team created but sprint import failed. Open the team and use the Sync button to retry.');
      setSaving(false);
      return;
    }

    onSave(createdId);
    setSaving(false);
  }

  useEffect(() => {
    const onKey = e => { if (e.key === 'Escape') onClose(); };
    document.addEventListener('keydown', onKey);
    return () => document.removeEventListener('keydown', onKey);
  }, []);

  const velocityWindowField = (
    <div className="form-group">
      <label className="form-label">Velocity Average Window</label>
      <div className="chart-window-toggle" style={{ marginTop: 4 }}>
        {[[5,'5'],[7,'7'],[12,'12'],[0,'All']].map(([w, label]) => (
          <button key={w} type="button" className={`chart-window-btn${form.velocity_window === w ? ' active' : ''}`} onClick={() => set('velocity_window', w)}>{label}</button>
        ))}
      </div>
      <div className="form-hint" style={{ marginTop: 6 }}>Number of past sprints used to compute capacity. Default: 5</div>
    </div>
  );

  const sprintDurationField = (
    <div className="form-group">
      <label className="form-label">Sprint Duration (weeks) <span className="required">*</span></label>
      <input className="form-input" type="number" min="1" max="8"
        value={form.sprint_duration_weeks}
        onChange={e => set('sprint_duration_weeks', e.target.value)}
        placeholder="e.g. 2" />
      {mode === 'jira' && <div className="form-hint">Used as fallback when Jira sprint dates are unavailable.</div>}
    </div>
  );

  return (
    <div className="modal-overlay modal-overlay-full">
      <div className="modal modal-full">
        <div className="modal-header">
          <div className="modal-title">{editing ? 'Edit Team' : 'New Team'}</div>
          <button className="modal-close" onClick={onClose}>×</button>
        </div>
        <div className="modal-body">

          {/* Mode toggle */}
          <div style={{ display: 'flex', gap: 8, marginBottom: 20 }}>
            {['manual', 'jira'].map(m => (
              <button key={m} type="button"
                className={mode === m ? 'btn btn-primary btn-sm' : 'btn btn-ghost btn-sm'}
                onClick={() => !editing && setMode(m)}
                disabled={editing}
                style={{ flex: 1 }}>
                {m === 'manual' ? '⚙ Manual' : '🔗 Connect to Jira'}
              </button>
            ))}
          </div>

          {/* Jira connection — create mode only, shown above links */}
          {mode === 'jira' && !editing && (<>
            <div className="form-section-title">Jira Connection</div>
            <div className="form-group">
              <label className="form-label">Jira Domain <span className="required">*</span></label>
              <input className="form-input" value={form.jira_domain || ''}
                onChange={e => { set('jira_domain', e.target.value); setJiraTestStatus('idle'); }}
                placeholder="yourcompany.atlassian.net" />
              <div className="form-hint">No https:// — just the domain</div>
            </div>
            <div className="form-row">
              <div className="form-group">
                <label className="form-label">Jira Email <span className="required">*</span></label>
                <input className="form-input" value={form.jira_email || ''}
                  onChange={e => { set('jira_email', e.target.value); setJiraTestStatus('idle'); }}
                  placeholder="your@email.com" />
              </div>
              <div className="form-group">
                <label className="form-label">API Token <span className="required">*</span></label>
                <input className="form-input" type="password" value={form.jira_token || ''}
                  onChange={e => { set('jira_token', e.target.value); setJiraTestStatus('idle'); }}
                  placeholder="Your Atlassian API token" />
              </div>
            </div>
            <div className="form-row">
              <div className="form-group">
                <label className="form-label">Board ID <span className="required">*</span></label>
                <input className="form-input" value={form.jira_board_id || ''}
                  onChange={e => { set('jira_board_id', e.target.value); setJiraTestStatus('idle'); }}
                  placeholder="e.g. 35" />
                <div className="form-hint">Number at the end of your board URL</div>
              </div>
              <div className="form-group">
                <label className="form-label">Sprints to Import</label>
                <select className="form-input" value={form.jira_import_count || 5}
                  onChange={e => set('jira_import_count', parseInt(e.target.value))}>
                  <option value={5}>Last 5 sprints</option>
                  <option value={10}>Last 10 sprints</option>
                  <option value={20}>Last 20 sprints</option>
                  <option value={999}>All sprints</option>
                </select>
              </div>
            </div>
            <div style={{ display: 'flex', alignItems: 'center', gap: 12, marginTop: 4 }}>
              <button type="button" className="btn btn-ghost btn-sm"
                disabled={jiraTestStatus === 'testing'}
                onClick={handleTestJira}>
                {jiraTestStatus === 'testing' ? 'Testing…' : 'Test Connection'}
              </button>
              {jiraTestStatus === 'ok' && (
                <span style={{ fontSize: 12, color: 'var(--success)' }}>
                  ✓ Connected — {jiraTestResult.sprint_count} sprints found, SP field: {jiraTestResult.sp_field}
                </span>
              )}
              {jiraTestStatus === 'error' && (
                <span style={{ fontSize: 12, color: 'var(--danger)' }}>{jiraTestError}</span>
              )}
            </div>
            {jiraTestStatus === 'ok' && form.team_name && (
              <div style={{ fontSize: 12, color: 'var(--text-dim)', marginTop: 8 }}>
                Team name: <strong>{form.team_name}</strong>
              </div>
            )}
            <div style={{ marginTop: 16, marginBottom: 4, borderTop: '1px solid var(--border)', paddingTop: 16 }}></div>
          </>)}

          {/* Shared fields */}
          {(mode !== 'jira' || editing) && (
            <div className="form-group">
              <label className="form-label">Team Name <span className="required">*</span></label>
              <input className="form-input" maxLength={100} value={form.team_name}
                onChange={e => set('team_name', e.target.value)} placeholder="e.g. Team Phoenix" />
            </div>
          )}
          <div className="form-row">
            <div className="form-group">
              <label className="form-label">Link 1 URL</label>
              <input className="form-input" value={form.link1_url || ''} onChange={e => set('link1_url', e.target.value)} placeholder="https://…" />
            </div>
            <div className="form-group">
              <label className="form-label">Link 1 Text</label>
              <input className="form-input" maxLength={60} value={form.link1_text || ''} onChange={e => set('link1_text', e.target.value)} placeholder="e.g. JIRA Backlog" />
            </div>
          </div>
          <div className="form-row">
            <div className="form-group">
              <label className="form-label">Link 2 URL</label>
              <input className="form-input" value={form.link2_url || ''} onChange={e => set('link2_url', e.target.value)} placeholder="https://…" />
            </div>
            <div className="form-group">
              <label className="form-label">Link 2 Text</label>
              <input className="form-input" maxLength={60} value={form.link2_text || ''} onChange={e => set('link2_text', e.target.value)} placeholder="e.g. Confluence Page" />
            </div>
          </div>

          {/* ── Manual mode ─────────────────────────────────────────────────── */}
          {mode === 'manual' && (<>
            {locked ? (<>

              <div className="form-section-title">Sprint Settings</div>
              {velocityWindowField}

              <div className="form-section-title" style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <span>Sprint Configuration</span>
                <span style={{ fontSize: 11, color: 'var(--warning)', fontWeight: 400, letterSpacing: 0 }}>Locked after first completed sprint</span>
              </div>
              <fieldset disabled style={{ border: 'none', padding: 0, opacity: 0.5 }}>
                <div className="form-row">
                  <div className="form-group">
                    <label className="form-label">Prefix</label>
                    <input className="form-input" value={form.sprint_prefix} readOnly />
                  </div>
                  <div className="form-group">
                    <label className="form-label">Sprint Duration (weeks)</label>
                    <input className="form-input" value={form.sprint_duration_weeks} readOnly />
                  </div>
                </div>
                <div className="form-row">
                  <div className="form-group">
                    <label className="form-label">Number Format</label>
                    <input className="form-input" value={form.number_format === 'xx' ? '01, 02 … (leading zero)' : '1, 2 … (no leading zero)'} readOnly />
                  </div>
                  {form.use_year && (
                    <div className="form-group">
                      <label className="form-label">Year Format</label>
                      <input className="form-input" value={form.year_format === 'yy' ? '26 (2 digits)' : '2026 (4 digits)'} readOnly />
                    </div>
                  )}
                </div>
                <div className="form-group">
                  <label className="form-label">Starting Sprint</label>
                  <input className="form-input" value={previewLabels[0] || '—'} readOnly />
                </div>
                {form.use_dates && (
                  <div className="form-group">
                    <label className="form-label">Cadence Start Date</label>
                    <input className="form-input" type="date" value={form.cadence_start_date || ''} readOnly />
                  </div>
                )}
              </fieldset>

            </>) : (<>

              <div className="form-section-title">Sprint Naming</div>
              <div className="form-row">
                <div className="form-group">
                  <label className="form-label">Prefix</label>
                  <input className="form-input" maxLength={100} value={form.sprint_prefix} onChange={e => set('sprint_prefix', e.target.value)} placeholder="Sprint" />
                </div>
                <div className="form-group">
                  <label className="form-label">Number Format</label>
                  <select className="form-input" value={form.number_format} onChange={e => set('number_format', e.target.value)}>
                    <option value="xx">01, 02, 03 (leading zero)</option>
                    <option value="x">1, 2, 3 (no leading zero)</option>
                  </select>
                </div>
              </div>
              <div className="form-row">
                <div className="form-group">
                  <label className="form-checkbox">
                    <input type="checkbox" checked={!!form.use_year} onChange={e => set('use_year', e.target.checked)} />
                    Include year in sprint name
                  </label>
                </div>
                {form.use_year && (
                  <div className="form-group">
                    <label className="form-label">Year Format</label>
                    <select className="form-input" value={form.year_format || 'yyyy'} onChange={e => set('year_format', e.target.value)}>
                      <option value="yyyy">2026 (4 digits)</option>
                      <option value="yy">26 (2 digits)</option>
                    </select>
                  </div>
                )}
              </div>
              <div className="sprint-preview">Preview: {previewLabels.join(', ')}, …</div>

              <div className="form-section-title">Sprint Settings</div>
              <div className="form-row">
                {sprintDurationField}
                {velocityWindowField}
              </div>

              <div className="form-section-title">Starting Sprint</div>
              <div className="form-group">
                <label className="form-label">First Sprint to Track <span className="required">*</span></label>
                <select className="form-input" value={selectedVal} onChange={e => handleSprintSelect(e.target.value)}>
                  {sprintGroups
                    ? sprintGroups.map(([year, opts]) => (
                        <optgroup key={year} label={String(year)}>
                          {opts.map(o => <option key={o.value} value={o.value}>{o.label}</option>)}
                        </optgroup>
                      ))
                    : sprintOptions.map(o => <option key={o.value} value={o.value}>{o.label}</option>)
                  }
                </select>
              </div>

              <div className="form-section-title">Sprint Dates (optional)</div>
              <div className="form-group" style={{ marginBottom: form.use_dates ? 16 : 0 }}>
                <label className="form-checkbox">
                  <input type="checkbox" checked={!!form.use_dates} onChange={e => set('use_dates', e.target.checked)} />
                  Show sprint dates
                </label>
                <div className="form-hint">Requires cadence start date. Shows dates in sprint table.</div>
              </div>
              {form.use_dates && (
                <div className="form-group">
                  <label className="form-label">Team Cadence Start Date</label>
                  <input className="form-input" type="date" value={form.cadence_start_date || ''} onChange={e => set('cadence_start_date', e.target.value)} />
                  <div className="form-hint">Date of sprint #1 for this team</div>
                </div>
              )}

            </>)}
          </>)}

          {/* ── Jira mode ───────────────────────────────────────────────────── */}
          {mode === 'jira' && (<>
            <div className="form-section-title">Sprint Settings</div>
            <div className="form-row">
              {sprintDurationField}
              {velocityWindowField}
            </div>

            {editing && (<>
            <div className="form-section-title">Jira Connection</div>
              <div className="form-group">
                <label className="form-label">Jira Domain <span className="required">*</span></label>
                <input className="form-input" value={form.jira_domain || ''}
                  onChange={e => { set('jira_domain', e.target.value); setJiraTestStatus('idle'); }}
                  placeholder="yourcompany.atlassian.net" />
                <div className="form-hint">No https:// — just the domain</div>
              </div>
              <div className="form-row">
                <div className="form-group">
                  <label className="form-label">Jira Email <span className="required">*</span></label>
                  <input className="form-input" value={form.jira_email || ''}
                    onChange={e => { set('jira_email', e.target.value); setJiraTestStatus('idle'); }}
                    placeholder="your@email.com" />
                </div>
                <div className="form-group">
                  <label className="form-label">API Token</label>
                  <input className="form-input" type="password" value={form.jira_token || ''}
                    onChange={e => { set('jira_token', e.target.value); setJiraTestStatus('idle'); }}
                    placeholder="Leave blank to keep existing" />
                </div>
              </div>
              <div className="form-row">
                <div className="form-group">
                  <label className="form-label">Board ID <span className="required">*</span></label>
                  <input className="form-input" value={form.jira_board_id || ''}
                    onChange={e => { set('jira_board_id', e.target.value); setJiraTestStatus('idle'); }}
                    placeholder="e.g. 35" />
                  <div className="form-hint">Number at the end of your board URL</div>
                </div>
                <div className="form-group" style={{ display: 'flex', alignItems: 'flex-end', paddingBottom: 2 }}>
                  <button type="button" className="btn btn-ghost btn-sm"
                    disabled={jiraTestStatus === 'testing'}
                    onClick={handleTestJira}>
                    {jiraTestStatus === 'testing' ? 'Testing…' : 'Test Connection'}
                  </button>
                </div>
              </div>
              {jiraTestStatus === 'ok' && (
                <div style={{ fontSize: 12, color: 'var(--success)', marginTop: 4 }}>
                  ✓ Connected — {jiraTestResult.sprint_count} sprints found, SP field: {jiraTestResult.sp_field}
                </div>
              )}
              {jiraTestStatus === 'error' && (
                <div style={{ fontSize: 12, color: 'var(--danger)', marginTop: 4 }}>{jiraTestError}</div>
              )}
            </>)}
          </>)}

        </div>
        <div className="modal-footer" style={{ flexDirection: 'column', alignItems: 'stretch', gap: 0 }}>
          {error && <div className="error-msg" style={{ marginBottom: 12 }}>{error}</div>}
          <div style={{ display: 'flex', justifyContent: 'flex-end', gap: 8 }}>
            <button className="btn btn-ghost" onClick={onClose}>Cancel</button>
            {mode === 'jira' && !editing && jiraTestStatus !== 'ok' ? (
              <span title="Run a successful Test Connection before creating the team"
                style={{ display: 'inline-block', cursor: 'not-allowed' }}>
                <button className="btn btn-primary" disabled style={{ pointerEvents: 'none' }}>
                  Create &amp; Import
                </button>
              </span>
            ) : (
              <button className="btn btn-primary" onClick={handleSave} disabled={saving}>
                {saving ? savingMsg : editing ? 'Save Changes' : mode === 'jira' ? 'Create & Import' : 'Create Team'}
              </button>
            )}
          </div>
        </div>
      </div>
    </div>
  );
}

// ── StartSprintModal ──────────────────────────────────────────────────────────
function StartSprintModal({ sprintName, currentNotes, onSave, onClose }) {
  const [plannedPoints, setPlannedPoints] = useState('');
  const [notes, setNotes]   = useState(currentNotes || '');
  const [saving, setSaving] = useState(false);
  const [error, setError]   = useState('');

  useEffect(() => {
    const onKey = e => { if (e.key === 'Escape') onClose(); };
    document.addEventListener('keydown', onKey);
    return () => document.removeEventListener('keydown', onKey);
  }, []);

  async function handleSave() {
    if (!plannedPoints || parseInt(plannedPoints) < 1) { setError('Planned points are required.'); return; }
    setSaving(true);
    try { await onSave(parseInt(plannedPoints), notes); }
    catch (err) { setError(err.message); setSaving(false); }
  }

  return (
    <div className="modal-overlay">
      <div className="modal" style={{ maxWidth: 400 }}>
        <div className="modal-header">
          <div className="modal-title">Start {sprintName}</div>
          <button className="modal-close" onClick={onClose}>×</button>
        </div>
        <div className="modal-body">
          {error && <div className="error-msg" style={{ marginBottom: 16 }}>{error}</div>}
          <div className="form-group">
            <label className="form-label">Planned Story Points <span className="required">*</span></label>
            <input className="form-input" type="number" min="1" value={plannedPoints} onChange={e => setPlannedPoints(e.target.value)} placeholder="e.g. 42" autoFocus />
            <div className="form-hint">This locks the sprint's capacity and availability in the database.</div>
          </div>
          <div className="form-group">
            <label className="form-label">Sprint Notes</label>
            <textarea className="form-input" rows={3} style={{ resize: 'vertical' }} value={notes} onChange={e => setNotes(e.target.value)} placeholder="Optional notes for this sprint…" />
          </div>
          <div className="modal-actions">
            <button className="btn btn-ghost" onClick={onClose}>Cancel</button>
            <button className="btn btn-primary" onClick={handleSave} disabled={saving}>{saving ? 'Starting…' : 'Start Sprint'}</button>
          </div>
        </div>
      </div>
    </div>
  );
}

// ── CloseSprintModal ──────────────────────────────────────────────────────────
function CloseSprintModal({ sprintName, plannedPoints, currentNotes, onSave, onClose }) {
  const [velocity, setVelocity] = useState('');
  const [notes, setNotes]       = useState(currentNotes || '');
  const [saving, setSaving]     = useState(false);
  const [error, setError]       = useState('');

  useEffect(() => {
    const onKey = e => { if (e.key === 'Escape') onClose(); };
    document.addEventListener('keydown', onKey);
    return () => document.removeEventListener('keydown', onKey);
  }, []);

  async function handleSave() {
    if (!velocity || parseInt(velocity) < 0) { setError('Velocity is required.'); return; }
    setSaving(true);
    try { await onSave(parseInt(velocity), notes); }
    catch (err) { setError(err.message); setSaving(false); }
  }

  const completion = velocity && plannedPoints ? Math.round((parseInt(velocity) / parseInt(plannedPoints)) * 100) : null;

  return (
    <div className="modal-overlay">
      <div className="modal" style={{ maxWidth: 400 }}>
        <div className="modal-header">
          <div className="modal-title">Close {sprintName}</div>
          <button className="modal-close" onClick={onClose}>×</button>
        </div>
        <div className="modal-body">
          {error && <div className="error-msg" style={{ marginBottom: 16 }}>{error}</div>}
          <div className="form-group">
            <label className="form-label">Sprint Velocity (points delivered) <span className="required">*</span></label>
            <input className="form-input" type="number" min="0" value={velocity} onChange={e => setVelocity(e.target.value)} placeholder="e.g. 38" autoFocus />
          </div>
          <div style={{ fontSize: 13, color: 'var(--text-muted)', marginBottom: 8 }}>
            Completion:{' '}
            {completion !== null
              ? <strong style={{ color: completionColor(completion) }}>{completion}%</strong>
              : <span>—</span>
            }
            {' '}of {plannedPoints} planned
          </div>
          <div className="form-group">
            <label className="form-label">Sprint Notes</label>
            <textarea className="form-input" rows={3} style={{ resize: 'vertical' }} value={notes} onChange={e => setNotes(e.target.value)} placeholder="Optional notes for this sprint…" />
          </div>
          <div className="modal-actions">
            <button className="btn btn-ghost" onClick={onClose}>Cancel</button>
            <button className="btn btn-primary" onClick={handleSave} disabled={saving}>{saving ? 'Closing…' : 'Close Sprint'}</button>
          </div>
        </div>
      </div>
    </div>
  );
}

// ── Top-bar account controls (mirrors RAFT / CATS) ────────────────────────────
function ThemeButton({ theme, onToggle }) {
  const Icon = theme === 'dark' ? Sun : Moon;
  return (
    <button className="icon-btn" onClick={onToggle} title={theme === 'dark' ? 'Light mode' : 'Dark mode'}>
      <Icon size={16} />
    </button>
  );
}

// items: [{ label, icon, onClick }] shown above the theme / sign-out entries.
function UserMenu({ username, theme, onToggleTheme, onLogout, items = [] }) {
  const [open, setOpen] = useState(false);
  const ref = useRef(null);

  useEffect(() => {
    if (!open) return;
    const onDown = e => { if (ref.current && !ref.current.contains(e.target)) setOpen(false); };
    const onKey  = e => { if (e.key === 'Escape') setOpen(false); };
    document.addEventListener('mousedown', onDown);
    document.addEventListener('touchstart', onDown);
    document.addEventListener('keydown', onKey);
    return () => {
      document.removeEventListener('mousedown', onDown);
      document.removeEventListener('touchstart', onDown);
      document.removeEventListener('keydown', onKey);
    };
  }, [open]);

  const pick = fn => () => { setOpen(false); fn(); };
  const visibleItems = items.filter(Boolean);

  return (
    <div className="user-menu-wrap" ref={ref}>
      <button className={'user-chip' + (open ? ' open' : '')} onClick={() => setOpen(o => !o)}
        aria-haspopup="menu" aria-expanded={open}>
        {username || 'me'}
      </button>
      {open && (
        <div className="user-menu" role="menu">
          {visibleItems.length > 0 && <>
            {visibleItems.map(it => (
              <button key={it.label} className="user-menu-item" role="menuitem" onClick={pick(it.onClick)}>
                {it.icon} {it.label}
              </button>
            ))}
            <div className="user-menu-divider" />
          </>}
          <button className="user-menu-item" role="menuitem" onClick={pick(onToggleTheme)}>
            {theme === 'dark' ? <Sun size={14} /> : <Moon size={14} />}
            {theme === 'dark' ? 'Light Mode' : 'Dark Mode'}
          </button>
          <div className="user-menu-divider" />
          <button className="user-menu-item danger" role="menuitem" onClick={pick(onLogout)}>
            <LogOut size={14} /> Sign Out
          </button>
        </div>
      )}
    </div>
  );
}

// ── TopBar ────────────────────────────────────────────────────────────────────
// children: page actions; account: rightmost slot (theme icon, user menu, log in/out).
function TopBar({ showBack, backLabel, onBack, children, account }) {
  return (
    <div className="top-bar">
      <div className="top-bar-left">
        <div className="eyebrow hide-mobile">Planning And Capacity Engine</div>
        <h1>PACE</h1>
      </div>
      <div className="top-bar-right">
        {showBack && (
          <button className="btn btn-ghost btn-sm" onClick={onBack}
            style={{ display: 'inline-flex', alignItems: 'center', gap: 4 }}>
            <ArrowLeft size={15} /> {backLabel || 'Teams'}
          </button>
        )}
        {children}
        {account}
      </div>
    </div>
  );
}

// ── ConfirmModal ──────────────────────────────────────────────────────────────
function ConfirmModal({ title, body, confirmLabel = 'Confirm', onConfirm, onClose }) {
  const [busy, setBusy] = useState(false);
  useEffect(() => {
    const onKey = e => { if (e.key === 'Escape') onClose(); };
    document.addEventListener('keydown', onKey);
    return () => document.removeEventListener('keydown', onKey);
  }, []);
  async function handleConfirm() {
    setBusy(true);
    try { await onConfirm(); } finally { setBusy(false); }
  }
  return (
    <div className="modal-overlay" onClick={e => e.target === e.currentTarget && onClose()}>
      <div className="modal" style={{ maxWidth: 400 }}>
        <div className="modal-header">
          <div className="modal-title">{title}</div>
          <button className="modal-close" onClick={onClose}>×</button>
        </div>
        <div className="modal-body">
          <p style={{ color: 'var(--text-dim)' }}>{body}</p>
          <div className="modal-actions">
            <button className="btn btn-ghost" onClick={onClose}>Cancel</button>
            <button className="btn btn-danger" onClick={handleConfirm} disabled={busy}>{busy ? `${confirmLabel}…` : confirmLabel}</button>
          </div>
        </div>
      </div>
    </div>
  );
}

// ── TeamListPage ──────────────────────────────────────────────────────────────
function TeamListPage({ username, onOpen, onLogout, theme, onThemeToggle }) {
  const [teams, setTeams]     = useState([]);
  const [loading, setLoading] = useState(true);
  const [showModal, setShowModal]   = useState(false);
  const [deleteTarget, setDeleteTarget] = useState(null);

  useEffect(() => { loadTeams(); }, []);

  async function loadTeams() {
    try { const data = await api('get_teams'); setTeams(data); }
    finally { setLoading(false); }
  }

  async function handleDelete(id) {
    try { await api('delete_team', { id }, 'POST'); setDeleteTarget(null); loadTeams(); }
    catch (err) { alert(err.message); }
  }

  return (
    <>
      <TopBar account={IS_DEMO
        ? <ThemeButton theme={theme} onToggle={onThemeToggle} />
        : <UserMenu username={username} theme={theme} onToggleTheme={onThemeToggle} onLogout={onLogout} />}>
        {!IS_DEMO && <button className="btn btn-primary" onClick={() => setShowModal(true)}>+ New Team</button>}
      </TopBar>
      <div className="main">
        <div className="page-header"><div className="page-title">Teams</div></div>
        {loading ? (
          <div className="loading"><div className="spinner" /> Loading…</div>
        ) : teams.length === 0 ? (
          <div className="empty-state">
            <div className="empty-state-title">No teams yet</div>
            {!IS_DEMO && <p style={{ marginTop: 8 }}><span style={{ color: 'var(--accent)', cursor: 'pointer' }} onClick={() => setShowModal(true)}>Create your first team →</span></p>}
          </div>
        ) : (
          <div className="team-grid">
            {teams.map(t => (
              <div className="team-card" key={t.id} onClick={() => onOpen(t.url_token)}>
                <div className="team-card-name">{t.team_name}</div>
                <div className="team-card-meta">{t.current_sprint_name || 'No sprints yet'}</div>
                <div className="team-card-stats">
                  <div>
                    <div className="team-stat-label">Availability</div>
                    <div className="team-stat-value">{t.planned_avail_pct != null ? fmtPct(t.planned_avail_pct) : '—'}</div>
                  </div>
                  <div>
                    <div className="team-stat-label">Capacity</div>
                    <div className="team-stat-value">{t.planned_capacity != null ? Math.round(t.planned_capacity) : '—'}</div>
                  </div>
                </div>
                {!IS_DEMO && (
                  <div className="team-card-actions" onClick={e => e.stopPropagation()}>
                    <button className="btn btn-danger btn-sm" onClick={() => setDeleteTarget(t)}>Delete</button>
                  </div>
                )}
              </div>
            ))}
          </div>
        )}
      </div>
      {showModal && <TeamModal onSave={() => { setShowModal(false); loadTeams(); }} onClose={() => setShowModal(false)} />}
      {deleteTarget && (
        <DeleteConfirmModal
          title="Delete Team"
          body={`This will permanently delete ${deleteTarget.team_name} and all its data.`}
          onConfirm={() => handleDelete(deleteTarget.id)}
          onClose={() => setDeleteTarget(null)}
        />
      )}
    </>
  );
}

// ── SprintVelocityChart ───────────────────────────────────────────────────────
function SprintVelocityChart({ sprints, theme }) {
  const canvasRef = useRef(null);
  const chartRef  = useRef(null);

  // Mobile: chart starts collapsed and toggling it doesn't overwrite the desktop preference.
  const [open, setOpen] = useState(() => {
    if (isMobileNow()) return false;
    const v = localStorage.getItem('pace_vchart_open');
    return v === null ? true : v === '1';
  });
  const [win, setWin] = useState(() => {
    const v = parseInt(localStorage.getItem('pace_vchart_win') || '7');
    return isNaN(v) ? 7 : v;
  });

  const completed = useMemo(() =>
    sprints.filter(s => s.state === 'completed').sort((a, b) =>
      (a.jira_start_date && b.jira_start_date && a.jira_start_date.localeCompare(b.jira_start_date)) || a.id - b.id),
    [sprints]
  );

  const visible = useMemo(() =>
    win === 0 ? completed : completed.slice(-win),
    [completed, win]
  );

  useEffect(() => {
    if (!open || !canvasRef.current || visible.length === 0) {
      if (chartRef.current) { chartRef.current.destroy(); chartRef.current = null; }
      return;
    }
    if (chartRef.current) chartRef.current.destroy();

    const isLight     = theme === 'light';
    const tickColor   = isLight ? '#475569' : '#64748b';
    const gridColor   = isLight ? '#e2e8f0' : '#1c2030';
    const borderColor = isLight ? '#cbd5e1' : '#252a38';
    const tooltipBg   = isLight ? '#ffffff' : '#1c2030';
    const titleColor  = isLight ? '#0f172a' : '#e2e8f0';
    const bodyColor   = isLight ? '#334155' : '#94a3b8';
    const font        = 'ui-sans-serif, system-ui, sans-serif';

    const labels     = visible.map(s => s.sprint_name);
    const planned    = visible.map(s => s.planned_points ?? null);
    const velocity   = visible.map(s => s.velocity ?? null);
    const completion = visible.map(s =>
      s.planned_points && s.velocity != null
        ? Math.round((s.velocity / s.planned_points) * 100)
        : null
    );

    chartRef.current = new Chart(canvasRef.current, {
      type: 'bar',
      data: {
        labels,
        datasets: [
          {
            label: 'Planned',
            data: planned,
            backgroundColor: 'rgba(59,130,246,0.65)',
            borderColor: '#3b82f6',
            borderWidth: 1,
            borderRadius: 3,
            yAxisID: 'y',
          },
          {
            label: 'Velocity',
            data: velocity,
            backgroundColor: 'rgba(34,197,94,0.65)',
            borderColor: '#22c55e',
            borderWidth: 1,
            borderRadius: 3,
            yAxisID: 'y',
          },
          {
            label: 'Completion %',
            data: completion,
            type: 'line',
            borderColor: '#f59e0b',
            backgroundColor: 'transparent',
            borderWidth: 2,
            pointRadius: 4,
            pointHoverRadius: 6,
            pointBackgroundColor: '#f59e0b',
            tension: 0.1,
            fill: false,
            yAxisID: 'y1',
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { intersect: false, mode: 'index' },
        plugins: {
          legend: { display: false },
          tooltip: {
            backgroundColor: tooltipBg,
            borderColor,
            borderWidth: 1,
            titleColor,
            bodyColor,
            titleFont: { family: font, size: 11 },
            bodyFont:  { family: font, size: 12 },
            padding: 10,
            callbacks: {
              label: ctx => {
                const v = ctx.parsed.y;
                if (v === null) return null;
                return ctx.dataset.yAxisID === 'y1'
                  ? ` ${ctx.dataset.label}: ${v}%`
                  : ` ${ctx.dataset.label}: ${v} pts`;
              },
            },
          },
        },
        scales: {
          x: {
            ticks: { color: tickColor, font: { family: font, size: 10 }, maxRotation: 45, minRotation: 45 },
            grid:  { display: false },
            border: { color: borderColor },
          },
          y: {
            ticks: { color: tickColor, font: { family: font, size: 11 } },
            grid:  { color: gridColor },
            border: { color: borderColor },
            min: 0,
            title: { display: true, text: 'pts', color: tickColor, font: { family: font, size: 10 } },
          },
          y1: {
            position: 'right',
            ticks: {
              color: '#f59e0b',
              font: { family: font, size: 11 },
              callback: v => v + '%',
            },
            grid: { drawOnChartArea: false },
            border: { color: borderColor },
            min: 0,
            title: { display: true, text: '%', color: '#f59e0b', font: { family: font, size: 10 } },
          },
        },
      },
    });

    return () => { if (chartRef.current) { chartRef.current.destroy(); chartRef.current = null; } };
  }, [visible, open, theme]);

  function toggleOpen() {
    setOpen(v => {
      const next = !v;
      if (!isMobileNow()) localStorage.setItem('pace_vchart_open', next ? '1' : '0');
      return next;
    });
  }

  function changeWin(w) {
    setWin(w);
    localStorage.setItem('pace_vchart_win', String(w));
  }

  if (completed.length === 0) return null;

  return (
    <div style={{ marginBottom: 24 }}>
      <button className="chart-header-bar" onClick={toggleOpen} aria-expanded={open}>
        <span className="chart-collapse-btn">{open ? '▾' : '▸'}</span>
        <span className="chart-title">Velocity History</span>
      </button>
      {open && (
        <div className="chart-card">
          <div className="chart-footer">
            <div className="chart-legend">
              <span className="legend-item"><span className="legend-dot legend-planned"></span>Planned</span>
              <span className="legend-item"><span className="legend-dot legend-velocity"></span>Velocity</span>
              <span className="legend-item"><span className="legend-line legend-completion"></span>Completion %</span>
            </div>
            <div className="chart-window-toggle">
              {[[5,'Last 5'],[7,'Last 7'],[12,'Last 12'],[0,'All']].map(([w, label]) => (
                <button key={w} className={`chart-window-btn${win === w ? ' active' : ''}`} onClick={() => changeWin(w)}>
                  {label}
                </button>
              ))}
            </div>
          </div>
          <div className="chart-canvas-wrap">
            <canvas ref={canvasRef} />
          </div>
        </div>
      )}
    </div>
  );
}

// ── ShareModal ────────────────────────────────────────────────────────────────
function ShareModal({ team, onClose, onRegeneratePassword }) {
  const stakeholderUrl = `${window.location.origin}${window.location.pathname}?team=${team.url_token}`;
  const memberUrl = `${window.location.origin}${window.location.pathname}?team=${team.url_token}&key=${encodeURIComponent(team.member_password || '')}`;
  const [copied, setCopied] = useState(null);

  useEffect(() => {
    const onKey = e => { if (e.key === 'Escape') onClose(); };
    document.addEventListener('keydown', onKey);
    return () => document.removeEventListener('keydown', onKey);
  }, []);

  function copy(text, key) {
    const done = () => { setCopied(key); setTimeout(() => setCopied(null), 2000); };
    if (navigator.clipboard?.writeText) {
      navigator.clipboard.writeText(text).then(done).catch(() => fallbackCopy(text, done));
    } else {
      fallbackCopy(text, done);
    }
  }

  function fallbackCopy(text, done) {
    const ta = document.createElement('textarea');
    ta.value = text; ta.style.cssText = 'position:fixed;opacity:0';
    document.body.appendChild(ta); ta.select();
    try { document.execCommand('copy'); done(); } catch {}
    document.body.removeChild(ta);
  }

  return (
    <div className="modal-overlay">
      <div className="modal" style={{ maxWidth: 440 }}>
        <div className="modal-header">
          <div className="modal-title">Team Access</div>
          <button className="modal-close" onClick={onClose}>×</button>
        </div>
        <div className="modal-body">
          <div className="form-group">
            <label className="form-label" style={{ fontWeight: 600 }}>Stakeholder Link</label>
            <div className="form-hint" style={{ marginBottom: 6 }}>Read-only view of the sprints tab. No password required.</div>
            <div style={{ display: 'flex', gap: 8 }}>
              <input className="form-input" value={stakeholderUrl} readOnly style={{ fontSize: 12 }} />
              <button className="btn btn-ghost btn-sm" style={{ flexShrink: 0 }} onClick={() => copy(stakeholderUrl, 'stakeholder')}>{copied === 'stakeholder' ? 'Copied!' : 'Copy'}</button>
            </div>
          </div>
          <div style={{ borderTop: '1px solid var(--border)', margin: '16px 0' }} />
          <div className="form-group">
            <label className="form-label" style={{ fontWeight: 600 }}>Team Member Link</label>
            <div className="form-hint" style={{ marginBottom: 6 }}>Includes password — opens availability tab for editing.</div>
            <div style={{ display: 'flex', gap: 8 }}>
              <input className="form-input" value={memberUrl} readOnly style={{ fontSize: 12 }} />
              <button className="btn btn-ghost btn-sm" style={{ flexShrink: 0 }} onClick={() => copy(memberUrl, 'url')}>{copied === 'url' ? 'Copied!' : 'Copy'}</button>
            </div>
          </div>
          <div className="form-group">
            <label className="form-label">Team Password</label>
            <div style={{ display: 'flex', gap: 8 }}>
              <input className="form-input" value={team.member_password || ''} readOnly style={{ fontFamily: 'monospace', letterSpacing: '0.05em' }} />
              <button className="btn btn-ghost btn-sm" style={{ flexShrink: 0 }} onClick={() => copy(team.member_password, 'pwd')}>{copied === 'pwd' ? 'Copied!' : 'Copy'}</button>
            </div>
          </div>
          <div className="form-hint" style={{ marginBottom: 16 }}>Regenerating the password will break existing member links.</div>
          {!IS_DEMO && (
            <button className="btn btn-ghost btn-sm" onClick={async () => {
              try {
                const r = await api('regenerate_password', { id: team.id }, 'POST');
                onRegeneratePassword(r.member_password);
              } catch (err) { alert(err.message); }
            }}>
              Regenerate Password
            </button>
          )}
          <div className="modal-actions">
            <button className="btn btn-ghost" onClick={onClose}>Done</button>
          </div>
        </div>
      </div>
    </div>
  );
}

// ── SprintNoteInput ───────────────────────────────────────────────────────────
function SprintNoteInput({ sprintId, initialValue, onCommit, disabled, placeholder }) {
  const [val, setVal] = useState(initialValue || '');
  useEffect(() => { setVal(initialValue || ''); }, [initialValue]);
  return (
    <input
      type="text"
      className="sprint-note-input"
      value={val}
      onChange={e => setVal(e.target.value)}
      onBlur={() => onCommit(sprintId, val)}
      disabled={disabled}
      placeholder={placeholder || 'Add note…'}
    />
  );
}

// ── TeamPage ──────────────────────────────────────────────────────────────────
function TeamPage({ teamToken, initialTab, username, isAuth, isMember, isPublic, onAuthChange, onBack, onLogout, theme, onThemeToggle }) {
  const [data, setData]         = useState(null);
  const [teamDbId, setTeamDbId] = useState(null);
  const [loading, setLoading]   = useState(true);
  const [tab, setTab]           = useState(initialTab || 'sprints');
  const [editModal, setEditModal]   = useState(false);
  const [shareModal, setShareModal] = useState(false);
  const [startModal, setStartModal] = useState(null);
  const [closeModal, setCloseModal] = useState(null);
  const [authModal, setAuthModal]   = useState(false);
  const [syncing, setSyncing]       = useState(false);
  const [sheetSprint, setSheetSprint] = useState(null);
  const [removeTarget, setRemoveTarget] = useState(null);
  const [manageMembers, setManageMembers] = useState(false); // add/remove member hidden until toggled
  const isMobile = useIsMobile(); // must stay above the early returns below

  useEffect(() => { loadTeam(); }, [teamToken]);
  useEffect(() => { if (data && !IS_TEAM_VIEW) replaceRoute('team', teamToken, tab); }, [tab]);

  async function loadTeam(silent = false) {
    if (!silent) setLoading(true);
    try {
      const action = isPublic ? 'get_team_public' : 'get_team';
      const d = await api(action, { token: teamToken });
      setData(d);
      if (d.team?.id) setTeamDbId(d.team.id);
    } finally { if (!silent) setLoading(false); }
  }

  async function handleLoginSuccess(newAuthState, loginName) {
    onAuthChange(newAuthState, loginName);
    try {
      const d = await api('get_team', { token: teamToken });
      setData(d);
      setTeamDbId(d.team.id);
    } catch {}
    setAuthModal(false);
  }

  async function handleStartSprint(sprintRow, plannedPoints, notes) {
    await api('start_sprint', { team_id: teamDbId, sprint_id: sprintRow.id, planned_points: plannedPoints, notes: notes || '' }, 'POST');
    setStartModal(null); loadTeam();
  }

  async function handleCloseSprint(sprintRow, velocity, notes) {
    await api('close_sprint', { team_id: teamDbId, sprint_id: sprintRow.id, velocity, notes: notes || '' }, 'POST');
    setCloseModal(null); loadTeam();
  }

  async function handleSprintNoteChange(sprintId, notes) {
    setData(d => ({
      ...d,
      sprints: d.sprints.map(s => s.id === sprintId ? { ...s, notes } : s),
      planned_sprint: d.planned_sprint?.id === sprintId ? { ...d.planned_sprint, notes } : d.planned_sprint,
    }));
    try {
      await api('update_sprint_notes', { team_id: teamDbId, sprint_id: sprintId, notes }, 'POST');
    } catch (err) { if (!IS_DEMO) alert(err.message); }
  }

  async function handleAvailChange(memberId, field, value) {
    setData(d => ({ ...d, members: d.members.map(m => m.id === memberId ? { ...m, [field]: value } : m) }));
    try {
      await api('update_member_avail', { team_id: teamDbId, member_id: memberId, field, value }, 'POST');
      loadTeam(true);
    } catch (err) { if (!IS_DEMO) alert(err.message); }
  }

  async function handleHolidayChange(value) {
    try {
      await api('set_sprint_holidays', { team_id: teamDbId, holidays: value }, 'POST');
      const newMaxPto = Math.max(0, data.sprint_business_days - value);
      const overLimit = data.members.filter(m => (parseFloat(m.pto) || 0) > newMaxPto);
      if (overLimit.length) {
        await Promise.all(
          overLimit.map(m =>
            api('update_member_avail', { team_id: teamDbId, member_id: m.id, field: 'pto', value: newMaxPto }, 'POST')
          )
        );
      }
      loadTeam(true);
    } catch (err) { alert(err.message); }
  }

  async function handleSync() {
    setSyncing(true);
    try {
      await api('sync_jira', { id: teamDbId }, 'POST');
      loadTeam();
    } catch (err) {
      alert(err.message);
    } finally {
      setSyncing(false);
    }
  }

  async function handleAddMember() {
    try { await api('add_member', { team_id: teamDbId }, 'POST'); loadTeam(true); }
    catch (err) { alert(err.message); }
  }

  async function handleRemoveMember(memberId) {
    try { await api('remove_member', { team_id: teamDbId, member_id: memberId }, 'POST'); setRemoveTarget(null); loadTeam(true); }
    catch (err) { alert(err.message); }
  }

  // Rightmost top-bar slot. Demo: theme icon. Logged-in user: name menu (settings/share for the owner).
  // Stakeholder / team member: theme icon left of Log in / Sign out.
  function accountSlot(isOwner) {
    if (IS_DEMO) return <ThemeButton theme={theme} onToggle={onThemeToggle} />;
    if (isAuth) return (
      <UserMenu username={username} theme={theme} onToggleTheme={onThemeToggle} onLogout={onLogout} items={[
        isOwner && { label: 'Settings', icon: <Settings size={14} />, onClick: () => setEditModal(true) },
        isOwner && { label: 'Share team', icon: <Share2 size={14} />, onClick: () => setShareModal(true) },
      ]} />
    );
    return (
      <>
        <ThemeButton theme={theme} onToggle={onThemeToggle} />
        {isPublic && <button className="btn btn-ghost btn-sm" onClick={() => setAuthModal(true)}>Log in</button>}
        {isMember && (
          <button className="btn btn-ghost btn-sm" onClick={onLogout} title="Sign out">
            <LogOut size={15} />
          </button>
        )}
      </>
    );
  }

  if (loading) return (
    <>
      <TopBar showBack={!IS_TEAM_VIEW} backLabel="Teams" onBack={onBack} account={accountSlot(false)} />
      <div className="loading"><div className="spinner" /> Loading…</div>
    </>
  );
  if (!data) return null;

  const { team, sprints, members, planned_sprint, sprint_business_days, current_holidays, avail_pct, calculated_capacity, has_completed_sprints, has_estimated_avail, is_owner } = data;
  const nextSprint = data.sprints
    .filter(s => s.state === 'to_be_planned')
    .sort((a, b) => {
      if (a.jira_start_date && b.jira_start_date) return a.jira_start_date.localeCompare(b.jira_start_date);
      return a.id - b.id;
    })[0];
  const isOwner    = !!is_owner;
  const isReadOnly = isPublic || (isAuth && !isOwner && !isMember);
  const canStart         = sprints.filter(s => s.state === 'in_progress').length < 2;
  const oldestInProgress = sprints.filter(s => s.state === 'in_progress').sort((a, b) => a.id - b.id)[0];
  const businessDaysAfterHolidays = sprint_business_days - (current_holidays || 0);
  const jiraStale = team.jira_synced_at && (Date.now() - new Date(team.jira_synced_at).getTime()) > 8 * 60 * 60 * 1000;
  const isJira    = !!team.jira_connected; // Jira drives sprint status: no manual Start/Close
  const showDates = !!team.cadence_start_date || isJira;
  const visibleSprints = isReadOnly ? sprints.filter(s => s.state !== 'to_be_planned') : sprints;

  // Column help texts, shared by the desktop table headers and the mobile card labels.
  const TIPS = {
    avail:      'Team availability percentage locked at sprint start, accounting for holidays, PTO, and focus time',
    capacity:   'Suggested story points based on historical velocity and team availability at sprint start',
    planned:    'Story points committed to at sprint start',
    velocity:   'Story points completed during the sprint',
    completion: 'Percentage of planned points delivered — velocity divided by planned points',
  };
  // One combined help panel (mobile cards, compact table header) instead of a ? per value.
  const helpList = (
    <dl className="tip-help">
      {!isReadOnly && <><dt>Avail</dt><dd>{TIPS.avail}</dd></>}
      {!isReadOnly && <><dt>Cap</dt><dd>{TIPS.capacity}</dd></>}
      <dt>Planned</dt><dd>{TIPS.planned}</dd>
      <dt>Velocity</dt><dd>{TIPS.velocity}</dd>
      <dt>Completion</dt><dd>{TIPS.completion}</dd>
    </dl>
  );

  // Per-sprint derived values, shared by the desktop table and the mobile cards.
  function sprintInfo(s) {
    const isPlanned    = s.state === 'to_be_planned';
    const isInProgress = s.state === 'in_progress';
    const isCompleted  = s.state === 'completed';
    const isOldest      = oldestInProgress?.id === s.id;
    const lowAvail      = isPlanned && s.avail_pct != null && s.avail_pct < 50;
    const completionPct = isCompleted && s.planned_points ? Math.round((s.velocity / s.planned_points) * 100) : null;
    const rowClass      = isPlanned ? 'row-planned' : isInProgress ? 'row-in-progress' : 'row-completed';
    const badge = isPlanned    ? <span className="sprint-badge sprint-badge-planned">To Plan</span>
                : isInProgress ? <span className="sprint-badge sprint-badge-progress">In Progress</span>
                : isCompleted  ? <span className="sprint-badge sprint-badge-completed">Done</span>
                : null;
    const completion = completionPct !== null ? <strong style={{ color: completionColor(completionPct) }}>{completionPct}%</strong> : '—';
    const notes = (isCompleted || isReadOnly) ? (
      s.notes
        ? <span className="sprint-note-text" title={s.notes}>{s.notes}</span>
        : <span style={{ color: 'var(--text-muted)' }}>—</span>
    ) : (
      <SprintNoteInput sprintId={s.id} initialValue={s.notes} onCommit={handleSprintNoteChange} disabled={!isAuth} />
    );
    const hasAction = isOwner && !isJira && (isPlanned || (isInProgress && isOldest));
    const g = isPlanned && isJira ? capacityGauge(s.planned_points, s.calculated_capacity) : null;
    const gauge = g && (
      <span className="sprint-gauge" style={{ color: g.color }} title={g.label}>
        <span className="sprint-gauge-dot" style={{ background: g.color }} />{g.pct}%
      </span>
    );
    return { isPlanned, isInProgress, isCompleted, isOldest, lowAvail, rowClass, badge, completion, notes, hasAction, gauge };
  }

  function sprintSheetActions(s) {
    const { isPlanned } = sprintInfo(s);
    if (isPlanned) return [{
      label: 'Start sprint', tone: 'primary', disabled: !canStart,
      hint: !canStart ? 'Close an in-progress sprint first' : null,
      onClick: () => setStartModal(s),
    }];
    return [{ label: 'Close sprint', tone: 'success', onClick: () => setCloseModal(s) }];
  }

  // Per-member editable fields, shared by the desktop table and the mobile cards.
  const canEditAvail = isOwner || isMember;
  function memberFields(m) {
    const maxPto = Math.max(0, sprint_business_days - (parseFloat(m.holidays) || 0));
    const maxHol = Math.max(0, sprint_business_days - (parseFloat(m.pto) || 0));
    return {
      name: (
        <input type="text" value={m.name || ''} placeholder="Name" disabled={!canEditAvail}
          onChange={e => handleAvailChange(m.id, 'name', e.target.value)}
          onBlur={e => !IS_DEMO && api('update_member_avail', { team_id: teamDbId, member_id: m.id, field: 'name', value: e.target.value }, 'POST').catch(() => {})}
        />
      ),
      role: (
        <select value={m.role || 'Developer'} disabled={!canEditAvail} onChange={e => handleAvailChange(m.id, 'role', e.target.value)}>
          <option>Developer</option>
          <option>QA</option>
          {data.custom_roles?.map(r => <option key={r}>{r}</option>)}
          { /* TODO build the handler to add a role in the DB
            <option value="__add__">+ Add role…</option>
            */}
        </select>
      ),
      holidays: (
        <select value={parseFloat(m.holidays) || 0} disabled={!canEditAvail} onChange={e => handleAvailChange(m.id, 'holidays', parseFloat(e.target.value))}>
          {halfDayOptions(maxHol).map(v => <option key={v} value={v}>{v}</option>)}
        </select>
      ),
      pto: (
        <select value={parseFloat(m.pto) || 0} disabled={!canEditAvail} onChange={e => handleAvailChange(m.id, 'pto', parseFloat(e.target.value))}>
          {halfDayOptions(maxPto).map(v => <option key={v} value={v}>{v}</option>)}
        </select>
      ),
      focus: (
        <select value={m.focus_pct ?? 80} disabled={!canEditAvail} onChange={e => handleAvailChange(m.id, 'focus_pct', parseInt(e.target.value))}>
          {[10,20,30,40,50,60,70,75,80,85,90,95,100].map(v => <option key={v} value={v}>{v}%</option>)}
        </select>
      ),
      notes: (
        <input type="text" value={m.notes || ''} placeholder="Notes" disabled={!canEditAvail}
          onChange={e => handleAvailChange(m.id, 'notes', e.target.value)}
          onBlur={e => !IS_DEMO && api('update_member_avail', { team_id: teamDbId, member_id: m.id, field: 'notes', value: e.target.value }, 'POST').catch(() => {})}
        />
      ),
      remove: isOwner && manageMembers && <button className="btn btn-danger btn-sm" aria-label="Remove member" onClick={() => setRemoveTarget(m)}>×</button>,
    };
  }

  return (
    <>
      <TopBar showBack={!IS_TEAM_VIEW} backLabel="Teams" onBack={onBack} account={accountSlot(isOwner)} />

      <div className="main">
        <div className="page-header" style={{ marginBottom: 8 }}>
          <div>
            <div className="page-title">{team.team_name}</div>
            {(safeUrl(team.link1_url) || safeUrl(team.link2_url)) && (
              <div className="page-subtitle">
                {safeUrl(team.link1_url) && <a href={safeUrl(team.link1_url)} target="_blank" rel="noopener noreferrer">{team.link1_text || team.link1_url}</a>}
                {safeUrl(team.link1_url) && safeUrl(team.link2_url) && <span style={{ margin: '0 8px', color: 'var(--border)' }}>·</span>}
                {safeUrl(team.link2_url) && <a href={safeUrl(team.link2_url)} target="_blank" rel="noopener noreferrer">{team.link2_text || team.link2_url}</a>}
              </div>
            )}
          </div>
        </div>

        <div className="tabs">
          <button className={`tab-btn ${tab === 'sprints' ? 'active' : ''}`} onClick={() => setTab('sprints')}>Sprints</button>
          {!isReadOnly && <button className={`tab-btn ${tab === 'availability' ? 'active' : ''}`} onClick={() => setTab('availability')}>Availability</button>}
        </div>

        {isReadOnly && (
          <div className="readonly-notice">
            {isPublic && IS_TEAM_VIEW
              ? <><span>You're viewing a shared project — </span><button className="readonly-notice-link" onClick={() => setAuthModal(true)}>sign in to edit</button>.</>
              : isPublic
                ? "You're viewing a shared project."
                : "Read-only view — you are not the owner of this team."}
          </div>
        )}

        {tab === 'sprints' && isJira && (
          <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between',
            padding: '10px 0', marginBottom: 12, borderBottom: '1px solid var(--border)' }}>
            <div style={{ fontSize: 12, color: jiraStale ? 'var(--warning)' : 'var(--text-muted)' }}>
              {team.jira_synced_at
                ? `Last synced: ${formatSyncAge(team.jira_synced_at)}${jiraStale ? ' — data may be outdated' : ''}`
                : 'Never synced'}
            </div>
            {isOwner && <button className="btn btn-ghost btn-sm" onClick={handleSync} disabled={syncing}
              style={{ display: 'inline-flex', alignItems: 'center', gap: 4 }}>
              <RefreshCw size={14} style={{ animation: syncing ? 'spin 0.7s linear infinite' : 'none' }} />
              {syncing ? 'Syncing…' : 'Sync from Jira'}
            </button>}
          </div>
        )}

        {tab === 'sprints' && (
          <>
          <SprintVelocityChart sprints={sprints} theme={theme} />
          {isMobile ? (
            <div className="sprint-cards">
              {visibleSprints.map((s, idx) => {
                const info = sprintInfo(s);
                return (
                  <div key={s.id} className={`sprint-card ${info.rowClass}`}>
                    <div className="sprint-card-head">
                      <span className="sprint-card-name">
                        {s.sprint_name}
                        {!isReadOnly && s.avail_pct != null && (
                          <span className="sprint-card-avail">
                            (avail: {fmtPct(s.avail_pct)}{info.lowAvail && <span className="avail-warning" style={{ marginLeft: 4 }}>⚠</span>})
                          </span>
                        )}
                        {idx === 0 && <Tip wide below text={helpList} />}
                      </span>
                      {info.hasAction ? (
                        <button className="sprint-badge-btn" onClick={() => setSheetSprint(s)} aria-label={`Actions for ${s.sprint_name}`}>
                          {info.badge}<span className="sprint-badge-caret">▾</span>
                        </button>
                      ) : info.badge}
                    </div>
                    <div className={`sprint-card-stats${isReadOnly ? '' : ' with-capacity'}`}>
                      {isReadOnly ? (
                        <div><div className="sprint-card-label">Planned</div><div className="sprint-card-value">{s.planned_points != null ? s.planned_points : '—'}</div></div>
                      ) : (
                        <div>
                          <div className="sprint-card-label">Cap vs Planned</div>
                          <div className="sprint-card-value">
                            {s.calculated_capacity != null ? Math.round(s.calculated_capacity) : '—'}
                            <span className="sprint-card-vs"> vs </span>
                            {s.planned_points != null ? s.planned_points : '—'}
                            {info.gauge}
                          </div>
                        </div>
                      )}
                      <div><div className="sprint-card-label">Velocity</div><div className="sprint-card-value">{info.isCompleted ? s.velocity : '—'}</div></div>
                      <div><div className="sprint-card-label">Completion</div><div className="sprint-card-value">{info.completion}</div></div>
                    </div>
                    <div className="sprint-card-notes">{info.notes}</div>
                  </div>
                );
              })}
            </div>
          ) : (
          <div className="sprint-table-wrap">
            <table className="sprint-table">
              <thead>
                <tr>
                  {showDates && <th className="col-p3">Dates</th>}
                  <th>Sprint{!isReadOnly && <span className="only-compact"> <Tip text={`Avail (under the sprint name): ${TIPS.avail}`} /></span>}</th>
                  <th>Status</th>
                  {!isReadOnly && <th className="col-p2">Availability <Tip text={TIPS.avail} /></th>}
                  {!isReadOnly && <th className="col-p2">Capacity <Tip text={TIPS.capacity} /></th>}
                  {isReadOnly
                    ? <th>Planned Pts <Tip text={TIPS.planned} /></th>
                    : <th>
                        <span className="only-full">Planned Pts <Tip text={TIPS.planned} /></span>
                        <span className="only-compact">Cap vs Planned <Tip text={`Cap: ${TIPS.capacity}. Planned: ${TIPS.planned}.`} /></span>
                      </th>}
                  <th>Velocity <Tip text={TIPS.velocity} /></th>
                  <th>Completion <Tip text={TIPS.completion} /></th>
                  <th>Notes</th>
                  {isOwner && !isJira && <th></th>}
                </tr>
              </thead>
              <tbody>
                {visibleSprints.map(s => {
                  const { isPlanned, isInProgress, isOldest, lowAvail, isCompleted, rowClass, badge, completion, notes, gauge } = sprintInfo(s);
                  return (
                    <tr key={s.id} className={rowClass}>
                      {showDates && <td className="col-p3" style={{ fontSize: 12, color: 'var(--text-muted)' }}>{s.date_range || '—'}</td>}
                      <td style={{ fontWeight: isInProgress ? 600 : 400 }}>
                        {s.sprint_name}
                        {!isReadOnly && s.avail_pct != null && (
                          <span className="only-compact sprint-sub">
                            avail {fmtPct(s.avail_pct)}{lowAvail && <span className="avail-warning" style={{ marginLeft: 4 }}>⚠</span>}
                          </span>
                        )}
                      </td>
                      <td>{badge}</td>
                      {!isReadOnly && <td className="col-p2">
                        {s.avail_pct != null ? (
                          <span>
                            {fmtPct(s.avail_pct)}
                            {lowAvail && <Tip text="Low availability — below 50%"><span className="avail-warning" style={{ marginLeft: 6 }}>⚠</span></Tip>}
                          </span>
                        ) : '—'}
                      </td>}
                      {!isReadOnly && <td className="col-p2">{s.calculated_capacity != null ? Math.round(s.calculated_capacity) : '—'}</td>}
                      <td>
                        {!isReadOnly && (
                          <span className="only-compact">
                            {s.calculated_capacity != null ? Math.round(s.calculated_capacity) : '—'}<span className="cap-vs"> vs </span>
                          </span>
                        )}
                        {s.planned_points != null ? s.planned_points : '—'}
                        {gauge}
                      </td>
                      <td>{isCompleted ? s.velocity : '—'}</td>
                      <td>{completion}</td>
                      <td className="col-sprint-notes">{notes}</td>
                      {isOwner && !isJira && (
                        <td>
                          <div className="sprint-actions">
                            {isPlanned && (
                              !canStart ? (
                                <Tip text="Close an in-progress sprint first">
                                  <button className="btn btn-primary btn-sm" disabled style={{ pointerEvents: 'none' }}>Start</button>
                                </Tip>
                              ) : (
                                <button className="btn btn-primary btn-sm" onClick={() => setStartModal(s)}>Start</button>
                              )
                            )}
                            {isInProgress && isOldest && (
                              <button className="btn btn-success btn-sm" onClick={() => setCloseModal(s)}>Close</button>
                            )}
                          </div>
                        </td>
                      )}
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
          )}
          </>
        )}

        {tab === 'availability' && (
          <div>
            <div className="avail-panel">
            <div className="avail-context-bar">
              <span className="avail-help">
                <Tip wide below text={
                  <dl className="tip-help">
                    <dt>Business Days</dt><dd>Number of working days in a standard sprint</dd>
                    <dt>Holidays</dt><dd>Company holidays falling in this sprint, removed for the whole team</dd>
                    <dt>Working Days</dt><dd>Working days in this sprint after company holidays</dd>
                    <dt>Availability</dt><dd>Overall team availability as a percentage, accounting for each member's holidays, PTO, and focus time</dd>
                    <dt>Capacity</dt><dd>Suggested story points to commit to, based on historical velocity normalized to current team availability</dd>
                  </dl>
                } />
              </span>
              <div className="avail-context-item">
                <div className="avail-context-label">Sprint in Planning</div>
                <div className="avail-context-value">{nextSprint?.sprint_name || planned_sprint?.sprint_name || '—'}</div>
                {showDates && (nextSprint?.date_range || planned_sprint?.date_range) && (
                  <div style={{ fontSize: 11, color: 'var(--text-muted)', marginTop: 2 }}>{nextSprint?.date_range || planned_sprint?.date_range}</div>
                )}
              </div>
              <div className="avail-context-item">
                <div className="avail-context-label">Sprint Business Days</div>
                <div className="avail-context-value">{sprint_business_days}</div>
              </div>
              <div className="avail-context-holidays">
                <label>Holidays</label>
                <select value={current_holidays || 0} onChange={e => handleHolidayChange(parseFloat(e.target.value))} disabled={!isOwner && !isMember}>
                  {halfDayOptions(sprint_business_days).map(v => <option key={v} value={v}>{v}</option>)}
                </select>
              </div>
              <div className="avail-context-item">
                <div className="avail-context-label">Working Days</div>
                <div className="avail-context-value highlight">{businessDaysAfterHolidays}</div>
              </div>
              <div className="avail-context-item">
                <div className="avail-context-label">Team Availability</div>
                <div className="avail-context-value highlight">{avail_pct != null ? fmtPct(avail_pct) : '—'}</div>
              </div>
              <div className="avail-context-item">
                <div className="avail-context-label">Calculated Capacity</div>
                <div className="avail-context-value highlight">{calculated_capacity != null ? Math.round(calculated_capacity) : '—'}</div>
                {has_estimated_avail && (
                  <div style={{ fontSize: 11, color: 'var(--text-muted)', marginTop: 2 }}>
                    Some past sprints use estimated 80% availability
                  </div>
                )}
              </div>
              {isJira && (() => {
                const gauge = capacityGauge(
                  nextSprint?.planned_points,
                  calculated_capacity
                );
                return gauge ? (
                  <div className="avail-context-item">
                    <div className="avail-context-label">Commitment</div>
                    <div className="avail-context-value" style={{ color: gauge.color }}>
                      {gauge.pct}% — {gauge.label}
                    </div>
                  </div>
                ) : null;
              })()}
            </div>
            {(nextSprint || planned_sprint) && (
              <div className="avail-sprint-notes-bar">
                <span className="avail-notes-label">Sprint Notes</span>
                <SprintNoteInput
                  sprintId={(nextSprint || planned_sprint).id}
                  initialValue={(nextSprint || planned_sprint).notes}
                  onCommit={handleSprintNoteChange}
                  disabled={!isOwner && !isMember}
                  placeholder="Add sprint notes…"
                />
              </div>
            )}
            </div>

            {isMobile ? (
              <div className="member-cards">
                {members.map(m => {
                  const f = memberFields(m);
                  return (
                    <div key={m.id} className="member-card">
                      <div className="member-card-head">
                        <div className="member-card-name">{f.name}</div>
                        <div className="member-card-role">{f.role}</div>
                        {f.remove}
                      </div>
                      <div className="member-card-grid">
                        <label><span>Holidays</span>{f.holidays}</label>
                        <label><span>PTOs</span>{f.pto}</label>
                        <label><span>Focus</span>{f.focus}</label>
                      </div>
                      <div className="member-card-notes">{f.notes}</div>
                    </div>
                  );
                })}
              </div>
            ) : (
            <div className="avail-table-wrap">
              <table className="avail-table">
                <thead>
                  <tr>
                    <th className="col-name">Name</th>
                    <th>Role</th>
                    <th className="col-halfday">Holidays</th>
                    <th className="col-halfday">PTOs</th>
                    <th className="col-focus">Focus %</th>
                    <th className="col-notes">Notes</th>
                    {isOwner && manageMembers && <th></th>}
                  </tr>
                </thead>
                <tbody>
                  {members.map(m => {
                    const f = memberFields(m);
                    return (
                      <tr key={m.id}>
                        <td className="col-name">{f.name}</td>
                        <td>{f.role}</td>
                        <td className="col-halfday">{f.holidays}</td>
                        <td className="col-halfday">{f.pto}</td>
                        <td className="col-focus">{f.focus}</td>
                        <td className="col-notes">{f.notes}</td>
                        {isOwner && manageMembers && <td>{f.remove}</td>}
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>
            )}
            {isOwner && (
              <div className="avail-add-row">
                {manageMembers && <button className="btn btn-ghost btn-sm" onClick={handleAddMember}>+ Add member</button>}
                <button className="btn btn-ghost btn-sm" onClick={() => setManageMembers(v => !v)}>
                  {manageMembers ? 'Done' : 'Manage members'}
                </button>
              </div>
            )}
          </div>
        )}
      </div>

      {removeTarget && (
        <ConfirmModal
          title="Remove member"
          body={`Remove ${removeTarget.name?.trim() || 'this member'} from the team? Their availability entries will be lost.`}
          confirmLabel="Remove"
          onConfirm={() => handleRemoveMember(removeTarget.id)}
          onClose={() => setRemoveTarget(null)}
        />
      )}
      {sheetSprint && <BottomSheet title={sheetSprint.sprint_name} actions={sprintSheetActions(sheetSprint)} onClose={() => setSheetSprint(null)} />}
      {authModal && <AuthModal urlToken={teamToken} onSuccess={handleLoginSuccess} onClose={() => setAuthModal(false)} />}
      {shareModal && <ShareModal team={team} onClose={() => setShareModal(false)} onRegeneratePassword={pwd => setData(d => ({ ...d, team: { ...d.team, member_password: pwd } }))} />}
      {startModal && <StartSprintModal sprintName={startModal.sprint_name} currentNotes={startModal.notes} onSave={(pts, notes) => handleStartSprint(startModal, pts, notes)} onClose={() => setStartModal(null)} />}
      {closeModal && <CloseSprintModal sprintName={closeModal.sprint_name} plannedPoints={closeModal.planned_points} currentNotes={closeModal.notes} onSave={(v, notes) => handleCloseSprint(closeModal, v, notes)} onClose={() => setCloseModal(null)} />}
      {editModal && (
        <TeamModal
          team={team}
          hasCompletedSprints={has_completed_sprints}
          onSave={() => { setEditModal(false); loadTeam(); }}
          onClose={() => setEditModal(false)}
        />
      )}
    </>
  );
}

// ── App ───────────────────────────────────────────────────────────────────────
function App() {
  const [authState, setAuthState] = useState('loading');
  const [username, setUsername]   = useState('');
  const [route, setRoute]         = useState(getRouteFromPath);
  const [theme, setTheme]         = useState(() => localStorage.getItem('pace_theme') || 'dark');
  useVisualViewportVars();

  useEffect(() => { document.documentElement.setAttribute('data-theme', theme); localStorage.setItem('pace_theme', theme); }, [theme]);
  const toggleTheme = () => setTheme(t => t === 'dark' ? 'light' : 'dark');

  useEffect(() => {
    const handler = () => setRoute(getRouteFromPath());
    window.addEventListener('hashchange', handler);
    return () => window.removeEventListener('hashchange', handler);
  }, []);

  useEffect(() => {
    if (IS_DEMO) {
      api('login', { username: 'demo', password: 'demo' }, 'POST').then(() => setAuthState('user')).catch(() => setAuthState('user'));
      return;
    }
    if (IS_TEAM_VIEW) {
      if (MEMBER_KEY) {
        api('member_login', { url_token: TEAM_TOKEN, password: MEMBER_KEY }, 'POST')
          .then(() => {
            const u = new URL(window.location.href);
            u.searchParams.delete('key');
            window.history.replaceState({}, '', u.toString());
            setAuthState('member');
          })
          .catch(() => setAuthState('public'));
        return;
      }
      Promise.all([
        api('session').catch(() => ({ logged_in: false })),
        api('member_session', { url_token: TEAM_TOKEN }).catch(() => ({ ok: false })),
      ]).then(([sess, memberSess]) => {
        if (sess.logged_in) { setUsername(sess.username || ''); setAuthState('user'); }
        else if (memberSess.ok) setAuthState('member');
        else setAuthState('public');
      });
      return;
    }
    api('session').then(d => { setUsername(d.username || ''); setAuthState(d.logged_in ? 'user' : 'none'); }).catch(() => setAuthState('none'));
  }, []);

  function navigate(view, teamToken = null, tab = 'sprints') {
    pushRoute(view, teamToken, tab);
    setRoute({ view, teamToken, tab });
  }

  function handleLogout() {
    api('logout', {}, 'POST').then(() => { setAuthState('none'); navigate('list'); });
  }

  let page;
  if (authState === 'loading') {
    page = <div className="centered muted">Loading…</div>;
  } else if (IS_TEAM_VIEW) {
    page = (
      <TeamPage
        teamToken={TEAM_TOKEN}
        initialTab="sprints"
        isAuth={authState === 'user'}
        isMember={authState === 'member'}
        isPublic={authState === 'public'}
        username={username}
        onAuthChange={(state, name) => { if (name) setUsername(name); setAuthState(state); }}
        onBack={null}
        onLogout={() => api('logout', {}, 'POST').then(() => setAuthState('public'))}
        theme={theme}
        onThemeToggle={toggleTheme}
      />
    );
  } else if (authState === 'none') {
    page = <LoginPage onLogin={name => { setUsername(name); setAuthState('user'); }} theme={theme} onThemeToggle={toggleTheme} />;
  } else if (route.view === 'team' && route.teamToken) {
    page = <TeamPage teamToken={route.teamToken} initialTab={route.tab || 'sprints'} username={username} isAuth={true} isMember={false} isPublic={false} onAuthChange={null} onBack={() => navigate('list')} onLogout={handleLogout} theme={theme} onThemeToggle={toggleTheme} />;
  } else {
    page = <TeamListPage username={username} onOpen={token => navigate('team', token, 'sprints')} onLogout={handleLogout} theme={theme} onThemeToggle={toggleTheme} />;
  }

  return (
    <>
      {page}
    </>
  );
}

ReactDOM.createRoot(document.getElementById('root')).render(<App />);
</script>
</body>
</html>