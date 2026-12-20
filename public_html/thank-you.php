<?php
require_once __DIR__ . '/includes/config.php';

init_secure_session();
send_security_headers();

$is_home          = false;
$page_noindex     = true;
$page_path        = 'thank-you.php';
$page_title       = 'Enquiry Confirmed | ' . $site_config['project_name'];
$page_description = 'Enquiry confirmation for ' . $site_config['project_name'] . ', Lucknow.';

$leadContext          = $_SESSION['last_lead'] ?? null;
$hasServerLead        = is_array($leadContext);
$shouldFireConversion = false;
$conversionEventType  = '';

if ($hasServerLead && empty($leadContext['conversion_fired'])) {
    $shouldFireConversion = true;
    $_SESSION['last_lead']['conversion_fired'] = true;

    $etype = (string)($leadContext['enquiry_type'] ?? '');
    if ($etype === 'Request Brochure') {
        $conversionEventType = 'brochure_request';
    } elseif ($etype === 'Request Floor Plans') {
        $conversionEventType = 'floor_plan_request';
    } elseif ($etype === 'Schedule Site Visit') {
        $conversionEventType = 'site_visit_request';
    }
}

$submittedFallback = (!$hasServerLead && (($_GET['submitted'] ?? '') === '1'));
$isConfirmedState  = ($hasServerLead || $submittedFallback);

$leadFirstName = $hasServerLead ? (string)($leadContext['first_name'] ?? '') : '';
$leadIdValue   = $hasServerLead ? (string)($leadContext['lead_id'] ?? '') : '';
$leadConfigVal = $hasServerLead ? (string)($leadContext['configuration'] ?? '') : '';

$heroHeading = 'Advisory Consultation Desk';
if ($hasServerLead && $leadFirstName !== '') {
    $heroHeading = 'Thank You, ' . $leadFirstName;
} elseif ($isConfirmedState) {
    $heroHeading = 'Enquiry Confirmed';
}

require_once __DIR__ . '/includes/header.php';
$whatsapp_href = $contact_config['whatsapp_url'] . '?text=' . rawurlencode($contact_config['whatsapp_prefill']);
?>

<main id="main-content" class="ty-final-page">
    <section
        class="ty-hero ty-hero-final"
        id="ty-workspace"
        data-has-server-lead="<?php echo $hasServerLead ? 'true' : 'false'; ?>"
        data-submitted-fallback="<?php echo $submittedFallback ? 'true' : 'false'; ?>"
        data-lead-id="<?php echo e($leadIdValue); ?>"
        data-lead-config="<?php echo e($leadConfigVal); ?>"
        data-lead-name="<?php echo e($leadFirstName); ?>"
    >
        <div class="container">
            <div class="ty-hero-copy">
                <p class="section-kicker section-kicker-gold">Private Consultation</p>
                <h1 class="legal-title" id="ty-hero-title"><?php echo e($heroHeading); ?></h1>
                <p class="ty-hero-subtitle">
                    <?php if ($isConfirmedState): ?>
                        Your enquiry for <?php echo e($site_config['project_name']); ?> has been received. Our property advisor will connect with you shortly.
                    <?php else: ?>
                        Connect directly with our property advisory desk for brochures, floor plans, pricing, or a guided site visit at <?php echo e($site_config['project_name']); ?>.
                    <?php endif; ?>
                </p>
                <p class="ty-hero-meta">
                    <span><?php echo e($site_config['project_name']); ?></span>
                    <span aria-hidden="true">·</span>
                    <span><?php echo e($site_config['location_short']); ?></span>
                    <span aria-hidden="true">·</span>
                    <span>UP-RERA: <?php echo e($site_config['rera_number']); ?></span>
                </p>

                <div class="ty-hero-actions">
                    <a href="<?php echo e($contact_config['phone_tel']); ?>" class="btn btn-gold js-track-call">
                        CALL <?php echo e($contact_config['phone_display']); ?>
                    </a>
                    <a href="<?php echo e($whatsapp_href); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-navy js-track-whatsapp">
                        WHATSAPP ADVISORY
                    </a>
                    <a href="index.php" class="btn ty-btn-ghost">
                        RETURN TO PROJECT HOME
                    </a>
                </div>
            </div>
        </div>
    </section>
</main>

<?php if ($shouldFireConversion): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!window.EmaarElaraTracking) {
        return;
    }
    var meta = {
        lead_id: <?php echo json_encode((string)$leadContext['lead_id']); ?>,
        configuration: <?php echo json_encode((string)$leadContext['configuration']); ?>,
        enquiry_type: <?php echo json_encode((string)$leadContext['enquiry_type']); ?>
    };

    // Fire primary conversion ONLY once after verified server-side submission (Zero PII)
    window.EmaarElaraTracking.trackConversion('lead_form_submit', meta);

    <?php if ($conversionEventType !== ''): ?>
    window.EmaarElaraTracking.trackEvent(<?php echo json_encode($conversionEventType); ?>, meta);
    <?php endif; ?>
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
