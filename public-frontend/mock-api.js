// PACE — Demo mode mock API
// All data is in-memory. Changes persist in sessionStorage and reset on tab close.

(function () {
  const STORAGE_KEY = 'pace_demo_state';

  function getYear() { return new Date().getFullYear(); }
  function getYY()   { return String(getYear()).slice(-2); }

  function sprintName(num) {
    return `Sprint ${getYY()}.${String(num).padStart(2, '0')}`;
  }

  const defaultState = {
    teams: [{
      id: 1,
      url_token: 'a1b2c3',
      team_name: 'Team Calypso',
      slug: 'team-calypso',
      member_password: 'blue-fox-42',
      link1_url: 'https://example.com/team',
      link1_text: 'Team page',
      link2_url: null,
      link2_text: null,
      sprint_prefix: 'Sprint',
      use_year: 1,
      year_format: 'yy',
      number_format: 'xx',
      sprint_duration_weeks: 2,
      cadence_start_date: null,
      starting_sprint_year: getYear(),
      starting_sprint_number: 3,
      velocity_window: 5,
    }],
    sprints: [
      { id: 1, team_id: 1, sprint_year: getYear(), sprint_number: 3, state: 'completed', planned_points: 42, locked_avail_pct: 80, locked_capacity: 38, sprint_holidays: 0, velocity: 40, notes: 'Smooth sprint, no major blockers.' },
      { id: 2, team_id: 1, sprint_year: getYear(), sprint_number: 4, state: 'completed', planned_points: 38, locked_avail_pct: 72, locked_capacity: 34, sprint_holidays: 1, velocity: 35, notes: 'Bob OOO mid-sprint, scope adjusted.' },
      { id: 3, team_id: 1, sprint_year: getYear(), sprint_number: 5, state: 'completed', planned_points: 44, locked_avail_pct: 85, locked_capacity: 40, sprint_holidays: 0, velocity: 43, notes: null },
      { id: 4, team_id: 1, sprint_year: getYear(), sprint_number: 6, state: 'completed', planned_points: 40, locked_avail_pct: 65, locked_capacity: 30, sprint_holidays: 2, velocity: 32, notes: 'Holiday week, expected lower output.' },
      { id: 5, team_id: 1, sprint_year: getYear(), sprint_number: 7, state: 'in_progress', planned_points: 41, locked_avail_pct: 82, locked_capacity: 38, sprint_holidays: 0, velocity: null, notes: null },
      { id: 6, team_id: 1, sprint_year: getYear(), sprint_number: 8, state: 'to_be_planned', planned_points: null, locked_avail_pct: null, locked_capacity: null, sprint_holidays: 0, velocity: null, notes: null },
    ],
    members: [
      { id: 1, team_id: 1, name: 'Alice',   role: 'Developer', holidays: 0,   pto: 0,   focus_pct: 80, notes: '' },
      { id: 2, team_id: 1, name: 'Bob',     role: 'Developer', holidays: 0,   pto: 2,   focus_pct: 80, notes: 'Out Wed-Thu' },
      { id: 3, team_id: 1, name: 'Carlos',  role: 'Developer', holidays: 0,   pto: 0,   focus_pct: 75, notes: '25% on support rotation' },
      { id: 4, team_id: 1, name: 'Diana',   role: 'Developer', holidays: 0,   pto: 0,   focus_pct: 80, notes: '' },
      { id: 5, team_id: 1, name: 'Eva',     role: 'QA',        holidays: 0,   pto: 0,   focus_pct: 90, notes: '' },
      { id: 6, team_id: 1, name: 'Frank',   role: 'QA',        holidays: 0,   pto: 0.5, focus_pct: 85, notes: 'Half day Friday' },
    ],
    nextId: 10,
  };

  function loadState() {
    try {
      const raw = sessionStorage.getItem(STORAGE_KEY);
      return raw ? JSON.parse(raw) : JSON.parse(JSON.stringify(defaultState));
    } catch { return JSON.parse(JSON.stringify(defaultState)); }
  }

  function saveState(state) {
    try { sessionStorage.setItem(STORAGE_KEY, JSON.stringify(state)); } catch {}
  }

  function computeAvailability(members, sprintBD, holidays) {
    if (!members.length) return { avail_pct: null, calculated_capacity: null };
    const totalBaseline = sprintBD * members.length;
    let memberAvail = 0;
    members.forEach(m => {
      const hol  = Math.min(parseFloat(m.holidays) || 0, sprintBD);
      const pto  = Math.min(parseFloat(m.pto) || 0, Math.max(0, sprintBD - hol));
      const focus = Math.max(0, Math.min(100, parseInt(m.focus_pct) || 80)) / 100;
      memberAvail += (sprintBD - hol - pto) * focus;
    });
    const avail_pct = totalBaseline > 0 ? (memberAvail / totalBaseline) * 100 : 0;
    return { avail_pct, calculated_capacity: null }; // capacity needs history
  }

  function buildSprintList(state, teamId) {
    const team    = state.teams.find(t => t.id === teamId);
    const sprints = state.sprints.filter(s => s.team_id === teamId);
    const members = state.members.filter(m => m.team_id === teamId);
    const sprintBD = (team.sprint_duration_weeks || 2) * 5;

    // Compute normalized velocity from completed sprints
    const completed = sprints.filter(s => s.state === 'completed');
    const window = team.velocity_window ?? 5;
    const recent = window === 0 ? completed : completed.slice(-window);
    let calcCap = null;
    if (recent.length > 0) {
      const normalized = recent
        .filter(s => s.locked_avail_pct > 0 && s.velocity !== null)
        .map(s => s.velocity / (s.locked_avail_pct / 100));
      if (normalized.length > 0) {
        const avgNorm = normalized.reduce((a, b) => a + b, 0) / normalized.length;
        const planned = sprints.find(s => s.state === 'to_be_planned');
        if (planned) {
          const h = planned.sprint_holidays || 0;
          const { avail_pct } = computeAvailability(members, sprintBD, h);
          calcCap = avail_pct != null ? avgNorm * (avail_pct / 100) : null;
        }
      }
    }

    return sprints.map(s => {
      const name = `${team.sprint_prefix} ${getYY()}.${String(s.sprint_number).padStart(2, '0')}`;
      let avail = s.state !== 'to_be_planned' ? s.locked_avail_pct : null;
      let cap   = s.state !== 'to_be_planned' ? s.locked_capacity  : null;
      if (s.state === 'to_be_planned') {
        const h = s.sprint_holidays || 0;
        const { avail_pct } = computeAvailability(members, sprintBD, h);
        avail = avail_pct;
        cap   = calcCap;
      }
      return {
        id: s.id, sprint_name: name, date_range: null, state: s.state,
        avail_pct: avail, calculated_capacity: cap,
        planned_points: s.planned_points, velocity: s.velocity,
        sprint_year: s.sprint_year, sprint_number: s.sprint_number,
        notes: s.notes ?? null,
      };
    }).sort((a, b) => {
      const order = { to_be_planned: 0, in_progress: 1, completed: 2 };
      const oa = order[a.state] ?? 3, ob = order[b.state] ?? 3;
      if (oa !== ob) return oa - ob;
      if (a.state === 'completed') return b.id - a.id;
      if (a.state === 'in_progress') return b.id - a.id;
      return a.id - b.id;
    });
  }

  window._mockApi = function (action, params, method) {
    return new Promise((resolve, reject) => {
      setTimeout(() => {
        const state = loadState();
        try {
          // AUTH
          if (action === 'login')   return resolve({ ok: true, username: 'demo', demo: true });
          if (action === 'logout')  return resolve({ ok: true });
          if (action === 'session') return resolve({ logged_in: true, username: 'demo', demo: true });

          // TEAMS LIST
          if (action === 'get_teams') {
            const teams = state.teams.map(t => {
              const sprintBD = (t.sprint_duration_weeks || 2) * 5;
              const members  = state.members.filter(m => m.team_id === t.id);
              const planned  = state.sprints.find(s => s.team_id === t.id && s.state === 'to_be_planned');
              const h = planned?.sprint_holidays || 0;
              const { avail_pct } = computeAvailability(members, sprintBD, h);
              const completed = state.sprints.filter(s => s.team_id === t.id && s.state === 'completed');
              const tvw = t.velocity_window ?? 5;
              const recent = tvw === 0 ? completed : completed.slice(-tvw);
              const normalized = recent.filter(s => s.locked_avail_pct > 0 && s.velocity !== null)
                                       .map(s => s.velocity / (s.locked_avail_pct / 100));
              const cap = normalized.length && avail_pct != null
                ? (normalized.reduce((a, b) => a + b, 0) / normalized.length) * (avail_pct / 100)
                : null;
              return {
                ...t,
                current_sprint_name: planned ? `${t.sprint_prefix} ${getYY()}.${String(planned.sprint_number).padStart(2, '0')}` : null,
                planned_avail_pct: avail_pct,
                planned_capacity: cap,
              };
            });
            return resolve(teams);
          }

          // PUBLIC TEAM VIEW (no auth)
          if (action === 'get_team_public') {
            const token = params.token;
            const team  = state.teams.find(t => t.url_token === token);
            if (!team) return reject(new Error('Team not found'));
            const sprintList = buildSprintList(state, team.id)
              .filter(s => s.state !== 'to_be_planned');
            const { member_password, ...publicTeam } = team;
            return resolve({
              team: publicTeam, sprints: sprintList, members: [],
              planned_sprint: null,
              sprint_business_days: (team.sprint_duration_weeks || 2) * 5,
              current_holidays: 0, avail_pct: null, calculated_capacity: null,
              custom_roles: [], has_completed_sprints: sprintList.some(s => s.state === 'completed'),
            });
          }

          // TEAM DETAIL
          if (action === 'get_team') {
            const token = params.token;
            const team  = state.teams.find(t => t.url_token === token);
            if (!team) return reject(new Error('Team not found'));
            const id = team.id;

            const sprintList = buildSprintList(state, id);
            const members    = state.members.filter(m => m.team_id === id);
            const sprintBD   = (team.sprint_duration_weeks || 2) * 5;
            const planned    = state.sprints.find(s => s.team_id === id && s.state === 'to_be_planned');
            const holidays   = planned?.sprint_holidays || 0;
            const { avail_pct } = computeAvailability(members, sprintBD, holidays);

            const completed = state.sprints.filter(s => s.team_id === id && s.state === 'completed');
            const vw = team.velocity_window ?? 5;
            const recent = vw === 0 ? completed : completed.slice(-vw);
            const normalized = recent.filter(s => s.locked_avail_pct > 0 && s.velocity !== null)
                                     .map(s => s.velocity / (s.locked_avail_pct / 100));
            const calcCap = normalized.length && avail_pct != null
              ? (normalized.reduce((a, b) => a + b, 0) / normalized.length) * (avail_pct / 100)
              : null;

            const plannedRow = sprintList.find(s => s.state === 'to_be_planned') || null;

            return resolve({
              team, sprints: sprintList, members,
              planned_sprint: plannedRow,
              sprint_business_days: sprintBD,
              current_holidays: holidays,
              avail_pct, calculated_capacity: calcCap,
              custom_roles: [],
              has_completed_sprints: completed.length > 0,
              is_owner: true,
            });
          }

          // UPDATE MEMBER AVAIL (optimistic in UI, also persisted to sessionStorage here)
          if (action === 'update_member_avail') {
            const { team_id, member_id, field, value } = params;
            const m = state.members.find(m => m.id === member_id && m.team_id === team_id);
            if (m) m[field] = value;
            saveState(state);
            return resolve({ ok: true });
          }

          if (action === 'set_sprint_holidays') {
            const { team_id, holidays } = params;
            const s = state.sprints.find(s => s.team_id === team_id && s.state === 'to_be_planned');
            if (s) { s.sprint_holidays = holidays; }
            state.members.filter(m => m.team_id === team_id).forEach(m => { m.holidays = holidays; });
            saveState(state);
            return resolve({ ok: true });
          }

          if (action === 'start_sprint') {
            const { team_id, sprint_id, planned_points } = params;
            const sprint = state.sprints.find(s => s.id === sprint_id && s.team_id === team_id);
            if (!sprint) return reject(new Error('Sprint not found'));

            // Compute locked values from current member state before resetting
            const team    = state.teams.find(t => t.id === team_id);
            const members = state.members.filter(m => m.team_id === team_id);
            const sprintBD = (team.sprint_duration_weeks || 2) * 5;
            const { avail_pct } = computeAvailability(members, sprintBD, 0);

            const completed = state.sprints.filter(s => s.team_id === team_id && s.state === 'completed');
            const vw = team.velocity_window ?? 5;
            const recent = vw === 0 ? completed : completed.slice(-vw);
            const normalized = recent
              .filter(s => s.locked_avail_pct > 0 && s.velocity !== null)
              .map(s => s.velocity / (s.locked_avail_pct / 100));
            const calcCap = normalized.length && avail_pct != null
              ? (normalized.reduce((a, b) => a + b, 0) / normalized.length) * (avail_pct / 100)
              : null;

            sprint.state            = 'in_progress';
            sprint.planned_points   = planned_points;
            sprint.locked_avail_pct = avail_pct != null ? Math.round(avail_pct * 10) / 10 : null;
            sprint.locked_capacity  = calcCap != null ? Math.round(calcCap) : null;
            sprint.notes            = params.notes || null;
            const nextNum = sprint.sprint_number + 1;
            state.sprints.push({ id: ++state.nextId, team_id, sprint_year: sprint.sprint_year, sprint_number: nextNum, state: 'to_be_planned', planned_points: null, locked_avail_pct: null, locked_capacity: null, sprint_holidays: 0, velocity: null, notes: null });
            state.members.filter(m => m.team_id === team_id).forEach(m => {
              m.holidays = 0; m.pto = 0; m.focus_pct = 80; m.notes = '';
            });
            saveState(state);
            return resolve({ ok: true });
          }

          if (action === 'close_sprint') {
            const { team_id, sprint_id, velocity } = params;
            const sprint = state.sprints.find(s => s.id === sprint_id && s.team_id === team_id);
            if (!sprint) return reject(new Error('Sprint not found'));
            sprint.state    = 'completed';
            sprint.velocity = velocity;
            sprint.notes    = params.notes || null;
            saveState(state);
            return resolve({ ok: true });
          }

          if (action === 'update_sprint_notes') {
            const { team_id, sprint_id, notes } = params;
            const s = state.sprints.find(s => s.id === sprint_id && s.team_id === team_id);
            if (s) s.notes = notes || null;
            saveState(state);
            return resolve({ ok: true });
          }

          if (action === 'add_member') {
            const { team_id } = params;
            state.members.push({ id: ++state.nextId, team_id, name: '', role: 'Developer', holidays: 0, pto: 0, focus_pct: 80, notes: '' });
            saveState(state);
            return resolve({ ok: true });
          }

          if (action === 'remove_member') {
            const { team_id, member_id } = params;
            state.members = state.members.filter(m => !(m.id === member_id && m.team_id === team_id));
            saveState(state);
            return resolve({ ok: true });
          }

          reject(new Error('Unknown action: ' + action));
        } catch (e) {
          reject(e);
        }
      }, 60);
    });
  };
})();