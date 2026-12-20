/**
 * Emaar Elara - Google Sheets Lead Capture Apps Script
 *
 * SETUP INSTRUCTIONS:
 * 1. Open your Google Sheet -> Extensions -> Apps Script.
 * 2. Delete any placeholder code and paste this entire script.
 * 3. (Optional) Set SHARED_SECRET below and copy the exact same value into
 *    $google_sheets_config['secret'] inside /public_html/includes/config.php.
 * 4. Save (Ctrl+S), then click Deploy -> New deployment -> Web app:
 *      - Execute as: Me
 *      - Who has access: Anyone
 * 5. Authorize permissions when prompted, copy the Web App URL (.../exec),
 *    and paste it into $google_sheets_config['webhook_url'] in config.php
 *    with 'enabled' => true.
 */

const DEFAULT_SHEET_NAME = 'Leads';
const SHARED_SECRET = ''; // Optional: set a strong random token matching config.php

const HEADERS = [
  'Lead ID',
  'Date and Time',
  'Full Name',
  'Mobile Number',
  'Email Address',
  'Configuration',
  'Enquiry Type',
  'Purchase Timeline',
  'Enquiry Message',
  'Consent Status',
  'UTM Source',
  'UTM Medium',
  'UTM Campaign',
  'UTM Term',
  'UTM Content',
  'GCLID',
  'Landing Page URL',
  'Form Location',
];

function doGet() {
  return jsonResponse({
    success: true,
    service: 'Emaar Elara Google Sheets Webhook',
    status: 'ready',
  });
}

function doPost(e) {
  const lock = LockService.getScriptLock();
  try {
    lock.waitLock(10000);

    const data = parsePayload(e);

    if (SHARED_SECRET !== '' && String(data.secret || '') !== SHARED_SECRET) {
      return jsonResponse({
        success: false,
        error: 'Unauthorized: invalid shared secret.',
      });
    }

    const sheetName = String(data.sheet_name || DEFAULT_SHEET_NAME).trim() || DEFAULT_SHEET_NAME;
    const sheet = getOrCreateSheet(sheetName);

    const row = [
      safeCell(data.lead_id),
      safeCell(data.created_at || Utilities.formatDate(new Date(), 'Asia/Kolkata', 'yyyy-MM-dd HH:mm:ss')),
      safeCell(data.full_name),
      safeCell(data.mobile),
      safeCell(data.email),
      safeCell(data.configuration),
      safeCell(data.enquiry_type),
      safeCell(data.purchase_timeline),
      safeCell(data.enquiry_message),
      safeCell(data.consent_status),
      safeCell(data.utm_source),
      safeCell(data.utm_medium),
      safeCell(data.utm_campaign),
      safeCell(data.utm_term),
      safeCell(data.utm_content),
      safeCell(data.gclid),
      safeCell(data.landing_url),
      safeCell(data.form_location),
    ];

    sheet.appendRow(row);

    return jsonResponse({
      success: true,
      lead_id: String(data.lead_id || ''),
      sheet: sheetName,
    });
  } catch (err) {
    return jsonResponse({
      success: false,
      error: err && err.message ? err.message : String(err),
    });
  } finally {
    lock.releaseLock();
  }
}

function parsePayload(e) {
  if (e && e.postData && e.postData.contents) {
    try {
      return JSON.parse(e.postData.contents);
    } catch (jsonErr) {
      // Fall through to URL-encoded parameter parsing
    }
  }
  return (e && e.parameter) ? e.parameter : {};
}

function getOrCreateSheet(sheetName) {
  const ss = SpreadsheetApp.getActiveSpreadsheet();
  let sheet = ss.getSheetByName(sheetName);
  if (!sheet) {
    sheet = ss.insertSheet(sheetName);
  }

  if (sheet.getLastRow() === 0) {
    sheet.appendRow(HEADERS);
    const headerRange = sheet.getRange(1, 1, 1, HEADERS.length);
    headerRange.setFontWeight('bold');
    headerRange.setBackground('#1B1E23');
    headerRange.setFontColor('#FAF8F4');
    sheet.setFrozenRows(1);
  }
  return sheet;
}

function safeCell(value) {
  const str = String(value === undefined || value === null ? '' : value)
    .replace(/[\r\n]+/g, ' ')
    .trim();
  if (str !== '' && /^[=+\-@\t]/.test(str)) {
    return "'" + str;
  }
  return str;
}

function jsonResponse(obj) {
  return ContentService
    .createTextOutput(JSON.stringify(obj))
    .setMimeType(ContentService.MimeType.JSON);
}

/**
 * Optional manual test inside Apps Script Editor:
 * Run testAppendLead() once to verify sheet permissions and header formatting.
 */
function testAppendLead() {
  const sheet = getOrCreateSheet(DEFAULT_SHEET_NAME);
  sheet.appendRow([
    'ELARA-TEST-001',
    Utilities.formatDate(new Date(), 'Asia/Kolkata', 'yyyy-MM-dd HH:mm:ss'),
    'Test Applicant',
    '+91 9235621921',
    'greennestlko@gmail.com',
    '3 BHK Luxury Residence',
    'Request Brochure',
    'Immediately',
    'Please share the latest price and 3 BHK details.',
    'Submitted',
    'google',
    'cpc',
    'emaar_elara_test',
    '',
    '',
    'test_gclid',
    'https://example.com/',
    'apps_script_test',
  ]);
}
