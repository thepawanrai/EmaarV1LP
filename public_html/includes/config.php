<?php
/**
 * Emaar Elara, Gomti Nagar Extension, Lucknow - Central Configuration File
 *
 * Editable single source of truth for project details,
 * developer & marketing partner disclosures, contact channels, email delivery,
 * Google Apps Script / Web3Forms integrations, tracking IDs, and security.
 * Compatible with PHP 7.4+ / 8.x on Hostinger shared hosting.
 */

declare(strict_types=1);

if (basename($_SERVER['PHP_SELF'] ?? '') === 'config.php') {
    http_response_code(403);
    exit('Direct access forbidden.');
}

/**
 * 1. BRAND, PROJECT IDENTITY & SEO
 */
$site_config = [
    'project_name'         => 'Emaar Elara',
    'short_brand'          => 'Emaar Elara',
    'brand_parent'         => 'Emaar India Limited',
    'project_type'         => 'Premium 3 BHK Apartments',
    'tagline'              => 'A New Perspective on Luxury Living.',
    'starting_price'       => 'Starting From ₹ 2.15 Cr*',
    'land_area'            => '1.86 Acres',
    'rera_number'          => 'UPRERAPRJ223128/10/2026',
    'up_rera_url'          => 'https://www.up-rera.in/projects',
    'launch_date'          => '1 November 2026',
    'completion_date'      => '5 September 2031',
    'location_short'       => 'CP, Sector 7, Gomti Nagar Extension, Lucknow',
    'location_full'        => 'CP, Sector 7, Gomti Nagar Extension, Lucknow, Uttar Pradesh',
    'map_query_url'        => 'https://www.google.com/maps/search/?api=1&query=Emaar+India+-+Elara,+26.8134817,81.0085851',
    'google_maps_embed'    => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d726.3980725614233!2d81.00858508206014!3d26.813481746368!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x399be3d27a05e759%3A0x23b10e3a5f242655!2sEmaar%20India%20-%20Elara!5e1!3m2!1sen!2sin!4v1796871150526!5m2!1sen!2sin',
    'canonical_base_url'   => '', // CONFIGURE FOR PRODUCTION: e.g. 'https://www.example.com' (no trailing slash)
    'og_image_path'        => 'assets/images/hero/elara-night-hero.jpg',
    'backend_ready'        => true,
    'form_endpoint'        => 'handlers/enquiry.php',
];

/**
 * 2. CONFIGURABLE CONTACT & EMAIL NOTIFICATION SETTINGS
 */
$contact_config = [
    'phone_display'        => '+91 92356 21921',
    'phone_tel'            => 'tel:+919235621921',
    'whatsapp_display'     => '+91 92356 21921',
    'whatsapp_url'         => 'https://wa.me/919235621921',
    'whatsapp_prefill'     => 'Hello, I would like to enquire about Emaar Elara at CP, Sector 7, Gomti Nagar Extension, Lucknow.',
    'email_display'        => 'greennestlko@gmail.com',
    'email_mailto'         => 'mailto:greennestlko@gmail.com',
    'business_email'       => 'greennestlko@gmail.com',
    'mail_from_email'      => '', // CONFIGURE BEFORE LAUNCH: e.g. 'noreply@yourdomain.com' (must match hosting domain on Hostinger)
    'mail_from_name'       => 'Emaar Elara Advisory Desk - GreenNest Realtors',
    'email_subject'        => 'New Emaar Elara Enquiry',
    'office_hours'         => 'Monday – Sunday, 10:00 AM – 7:00 PM IST',
];

/**
 * Optional SMTP Configuration (Native PHP Sockets - Zero Composer packages)
 * Set 'enabled' => true and provide Hostinger SMTP credentials if native mail() is disabled.
 */
$smtp_config = [
    'enabled'    => false,
    'host'       => '', // e.g. 'smtp.hostinger.com'
    'port'       => 465,
    'encryption' => 'ssl',
    'username'   => '',
    'password'   => '',
];

/**
 * 2B. GOOGLE SHEETS APPS SCRIPT WEBHOOK INTEGRATION
 */
$google_sheets_config = [
    'enabled'     => true,
    'webhook_url' => 'https://script.google.com/macros/s/AKfycbxvbOQ_0Tlfqvc4CTwTik2LSvWtT1fzUqTvgYM_15QHXhWnZcqY844Xtla9W-4c4utF1w/exec',
    'secret'      => '',
    'sheet_name'  => 'Leads',
    'timeout'     => 6,
];

/**
 * 2C. WEB3FORMS EMAIL DELIVERY INTEGRATION
 */
$web3forms_config = [
    'enabled'     => true,
    'server_sync' => false,
    'endpoint'    => 'https://api.web3forms.com/submit',
    'access_key'  => '7f5dff33-b1e4-4b77-a699-e70ddd0cb374',
    'subject'     => 'New Emaar Elara Enquiry',
    'from_name'   => 'Emaar Elara - GreenNest Realtors',
    'timeout'     => 6,
];

/**
 * 3. GOOGLE ADS, GA4 & GTM TRACKING IDENTIFIERS (Keep configurable)
 */
$tracking_config = [
    'gtm_container_id'            => '',
    'ga4_measurement_id'          => '',
    'google_ads_conversion_id'    => '',
    'google_ads_conversion_label' => '',
];

/**
 * 4. LEAD STORAGE & SECURITY SETTINGS
 */
$storage_config = [
    'leads_dir'            => dirname(__DIR__) . '/storage/leads',
    'leads_csv_file'       => dirname(__DIR__) . '/storage/leads/enquiries.csv',
    'ratelimit_dir'        => dirname(__DIR__) . '/storage/ratelimit',
    'logs_dir'             => dirname(__DIR__) . '/storage/logs',
    'rate_limit_max'       => 5,
    'rate_limit_window'    => 600,
    'duplicate_window'     => 900,
    'db_enabled'           => false,
    'db_host'              => 'localhost',
    'db_name'              => '',
    'db_user'              => '',
    'db_pass'              => '',
];

/**
 * 5. DEVELOPER VS MARKETING PARTNER ENTITY DISTINCTION
 */
$entities_config = [
    'developer' => [
        'name'              => 'Emaar India Limited',
        'short_name'        => 'Emaar India',
        'role_label'        => 'Promoter & Developer',
        'description'       => 'Emaar is a leading real estate developer known for creating premium homes and modern communities. Founded in Dubai, Emaar has developed landmark residential, commercial, and hospitality projects across several countries with a focus on quality, modern design, and thoughtful planning.',
        'verification_note' => 'UP-RERA Registration No.: UPRERAPRJ223128/10/2026 · Launch Date: 1 November 2026 · RERA-Declared Completion Date: 5 September 2031.',
    ],
    'marketing_partner' => [
        'name'             => 'GreenNest Realtors',
        'tagline'          => 'Selective Homes. Exclusive Living.',
        'managed_by'       => 'Realty Experts',
        'website_url'      => 'https://greennestrealtors.com/',
        'website_label'    => 'greennestrealtors.com',
        'email'            => 'greennestlko@gmail.com',
        'rera_agent_id'    => 'UPRERAAGT000016/07/2025',
        'office_address'   => 'FF 27 River View Arcade, Gomtinagar Extension, Lucknow (UP) 226010',
        'role_label'       => 'Authorized Marketing & Enquiry Partner',
        'disclosure'       => 'Emaar Elara is developed by Emaar India Limited. This landing page is marketed and managed by GreenNest Realtors (Selective Homes. Exclusive Living.), an authorized channel and enquiry partner.',
    ],
];

/**
 * 6. PROJECT HIGHLIGHTS STRIP
 */
$project_specs = [
    'configuration' => [
        'value'    => '3 BHK',
        'label'    => '2T & 3T + Utility',
        'verified' => true,
    ],
    'starting_price' => [
        'value'    => '₹ 2.15 Cr*',
        'label'    => 'Starting Offer Price',
        'verified' => true,
    ],
    'land_area' => [
        'value'    => '1.86 Acres',
        'label'    => 'Total Project Spread',
        'verified' => true,
    ],
    'tower_structure' => [
        'value'    => 'G+34 / G+35',
        'label'    => 'Standalone Tower',
        'verified' => true,
    ],
    'open_layout' => [
        'value'    => '3-Side Open',
        'label'    => 'Gomti Oriented',
        'verified' => true,
    ],
    'completion_date' => [
        'value'    => '5 Sep 2031',
        'label'    => 'RERA Completion',
        'verified' => true,
    ],
];

/**
 * 7. CONFIGURATIONS & PRICE PLAN
 */
$configurations = [
    [
        'id'            => '3bhk-2t',
        'title'         => '3 BHK + 2T (Corner Unit)',
        'short_title'   => '3 BHK + 2T',
        'type_code'     => 'Type A · Corner Unit',
        'carpet_area'   => '1,051.43 Sq.Ft. (97.68 Sq.M)',
        'balcony_area'  => '267.49 Sq.Ft. (24.85 Sq.M)',
        'floors'        => 'Floors 01 – 30',
        'price_label'   => 'Starting ₹ 2.15 Cr* / On Request',
        'floor_plan'    => 'assets/images/floor-plans/elara-floor-plan-3bhk-2t.webp',
        'highlights'    => [
            'Corner unit with 3-side ventilation and expansive 5\'11" wide balconies',
            'Spacious living/dining room (11\'2" × 23\'2") and 3 well-proportioned bedrooms',
            'Dedicated kitchen (10\'4" × 12\'5") with 4\'5" wide utility balcony',
        ],
    ],
    [
        'id'            => '3bhk-3tu',
        'title'         => '3 BHK + 3T + U (Middle Unit)',
        'short_title'   => '3 BHK + 3T + U',
        'type_code'     => 'Type A · Middle Unit (Large)',
        'carpet_area'   => '1,301.48 Sq.Ft. (120.91 Sq.M)',
        'balcony_area'  => '349.40 Sq.Ft. (32.46 Sq.M)',
        'floors'        => 'Floors 01 – 34',
        'price_label'   => 'On Request',
        'floor_plan'    => 'assets/images/floor-plans/elara-floor-plan-3bhk-3tu.webp',
        'highlights'    => [
            'Wrap-around 6\'7" & 4\'11" wide balconies with private entrance foyer',
            'Generous living/dining room (15\'5" × 18\'0") plus powder room',
            'Dedicated utility room & WC (5\'7" × 6\'5") with separate utility balcony',
        ],
    ],
];

$floor_plans = [
    [
        'id'       => 'master-plan',
        'title'    => 'Master Site Plan',
        'subtitle' => '1.86 Acres · G+31 / G+34 / Roof G+35 · 45M Wide Access Road · 6M Driveway',
        'badge'    => 'Master Plan',
        'src'      => 'assets/images/floor-plans/elara-master-plan.webp',
        'config'   => '3 BHK Luxury Residence',
        'cta'      => 'Request Brochure & Master Plan',
    ],
    [
        'id'       => '3bhk-2t-plan',
        'title'    => '3 BHK (Small) + 2T - Type A Corner Unit',
        'subtitle' => 'Carpet Area: 1,051.43 Sq.Ft. (97.68 Sq.M) · Balcony: 267.49 Sq.Ft. · Floors 01–30',
        'badge'    => '3 BHK + 2T',
        'src'      => 'assets/images/floor-plans/elara-floor-plan-3bhk-2t.webp',
        'config'   => '3 BHK + 2T (Corner Unit)',
        'cta'      => 'Request 3 BHK + 2T Price Breakup',
    ],
    [
        'id'       => '3bhk-3tu-plan',
        'title'    => '3 BHK (Large) + 3T + U - Type A Middle Unit',
        'subtitle' => 'Carpet Area: 1,301.48 Sq.Ft. (120.91 Sq.M) · Balcony: 349.40 Sq.Ft. · Floors 01–34',
        'badge'    => '3 BHK + 3T + U',
        'src'      => 'assets/images/floor-plans/elara-floor-plan-3bhk-3tu.webp',
        'config'   => '3 BHK + 3T + U (Middle Unit)',
        'cta'      => 'Request 3 BHK + 3T + U Price Breakup',
    ],
];

$allowed_configurations = [
    '3 BHK + 2T (Corner Unit)',
    '3 BHK + 3T + U (Middle Unit)',
    '3 BHK Luxury Residence',
];

$allowed_enquiry_types = [
    'Request Project Details',
    'Request Brochure',
    'Request Latest Price',
    'Request Floor Plans',
    'Schedule Site Visit',
    'Request Callback',
];

$allowed_timelines = [
    'Immediately',
    'Within 3 Months',
    'Within 6 Months',
    'Within 12 Months',
    'Exploring Options',
];

$pricing_disclaimer = 'Starting price ₹ 2.15 Cr* is indicative and subject to unit floor, facing, and availability. Complete costing sheet, payment schedule, and floor plans are shared directly upon enquiry through GreenNest Realtors.';

/**
 * 8. ARCHITECTURE & RESIDENCE FEATURES
 */
$project_features = [
    [
        'number' => '01',
        'title'  => 'Standalone Tower on 1.86 Acres',
        'detail' => 'Designed as an exclusive G+34 / G+35 standalone residential tower along a 45m wide sector road with a 6m perimeter driveway.',
    ],
    [
        'number' => '02',
        'title'  => 'Two Spacious 3 BHK Configurations',
        'detail' => 'Choose between 3 BHK + 2T Corner Units (1,051.43 Sq.Ft. carpet) and 3 BHK + 3T + Utility Large Units (1,301.48 Sq.Ft. carpet).',
    ],
    [
        'number' => '03',
        'title'  => 'Three-Side-Open Living Spaces',
        'detail' => 'Each 3 BHK residence is planned for three-side openness, welcoming abundant natural daylight and cross-ventilation.',
    ],
    [
        'number' => '04',
        'title'  => 'Expansive Gomti-Oriented Balconies',
        'detail' => 'Generous deck balconies ranging from 267.49 Sq.Ft. to 349.40 Sq.Ft. open out towards serene Gomti River and green views.',
    ],
    [
        'number' => '05',
        'title'  => 'Prime Gomti Nagar Extension Address',
        'detail' => 'Minutes from UP Police HQ (1 min), Amar Shaheed Path (2 mins), Ekana Cricket Stadium (2 mins), and Phoenix Palassio (5 mins).',
    ],
    [
        'number' => '06',
        'title'  => 'UP-RERA Registered & Protected Escrow',
        'detail' => 'Registered under UPRERAPRJ223128/10/2026 (Launch: 1 Nov 2026, Completion: 5 Sep 2031) with Standard Chartered Bank collection account.',
    ],
];

/**
 * 9. LIFESTYLE & RESIDENT AMENITIES
 */
$amenities = [
    ['id' => 1,  'name' => 'Infinity Swimming Pool',  'category' => 'wellness'],
    ['id' => 2,  'name' => 'Gym & Fitness Spaces',    'category' => 'wellness'],
    ['id' => 3,  'name' => 'Yoga Center',             'category' => 'wellness'],
    ['id' => 4,  'name' => 'Jogging Tracks',          'category' => 'wellness'],
    ['id' => 5,  'name' => 'Restaurants & Café',      'category' => 'social'],
    ['id' => 6,  'name' => 'Multipurpose Hall',       'category' => 'social'],
    ['id' => 7,  'name' => 'Library Lounge',          'category' => 'social'],
    ['id' => 8,  'name' => 'Senior Citizen Area',     'category' => 'leisure'],
    ['id' => 9,  'name' => 'Shaded Leisure Areas',    'category' => 'leisure'],
    ['id' => 10, 'name' => 'Kids Play Area',          'category' => 'recreation'],
    ['id' => 11, 'name' => 'Games Room',              'category' => 'recreation'],
    ['id' => 12, 'name' => '24×7 CCTV Surveillance',  'category' => 'leisure'],
];

/**
 * 10. PROJECT GALLERY ITEMS (Official Emaar Elara Visuals)
 */
$gallery_items = [
    [
        'title'    => 'Emaar Elara Night Skyline Elevation',
        'caption'  => 'Illuminated G+34/35 residential tower overlooking green Sector 7 boulevards at twilight.',
        'category' => 'Exterior',
        'src'      => 'assets/images/hero/elara-night-hero.jpg',
    ],
    [
        'title'    => 'Infinity Swimming Pool & River Deck',
        'caption'  => 'Resort-style edge infinity pool and cabanas overlooking lush riverside greenery.',
        'category' => 'Amenities',
        'src'      => 'assets/images/gallery/elara-infinity-pool.jpg',
    ],
    [
        'title'    => 'Aerial Podium & Pool Courtyard',
        'caption'  => 'Elevated recreational podium with pool deck, landscaped green terrace, and driveway.',
        'category' => 'Exterior',
        'src'      => 'assets/images/gallery/elara-podium-pool.jpg',
    ],
    [
        'title'    => 'Emaar Elara Riverside Tower',
        'caption'  => 'Standalone luxury residential elevation overlooking the Gomti at Sector 7, Gomti Nagar Extension.',
        'category' => 'Exterior',
        'src'      => 'assets/images/hero/elara-overview.webp',
    ],
    [
        'title'    => 'Expansive Deck Balcony',
        'caption'  => 'Private oversized balcony overlooking lush urban greens and open skyline views.',
        'category' => 'Balconies',
        'src'      => 'assets/images/gallery/elara-gallery-01.webp',
    ],
    [
        'title'    => 'Luxury Master Bedroom Suite',
        'caption'  => 'Warm architectural finishes, full-height glazing, and spacious master suite proportions.',
        'category' => 'Interiors',
        'src'      => 'assets/images/gallery/elara-gallery-02.webp',
    ],
    [
        'title'    => 'Grand Living & Dining Lounge',
        'caption'  => 'Three-side-open living and dining pavilion designed for effortless family entertaining.',
        'category' => 'Residences',
        'src'      => 'assets/images/gallery/elara-gallery-03.webp',
    ],
    [
        'title'    => 'Contemporary Modular Kitchen',
        'caption'  => 'Ergonomic L-shaped & island kitchen layout with adjacent utility balcony access.',
        'category' => 'Interiors',
        'src'      => 'assets/images/gallery/elara-gallery-04.webp',
    ],
    [
        'title'    => 'Master Site Plan & Pool Court',
        'caption'  => '1.86-acre site planning featuring 6m wide driveways, landscaped greens, and swimming pool deck.',
        'category' => 'Master Plan',
        'src'      => 'assets/images/floor-plans/elara-master-plan.webp',
    ],
];

/**
 * 11. HERO, OVERVIEW, FLOOR PLAN & DEVELOPER ASSETS
 */
$project_assets = [
    'logo'               => 'assets/images/brand/emaar-india-logo.webp',
    'favicon'            => 'favicon.png',
    'hero_slides'        => [
        [
            'src'        => 'assets/images/hero/elara-night-hero.jpg',
            'alt'        => 'Emaar Elara Lucknow - Evening Architectural Skyline Elevation',
            'form_align' => 'right',
        ],
        [
            'src'        => 'assets/images/hero/elara-overview.webp',
            'alt'        => 'Emaar Elara Lucknow - Luxury 3 BHK Tower Overlooking the Gomti',
            'form_align' => 'left',
        ],
        [
            'src'        => 'assets/images/hero/elara-hero-slide-3.webp',
            'alt'        => 'Emaar Elara Lucknow - Daytime Architectural Tower & Green Avenue View',
            'form_align' => 'right',
        ],
    ],
    'hero_bg'            => 'assets/images/hero/elara-overview.webp',
    'hero_alt'           => 'Emaar Elara, Gomti Nagar Extension, Lucknow exterior view',
    'overview_img'       => 'assets/images/hero/elara-elevation-night.jpg',
    'overview_alt'       => 'Emaar Elara 3 BHK moonlit luxury tower elevation at Gomti Nagar Extension, Lucknow',
    'cta_advisory'       => 'assets/images/hero/elara-walkthrough.webp',
    'walkthrough_img'    => 'assets/images/hero/elara-walkthrough.webp',
    'virtual_tour_img'   => 'assets/images/gallery/elara-infinity-pool.jpg',
    'costing_img'        => 'assets/images/hero/elara-costing.jpeg',
    'rera_qr'            => 'assets/images/hero/elara-rera-qr.png',
    'floor_plans_banner' => 'assets/images/floor-plans/elara-master-plan.webp',
    'arrow_left'         => 'assets/images/icons/left-arrow.svg',
    'arrow_right'        => 'assets/images/icons/right-arrow.svg',
    'icon_callback'      => 'assets/images/icons/call-back.png',
    'icon_visit'         => 'assets/images/icons/sitevisit.png',
    'icon_price'         => 'assets/images/icons/price.png',
    'developer_img'      => 'assets/images/hero/elara-developer-elevation.png',
    'developer_alt'      => 'Emaar India Limited - Emaar Elara Night Skyline Elevation',
];

/**
 * 12. LOCATION & CONNECTIVITY HIGHLIGHTS
 */
$location_advantages = [
    [
        'title'  => 'UP Police Headquarters',
        'time'   => '1 Min',
        'detail' => 'Immediate proximity to Lucknow’s premier administrative landmark.',
    ],
    [
        'title'  => 'Amar Shaheed Path',
        'time'   => '2 Mins',
        'detail' => 'Seamless expressway access across Gomti Nagar, Hazratganj & Lucknow Airport.',
    ],
    [
        'title'  => 'Ekana Cricket Stadium',
        'time'   => '2 Mins',
        'detail' => 'Adjacent to Lucknow’s international sports & entertainment district.',
    ],
    [
        'title'  => 'Mother And Child Hospital',
        'time'   => '4 Mins',
        'detail' => 'Leading healthcare and multi-specialty medical facilities nearby.',
    ],
    [
        'title'  => 'Phoenix Palassio Mall',
        'time'   => '5 Mins',
        'detail' => 'Premier retail, fine dining, and multiplex destination in Gomti Nagar Extension.',
    ],
    [
        'title'  => 'Gomti Nagar Railway Station',
        'time'   => '5 Mins',
        'detail' => 'Direct regional rail connectivity plus buses, autos, and cabs.',
    ],
    [
        'title'  => 'Sultanpur–Lucknow Highway',
        'time'   => '5 Mins',
        'detail' => 'Fast intercity highway connectivity towards Purvanchal & Sultanpur.',
    ],
    [
        'title'  => 'Badminton Academy',
        'time'   => '10 Mins',
        'detail' => 'Close to premier sports training centers, schools, and civic hubs.',
    ],
];

/**
 * 12B. OFFICIAL RERA COLLECTION BANK ACCOUNT DETAILS
 */
$collection_account = [
    'company'      => 'Emaar India Limited',
    'account_name' => 'EMAAR INDIA LIMITED- COLLECTION ACCOUNT FOR ELARA',
    'bank_name'    => 'Standard Chartered Bank',
    'ifsc_code'    => 'SCBL0036036',
    'account_no'   => '62405082371',
];

/**
 * 13. FAQ ITEMS
 */
$faq_items = [
    [
        'q' => 'Where is Emaar Elara located in Lucknow?',
        'a' => 'Emaar Elara is located at CP, Sector 7, Gomti Nagar Extension, Lucknow, Uttar Pradesh. It enjoys rapid connectivity to UP Police Headquarters (1 min), Amar Shaheed Path (2 mins), Ekana Cricket Stadium (2 mins), Phoenix Palassio (5 mins), and Gomti Nagar Railway Station (5 mins).',
    ],
    [
        'q' => 'What apartment configurations and sizes are available at Emaar Elara?',
        'a' => 'Spread across 1.86 acres, Emaar Elara offers two spacious 3 BHK configurations inside a standalone tower: 3 BHK + 2T Corner Units (1,051.43 Sq.Ft. carpet area + 267.49 Sq.Ft. balcony area, Floors 01–30) and 3 BHK + 3T + Utility Large Middle Units (1,301.48 Sq.Ft. carpet area + 349.40 Sq.Ft. balcony area, Floors 01–34).',
    ],
    [
        'q' => 'What is the starting price of Emaar Elara 3 BHK apartments?',
        'a' => 'Emaar Elara 3 BHK luxury residences start from ₹ 2.15 Cr* onwards. Complete unit-wise price breakup, floor rise charges, and payment schedules are available upon request through GreenNest Realtors.',
    ],
    [
        'q' => 'Who is the developer and who is the authorized marketing partner?',
        'a' => 'Emaar Elara is developed by Emaar India Limited (founded in Dubai with landmark residential, commercial, and hospitality communities globally). GreenNest Realtors (Selective Homes. Exclusive Living.) is the authorized marketing and enquiry partner.',
    ],
    [
        'q' => 'What is the UP-RERA registration number and completion timeline?',
        'a' => 'Emaar Elara is registered under UP-RERA No. UPRERAPRJ223128/10/2026 with launch date 1 November 2026 and RERA-declared completion date 5 September 2031. Details can be verified on ' . $site_config['up_rera_url'] . '.',
    ],
    [
        'q' => 'What lifestyle amenities are offered at Emaar Elara?',
        'a' => 'Residents enjoy curated amenities including an Infinity Swimming Pool, Gym & Fitness Spaces, Yoga Center, Jogging Tracks, Restaurants & Café, Multipurpose Hall, Library Lounge, Senior Citizen Area, Shaded Leisure Areas, Kids Play Area, Games Room, and 24×7 CCTV Surveillance.',
    ],
    [
        'q' => 'How can I request the brochure, floor plans, or schedule a site visit?',
        'a' => 'Submit any enquiry form on this page or call/WhatsApp GreenNest Realtors at ' . $contact_config['phone_display'] . ' (email: ' . $contact_config['email_display'] . ') to receive the official brochure, complete costing sheet, or book an assisted site visit.',
    ],
];

require_once __DIR__ . '/functions.php';
