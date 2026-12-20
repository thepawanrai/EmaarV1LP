<?php
/**
 * Shared Header Template - Emaar Elara, Gomti Nagar Extension, Lucknow
 * Requires includes/config.php to be loaded before inclusion.
 */
if (!isset($site_config)) {
    require_once __DIR__ . '/config.php';
}

init_secure_session();
send_security_headers();
$session_attribution = capture_session_attribution();
$csrf_token          = get_csrf_token();

$page_title       = $page_title ?? ($site_config['project_name'] . ' Lucknow | 3 BHK Luxury Residences | ' . $entities_config['marketing_partner']['name']);
$page_description = $page_description ?? 'Explore Emaar Elara, premium 3 BHK luxury residences in Gomti Nagar Extension, Lucknow. Request project details, brochure and current pricing.';
$is_home          = $is_home ?? false;
$page_noindex     = $page_noindex ?? false;
$page_path        = $page_path ?? '';
$canonical_url    = get_canonical_url($page_path);
$og_image_url     = get_canonical_url(ltrim((string)($site_config['og_image_path'] ?? ''), '/'));
$nav_prefix       = $is_home ? '' : 'index.php';

$gtm_id          = trim((string)($tracking_config['gtm_container_id'] ?? ''));
$ga4_id          = trim((string)($tracking_config['ga4_measurement_id'] ?? ''));
$ads_id          = trim((string)($tracking_config['google_ads_conversion_id'] ?? ''));
$ads_label       = trim((string)($tracking_config['google_ads_conversion_label'] ?? ''));
$gtag_primary_id = $ga4_id !== '' ? $ga4_id : $ads_id;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?php echo e($page_title); ?></title>
    <meta name="description" content="<?php echo e($page_description); ?>">
    <meta name="robots" content="<?php echo $page_noindex ? 'noindex, nofollow' : 'index, follow'; ?>">
    <link rel="canonical" href="<?php echo e($canonical_url); ?>">
    <link rel="icon" type="image/png" href="<?php echo e($project_assets['favicon'] ?? 'favicon.png'); ?>">

    <!-- Open Graph / Social Meta -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?php echo e($site_config['project_name']); ?>">
    <meta property="og:url" content="<?php echo e($canonical_url); ?>">
    <meta property="og:title" content="<?php echo e($page_title); ?>">
    <meta property="og:description" content="<?php echo e($page_description); ?>">
    <meta property="og:image" content="<?php echo e($og_image_url); ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo e($page_title); ?>">
    <meta name="twitter:description" content="<?php echo e($page_description); ?>">
    <meta name="twitter:image" content="<?php echo e($og_image_url); ?>">

    <!-- Lexend & Jost Typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600;700&family=Lexend:wght@200;300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Core Stylesheets (Pure CSS3, Zero Frameworks) -->
    <link rel="stylesheet" href="<?php echo e(asset_url('assets/css/style.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset_url('assets/css/responsive.css')); ?>">

    <?php if (!empty($structured_data_json)): ?>
    <script type="application/ld+json"><?php echo $structured_data_json; ?></script>
    <?php endif; ?>

    <!-- Non-sensitive Public Tracking Configuration -->
    <script>
        window.dataLayer = window.dataLayer || [];
        window.EMAAR_ELARA_TRACKING = <?php echo json_encode([
            'gtm_configured' => ($gtm_id !== ''),
            'ga4_configured' => ($ga4_id !== ''),
            'ads_configured' => ($ads_id !== '' && $ads_label !== ''),
            'ads_send_to'    => ($ads_id !== '' && $ads_label !== '') ? ($ads_id . '/' . $ads_label) : '',
        ], JSON_UNESCAPED_SLASHES); ?>;
    </script>

    <?php if ($gtm_id !== ''): ?>
    <!-- Google Tag Manager -->
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
    'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer',<?php echo json_encode($gtm_id); ?>);</script>
    <?php endif; ?>

    <?php if ($gtag_primary_id !== ''): ?>
    <!-- Google tag (gtag.js) for GA4 / Google Ads -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo e($gtag_primary_id); ?>"></script>
    <script>
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        <?php if ($ga4_id !== ''): ?>
        gtag('config', <?php echo json_encode($ga4_id); ?>);
        <?php endif; ?>
        <?php if ($ads_id !== ''): ?>
        gtag('config', <?php echo json_encode($ads_id); ?>);
        <?php endif; ?>
    </script>
    <?php endif; ?>
</head>
<body class="<?php echo $is_home ? 'page-home' : 'page-inner'; ?>" data-backend-ready="<?php echo $site_config['backend_ready'] ? 'true' : 'false'; ?>" data-form-endpoint="<?php echo e($site_config['form_endpoint']); ?>" data-web3forms-key="<?php echo e(!empty($web3forms_config['enabled']) ? (string)$web3forms_config['access_key'] : ''); ?>" data-web3forms-endpoint="<?php echo e((string)($web3forms_config['endpoint'] ?? 'https://api.web3forms.com/submit')); ?>">
    <?php if ($gtm_id !== ''): ?>
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?php echo e($gtm_id); ?>" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    <?php endif; ?>

    <a class="skip-link" href="#main-content">Skip to main content</a>

    <header class="main-header" id="myHeader">
        <div class="container">
            <nav class="navbar" aria-label="Primary Navigation">
                <a class="navbar-brand" href="<?php echo $is_home ? '#top' : 'index.php'; ?>" aria-label="<?php echo e($site_config['project_name']); ?> Home">
                    <img src="<?php echo e($project_assets['logo']); ?>" alt="<?php echo e($site_config['project_name']); ?>" width="128" height="50">
                </a>

                <!-- Mobile Header Right Controls -->
                <div class="navbar-mobile-controls">
                    <a
                        href="<?php echo $is_home ? '#enquiry' : 'index.php#enquiry'; ?>"
                        class="brochure-pill-btn js-open-modal"
                        data-modal-target="brochureModal"
                        data-enquiry-type="Request Brochure"
                        data-cta-source="header_mobile_brochure"
                    >
                        <span>Brochure</span>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="7 10 12 15 17 10"/>
                            <line x1="12" y1="15" x2="12" y2="3"/>
                        </svg>
                    </a>
                    <button
                        class="navbar-toggler"
                        id="mobile-menu-toggle"
                        type="button"
                        aria-controls="navbarSupportedContent"
                        aria-expanded="false"
                        aria-label="Toggle navigation"
                    >
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <line x1="3" y1="6" x2="21" y2="6"/>
                            <line x1="3" y1="12" x2="21" y2="12"/>
                            <line x1="3" y1="18" x2="21" y2="18"/>
                        </svg>
                    </button>
                </div>

                <!-- Desktop & Collapsible Navigation -->
                <div class="navbar-collapse" id="navbarSupportedContent">
                    <ul class="navbar-nav">
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $nav_prefix; ?>#overview">Overview</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $nav_prefix; ?>#features">Highlights</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $nav_prefix; ?>#amenities">Amenities</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $nav_prefix; ?>#gallery">Gallery</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $nav_prefix; ?>#price">Price</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $nav_prefix; ?>#floor-plan">Floor Plans</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $nav_prefix; ?>#location">Location</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $nav_prefix; ?>#faq">FAQ</a>
                        </li>
                    </ul>

                    <div class="navbar-actions">
                        <a
                            href="<?php echo $is_home ? '#enquiry' : 'index.php#enquiry'; ?>"
                            class="brochure-pill-btn js-open-modal"
                            data-modal-target="brochureModal"
                            data-enquiry-type="Request Brochure"
                            data-cta-source="header_desktop_brochure"
                        >
                            <span>Brochure</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                <polyline points="7 10 12 15 17 10"/>
                                <line x1="12" y1="15" x2="12" y2="3"/>
                            </svg>
                        </a>
                        <a href="<?php echo e($contact_config['phone_tel']); ?>" class="header-phone-link js-track-call tabular-nums">
                            <?php echo e($contact_config['phone_display']); ?>
                        </a>
                    </div>
                </div>
            </nav>
        </div>
    </header>
