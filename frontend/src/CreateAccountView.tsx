import { useState, type FormEvent } from "react";
import { useMembership } from "./MembershipContext";

export const CreateAccountView = () => {
  const { register, error } = useMembership();
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [busy, setBusy] = useState(false);
  const [localError, setLocalError] = useState<string | null>(null);

  const submit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setLocalError(null);
    setBusy(true);
    await register(email, password);
    setBusy(false);
  };

  const displayError = localError ?? error;

  return (
    <section className="auth-page" aria-labelledby="create-account-title">
      <div className="auth-page-inner">
        <p className="eyebrow">Membership</p>
        <h2 id="create-account-title">Create account</h2>
        <p className="field-note">
          Create a LinguaeOmnibus account to unlock sentence analysis and reserved lexical tools.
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
              placeholder="At least 8 characters"
              required
              minLength={8}
              autoComplete="new-password"
            />
          </label>

          {displayError !== null && (
            <p className="error-message" role="alert">{displayError}</p>
          )}

          <button className="submit-button" type="submit" disabled={busy}>
            {busy ? "Creating account…" : "Create account"}
          </button>
        </form>
      </div>
    </section>
  );
};
