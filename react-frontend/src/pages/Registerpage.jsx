import { useState } from "react";
import { ArrowRight, Boxes, CircleAlert, LockKeyhole, UserRound } from "lucide-react";
import { useNavigate } from "react-router-dom";
import api from "../axios";
import "./inventory.css";

const RegisterPage = () => {
  const navigate = useNavigate();
  const [name, setName] = useState("");
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [passwordConfirm, setPasswordConfirm] = useState("");
  const [error, setError] = useState("");
  const [success, setSuccess] = useState("");
  const [submitting, setSubmitting] = useState(false);

  const handleRegister = async (event) => {
    event.preventDefault();
    setError("");
    setSuccess("");

    if (password !== passwordConfirm) {
      setError("Passwords do not match.");
      return;
    }

    setSubmitting(true);

    try {
      await api.post("/api/v1/register", {
        name,
        email,
        password,
        password_confirmation: passwordConfirm,
      });

      setSuccess("Account created. Redirecting to staff sign in…");
      window.setTimeout(() => navigate("/login"), 1600);
    } catch (requestError) {
      if (requestError.response) {
        const validationErrors = requestError.response.data.errors || {};
        setError(Object.values(validationErrors).flat().join(" ") || requestError.response.data.message);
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
          <h1>Keep every<br />supply accounted for.</h1>
          <p>Give staff one secure place to manage stock levels, incoming supplies, releases, and warehouse records.</p>
        </div>
        <div className="inventory-auth-story-footer">Clear stock records. Confident operations.</div>
      </section>

      <section className="inventory-auth-panel">
        <div className="inventory-auth-form">
          <div className="inventory-auth-mobile-logo"><Boxes size={22} /> Stockroom</div>
          <span className="inventory-auth-form-kicker">STAFF ACCESS</span>
          <h2>Create your account</h2>
          <p className="inventory-auth-description">Register a staff account to access inventory management.</p>

          {error && <div className="inventory-alert inventory-alert-error" role="alert"><CircleAlert size={18} />{error}</div>}
          {success && <div className="inventory-alert inventory-alert-success" role="status">{success}</div>}

          <form onSubmit={handleRegister} className="inventory-auth-fields">
            <label>Full name
              <span className="inventory-password-input">
                <UserRound size={17} />
                <input type="text" autoComplete="name" placeholder="Your name" value={name} onChange={(event) => setName(event.target.value)} required />
              </span>
            </label>
            <label>Email address
              <input type="email" autoComplete="email" placeholder="you@company.com" value={email} onChange={(event) => setEmail(event.target.value)} required />
            </label>
            <label>Password
              <span className="inventory-password-input">
                <LockKeyhole size={17} />
                <input type="password" autoComplete="new-password" placeholder="At least 6 characters" value={password} onChange={(event) => setPassword(event.target.value)} minLength="6" required />
              </span>
            </label>
            <label>Confirm password
              <span className="inventory-password-input">
                <LockKeyhole size={17} />
                <input type="password" autoComplete="new-password" placeholder="Enter your password again" value={passwordConfirm} onChange={(event) => setPasswordConfirm(event.target.value)} minLength="6" required />
              </span>
            </label>
            <button type="submit" className="inventory-auth-submit" disabled={submitting}>
              {submitting ? "Creating account…" : "Create staff account"} {!submitting && <ArrowRight size={18} />}
            </button>
          </form>

          <p className="inventory-auth-register">
            Already have an account?{" "}
            <button type="button" onClick={() => navigate("/login")}>Sign in</button>
          </p>
        </div>
      </section>
    </main>
  );
};

export default RegisterPage;
