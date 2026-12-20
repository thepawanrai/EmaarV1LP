/**
 * Emaar Elara - Enquiry Form Validation & PHP Backend Integration
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        var forms = document.querySelectorAll('.js-enquiry-form');
        if (!forms.length) {
            return;
        }

        forms.forEach(function (form) {
            bindLiveValidation(form);

            form.addEventListener('submit', function (event) {
                event.preventDefault();
                handleFormSubmit(form);
            });
        });
    });

    function bindLiveValidation(form) {
        var inputs = form.querySelectorAll('input, select, textarea');
        inputs.forEach(function (el) {
            var evt = el.type === 'checkbox' || el.tagName === 'SELECT' ? 'change' : 'input';
            el.addEventListener(evt, function () {
                clearFieldError(el);
            });
        });
    }

    function clearFieldError(input) {
        input.removeAttribute('aria-invalid');
        var wrapper = input.closest('.form-field');
        if (!wrapper) {
            return;
        }
        var err = wrapper.querySelector('.field-error');
        if (err) {
            err.textContent = '';
        }
    }

    function setFieldError(input, message) {
        input.setAttribute('aria-invalid', 'true');
        var wrapper = input.closest('.form-field');
        if (!wrapper) {
            return;
        }
        var err = wrapper.querySelector('.field-error');
        if (err) {
            err.textContent = message;
        }
    }

    function normalizeIndianMobile(raw) {
        var digits = String(raw || '').replace(/\D+/g, '');
        if (digits.length === 12 && digits.indexOf('91') === 0) {
            digits = digits.slice(2);
        } else if (digits.length === 11 && digits.indexOf('0') === 0) {
            digits = digits.slice(1);
        }
        return digits;
    }

    function validateForm(form) {
        var isValid = true;
        var firstInvalid = null;

        var nameEl = form.querySelector('[name="full_name"]');
        var phoneEl = form.querySelector('[name="mobile_number"]');
        var emailEl = form.querySelector('[name="email"]');
        var configEl = form.querySelector('[name="configuration"]');
        var typeEl = form.querySelector('[name="enquiry_type"]');
        var timelineEl = form.querySelector('[name="purchase_timeline"]');

        if (nameEl) {
            var nameVal = nameEl.value.trim();
            if (nameVal.length < 2) {
                setFieldError(nameEl, 'Please enter your full name (at least 2 characters).');
                isValid = false;
                firstInvalid = firstInvalid || nameEl;
            } else {
                clearFieldError(nameEl);
            }
        }

        if (phoneEl) {
            var normalized = normalizeIndianMobile(phoneEl.value);
            if (!/^[6-9]\d{9}$/.test(normalized)) {
                setFieldError(phoneEl, 'Please enter a valid 10-digit Indian mobile number.');
                isValid = false;
                firstInvalid = firstInvalid || phoneEl;
            } else {
                clearFieldError(phoneEl);
            }
        }

        if (emailEl && emailEl.value.trim() !== '') {
            var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailPattern.test(emailEl.value.trim())) {
                setFieldError(emailEl, 'Please enter a valid email address.');
                isValid = false;
                firstInvalid = firstInvalid || emailEl;
            } else {
                clearFieldError(emailEl);
            }
        }

        if (configEl && configEl.type !== 'hidden' && !configEl.value) {
            setFieldError(configEl, 'Please select a preferred configuration.');
            isValid = false;
            firstInvalid = firstInvalid || configEl;
        }

        if (typeEl && typeEl.type !== 'hidden' && !typeEl.value) {
            setFieldError(typeEl, 'Please select an enquiry type.');
            isValid = false;
            firstInvalid = firstInvalid || typeEl;
        }

        if (timelineEl && timelineEl.type !== 'hidden' && !timelineEl.value) {
            setFieldError(timelineEl, 'Please select a purchase timeline.');
            isValid = false;
            firstInvalid = firstInvalid || timelineEl;
        }

        if (firstInvalid) {
            firstInvalid.focus();
        }

        return isValid;
    }

    function showFeedback(form, isError, textMessage) {
        var box = form.querySelector('.form-feedback');
        if (!box) {
            return;
        }
        box.classList.toggle('is-error', Boolean(isError));
        box.textContent = textMessage;
        box.hidden = false;
    }

    function applyServerFieldErrors(form, fieldErrors) {
        if (!fieldErrors || typeof fieldErrors !== 'object') {
            return;
        }
        Object.keys(fieldErrors).forEach(function (fieldName) {
            var input = form.querySelector('[name="' + fieldName + '"]');
            if (input) {
                setFieldError(input, String(fieldErrors[fieldName]));
            }
        });
    }

    function handleFormSubmit(form) {
        if (form.dataset.submitting === 'true') {
            return;
        }
        if (!validateForm(form)) {
            return;
        }

        if (window.EmaarElaraTracking) {
            window.EmaarElaraTracking.populateFormFields(form);
        }

        var submitBtn = form.querySelector('button[type="submit"]');
        var endpoint = form.getAttribute('action') || document.body.getAttribute('data-form-endpoint') || 'handlers/enquiry.php';
        var formData = new FormData(form);
        var urlParams = new URLSearchParams();
        formData.forEach(function (value, key) {
            urlParams.append(key, String(value));
        });
        urlParams.set('ajax', '1');
        var originalText = submitBtn ? submitBtn.textContent : '';

        form.dataset.submitting = 'true';
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'SUBMITTING...';
        }

        function submitViaWeb3Forms(serverData) {
            var keyInput = form.querySelector('[name="access_key"]');
            var accessKey = (keyInput && keyInput.value) || document.body.getAttribute('data-web3forms-key') || '';
            var w3Endpoint = document.body.getAttribute('data-web3forms-endpoint') || 'https://api.web3forms.com/submit';
            if (!accessKey) {
                return Promise.resolve(null);
            }

            var botcheckInput = form.querySelector('[name="botcheck"]');
            if (botcheckInput && botcheckInput.checked) {
                return Promise.resolve(null);
            }

            var fullName = ((form.querySelector('[name="full_name"]') || {}).value || '').trim();
            var rawMobile = (form.querySelector('[name="mobile_number"]') || {}).value || '';
            var emailVal = ((form.querySelector('[name="email"]') || {}).value || '').trim();
            var configVal = (form.querySelector('[name="configuration"]') || {}).value || '3 BHK Luxury Residence';
            var typeVal = (form.querySelector('[name="enquiry_type"]') || {}).value || 'Request Project Details';
            var timelineVal = (form.querySelector('[name="purchase_timeline"]') || {}).value || '';
            var messageVal = ((form.querySelector('[name="enquiry_message"]') || {}).value || '').trim();
            var locationVal = (form.querySelector('[name="form_location"]') || {}).value || form.getAttribute('data-form-location') || '';
            var utmSource = (form.querySelector('[name="utm_source"]') || {}).value || '';
            var utmMedium = (form.querySelector('[name="utm_medium"]') || {}).value || '';
            var utmCampaign = (form.querySelector('[name="utm_campaign"]') || {}).value || '';
            var pageUrl = (form.querySelector('[name="page_url"]') || {}).value || window.location.href;
            var normalizedPhone = normalizeIndianMobile(rawMobile) || rawMobile.trim();
            var fromName = ((form.querySelector('[name="from_name"]') || {}).value || '').trim() || 'Emaar Elara - GreenNest Realtors';
            var leadRef = (serverData && serverData.lead_id) ? String(serverData.lead_id) : '';

            var lines = [
                'Project: Emaar Elara, CP, Sector 7, Gomti Nagar Extension, Lucknow'
            ];
            if (leadRef) {
                lines.push('Lead ID: ' + leadRef);
            }
            lines.push(
                'Full Name: ' + fullName,
                'Mobile Number: +91 ' + normalizedPhone,
                'Email Address: ' + (emailVal || 'Not provided'),
                'Preferred Configuration: ' + configVal,
                'Enquiry Type: ' + typeVal,
                'Purchase Timeline: ' + (timelineVal || 'Exploring Options'),
                'Enquiry Message: ' + (messageVal || 'None'),
                'Form Source: ' + locationVal
            );
            if (utmSource || utmMedium || utmCampaign) {
                lines.push('UTM Attribution: ' + [utmSource || '-', utmMedium || '-', utmCampaign || '-'].join(' / '));
            }
            lines.push('Landing Page: ' + pageUrl);

            var w3FormData = new FormData();
            w3FormData.append('access_key', accessKey);
            w3FormData.append('subject', 'New Emaar Elara Enquiry (' + typeVal + ')');
            w3FormData.append('from_name', fromName);
            w3FormData.append('name', fullName);
            w3FormData.append('phone', '+91 ' + normalizedPhone);
            w3FormData.append('configuration', configVal);
            w3FormData.append('enquiry_type', typeVal);
            w3FormData.append('form_source', locationVal);
            w3FormData.append('message', lines.join('\n'));
            if (emailVal) {
                w3FormData.append('email', emailVal);
            }

            return fetch(w3Endpoint, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json'
                },
                body: w3FormData
            })
                .then(function (res) {
                    return res.json().catch(function () { return null; }).then(function (data) {
                        return { ok: res.ok && data && data.success, data: data };
                    });
                })
                .catch(function () {
                    return null;
                });
        }

        function buildClientRefId() {
            var now = new Date();
            var y = now.getFullYear();
            var m = String(now.getMonth() + 1).padStart(2, '0');
            var d = String(now.getDate()).padStart(2, '0');
            var rand = Math.random().toString(16).slice(2, 8).toUpperCase();
            return 'ELARA-' + y + m + d + '-' + rand;
        }

        function storeLastEnquirySummary(leadId) {
            try {
                var fullName = ((form.querySelector('[name="full_name"]') || {}).value || '').trim();
                var firstName = fullName.split(/\s+/)[0] || fullName;
                var configVal = (form.querySelector('[name="configuration"]') || {}).value || '3 BHK Luxury Residence';
                var typeVal = (form.querySelector('[name="enquiry_type"]') || {}).value || 'Request Project Details';
                var timelineVal = (form.querySelector('[name="purchase_timeline"]') || {}).value || 'Exploring Options';
                var submittedAt = new Date().toLocaleString('en-IN', { dateStyle: 'medium', timeStyle: 'short' });

                window.sessionStorage.setItem('elara_last_enquiry', JSON.stringify({
                    lead_id: leadId || buildClientRefId(),
                    first_name: firstName,
                    configuration: configVal,
                    enquiry_type: typeVal,
                    purchase_timeline: timelineVal,
                    submitted_at: submittedAt,
                    conversion_fired: false
                }));
            } catch (e) {
                // Ignore sessionStorage restrictions in private mode
            }
        }

        function completeAndRedirect(leadId, targetUrl, messageText) {
            storeLastEnquirySummary(leadId || '');
            showFeedback(form, false, messageText || 'Thank you. Redirecting to confirmation...');
            form.reset();
            window.location.href = targetUrl || 'thank-you.php';
        }

        fetch(endpoint, {
            method: 'POST',
            body: urlParams.toString(),
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
            .then(function (response) {
                if (response.redirected && response.url && response.url.indexOf('thank-you') !== -1) {
                    return { ok: true, status: response.status, data: { success: true, redirect_url: response.url } };
                }
                return response.text().then(function (text) {
                    var parsed = null;
                    try {
                        parsed = JSON.parse(text);
                    } catch (e) {
                        parsed = null;
                    }
                    return { ok: response.ok, status: response.status, data: parsed };
                });
            })
            .then(function (result) {
                if (result.ok && result.data && result.data.success) {
                    var target = result.data.redirect_url || 'thank-you.php';
                    var serverAlreadySent = result.data.web3forms_status === 'sent';
                    if (serverAlreadySent) {
                        completeAndRedirect(result.data.lead_id || '', target, result.data.message);
                        return;
                    }
                    return submitViaWeb3Forms(result.data).then(function () {
                        completeAndRedirect(result.data.lead_id || '', target, result.data.message);
                    });
                }

                // If server failed with non-JSON or 5xx error, submit directly via Web3Forms
                if (!result.data || result.status >= 500) {
                    return submitViaWeb3Forms(null).then(function (w3) {
                        if (w3 && w3.ok) {
                            completeAndRedirect('', 'thank-you.php?submitted=1', 'Thank you. Redirecting to confirmation...');
                            return;
                        }
                        var fallbackMsg = (result.data && result.data.message)
                            ? result.data.message
                            : 'Unable to submit your enquiry right now. Please try again or call our advisory desk.';
                        showFeedback(form, true, fallbackMsg);
                    });
                }

                if (result.data && result.data.errors) {
                    applyServerFieldErrors(form, result.data.errors);
                }

                var msg = (result.data && result.data.message)
                    ? result.data.message
                    : 'Unable to submit your enquiry right now. Please try again or call our advisory desk.';
                showFeedback(form, true, msg);
            })
            .catch(function () {
                return submitViaWeb3Forms(null).then(function (w3) {
                    if (w3 && w3.ok) {
                        completeAndRedirect('', 'thank-you.php?submitted=1', 'Thank you. Redirecting to confirmation...');
                        return;
                    }
                    showFeedback(form, true, 'Connection issue while submitting your enquiry. Please try again or call our advisory desk directly.');
                });
            })
            .finally(function () {
                form.dataset.submitting = 'false';
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalText;
                }
            });
    }
})();
