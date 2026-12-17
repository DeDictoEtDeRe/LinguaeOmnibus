## 2026-12-16

### Membership UI as dedicated views
- Added a compact masthead account area beside the emblem with exactly two controls:
  - Sign in
  - Create account
- Clicking either control now opens a dedicated account view instead of an inline panel.
- Added new frontend files:
  - `frontend/src/SignInView.tsx`
  - `frontend/src/CreateAccountView.tsx`
- Updated `frontend/src/App.tsx` to:
  - add `signin` and `create-account` to the app view state
  - render the account views as separate pages/sections
  - keep the header limited to account navigation buttons and, when signed in, a signed-in state with sign-out
- Updated `frontend/src/styles.css` with styling for:
  - compact header account buttons
  - dedicated account pages
- Removed the obsolete `frontend/src/MembershipPanel.tsx`, which had been used for the previous inline membership panel.

### Verification
- Rebuilt the lighttpd/frontend image via Docker Compose.
- Recreated `container-lighttpd-1` and confirmed the live page returns HTTP 200.
- PHP-FPM remained healthy during the update.
