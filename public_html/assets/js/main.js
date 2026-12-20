/**
 * Emaar Elara - Core UI Interactions (Vanilla ES6+)
 * Handles sticky header shadow, mobile menu drawer, hero image slider,
 * Overview Read More toggle, amenity category filters, gallery carousel & lightbox,
 * FAQ accordion, and 3 accessible enquiry/brochure/site-visit modals.
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        initStickyHeader();
        initMobileMenu();
        initHeroCarousel();
        initReadMoreToggle();
        initAmenityFilters();
        initGalleryCarousel();
        initGalleryLightbox();
        initFaqAccordion();
        initModals();
        initEnquiryPrefill();
        initThankYouConcierge();
    });

    function initStickyHeader() {
        var header = document.getElementById('myHeader');
        if (!header) {
            return;
        }
        function onScroll() {
            if (window.scrollY > 36) {
                header.classList.add('is-sticky');
            } else {
                header.classList.remove('is-sticky');
            }
        }
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }

    function initMobileMenu() {
        var toggle = document.getElementById('mobile-menu-toggle');
        var drawer = document.getElementById('navbarSupportedContent');
        if (!toggle || !drawer) {
            return;
        }

        function setOpen(open) {
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            drawer.classList.toggle('is-open', open);
        }

        toggle.addEventListener('click', function () {
            var isOpen = toggle.getAttribute('aria-expanded') === 'true';
            setOpen(!isOpen);
        });

        drawer.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.innerWidth <= 991) {
                    setOpen(false);
                }
            });
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth > 991) {
                setOpen(false);
            }
        });
    }

    function initHeroCarousel() {
        var slides = Array.prototype.slice.call(document.querySelectorAll('.hero-slide'));
        var dots = Array.prototype.slice.call(document.querySelectorAll('.hero-dot'));
        var prevBtn = document.getElementById('hero-prev');
        var nextBtn = document.getElementById('hero-next');
        if (!slides.length) {
            return;
        }

        var current = 0;
        var prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var timer = null;

        function isMobileSliderActive() {
            return window.innerWidth <= 991;
        }

        function goTo(index) {
            current = (index + slides.length) % slides.length;
            slides.forEach(function (slide, idx) {
                slide.classList.toggle('is-active', idx === current);
            });
            dots.forEach(function (dot, idx) {
                dot.classList.toggle('is-active', idx === current);
                dot.setAttribute('aria-current', idx === current ? 'true' : 'false');
            });
        }

        if (prevBtn) {
            prevBtn.addEventListener('click', function () {
                goTo(current - 1);
            });
        }
        if (nextBtn) {
            nextBtn.addEventListener('click', function () {
                goTo(current + 1);
            });
        }
        dots.forEach(function (dot, idx) {
            dot.addEventListener('click', function () {
                goTo(idx);
            });
        });

        if (!prefersReducedMotion && slides.length > 1) {
            timer = setInterval(function () {
                if (isMobileSliderActive()) {
                    goTo(current + 1);
                }
            }, 6000);
            var heroEl = document.querySelector('.hero');
            if (heroEl) {
                heroEl.addEventListener('mouseenter', function () {
                    if (timer) clearInterval(timer);
                });
                heroEl.addEventListener('mouseleave', function () {
                    if (timer) clearInterval(timer);
                    timer = setInterval(function () {
                        if (isMobileSliderActive()) {
                            goTo(current + 1);
                        }
                    }, 6000);
                });
            }
        }
    }

    function initReadMoreToggle() {
        var btn = document.getElementById('read-more-toggle');
        var extra = document.getElementById('overview-extra-copy');
        if (!btn || !extra) {
            return;
        }
        btn.addEventListener('click', function () {
            var expanded = btn.getAttribute('aria-expanded') === 'true';
            btn.setAttribute('aria-expanded', expanded ? 'false' : 'true');
            extra.hidden = expanded;
            btn.textContent = expanded ? 'Read More' : 'Read Less';
        });
    }

    function initAmenityFilters() {
        var buttons = document.querySelectorAll('.filter-btn');
        var cards = document.querySelectorAll('#amenities-grid .our_aminities_box');
        if (!buttons.length || !cards.length) {
            return;
        }

        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var filter = btn.getAttribute('data-filter') || 'all';
                var allowed = filter.split(',').map(function (item) {
                    return item.trim();
                });

                buttons.forEach(function (b) {
                    b.classList.remove('is-active');
                    b.setAttribute('aria-selected', 'false');
                });
                btn.classList.add('is-active');
                btn.setAttribute('aria-selected', 'true');

                cards.forEach(function (card) {
                    var category = card.getAttribute('data-category');
                    if (filter === 'all' || allowed.indexOf(category) !== -1) {
                        card.classList.remove('is-hidden');
                    } else {
                        card.classList.add('is-hidden');
                    }
                });
            });
        });
    }

    function initGalleryCarousel() {
        var cards = Array.prototype.slice.call(document.querySelectorAll('#gallery-track .gallery-card'));
        var prevBtn = document.getElementById('gallery-prev');
        var nextBtn = document.getElementById('gallery-next');
        if (!cards.length || !prevBtn || !nextBtn) {
            return;
        }

        var offset = 0;

        function perView() {
            if (window.innerWidth <= 991) return 1;
            return 3;
        }

        function render() {
            var count = perView();
            if (offset > Math.max(0, cards.length - count)) {
                offset = 0;
            }
            cards.forEach(function (card, idx) {
                var visible = idx >= offset && idx < offset + count;
                card.classList.toggle('is-carousel-hidden', !visible);
            });
        }

        prevBtn.addEventListener('click', function () {
            var count = perView();
            offset = offset - 1 < 0 ? Math.max(0, cards.length - count) : offset - 1;
            render();
        });

        nextBtn.addEventListener('click', function () {
            var count = perView();
            offset = offset + count >= cards.length ? 0 : offset + 1;
            render();
        });

        window.addEventListener('resize', render);
        render();
    }

    function initGalleryLightbox() {
        var modal = document.getElementById('gallery-lightbox');
        var triggers = Array.prototype.slice.call(document.querySelectorAll('.gallery-trigger'));
        if (!modal || !triggers.length) {
            return;
        }

        var imgEl = document.getElementById('lightbox-img');
        var titleEl = document.getElementById('lightbox-title');
        var descEl = document.getElementById('lightbox-desc');
        var counterEl = document.getElementById('lightbox-counter');
        var prevBtn = document.getElementById('lightbox-prev');
        var nextBtn = document.getElementById('lightbox-next');
        var closeBtn = document.getElementById('lightbox-close');
        var backdrop = modal.querySelector('[data-lightbox-close]');

        var currentIndex = 0;
        var lastTrigger = null;

        function renderSlide(index) {
            currentIndex = (index + triggers.length) % triggers.length;
            var trigger = triggers[currentIndex];
            imgEl.src = trigger.getAttribute('data-gallery-src') || '';
            imgEl.alt = trigger.getAttribute('data-gallery-title') || '';
            titleEl.textContent = trigger.getAttribute('data-gallery-title') || '';
            descEl.textContent = trigger.getAttribute('data-gallery-caption') || '';
            counterEl.textContent =
                String(currentIndex + 1).padStart(2, '0') + ' / ' + String(triggers.length).padStart(2, '0');
        }

        function openLightbox(index, triggerEl) {
            lastTrigger = triggerEl || null;
            renderSlide(index);
            modal.hidden = false;
            document.body.classList.add('lightbox-open');
            closeBtn.focus();
        }

        function closeLightbox() {
            modal.hidden = true;
            document.body.classList.remove('lightbox-open');
            if (lastTrigger) {
                lastTrigger.focus();
            }
        }

        triggers.forEach(function (trigger, idx) {
            trigger.addEventListener('click', function () {
                openLightbox(idx, trigger);
            });
        });

        var planTriggers = Array.prototype.slice.call(document.querySelectorAll('.js-plan-zoom'));
        planTriggers.forEach(function (planBtn) {
            planBtn.addEventListener('click', function () {
                lastTrigger = planBtn;
                imgEl.src = planBtn.getAttribute('data-gallery-src') || '';
                imgEl.alt = planBtn.getAttribute('data-gallery-title') || '';
                titleEl.textContent = planBtn.getAttribute('data-gallery-title') || '';
                descEl.textContent = planBtn.getAttribute('data-gallery-caption') || '';
                counterEl.textContent = planBtn.getAttribute('data-gallery-badge') || 'Floor Plan';
                modal.hidden = false;
                document.body.classList.add('lightbox-open');
                closeBtn.focus();
            });
        });

        prevBtn.addEventListener('click', function () { renderSlide(currentIndex - 1); });
        nextBtn.addEventListener('click', function () { renderSlide(currentIndex + 1); });
        closeBtn.addEventListener('click', closeLightbox);
        if (backdrop) {
            backdrop.addEventListener('click', closeLightbox);
        }

        document.addEventListener('keydown', function (e) {
            if (modal.hidden) return;
            if (e.key === 'Escape') closeLightbox();
            else if (e.key === 'ArrowLeft') renderSlide(currentIndex - 1);
            else if (e.key === 'ArrowRight') renderSlide(currentIndex + 1);
        });
    }

    function initFaqAccordion() {
        var triggers = document.querySelectorAll('.accordion-trigger');
        if (!triggers.length) {
            return;
        }

        triggers.forEach(function (trigger) {
            trigger.addEventListener('click', function () {
                var isExpanded = trigger.getAttribute('aria-expanded') === 'true';
                var panelId = trigger.getAttribute('aria-controls');
                var panel = panelId ? document.getElementById(panelId) : null;

                triggers.forEach(function (other) {
                    if (other !== trigger) {
                        other.setAttribute('aria-expanded', 'false');
                        var otherId = other.getAttribute('aria-controls');
                        var otherPanel = otherId ? document.getElementById(otherId) : null;
                        if (otherPanel) otherPanel.hidden = true;
                    }
                });

                trigger.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
                if (panel) {
                    panel.hidden = isExpanded;
                }
            });
        });
    }

    function initModals() {
        var openTriggers = document.querySelectorAll('.js-open-modal');
        var modals = document.querySelectorAll('.modal-backdrop-wrap');
        if (!modals.length) {
            return;
        }

        var lastFocused = null;

        function closeAllModals() {
            modals.forEach(function (m) {
                m.hidden = true;
            });
            document.body.classList.remove('modal-open');
            if (lastFocused && typeof lastFocused.focus === 'function') {
                lastFocused.focus();
            }
        }

        function openModalById(modalId, triggerEl) {
            var modal = document.getElementById(modalId);
            if (!modal) {
                return;
            }
            lastFocused = triggerEl || document.activeElement;
            modals.forEach(function (m) {
                m.hidden = m !== modal;
            });
            document.body.classList.add('modal-open');

            var cfg = triggerEl ? triggerEl.getAttribute('data-config') : null;
            var enquiryType = triggerEl ? triggerEl.getAttribute('data-enquiry-type') : null;
            var ctaSource = triggerEl ? triggerEl.getAttribute('data-cta-source') : 'modal_trigger';

            if (cfg) {
                var cfgSelect = modal.querySelector('[name="configuration"]');
                if (cfgSelect) cfgSelect.value = cfg;
            }
            if (enquiryType) {
                var typeSelect = modal.querySelector('[name="enquiry_type"]');
                if (typeSelect) typeSelect.value = enquiryType;
            }

            if (window.EmaarElaraTracking) {
                window.EmaarElaraTracking.trackEvent('cta_click', {
                    cta_source: ctaSource,
                    configuration: cfg || '',
                    enquiry_type: enquiryType || ''
                });
            }

            var firstInput = modal.querySelector('input[type="text"], input[type="tel"], .modal-close-btn');
            if (firstInput) {
                setTimeout(function () {
                    firstInput.focus();
                }, 40);
            }
        }

        openTriggers.forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                var targetId = btn.getAttribute('data-modal-target');
                if (targetId && document.getElementById(targetId)) {
                    e.preventDefault();
                    openModalById(targetId, btn);
                }
            });
            if (btn.tagName !== 'BUTTON' && btn.tagName !== 'A') {
                btn.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        var targetId = btn.getAttribute('data-modal-target');
                        if (targetId && document.getElementById(targetId)) {
                            e.preventDefault();
                            openModalById(targetId, btn);
                        }
                    }
                });
            }
        });

        modals.forEach(function (modal) {
            var closeBtn = modal.querySelector('.modal-close-btn');
            if (closeBtn) {
                closeBtn.addEventListener('click', closeAllModals);
            }
            modal.addEventListener('click', function (e) {
                if (e.target === modal) {
                    closeAllModals();
                }
            });
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                var anyOpen = Array.prototype.some.call(modals, function (m) {
                    return !m.hidden;
                });
                if (anyOpen) {
                    closeAllModals();
                }
            }
        });
    }

    function initEnquiryPrefill() {
        var triggers = document.querySelectorAll('.js-prefill-enquiry');
        var mainForm = document.getElementById('main-enquiry-form');
        if (!triggers.length || !mainForm) {
            return;
        }

        var configSelect = document.getElementById('main-config');
        var typeSelect = document.getElementById('main-type');
        var nameInput = document.getElementById('main-name');

        triggers.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var cfg = btn.getAttribute('data-config');
                var enquiryType = btn.getAttribute('data-enquiry-type');

                if (cfg && configSelect) configSelect.value = cfg;
                if (enquiryType && typeSelect) typeSelect.value = enquiryType;

                if (window.EmaarElaraTracking) {
                    window.EmaarElaraTracking.trackEvent('cta_click', {
                        cta_source: btn.getAttribute('data-cta-source') || 'page_cta',
                        configuration: cfg || '',
                        enquiry_type: enquiryType || ''
                    });
                }

                setTimeout(function () {
                    if (nameInput) nameInput.focus({ preventScroll: true });
                }, 400);
            });
        });
    }

    function initThankYouConcierge() {
        var workspace = document.getElementById('ty-workspace');
        if (!workspace) {
            return;
        }

        var hasServerLead = workspace.getAttribute('data-has-server-lead') === 'true';
        var isSubmittedFallback = workspace.getAttribute('data-submitted-fallback') === 'true';
        var storedLead = null;

        try {
            var rawStored = window.sessionStorage.getItem('elara_last_enquiry');
            if (rawStored) {
                storedLead = JSON.parse(rawStored);
            }
        } catch (e) {
            storedLead = null;
        }

        if (!hasServerLead && isSubmittedFallback && storedLead && typeof storedLead === 'object') {
            var firstName = String(storedLead.first_name || '').trim();
            var heroTitle = document.getElementById('ty-hero-title');
            if (heroTitle && firstName) {
                heroTitle.textContent = 'Thank You, ' + firstName;
            }

            if (window.EmaarElaraTracking && !storedLead.conversion_fired) {
                var meta = {
                    lead_id: String(storedLead.lead_id || ''),
                    configuration: String(storedLead.configuration || ''),
                    enquiry_type: String(storedLead.enquiry_type || '')
                };
                window.EmaarElaraTracking.trackConversion('lead_form_submit', meta);
                if (meta.enquiry_type === 'Request Brochure') {
                    window.EmaarElaraTracking.trackEvent('brochure_request', meta);
                } else if (meta.enquiry_type === 'Request Floor Plans') {
                    window.EmaarElaraTracking.trackEvent('floor_plan_request', meta);
                } else if (meta.enquiry_type === 'Schedule Site Visit') {
                    window.EmaarElaraTracking.trackEvent('site_visit_request', meta);
                }
                try {
                    storedLead.conversion_fired = true;
                    window.sessionStorage.setItem('elara_last_enquiry', JSON.stringify(storedLead));
                } catch (e) {
                    // Ignore storage error
                }
            }
        }
    }
})();
