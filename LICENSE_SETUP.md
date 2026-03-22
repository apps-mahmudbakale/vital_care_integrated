# License & Feature Toggle Setup Guide

This document covers the full setup flow for licensing and feature toggle access in Nova Venus Core.
All sensitive key operations are performed via terminal (SSH) — nothing is generated or set through the UI.

---

## 1. Initial Setup (first deployment)

SSH into the server and run the following from the project root:

### 1a. Generate a License Key

```bash
php artisan license:generate --days=365 --notes="Hospital Name"
```

For a custom expiry date:

```bash
php artisan license:generate --until=2027-01-01 --notes="Hospital Name"
```

Copy the `NV-...` key from the output.

### 1b. Set the Feature Toggle Access Key

```bash
php artisan license:set-access-key
```

You will be prompted to enter a password (min 8 characters). This is stored as a bcrypt hash — the plaintext is never saved.

To set it non-interactively (e.g. in a deploy script):

```bash
php artisan license:set-access-key --key="your-secure-password"
```

---

## 2. Activating the License (in the UI)

1. Log in as a **super-admin** and navigate to **System → License**.
2. The "Activate / Renew License" card is locked by default.
3. Click **Enter Password** and enter the Feature Toggle access key set in step 1b.
4. Once unlocked, paste the `NV-...` license key and click **Activate License**.

> The license panel lock is session-based and expires after 2 hours.

---

## 3. Unlocking Feature Toggles (in the UI)

1. Navigate to **System → Settings**.
2. In the **Feature Toggles** section, click **Unlock Feature Toggles**.
3. Enter the access key set in step 1b.
4. Toggles remain unlocked for **2 hours**, after which they auto-lock.
5. You can manually lock them at any time via the **Lock** button or from the License page.

---

## 4. Renewing the License

Generate a new key via terminal (step 1a) and activate it through the UI (step 2).
The old license record is replaced automatically.

---

## 5. Changing the Feature Toggle Access Key

Run the command again — it replaces the existing hash:

```bash
php artisan license:set-access-key
```

> After changing the key, any active feature toggle sessions will remain valid until they expire (up to 2 hours). The new key takes effect on the next unlock attempt.

---

## 6. Security Notes

- Never share the access key or license key in plain text.
- The access key hash is stored in a separate SQLite `license` database connection, isolated from the main application database.
- The license key is HMAC-signed — tampered keys are rejected on activation.
- The `SIGN_SECRET` in `LicenseService` should be changed per deployment and kept out of version control.
