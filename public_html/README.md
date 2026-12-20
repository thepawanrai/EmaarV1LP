# Emaar Elara — Production PHP Website (Hostinger Deployment Guide)

Pure **PHP, HTML5, CSS3, and Vanilla JavaScript** landing page and lead-capture backend built for **Emaar Elara** (`CP, Sector 7, Gomti Nagar Extension, Lucknow, Uttar Pradesh`), developed by **Emaar India Limited** and marketed by **GreenNest Realtors** (*Selective Homes. Exclusive Living.*).

Zero Node.js, npm, Composer, Vite, or framework dependencies are required for Hostinger production deployment.

---

## 1. How to Upload to Hostinger

1. Log in to **Hostinger hPanel** → **Files** → **File Manager** (or connect via FTP/SFTP).
2. Open your domain's `public_html` directory.
3. Upload **the entire contents inside `/public_html`** directly into your Hostinger `public_html` root so that `index.php`, `thank-you.php`, `privacy-policy.php`, `terms.php`, `disclaimer.php`, `.htaccess`, `handlers/`, `includes/`, `storage/`, and `assets/` sit at the top level of `public_html/`.
4. Ensure PHP version **8.1 or 8.2** is selected in **hPanel → Advanced → PHP Configuration**.
5. Confirm directory permissions: `storage/` should be writable by PHP (`0750` or `0755`), while `.htaccess` blocks all direct browser access to `storage/` and `includes/`.

---

## 2. How to Configure the Business Email

Open `/includes/config.php` and verify `$contact_config`:

```php
'business_email'  => 'greennestlko@gmail.com',
'mail_from_email' => 'noreply@yourdomain.com', // Must match your Hostinger domain
```

- **Recommended on Hostinger (SMTP)**: Create an email account in Hostinger hPanel (e.g., `noreply@yourdomain.com`), set `$smtp_config['enabled'] = true;` in `/includes/config.php`, and enter `smtp.hostinger.com`, port `465` (`ssl`), and your mailbox credentials. No Composer packages are needed—`includes/mailer.php` includes a native PHP socket SMTP client.

---

## 3. How to Configure Google Ads & GA4 Tracking

Open `/includes/config.php` and update `$tracking_config`:

```php
'gtm_container_id'            => 'GTM-XXXXXXX',
'ga4_measurement_id'          => 'G-XXXXXXXXXX',
'google_ads_conversion_id'    => 'AW-XXXXXXXXXX',
'google_ads_conversion_label' => 'AbCdEfGhIjKlMnOpQrSt',
```

- Conversion events fire **only on `/thank-you.php`** after verified server-side persistence, and are guarded by `$_SESSION['last_lead']['conversion_fired']` so refreshing `/thank-you.php` **never** fires duplicate conversions.
- No PII (names, mobile numbers, or emails) is ever sent to Google Ads or Google Analytics.

---

## 4. How to Test the Enquiry Form

1. Visit your live domain with sample campaign parameters:
   `https://yourdomain.com/?utm_source=google&utm_medium=cpc&utm_campaign=emaar_elara_test&gclid=test123`
2. Test validation errors (empty name, invalid 10-digit mobile).
3. Submit a valid enquiry using the hero form, bottom enquiry form, or any modal.
4. Confirm redirect to `/thank-you.php` displaying your Reference ID (`ELARA-...`) and confirmation state.
5. Refresh `/thank-you.php` and verify no duplicate lead row or duplicate conversion event fires.
6. Attempt direct browser access to `https://yourdomain.com/storage/leads/enquiries.csv` — verify Apache returns **403 Forbidden**.

---

## 5. Replacing Visual Placeholders with Official Project Renders

All SVG placeholder visuals are clearly labeled and stored inside `/public_html/assets/images/` (`hero/`, `floor-plans/`, `gallery/`, `developer/`). Replace them with official Emaar Elara architectural renders and floor plans when supplied, and update the matching paths in `/public_html/includes/config.php`.

---

## 6. How to Connect Google Sheets (Google Apps Script)

1. Open your Google Sheet and click **Extensions → Apps Script**.
2. Paste `/google-apps-script/Code.gs` and deploy as a Web App (`Execute as: Me`, `Who has access: Anyone`).
3. Paste the Web App URL into `$google_sheets_config['webhook_url']` inside `/public_html/includes/config.php`.
