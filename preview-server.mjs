import { execSync } from 'node:child_process';
import crypto from 'node:crypto';
import fs from 'node:fs';
import http from 'node:http';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const publicHtmlDir = path.join(__dirname, 'public_html');

function verifyPhpDeliverable() {
  const requiredFiles = [
    'index.php',
    'thank-you.php',
    'privacy-policy.php',
    'terms.php',
    'disclaimer.php',
    'robots.txt',
    'sitemap.xml',
    '.htaccess',
    'favicon.svg',
    'handlers/enquiry.php',
    'includes/config.php',
    'includes/header.php',
    'includes/footer.php',
    'includes/functions.php',
    'includes/security.php',
    'includes/lead_handler.php',
    'includes/mailer.php',
    'storage/.htaccess',
    'assets/css/style.css',
    'assets/css/responsive.css',
    'assets/js/main.js',
    'assets/js/forms.js',
    'assets/js/tracking.js',
  ];

  for (const rel of requiredFiles) {
    const fullPath = path.join(publicHtmlDir, rel);
    if (!fs.existsSync(fullPath)) {
      console.error(`Missing required PHP project file: public_html/${rel}`);
      process.exit(1);
    }
  }

  for (const jsRel of ['assets/js/main.js', 'assets/js/forms.js', 'assets/js/tracking.js']) {
    execSync(`node --check ${JSON.stringify(path.join(publicHtmlDir, jsRel))}`, { stdio: 'inherit' });
  }

  const configText = fs.readFileSync(path.join(publicHtmlDir, 'includes/config.php'), 'utf8');
  const assetMatches = [...configText.matchAll(/["'](assets\/[^"']+)["']/g)].map((m) => m[1]);
  for (const assetRel of new Set(assetMatches)) {
    const fullAsset = path.join(publicHtmlDir, assetRel);
    if (!fs.existsSync(fullAsset)) {
      console.error(`Missing asset referenced in config.php: public_html/${assetRel}`);
      process.exit(1);
    }
  }

  console.log(`Verified pure PHP project in /public_html (${requiredFiles.length} core files, ${new Set(assetMatches).size} config assets, 3 JS modules).`);
}

if (process.argv.includes('--verify')) {
  verifyPhpDeliverable();
  process.exit(0);
}

/**
 * Lightweight PHP config evaluator for previewing /public_html inside the Node.js AI Studio container.
 * Reads real data directly from /public_html/includes/config.php without modifying any PHP file.
 */
function loadPhpConfig() {
  const src = fs.readFileSync(path.join(publicHtmlDir, 'includes/config.php'), 'utf8');
  const vars = {};
  let i = 0;
  const len = src.length;

  function skipWsAndComments() {
    while (i < len) {
      const ch = src[i];
      if (/\s/.test(ch)) {
        i++;
      } else if (src.startsWith('//', i) || src[i] === '#') {
        while (i < len && src[i] !== '\n') i++;
      } else if (src.startsWith('/*', i)) {
        const end = src.indexOf('*/', i + 2);
        i = end === -1 ? len : end + 2;
      } else {
        break;
      }
    }
  }

  function parseString(quote) {
    i++; // opening quote
    let out = '';
    while (i < len) {
      const ch = src[i];
      if (ch === '\\') {
        const next = src[i + 1] ?? '';
        if (next === 'n') out += '\n';
        else if (next === 'r') out += '\r';
        else if (next === 't') out += '\t';
        else out += next;
        i += 2;
      } else if (ch === quote) {
        i++;
        return out;
      } else {
        out += ch;
        i++;
      }
    }
    return out;
  }

  function parseVariableRef() {
    i++; // $
    let name = '';
    while (i < len && /[a-zA-Z0-9_]/.test(src[i])) name += src[i++];
    let val = vars[name];
    while (true) {
      skipWsAndComments();
      if (src[i] === '[') {
        i++;
        skipWsAndComments();
        const key = parseExpr();
        skipWsAndComments();
        if (src[i] === ']') i++;
        val = val && typeof val === 'object' ? val[key] : undefined;
      } else {
        break;
      }
    }
    return val;
  }

  function parseArray() {
    i++; // [
    const pairs = [];
    let isAssoc = false;
    while (i < len) {
      skipWsAndComments();
      if (src[i] === ']') {
        i++;
        break;
      }
      const first = parseExpr();
      skipWsAndComments();
      if (src.startsWith('=>', i)) {
        i += 2;
        isAssoc = true;
        const val = parseExpr();
        pairs.push([first, val]);
      } else {
        pairs.push([null, first]);
      }
      skipWsAndComments();
      if (src[i] === ',') i++;
    }
    if (!isAssoc) return pairs.map((p) => p[1]);
    const obj = {};
    for (const [k, v] of pairs) obj[String(k)] = v;
    return obj;
  }

  function parsePrimary() {
    skipWsAndComments();
    const ch = src[i];
    if (ch === "'" || ch === '"') return parseString(ch);
    if (ch === '[') return parseArray();
    if (ch === '$') return parseVariableRef();
    if (src.startsWith('true', i) && !/[a-zA-Z0-9_]/.test(src[i + 4] ?? '')) {
      i += 4;
      return true;
    }
    if (src.startsWith('false', i) && !/[a-zA-Z0-9_]/.test(src[i + 5] ?? '')) {
      i += 5;
      return false;
    }
    if (src.startsWith('null', i) && !/[a-zA-Z0-9_]/.test(src[i + 4] ?? '')) {
      i += 4;
      return null;
    }
    if (/[0-9-]/.test(ch)) {
      let num = '';
      if (ch === '-') num += src[i++];
      while (i < len && /[0-9.]/.test(src[i])) num += src[i++];
      return Number(num);
    }
    let ident = '';
    while (i < len && /[a-zA-Z0-9_]/.test(src[i])) ident += src[i++];
    skipWsAndComments();
    if (src[i] === '(') {
      let depth = 1;
      i++;
      while (i < len && depth > 0) {
        if (src[i] === "'" || src[i] === '"') parseString(src[i]);
        else {
          if (src[i] === '(') depth++;
          else if (src[i] === ')') depth--;
          i++;
        }
      }
      if (ident === 'dirname') return publicHtmlDir;
    }
    return '';
  }

  function parseExpr() {
    let left = parsePrimary();
    while (true) {
      skipWsAndComments();
      if (src[i] === '.' && src[i + 1] !== '=') {
        i++;
        const right = parsePrimary();
        left = String(left ?? '') + String(right ?? '');
      } else {
        break;
      }
    }
    return left;
  }

  const assignRegex = /^\$([a-zA-Z_][a-zA-Z0-9_]*)\s*=/gm;
  let match;
  while ((match = assignRegex.exec(src)) !== null) {
    const varName = match[1];
    i = match.index + match[0].length;
    vars[varName] = parseExpr();
    assignRegex.lastIndex = Math.max(assignRegex.lastIndex, i);
  }
  return vars;
}

function e(val) {
  return String(val ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

const previewSessions = new Map();

function getSession(req, res) {
  const cookieHeader = req.headers.cookie || '';
  const match = cookieHeader.match(/(?:^|;\s*)elara_preview_sid=([a-f0-9]+)/);
  let sid = match ? match[1] : '';
  if (!sid || !previewSessions.has(sid)) {
    sid = crypto.randomBytes(16).toString('hex');
    previewSessions.set(sid, {
      csrf_token: crypto.randomBytes(32).toString('hex'),
      attribution: {},
      last_lead: null,
      recent_submissions: new Map(),
    });
    res.setHeader('Set-Cookie', `elara_preview_sid=${sid}; Path=/; HttpOnly; SameSite=Lax`);
  }
  return previewSessions.get(sid);
}

function captureAttribution(req, session, canonicalBase) {
  const reqUrl = new URL(req.url || '/', `http://${req.headers.host || 'localhost:3000'}`);
  const keys = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid'];
  let hasNew = false;
  for (const key of keys) {
    const val = (reqUrl.searchParams.get(key) || '').trim().slice(0, 180);
    if (val) hasNew = true;
  }
  if (hasNew) {
    for (const key of keys) {
      session.attribution[key] = (reqUrl.searchParams.get(key) || '').trim().slice(0, 180);
    }
  }
  if (!session.attribution.landing_url) {
    session.attribution.landing_url = canonicalBase + reqUrl.pathname + reqUrl.search;
  }
  return session.attribution;
}

function renderEnquiryForm(cfg, session, canonicalUrl, opts) {
  const idPrefix = opts.id_prefix;
  const formId = opts.form_id;
  const formLocation = opts.form_location;
  const submitLabel = opts.submit_label || 'GET PROJECT DETAILS';
  const defaultType = opts.default_type || 'Request Project Details';
  const defaultConfig = opts.default_config || '3 BHK Luxury Residence';
  const compact = Boolean(opts.compact);
  const showMessage = Boolean(opts.show_message);
  const showConfig = opts.show_config !== undefined ? Boolean(opts.show_config) : !compact;
  const flashOld = opts.flash_old || {};
  const flashErrors = opts.flash_errors || {};
  const flashError = opts.flash_error || '';
  const inputClass = compact ? 'form-control' : 'form-control form-control-box';
  const selectedConfig = flashOld.configuration || defaultConfig;
  const selectedType = flashOld.enquiry_type || defaultType;
  const selectedTimeline = flashOld.purchase_timeline || (cfg.allowed_timelines?.[0] || 'Immediately');
  const allowedConfigs = Array.isArray(cfg.allowed_configurations) && cfg.allowed_configurations.length
    ? cfg.allowed_configurations
    : ['3 BHK Luxury Residence'];
  const attr = session.attribution || {};

  return `<form class="enquiry-form js-enquiry-form" id="${e(formId)}" action="${e(cfg.site_config.form_endpoint)}" method="POST" novalidate data-form-location="${e(formLocation)}">
    <div class="${compact ? '' : 'form-grid-two'}">
      <div class="form-group form-field">
        ${!compact ? `<label for="${e(idPrefix)}-name" class="form-label-small">Full Name *</label>` : ''}
        <input type="text" id="${e(idPrefix)}-name" name="full_name" class="${e(inputClass)}" placeholder="Full Name *" required autocomplete="name" value="${e(flashOld.full_name || '')}">
        <span class="field-error" id="${e(idPrefix)}-name-error" role="alert">${e(flashErrors.full_name || '')}</span>
      </div>
      <div class="form-group form-field">
        ${!compact ? `<label for="${e(idPrefix)}-phone" class="form-label-small">Mobile Number *</label>` : ''}
        <input type="tel" id="${e(idPrefix)}-phone" name="mobile_number" class="${e(inputClass)}" placeholder="Mobile Number *" required autocomplete="tel" inputmode="tel" value="${e(flashOld.mobile_number || '')}">
        <span class="field-error" id="${e(idPrefix)}-phone-error" role="alert">${e(flashErrors.mobile_number || '')}</span>
      </div>
    </div>
    <div class="${showConfig && !compact ? 'form-grid-two' : ''}">
      <div class="form-group form-field">
        ${!compact ? `<label for="${e(idPrefix)}-email" class="form-label-small">Email Address (Optional)</label>` : ''}
        <input type="email" id="${e(idPrefix)}-email" name="email" class="${e(inputClass)}" placeholder="Email Address (Optional)" autocomplete="email" value="${e(flashOld.email || '')}">
        <span class="field-error" id="${e(idPrefix)}-email-error" role="alert">${e(flashErrors.email || '')}</span>
      </div>
      ${showConfig ? `
      <div class="form-group form-field">
        ${!compact ? `<label for="${e(idPrefix)}-config" class="form-label-small">Preferred Configuration</label>` : ''}
        <select id="${e(idPrefix)}-config" name="configuration" class="${e(inputClass)}">
          ${allowedConfigs.map((cOpt) => `<option value="${e(cOpt)}"${selectedConfig === cOpt ? ' selected' : ''}>${e(cOpt)}</option>`).join('')}
        </select>
        <span class="field-error" id="${e(idPrefix)}-config-error" role="alert">${e(flashErrors.configuration || '')}</span>
      </div>` : `<input type="hidden" id="${e(idPrefix)}-config" name="configuration" value="${e(selectedConfig)}">`}
    </div>
    ${showMessage ? `
    <div class="form-group form-field">
      ${!compact ? `<label for="${e(idPrefix)}-message" class="form-label-small">Enquiry Message (Optional)</label>` : ''}
      <textarea id="${e(idPrefix)}-message" name="enquiry_message" rows="2" class="${e(inputClass)} form-textarea" placeholder="Enquiry Message (Optional) - e.g. brochure, pricing, or preferred visit time">${e(flashOld.enquiry_message || '')}</textarea>
      <span class="field-error" id="${e(idPrefix)}-message-error" role="alert">${e(flashErrors.enquiry_message || '')}</span>
    </div>` : ''}
    <input type="hidden" id="${e(idPrefix)}-type" name="enquiry_type" value="${e(selectedType)}">
    <input type="hidden" id="${e(idPrefix)}-timeline" name="purchase_timeline" value="${e(selectedTimeline)}">
    <div class="hp-field" aria-hidden="true">
      <label for="${e(idPrefix)}-company-website">Website</label>
      <input type="text" id="${e(idPrefix)}-company-website" name="company_website" tabindex="-1" autocomplete="off" value="">
    </div>
    <input type="hidden" name="csrf_token" value="${e(session.csrf_token)}">
    <input type="hidden" name="utm_source" value="${e(attr.utm_source || '')}">
    <input type="hidden" name="utm_medium" value="${e(attr.utm_medium || '')}">
    <input type="hidden" name="utm_campaign" value="${e(attr.utm_campaign || '')}">
    <input type="hidden" name="utm_term" value="${e(attr.utm_term || '')}">
    <input type="hidden" name="utm_content" value="${e(attr.utm_content || '')}">
    <input type="hidden" name="gclid" value="${e(attr.gclid || '')}">
    <input type="hidden" name="page_url" value="${e(attr.landing_url || canonicalUrl)}">
    <input type="hidden" name="form_location" value="${e(formLocation)}">
    ${cfg.web3forms_config?.enabled && cfg.web3forms_config?.access_key ? `
    <input type="hidden" name="access_key" value="${e(String(cfg.web3forms_config.access_key))}">
    <input type="hidden" name="subject" value="${e(`${String(cfg.web3forms_config.subject || 'New Emaar Elara Enquiry')} (${selectedType})`)}">
    <input type="hidden" name="from_name" value="${e(String(cfg.web3forms_config.from_name || 'Emaar Elara - GreenNest Realtors'))}">
    <input type="checkbox" name="botcheck" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">` : ''}
    <button type="submit" class="btn-dark-solid btn-block">${e(submitLabel)}</button>
    <div class="form-feedback ${flashError ? 'is-error' : ''}" role="status" aria-live="polite" ${flashError ? '' : 'hidden'}>${e(flashError)}</div>
  </form>`;
}

function renderLayout(cfg, session, { isHome, pageNoindex = false, pagePath = '', pageTitle, pageDescription, structuredData = null, bodyHtml, extraScripts = '' }) {
  const canonicalUrl = `${cfg._origin}/${pagePath}`;
  const ogImageUrl = `${cfg._origin}/${String(cfg.site_config.og_image_path || '').replace(/^\/+/, '')}`;
  const navPrefix = isHome ? '' : 'index.php';
  const whatsappHref = `${cfg.contact_config.whatsapp_url}?text=${encodeURIComponent(cfg.contact_config.whatsapp_prefill)}`;
  const gtmId = String(cfg.tracking_config?.gtm_container_id || '').trim();
  const ga4Id = String(cfg.tracking_config?.ga4_measurement_id || '').trim();
  const adsId = String(cfg.tracking_config?.google_ads_conversion_id || '').trim();
  const adsLabel = String(cfg.tracking_config?.google_ads_conversion_label || '').trim();
  const year = new Date().getFullYear();

  return `<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>${e(pageTitle)}</title>
  <meta name="description" content="${e(pageDescription)}">
  <meta name="robots" content="${pageNoindex ? 'noindex, nofollow' : 'index, follow'}">
  <link rel="canonical" href="${e(canonicalUrl)}">
  <link rel="icon" type="image/png" href="${e(cfg.project_assets.favicon || 'favicon.png')}">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="${e(cfg.site_config.project_name)}">
  <meta property="og:url" content="${e(canonicalUrl)}">
  <meta property="og:title" content="${e(pageTitle)}">
  <meta property="og:description" content="${e(pageDescription)}">
  <meta property="og:image" content="${e(ogImageUrl)}">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="${e(pageTitle)}">
  <meta name="twitter:description" content="${e(pageDescription)}">
  <meta name="twitter:image" content="${e(ogImageUrl)}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600;700&family=Lexend:wght@200;300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/responsive.css">
  ${structuredData ? `<script type="application/ld+json">${JSON.stringify(structuredData)}</script>` : ''}
  <script>
    window.dataLayer = window.dataLayer || [];
    window.EMAAR_ELARA_TRACKING = ${JSON.stringify({
      gtm_configured: Boolean(gtmId),
      ga4_configured: Boolean(ga4Id),
      ads_configured: Boolean(adsId && adsLabel),
      ads_send_to: adsId && adsLabel ? `${adsId}/${adsLabel}` : '',
    })};
  </script>
</head>
<body class="${isHome ? 'page-home' : 'page-inner'}" data-backend-ready="true" data-form-endpoint="${e(cfg.site_config.form_endpoint)}" data-web3forms-key="${e(cfg.web3forms_config?.enabled ? String(cfg.web3forms_config.access_key || '') : '')}" data-web3forms-endpoint="${e(String(cfg.web3forms_config?.endpoint || 'https://api.web3forms.com/submit'))}">
  <a class="skip-link" href="#main-content">Skip to main content</a>
  <header class="main-header" id="myHeader">
    <div class="container">
      <nav class="navbar" aria-label="Primary Navigation">
        <a class="navbar-brand" href="${isHome ? '#top' : 'index.php'}" aria-label="${e(cfg.site_config.project_name)} Home">
          <img src="${e(cfg.project_assets.logo)}" alt="${e(cfg.site_config.project_name)}" width="128" height="50">
        </a>
        <div class="navbar-mobile-controls">
          <a href="${isHome ? '#enquiry' : 'index.php#enquiry'}" class="brochure-pill-btn js-open-modal" data-modal-target="brochureModal" data-enquiry-type="Request Brochure" data-cta-source="header_mobile_brochure">
            <span>Brochure</span>
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
          </a>
          <button class="navbar-toggler" id="mobile-menu-toggle" type="button" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
          </button>
        </div>
        <div class="navbar-collapse" id="navbarSupportedContent">
          <ul class="navbar-nav">
            <li class="nav-item"><a class="nav-link" href="${navPrefix}#overview">Overview</a></li>
            <li class="nav-item"><a class="nav-link" href="${navPrefix}#features">Highlights</a></li>
            <li class="nav-item"><a class="nav-link" href="${navPrefix}#amenities">Amenities</a></li>
            <li class="nav-item"><a class="nav-link" href="${navPrefix}#gallery">Gallery</a></li>
            <li class="nav-item"><a class="nav-link" href="${navPrefix}#price">Price</a></li>
            <li class="nav-item"><a class="nav-link" href="${navPrefix}#floor-plan">Floor Plans</a></li>
            <li class="nav-item"><a class="nav-link" href="${navPrefix}#location">Location</a></li>
            <li class="nav-item"><a class="nav-link" href="${navPrefix}#faq">FAQ</a></li>
          </ul>
          <div class="navbar-actions">
            <a href="${isHome ? '#enquiry' : 'index.php#enquiry'}" class="brochure-pill-btn js-open-modal" data-modal-target="brochureModal" data-enquiry-type="Request Brochure" data-cta-source="header_desktop_brochure">
              <span>Brochure</span>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            </a>
            <a href="${e(cfg.contact_config.phone_tel)}" class="header-phone-link js-track-call tabular-nums">${e(cfg.contact_config.phone_display)}</a>
          </div>
        </div>
      </nav>
    </div>
  </header>

  ${bodyHtml}

  <footer class="footer" id="footer">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-col-disclaimer">
          <p><strong>Disclaimer :</strong> The information provided on this website is intended exclusively for informational purposes and should not be construed as an offer of services. The pricing information presented on this website is subject to alteration without advance notification, and the assurance of property availability cannot be guaranteed. The images showcased on this website are for representational purposes only and may not accurately reflect the actual properties.</p>
          <p>This website is managed by an authorized channel partner (GreenNest Realtors) developed by Realty Experts.</p>
          <p>Authorized Channel Partner: UPRERAAGT000017/07/2025</p>
          <p>We may share your contact details with the Real Estate Regulatory Authority (RERA) registered developers/advisors for subsequent communication and processing regarding your enquiry for Emaar Elara.</p>
        </div>
        <div class="footer-col-meta">
          <div class="footer-rera-summary">
            <p class="footer-meta-title">Project Registration &amp; Developer</p>
            <p><strong>${e(cfg.site_config.project_name)}</strong> - ${e(cfg.site_config.project_type)}</p>
            <p>${e(cfg.site_config.location_full)}</p>
            <p>Promoter &amp; Developer: <strong>${e(cfg.entities_config.developer.name)}</strong></p>
            <p>UP-RERA Registration No.: <strong>${e(cfg.site_config.rera_number)}</strong> · <a href="${e(cfg.site_config.up_rera_url)}" target="_blank" rel="noopener noreferrer">Verify on up-rera.in/projects</a></p>
            <p>Launch Date: <strong>${e(cfg.site_config.launch_date)}</strong> · RERA Completion: <strong>${e(cfg.site_config.completion_date)}</strong></p>
            <p>Phone / WhatsApp: <a href="${e(cfg.contact_config.phone_tel)}" class="js-track-call tabular-nums">${e(cfg.contact_config.phone_display)}</a></p>
          </div>
        </div>
      </div>
      <div class="footer-bottom-bar">
        <div class="footer-links">
          <a href="privacy-policy.php">Privacy Policy</a>
        </div>
        <p class="footer-copy">&copy; 2026 All rights reserved.</p>
      </div>
    </div>
  </footer>

  ${isHome ? `<div class="sticky_contact"><button type="button" class="js-open-modal" data-modal-target="exampleModal" data-enquiry-type="Request Project Details" data-cta-source="sticky_tab">Enquire Now</button></div>` : ''}

  <div class="mobile-sticky-cta" role="region" aria-label="Quick Contact Actions">
    <a href="${e(whatsappHref)}" target="_blank" rel="noopener noreferrer" class="sticky-cta-item sticky-cta-whatsapp js-track-whatsapp" aria-label="WhatsApp Enquiry">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2Zm5.81 14.01c-.24.68-1.41 1.3-1.95 1.38-.52.08-1.18.11-1.9-.12-.44-.14-1-.33-1.72-.64-3.03-1.31-5.01-4.37-5.16-4.57-.15-.2-1.23-1.64-1.23-3.13 0-1.49.78-2.22 1.06-2.52.28-.3.6-.38.8-.38h.58c.19 0 .44-.07.69.53.26.62.87 2.14.95 2.3.08.15.13.33.03.53-.1.2-.15.33-.3.5-.15.18-.32.4-.45.53-.15.15-.31.31-.13.62.18.3.8 1.32 1.72 2.14 1.18 1.05 2.17 1.38 2.48 1.53.3.15.48.13.66-.08.18-.2.76-.89.96-1.19.2-.3.41-.25.69-.15.28.1 1.77.84 2.08.99.3.15.51.23.58.35.08.13.08.73-.16 1.41Z"/></svg>
      <span>WHATSAPP</span>
    </a>
    <a href="${e(cfg.contact_config.phone_tel)}" class="sticky-cta-item js-track-call" aria-label="Call ${e(cfg.contact_config.phone_display)}">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
      <span>CALL NOW</span>
    </a>
    ${
      isHome
        ? `<button type="button" class="sticky-cta-item sticky-cta-primary js-open-modal" data-modal-target="exampleModal" data-enquiry-type="Request Project Details" data-cta-source="mobile_sticky"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg><span>ENQUIRE NOW</span></button>`
        : `<a href="index.php#enquiry" class="sticky-cta-item sticky-cta-primary"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg><span>ENQUIRE NOW</span></a>`
    }
  </div>

  ${extraScripts}
  <script src="assets/js/tracking.js" defer></script>
  <script src="assets/js/main.js" defer></script>
  <script src="assets/js/forms.js" defer></script>
</body>
</html>`;
}

function amenitySvg(category) {
  if (category === 'wellness') return '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/></svg>';
  if (category === 'social') return '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>';
  if (category === 'recreation') return '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M3.6 9h16.8M3.6 15h16.8"/></svg>';
  return '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>';
}

function renderHomePage(cfg, session) {
  const canonicalUrl = `${cfg._origin}/`;
  const whatsappHref = `${cfg.contact_config.whatsapp_url}?text=${encodeURIComponent(cfg.contact_config.whatsapp_prefill)}`;
  const flashError = session.form_flash_error || '';
  const flashErrors = session.form_flash_errors || {};
  const flashOld = session.form_flash_old || {};
  delete session.form_flash_error;
  delete session.form_flash_errors;
  delete session.form_flash_old;

  const specs = Object.values(cfg.project_specs || {});
  const allPlans = cfg.floor_plans || [];
  const masterPlanItem = allPlans[0] || {
    id: 'master-plan',
    title: 'Master Site Plan',
    subtitle: '1.86 Acres · G+34 / G+35 · 45M Access Road',
    badge: 'Master Plan',
    src: cfg.project_assets.floor_plans_banner,
    config: '3 BHK Luxury Residence',
    cta: 'Request Complete Floor Plans',
  };
  const unitFloorPlans = allPlans.filter((p) => p.id !== 'master-plan');

  const bodyHtml = `
  <main id="main-content">
    <section class="hero" id="top" aria-label="Project Introduction">
      <div class="hero-carousel">
        <div class="hero-slides">
          ${(() => {
            const slides = cfg.project_assets.hero_slides || [];
            const desktopIdx = slides.length > 1 ? 1 : 0;
            return slides.map((s, idx) => `<figure class="hero-slide ${idx === 0 ? 'is-active' : ''}${idx === desktopIdx ? ' is-desktop-showcase' : ''}"><img src="${e(s.src)}" alt="${e(s.alt)}" width="1600" height="900" ${idx <= 1 ? 'fetchpriority="high"' : 'loading="lazy"'}></figure>`).join('');
          })()}
        </div>
        <button type="button" class="hero-arrow-btn prev" id="hero-prev" aria-label="Previous slide"><img src="${e(cfg.project_assets.arrow_left)}" alt="" aria-hidden="true"></button>
        <button type="button" class="hero-arrow-btn next" id="hero-next" aria-label="Next slide"><img src="${e(cfg.project_assets.arrow_right)}" alt="" aria-hidden="true"></button>
        <div class="hero-dots" aria-label="Hero slide selectors">
          ${cfg.project_assets.hero_slides.map((_, idx) => `<button type="button" class="hero-dot ${idx === 0 ? 'is-active' : ''}" aria-label="Show slide ${idx + 1}" aria-current="${idx === 0 ? 'true' : 'false'}"></button>`).join('')}
        </div>
      </div>

      <div class="form-content">
        <h1 class="banner-title">${e(cfg.site_config.project_name)}</h1>
        <p class="banner-location">${e(cfg.site_config.location_short)}</p>
        <div class="rera_box">UP-RERA No. : <strong>${e(cfg.site_config.rera_number)}</strong></div>
        <p class="banner-config-heading">3 BHK + 2T &amp; 3 BHK + 3T + Utility</p>
        <p class="banner-price-tag tabular-nums">Starts ₹ 2.15 Cr*</p>
        <h2 class="form-heading">Request Instant Callback</h2>
        ${renderEnquiryForm(cfg, session, canonicalUrl, { id_prefix: 'hero', form_id: 'hero-enquiry-form', form_location: 'hero', submit_label: 'Request A Callback', default_type: 'Request Callback', default_config: '3 BHK + 2T (Corner Unit)', compact: true, show_config: false, show_message: false })}
      </div>
    </section>

    <section class="highlights-band" id="highlights" aria-labelledby="highlights-heading">
      <div class="container">
        <h2 class="sr-only" id="highlights-heading">Key Project Highlights</h2>
        <div class="highlights-strip">
          ${specs.map((spec) => `<article class="highlight-card ${spec.verified ? 'is-verified' : ''}"><p class="highlight-value tabular-nums">${e(spec.value)}</p><p class="highlight-label">${e(spec.label)}</p></article>`).join('')}
        </div>
        <p class="verification-footnote"><strong>UP-RERA Disclosure:</strong> Registration No. <strong>${e(cfg.site_config.rera_number)}</strong> · Launch Date: <strong>${e(cfg.site_config.launch_date)}</strong> · RERA Completion: <strong>${e(cfg.site_config.completion_date)}</strong> · Promoter: <strong>${e(cfg.entities_config.developer.name)}</strong> · Verify on <a href="${e(cfg.site_config.up_rera_url)}" target="_blank" rel="noopener noreferrer" class="inline-policy-link">up-rera.in/projects</a>.</p>
      </div>
    </section>

    <section class="section-block section-surface-white" id="overview" aria-labelledby="overview-heading">
      <div class="container">
        <div class="section-tab-row"><h2>Overview</h2><div class="devider" aria-hidden="true"></div></div>
        <h3 class="title-heading" id="overview-heading">Emaar Elara, Gomti Nagar Extension, Lucknow</h3>
        <div class="overview-grid">
          <div class="overview-copy">
            <p>Located at CP, Sector 7, Gomti Nagar Extension, Lucknow, <strong>Emaar Elara</strong> is a landmark residential development spread across <strong>${e(cfg.site_config.land_area)}</strong> by <strong>${e(cfg.entities_config.developer.name)}</strong>. Designed for modern family living, the standalone G+34 / G+35 tower offers expansive <strong>3 BHK + 2T</strong> (1,051.43 sq. ft. carpet area) and <strong>3 BHK + 3T + Utility</strong> (1,301.48 sq. ft. carpet area) residences starting from <strong>₹ 2.15 Cr*</strong>.</p>
            <p>Featuring three-side openness, wide Gomti-oriented balconies ranging from 267.49 sq. ft. to 349.40 sq. ft., and thoughtful space planning, every apartment maximizes natural light, cross-ventilation, and serene riverside vistas.</p>
            <div class="read-more-extra" id="overview-extra-copy" hidden>
              <p>Situated right near UP Police Headquarters (1 min), Amar Shaheed Path (2 mins), Ekana Cricket Stadium (2 mins), Phoenix Palassio Mall (5 mins), and Gomti Nagar Railway Station (5 mins), residents enjoy effortless connectivity across Lucknow alongside curated lifestyle amenities including an infinity swimming pool, gym, yoga center, library lounge, and 24×7 security.</p>
              <p>Emaar Elara carries UP-RERA Registration No. <strong>${e(cfg.site_config.rera_number)}</strong> (launch date ${e(cfg.site_config.launch_date)}, RERA completion ${e(cfg.site_config.completion_date)}). All enquiries, brochures, and assisted site visits are facilitated by <strong>${e(cfg.entities_config.marketing_partner.name)}</strong> (<em>${e(cfg.entities_config.marketing_partner.tagline)}</em>).</p>
            </div>
            <button type="button" class="read-more-btn" id="read-more-toggle" aria-expanded="false" aria-controls="overview-extra-copy">Read More</button>
            <div class="overview-actions">
              <button type="button" class="btn-dark-solid js-open-modal" data-modal-target="brochureModal" data-enquiry-type="Request Brochure" data-cta-source="overview_brochure">Download Brochure</button>
              <button type="button" class="btn-outline-dark js-open-modal" data-modal-target="pickupModal" data-enquiry-type="Schedule Site Visit" data-cta-source="overview_visit">Schedule Site Visit</button>
            </div>
          </div>
          <div class="overview-media">
            <figure class="abt_img"><img src="${e(cfg.project_assets.overview_img)}" alt="${e(cfg.project_assets.overview_alt)}" width="1000" height="1000" loading="lazy"></figure>
          </div>
        </div>
      </div>
    </section>

    <section class="section-block section-surface-gray" id="features" aria-labelledby="features-heading">
      <div class="container">
        <div class="section-tab-row"><h2>Highlights</h2><div class="devider" aria-hidden="true"></div></div>
        <h3 class="title-heading" id="features-heading">Project Features &amp; Connectivity Highlights</h3>
        <div class="features-strip-grid">
          ${cfg.project_features.map((f) => `<article class="feature-row-card"><span class="feature-num tabular-nums">${e(f.number)}</span><div><h4>${e(f.title)}</h4><p>${e(f.detail)}</p></div></article>`).join('')}
        </div>
        <div class="connectivity-grid">
          <div class="table-grid-card">
            <table>
              <thead><tr><th>Key Landmark / Destination</th><th>Approx. Drive Time*</th></tr></thead>
              <tbody>
                ${(cfg.location_advantages || []).map((adv) => `<tr><td>${e(adv.title)}</td><td class="tabular-nums"><strong>${e(adv.time)}</strong></td></tr>`).join('')}
              </tbody>
            </table>
          </div>
          <div class="connectivity-summary-box">
            <h4>Why Choose Emaar Elara?</h4>
            <ul>
              <li>Located at CP, Sector 7, Gomti Nagar Extension along a 45m wide sector road.</li>
              <li>3-side open 3 BHK apartments oriented toward Gomti River views.</li>
              <li>2 minutes from Amar Shaheed Path &amp; Ekana International Cricket Stadium.</li>
              <li>UP-RERA registered (${e(cfg.site_config.rera_number)}) by Emaar India Limited.</li>
            </ul>
            <p class="connectivity-note">*Approximate travel times from Emaar Elara site, subject to traffic conditions.</p>
            ${cfg.project_assets.rera_qr ? `
            <div class="rera-qr-row">
              <img src="${e(cfg.project_assets.rera_qr)}" alt="Emaar Elara UP-RERA QR Code" width="68" height="68" loading="lazy">
              <p><strong>UP-RERA Verified Project</strong><br>Reg. No.: <strong>${e(cfg.site_config.rera_number)}</strong><br><a href="${e(cfg.site_config.up_rera_url)}" target="_blank" rel="noopener noreferrer" class="inline-policy-link">up-rera.in/projects</a></p>
            </div>` : ''}
          </div>
        </div>
      </div>
    </section>

    <section class="section-block section-surface-white" id="amenities" aria-labelledby="amenities-heading">
      <div class="container">
        <div class="section-tab-row"><h2>Amenities</h2><div class="devider" aria-hidden="true"></div></div>
        <h3 class="title-heading" id="amenities-heading">${cfg.amenities.length} Curated Lifestyle &amp; Club Facilities</h3>
        <div class="filter-bar" role="tablist" aria-label="Filter amenities by category">
          <button type="button" class="filter-btn is-active" data-filter="all" role="tab" aria-selected="true">All Amenities (${cfg.amenities.length})</button>
          <button type="button" class="filter-btn" data-filter="wellness" role="tab" aria-selected="false">Wellness &amp; Fitness</button>
          <button type="button" class="filter-btn" data-filter="social" role="tab" aria-selected="false">Social &amp; Dining</button>
          <button type="button" class="filter-btn" data-filter="leisure,recreation" role="tab" aria-selected="false">Leisure, Kids &amp; Security</button>
        </div>
        <div class="amenities-grid" id="amenities-grid">
          ${cfg.amenities.map((a) => `<article class="our_aminities_box" data-category="${e(a.category)}"><span class="amenity-icon" aria-hidden="true">${amenitySvg(a.category)}</span><h4>${e(a.name)}</h4></article>`).join('')}
        </div>
      </div>
    </section>

    <section class="section-block section-surface-gray" id="gallery" aria-labelledby="gallery-heading">
      <div class="container">
        <div class="section-tab-row"><h2>Gallery</h2><div class="devider" aria-hidden="true"></div></div>
        <h3 class="title-heading" id="gallery-heading">Architectural Perspectives &amp; Lifestyle Views</h3>
        <div class="gallery-wrapper">
          <div class="gallery-track" id="gallery-track">
            ${cfg.gallery_items.map((item, idx) => `<figure class="gallery-card"><button type="button" class="gallery-trigger" data-gallery-index="${idx}" data-gallery-src="${e(item.src)}" data-gallery-title="${e(item.title)}" data-gallery-caption="${e(item.caption)}" aria-label="Open ${e(item.title)} in lightbox"><img src="${e(item.src)}" alt="${e(item.title)} - ${e(item.caption)}" width="600" height="402" loading="lazy"><div class="gallery-caption-bar"><span class="gallery-title-text">${e(item.title)}</span><span class="gallery-cat-badge">${e(item.category)}</span></div></button></figure>`).join('')}
          </div>
          <div class="gallery-controls">
            <span class="price-disclaimer">Click any photograph to enlarge in full-screen gallery mode.</span>
            <div class="gallery-nav-group">
              <button type="button" class="gallery-arrow-btn" id="gallery-prev" aria-label="Previous gallery photos"><img src="${e(cfg.project_assets.arrow_left)}" alt="" aria-hidden="true"></button>
              <button type="button" class="gallery-arrow-btn" id="gallery-next" aria-label="Next gallery photos"><img src="${e(cfg.project_assets.arrow_right)}" alt="" aria-hidden="true"></button>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="call-action" aria-label="Consultation Call to Action">
      <div class="container">
        <div class="call-action-grid">
          <div>
            <h2>Looking for Your Dream Luxury Residence in Lucknow?</h2>
            <p>Connect with our GreenNest Realtors advisory desk to receive priority 3 BHK unit availability, detailed payment plans &amp; private site visit scheduling at Emaar Elara.</p>
            <div class="overview-actions">
              <button type="button" class="btn-dark-solid js-open-modal" data-modal-target="exampleModal" data-enquiry-type="Request Callback" data-cta-source="cta_band_enquire">Enquire Now</button>
              <button type="button" class="btn-outline-dark js-open-modal" data-modal-target="pickupModal" data-enquiry-type="Schedule Site Visit" data-cta-source="cta_band_visit">Book Free Site Visit</button>
            </div>
          </div>
          <div class="call-action-media"><img src="${e(cfg.project_assets.cta_advisory)}" alt="Emaar Elara Lucknow architectural walkthrough preview" width="962" height="498" loading="lazy" class="js-open-modal" data-modal-target="exampleModal" data-enquiry-type="Request Callback" data-cta-source="cta_band_walkthrough" role="button" tabindex="0" aria-label="Open enquiry form for project walkthrough and details"></div>
        </div>
      </div>
    </section>

    <section class="section-block section-surface-white" id="price" aria-labelledby="price-heading">
      <div class="container">
        <div class="section-tab-row"><h2>Price List</h2><div class="devider" aria-hidden="true"></div></div>
        <h3 class="title-heading" id="price-heading">Emaar Elara 3 BHK Price Plan &amp; Cost Sheet</h3>
        <div class="price-grid">
          <div>
            <div class="table-responsive-wrap">
              <table class="table-custom">
                <thead>
                  <tr>
                    <th>Configuration</th>
                    <th>Carpet + Balcony Area</th>
                    <th>Offer Price</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  ${(cfg.configurations || []).map((c) => `
                  <tr>
                    <td><strong>${e(c.short_title)}</strong><span class="table-subline">${e(c.type_code)} · ${e(c.floors)}</span></td>
                    <td class="tabular-nums"><strong>${e(c.carpet_area)}</strong><span class="table-subline">Balcony: ${e(c.balcony_area)}</span></td>
                    <td class="tabular-nums"><strong>${e(c.price_label)}</strong></td>
                    <td><button type="button" class="btn-dark-solid js-open-modal" data-modal-target="exampleModal" data-config="${e(c.title)}" data-enquiry-type="Request Latest Price" data-cta-source="price_table_${e(c.id)}">Price Breakup</button></td>
                  </tr>`).join('')}
                </tbody>
              </table>
            </div>
            <p class="price-disclaimer">${e(cfg.pricing_disclaimer)}</p>
          </div>
          <div class="plan-box">
            <img src="${e(cfg.project_assets.costing_img || cfg.project_assets.floor_plans_banner)}" alt="Emaar Elara Cost Sheet & Payment Schedule Preview" width="320" height="174" loading="lazy">
            <div class="plan-box-overlay">
              <button type="button" class="plan-box-trigger js-open-modal" data-modal-target="exampleModal" data-enquiry-type="Request Latest Price" data-cta-source="cost_sheet_preview">Request Complete Cost Sheet</button>
            </div>
          </div>
        </div>
        ${cfg.collection_account ? `
        <div class="collection-bank-card">
          <span class="collection-bank-kicker">Official RERA Collection Bank Account</span>
          <h4>Emaar India Limited - Collection Account for Elara</h4>
          <div class="collection-bank-grid">
            <div class="collection-bank-item"><span>Company</span><strong>${e(cfg.collection_account.company)}</strong></div>
            <div class="collection-bank-item"><span>Collection A/C Name</span><strong>${e(cfg.collection_account.account_name)}</strong></div>
            <div class="collection-bank-item"><span>Bank &amp; IFSC Code</span><strong>${e(cfg.collection_account.bank_name)} · ${e(cfg.collection_account.ifsc_code)}</strong></div>
            <div class="collection-bank-item"><span>Account No.</span><strong class="tabular-nums">${e(cfg.collection_account.account_no)}</strong></div>
          </div>
        </div>` : ''}
      </div>
    </section>

    <section class="section-block section-surface-gray" id="floor-plan" aria-labelledby="floor-plans-heading">
      <div class="container">
        <div class="section-tab-row"><h2>Floor Plans</h2><div class="devider" aria-hidden="true"></div></div>
        <h3 class="title-heading" id="floor-plans-heading">Master Site Plan &amp; 3 BHK Unit Layouts</h3>
        <div class="floor-plan-showcase">
          <img src="${e(masterPlanItem.src)}" alt="${e(masterPlanItem.title)} - Emaar Elara Lucknow" width="1100" height="774" loading="lazy">
          <div class="plan-box-overlay">
            <button type="button" class="plan-box-trigger js-open-modal" data-modal-target="brochureModal" data-config="${e(masterPlanItem.config)}" data-enquiry-type="Request Floor Plans" data-cta-source="floorplan_master_showcase">Request Complete Floor Plans</button>
          </div>
        </div>
        <div class="floor-plans-grid">
          ${unitFloorPlans.map((plan) => `
          <article class="floor-plan-card" id="floor-plan-${e(plan.id)}">
            <button type="button" class="floor-plan-thumb js-plan-zoom" data-gallery-src="${e(plan.src)}" data-gallery-title="${e(plan.title)}" data-gallery-caption="${e(plan.subtitle)}" data-gallery-badge="${e(plan.badge)}" aria-label="Inspect ${e(plan.title)} full screen">
              <span class="floor-plan-badge">${e(plan.badge)}</span>
              <img src="${e(plan.src)}" alt="${e(plan.title)} - Emaar Elara Lucknow" width="1100" height="774" loading="lazy">
            </button>
            <div class="floor-plan-info">
              <div>
                <h4>${e(plan.title)}</h4>
                <p class="floor-plan-meta tabular-nums">${e(plan.subtitle)}</p>
              </div>
              <button type="button" class="btn-outline-dark js-open-modal" data-modal-target="brochureModal" data-config="${e(plan.config)}" data-enquiry-type="Request Floor Plans" data-cta-source="floorplan_${e(plan.id)}">${e(plan.cta)}</button>
            </div>
          </article>`).join('')}
        </div>
      </div>
    </section>

    <section class="section-block section-surface-white" id="location" aria-labelledby="location-heading">
      <div class="container">
        <div class="section-tab-row"><h2>Location Map</h2><div class="devider" aria-hidden="true"></div></div>
        <h3 class="title-heading" id="location-heading">Prime Address at CP, Sector 7, Gomti Nagar Extension</h3>
        <div class="location-grid">
          <div class="location-details-box">
            <div class="location-address-card"><strong>Registered Site Address</strong><p>${e(cfg.site_config.location_full)}</p></div>
            <ul class="location-points">
              ${(cfg.location_advantages || []).map((adv) => `<li><span>${e(adv.title)}</span><span class="landmark-time tabular-nums">${e(adv.time)}</span></li>`).join('')}
            </ul>
            <div class="overview-actions">
              <a href="${e(cfg.site_config.map_query_url)}" target="_blank" rel="noopener noreferrer" class="btn-dark-solid">Open in Google Maps</a>
              <button type="button" class="btn-outline-dark js-open-modal" data-modal-target="pickupModal" data-enquiry-type="Schedule Site Visit" data-cta-source="location_visit">Book Site Visit</button>
            </div>
          </div>
          <div class="map-frame-box">
            <iframe src="${e(cfg.site_config.google_maps_embed)}" title="Location Map - ${e(cfg.site_config.project_name)}" width="600" height="450" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen=""></iframe>
          </div>
        </div>
      </div>
    </section>

    <section class="section-block section-surface-gray" id="virtual-tour" aria-labelledby="virtual-tour-heading">
      <div class="container">
        <div class="section-tab-row"><h2>Virtual Tour</h2><div class="devider" aria-hidden="true"></div></div>
        <h3 class="title-heading" id="virtual-tour-heading">Virtual Tour Request</h3>
        <button type="button" class="virtual-tour-banner js-open-modal" data-modal-target="pickupModal" data-enquiry-type="Schedule Site Visit" data-cta-source="virtual_tour_banner" aria-label="Request Virtual Site Visit for ${e(cfg.site_config.project_name)}">
          <img src="${e(cfg.project_assets.virtual_tour_img)}" alt="${e(cfg.site_config.project_name)} Virtual Site Visit Preview" width="1000" height="563" loading="lazy">
          <span class="virtual-tour-band">
            <span class="virtual-tour-play" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.14v13.72a1 1 0 0 0 1.52.85l10.6-6.86a1 1 0 0 0 0-1.7L9.52 4.29A1 1 0 0 0 8 5.14Z"/></svg>
            </span>
            <span class="virtual-tour-title">VIRTUAL SITE VISIT</span>
            <span class="virtual-tour-subtitle">${e(cfg.site_config.project_name)}</span>
          </span>
        </button>
      </div>
    </section>

    <section class="section-block section-surface-white" id="developer" aria-labelledby="developer-heading">
      <div class="container">
        <div class="section-tab-row"><h2>About Developer</h2><div class="devider" aria-hidden="true"></div></div>
        <h3 class="title-heading" id="developer-heading">${e(cfg.entities_config.developer.name)}</h3>
        <div class="developer-grid">
          <div><figure class="abt_img"><img src="${e(cfg.project_assets.developer_img)}" alt="${e(cfg.project_assets.developer_alt)}" width="1000" height="563" loading="lazy"></figure></div>
          <div class="overview-copy">
            <p>${e(cfg.entities_config.developer.description)}</p>
            <div class="developer-stats-grid">
              <div class="dev-stat-card"><span class="dev-stat-num tabular-nums">1.86 Acres</span><span class="dev-stat-label">Project Land Area</span></div>
              <div class="dev-stat-card"><span class="dev-stat-num tabular-nums">G+34/35</span><span class="dev-stat-label">Standalone Tower</span></div>
              <div class="dev-stat-card"><span class="dev-stat-num tabular-nums">1 Nov 2026</span><span class="dev-stat-label">Launch Date</span></div>
              <div class="dev-stat-card"><span class="dev-stat-num tabular-nums">5 Sep 2031</span><span class="dev-stat-label">RERA Completion</span></div>
            </div>
            <div class="developer-meta-box">
              <p><strong>Promoter &amp; Developer:</strong> ${e(cfg.entities_config.developer.name)}</p>
              <p><strong>UP-RERA Registration:</strong> ${e(cfg.site_config.rera_number)} · <a href="${e(cfg.site_config.up_rera_url)}" target="_blank" rel="noopener noreferrer" class="inline-policy-link">up-rera.in/projects</a></p>
              <p><strong>Authorized Marketing Partner:</strong> ${e(cfg.entities_config.marketing_partner.name)} (${e(cfg.entities_config.marketing_partner.tagline)}) · Agent RERA: <strong>${e(cfg.entities_config.marketing_partner.rera_agent_id)}</strong></p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="section-block section-surface-gray" id="faq" aria-labelledby="faq-heading">
      <div class="container container-narrow">
        <div class="section-tab-row"><h2>FAQ</h2><div class="devider" aria-hidden="true"></div></div>
        <h3 class="title-heading" id="faq-heading">Frequently Asked Questions</h3>
        <div class="accordion" id="faq-accordion">
          ${cfg.faq_items.map((faq, idx) => `<div class="accordion-item"><button type="button" class="accordion-trigger" id="faq-btn-${idx}" aria-expanded="${idx === 0 ? 'true' : 'false'}" aria-controls="faq-panel-${idx}"><span>${e(`${idx + 1}. ${faq.q}`)}</span><span class="accordion-icon" aria-hidden="true"></span></button><div class="accordion-panel" id="faq-panel-${idx}" role="region" aria-labelledby="faq-btn-${idx}" ${idx === 0 ? '' : 'hidden'}><p>${e(faq.a)}</p></div></div>`).join('')}
        </div>
      </div>
    </section>

    <section class="section-block section-surface-white" id="enquiry" aria-labelledby="enquiry-heading">
      <div class="container">
        <div class="section-tab-row"><h2>Contact Us</h2><div class="devider" aria-hidden="true"></div></div>
        <h3 class="title-heading" id="enquiry-heading">Schedule Your Private Site Visit &amp; Consultation</h3>
        <div class="contact-layout">
          <div class="contact-info-box">
            <h3>Emaar Elara Advisory Desk</h3>
            <p>Speak directly with our GreenNest Realtors advisor for 3 BHK availability, official brochures, floor plans, cost sheets, or assisted site visits at CP, Sector 7, Gomti Nagar Extension.</p>
            <div class="contact-channel-item"><span class="contact-channel-label">Call Directly</span><a href="${e(cfg.contact_config.phone_tel)}" class="contact-channel-value tabular-nums js-track-call">${e(cfg.contact_config.phone_display)}</a></div>
            <div class="contact-channel-item"><span class="contact-channel-label">WhatsApp Instant Support</span><a href="${e(whatsappHref)}" target="_blank" rel="noopener noreferrer" class="contact-channel-value tabular-nums js-track-whatsapp">${e(cfg.contact_config.whatsapp_display)}</a></div>
            <div class="contact-channel-item"><span class="contact-channel-label">Email</span><a href="${e(cfg.contact_config.email_mailto)}" class="contact-channel-value">${e(cfg.contact_config.email_display)}</a></div>
            <div class="contact-channel-item"><span class="contact-channel-label">UP-RERA Registration</span><span class="contact-channel-value tabular-nums">${e(cfg.site_config.rera_number)}</span></div>
            <div class="contact-channel-item"><span class="contact-channel-label">Site Location</span><span>${e(cfg.site_config.location_full)}</span></div>
          </div>
          <div class="contact-form-card">
            ${renderEnquiryForm(cfg, session, canonicalUrl, { id_prefix: 'main', form_id: 'main-enquiry-form', form_location: 'main_section', submit_label: 'Request A Private Consultation', default_type: 'Request Project Details', default_config: '3 BHK + 2T (Corner Unit)', compact: false, show_config: true, show_message: true, flash_old: flashOld, flash_errors: flashErrors, flash_error: flashError })}
          </div>
        </div>
      </div>
    </section>
  </main>

  <div class="lightbox-modal" id="gallery-lightbox" role="dialog" aria-modal="true" aria-labelledby="lightbox-title" hidden>
    <div class="lightbox-backdrop" data-lightbox-close></div>
    <div class="lightbox-dialog">
      <button type="button" class="lightbox-close" id="lightbox-close" aria-label="Close gallery">&times;</button>
      <figure class="lightbox-figure"><img src="" alt="" id="lightbox-img"><button type="button" class="lightbox-nav-btn lightbox-nav-prev" id="lightbox-prev" aria-label="Previous image">&lsaquo;</button><button type="button" class="lightbox-nav-btn lightbox-nav-next" id="lightbox-next" aria-label="Next image">&rsaquo;</button></figure>
      <div class="lightbox-caption-bar"><div><h3 class="lightbox-title" id="lightbox-title"></h3><p class="lightbox-desc" id="lightbox-desc"></p></div><p class="lightbox-counter tabular-nums" id="lightbox-counter"></p></div>
    </div>
  </div>

  <div class="modal-backdrop-wrap" id="exampleModal" role="dialog" aria-modal="true" aria-labelledby="exampleModalLabel" hidden>
    <div class="modal-card">
      <button type="button" class="modal-close-btn" aria-label="Close modal">&times;</button>
      <div class="modal-grid">
        <div class="enquiry-popup-left">
          <h3 class="modal-title" id="exampleModalLabel">${e(cfg.site_config.project_name)}</h3>
          <p class="modal-subtitle"><span>Get Complete Price Sheet, Floor Plans &amp; Priority Offers</span></p>
          ${renderEnquiryForm(cfg, session, canonicalUrl, { id_prefix: 'modal', form_id: 'modal-enquiry-form', form_location: 'enquire_modal', submit_label: 'Get Instant Details', default_type: 'Request Latest Price', default_config: '3 BHK + 2T (Corner Unit)', compact: true, show_config: true, show_message: false })}
        </div>
        <div class="enquiry-popup-right">
          <h4>We Assure</h4>
          <div class="assure-grid">
            <div class="assure-item"><img src="${e(cfg.project_assets.icon_callback)}" alt="" width="48" height="48"><p>Instant Callback</p></div>
            <div class="assure-item"><img src="${e(cfg.project_assets.icon_visit)}" alt="" width="48" height="48"><p>Assisted Site Visit</p></div>
            <div class="assure-item"><img src="${e(cfg.project_assets.icon_price)}" alt="" width="48" height="48"><p>Direct Price Sheet</p></div>
          </div>
          <div class="modal-direct-phone"><span>${e(cfg.entities_config.marketing_partner.name)} · Direct Advisory</span><a href="${e(cfg.contact_config.phone_tel)}" class="js-track-call tabular-nums">${e(cfg.contact_config.phone_display)}</a></div>
        </div>
      </div>
    </div>
  </div>

  <div class="modal-backdrop-wrap" id="brochureModal" role="dialog" aria-modal="true" aria-labelledby="brochureModalLabel" hidden>
    <div class="modal-card">
      <button type="button" class="modal-close-btn" aria-label="Close modal">&times;</button>
      <div class="modal-grid">
        <div class="enquiry-popup-left">
          <h3 class="modal-title" id="brochureModalLabel">Download Official Brochure</h3>
          <p class="modal-subtitle"><span>Receive Emaar Elara Dossier &amp; 3 BHK Layouts</span></p>
          ${renderEnquiryForm(cfg, session, canonicalUrl, { id_prefix: 'brochure', form_id: 'brochure-enquiry-form', form_location: 'brochure_modal', submit_label: 'Send Brochure Details', default_type: 'Request Brochure', default_config: '3 BHK + 2T (Corner Unit)', compact: true, show_config: true, show_message: false })}
        </div>
        <div class="enquiry-popup-right">
          <h4>We Assure</h4>
          <div class="assure-grid">
            <div class="assure-item"><img src="${e(cfg.project_assets.icon_callback)}" alt="" width="48" height="48"><p>Instant Callback</p></div>
            <div class="assure-item"><img src="${e(cfg.project_assets.icon_visit)}" alt="" width="48" height="48"><p>Assisted Site Visit</p></div>
            <div class="assure-item"><img src="${e(cfg.project_assets.icon_price)}" alt="" width="48" height="48"><p>Direct Price Sheet</p></div>
          </div>
          <div class="modal-direct-phone"><span>WhatsApp / Direct Line</span><a href="${e(cfg.contact_config.phone_tel)}" class="js-track-call tabular-nums">${e(cfg.contact_config.phone_display)}</a></div>
        </div>
      </div>
    </div>
  </div>

  <div class="modal-backdrop-wrap" id="pickupModal" role="dialog" aria-modal="true" aria-labelledby="pickupModalLabel" hidden>
    <div class="modal-card">
      <button type="button" class="modal-close-btn" aria-label="Close modal">&times;</button>
      <div class="modal-grid">
        <div class="enquiry-popup-left">
          <h3 class="modal-title" id="pickupModalLabel">Book Guided Site Visit</h3>
          <p class="modal-subtitle"><span>Visit Emaar Elara at CP, Sector 7, Gomti Nagar Extension</span></p>
          ${renderEnquiryForm(cfg, session, canonicalUrl, { id_prefix: 'pickup', form_id: 'pickup-enquiry-form', form_location: 'site_visit_modal', submit_label: 'Confirm Site Visit', default_type: 'Schedule Site Visit', default_config: '3 BHK + 2T (Corner Unit)', compact: true, show_config: true, show_message: false })}
        </div>
        <div class="enquiry-popup-right">
          <h4>We Assure</h4>
          <div class="assure-grid">
            <div class="assure-item"><img src="${e(cfg.project_assets.icon_callback)}" alt="" width="48" height="48"><p>Instant Callback</p></div>
            <div class="assure-item"><img src="${e(cfg.project_assets.icon_visit)}" alt="" width="48" height="48"><p>Priority Tour</p></div>
            <div class="assure-item"><img src="${e(cfg.project_assets.icon_price)}" alt="" width="48" height="48"><p>Direct Price Sheet</p></div>
          </div>
          <div class="modal-direct-phone"><span>Book by Phone</span><a href="${e(cfg.contact_config.phone_tel)}" class="js-track-call tabular-nums">${e(cfg.contact_config.phone_display)}</a></div>
        </div>
      </div>
    </div>
  </div>`;

  const structuredData = {
    '@context': 'https://schema.org',
    '@graph': [
      {
        '@type': 'ApartmentComplex',
        name: cfg.site_config.project_name,
        description: 'Explore Emaar Elara, premium 3 BHK luxury residences in Gomti Nagar Extension, Lucknow. Request project details, brochure and current pricing.',
        url: canonicalUrl,
        telephone: cfg.contact_config.phone_display,
        address: {
          '@type': 'PostalAddress',
          streetAddress: 'CP, Sector 7, Gomti Nagar Extension',
          addressLocality: 'Lucknow',
          addressRegion: 'Uttar Pradesh',
          addressCountry: 'IN',
        },
      },
      {
        '@type': 'FAQPage',
        mainEntity: cfg.faq_items.map((faq) => ({
          '@type': 'Question',
          name: faq.q,
          acceptedAnswer: { '@type': 'Answer', text: faq.a },
        })),
      },
    ],
  };

  return renderLayout(cfg, session, {
    isHome: true,
    pagePath: '',
    pageTitle: 'Emaar Elara Lucknow | 3 BHK Luxury Residences | GreenNest Realtors',
    pageDescription: 'Explore Emaar Elara, premium 3 BHK luxury residences in Gomti Nagar Extension, Lucknow. Request project details, brochure and current pricing.',
    structuredData,
    bodyHtml,
  });
}

function renderThankYouPage(cfg, session, submittedFallback = false) {
  const lead = session.last_lead;
  const hasServerLead = Boolean(lead);
  const showFallbackConfirmed = !hasServerLead && submittedFallback;
  const isConfirmedState = hasServerLead || showFallbackConfirmed;
  const whatsappHref = `${cfg.contact_config.whatsapp_url}?text=${encodeURIComponent(cfg.contact_config.whatsapp_prefill)}`;

  let shouldFire = false;
  let conversionEventType = '';
  if (lead && !lead.conversion_fired) {
    shouldFire = true;
    lead.conversion_fired = true;
    if (lead.enquiry_type === 'Request Brochure') conversionEventType = 'brochure_request';
    else if (lead.enquiry_type === 'Request Floor Plans') conversionEventType = 'floor_plan_request';
    else if (lead.enquiry_type === 'Schedule Site Visit') conversionEventType = 'site_visit_request';
  }

  const leadFirstName = hasServerLead ? String(lead.first_name || '') : '';
  const leadIdValue = hasServerLead ? String(lead.lead_id || '') : '';
  const leadConfigVal = hasServerLead ? String(lead.configuration || '') : '';

  let heroHeading = 'Advisory Consultation Desk';
  if (hasServerLead && leadFirstName) {
    heroHeading = `Thank You, ${leadFirstName}`;
  } else if (isConfirmedState) {
    heroHeading = 'Enquiry Confirmed';
  }

  const bodyHtml = `<main id="main-content" class="ty-final-page">
    <section
      class="ty-hero ty-hero-final"
      id="ty-workspace"
      data-has-server-lead="${hasServerLead ? 'true' : 'false'}"
      data-submitted-fallback="${showFallbackConfirmed ? 'true' : 'false'}"
      data-lead-id="${e(leadIdValue)}"
      data-lead-config="${e(leadConfigVal)}"
      data-lead-name="${e(leadFirstName)}"
    >
      <div class="container">
        <div class="ty-hero-copy">
          <p class="section-kicker section-kicker-gold">Private Consultation</p>
          <h1 class="legal-title" id="ty-hero-title">${e(heroHeading)}</h1>
          <p class="ty-hero-subtitle">
            ${
              isConfirmedState
                ? `Your enquiry for ${e(cfg.site_config.project_name)} has been received. Our ${e(cfg.entities_config.marketing_partner.name)} advisor will connect with you shortly.`
                : `Connect directly with our ${e(cfg.entities_config.marketing_partner.name)} advisory desk for brochures, floor plans, pricing, or a guided site visit at ${e(cfg.site_config.project_name)}.`
            }
          </p>
          <p class="ty-hero-meta">
            <span>${e(cfg.site_config.project_name)}</span>
            <span aria-hidden="true">·</span>
            <span>${e(cfg.site_config.location_short)}</span>
            <span aria-hidden="true">·</span>
            <span>UP-RERA: ${e(cfg.site_config.rera_number)}</span>
          </p>

          <div class="ty-hero-actions">
            <a href="${e(cfg.contact_config.phone_tel)}" class="btn btn-gold js-track-call">CALL ${e(cfg.contact_config.phone_display)}</a>
            <a href="${e(whatsappHref)}" target="_blank" rel="noopener noreferrer" class="btn btn-navy js-track-whatsapp">WHATSAPP ADVISORY</a>
            <a href="index.php" class="btn ty-btn-ghost">RETURN TO PROJECT HOME</a>
          </div>
        </div>
      </div>
    </section>
  </main>`;

  const extraScripts = shouldFire
    ? `<script>document.addEventListener('DOMContentLoaded',function(){if(!window.EmaarElaraTracking)return;var meta=${JSON.stringify({ lead_id: lead.lead_id, configuration: lead.configuration, enquiry_type: lead.enquiry_type })};window.EmaarElaraTracking.trackConversion('lead_form_submit',meta);${conversionEventType ? `window.EmaarElaraTracking.trackEvent(${JSON.stringify(conversionEventType)},meta);` : ''}});</script>`
    : '';

  return renderLayout(cfg, session, {
    isHome: false,
    pageNoindex: true,
    pagePath: 'thank-you.php',
    pageTitle: `Enquiry Confirmed | ${cfg.site_config.project_name}`,
    pageDescription: `Enquiry confirmation for ${cfg.site_config.project_name}, Lucknow.`,
    bodyHtml,
    extraScripts,
  });
}

function renderLegalPage(cfg, session, kind) {
  const monthYear = new Date().toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
  if (kind === 'privacy-policy.php') {
    return renderLayout(cfg, session, {
      isHome: false,
      pagePath: 'privacy-policy.php',
      pageTitle: `Privacy Policy | ${cfg.site_config.project_name}`,
      pageDescription: `Privacy Policy for enquiries submitted regarding ${cfg.site_config.project_name}, Lucknow.`,
      bodyHtml: `<main id="main-content" class="legal-page">
        <section class="legal-hero"><div class="container container-narrow"><p class="section-kicker section-kicker-gold">Legal &amp; Compliance</p><h1 class="legal-title">Privacy Policy</h1><p class="legal-meta">Last Updated: ${e(monthYear)} · ${e(cfg.site_config.project_name)}</p></div></section>
        <section class="section section-white"><div class="container container-narrow legal-prose">
          <h2>1. Overview &amp; Data Controller</h2>
          <p>This website presents residential project information and facilitates enquiry scheduling for <strong>${e(cfg.site_config.project_name)}</strong>, located at ${e(cfg.site_config.location_full)} (UP-RERA Registration: ${e(cfg.site_config.rera_number)}). ${e(cfg.entities_config.marketing_partner.disclosure)} Agent RERA: <strong>${e(cfg.entities_config.marketing_partner.rera_agent_id)}</strong>. The project is developed by <strong>${e(cfg.entities_config.developer.name)}</strong>.</p>
          <h2>2. Information Collected</h2>
          <ul><li>Full Name and Mobile Number.</li><li>Email Address (if voluntarily provided).</li><li>Preferred apartment configuration, enquiry type, and any optional enquiry message.</li><li>Campaign attribution metadata (such as UTM parameters and referral URL) for advertising measurement.</li></ul>
          <h2>3. Purpose of Processing</h2>
          <ul><li>Respond to your request for project brochures, floor plans, current pricing, or availability.</li><li>Schedule private property consultations and guided site visits.</li><li>Maintain enquiry records and improve digital campaign relevance.</li></ul>
          <h2>4. Consent &amp; Communication</h2>
          <p>By submitting the enquiry form, you authorise our GreenNest Realtors advisory desk to contact you via telephone, SMS, WhatsApp, or email regarding ${e(cfg.site_config.project_name)}. You may withdraw consent at any time by contacting us directly at ${e(cfg.contact_config.phone_display)} or ${e(cfg.contact_config.email_display)}.</p>
          <p class="legal-back-link"><a href="index.php" class="btn btn-navy">RETURN TO PROJECT HOME</a></p>
        </div></section>
      </main>`,
    });
  }
  if (kind === 'terms.php') {
    return renderLayout(cfg, session, {
      isHome: false,
      pagePath: 'terms.php',
      pageTitle: `Terms & Conditions | ${cfg.site_config.project_name}`,
      pageDescription: `Terms and Conditions governing enquiries and informational use of ${cfg.site_config.project_name}, Lucknow.`,
      bodyHtml: `<main id="main-content" class="legal-page">
        <section class="legal-hero"><div class="container container-narrow"><p class="section-kicker section-kicker-gold">Legal &amp; Compliance</p><h1 class="legal-title">Terms &amp; Conditions</h1><p class="legal-meta">Last Updated: ${e(monthYear)} · ${e(cfg.site_config.project_name)}</p></div></section>
        <section class="section section-white"><div class="container container-narrow legal-prose">
          <h2>1. Acceptance of Terms</h2>
          <p>By accessing or using this website for <strong>${e(cfg.site_config.project_name)}</strong> (${e(cfg.site_config.location_full)}), you agree to comply with and be bound by these Terms &amp; Conditions. ${e(cfg.entities_config.marketing_partner.disclosure)} (Agent RERA: <strong>${e(cfg.entities_config.marketing_partner.rera_agent_id)}</strong>).</p>
          <h2>2. Informational Purpose Only</h2>
          <p>All descriptions, visual placeholders, amenities, and architectural highlights displayed on this website are provided strictly for general informational purposes and do not constitute an offer, binding contract, or allotment commitment.</p>
          <h2>3. Pricing &amp; Availability</h2>
          <p>${e(cfg.pricing_disclaimer)} All unit allocations, payment schedules, statutory taxes, and specifications are governed solely by the formal Agreement for Sale executed between the buyer and the promoter, <strong>${e(cfg.entities_config.developer.name)}</strong>.</p>
          <h2>4. Enquiry Consent &amp; Communication</h2>
          <p>When you submit your contact information through our enquiry forms, you confirm that the details entered are accurate and authorize our GreenNest Realtors advisory team to contact you via telephone, SMS, WhatsApp, or email regarding ${e(cfg.site_config.project_name)}.</p>
          <p class="legal-back-link"><a href="index.php" class="btn btn-navy">RETURN TO PROJECT HOME</a></p>
        </div></section>
      </main>`,
    });
  }
  return renderLayout(cfg, session, {
    isHome: false,
    pagePath: 'disclaimer.php',
    pageTitle: `Disclaimer & RERA Disclosure | ${cfg.site_config.project_name}`,
    pageDescription: `Project disclaimer and UP-RERA disclosure for ${cfg.site_config.project_name}, Gomti Nagar Extension, Lucknow.`,
    bodyHtml: `<main id="main-content" class="legal-page">
      <section class="legal-hero"><div class="container container-narrow"><p class="section-kicker section-kicker-gold">RERA &amp; Legal Disclosure</p><h1 class="legal-title">Disclaimer</h1><p class="legal-meta">UP-RERA: ${e(cfg.site_config.rera_number)} · ${e(cfg.site_config.project_name)}</p></div></section>
      <section class="section section-white"><div class="container container-narrow legal-prose">
        <h2>1. General Project Disclaimer</h2>
        <p>The content and placeholder architectural visuals on this website are for representational and informational purposes only. Nothing on this website constitutes an advertisement, invitation to offer, or legal commitment of any kind.</p>
        <h2>2. Promoter &amp; Authorized Channel Partner Disclosure</h2>
        <p><strong>${e(cfg.site_config.project_name)}</strong> is promoted and developed by <strong>${e(cfg.entities_config.developer.name)}</strong> at ${e(cfg.site_config.location_full)}.</p>
        <p>${e(cfg.entities_config.marketing_partner.disclosure)} Authorized Channel Partner RERA Registration: <strong>${e(cfg.entities_config.marketing_partner.rera_agent_id)}</strong>. Office: ${e(cfg.entities_config.marketing_partner.office_address)}.</p>
        <h2>3. Specification &amp; Pricing Verification</h2>
        <p>${e(cfg.pricing_disclaimer)} Official project details, registration particulars, and completion milestones (Launch Date: ${e(cfg.site_config.launch_date)}; RERA-Declared Completion Date: ${e(cfg.site_config.completion_date)}) should be verified directly against the official UP-RERA registration record (<strong>${e(cfg.site_config.rera_number)}</strong>) at <a href="${e(cfg.site_config.up_rera_url)}" target="_blank" rel="noopener noreferrer" class="inline-policy-link">up-rera.in/projects</a>.</p>
        <p class="legal-back-link"><a href="index.php" class="btn btn-navy">RETURN TO PROJECT HOME</a></p>
      </div></section>
    </main>`,
  });
}

function parsePostBody(req) {
  return new Promise((resolve) => {
    const chunks = [];
    req.on('data', (c) => chunks.push(c));
    req.on('end', () => {
      const buf = Buffer.concat(chunks);
      const ct = String(req.headers['content-type'] || '');
      const fields = {};
      if (ct.includes('application/x-www-form-urlencoded')) {
        const params = new URLSearchParams(buf.toString('utf8'));
        for (const [k, v] of params.entries()) fields[k] = v;
        return resolve(fields);
      }
      const bMatch = ct.match(/boundary=([^\s;]+)/i);
      if (bMatch) {
        const boundary = bMatch[1].replace(/^"|"$/g, '');
        const parts = buf.toString('latin1').split(`--${boundary}`);
        for (const part of parts) {
          const headerEnd = part.indexOf('\r\n\r\n');
          if (headerEnd === -1) continue;
          const headersPart = part.slice(0, headerEnd);
          const nameMatch = headersPart.match(/name="([^"]+)"/);
          if (!nameMatch) continue;
          let value = part.slice(headerEnd + 4);
          if (value.endsWith('\r\n')) value = value.slice(0, -2);
          fields[nameMatch[1]] = Buffer.from(value, 'latin1').toString('utf8');
        }
      }
      resolve(fields);
    });
  });
}

function normalizeIndianMobile(raw) {
  let digits = String(raw || '').replace(/\D+/g, '');
  if (digits.length === 12 && digits.startsWith('91')) digits = digits.slice(2);
  else if (digits.length === 11 && digits.startsWith('0')) digits = digits.slice(1);
  return /^[6-9]\d{9}$/.test(digits) ? digits : '';
}

const MIME_TYPES = {
  '.css': 'text/css; charset=UTF-8',
  '.js': 'application/javascript; charset=UTF-8',
  '.svg': 'image/svg+xml',
  '.png': 'image/png',
  '.jpg': 'image/jpeg',
  '.jpeg': 'image/jpeg',
  '.webp': 'image/webp',
  '.xml': 'application/xml; charset=UTF-8',
  '.txt': 'text/plain; charset=UTF-8',
};

const server = http.createServer(async (req, res) => {
  const urlPath = (req.url || '/').split('?')[0];
  const cfg = loadPhpConfig();
  const proto = req.headers['x-forwarded-proto'] || 'http';
  cfg._origin = `${proto}://${req.headers.host || 'localhost:3000'}`;

  if (urlPath.startsWith('/includes') || urlPath.startsWith('/storage')) {
    res.writeHead(403, { 'Content-Type': 'text/plain; charset=UTF-8' });
    res.end('403 Forbidden');
    return;
  }

  if (urlPath === '/favicon.ico') {
    const favSvg = path.join(publicHtmlDir, 'favicon.svg');
    if (fs.existsSync(favSvg)) {
      res.writeHead(200, { 'Content-Type': 'image/svg+xml' });
      fs.createReadStream(favSvg).pipe(res);
      return;
    }
  }

  if (urlPath.startsWith('/assets/') || urlPath === '/favicon.svg' || urlPath === '/favicon.webp' || urlPath === '/favicon.png' || urlPath === '/robots.txt' || urlPath === '/sitemap.xml') {
    const safeRel = urlPath.replace(/^\/+/, '');
    const target = path.resolve(publicHtmlDir, safeRel);
    if (target.startsWith(publicHtmlDir + path.sep) && fs.existsSync(target) && fs.statSync(target).isFile()) {
      const ext = path.extname(target).toLowerCase();
      res.writeHead(200, { 'Content-Type': MIME_TYPES[ext] || 'application/octet-stream' });
      fs.createReadStream(target).pipe(res);
      return;
    }
    res.writeHead(404, { 'Content-Type': 'text/plain; charset=UTF-8' });
    res.end('Not Found');
    return;
  }

  const session = getSession(req, res);
  captureAttribution(req, session, cfg._origin);

  if (urlPath === '/handlers/enquiry.php') {
    const post = req.method === 'POST' ? await parsePostBody(req) : {};
    const isAjax =
      String(req.headers['x-requested-with'] || '').toLowerCase() === 'xmlhttprequest' ||
      String(req.headers.accept || '').toLowerCase().includes('application/json') ||
      Boolean(post.ajax);

    const respond = (status, payload) => {
      if (isAjax) {
        res.writeHead(status, { 'Content-Type': 'application/json; charset=UTF-8' });
        res.end(JSON.stringify(payload));
        return;
      }
      if (status >= 200 && status < 300) {
        res.writeHead(303, { Location: 'thank-you.php' });
        res.end();
        return;
      }
      session.form_flash_error = payload.message || 'Unable to submit enquiry.';
      session.form_flash_errors = payload.errors || {};
      session.form_flash_old = payload.old || {};
      res.writeHead(303, { Location: 'index.php#enquiry' });
      res.end();
    };

    if (req.method !== 'POST') {
      return respond(405, { success: false, message: 'Method not allowed.' });
    }

    if (!post.csrf_token || post.csrf_token !== session.csrf_token) {
      return respond(403, { success: false, message: 'Your session expired. Please refresh the page and submit again.' });
    }
    if (String(post.company_website || '').trim() !== '' || Boolean(post.botcheck)) {
      return respond(400, { success: false, message: 'Unable to process your submission. Please try again.' });
    }

    const errors = {};
    const fullName = String(post.full_name || '').trim();
    const mobile = normalizeIndianMobile(post.mobile_number);
    const email = String(post.email || '').trim();
    const configuration = String(post.configuration || '3 BHK Luxury Residence').trim();
    const enquiryType = String(post.enquiry_type || 'Request Project Details').trim();
    const timeline = String(post.purchase_timeline || 'Exploring Options').trim();
    const enquiryMessage = String(post.enquiry_message || '').trim().slice(0, 600);

    if (fullName.length < 2) errors.full_name = 'Please enter a valid full name (at least 2 characters).';
    if (!mobile) errors.mobile_number = 'Please enter a valid 10-digit Indian mobile number.';
    if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) errors.email = 'Please enter a valid email address.';
    if (!cfg.allowed_configurations.includes(configuration)) errors.configuration = 'Please select a valid residence configuration.';
    if (!cfg.allowed_enquiry_types.includes(enquiryType)) errors.enquiry_type = 'Please select a valid enquiry type.';
    if (!cfg.allowed_timelines.includes(timeline)) errors.purchase_timeline = 'Please select a valid purchase timeline.';

    if (Object.keys(errors).length > 0) {
      return respond(422, {
        success: false,
        message: 'Please check the highlighted fields and try again.',
        errors,
        old: { full_name: fullName, mobile_number: String(post.mobile_number || ''), email, configuration, enquiry_type: enquiryType, purchase_timeline: timeline, enquiry_message: enquiryMessage },
      });
    }

    const sig = `${mobile}|${configuration}|${enquiryType}`;
    const lastTs = session.recent_submissions.get(sig) || 0;
    if (Date.now() - lastTs < 900_000) {
      return respond(409, { success: false, message: `We have already received your enquiry for this configuration. Our advisor will contact you shortly, or you may call ${cfg.contact_config.phone_display} directly.` });
    }

    const now = new Date();
    const leadId = `ELARA-${now.toISOString().slice(0, 10).replace(/-/g, '')}-${crypto.randomBytes(3).toString('hex').toUpperCase()}`;
    const createdAt = `${now.toLocaleString('sv-SE', { timeZone: 'Asia/Kolkata' })} IST`;
    const attr = session.attribution || {};
    const formLocation = String(post.form_location || 'website').trim().slice(0, 60);

    let sheetsStatus = 'not_configured';
    const gsCfg = cfg.google_sheets_config || {};
    if (gsCfg.enabled) {
      const webhookUrl = String(gsCfg.webhook_url || '').trim();
      if (!webhookUrl.startsWith('https://script.google.com/')) {
        sheetsStatus = 'invalid_url';
      } else {
        try {
          const timeoutMs = Math.max(2000, Math.min(15000, Number(gsCfg.timeout || 6) * 1000));
          const sheetRes = await fetch(webhookUrl, {
            method: 'POST',
            redirect: 'follow',
            headers: {
              'Content-Type': 'application/json; charset=UTF-8',
              Accept: 'application/json',
            },
            body: JSON.stringify({
              secret: String(gsCfg.secret || ''),
              sheet_name: String(gsCfg.sheet_name || 'Leads'),
              lead_id: leadId,
              created_at: createdAt,
              full_name: fullName,
              mobile: `+91 ${mobile}`,
              email,
              configuration,
              enquiry_type: enquiryType,
              purchase_timeline: timeline,
              enquiry_message: enquiryMessage,
              consent_status: 'Submitted',
              utm_source: String(post.utm_source || attr.utm_source || ''),
              utm_medium: String(post.utm_medium || attr.utm_medium || ''),
              utm_campaign: String(post.utm_campaign || attr.utm_campaign || ''),
              utm_term: String(post.utm_term || attr.utm_term || ''),
              utm_content: String(post.utm_content || attr.utm_content || ''),
              gclid: String(post.gclid || attr.gclid || ''),
              landing_url: String(post.page_url || attr.landing_url || cfg._origin),
              form_location: formLocation,
            }),
            signal: AbortSignal.timeout(timeoutMs),
          });
          const sheetJson = await sheetRes.json().catch(() => null);
          sheetsStatus = sheetRes.ok && sheetJson && sheetJson.success ? 'synced' : 'sync_failed';
        } catch {
          sheetsStatus = 'sync_failed';
        }
      }
    }

    let web3formsStatus = 'not_configured';
    const w3Cfg = cfg.web3forms_config || {};
    if (w3Cfg.enabled && String(w3Cfg.access_key || '').trim()) {
      if (!w3Cfg.server_sync) {
        web3formsStatus = 'client_required';
      } else {
        try {
        const w3Timeout = Math.max(2000, Math.min(15000, Number(w3Cfg.timeout || 6) * 1000));
        const w3Body = {
          access_key: String(w3Cfg.access_key).trim(),
          subject: `${String(w3Cfg.subject || 'New Emaar Elara Enquiry')} (${enquiryType})`,
          from_name: String(w3Cfg.from_name || 'Emaar Elara - GreenNest Realtors'),
          name: fullName,
          phone: `+91 ${mobile}`,
          message: [
            'Project: Emaar Elara, CP, Sector 7, Gomti Nagar Extension, Lucknow',
            `Lead ID: ${leadId}`,
            `Submitted At: ${createdAt}`,
            `Full Name: ${fullName}`,
            `Mobile Number: +91 ${mobile}`,
            `Email Address: ${email || 'Not provided'}`,
            `Preferred Configuration: ${configuration}`,
            `Enquiry Type: ${enquiryType}`,
            `Purchase Timeline: ${timeline}`,
            `Enquiry Message: ${enquiryMessage || 'None'}`,
            `Form Source: ${formLocation}`,
            `Landing Page: ${String(post.page_url || attr.landing_url || cfg._origin)}`,
          ].join('\n'),
        };
        if (email) w3Body.email = email;
        const w3Res = await fetch(String(w3Cfg.endpoint || 'https://api.web3forms.com/submit'), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json; charset=UTF-8', Accept: 'application/json' },
          body: JSON.stringify(w3Body),
          signal: AbortSignal.timeout(w3Timeout),
        });
        const w3Json = await w3Res.json().catch(() => null);
        web3formsStatus = w3Res.ok && w3Json && w3Json.success ? 'sent' : 'sync_failed';
        } catch {
          web3formsStatus = 'sync_failed';
        }
      }
    }

    session.recent_submissions.set(sig, Date.now());
    session.last_lead = {
      lead_id: leadId,
      first_name: fullName.split(/\s+/)[0] || fullName,
      configuration,
      enquiry_type: enquiryType,
      purchase_timeline: timeline,
      submitted_at: now.toLocaleString('en-IN', { dateStyle: 'medium', timeStyle: 'short' }),
      sheets_status: sheetsStatus,
      web3forms_status: web3formsStatus,
      conversion_fired: false,
    };
    session.csrf_token = crypto.randomBytes(32).toString('hex');

    return respond(200, {
      success: true,
      lead_id: leadId,
      redirect_url: 'thank-you.php',
      sheets_status: sheetsStatus,
      web3forms_status: web3formsStatus,
      message: 'Thank you for your interest in Emaar Elara. Our GreenNest Realtors advisor will connect with you shortly.',
    });
  }

  res.writeHead(200, { 'Content-Type': 'text/html; charset=UTF-8' });
  if (urlPath === '/thank-you.php') {
    const reqUrl = new URL(req.url || '/thank-you.php', cfg._origin);
    const submittedFallback = reqUrl.searchParams.get('submitted') === '1';
    res.end(renderThankYouPage(cfg, session, submittedFallback));
    return;
  }
  if (urlPath === '/privacy-policy.php' || urlPath === '/terms.php' || urlPath === '/disclaimer.php') {
    res.end(renderLegalPage(cfg, session, urlPath.slice(1)));
    return;
  }
  res.end(renderHomePage(cfg, session));
});

server.listen(3000, '0.0.0.0', () => {
  console.log('AI Studio PHP preview server listening on http://0.0.0.0:3000');
});
