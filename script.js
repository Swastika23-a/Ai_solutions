// =============================
// AI-Solutions Prototype Logic
// Matches: form fields + events + admin KPIs per spec:contentReference[oaicite:3]{index=3}
// =============================

// Keys for localStorage (demo only)
const STORAGE_KEY = 'ai_solutions_submissions_v1';
const EVENT_KEY   = 'ai_solutions_event_regs_v1';

// -------- Submissions helpers --------
function getSubmissions() {
  return JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
}
function saveSubmission(entry) {
  const data = getSubmissions();
  data.push(entry);
  localStorage.setItem(STORAGE_KEY, JSON.stringify(data));
}

// -------- Event registration helpers --------
function getEventRegs() {
  return JSON.parse(localStorage.getItem(EVENT_KEY) || '[]');
}
function saveEventReg(eventId, email) {
  const regs = getEventRegs();
  regs.push({ eventId, email, ts: Date.now() });
  localStorage.setItem(EVENT_KEY, JSON.stringify(regs));
}

// -------- Default events (for demo) --------
const DEFAULT_EVENTS = [
  { id: 'ev1', title: 'Live Demo: AI Assistant',  date: '2025-10-05', location: 'Online',
    desc: 'Walkthrough of employee Q&A automation.' },
  { id: 'ev2', title: 'Prototype Workshop',       date: '2025-10-18', location: 'Sunderland HQ',
    desc: 'Rapid prototyping tips & case studies.' },
  { id: 'ev3', title: 'Ask-Me-Anything',          date: '2025-11-02', location: 'Online',
    desc: 'Bring your use-cases; we advise live.' }
];

// -------- Render events (events.html) --------
function renderEvents() {
  const el = document.getElementById('events-list');
  if (!el) return;

  el.innerHTML = '';
  DEFAULT_EVENTS.forEach(ev => {
    const card = document.createElement('div');
    card.className = 'card';
    card.innerHTML = `
      <h3>${ev.title}</h3>
      <p><strong>Date:</strong> ${ev.date} • <strong>Location:</strong> ${ev.location}</p>
      <p>${ev.desc}</p>
      <form data-event-id="${ev.id}" class="event-form" aria-label="Register for ${ev.title}">
        <label>Email to register
          <input type="email" name="email" required placeholder="name@example.com"/>
        </label>
        <div class="actions">
          <button type="submit">Register</button>
          <span class="mini-status" aria-live="polite"></span>
        </div>
      </form>
    `;
    el.appendChild(card);
  });

  document.querySelectorAll('.event-form').forEach(f => {
    f.addEventListener('submit', (e) => {
      e.preventDefault();
      const id = f.getAttribute('data-event-id');
      const email = new FormData(f).get('email');
      saveEventReg(id, email);
      const status = f.querySelector('.mini-status');
      status.textContent = 'Registered!';
      setTimeout(() => (status.textContent = ''), 1800);
      f.reset();
    });
  });
}

// -------- Handle contact/demo form (contact.html) --------
function wireContactForm() {
  const demoForm = document.getElementById('demo-form');
  if (!demoForm) return;

  const statusEl = document.getElementById('form-status');
  demoForm.addEventListener('submit', (e) => {
    e.preventDefault();
    const data = new FormData(demoForm);
    const entry = {
      ts: Date.now(),
      name: data.get('name'),
      email: data.get('email'),
      phone: data.get('phone'),
      company: data.get('company'),
      country: data.get('country'),
      interest: data.get('interest'),
      joinEvents: data.get('joinEvents') === 'on'
    };
    saveSubmission(entry);
    statusEl.textContent = 'Submitted! We will contact you soon.';
    demoForm.reset();
    setTimeout(() => { statusEl.textContent = ''; }, 2000);
  });
}

// ---- Populate full ISO country list if #country-select exists ----
function populateCountries(){
  const sel = document.getElementById('country-select');
  if(!sel) return;
  const keepFirst = Array.from(sel.options).slice(0,1); // 'Select…'
  const countries = [
    'United Kingdom','Afghanistan','Albania','Algeria','Andorra','Angola','Antigua and Barbuda','Argentina','Armenia','Australia','Austria','Azerbaijan',
    'Bahamas','Bahrain','Bangladesh','Barbados','Belarus','Belgium','Belize','Benin','Bhutan','Bolivia','Bosnia and Herzegovina','Botswana','Brazil','Brunei','Bulgaria','Burkina Faso','Burundi',
    'Cabo Verde','Cambodia','Cameroon','Canada','Central African Republic','Chad','Chile','China','Colombia','Comoros','Congo (Congo-Brazzaville)','Costa Rica','Cote d\'Ivoire','Croatia','Cuba','Cyprus','Czechia',
    'Democratic Republic of the Congo','Denmark','Djibouti','Dominica','Dominican Republic',
    'Ecuador','Egypt','El Salvador','Equatorial Guinea','Eritrea','Estonia','Eswatini','Ethiopia',
    'Fiji','Finland','France',
    'Gabon','Gambia','Georgia','Germany','Ghana','Greece','Grenada','Guatemala','Guinea','Guinea-Bissau','Guyana',
    'Haiti','Honduras','Hungary',
    'Iceland','India','Indonesia','Iran','Iraq','Ireland','Israel','Italy',
    'Jamaica','Japan','Jordan',
    'Kazakhstan','Kenya','Kiribati','Kuwait','Kyrgyzstan',
    'Laos','Latvia','Lebanon','Lesotho','Liberia','Libya','Liechtenstein','Lithuania','Luxembourg',
    'Madagascar','Malawi','Malaysia','Maldives','Mali','Malta','Marshall Islands','Mauritania','Mauritius','Mexico','Micronesia','Moldova','Monaco','Mongolia','Montenegro','Morocco','Mozambique','Myanmar',
    'Namibia','Nauru','Nepal','Netherlands','Nicaragua','Niger','Nigeria','North Korea','North Macedonia','Norway',
    'Oman',
    'Pakistan','Palau','Panama','Papua New Guinea','Paraguay','Peru','Philippines','Poland','Portugal',
    'Qatar',
    'Romania','Russia','Rwanda',
    'Saint Kitts and Nevis','Saint Lucia','Saint Vincent and the Grenadines','Samoa','San Marino','Sao Tome and Principe','Saudi Arabia','Senegal','Serbia','Seychelles','Sierra Leone','Singapore','Slovakia','Slovenia','Solomon Islands','Somalia','South Africa','South Korea','South Sudan','Spain','Sri Lanka','Sudan','Suriname','Sweden','Switzerland','Syria',
    'Taiwan','Tajikistan','Tanzania','Thailand','Timor-Leste','Togo','Tonga','Trinidad and Tobago','Tunisia','Turkey','Turkmenistan','Tuvalu',
    'Uganda','Ukraine','United Arab Emirates','United Kingdom','United States','Uruguay','Uzbekistan',
    'Vanuatu','Vatican City','Venezuela','Vietnam',
    'Yemen',
    'Zambia','Zimbabwe'
  ];
  sel.innerHTML = '';
  keepFirst.forEach(o => sel.appendChild(o));
  countries.forEach(name => {
    const opt = document.createElement('option');
    opt.value = name; opt.textContent = name; sel.appendChild(opt);
  });
}

// ---- Simple chatbot widget ----
(function(){
  const toggle = document.getElementById('cbToggle');
  const panel = document.getElementById('cbPanel');
  const closeBtn = document.getElementById('cbClose');
  const input = document.getElementById('cbInput');
  const send  = document.getElementById('cbSend');
  const msgs  = document.getElementById('cbMessages');
  if (!toggle || !panel) return;

  function open(){ panel.style.display='grid'; input && input.focus(); }
  function close(){ panel.style.display='none'; }
  function add(role, text){
    const div = document.createElement('div');
    div.className = role === 'user' ? 'cb-user' : 'cb-bot';
    div.textContent = text; msgs.appendChild(div); msgs.scrollTop = msgs.scrollHeight;
  }
  function help(){
    return 'I can help with: services, demo time, workshop time, events, pricing, contact.';
  }
  function reply(q){
    const t = q.toLowerCase();
    if (t.includes('help') || t === 'hi' || t === 'hello') return help();
    if (t.includes('service')) return 'Our services: Virtual Assistant (FAQ deflection), Rapid Prototyping, and Integration Support. See the Services section on the homepage for details.';
    if (t.includes('time') && (t.includes('demo') || t.includes('session'))) return 'AI Demo Session time: Fridays, 10:00–11:00 AM GMT (Online). Register on the Events page.';
    if ((t.includes('time') || t.includes('when')) && (t.includes('workshop') || t.includes('prototype'))) return 'Prototyping Workshop time: Every 2nd Wednesday, 9:00–10:30 AM GMT (Studio). Register on the Events page.';
    if (t.includes('event')) return 'Upcoming events: AI Demo Session and Prototyping Workshop. Open the Events page to register.';
    if (t.includes('price') || t.includes('cost') || t.includes('pricing')) return 'We offer a free demo, pilot pricing, and custom scale plans. Start with the Contact page for a quote.';
    if (t.includes('demo') || t.includes('schedule')) return 'You can schedule a live demo via the Contact page; we respond within 1 business day.';
    if (t.includes('contact') || t.includes('email') || t.includes('phone')) return 'Use the Contact page form. You can also call from the ribbon on most pages.';
    return 'Noted. ' + help();
  }

  toggle.addEventListener('click', open);
  closeBtn && closeBtn.addEventListener('click', close);
  send && send.addEventListener('click', () => {
    const v = (input.value || '').trim(); if (!v) return; add('user', v); input.value='';
    setTimeout(() => add('bot', reply(v)), 200);
  });
  input && input.addEventListener('keydown', e => { if (e.key === 'Enter') send.click(); });
})();

// -------- Admin dashboard (admin.html) --------
window.renderDashboard = function renderDashboard() {
  const subs = getSubmissions();
  const regs = getEventRegs();

  // KPI counts required by spec: demos, event regs, interest split:contentReference[oaicite:4]{index=4}
  const countDemos     = subs.length;
  const countEvents    = regs.length + subs.filter(s => s.joinEvents).length;
  const countAssistant = subs.filter(s => s.interest === 'ai-assistant' || s.interest === 'both').length;
  const countProto     = subs.filter(s => s.interest === 'prototyping' || s.interest === 'both').length;

  const el = id => document.getElementById(id);
  if (el('count-demos'))     el('count-demos').textContent = countDemos;
  if (el('count-events'))    el('count-events').textContent = countEvents;
  if (el('count-assistant')) el('count-assistant').textContent = countAssistant;
  if (el('count-proto'))     el('count-proto').textContent = countProto;

  // Table (all submissions)
  const tbody = document.querySelector('#submissions-table tbody');
  if (tbody) {
    tbody.innerHTML = subs.map(s => `
      <tr>
        <td>${new Date(s.ts).toLocaleString()}</td>
        <td>${s.name ?? ''}</td>
        <td>${s.email ?? ''}</td>
        <td>${s.phone ?? ''}</td>
        <td>${s.company ?? ''}</td>
        <td>${s.country ?? ''}</td>
        <td>${s.interest ?? ''}</td>
        <td>${s.joinEvents ? 'Yes' : 'No'}</td>
      </tr>
    `).join('');
  }

  // Basic reporting (bar chart)
  const ctx = document.getElementById('barChart');
  if (ctx && ctx.getContext) {
    const c = ctx.getContext('2d');
    const data = [
      { label: 'AI Assistant', value: countAssistant },
      { label: 'Prototyping',  value: countProto },
      { label: 'Events',       value: countEvents },
      { label: 'Demos',        value: countDemos }
    ];
    const W = ctx.width, H = ctx.height;
    c.clearRect(0,0,W,H);

    // axes
    c.strokeStyle = '#64748b';
    c.beginPath(); c.moveTo(40, 10); c.lineTo(40, H-30); c.lineTo(W-10, H-30); c.stroke();

    const maxV = Math.max(1, ...data.map(d => d.value));
    const gap  = 40;
    const barW = (W - 70 - (data.length-1)*gap) / data.length;

    data.forEach((d, i) => {
      const x = 50 + i * (barW + gap);
      const h = Math.round((H - 60) * d.value / maxV);
      const y = (H - 30) - h;

      const grad = c.createLinearGradient(x, y, x, y+h);
      grad.addColorStop(0, '#3b82f6');
      grad.addColorStop(1, '#10b981');
      c.fillStyle = grad;
      c.fillRect(x, y, barW, h);

      c.fillStyle = '#e5e7eb';
      c.font = '12px sans-serif';
      c.textAlign = 'center';
      c.fillText(d.label, x + barW/2, H - 12);
      c.fillText(String(d.value), x + barW/2, y - 6);
    });
  }
};

// -------- Init only what each page needs --------
document.addEventListener('DOMContentLoaded', () => {
  renderEvents();     // safe: does nothing if #events-list not present
  wireContactForm();  // safe: does nothing if #demo-form not present
  populateCountries();
});
