import { useState, type FormEvent } from "react";
import { useMembership } from "./MembershipContext";

export const SignInView = () => {
  const { login, error } = useMembership();
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [busy, setBusy] = useState(false);
  const [localError, setLocalError] = useState<string | null>(null);

  const submit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setLocalError(null);
    setBusy(true);
    await login(email, password);
    setBusy(false);
  };

  const displayError = localError ?? error;

  return (
    <section className="auth-page" aria-labelledby="signin-title">
      <div className="auth-page-inner">
        <p className="eyebrow">Membership</p>
        <h2 id="signin-title">Sign in</h2>
        <p className="field-note">
          Use your LinguaeOmnibus account to access sentence analysis and member-only tools.
        </p>

        <form className="auth-form" onSubmit={submit}>
          <label className="auth-field">
            <span>Email</span>
            <input
              type="email"
              value={email}
              onChange={(event) => setEmail(event.currentTarget.value)}
              placeholder="you@example.com"
              required
              autoComplete="email"
            />
          </label>

          <label className="auth-field">
            <span>Password</span>
            <input
              type="password"
              value={password}
              onChange={(event) => setPassword(event.currentTarget.value)}
              placeholder="Your password"
              required
              autoComplete="current-password"
            />
          </label>

          {displayError !== null && (
            <p className="error-message" role="alert">{displayError}</p>
          )}

          <button className="submit-button" type="submit" disabled={busy}>
            {busy ? "Signing in…" : "Sign in"}
          </button>
        </form>
      </div>
    </section>
  );
};
