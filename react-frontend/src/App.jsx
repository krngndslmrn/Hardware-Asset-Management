// src/App.jsx
import React, { useState, useEffect } from "react";
import { BrowserRouter as Router, Routes, Route, Navigate } from "react-router-dom";
import Navbar from "./components/Navbar";
import LoginPage from "./pages/LoginPage.jsx";
import RegisterPage from "./pages/Registerpage.jsx";
import InventoryPage from "./pages/InventoryPage.jsx";
import api from "./axios";

function ProtectedRoute({ user, children }) {
  return user ? children : <Navigate to="/login" replace />;
}

export default function App() {
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const fetchUser = async () => {
      if (!localStorage.getItem("auth_token")) {
        setLoading(false);
        return;
      }

      try {
        const response = await api.get("/api/v1/user");
        setUser(response.data);
      } catch {
        localStorage.removeItem("auth_token");
        setUser(null);
      } finally {
        setLoading(false);
      }
    };
    fetchUser();
  }, []);

  if (loading) {
    return <div className="text-center mt-20">Loading...</div>;
  }

  const logout = async () => {
    try {
      await api.post("/api/v1/logout");
    } finally {
      localStorage.removeItem("auth_token");
      setUser(null);
    }
  };

  return (
    <Router>
      <Navbar user={user} onLogout={logout} />

      <Routes>
        <Route path="/" element={<Navigate to="/inventory" replace />} />
        <Route path="/inventory" element={<ProtectedRoute user={user}><InventoryPage /></ProtectedRoute>} />
        <Route path="/login" element={user ? <Navigate to="/inventory" /> : <LoginPage onLogin={setUser} />} />
        <Route path="/register" element={user ? <Navigate to="/inventory" /> : <RegisterPage />} />
        <Route path="*" element={<Navigate to="/inventory" replace />} />
      </Routes>
    </Router>
  );
}
