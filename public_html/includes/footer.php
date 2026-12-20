<?php
/**
 * Shared Footer, Sticky Contact Tab & Mobile Sticky Bar — Emaar Elara
 * Requires includes/config.php to be loaded before inclusion.
 */
$whatsapp_href = $contact_config['whatsapp_url'] . '?text=' . rawurlencode($contact_config['whatsapp_prefill']);
?>
    <footer class="footer" id="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col-disclaimer">
                    <p>
                        <strong>Disclaimer :</strong> The information provided on this website is intended exclusively for informational purposes and should not be construed as an offer of services. The pricing information presented on this website is subject to alteration without advance notification, and the assurance of property availability cannot be guaranteed. The images showcased on this website are for representational purposes only and may not accurately reflect the actual properties.
                    </p>
                    <p>
                        This website is managed by an authorized channel partner (GreenNest Realtors) developed by Realty Experts.
                    </p>
                    <p>
                        Authorized Channel Partner: UPRERAAGT000017/07/2025
                    </p>
                    <p>
                        We may share your contact details with the Real Estate Regulatory Authority (RERA) registered developers/advisors for subsequent communication and processing regarding your enquiry for Emaar Elara.
                    </p>
                </div>

                <div class="footer-col-meta">
                    <div class="footer-rera-summary">
                        <p class="footer-meta-title">Project Registration &amp; Developer</p>
                        <p><strong><?php echo e($site_config['project_name']); ?></strong> - <?php echo e($site_config['project_type']); ?></p>
                        <p><?php echo e($site_config['location_full']); ?></p>
                        <p>
                            Promoter &amp; Developer: <strong><?php echo e($entities_config['developer']['name']); ?></strong>
                        </p>
                        <p>
                            UP-RERA Registration No.: <strong><?php echo e($site_config['rera_number']); ?></strong>
                            · <a href="<?php echo e($site_config['up_rera_url']); ?>" target="_blank" rel="noopener noreferrer">Verify on up-rera.in/projects</a>
                        </p>
                        <p>
                            Launch Date: <strong><?php echo e($site_config['launch_date']); ?></strong> · RERA Completion: <strong><?php echo e($site_config['completion_date']); ?></strong>
                        </p>
                        <p>
                            Phone / WhatsApp: <a href="<?php echo e($contact_config['phone_tel']); ?>" class="js-track-call tabular-nums"><?php echo e($contact_config['phone_display']); ?></a>
                        </p>
                    </div>
                </div>
            </div>

            <div class="footer-bottom-bar">
                <div class="footer-links">
                    <a href="privacy-policy.php">Privacy Policy</a>
                </div>
                <p class="footer-copy">
                    &copy; 2026 All rights reserved.
                </p>
            </div>
        </div>
    </footer>

    <!-- Desktop Right-Edge Sticky Contact Tab -->
    <?php if ($is_home): ?>
    <div class="sticky_contact">
        <button
            type="button"
            class="js-open-modal"
            data-modal-target="exampleModal"
            data-enquiry-type="Request Project Details"
            data-cta-source="sticky_tab"
        >
            Enquire Now
        </button>
    </div>
    <?php endif; ?>

    <!-- Mobile Sticky Bottom Conversion Bar (WHATSAPP | CALL | ENQUIRE NOW) -->
    <div class="mobile-sticky-cta" role="region" aria-label="Quick Contact Actions">
        <a href="<?php echo e($whatsapp_href); ?>" target="_blank" rel="noopener noreferrer" class="sticky-cta-item sticky-cta-whatsapp js-track-whatsapp" aria-label="WhatsApp Enquiry">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2Zm5.81 14.01c-.24.68-1.41 1.3-1.95 1.38-.52.08-1.18.11-1.9-.12-.44-.14-1-.33-1.72-.64-3.03-1.31-5.01-4.37-5.16-4.57-.15-.2-1.23-1.64-1.23-3.13 0-1.49.78-2.22 1.06-2.52.28-.3.6-.38.8-.38h.58c.19 0 .44-.07.69.53.26.62.87 2.14.95 2.3.08.15.13.33.03.53-.1.2-.15.33-.3.5-.15.18-.32.4-.45.53-.15.15-.31.31-.13.62.18.3.8 1.32 1.72 2.14 1.18 1.05 2.17 1.38 2.48 1.53.3.15.48.13.66-.08.18-.2.76-.89.96-1.19.2-.3.41-.25.69-.15.28.1 1.77.84 2.08.99.3.15.51.23.58.35.08.13.08.73-.16 1.41Z"/>
            </svg>
            <span>WHATSAPP</span>
        </a>
        <a href="<?php echo e($contact_config['phone_tel']); ?>" class="sticky-cta-item js-track-call" aria-label="Call <?php echo e($contact_config['phone_display']); ?>">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
            </svg>
            <span>CALL NOW</span>
        </a>
        <?php if ($is_home): ?>
        <button
            type="button"
            class="sticky-cta-item sticky-cta-primary js-open-modal"
            data-modal-target="exampleModal"
            data-enquiry-type="Request Project Details"
            data-cta-source="mobile_sticky"
        >
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <rect x="2" y="4" width="20" height="16" rx="2"/>
                <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
            </svg>
            <span>ENQUIRE NOW</span>
        </button>
        <?php else: ?>
        <a href="index.php#enquiry" class="sticky-cta-item sticky-cta-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <rect x="2" y="4" width="20" height="16" rx="2"/>
                <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
            </svg>
            <span>ENQUIRE NOW</span>
        </a>
        <?php endif; ?>
    </div>

    <!-- Vanilla JS Modules -->
    <script src="<?php echo e(asset_url('assets/js/tracking.js')); ?>" defer></script>
    <script src="<?php echo e(asset_url('assets/js/main.js')); ?>" defer></script>
    <script src="<?php echo e(asset_url('assets/js/forms.js')); ?>" defer></script>
</body>
</html>
