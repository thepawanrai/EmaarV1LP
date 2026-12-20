<?php
require_once __DIR__ . '/includes/config.php';

$is_home          = false;
$page_path        = 'privacy-policy.php';
$page_title       = 'Privacy Policy | ' . $site_config['project_name'];
$page_description = 'Privacy Policy for enquiries submitted regarding ' . $site_config['project_name'] . ', Lucknow.';

require_once __DIR__ . '/includes/header.php';
?>

<main id="main-content" class="legal-page">
    <section class="legal-hero">
        <div class="container container-narrow">
            <p class="section-kicker section-kicker-gold">Legal &amp; Compliance</p>
            <h1 class="legal-title">Privacy Policy</h1>
            <p class="legal-meta">Last Updated: <?php echo date('F Y'); ?> · <?php echo e($site_config['project_name']); ?></p>
        </div>
    </section>

    <section class="section section-white">
        <div class="container container-narrow legal-prose">
            <h2>1. Overview &amp; Data Controller</h2>
            <p>
                This website presents residential project information and facilitates enquiry scheduling for <strong><?php echo e($site_config['project_name']); ?></strong>, located at <?php echo e($site_config['location_full']); ?> (UP-RERA Registration: <?php echo e($site_config['rera_number']); ?>). <?php echo e($entities_config['marketing_partner']['disclosure']); ?> Agent RERA: <strong><?php echo e($entities_config['marketing_partner']['rera_agent_id']); ?></strong>. The project is developed by <strong><?php echo e($entities_config['developer']['name']); ?></strong>.
            </p>

            <h2>2. Information Collected</h2>
            <p>When you submit an enquiry, brochure request, or site visit booking through this website, we may collect:</p>
            <ul>
                <li>Full Name and Mobile Number.</li>
                <li>Email Address (if voluntarily provided).</li>
                <li>Preferred apartment configuration, enquiry type, and intended purchase timeline.</li>
                <li>Campaign attribution metadata (such as UTM parameters and referral URL) for advertising measurement.</li>
            </ul>

            <h2>3. Purpose of Processing</h2>
            <p>Your information is used strictly to:</p>
            <ul>
                <li>Respond to your request for project brochures, floor plans, indicative pricing, or availability.</li>
                <li>Schedule private property consultations and guided site visits.</li>
                <li>Maintain enquiry records and improve digital campaign relevance.</li>
            </ul>

            <h2>4. Consent &amp; Communication</h2>
            <p>
                By submitting the enquiry form and checking the consent acknowledgement, you authorise our property advisory desk to contact you via telephone, SMS, WhatsApp, or email regarding <?php echo e($site_config['project_name']); ?>. You may withdraw consent at any time by contacting us directly at <?php echo e($contact_config['phone_display']); ?>.
            </p>

            <h2>5. Data Security &amp; Retention</h2>
            <p>
                Enquiry data is transmitted securely once backend processing is active and is not sold to unrelated third-party brokers. Access is restricted to authorised advisory personnel handling your consultation.
            </p>

            <p class="legal-back-link">
                <a href="index.php" class="btn btn-navy">RETURN TO PROJECT HOME</a>
            </p>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
