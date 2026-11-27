import React, { useState } from "react";
import { Link, useLocation } from "react-router-dom";
import { AlertTriangle, Boxes, ClipboardList, LogIn, LogOut, Warehouse } from "lucide-react";

export default function Navbar({ user, onLogout }) {
  const location = useLocation();
  const [logoutError, setLogoutError] = useState("");

  const handleLogout = async () => {
    setLogoutError("");
    try {
      await onLogout();
    } catch {
      setLogoutError("Could not reach the server to revoke your session. Your local sign-in has been cleared.");
    }
  };

  const links = [
    { to: "/inventory", label: "Overview", icon: <ClipboardList size={20} /> },
    { to: "/inventory#inventory-items", label: "Inventory", icon: <Boxes size={20} /> },
    { to: "/inventory#warehouses", label: "Warehouses", icon: <Warehouse size={20} /> },
    { to: "/inventory#movements", label: "Stock movements", icon: <AlertTriangle size={20} /> },
  ];

  return (
    <nav className="inventory-nav">
      <Link className="inventory-brand" to="/inventory">
        <span className="inventory-brand-icon"><Boxes size={21} /></span>
        <span><strong>Stockroom</strong><small>Inventory &amp; Warehouse</small></span>
      </Link>
      {user && (
        <div className="inventory-nav-links">
          {links.map(({ to, label, icon }) => {
            const isActive = to === "/inventory"
              ? location.pathname === "/inventory" && !location.hash
              : location.pathname === "/inventory" && location.hash === `#${to.split("#")[1]}`;
            return (
              <Link key={to} to={to} className={`inventory-nav-link ${isActive ? "active" : ""}`}>
                {icon}<span>{label}</span>
              </Link>
            );
          })}
        </div>
      )}
      <div className="inventory-nav-account">
        {user ? (
          <>
            <span className="inventory-nav-user">{user.name}</span>
            <button type="button" className="inventory-nav-signout" onClick={handleLogout}><LogOut size={17} /><span>Sign out</span></button>
          </>
        ) : (
          <>
            <Link className="inventory-nav-login" to="/login"><LogIn size={17} />Sign in</Link>
            <Link className="inventory-nav-register" to="/register">Create account</Link>
          </>
        )}
      </div>
      {logoutError && <p role="alert" className="fixed right-4 top-20 z-[60] rounded-lg bg-red-100 px-4 py-3 text-sm text-red-800 shadow">{logoutError}</p>}
    </nav>
  );
}
