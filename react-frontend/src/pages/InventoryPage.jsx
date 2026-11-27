import { useCallback, useEffect, useState } from "react";
import {
  AlertTriangle,
  ArrowDownToLine,
  ArrowLeft,
  ArrowRight,
  ArrowUpFromLine,
  Boxes,
  ClipboardList,
  Edit3,
  PackagePlus,
  Plus,
  RefreshCw,
  Search,
  Trash2,
  Warehouse as WarehouseIcon,
  X,
} from "lucide-react";
import api from "../axios";
import "./inventory.css";

const blankItem = {
  sku: "",
  name: "",
  category: "",
  unit: "piece",
  warehouse_id: "",
  low_stock_threshold: "5",
  initial_stock: "0",
  description: "",
};

const blankWarehouse = { code: "", name: "", address: "", description: "" };

function getErrorMessage(error) {
  const validationErrors = error.response?.data?.errors;
  if (validationErrors) {
    return Object.values(validationErrors).flat().join(" ");
  }

  return error.response?.data?.message
    || "Could not connect to the inventory service. Check the backend connection and database setup.";
}

function Quantity({ value, unit }) {
  return <>{Number(value || 0).toLocaleString()} {unit}</>;
}

function StatusBadge({ item }) {
  const quantity = Number(item.quantity);
  const status = quantity <= 0 ? "Out of stock" : quantity <= Number(item.low_stock_threshold) ? "Low stock" : "Available";
  const className = quantity <= 0 ? "is-empty" : quantity <= Number(item.low_stock_threshold) ? "is-low" : "is-available";

  return <span className={`inventory-badge ${className}`}>{status}</span>;
}

function Modal({ title, onClose, children }) {
  return (
    <div className="inventory-modal-backdrop" role="presentation" onMouseDown={(event) => {
      if (event.target === event.currentTarget) onClose();
    }}>
      <section className="inventory-modal" role="dialog" aria-modal="true" aria-label={title}>
        <div className="inventory-modal-heading">
          <h2>{title}</h2>
          <button type="button" className="inventory-icon-button" aria-label="Close dialog" onClick={onClose}><X size={20} /></button>
        </div>
        {children}
      </section>
    </div>
  );
}

export default function InventoryPage() {
  const [report, setReport] = useState(null);
  const [items, setItems] = useState(null);
  const [movements, setMovements] = useState(null);
  const [page, setPage] = useState(1);
  const [search, setSearch] = useState("");
  const [stockStatus, setStockStatus] = useState("");
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState("");
  const [notice, setNotice] = useState("");
  const [itemDialog, setItemDialog] = useState(null);
  const [itemDraft, setItemDraft] = useState(blankItem);
  const [warehouseDialog, setWarehouseDialog] = useState(null);
  const [warehouseDraft, setWarehouseDraft] = useState(blankWarehouse);
  const [movementDialog, setMovementDialog] = useState(null);
  const [movementDraft, setMovementDraft] = useState({ quantity: "", reference: "", notes: "" });

  const refresh = useCallback(async () => {
    setLoading(true);
    setError("");

    try {
      const params = { page };
      if (search.trim()) params.search = search.trim();
      if (stockStatus) params.stock_status = stockStatus;

      const [reportResponse, itemResponse, movementResponse] = await Promise.all([
        api.get("/api/v1/inventory-reports"),
        api.get("/api/v1/inventory-items", { params }),
        api.get("/api/v1/stock-movements"),
      ]);

      setReport(reportResponse.data.data);
      setItems(itemResponse.data.data);
      setMovements(movementResponse.data.data);
    } catch (requestError) {
      setError(getErrorMessage(requestError));
    } finally {
      setLoading(false);
    }
  }, [page, search, stockStatus]);

  useEffect(() => {
    const timer = window.setTimeout(refresh, search ? 250 : 0);
    return () => window.clearTimeout(timer);
  }, [refresh, search]);

  const startNewItem = () => {
    setItemDraft({
      ...blankItem,
      warehouse_id: String(report?.warehouses?.[0]?.id ?? ""),
    });
    setItemDialog({ mode: "create" });
  };

  const startEditItem = (item) => {
    setItemDraft({
      sku: item.sku,
      name: item.name,
      category: item.category || "",
      unit: item.unit,
      warehouse_id: String(item.warehouse_id),
      low_stock_threshold: String(item.low_stock_threshold),
      description: item.description || "",
    });
    setItemDialog({ mode: "edit", item });
  };

  const saveItem = async (event) => {
    event.preventDefault();
    setSaving(true);
    setError("");

    const payload = {
      ...itemDraft,
      low_stock_threshold: Number(itemDraft.low_stock_threshold),
    };

    try {
      if (itemDialog.mode === "create") {
        await api.post("/api/v1/inventory-items", {
          ...payload,
          warehouse_id: Number(itemDraft.warehouse_id),
          initial_stock: Number(itemDraft.initial_stock),
        });
        setNotice("Inventory item created.");
      } else {
        await api.put(`/api/v1/inventory-items/${itemDialog.item.id}`, {
          ...payload,
          warehouse_id: Number(itemDraft.warehouse_id),
        });
        setNotice("Inventory item updated.");
      }

      setItemDialog(null);
      await refresh();
    } catch (requestError) {
      setError(getErrorMessage(requestError));
    } finally {
      setSaving(false);
    }
  };

  const recordMovement = async (event) => {
    event.preventDefault();
    setSaving(true);
    setError("");

    try {
      await api.post(
        `/api/v1/inventory-items/${movementDialog.item.id}/stock-${movementDialog.type}`,
        { ...movementDraft, quantity: Number(movementDraft.quantity) },
      );
      setNotice(`Stock-${movementDialog.type} recorded. Inventory quantity updated.`);
      setMovementDialog(null);
      setMovementDraft({ quantity: "", reference: "", notes: "" });
      await refresh();
    } catch (requestError) {
      setError(getErrorMessage(requestError));
    } finally {
      setSaving(false);
    }
  };

  const saveWarehouse = async (event) => {
    event.preventDefault();
    setSaving(true);
    setError("");

    try {
      if (warehouseDialog.mode === "create") {
        await api.post("/api/v1/warehouses", warehouseDraft);
        setNotice("Warehouse created.");
      } else {
        await api.put(`/api/v1/warehouses/${warehouseDialog.warehouse.id}`, warehouseDraft);
        setNotice("Warehouse updated.");
      }

      setWarehouseDialog(null);
      await refresh();
    } catch (requestError) {
      setError(getErrorMessage(requestError));
    } finally {
      setSaving(false);
    }
  };

  const deleteItem = async (item) => {
    if (!window.confirm(`Delete "${item.name}"? Items with stock history cannot be deleted.`)) return;

    setError("");
    try {
      await api.delete(`/api/v1/inventory-items/${item.id}`);
      setNotice("Inventory item deleted.");
      await refresh();
    } catch (requestError) {
      setError(getErrorMessage(requestError));
    }
  };

  const deleteWarehouse = async (warehouse) => {
    if (!window.confirm(`Delete warehouse "${warehouse.name}"? Warehouses with inventory items cannot be deleted.`)) return;

    setError("");
    try {
      await api.delete(`/api/v1/warehouses/${warehouse.id}`);
      setNotice("Warehouse deleted.");
      await refresh();
    } catch (requestError) {
      setError(getErrorMessage(requestError));
    }
  };

  const openWarehouse = (warehouse) => {
    setWarehouseDraft({
      code: warehouse?.code || "",
      name: warehouse?.name || "",
      address: warehouse?.address || "",
      description: warehouse?.description || "",
    });
    setWarehouseDialog(warehouse ? { mode: "edit", warehouse } : { mode: "create" });
  };

  const summary = report?.summary;

  return (
    <main className="inventory-page">
      <header className="inventory-page-header" id="overview">
        <div>
          <p className="inventory-eyebrow">OPERATIONS</p>
          <h1>Inventory Management</h1>
          <p className="inventory-subtitle">Track supplies, warehouse records, and every stock movement.</p>
        </div>
        <div className="inventory-header-actions">
          <button type="button" className="inventory-button inventory-button-secondary" onClick={() => refresh()} disabled={loading}>
            <RefreshCw size={17} /> Refresh
          </button>
          <button type="button" className="inventory-button inventory-button-primary" onClick={startNewItem} disabled={!report?.warehouses?.length}>
            <PackagePlus size={18} /> Add item
          </button>
        </div>
      </header>

      {error && <div className="inventory-alert inventory-alert-error" role="alert"><AlertTriangle size={18} />{error}</div>}
      {notice && <div className="inventory-alert inventory-alert-success" role="status">{notice}<button type="button" aria-label="Dismiss" onClick={() => setNotice("")}><X size={16} /></button></div>}

      {report?.warehouses?.length === 0 && (
        <div className="inventory-alert inventory-alert-info">
          <WarehouseIcon size={18} /> Create a warehouse before adding inventory items.
        </div>
      )}

      <section className="inventory-stats" aria-label="Inventory summary">
        <article className="inventory-stat-card">
          <span className="inventory-stat-icon stat-purple"><Boxes size={20} /></span>
          <p>Total items</p><strong>{loading && !summary ? "—" : summary?.item_count ?? 0}</strong>
        </article>
        <article className="inventory-stat-card">
          <span className="inventory-stat-icon stat-blue"><PackagePlus size={20} /></span>
          <p>Units on hand</p><strong>{loading && !summary ? "—" : Number(summary?.total_quantity || 0).toLocaleString()}</strong>
        </article>
        <article className="inventory-stat-card">
          <span className="inventory-stat-icon stat-amber"><AlertTriangle size={20} /></span>
          <p>Low stock</p><strong>{loading && !summary ? "—" : summary?.low_stock_count ?? 0}</strong>
        </article>
        <article className="inventory-stat-card">
          <span className="inventory-stat-icon stat-red"><WarehouseIcon size={20} /></span>
          <p>Out of stock</p><strong>{loading && !summary ? "—" : summary?.out_of_stock_count ?? 0}</strong>
        </article>
      </section>

      <section className="inventory-card" id="inventory-items">
        <div className="inventory-section-heading">
          <div>
            <h2><Boxes size={19} /> Supplies</h2>
            <p>Stock levels update automatically when stock-in or stock-out is recorded.</p>
          </div>
          <div className="inventory-filters">
            <label className="inventory-search">
              <Search size={17} />
              <input value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder="Search SKU or item" aria-label="Search inventory" />
            </label>
            <select aria-label="Filter by stock status" value={stockStatus} onChange={(event) => { setStockStatus(event.target.value); setPage(1); }}>
              <option value="">All stock</option>
              <option value="available">Available</option>
              <option value="low_stock">Low stock</option>
              <option value="out_of_stock">Out of stock</option>
            </select>
          </div>
        </div>

        <div className="inventory-table-wrap">
          <table className="inventory-table">
            <thead>
              <tr><th>Item</th><th>Warehouse</th><th>Quantity</th><th>Low-stock alert</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
              {items?.data?.map((item) => (
                <tr key={item.id}>
                  <td><strong>{item.name}</strong><span className="inventory-cell-detail">{item.sku}{item.category ? ` · ${item.category}` : ""}</span></td>
                  <td>{item.warehouse?.name || "—"}</td>
                  <td><strong><Quantity value={item.quantity} unit={item.unit} /></strong></td>
                  <td><Quantity value={item.low_stock_threshold} unit={item.unit} /></td>
                  <td><StatusBadge item={item} /></td>
                  <td>
                    <div className="inventory-row-actions">
                      <button type="button" className="inventory-action-in" onClick={() => { setMovementDialog({ item, type: "in" }); setMovementDraft({ quantity: "", reference: "", notes: "" }); }} aria-label={`Stock in ${item.name}`}><ArrowDownToLine size={16} /><span>Stock-in</span></button>
                      <button type="button" className="inventory-action-out" onClick={() => { setMovementDialog({ item, type: "out" }); setMovementDraft({ quantity: "", reference: "", notes: "" }); }} aria-label={`Stock out ${item.name}`}><ArrowUpFromLine size={16} /><span>Stock-out</span></button>
                      <button type="button" className="inventory-icon-button" onClick={() => startEditItem(item)} aria-label={`Edit ${item.name}`}><Edit3 size={16} /></button>
                      <button type="button" className="inventory-icon-button danger" onClick={() => deleteItem(item)} aria-label={`Delete ${item.name}`}><Trash2 size={16} /></button>
                    </div>
                  </td>
                </tr>
              ))}
              {!loading && items?.data?.length === 0 && <tr><td className="inventory-empty" colSpan="6">No inventory items match these filters.</td></tr>}
              {loading && !items && <tr><td className="inventory-empty" colSpan="6">Loading inventory…</td></tr>}
            </tbody>
          </table>
        </div>
        {items && items.last_page > 1 && (
          <div className="inventory-pagination">
            <span>Page {items.current_page} of {items.last_page} · {items.total} items</span>
            <div>
              <button type="button" className="inventory-button inventory-button-secondary" disabled={!items.prev_page_url || loading} onClick={() => setPage((current) => current - 1)}><ArrowLeft size={16} /> Previous</button>
              <button type="button" className="inventory-button inventory-button-secondary" disabled={!items.next_page_url || loading} onClick={() => setPage((current) => current + 1)}>Next <ArrowRight size={16} /></button>
            </div>
          </div>
        )}
      </section>

      <div className="inventory-lower-grid">
        <section className="inventory-card" id="warehouses">
          <div className="inventory-section-heading">
            <div><h2><WarehouseIcon size={19} /> Warehouses</h2><p>Locations and item counts for your stock records.</p></div>
            <button type="button" className="inventory-button inventory-button-secondary" onClick={() => openWarehouse(null)}><Plus size={17} /> Add warehouse</button>
          </div>
          <div className="warehouse-list">
            {report?.warehouses?.map((warehouse) => (
              <article className="warehouse-row" key={warehouse.id}>
                <span className="warehouse-symbol"><WarehouseIcon size={20} /></span>
                <div className="warehouse-details">
                  <strong>{warehouse.name}</strong>
                  <span>{warehouse.code}{warehouse.address ? ` · ${warehouse.address}` : ""}</span>
                  <small>{warehouse.item_count} items · {Number(warehouse.total_quantity).toLocaleString()} units · {warehouse.low_stock_count} low</small>
                </div>
                <div className="inventory-row-actions">
                  <button type="button" className="inventory-icon-button" aria-label={`Edit ${warehouse.name}`} onClick={() => openWarehouse(warehouse)}><Edit3 size={16} /></button>
                  <button type="button" className="inventory-icon-button danger" aria-label={`Delete ${warehouse.name}`} onClick={() => deleteWarehouse(warehouse)}><Trash2 size={16} /></button>
                </div>
              </article>
            ))}
            {!loading && !report?.warehouses?.length && <p className="inventory-empty">No warehouses yet. Add one to start recording inventory.</p>}
          </div>
        </section>

        <section className="inventory-card" id="movements">
          <div className="inventory-section-heading">
            <div><h2><ClipboardList size={19} /> Recent movements</h2><p>Audited stock-in and stock-out history.</p></div>
          </div>
          <div className="movement-list">
            {movements?.data?.slice(0, 8).map((movement) => (
              <article className="movement-row" key={movement.id}>
                <span className={`movement-symbol ${movement.type === "in" ? "movement-in" : "movement-out"}`}>
                  {movement.type === "in" ? <ArrowDownToLine size={17} /> : <ArrowUpFromLine size={17} />}
                </span>
                <div className="movement-details">
                  <strong>{movement.inventory_item?.name || "Inventory item"}</strong>
                  <span>{movement.type === "in" ? "Stock-in" : "Stock-out"} · {movement.inventory_item?.warehouse?.name || "Warehouse"}{movement.reference ? ` · ${movement.reference}` : ""}</span>
                  <small>{new Date(movement.created_at).toLocaleString()} · {movement.user?.name || "Staff"}</small>
                </div>
                <div className={`movement-quantity ${movement.type === "in" ? "quantity-in" : "quantity-out"}`}>
                  {movement.type === "in" ? "+" : "−"}{Number(movement.quantity).toLocaleString()}
                  <small>Balance {Number(movement.quantity_after).toLocaleString()}</small>
                </div>
              </article>
            ))}
            {!loading && !movements?.data?.length && <p className="inventory-empty">No stock movements have been recorded.</p>}
          </div>
        </section>
      </div>

      {summary && (
        <section className="inventory-report-note">
          <div><ClipboardList size={19} /><strong>Inventory report</strong></div>
          <p>
            {summary.warehouse_count} warehouses · {Number(summary.stock_in_quantity).toLocaleString()} units received · {Number(summary.stock_out_quantity).toLocaleString()} units released · {summary.out_of_stock_count} items out of stock.
          </p>
        </section>
      )}

      {itemDialog && (
        <Modal title={itemDialog.mode === "create" ? "Add inventory item" : "Update inventory item"} onClose={() => setItemDialog(null)}>
          <form className="inventory-form" onSubmit={saveItem}>
            <div className="inventory-form-grid">
              <label>Item name<input required maxLength="255" value={itemDraft.name} onChange={(event) => setItemDraft({ ...itemDraft, name: event.target.value })} /></label>
              <label>SKU<input required maxLength="255" value={itemDraft.sku} onChange={(event) => setItemDraft({ ...itemDraft, sku: event.target.value })} /></label>
              <label>Category<input maxLength="255" value={itemDraft.category} onChange={(event) => setItemDraft({ ...itemDraft, category: event.target.value })} /></label>
              <label>Unit<input required maxLength="32" value={itemDraft.unit} onChange={(event) => setItemDraft({ ...itemDraft, unit: event.target.value })} placeholder="piece, box, kg…" /></label>
              {itemDialog.mode === "create" && (
                <label>Warehouse<select required value={itemDraft.warehouse_id} onChange={(event) => setItemDraft({ ...itemDraft, warehouse_id: event.target.value })}>
                  <option value="">Choose warehouse</option>
                  {report?.warehouses?.map((warehouse) => <option key={warehouse.id} value={warehouse.id}>{warehouse.name} ({warehouse.code})</option>)}
                </select></label>
              )}
              <label>Low-stock threshold<input required type="number" min="0" step="0.001" value={itemDraft.low_stock_threshold} onChange={(event) => setItemDraft({ ...itemDraft, low_stock_threshold: event.target.value })} /></label>
              {itemDialog.mode === "create" && <label>Initial stock<input required type="number" min="0" step="0.001" value={itemDraft.initial_stock} onChange={(event) => setItemDraft({ ...itemDraft, initial_stock: event.target.value })} /></label>}
            </div>
            <label>Description<textarea rows="3" value={itemDraft.description} onChange={(event) => setItemDraft({ ...itemDraft, description: event.target.value })} /></label>
            {itemDialog.mode === "edit" && <p className="inventory-form-hint">Use Stock-in or Stock-out to change the on-hand quantity. Each change is recorded in the movement history.</p>}
            <div className="inventory-form-actions"><button type="button" className="inventory-button inventory-button-secondary" onClick={() => setItemDialog(null)}>Cancel</button><button type="submit" className="inventory-button inventory-button-primary" disabled={saving}>{saving ? "Saving…" : "Save item"}</button></div>
          </form>
        </Modal>
      )}

      {movementDialog && (
        <Modal title={`Stock-${movementDialog.type}: ${movementDialog.item.name}`} onClose={() => setMovementDialog(null)}>
          <form className="inventory-form" onSubmit={recordMovement}>
            <p className="movement-current-balance">Current balance: <strong><Quantity value={movementDialog.item.quantity} unit={movementDialog.item.unit} /></strong></p>
            <label>Quantity<input required type="number" min="0.001" step="0.001" value={movementDraft.quantity} onChange={(event) => setMovementDraft({ ...movementDraft, quantity: event.target.value })} /></label>
            <label>Reference<input maxLength="255" value={movementDraft.reference} onChange={(event) => setMovementDraft({ ...movementDraft, reference: event.target.value })} placeholder="Purchase order or release reference" /></label>
            <label>Notes<textarea rows="3" value={movementDraft.notes} onChange={(event) => setMovementDraft({ ...movementDraft, notes: event.target.value })} /></label>
            {movementDialog.type === "out" && <p className="inventory-form-hint">Stock-out cannot exceed the available quantity.</p>}
            <div className="inventory-form-actions"><button type="button" className="inventory-button inventory-button-secondary" onClick={() => setMovementDialog(null)}>Cancel</button><button type="submit" className="inventory-button inventory-button-primary" disabled={saving}>{saving ? "Recording…" : `Record stock-${movementDialog.type}`}</button></div>
          </form>
        </Modal>
      )}

      {warehouseDialog && (
        <Modal title={warehouseDialog.mode === "create" ? "Add warehouse" : "Update warehouse"} onClose={() => setWarehouseDialog(null)}>
          <form className="inventory-form" onSubmit={saveWarehouse}>
            <label>Warehouse name<input required maxLength="255" value={warehouseDraft.name} onChange={(event) => setWarehouseDraft({ ...warehouseDraft, name: event.target.value })} /></label>
            <label>Warehouse code<input required maxLength="255" value={warehouseDraft.code} onChange={(event) => setWarehouseDraft({ ...warehouseDraft, code: event.target.value })} /></label>
            <label>Address<input value={warehouseDraft.address} onChange={(event) => setWarehouseDraft({ ...warehouseDraft, address: event.target.value })} /></label>
            <label>Description<textarea rows="3" value={warehouseDraft.description} onChange={(event) => setWarehouseDraft({ ...warehouseDraft, description: event.target.value })} /></label>
            <div className="inventory-form-actions"><button type="button" className="inventory-button inventory-button-secondary" onClick={() => setWarehouseDialog(null)}>Cancel</button><button type="submit" className="inventory-button inventory-button-primary" disabled={saving}>{saving ? "Saving…" : "Save warehouse"}</button></div>
          </form>
        </Modal>
      )}
    </main>
  );
}
