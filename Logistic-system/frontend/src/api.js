const BASE = import.meta.env.VITE_API_URL || 'http://localhost:3001';

async function request(path, { method = 'GET', body } = {}) {
  const res = await fetch(BASE + path, {
    method,
    headers: { 'Content-Type': 'application/json' },
    body: body ? JSON.stringify(body) : undefined,
  });
  const data = await res.json().catch(() => ({}));
  if (!res.ok) throw new Error(data.error || 'Something went wrong. Try again.');
  return data;
}

export const api = {
  listDeliveries: () => request('/api/deliveries'),
  createDelivery: (body) => request('/api/deliveries', { method: 'POST', body }),
  getDelivery: (id) => request(`/api/deliveries/${id}`),
  updateDelivery: (id, body) => request(`/api/deliveries/${id}`, { method: 'PATCH', body }),
  assign: (id, driver_id) => request(`/api/deliveries/${id}/assign`, { method: 'POST', body: { driver_id } }),
  setStatus: (id, status, note) => request(`/api/deliveries/${id}/status`, { method: 'POST', body: { status, note } }),
  confirm: (id, body) => request(`/api/deliveries/${id}/confirm`, { method: 'POST', body }),
  listDrivers: () => request('/api/drivers'),
  createDriver: (body) => request('/api/drivers', { method: 'POST', body }),
  track: (code) => request(`/api/track?code=${encodeURIComponent(code)}`),
};
