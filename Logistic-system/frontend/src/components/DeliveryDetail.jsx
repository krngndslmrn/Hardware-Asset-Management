import { useEffect, useState } from 'react';
import { api } from '../api.js';
import { Drawer, Field, StatusBadge, RouteLine, Timeline, fmt } from './ui.jsx';

const ACTION = {
  picked_up: 'Mark picked up',
  in_transit: 'Mark in transit',
  out_for_delivery: 'Out for delivery',
  delivered: 'Mark delivered',
  failed: 'Report failed attempt',
  cancelled: 'Cancel delivery',
  pending: 'Reschedule',
};

export default function DeliveryDetail({ id, drivers, onClose, onChanged }) {
  const [d, setD] = useState(null);
  const [edit, setEdit] = useState(null);
  const [driverId, setDriverId] = useState('');
  const [note, setNote] = useState('');
  const [receipt, setReceipt] = useState({ received_by: '', receipt_notes: '' });
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [saved, setSaved] = useState('');

  async function load() {
    const data = await api.getDelivery(id);
    setD(data);
    setDriverId(data.driver_id ? String(data.driver_id) : '');
    setEdit({
      item_description: data.item_description || '',
      quantity: data.quantity,
      weight_kg: data.weight_kg ?? '',
      priority: data.priority,
      recipient_name: data.recipient_name || '',
      recipient_phone: data.recipient_phone || '',
      delivery_address: data.delivery_address || '',
      scheduled_date: data.scheduled_date ? data.scheduled_date.slice(0, 10) : '',
      notes: data.notes || '',
    });
  }

  useEffect(() => { load().catch((e) => setError(e.message)); }, [id]);

  async function run(fn, message) {
    setBusy(true); setError(''); setSaved('');
    try {
      await fn();
      await load();
      onChanged();
      if (message) setSaved(message);
    } catch (e) {
      setError(e.message);
    } finally {
      setBusy(false);
    }
  }

  if (!d) return <Drawer title="Delivery" onClose={onClose}>{error ? <p className="error">{error}</p> : <p className="muted">Loading…</p>}</Drawer>;

  const setE = (k) => (e) => setEdit({ ...edit, [k]: e.target.value });

  return (
    <Drawer title={d.tracking_code} onClose={onClose}>
      <div className="summary">
        <StatusBadge status={d.status} />
        <RouteLine status={d.status} />
      </div>
      <p className="lead">{d.quantity} × {d.item_description}</p>
      <dl className="facts">
        <dt>From</dt><dd>{d.pickup_address}{d.sender_name ? ` · ${d.sender_name}` : ''}</dd>
        <dt>To</dt><dd>{d.delivery_address} · {d.recipient_name}{d.recipient_phone ? ` (${d.recipient_phone})` : ''}</dd>
        <dt>Driver</dt><dd>{d.driver_name ? `${d.driver_name}${d.driver_vehicle ? ` · ${d.driver_vehicle}` : ''}${d.driver_plate ? ` ${d.driver_plate}` : ''}` : 'Not assigned'}</dd>
        <dt>Scheduled</dt><dd>{d.scheduled_date ? d.scheduled_date.slice(0, 10) : '—'}</dd>
        <dt>Delivered</dt><dd>{fmt(d.delivered_at)}</dd>
        {d.status === 'received' && (<><dt>Received by</dt><dd>{d.received_by} · {fmt(d.received_at)}{d.receipt_notes ? ` — ${d.receipt_notes}` : ''}</dd></>)}
      </dl>

      {error && <p className="error">{error}</p>}
      {saved && <p className="ok">{saved}</p>}

      {d.can_assign && (
        <section className="block">
          <h3>Assign driver</h3>
          <div className="row">
            <select value={driverId} onChange={(e) => setDriverId(e.target.value)}>
              <option value="">Choose a driver…</option>
              {drivers.map((dr) => (
                <option key={dr.id} value={dr.id}>{dr.name} ({dr.active_deliveries} active)</option>
              ))}
            </select>
            <button className="btn primary" disabled={busy || !driverId} onClick={() => run(() => api.assign(id, driverId), 'Driver assigned.')}>
              {d.status === 'assigned' ? 'Reassign' : 'Assign'}
            </button>
          </div>
          {drivers.length === 0 && <p className="muted">No drivers yet. Add one in the Drivers tab.</p>}
        </section>
      )}

      {d.next_statuses.length > 0 && (
        <section className="block">
          <h3>Update status</h3>
          <input value={note} onChange={(e) => setNote(e.target.value)} placeholder="Add a note (optional)" />
          <div className="row wrap">
            {d.next_statuses.map((s) => (
              <button
                key={s}
                className={`btn ${s === 'failed' || s === 'cancelled' ? 'danger' : 'primary'}`}
                disabled={busy}
                onClick={() => run(async () => { await api.setStatus(id, s, note); setNote(''); }, 'Status updated.')}
              >
                {ACTION[s] || s}
              </button>
            ))}
          </div>
        </section>
      )}

      {d.can_confirm && (
        <section className="block">
          <h3>Confirm receipt</h3>
          <Field label="Received by"><input value={receipt.received_by} onChange={(e) => setReceipt({ ...receipt, received_by: e.target.value })} placeholder="Name of the person who received it" /></Field>
          <Field label="Notes"><input value={receipt.receipt_notes} onChange={(e) => setReceipt({ ...receipt, receipt_notes: e.target.value })} placeholder="Condition of items, remarks" /></Field>
          <button className="btn success" disabled={busy || !receipt.received_by.trim()} onClick={() => run(() => api.confirm(id, receipt), 'Receipt confirmed.')}>
            Confirm receipt
          </button>
        </section>
      )}

      <details className="block">
        <summary>Edit delivery details</summary>
        <div className="grid">
          <Field label="Item description" wide><input value={edit.item_description} onChange={setE('item_description')} /></Field>
          <Field label="Quantity"><input type="number" min="1" value={edit.quantity} onChange={setE('quantity')} /></Field>
          <Field label="Weight (kg)"><input type="number" step="0.01" value={edit.weight_kg} onChange={setE('weight_kg')} /></Field>
          <Field label="Recipient name"><input value={edit.recipient_name} onChange={setE('recipient_name')} /></Field>
          <Field label="Recipient phone"><input value={edit.recipient_phone} onChange={setE('recipient_phone')} /></Field>
          <Field label="Delivery address" wide><input value={edit.delivery_address} onChange={setE('delivery_address')} /></Field>
          <Field label="Scheduled date"><input type="date" value={edit.scheduled_date} onChange={setE('scheduled_date')} /></Field>
          <Field label="Priority">
            <select value={edit.priority} onChange={setE('priority')}>
              <option value="normal">Normal</option><option value="urgent">Urgent</option><option value="fragile">Fragile</option>
            </select>
          </Field>
          <Field label="Notes" wide><textarea rows="3" value={edit.notes} onChange={setE('notes')} /></Field>
          <div className="wide actions">
            <button className="btn" disabled={busy} onClick={() => run(() => api.updateDelivery(id, edit), 'Details saved.')}>Save details</button>
          </div>
        </div>
      </details>

      <section className="block">
        <h3>History</h3>
        <Timeline events={d.events} />
      </section>
    </Drawer>
  );
}
