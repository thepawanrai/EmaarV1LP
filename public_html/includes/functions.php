<?php
/**
 * Emaar Elara - Shared PHP Functions & Template Helpers
 * Compatible with PHP 8.1+ on Hostinger shared hosting.
 */

declare(strict_types=1);

if (basename($_SERVER['PHP_SELF'] ?? '') === 'functions.php') {
    http_response_code(403);
    exit('Direct access forbidden.');
}

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/lead_handler.php';
require_once __DIR__ . '/mailer.php';

/**
 * Build pre-filled WhatsApp enquiry URL from central configuration
 */
function get_whatsapp_href(): string
{
    global $contact_config;
    return $contact_config['whatsapp_url'] . '?text=' . rawurlencode($contact_config['whatsapp_prefill']);
}

/**
 * Append file modification timestamp query string for instant cache-busting on deployments
 */
function asset_url(string $relativePath): string
{
    $cleanPath = ltrim($relativePath, '/');
    $fullPath  = dirname(__DIR__) . '/' . $cleanPath;
    $version   = is_file($fullPath) ? (string)filemtime($fullPath) : '1';
    return $cleanPath . '?v=' . $version;
}

/**
 * Render consistent, PHP-validated enquiry forms across Hero, Main Contact Section, and Modals.
 */
function render_enquiry_form(array $opts): void
{
    global $site_config, $web3forms_config, $allowed_configurations, $allowed_timelines, $csrf_token, $session_attribution, $canonical_url;

    $idPrefix      = (string)$opts['id_prefix'];
    $formId        = (string)$opts['form_id'];
    $formLocation  = (string)$opts['form_location'];
    $submitLabel   = (string)($opts['submit_label'] ?? 'GET PROJECT DETAILS');
    $defaultType   = (string)($opts['default_type'] ?? 'Request Project Details');
    $defaultConfig = (string)($opts['default_config'] ?? '3 BHK Luxury Residence');
    $compact       = !empty($opts['compact']);
    $showMessage   = !empty($opts['show_message']);
    $showConfig    = isset($opts['show_config']) ? (bool)$opts['show_config'] : !$compact;
    $flashOld      = is_array($opts['flash_old'] ?? null) ? $opts['flash_old'] : [];
    $flashErrors   = is_array($opts['flash_errors'] ?? null) ? $opts['flash_errors'] : [];
    $flashError    = (string)($opts['flash_error'] ?? '');
    $inputClass    = $compact ? 'form-control' : 'form-control form-control-box';

    $selectedConfig   = $flashOld['configuration'] ?? $defaultConfig;
    $selectedType     = $flashOld['enquiry_type'] ?? $defaultType;
    $selectedTimeline = $flashOld['purchase_timeline'] ?? ($allowed_timelines[0] ?? 'Immediately');
    ?>
    <form class="enquiry-form js-enquiry-form" id="<?php echo e($formId); ?>" action="<?php echo e($site_config['form_endpoint']); ?>" method="POST" novalidate data-form-location="<?php echo e($formLocation); ?>">
        <div class="<?php echo $compact ? '' : 'form-grid-two'; ?>">
            <div class="form-group form-field">
                <?php if (!$compact): ?>
                    <label for="<?php echo e($idPrefix); ?>-name" class="form-label-small">Full Name *</label>
                <?php endif; ?>
                <input type="text" id="<?php echo e($idPrefix); ?>-name" name="full_name" class="<?php echo e($inputClass); ?>" placeholder="Full Name *" required autocomplete="name" value="<?php echo e($flashOld['full_name'] ?? ''); ?>">
                <span class="field-error" id="<?php echo e($idPrefix); ?>-name-error" role="alert"><?php echo e($flashErrors['full_name'] ?? ''); ?></span>
            </div>

            <div class="form-group form-field">
                <?php if (!$compact): ?>
                    <label for="<?php echo e($idPrefix); ?>-phone" class="form-label-small">Mobile Number *</label>
                <?php endif; ?>
                <input type="tel" id="<?php echo e($idPrefix); ?>-phone" name="mobile_number" class="<?php echo e($inputClass); ?>" placeholder="Mobile Number *" required autocomplete="tel" inputmode="tel" value="<?php echo e($flashOld['mobile_number'] ?? ''); ?>">
                <span class="field-error" id="<?php echo e($idPrefix); ?>-phone-error" role="alert"><?php echo e($flashErrors['mobile_number'] ?? ''); ?></span>
            </div>
        </div>

        <div class="<?php echo ($showConfig && !$compact) ? 'form-grid-two' : ''; ?>">
            <div class="form-group form-field">
                <?php if (!$compact): ?>
                    <label for="<?php echo e($idPrefix); ?>-email" class="form-label-small">Email Address (Optional)</label>
                <?php endif; ?>
                <input type="email" id="<?php echo e($idPrefix); ?>-email" name="email" class="<?php echo e($inputClass); ?>" placeholder="Email Address (Optional)" autocomplete="email" value="<?php echo e($flashOld['email'] ?? ''); ?>">
                <span class="field-error" id="<?php echo e($idPrefix); ?>-email-error" role="alert"><?php echo e($flashErrors['email'] ?? ''); ?></span>
            </div>

            <?php if ($showConfig): ?>
            <div class="form-group form-field">
                <?php if (!$compact): ?>
                    <label for="<?php echo e($idPrefix); ?>-config" class="form-label-small">Preferred Configuration</label>
                <?php endif; ?>
                <select id="<?php echo e($idPrefix); ?>-config" name="configuration" class="<?php echo e($inputClass); ?>">
                    <?php foreach ($allowed_configurations as $cfgOption): ?>
                        <option value="<?php echo e($cfgOption); ?>" <?php echo $selectedConfig === $cfgOption ? 'selected' : ''; ?>><?php echo e($cfgOption); ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="field-error" id="<?php echo e($idPrefix); ?>-config-error" role="alert"><?php echo e($flashErrors['configuration'] ?? ''); ?></span>
            </div>
            <?php else: ?>
                <input type="hidden" id="<?php echo e($idPrefix); ?>-config" name="configuration" value="<?php echo e($selectedConfig); ?>">
            <?php endif; ?>
        </div>

        <?php if ($showMessage): ?>
        <div class="form-group form-field">
            <?php if (!$compact): ?>
                <label for="<?php echo e($idPrefix); ?>-message" class="form-label-small">Enquiry Message (Optional)</label>
            <?php endif; ?>
            <textarea id="<?php echo e($idPrefix); ?>-message" name="enquiry_message" rows="2" class="<?php echo e($inputClass); ?> form-textarea" placeholder="Enquiry Message (Optional) - e.g. brochure, pricing, or preferred visit time"><?php echo e($flashOld['enquiry_message'] ?? ''); ?></textarea>
            <span class="field-error" id="<?php echo e($idPrefix); ?>-message-error" role="alert"><?php echo e($flashErrors['enquiry_message'] ?? ''); ?></span>
        </div>
        <?php endif; ?>

        <input type="hidden" id="<?php echo e($idPrefix); ?>-type" name="enquiry_type" value="<?php echo e($selectedType); ?>">
        <input type="hidden" id="<?php echo e($idPrefix); ?>-timeline" name="purchase_timeline" value="<?php echo e($selectedTimeline); ?>">

        <div class="hp-field" aria-hidden="true">
            <label for="<?php echo e($idPrefix); ?>-company-website">Website</label>
            <input type="text" id="<?php echo e($idPrefix); ?>-company-website" name="company_website" tabindex="-1" autocomplete="off" value="">
        </div>
        <input type="hidden" name="csrf_token" value="<?php echo e($csrf_token); ?>">

        <input type="hidden" name="utm_source" value="<?php echo e($session_attribution['utm_source'] ?? ''); ?>">
        <input type="hidden" name="utm_medium" value="<?php echo e($session_attribution['utm_medium'] ?? ''); ?>">
        <input type="hidden" name="utm_campaign" value="<?php echo e($session_attribution['utm_campaign'] ?? ''); ?>">
        <input type="hidden" name="utm_term" value="<?php echo e($session_attribution['utm_term'] ?? ''); ?>">
        <input type="hidden" name="utm_content" value="<?php echo e($session_attribution['utm_content'] ?? ''); ?>">
        <input type="hidden" name="gclid" value="<?php echo e($session_attribution['gclid'] ?? ''); ?>">
        <input type="hidden" name="page_url" value="<?php echo e($session_attribution['landing_url'] ?? $canonical_url); ?>">
        <input type="hidden" name="form_location" value="<?php echo e($formLocation); ?>">
        <?php if (!empty($web3forms_config['enabled']) && !empty($web3forms_config['access_key'])): ?>
        <input type="hidden" name="access_key" value="<?php echo e((string)$web3forms_config['access_key']); ?>">
        <input type="hidden" name="subject" value="<?php echo e((string)($web3forms_config['subject'] ?? 'New Emaar Elara Enquiry') . ' (' . $selectedType . ')'); ?>">
        <input type="hidden" name="from_name" value="<?php echo e((string)($web3forms_config['from_name'] ?? 'Emaar Elara - GreenNest Realtors')); ?>">
        <input type="checkbox" name="botcheck" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">
        <?php endif; ?>

        <button type="submit" class="btn-dark-solid btn-block"><?php echo e($submitLabel); ?></button>
        <div class="form-feedback <?php echo $flashError !== '' ? 'is-error' : ''; ?>" role="status" aria-live="polite" <?php echo $flashError !== '' ? '' : 'hidden'; ?>><?php echo e($flashError); ?></div>
    </form>
    <?php
}
