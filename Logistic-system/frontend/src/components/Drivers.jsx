import { useState } from 'react';
import { api } from '../api.js';
import { Field } from './ui.jsx';

export default function Drivers({ drivers, onChanged }) {
  const [f, setF] = useState({ name: '', phone: '', vehicle: '', plate: '' });
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);
  const set = (k) => (e) => setF({ ...f, [k]: e.target.value });

  async function add(e) {
    e.preventDefault();
    setBusy(true); setError('');
    try {
      await api.createDriver(f);
      setF({ name: '', phone: '', vehicle: '', plate: '' });
      onChanged();
    } catch (err) {
      setError(err.message);
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="two-col">
      <section>
        <h2>Drivers</h2>
        {drivers.length === 0 ? (
          <p className="empty">No drivers yet. Add your first driver to start assigning deliveries.</p>
        ) : (
          <div className="table-wrap">
            <table>
              <thead><tr><th>Name</th><th>Phone</th><th>Vehicle</th><th>Active</th></tr></thead>
              <tbody>
                {drivers.map((d) => (
                  <tr key={d.id}>
                    <td><strong>{d.name}</strong></td>
                    <td>{d.phone || '—'}</td>
                    <td>{[d.vehicle, d.plate].filter(Boolean).join(' · ') || '—'}</td>
                    <td>{d.active_deliveries}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </section>
      <section>
        <h2>Add driver</h2>
        <form onSubmit={add} className="grid one">
          <Field label="Full name"><input required value={f.name} onChange={set('name')} /></Field>
          <Field label="Phone"><input value={f.phone} onChange={set('phone')} /></Field>
          <Field label="Vehicle"><input value={f.vehicle} onChange={set('vehicle')} placeholder="Motorcycle, van, truck" /></Field>
          <Field label="Plate number"><input value={f.plate} onChange={set('plate')} /></Field>
          {error && <p className="error">{error}</p>}
          <button className="btn primary" disabled={busy}>Add driver</button>
        </form>
      </section>
    </div>
  );
}
