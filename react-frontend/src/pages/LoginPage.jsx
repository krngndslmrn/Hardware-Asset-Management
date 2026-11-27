import { useState } from "react";
import { ArrowRight, Boxes, CircleAlert, LockKeyhole, PackageCheck, Warehouse } from "lucide-react";
import { useNavigate } from "react-router-dom";
import api from "../axios";
import "./inventory.css";

const LoginPage = ({ onLogin }) => {
  const navigate = useNavigate();
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [error, setError] = useState("");
  const [submitting, setSubmitting] = useState(false);

  const handleLogin = async (e) => {
    e.preventDefault();
    setError("");
    setSubmitting(true);

    try {
      const response = await api.post("/api/v1/login", { email, password });
      const { user, token } = response.data.data;
      localStorage.setItem("auth_token", token);
      onLogin(user);
      navigate("/inventory");
    } catch (err) {
      if (err.response) {
        setError(err.response.data.message || "Login failed");
      } else {
        setError("Unable to reach the server. Check that the Laravel backend is running.");
      }
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <main className="inventory-auth-shell">
      <section className="inventory-auth-story">
        <div className="inventory-auth-logo"><Boxes size={24} /><span>Stockroom</span></div>
        <div className="inventory-auth-story-content">
          <span className="inventory-auth-kicker">INVENTORY &amp; WAREHOUSE MANAGEMENT</span>
          <h1>Your stock.<br />Always in control.</h1>
          <p>One place to manage supplies, follow stock movements, and keep every warehouse organized.</p>
          <div className="inventory-auth-feature"><PackageCheck size={19} /><span>Track available and low-stock items</span></div>
          <div className="inventory-auth-feature"><Warehouse size={19} /><span>Manage warehouse records</span></div>
          <div className="inventory-auth-feature"><Boxes size={19} /><span>Record every stock-in and stock-out</span></div>
        </div>
        <div className="inventory-auth-story-footer">Clear stock records. Confident operations.</div>
      </section>

      <section className="inventory-auth-panel">
        <div className="inventory-auth-form">
          <div className="inventory-auth-mobile-logo"><Boxes size={22} /> Stockroom</div>
          <span className="inventory-auth-form-kicker">STAFF ACCESS</span>
          <h2>Welcome back</h2>
          <p className="inventory-auth-description">Sign in to manage your inventory and warehouse operations.</p>

          {error && <div className="inventory-alert inventory-alert-error" role="alert"><CircleAlert size={18} />{error}</div>}

          <form onSubmit={handleLogin} className="inventory-auth-fields">
            <label>Email address
              <input
                type="email"
                autoComplete="username"
                placeholder="you@company.com"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                required
              />
            </label>

            <label>Password
              <span className="inventory-password-input">
                <LockKeyhole size={17} />
                <input
                  type="password"
                  autoComplete="current-password"
                  placeholder="Enter your password"
                  value={password}
                  onChange={(e) => setPassword(e.target.value)}
                  required
                />
              </span>
            </label>

            <button type="submit" className="inventory-auth-submit" disabled={submitting}>
              {submitting ? "Signing in…" : "Sign in to inventory"} {!submitting && <ArrowRight size={18} />}
            </button>
          </form>

          <p className="inventory-auth-register">
            New to the system?{" "}
            <button type="button" onClick={() => navigate("/register")}>Create a staff account</button>
          </p>
        </div>
      </section>
    </main>
  );
};

export default LoginPage;
