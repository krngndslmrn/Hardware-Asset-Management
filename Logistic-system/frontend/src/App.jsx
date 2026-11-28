import { useEffect, useMemo, useState } from 'react';
import { api } from './api.js';
import { LABELS, StatusBadge, RouteLine, fmt } from './components/ui.jsx';
import DeliveryForm from './components/DeliveryForm.jsx';
import DeliveryDetail from './components/DeliveryDetail.jsx';
import Drivers from './components/Drivers.jsx';
import Track from './components/Track.jsx';

const TABS = [
  ['deliveries', 'Deliveries'],
  ['drivers', 'Drivers'],
  ['track', 'Track'],
];

export default function App() {
  const [tab, setTab] = useState('deliveries');
  const [deliveries, setDeliveries] = useState([]);
  const [drivers, setDrivers] = useState([]);
  const [filter, setFilter] = useState('all');
  const [search, setSearch] = useState('');
  const [openId, setOpenId] = useState(null);
  const [creating, setCreating] = useState(false);
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(true);

  async function refresh() {
    try {
      const [dl, dr] = await Promise.all([api.listDeliveries(), api.listDrivers()]);
      setDeliveries(dl);
      setDrivers(dr);
      setError('');
    } catch (e) {
      setError(e.message + ' — check that the backend is running and /api/setup has been opened once.');
    } finally {
      setLoading(false);
    }
  }
  useEffect(() => { refresh(); }, []);

  const counts = useMemo(() => {
    const c = { all: deliveries.length };
    deliveries.forEach((d) => { c[d.status] = (c[d.status] || 0) + 1; });
    return c;
  }, [deliveries]);

  const visible = deliveries.filter((d) => {
    if (filter !== 'all' && d.status !== filter) return false;
    const q = search.trim().toLowerCase();
    if (!q) return true;
    return [d.tracking_code, d.item_description, d.recipient_name, d.driver_name]
      .some((v) => (v || '').toLowerCase().includes(q));
  });

  return (
    <div className="shell">
      <nav className="side">
        <div className="brand">Dispatch</div>
        {TABS.map(([key, label]) => (
          <button key={key} className={`nav ${tab === key ? 'on' : ''}`} onClick={() => setTab(key)}>{label}</button>
        ))}
      </nav>

      <main className="main">
        {error && <p className="error banner">{error}</p>}

        {tab === 'deliveries' && (
          <>
            <div className="page-head">
              <h1>Deliveries</h1>
              <button className="btn primary" onClick={() => setCreating(true)}>New request</button>
            </div>

            <div className="filters">
              <input className="search" value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Search code, item, recipient, driver" />
              <div className="chips">
                {['all', ...Object.keys(LABELS)].map((s) => (
                  <button key={s} className={`chip ${filter === s ? 'on' : ''}`} onClick={() => setFilter(s)}>
                    {s === 'all' ? 'All' : LABELS[s]} <b>{counts[s] || 0}</b>
                  </button>
                ))}
              </div>
            </div>

            {loading ? <p className="muted">Loading…</p> : visible.length === 0 ? (
              <p className="empty">{deliveries.length === 0 ? 'No deliveries yet. Create the first request to get started.' : 'Nothing matches this filter.'}</p>
            ) : (
              <div className="table-wrap">
                <table className="clickable">
                  <thead><tr><th>Tracking</th><th>Item</th><th>Recipient</th><th>Driver</th><th>Progress</th><th>Status</th></tr></thead>
                  <tbody>
                    {visible.map((d) => (
                      <tr key={d.id} onClick={() => setOpenId(d.id)} tabIndex={0} onKeyDown={(e) => e.key === 'Enter' && setOpenId(d.id)}>
                        <td className="code">{d.tracking_code}</td>
                        <td>{d.quantity} × {d.item_description}{d.priority !== 'normal' && <span className={`pri ${d.priority}`}>{d.priority}</span>}</td>
                        <td>{d.recipient_name}<small className="muted block-s">{fmt(d.created_at)}</small></td>
                        <td>{d.driver_name || <span className="muted">Unassigned</span>}</td>
                        <td><RouteLine status={d.status} /></td>
                        <td><StatusBadge status={d.status} /></td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </>
        )}

        {tab === 'drivers' && <Drivers drivers={drivers} onChanged={refresh} />}
        {tab === 'track' && <Track />}
      </main>

      {creating && (
        <DeliveryForm
          onClose={() => setCreating(false)}
          onCreated={(d) => { setCreating(false); refresh(); setOpenId(d.id); }}
        />
      )}
      {openId && <DeliveryDetail id={openId} drivers={drivers} onClose={() => setOpenId(null)} onChanged={refresh} />}
    </div>
  );
}
