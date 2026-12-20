<?php
require_once __DIR__ . '/includes/config.php';

$is_home          = false;
$page_path        = 'terms.php';
$page_title       = 'Terms & Conditions | ' . $site_config['project_name'];
$page_description = 'Terms and Conditions governing enquiries and informational use of ' . $site_config['project_name'] . ', Lucknow.';

require_once __DIR__ . '/includes/header.php';
?>

<main id="main-content" class="legal-page">
    <section class="legal-hero">
        <div class="container container-narrow">
            <p class="section-kicker section-kicker-gold">Legal &amp; Compliance</p>
            <h1 class="legal-title">Terms &amp; Conditions</h1>
            <p class="legal-meta">Last Updated: <?php echo date('F Y'); ?> · <?php echo e($site_config['project_name']); ?></p>
        </div>
    </section>

    <section class="section section-white">
        <div class="container container-narrow legal-prose">
            <h2>1. Acceptance of Terms</h2>
            <p>
                By accessing or using this website for <strong><?php echo e($site_config['project_name']); ?></strong> (<?php echo e($site_config['location_full']); ?>), you agree to comply with and be bound by these Terms &amp; Conditions. <?php echo e($entities_config['marketing_partner']['disclosure']); ?> (Agent RERA: <strong><?php echo e($entities_config['marketing_partner']['rera_agent_id']); ?></strong>).
            </p>

            <h2>2. Informational Purpose Only</h2>
            <p>
                All descriptions, floor plan schematics, amenities, carpet areas, indicative prices, specifications, and architectural images displayed on this website are provided strictly for general informational purposes and do not constitute an offer, binding contract, or allotment commitment.
            </p>

            <h2>3. Pricing &amp; Availability</h2>
            <p>
                <?php echo e($pricing_disclaimer); ?> All unit allocations, payment schedules, statutory taxes, and specifications are governed solely by the formal Agreement for Sale executed between the buyer and the promoter, <strong><?php echo e($entities_config['developer']['name']); ?></strong>.
            </p>

            <h2>4. Enquiry Consent &amp; Communication</h2>
            <p>
                When you submit your contact information through our enquiry forms, you confirm that the details entered are accurate and authorize our advisory team to contact you via telephone, SMS, WhatsApp, or email regarding <?php echo e($site_config['project_name']); ?>.
            </p>

            <h2>5. Intellectual Property &amp; Verification</h2>
            <p>
                Project registration details for UP-RERA No. <strong><?php echo e($site_config['rera_number']); ?></strong> may be verified independently on the official UP-RERA portal at <a href="<?php echo e($site_config['up_rera_url']); ?>" target="_blank" rel="noopener noreferrer" class="inline-policy-link">up-rera.in/projects</a>. For direct assistance, call <a href="<?php echo e($contact_config['phone_tel']); ?>" class="inline-policy-link"><?php echo e($contact_config['phone_display']); ?></a>.
            </p>

            <p class="legal-back-link">
                <a href="index.php" class="btn btn-navy">RETURN TO PROJECT HOME</a>
            </p>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
