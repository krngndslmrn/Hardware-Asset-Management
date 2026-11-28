import { useState } from 'react';
import { api } from '../api.js';
import { StatusBadge, RouteLine, Timeline, fmt } from './ui.jsx';

export default function Track() {
  const [code, setCode] = useState('');
  const [result, setResult] = useState(null);
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);

  async function search(e) {
    e.preventDefault();
    setBusy(true); setError(''); setResult(null);
    try {
      setResult(await api.track(code));
    } catch (err) {
      setError(err.message);
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="narrow">
      <h2>Track a delivery</h2>
      <form onSubmit={search} className="row">
        <input className="code-input" value={code} onChange={(e) => setCode(e.target.value)} placeholder="TRK-XXXXXXXX" />
        <button className="btn primary" disabled={busy || !code.trim()}>Track</button>
      </form>
      {error && <p className="error">{error}</p>}
      {result && (
        <div className="block">
          <div className="summary"><StatusBadge status={result.status} /><RouteLine status={result.status} /></div>
          <p className="lead">{result.item_description}</p>
          <p className="muted">For {result.recipient_name} · requested {fmt(result.created_at)}</p>
          <Timeline events={result.events} />
        </div>
      )}
    </div>
  );
}
