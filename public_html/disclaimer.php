<?php
require_once __DIR__ . '/includes/config.php';

$is_home          = false;
$page_path        = 'disclaimer.php';
$page_title       = 'Disclaimer & RERA Disclosure | ' . $site_config['project_name'];
$page_description = 'Project disclaimer and UP-RERA disclosure for ' . $site_config['project_name'] . ', Gomti Nagar Extension, Lucknow.';

require_once __DIR__ . '/includes/header.php';
?>

<main id="main-content" class="legal-page">
    <section class="legal-hero">
        <div class="container container-narrow">
            <p class="section-kicker section-kicker-gold">RERA &amp; Legal Disclosure</p>
            <h1 class="legal-title">Disclaimer</h1>
            <p class="legal-meta">UP-RERA: <?php echo e($site_config['rera_number']); ?> · <?php echo e($site_config['project_name']); ?></p>
        </div>
    </section>

    <section class="section section-white">
        <div class="container container-narrow legal-prose">
            <h2>1. General Project Disclaimer</h2>
            <p>
                The content, architectural visuals, renders, floor plan schematics, specifications, and indicative price tables on this website are for representational and informational purposes only. Nothing on this website constitutes an advertisement, invitation to offer, or legal commitment of any kind.
            </p>

            <h2>2. Promoter &amp; Authorized Channel Partner Disclosure</h2>
            <p>
                <strong><?php echo e($site_config['project_name']); ?></strong> is promoted and developed by <strong><?php echo e($entities_config['developer']['name']); ?></strong> at <?php echo e($site_config['location_full']); ?>.
            </p>
            <p>
                <?php echo e($entities_config['marketing_partner']['disclosure']); ?> Authorized Channel Partner RERA Registration: <strong><?php echo e($entities_config['marketing_partner']['rera_agent_id']); ?></strong>. Office: <?php echo e($entities_config['marketing_partner']['office_address']); ?>.
            </p>

            <h2>3. Specification &amp; Pricing Verification</h2>
            <p>
                <?php echo e($pricing_disclaimer); ?> Official project details, registration particulars, and completion milestones (Launch Date: <?php echo e($site_config['launch_date']); ?>; RERA-Declared Completion Date: <?php echo e($site_config['completion_date']); ?>) should be verified directly against the official UP-RERA registration record (<strong><?php echo e($site_config['rera_number']); ?></strong>) at <a href="<?php echo e($site_config['up_rera_url']); ?>" target="_blank" rel="noopener noreferrer" class="inline-policy-link">up-rera.in/projects</a>.
            </p>

            <h2>4. Contact &amp; Clarifications</h2>
            <p>
                For verified unit availability, official brochures, sanctioned floor plans, or private site visits, contact our GreenNest Realtors advisory desk at <a href="<?php echo e($contact_config['phone_tel']); ?>" class="inline-policy-link"><?php echo e($contact_config['phone_display']); ?></a> or <a href="<?php echo e($contact_config['email_mailto']); ?>" class="inline-policy-link"><?php echo e($contact_config['email_display']); ?></a>.
            </p>

            <p class="legal-back-link">
                <a href="index.php" class="btn btn-navy">RETURN TO PROJECT HOME</a>
            </p>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
