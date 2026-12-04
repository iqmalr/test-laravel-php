// PHASE: smoke | warmup | steady | ramp | spike. MAX_RPS only used by ramp/spike.  RATE (default 50) sets warmup/steady req per second.
import http from 'k6/http';
import { check } from 'k6';

const BASE = __ENV.BASE_URL || 'http://localhost:8000';
const PHASE = __ENV.PHASE || 'smoke';
const MAX_RPS = Number(__ENV.MAX_RPS || 500);
const RATE = Number(__ENV.RATE || 50);
const EMAIL = __ENV.EMAIL || 'admin@example.com';
const PASSWORD = __ENV.PASSWORD || 'password';

// mix: 80% products, 20% sales-summary
const arrival = (rate, duration) => ({
  executor: 'constant-arrival-rate', rate, timeUnit: '1s', duration,
  preAllocatedVUs: 100, maxVUs: 2000,
});
const ramping = (stages) => ({
  executor: 'ramping-arrival-rate', startRate: 1, timeUnit: '1s', stages,
  preAllocatedVUs: 200, maxVUs: 5000,
});

const PHASES = {
  smoke: arrival(5, '15s'),
  warmup: arrival(RATE, '30s'),
  steady: arrival(RATE, '5m'),
  ramp: ramping([{ target: MAX_RPS, duration: '20m' }]),
  spike: ramping([
    { target: 50, duration: '10s' },
    { target: MAX_RPS, duration: '5s' },
    { target: MAX_RPS, duration: '30s' },
    { target: 50, duration: '5s' },
    { target: 50, duration: '30s' }, // recovery
  ]),
};

export const options = {
  scenarios: { [PHASE]: PHASES[PHASE] },
  summaryTrendStats: ['avg', 'med', 'p(90)', 'p(95)', 'p(99)', 'max'],
  tags: { stack: __ENV.STACK || 'unknown', phase: PHASE },
};

const CATS_WEEK = [1, 2, 3], REGS_WEEK = [1, 2, 3, 4];
const CATS_MONTH = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10], REGS_MONTH = [1, 2, 3, 4, 5, 6, 7, 8];
const ids = (k, a) => a.map((i) => `${k}[]=${i}`).join('&');
const SALES = [
  `date_from=2026-03-01&date_to=2026-03-07&${ids('category_ids', CATS_WEEK)}&${ids('region_ids', REGS_WEEK)}`,
  `date_from=2026-03-01&date_to=2026-03-31&${ids('category_ids', CATS_MONTH)}&${ids('region_ids', REGS_MONTH)}`,
];

// login once, bcrypt is CPU-bound and would measure bcrypt, not the runtime
export function setup() {
  const login = http.post(`${BASE}/api/login`, JSON.stringify({ email: EMAIL, password: PASSWORD }),
    { headers: { 'Content-Type': 'application/json' } });
  if (login.status !== 200) throw new Error(`login failed: ${login.status} ${login.body}`);
  const headers = { Authorization: `Bearer ${login.json('token')}` };

  // fetch it once. field name differs per stack: probe common ones
  const page = http.get(`${BASE}/api/products?per_page=20`, { headers }).json();
  const cursor = page.next_cursor || (page.meta && page.meta.next_cursor) || (page.links && page.links.next) || null;
  console.log(`cursor: ${cursor ? 'found' : 'NOT FOUND, only first page tested; fix probe'}`);
  return { headers, cursor };
}

export default function (d) {
  if (Math.random() < 0.8) {
    const q = d.cursor && Math.random() < 0.5 ? `&cursor=${encodeURIComponent(d.cursor)}` : '';
    const r = http.get(`${BASE}/api/products?per_page=20${q}`, { headers: d.headers, tags: { name: 'products' } });
    check(r, { 'products 200': (x) => x.status === 200 });
  } else {
    const q = SALES[Math.floor(Math.random() * SALES.length)];
    const r = http.get(`${BASE}/api/reports/sales-summary?${q}`, { headers: d.headers, tags: { name: 'sales-summary' } });
    check(r, { 'sales 200': (x) => x.status === 200 });
  }
}
