import { useState, type FormEvent } from "react";
import { useMembership } from "./MembershipContext";

type AuthMode = "login" | "register";

export const MembershipPanel = () => {
  const { member, login, register, logout, error, isMember } = useMembership();
  const [mode, setMode] = useState<AuthMode>("login");
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [busy, setBusy] = useState(false);
  const [localError, setLocalError] = useState<string | null>(null);

  const submit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setLocalError(null);
    setBusy(true);
    try {
      const ok = mode === "login"
        ? await login(email, password)
        : await register(email, password);
      if (ok) {
        setEmail("");
        setPassword("");
      }
    } finally {
      setBusy(false);
    }
  };

  if (isMember && member !== null) {
    return (
      <section className="membership-panel signed-in" aria-label="Membership status">
        <div className="membership-identity">
          <div className="membership-avatar" aria-hidden="true">
            {member.email.charAt(0).toUpperCase()}
          </div>
          <div>
            <p className="eyebrow">Signed in as</p>
            <p className="membership-email">{member.email}</p>
          </div>
        </div>
        <button className="membership-logout" type="button" onClick={logout}>
          Sign out
        </button>
      </section>
    );
  }

  const displayError = localError ?? error;

  return (
    <section className="membership-panel" aria-label="Membership sign-in">
      <div className="membership-tabs" role="tablist">
        <button
          role="tab"
          aria-selected={mode === "login"}
          className={mode === "login" ? "membership-tab active" : "membership-tab"}
          type="button"
          onClick={() => { setMode("login"); setLocalError(null); }}
        >
          Sign in
        </button>
        <button
          role="tab"
          aria-selected={mode === "register"}
          className={mode === "register" ? "membership-tab active" : "membership-tab"}
          type="button"
          onClick={() => { setMode("register"); setLocalError(null); }}
        >
          Create account
        </button>
      </div>

      <form className="membership-form" onSubmit={submit}>
        <label className="membership-field">
          <span className="field-note">Email</span>
          <input
            type="email"
            value={email}
            onChange={(event) => setEmail(event.currentTarget.value)}
            placeholder="you@example.com"
            required
            autoComplete="email"
          />
        </label>

        <label className="membership-field">
          <span className="field-note">Password</span>
          <input
            type="password"
            value={password}
            onChange={(event) => setPassword(event.currentTarget.value)}
            placeholder={mode === "register" ? "At least 8 characters" : "Your password"}
            required
            minLength={mode === "register" ? 8 : undefined}
            autoComplete={mode === "register" ? "new-password" : "current-password"}
          />
        </label>

        {displayError !== null && (
          <p className="error-message" role="alert">{displayError}</p>
        )}

        <button className="submit-button" type="submit" disabled={busy}>
          {busy
            ? "Please wait…"
            : mode === "login"
              ? "Sign in"
              : "Create account"}
        </button>
      </form>
    </section>
  );
};
