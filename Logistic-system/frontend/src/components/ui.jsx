export const STAGES = ['pending', 'assigned', 'picked_up', 'in_transit', 'out_for_delivery', 'delivered', 'received'];

export const LABELS = {
  pending: 'Pending',
  assigned: 'Assigned',
  picked_up: 'Picked up',
  in_transit: 'In transit',
  out_for_delivery: 'Out for delivery',
  delivered: 'Delivered',
  received: 'Received',
  failed: 'Failed',
  cancelled: 'Cancelled',
};

export const fmt = (d) =>
  d ? new Date(d).toLocaleString('en-PH', { dateStyle: 'medium', timeStyle: 'short' }) : '—';

export const StatusBadge = ({ status }) => (
  <span className={`badge s-${status}`}>{LABELS[status] || status}</span>
);

// A row of stops showing how far the delivery has travelled.
export function RouteLine({ status }) {
  const at = STAGES.indexOf(status);
  if (at < 0) return <span className="muted">Stopped</span>;
  return (
    <div className="route" role="img" aria-label={`Stage ${at + 1} of ${STAGES.length}: ${LABELS[status]}`}>
      {STAGES.map((s, i) => (
        <span key={s} className={`stop ${i < at ? 'done' : i === at ? 'now' : ''}`} />
      ))}
    </div>
  );
}

export const Field = ({ label, children, wide }) => (
  <label className={`field ${wide ? 'wide' : ''}`}>
    <span>{label}</span>
    {children}
  </label>
);

export function Drawer({ title, onClose, children }) {
  return (
    <div className="overlay" onClick={onClose}>
      <aside className="drawer" onClick={(e) => e.stopPropagation()} role="dialog" aria-label={title}>
        <header className="drawer-head">
          <h2>{title}</h2>
          <button className="btn ghost" onClick={onClose}>Close</button>
        </header>
        <div className="drawer-body">{children}</div>
      </aside>
    </div>
  );
}

export function Timeline({ events }) {
  return (
    <ol className="timeline">
      {events.map((e, i) => (
        <li key={i}>
          <StatusBadge status={e.status} />
          <div>
            {e.note && <p>{e.note}</p>}
            <small className="muted">{fmt(e.created_at)}</small>
          </div>
        </li>
      ))}
    </ol>
  );
}
