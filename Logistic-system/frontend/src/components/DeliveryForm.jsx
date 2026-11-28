import { useState } from 'react';
import { api } from '../api.js';
import { Drawer, Field } from './ui.jsx';

const EMPTY = {
  item_description: '', quantity: 1, weight_kg: '', priority: 'normal',
  sender_name: '', sender_phone: '', pickup_address: '',
  recipient_name: '', recipient_phone: '', delivery_address: '',
  scheduled_date: '', notes: '',
};

export default function DeliveryForm({ onClose, onCreated }) {
  const [f, setF] = useState(EMPTY);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const set = (k) => (e) => setF({ ...f, [k]: e.target.value });

  async function submit(e) {
    e.preventDefault();
    setBusy(true);
    setError('');
    try {
      const created = await api.createDelivery(f);
      onCreated(created);
    } catch (err) {
      setError(err.message);
      setBusy(false);
    }
  }

  return (
    <Drawer title="New delivery request" onClose={onClose}>
      <form onSubmit={submit} className="grid">
        <Field label="Item description" wide>
          <input required value={f.item_description} onChange={set('item_description')} placeholder="e.g. 3 boxes of printer paper" />
        </Field>
        <Field label="Quantity"><input type="number" min="1" value={f.quantity} onChange={set('quantity')} /></Field>
        <Field label="Weight (kg)"><input type="number" min="0" step="0.01" value={f.weight_kg} onChange={set('weight_kg')} /></Field>
        <Field label="Priority">
          <select value={f.priority} onChange={set('priority')}>
            <option value="normal">Normal</option>
            <option value="urgent">Urgent</option>
            <option value="fragile">Fragile</option>
          </select>
        </Field>
        <Field label="Scheduled date"><input type="date" value={f.scheduled_date} onChange={set('scheduled_date')} /></Field>

        <Field label="Sender name"><input value={f.sender_name} onChange={set('sender_name')} /></Field>
        <Field label="Sender phone"><input value={f.sender_phone} onChange={set('sender_phone')} /></Field>
        <Field label="Pickup address" wide><input required value={f.pickup_address} onChange={set('pickup_address')} /></Field>

        <Field label="Recipient name"><input required value={f.recipient_name} onChange={set('recipient_name')} /></Field>
        <Field label="Recipient phone"><input value={f.recipient_phone} onChange={set('recipient_phone')} /></Field>
        <Field label="Delivery address" wide><input required value={f.delivery_address} onChange={set('delivery_address')} /></Field>

        <Field label="Notes" wide><textarea rows="3" value={f.notes} onChange={set('notes')} placeholder="Gate code, landmarks, handling instructions" /></Field>

        {error && <p className="error wide">{error}</p>}
        <div className="wide actions">
          <button className="btn primary" disabled={busy}>{busy ? 'Saving…' : 'Create request'}</button>
        </div>
      </form>
    </Drawer>
  );
}
