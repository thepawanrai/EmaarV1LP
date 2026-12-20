<?php
require_once __DIR__ . '/includes/config.php';

$is_home          = true;
$page_path        = '';
$page_title       = 'Emaar Elara Lucknow | 3 BHK Luxury Residences | GreenNest Realtors';
$page_description = 'Explore Emaar Elara, premium 3 BHK luxury residences at CP, Sector 7, Gomti Nagar Extension, Lucknow. Starting ₹ 2.15 Cr*. Request brochure, floor plans & pricing.';

// Build Schema.org JSON-LD matching ONLY verified visible content
$schema_faq_entities = [];
foreach ($faq_items as $faq) {
    $schema_faq_entities[] = [
        '@type'          => 'Question',
        'name'           => $faq['q'],
        'acceptedAnswer' => [
            '@type' => 'Answer',
            'text'  => $faq['a'],
        ],
    ];
}

$structured_data_json = json_encode([
    '@context' => 'https://schema.org',
    '@graph'   => [
        [
            '@type'       => 'ApartmentComplex',
            'name'        => $site_config['project_name'],
            'description' => $page_description,
            'url'         => get_canonical_url(),
            'telephone'   => $contact_config['phone_display'],
            'address'     => [
                '@type'           => 'PostalAddress',
                'streetAddress'   => 'CP, Sector 7, Gomti Nagar Extension',
                'addressLocality' => 'Lucknow',
                'addressRegion'   => 'Uttar Pradesh',
                'addressCountry'  => 'IN',
            ],
        ],
        [
            '@type'      => 'FAQPage',
            'mainEntity' => $schema_faq_entities,
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

require_once __DIR__ . '/includes/header.php';

$flashError  = $_SESSION['form_flash_error'] ?? '';
$flashErrors = $_SESSION['form_flash_errors'] ?? [];
$flashOld    = $_SESSION['form_flash_old'] ?? [];
unset($_SESSION['form_flash_error'], $_SESSION['form_flash_errors'], $_SESSION['form_flash_old']);

$whatsapp_href = get_whatsapp_href();
$unit_floor_plans = array_values(array_filter($floor_plans, static function ($p) {
    return ($p['id'] ?? '') !== 'master-plan';
}));
$master_plan_item = $floor_plans[0] ?? [
    'id'       => 'master-plan',
    'title'    => 'Master Site Plan',
    'subtitle' => '1.86 Acres · G+34 / G+35 · 45M Access Road',
    'badge'    => 'Master Plan',
    'src'      => $project_assets['floor_plans_banner'],
    'config'   => '3 BHK Luxury Residence',
    'cta'      => 'Request Complete Floor Plans',
];
?>

<main id="main-content">

    <!-- ================================================================
         1. HERO SECTION (Carousel + Left Floating Enquiry Form Card)
    ================================================================= -->
    <section class="hero" id="top" aria-label="Project Introduction">
        <div class="hero-carousel">
            <div class="hero-slides">
                <?php $desktop_showcase_idx = count($project_assets['hero_slides']) > 1 ? 1 : 0; ?>
                <?php foreach ($project_assets['hero_slides'] as $idx => $slide): ?>
                    <figure class="hero-slide <?php echo $idx === 0 ? 'is-active' : ''; ?><?php echo $idx === $desktop_showcase_idx ? ' is-desktop-showcase' : ''; ?>">
                        <img
                            src="<?php echo e($slide['src']); ?>"
                            alt="<?php echo e($slide['alt']); ?>"
                            width="1600"
                            height="900"
                            <?php echo $idx <= 1 ? 'fetchpriority="high"' : 'loading="lazy"'; ?>
                        >
                    </figure>
                <?php endforeach; ?>
            </div>

            <button type="button" class="hero-arrow-btn prev" id="hero-prev" aria-label="Previous slide">
                <img src="<?php echo e($project_assets['arrow_left']); ?>" alt="" aria-hidden="true">
            </button>
            <button type="button" class="hero-arrow-btn next" id="hero-next" aria-label="Next slide">
                <img src="<?php echo e($project_assets['arrow_right']); ?>" alt="" aria-hidden="true">
            </button>

            <div class="hero-dots" aria-label="Hero slide selectors">
                <?php foreach ($project_assets['hero_slides'] as $idx => $slide): ?>
                    <button type="button" class="hero-dot <?php echo $idx === 0 ? 'is-active' : ''; ?>" aria-label="Show slide <?php echo (int)($idx + 1); ?>" aria-current="<?php echo $idx === 0 ? 'true' : 'false'; ?>"></button>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Left Floating Enquiry Card (.form-content) -->
        <div class="form-content">
            <h1 class="banner-title"><?php echo e($site_config['project_name']); ?></h1>
            <p class="banner-location"><?php echo e($site_config['location_short']); ?></p>
            <div class="rera_box">
                UP-RERA No. : <strong><?php echo e($site_config['rera_number']); ?></strong>
            </div>
            <p class="banner-config-heading">3 BHK + 2T &amp; 3 BHK + 3T + Utility</p>
            <p class="banner-price-tag tabular-nums">Starts ₹ 2.15 Cr*</p>
            <h2 class="form-heading">Request Instant Callback</h2>

            <?php
            render_enquiry_form([
                'id_prefix'      => 'hero',
                'form_id'        => 'hero-enquiry-form',
                'form_location'  => 'hero',
                'submit_label'   => 'Request A Callback',
                'default_type'   => 'Request Callback',
                'default_config' => '3 BHK + 2T (Corner Unit)',
                'compact'        => true,
                'show_config'    => false,
                'show_message'   => false,
            ]);
            ?>
        </div>
    </section>

    <!-- ================================================================
         2. VERIFIED PROJECT HIGHLIGHTS STRIP
    ================================================================= -->
    <section class="highlights-band" id="highlights" aria-labelledby="highlights-heading">
        <div class="container">
            <h2 class="sr-only" id="highlights-heading">Key Project Highlights</h2>
            <div class="highlights-strip">
                <?php foreach ($project_specs as $spec): ?>
                    <article class="highlight-card <?php echo $spec['verified'] ? 'is-verified' : ''; ?>">
                        <p class="highlight-value tabular-nums"><?php echo e($spec['value']); ?></p>
                        <p class="highlight-label"><?php echo e($spec['label']); ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
            <p class="verification-footnote">
                <strong>UP-RERA Disclosure:</strong> Registration No. <strong><?php echo e($site_config['rera_number']); ?></strong>
                · Launch Date: <strong><?php echo e($site_config['launch_date']); ?></strong>
                · RERA Completion: <strong><?php echo e($site_config['completion_date']); ?></strong>
                · Promoter: <strong><?php echo e($entities_config['developer']['name']); ?></strong>
                · Verify on <a href="<?php echo e($site_config['up_rera_url']); ?>" target="_blank" rel="noopener noreferrer" class="inline-policy-link">up-rera.in/projects</a>.
            </p>
        </div>
    </section>

    <!-- ================================================================
         3. PROJECT OVERVIEW SECTION (#overview)
    ================================================================= -->
    <section class="section-block section-surface-white" id="overview" aria-labelledby="overview-heading">
        <div class="container">
            <div class="section-tab-row">
                <h2>Overview</h2>
                <div class="devider" aria-hidden="true"></div>
            </div>
            <h3 class="title-heading" id="overview-heading">
                Emaar Elara, Gomti Nagar Extension, Lucknow
            </h3>

            <div class="overview-grid">
                <div class="overview-copy">
                    <p>
                        Located at CP, Sector 7, Gomti Nagar Extension, Lucknow, <strong>Emaar Elara</strong> is a landmark residential development spread across <strong><?php echo e($site_config['land_area']); ?></strong> by <strong><?php echo e($entities_config['developer']['name']); ?></strong>. Designed for modern family living, the standalone G+34 / G+35 tower offers expansive <strong>3 BHK + 2T</strong> (1,051.43 sq. ft. carpet area) and <strong>3 BHK + 3T + Utility</strong> (1,301.48 sq. ft. carpet area) residences starting from <strong>₹ 2.15 Cr*</strong>.
                    </p>
                    <p>
                        Featuring three-side openness, wide Gomti-oriented balconies ranging from 267.49 sq. ft. to 349.40 sq. ft., and thoughtful space planning, every apartment maximizes natural light, cross-ventilation, and serene riverside vistas.
                    </p>

                    <div class="read-more-extra" id="overview-extra-copy" hidden>
                        <p>
                            Situated right near UP Police Headquarters (1 min), Amar Shaheed Path (2 mins), Ekana Cricket Stadium (2 mins), Phoenix Palassio Mall (5 mins), and Gomti Nagar Railway Station (5 mins), residents enjoy effortless connectivity across Lucknow alongside curated lifestyle amenities including an infinity swimming pool, gym, yoga center, library lounge, and 24×7 security.
                        </p>
                        <p>
                            Emaar Elara carries UP-RERA Registration No. <strong><?php echo e($site_config['rera_number']); ?></strong> (launch date <?php echo e($site_config['launch_date']); ?>, RERA completion <?php echo e($site_config['completion_date']); ?>). All enquiries, brochures, and assisted site visits are facilitated by <strong><?php echo e($entities_config['marketing_partner']['name']); ?></strong> (<em><?php echo e($entities_config['marketing_partner']['tagline']); ?></em>).
                        </p>
                    </div>

                    <button type="button" class="read-more-btn" id="read-more-toggle" aria-expanded="false" aria-controls="overview-extra-copy">
                        Read More
                    </button>

                    <div class="overview-actions">
                        <button
                            type="button"
                            class="btn-dark-solid js-open-modal"
                            data-modal-target="brochureModal"
                            data-enquiry-type="Request Brochure"
                            data-cta-source="overview_brochure"
                        >
                            Download Brochure
                        </button>
                        <button
                            type="button"
                            class="btn-outline-dark js-open-modal"
                            data-modal-target="pickupModal"
                            data-enquiry-type="Schedule Site Visit"
                            data-cta-source="overview_visit"
                        >
                            Schedule Site Visit
                        </button>
                    </div>
                </div>

                <div class="overview-media">
                    <figure class="abt_img">
                        <img
                            src="<?php echo e($project_assets['overview_img']); ?>"
                            alt="<?php echo e($project_assets['overview_alt']); ?>"
                            width="1000"
                            height="1000"
                            loading="lazy"
                        >
                    </figure>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         4. ARCHITECTURAL FEATURES & CONNECTIVITY HIGHLIGHTS (#features)
    ================================================================= -->
    <section class="section-block section-surface-gray" id="features" aria-labelledby="features-heading">
        <div class="container">
            <div class="section-tab-row">
                <h2>Highlights</h2>
                <div class="devider" aria-hidden="true"></div>
            </div>
            <h3 class="title-heading" id="features-heading">
                Project Features &amp; Connectivity Highlights
            </h3>

            <div class="features-strip-grid">
                <?php foreach ($project_features as $feature): ?>
                    <article class="feature-row-card">
                        <span class="feature-num tabular-nums"><?php echo e($feature['number']); ?></span>
                        <div>
                            <h4><?php echo e($feature['title']); ?></h4>
                            <p><?php echo e($feature['detail']); ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <div class="connectivity-grid">
                <div class="table-grid-card">
                    <table>
                        <thead>
                            <tr>
                                <th>Key Landmark / Destination</th>
                                <th>Approx. Drive Time*</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($location_advantages as $adv): ?>
                                <tr>
                                    <td><?php echo e($adv['title']); ?></td>
                                    <td class="tabular-nums"><strong><?php echo e($adv['time']); ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="connectivity-summary-box">
                    <h4>Why Choose Emaar Elara?</h4>
                    <ul>
                        <li>Located at CP, Sector 7, Gomti Nagar Extension along a 45m wide sector road.</li>
                        <li>3-side open 3 BHK apartments oriented toward Gomti River views.</li>
                        <li>2 minutes from Amar Shaheed Path &amp; Ekana International Cricket Stadium.</li>
                        <li>UP-RERA registered (<?php echo e($site_config['rera_number']); ?>) by Emaar India Limited.</li>
                    </ul>
                    <p class="connectivity-note">
                        *Approximate travel times from Emaar Elara site, subject to traffic conditions.
                    </p>
                    <?php if (!empty($project_assets['rera_qr'])): ?>
                    <div class="rera-qr-row">
                        <img src="<?php echo e($project_assets['rera_qr']); ?>" alt="Emaar Elara UP-RERA QR Code" width="68" height="68" loading="lazy">
                        <p>
                            <strong>UP-RERA Verified Project</strong><br>
                            Reg. No.: <strong><?php echo e($site_config['rera_number']); ?></strong><br>
                            <a href="<?php echo e($site_config['up_rera_url']); ?>" target="_blank" rel="noopener noreferrer" class="inline-policy-link">up-rera.in/projects</a>
                        </p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         5. AMENITIES SECTION (#amenities)
    ================================================================= -->
    <section class="section-block section-surface-white" id="amenities" aria-labelledby="amenities-heading">
        <div class="container">
            <div class="section-tab-row">
                <h2>Amenities</h2>
                <div class="devider" aria-hidden="true"></div>
            </div>
            <h3 class="title-heading" id="amenities-heading">
                <?php echo count($amenities); ?> Curated Lifestyle &amp; Club Facilities
            </h3>

            <div class="filter-bar" role="tablist" aria-label="Filter amenities by category">
                <button type="button" class="filter-btn is-active" data-filter="all" role="tab" aria-selected="true">All Amenities (<?php echo count($amenities); ?>)</button>
                <button type="button" class="filter-btn" data-filter="wellness" role="tab" aria-selected="false">Wellness &amp; Fitness</button>
                <button type="button" class="filter-btn" data-filter="social" role="tab" aria-selected="false">Social &amp; Dining</button>
                <button type="button" class="filter-btn" data-filter="leisure,recreation" role="tab" aria-selected="false">Leisure, Kids &amp; Security</button>
            </div>

            <div class="amenities-grid" id="amenities-grid">
                <?php foreach ($amenities as $amenity): ?>
                    <article class="our_aminities_box" data-category="<?php echo e($amenity['category']); ?>">
                        <span class="amenity-icon" aria-hidden="true">
                            <?php if ($amenity['category'] === 'wellness'): ?>
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/>
                                </svg>
                            <?php elseif ($amenity['category'] === 'social'): ?>
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                    <circle cx="9" cy="7" r="4"/>
                                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                </svg>
                            <?php elseif ($amenity['category'] === 'recreation'): ?>
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <circle cx="12" cy="12" r="9"/>
                                    <path d="M3.6 9h16.8M3.6 15h16.8"/>
                                </svg>
                            <?php else: ?>
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                                </svg>
                            <?php endif; ?>
                        </span>
                        <h4><?php echo e($amenity['name']); ?></h4>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ================================================================
         6. PROJECT GALLERY CAROUSEL (#gallery)
    ================================================================= -->
    <section class="section-block section-surface-gray" id="gallery" aria-labelledby="gallery-heading">
        <div class="container">
            <div class="section-tab-row">
                <h2>Gallery</h2>
                <div class="devider" aria-hidden="true"></div>
            </div>
            <h3 class="title-heading" id="gallery-heading">
                Architectural Perspectives &amp; Lifestyle Views
            </h3>

            <div class="gallery-wrapper">
                <div class="gallery-track" id="gallery-track">
                    <?php foreach ($gallery_items as $index => $item): ?>
                        <figure class="gallery-card">
                            <button
                                type="button"
                                class="gallery-trigger"
                                data-gallery-index="<?php echo (int)$index; ?>"
                                data-gallery-src="<?php echo e($item['src']); ?>"
                                data-gallery-title="<?php echo e($item['title']); ?>"
                                data-gallery-caption="<?php echo e($item['caption']); ?>"
                                aria-label="Open <?php echo e($item['title']); ?> in lightbox"
                            >
                                <img
                                    src="<?php echo e($item['src']); ?>"
                                    alt="<?php echo e($item['title']); ?> - <?php echo e($item['caption']); ?>"
                                    width="1200"
                                    height="900"
                                    loading="lazy"
                                >
                                <div class="gallery-caption-bar">
                                    <span class="gallery-title-text"><?php echo e($item['title']); ?></span>
                                    <span class="gallery-cat-badge"><?php echo e($item['category']); ?></span>
                                </div>
                            </button>
                        </figure>
                    <?php endforeach; ?>
                </div>

                <div class="gallery-controls">
                    <span class="price-disclaimer">Click any photograph to enlarge in full-screen gallery mode.</span>
                    <div class="gallery-nav-group">
                        <button type="button" class="gallery-arrow-btn" id="gallery-prev" aria-label="Previous gallery photos">
                            <img src="<?php echo e($project_assets['arrow_left']); ?>" alt="" aria-hidden="true">
                        </button>
                        <button type="button" class="gallery-arrow-btn" id="gallery-next" aria-label="Next gallery photos">
                            <img src="<?php echo e($project_assets['arrow_right']); ?>" alt="" aria-hidden="true">
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         7. CALL TO ACTION BANNER (.call-action)
    ================================================================= -->
    <section class="call-action" aria-label="Consultation Call to Action">
        <div class="container">
            <div class="call-action-grid">
                <div>
                    <h2>Looking for Your Dream Luxury Residence in Lucknow?</h2>
                    <p>Connect with our GreenNest Realtors advisory desk to receive priority 3 BHK unit availability, detailed payment plans &amp; private site visit scheduling at Emaar Elara.</p>
                    <div class="overview-actions">
                        <button
                            type="button"
                            class="btn-dark-solid js-open-modal"
                            data-modal-target="exampleModal"
                            data-enquiry-type="Request Callback"
                            data-cta-source="cta_band_enquire"
                        >
                            Enquire Now
                        </button>
                        <button
                            type="button"
                            class="btn-outline-dark js-open-modal"
                            data-modal-target="pickupModal"
                            data-enquiry-type="Schedule Site Visit"
                            data-cta-source="cta_band_visit"
                        >
                            Book Free Site Visit
                        </button>
                    </div>
                </div>

                <div class="call-action-media">
                    <img
                        src="<?php echo e($project_assets['cta_advisory']); ?>"
                        alt="Emaar Elara Lucknow architectural walkthrough preview"
                        width="962"
                        height="498"
                        loading="lazy"
                        class="js-open-modal"
                        data-modal-target="exampleModal"
                        data-enquiry-type="Request Callback"
                        data-cta-source="cta_band_walkthrough"
                        role="button"
                        tabindex="0"
                        aria-label="Open enquiry form for project walkthrough and details"
                    >
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         8. PRICE LIST & COST SHEET SECTION (#price)
    ================================================================= -->
    <section class="section-block section-surface-white" id="price" aria-labelledby="price-heading">
        <div class="container">
            <div class="section-tab-row">
                <h2>Price List</h2>
                <div class="devider" aria-hidden="true"></div>
            </div>
            <h3 class="title-heading" id="price-heading">
                Emaar Elara 3 BHK Price Plan &amp; Cost Sheet
            </h3>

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
                                <?php foreach ($configurations as $cfgItem): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo e($cfgItem['short_title']); ?></strong>
                                            <span class="table-subline"><?php echo e($cfgItem['type_code']); ?> · <?php echo e($cfgItem['floors']); ?></span>
                                        </td>
                                        <td class="tabular-nums">
                                            <strong><?php echo e($cfgItem['carpet_area']); ?></strong>
                                            <span class="table-subline">Balcony: <?php echo e($cfgItem['balcony_area']); ?></span>
                                        </td>
                                        <td class="tabular-nums"><strong><?php echo e($cfgItem['price_label']); ?></strong></td>
                                        <td>
                                            <button
                                                type="button"
                                                class="btn-dark-solid js-open-modal"
                                                data-modal-target="exampleModal"
                                                data-config="<?php echo e($cfgItem['title']); ?>"
                                                data-enquiry-type="Request Latest Price"
                                                data-cta-source="price_table_<?php echo e($cfgItem['id']); ?>"
                                            >
                                                Price Breakup
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="price-disclaimer"><?php echo e($pricing_disclaimer); ?></p>
                </div>

                <div class="plan-box">
                    <img
                        src="<?php echo e($project_assets['costing_img']); ?>"
                        alt="Emaar Elara Cost Sheet & Payment Schedule Preview"
                        width="320"
                        height="174"
                        loading="lazy"
                    >
                    <div class="plan-box-overlay">
                        <button
                            type="button"
                            class="plan-box-trigger js-open-modal"
                            data-modal-target="exampleModal"
                            data-enquiry-type="Request Latest Price"
                            data-cta-source="cost_sheet_preview"
                        >
                            Request Complete Cost Sheet
                        </button>
                    </div>
                </div>
            </div>

            <?php if (!empty($collection_account)): ?>
            <div class="collection-bank-card">
                <span class="collection-bank-kicker">Official RERA Collection Bank Account</span>
                <h4>Emaar India Limited - Collection Account for Elara</h4>
                <div class="collection-bank-grid">
                    <div class="collection-bank-item">
                        <span>Company</span>
                        <strong><?php echo e($collection_account['company']); ?></strong>
                    </div>
                    <div class="collection-bank-item">
                        <span>Collection A/C Name</span>
                        <strong><?php echo e($collection_account['account_name']); ?></strong>
                    </div>
                    <div class="collection-bank-item">
                        <span>Bank &amp; IFSC Code</span>
                        <strong><?php echo e($collection_account['bank_name']); ?> · <?php echo e($collection_account['ifsc_code']); ?></strong>
                    </div>
                    <div class="collection-bank-item">
                        <span>Account No.</span>
                        <strong class="tabular-nums"><?php echo e($collection_account['account_no']); ?></strong>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- ================================================================
         9. FLOOR PLANS SECTION (#floor-plan)
    ================================================================= -->
    <section class="section-block section-surface-gray" id="floor-plan" aria-labelledby="floor-plans-heading">
        <div class="container">
            <div class="section-tab-row">
                <h2>Floor Plans</h2>
                <div class="devider" aria-hidden="true"></div>
            </div>
            <h3 class="title-heading" id="floor-plans-heading">
                Master Site Plan &amp; 3 BHK Unit Layouts
            </h3>

            <div class="floor-plan-showcase">
                <img
                    src="<?php echo e($master_plan_item['src']); ?>"
                    alt="<?php echo e($master_plan_item['title']); ?> - Emaar Elara Lucknow"
                    width="1100"
                    height="774"
                    loading="lazy"
                >
                <div class="plan-box-overlay">
                    <button
                        type="button"
                        class="plan-box-trigger js-open-modal"
                        data-modal-target="brochureModal"
                        data-config="<?php echo e($master_plan_item['config']); ?>"
                        data-enquiry-type="Request Floor Plans"
                        data-cta-source="floorplan_master_showcase"
                    >
                        Request Complete Floor Plans
                    </button>
                </div>
            </div>

            <div class="floor-plans-grid">
                <?php foreach ($unit_floor_plans as $plan): ?>
                    <article class="floor-plan-card" id="floor-plan-<?php echo e($plan['id']); ?>">
                        <button
                            type="button"
                            class="floor-plan-thumb js-plan-zoom"
                            data-gallery-src="<?php echo e($plan['src']); ?>"
                            data-gallery-title="<?php echo e($plan['title']); ?>"
                            data-gallery-caption="<?php echo e($plan['subtitle']); ?>"
                            data-gallery-badge="<?php echo e($plan['badge']); ?>"
                            aria-label="Inspect <?php echo e($plan['title']); ?> full screen"
                        >
                            <span class="floor-plan-badge"><?php echo e($plan['badge']); ?></span>
                            <img
                                src="<?php echo e($plan['src']); ?>"
                                alt="<?php echo e($plan['title']); ?> - Emaar Elara Lucknow"
                                width="1100"
                                height="774"
                                loading="lazy"
                            >
                        </button>
                        <div class="floor-plan-info">
                            <div>
                                <h4><?php echo e($plan['title']); ?></h4>
                                <p class="floor-plan-meta tabular-nums"><?php echo e($plan['subtitle']); ?></p>
                            </div>
                            <button
                                type="button"
                                class="btn-outline-dark js-open-modal"
                                data-modal-target="brochureModal"
                                data-config="<?php echo e($plan['config']); ?>"
                                data-enquiry-type="Request Floor Plans"
                                data-cta-source="floorplan_<?php echo e($plan['id']); ?>"
                            >
                                <?php echo e($plan['cta']); ?>
                            </button>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ================================================================
         10. LOCATION MAP SECTION (#location)
    ================================================================= -->
    <section class="section-block section-surface-white" id="location" aria-labelledby="location-heading">
        <div class="container">
            <div class="section-tab-row">
                <h2>Location Map</h2>
                <div class="devider" aria-hidden="true"></div>
            </div>
            <h3 class="title-heading" id="location-heading">
                Prime Address at CP, Sector 7, Gomti Nagar Extension
            </h3>

            <div class="location-grid">
                <div class="location-details-box">
                    <div class="location-address-card">
                        <strong>Registered Site Address</strong>
                        <p><?php echo e($site_config['location_full']); ?></p>
                    </div>

                    <ul class="location-points">
                        <?php foreach ($location_advantages as $adv): ?>
                            <li>
                                <span><?php echo e($adv['title']); ?></span>
                                <span class="landmark-time tabular-nums"><?php echo e($adv['time']); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <div class="overview-actions">
                        <a href="<?php echo e($site_config['map_query_url']); ?>" target="_blank" rel="noopener noreferrer" class="btn-dark-solid">
                            Open in Google Maps
                        </a>
                        <button
                            type="button"
                            class="btn-outline-dark js-open-modal"
                            data-modal-target="pickupModal"
                            data-enquiry-type="Schedule Site Visit"
                            data-cta-source="location_visit"
                        >
                            Book Site Visit
                        </button>
                    </div>
                </div>

                <div class="map-frame-box">
                    <?php if (!empty($site_config['google_maps_embed'])): ?>
                        <iframe
                            src="<?php echo e($site_config['google_maps_embed']); ?>"
                            title="Location Map - <?php echo e($site_config['project_name']); ?>"
                            width="600"
                            height="450"
                            loading="lazy"
                            referrerpolicy="strict-origin-when-cross-origin"
                            allowfullscreen=""
                        ></iframe>
                    <?php else: ?>
                        <div class="location-details-box">
                            <p><strong><?php echo e($site_config['project_name']); ?></strong></p>
                            <p><?php echo e($site_config['location_full']); ?></p>
                            <a href="<?php echo e($site_config['map_query_url']); ?>" target="_blank" rel="noopener noreferrer" class="btn-dark-solid">View Map</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         11. VIRTUAL SITE TOUR SECTION (#virtual-tour)
    ================================================================= -->
    <section class="section-block section-surface-gray" id="virtual-tour" aria-labelledby="virtual-tour-heading">
        <div class="container">
            <div class="section-tab-row">
                <h2>Virtual Tour</h2>
                <div class="devider" aria-hidden="true"></div>
            </div>
            <h3 class="title-heading" id="virtual-tour-heading">
                Virtual Tour Request
            </h3>

            <button
                type="button"
                class="virtual-tour-banner js-open-modal"
                data-modal-target="pickupModal"
                data-enquiry-type="Schedule Site Visit"
                data-cta-source="virtual_tour_banner"
                aria-label="Request Virtual Site Visit for <?php echo e($site_config['project_name']); ?>"
            >
                <img
                    src="<?php echo e($project_assets['virtual_tour_img']); ?>"
                    alt="<?php echo e($site_config['project_name']); ?> Virtual Site Visit Preview"
                    width="1000"
                    height="563"
                    loading="lazy"
                >
                <span class="virtual-tour-band">
                    <span class="virtual-tour-play" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="currentColor">
                            <path d="M8 5.14v13.72a1 1 0 0 0 1.52.85l10.6-6.86a1 1 0 0 0 0-1.7L9.52 4.29A1 1 0 0 0 8 5.14Z"/>
                        </svg>
                    </span>
                    <span class="virtual-tour-title">VIRTUAL SITE VISIT</span>
                    <span class="virtual-tour-subtitle"><?php echo e($site_config['project_name']); ?></span>
                </span>
            </button>
        </div>
    </section>

    <!-- ================================================================
         12. DEVELOPER & MARKETING PARTNER PROFILE (#developer)
    ================================================================= -->
    <section class="section-block section-surface-white" id="developer" aria-labelledby="developer-heading">
        <div class="container">
            <div class="section-tab-row">
                <h2>About Developer</h2>
                <div class="devider" aria-hidden="true"></div>
            </div>
            <h3 class="title-heading" id="developer-heading">
                <?php echo e($entities_config['developer']['name']); ?>
            </h3>

            <div class="developer-grid">
                <div>
                    <figure class="abt_img">
                        <img
                            src="<?php echo e($project_assets['developer_img']); ?>"
                            alt="<?php echo e($project_assets['developer_alt']); ?>"
                            width="1000"
                            height="563"
                            loading="lazy"
                        >
                    </figure>
                </div>

                <div class="overview-copy">
                    <p>
                        <?php echo e($entities_config['developer']['description']); ?>
                    </p>

                    <div class="developer-stats-grid">
                        <div class="dev-stat-card">
                            <span class="dev-stat-num tabular-nums">1.86 Acres</span>
                            <span class="dev-stat-label">Project Land Area</span>
                        </div>
                        <div class="dev-stat-card">
                            <span class="dev-stat-num tabular-nums">G+34/35</span>
                            <span class="dev-stat-label">Standalone Tower</span>
                        </div>
                        <div class="dev-stat-card">
                            <span class="dev-stat-num tabular-nums">1 Nov 2026</span>
                            <span class="dev-stat-label">Launch Date</span>
                        </div>
                        <div class="dev-stat-card">
                            <span class="dev-stat-num tabular-nums">5 Sep 2031</span>
                            <span class="dev-stat-label">RERA Completion</span>
                        </div>
                    </div>

                    <div class="developer-meta-box">
                        <p><strong>Promoter &amp; Developer:</strong> <?php echo e($entities_config['developer']['name']); ?></p>
                        <p><strong>UP-RERA Registration:</strong> <?php echo e($site_config['rera_number']); ?> · <a href="<?php echo e($site_config['up_rera_url']); ?>" target="_blank" rel="noopener noreferrer" class="inline-policy-link">up-rera.in/projects</a></p>
                        <p><strong>Authorized Marketing Partner:</strong> <?php echo e($entities_config['marketing_partner']['name']); ?> (<?php echo e($entities_config['marketing_partner']['tagline']); ?>) · Agent RERA: <strong><?php echo e($entities_config['marketing_partner']['rera_agent_id']); ?></strong></p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================
         13. FAQ SECTION (#faq)
    ================================================================= -->
    <section class="section-block section-surface-gray" id="faq" aria-labelledby="faq-heading">
        <div class="container container-narrow">
            <div class="section-tab-row">
                <h2>FAQ</h2>
                <div class="devider" aria-hidden="true"></div>
            </div>
            <h3 class="title-heading" id="faq-heading">
                Frequently Asked Questions
            </h3>

            <div class="accordion" id="faq-accordion">
                <?php foreach ($faq_items as $idx => $faq): ?>
                    <div class="accordion-item">
                        <button
                            type="button"
                            class="accordion-trigger"
                            id="faq-btn-<?php echo (int)$idx; ?>"
                            aria-expanded="<?php echo $idx === 0 ? 'true' : 'false'; ?>"
                            aria-controls="faq-panel-<?php echo (int)$idx; ?>"
                        >
                            <span><?php echo e(($idx + 1) . '. ' . $faq['q']); ?></span>
                            <span class="accordion-icon" aria-hidden="true"></span>
                        </button>
                        <div
                            class="accordion-panel"
                            id="faq-panel-<?php echo (int)$idx; ?>"
                            role="region"
                            aria-labelledby="faq-btn-<?php echo (int)$idx; ?>"
                            <?php echo $idx === 0 ? '' : 'hidden'; ?>
                        >
                            <p><?php echo e($faq['a']); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ================================================================
         14. BOTTOM ENQUIRY SECTION (#enquiry)
    ================================================================= -->
    <section class="section-block section-surface-white" id="enquiry" aria-labelledby="enquiry-heading">
        <div class="container">
            <div class="section-tab-row">
                <h2>Contact Us</h2>
                <div class="devider" aria-hidden="true"></div>
            </div>
            <h3 class="title-heading" id="enquiry-heading">
                Schedule Your Private Site Visit &amp; Consultation
            </h3>

            <div class="contact-layout">
                <div class="contact-info-box">
                    <h3>Emaar Elara Advisory Desk</h3>
                    <p>Speak directly with our GreenNest Realtors advisor for 3 BHK availability, official brochures, floor plans, cost sheets, or assisted site visits at CP, Sector 7, Gomti Nagar Extension.</p>

                    <div class="contact-channel-item">
                        <span class="contact-channel-label">Call Directly</span>
                        <a href="<?php echo e($contact_config['phone_tel']); ?>" class="contact-channel-value tabular-nums js-track-call"><?php echo e($contact_config['phone_display']); ?></a>
                    </div>

                    <div class="contact-channel-item">
                        <span class="contact-channel-label">WhatsApp Instant Support</span>
                        <a href="<?php echo e($whatsapp_href); ?>" target="_blank" rel="noopener noreferrer" class="contact-channel-value tabular-nums js-track-whatsapp"><?php echo e($contact_config['whatsapp_display']); ?></a>
                    </div>

                    <div class="contact-channel-item">
                        <span class="contact-channel-label">Email</span>
                        <a href="<?php echo e($contact_config['email_mailto']); ?>" class="contact-channel-value"><?php echo e($contact_config['email_display']); ?></a>
                    </div>

                    <div class="contact-channel-item">
                        <span class="contact-channel-label">UP-RERA Registration</span>
                        <span class="contact-channel-value tabular-nums"><?php echo e($site_config['rera_number']); ?></span>
                    </div>

                    <div class="contact-channel-item">
                        <span class="contact-channel-label">Site Location</span>
                        <span><?php echo e($site_config['location_full']); ?></span>
                    </div>
                </div>

                <div class="contact-form-card">
                    <?php
                    render_enquiry_form([
                        'id_prefix'      => 'main',
                        'form_id'        => 'main-enquiry-form',
                        'form_location'  => 'main_section',
                        'submit_label'   => 'Request A Private Consultation',
                        'default_type'   => 'Request Project Details',
                        'default_config' => '3 BHK + 2T (Corner Unit)',
                        'compact'        => false,
                        'show_config'    => true,
                        'show_message'   => true,
                        'flash_old'      => $flashOld,
                        'flash_errors'   => $flashErrors,
                        'flash_error'    => $flashError,
                    ]);
                    ?>
                </div>
            </div>
        </div>
    </section>

</main>

<!-- ========================================================================
     GALLERY LIGHTBOX MODAL
========================================================================= -->
<div class="lightbox-modal" id="gallery-lightbox" role="dialog" aria-modal="true" aria-labelledby="lightbox-title" hidden>
    <div class="lightbox-backdrop" data-lightbox-close></div>
    <div class="lightbox-dialog">
        <button type="button" class="lightbox-close" id="lightbox-close" aria-label="Close gallery">&times;</button>
        <figure class="lightbox-figure">
            <img src="" alt="" id="lightbox-img">
            <button type="button" class="lightbox-nav-btn lightbox-nav-prev" id="lightbox-prev" aria-label="Previous image">&lsaquo;</button>
            <button type="button" class="lightbox-nav-btn lightbox-nav-next" id="lightbox-next" aria-label="Next image">&rsaquo;</button>
        </figure>
        <div class="lightbox-caption-bar">
            <div>
                <h3 class="lightbox-title" id="lightbox-title"></h3>
                <p class="lightbox-desc" id="lightbox-desc"></p>
            </div>
            <p class="lightbox-counter tabular-nums" id="lightbox-counter"></p>
        </div>
    </div>
</div>

<!-- ========================================================================
     3 CONVERSION MODALS (Request Price Breakup, Request Brochure, Site Visit)
========================================================================= -->
<!-- Modal 1: Enquire Now / Price Breakup -->
<div class="modal-backdrop-wrap" id="exampleModal" role="dialog" aria-modal="true" aria-labelledby="exampleModalLabel" hidden>
    <div class="modal-card">
        <button type="button" class="modal-close-btn" aria-label="Close modal">&times;</button>
        <div class="modal-grid">
            <div class="enquiry-popup-left">
                <h3 class="modal-title" id="exampleModalLabel"><?php echo e($site_config['project_name']); ?></h3>
                <p class="modal-subtitle">
                    <span>Get Complete Price Sheet, Floor Plans &amp; Priority Offers</span>
                </p>
                <?php
                render_enquiry_form([
                    'id_prefix'      => 'modal',
                    'form_id'        => 'modal-enquiry-form',
                    'form_location'  => 'enquire_modal',
                    'submit_label'   => 'Get Instant Details',
                    'default_type'   => 'Request Latest Price',
                    'default_config' => '3 BHK + 2T (Corner Unit)',
                    'compact'        => true,
                    'show_config'    => true,
                    'show_message'   => false,
                ]);
                ?>
            </div>
            <div class="enquiry-popup-right">
                <h4>We Assure</h4>
                <div class="assure-grid">
                    <div class="assure-item">
                        <img src="<?php echo e($project_assets['icon_callback']); ?>" alt="" width="48" height="48">
                        <p>Instant Callback</p>
                    </div>
                    <div class="assure-item">
                        <img src="<?php echo e($project_assets['icon_visit']); ?>" alt="" width="48" height="48">
                        <p>Assisted Site Visit</p>
                    </div>
                    <div class="assure-item">
                        <img src="<?php echo e($project_assets['icon_price']); ?>" alt="" width="48" height="48">
                        <p>Direct Price Sheet</p>
                    </div>
                </div>
                <div class="modal-direct-phone">
                    <span><?php echo e($entities_config['marketing_partner']['name']); ?> · Direct Advisory</span>
                    <a href="<?php echo e($contact_config['phone_tel']); ?>" class="js-track-call tabular-nums"><?php echo e($contact_config['phone_display']); ?></a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal 2: Download Brochure -->
<div class="modal-backdrop-wrap" id="brochureModal" role="dialog" aria-modal="true" aria-labelledby="brochureModalLabel" hidden>
    <div class="modal-card">
        <button type="button" class="modal-close-btn" aria-label="Close modal">&times;</button>
        <div class="modal-grid">
            <div class="enquiry-popup-left">
                <h3 class="modal-title" id="brochureModalLabel">Download Official Brochure</h3>
                <p class="modal-subtitle">
                    <span>Receive Emaar Elara Dossier &amp; 3 BHK Layouts</span>
                </p>
                <?php
                render_enquiry_form([
                    'id_prefix'      => 'brochure',
                    'form_id'        => 'brochure-enquiry-form',
                    'form_location'  => 'brochure_modal',
                    'submit_label'   => 'Send Brochure Details',
                    'default_type'   => 'Request Brochure',
                    'default_config' => '3 BHK + 2T (Corner Unit)',
                    'compact'        => true,
                    'show_config'    => true,
                    'show_message'   => false,
                ]);
                ?>
            </div>
            <div class="enquiry-popup-right">
                <h4>We Assure</h4>
                <div class="assure-grid">
                    <div class="assure-item">
                        <img src="<?php echo e($project_assets['icon_callback']); ?>" alt="" width="48" height="48">
                        <p>Instant Callback</p>
                    </div>
                    <div class="assure-item">
                        <img src="<?php echo e($project_assets['icon_visit']); ?>" alt="" width="48" height="48">
                        <p>Assisted Site Visit</p>
                    </div>
                    <div class="assure-item">
                        <img src="<?php echo e($project_assets['icon_price']); ?>" alt="" width="48" height="48">
                        <p>Direct Price Sheet</p>
                    </div>
                </div>
                <div class="modal-direct-phone">
                    <span>WhatsApp / Direct Line</span>
                    <a href="<?php echo e($contact_config['phone_tel']); ?>" class="js-track-call tabular-nums"><?php echo e($contact_config['phone_display']); ?></a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal 3: Schedule Site Visit -->
<div class="modal-backdrop-wrap" id="pickupModal" role="dialog" aria-modal="true" aria-labelledby="pickupModalLabel" hidden>
    <div class="modal-card">
        <button type="button" class="modal-close-btn" aria-label="Close modal">&times;</button>
        <div class="modal-grid">
            <div class="enquiry-popup-left">
                <h3 class="modal-title" id="pickupModalLabel">Book Guided Site Visit</h3>
                <p class="modal-subtitle">
                    <span>Visit Emaar Elara at CP, Sector 7, Gomti Nagar Extension</span>
                </p>
                <?php
                render_enquiry_form([
                    'id_prefix'      => 'pickup',
                    'form_id'        => 'pickup-enquiry-form',
                    'form_location'  => 'site_visit_modal',
                    'submit_label'   => 'Confirm Site Visit',
                    'default_type'   => 'Schedule Site Visit',
                    'default_config' => '3 BHK + 2T (Corner Unit)',
                    'compact'        => true,
                    'show_config'    => true,
                    'show_message'   => false,
                ]);
                ?>
            </div>
            <div class="enquiry-popup-right">
                <h4>We Assure</h4>
                <div class="assure-grid">
                    <div class="assure-item">
                        <img src="<?php echo e($project_assets['icon_callback']); ?>" alt="" width="48" height="48">
                        <p>Instant Callback</p>
                    </div>
                    <div class="assure-item">
                        <img src="<?php echo e($project_assets['icon_visit']); ?>" alt="" width="48" height="48">
                        <p>Priority Tour</p>
                    </div>
                    <div class="assure-item">
                        <img src="<?php echo e($project_assets['icon_price']); ?>" alt="" width="48" height="48">
                        <p>Direct Price Sheet</p>
                    </div>
                </div>
                <div class="modal-direct-phone">
                    <span>Book by Phone</span>
                    <a href="<?php echo e($contact_config['phone_tel']); ?>" class="js-track-call tabular-nums"><?php echo e($contact_config['phone_display']); ?></a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
