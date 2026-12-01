(function () {
    'use strict';

    var silvercover_sms_stock_front = {

        init: function () {
            this.bindForms();
            this.bindUnsubscribeButtons();
            this.bindVariationChanges();
            this.hideOutOfStockCartElements();
            this.syncSimpleCookieState();
        },

        /**
         * Sync already-subscribed state from cookie for simple products on cached pages.
         */
        syncSimpleCookieState: function () {
            var wrappers = document.querySelectorAll('.sp-notify-form-wrapper[data-is-variable="0"][data-is-subscribed="0"]');
            wrappers.forEach(function (wrapper) {
                var productId = wrapper.getAttribute('data-product-id');
                if (productId && silvercover_sms_stock_front.checkCookieSubscription(productId, 0)) {
                    silvercover_sms_stock_front.showAlreadySubscribed(wrapper);
                }
            });
        },

        /**
         * Hide quantity + add to cart button for out-of-stock products.
         * Works as JS fallback for CSS :has() selector.
         */
        hideOutOfStockCartElements: function () {
            // Check if any Silvercover SMS Stock Alerts for WooCommerce form is visible (meaning product is out of stock)
            var wrappers = document.querySelectorAll('.sp-notify-form-wrapper');

            wrappers.forEach(function (wrapper) {
                var isVariable = wrapper.getAttribute('data-is-variable') === '1';

                // For simple products — hide entire form.cart
                if (!isVariable && wrapper.style.display !== 'none') {
                    var cartForms = document.querySelectorAll('.product:not(.product-type-variable) form.cart');
                    cartForms.forEach(function (form) {
                        form.style.display = 'none';
                    });
                }
            });

            // For variable products — handled in onVariationFound
        },

        bindForms: function () {
            var forms = document.querySelectorAll('.sp-notify-form');
            forms.forEach(function (form) {
                form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    silvercover_sms_stock_front.handleSubmit(form);
                });
            });
        },

        bindUnsubscribeButtons: function () {
            document.addEventListener('click', function (e) {
                var btn = e.target.closest('.sp-unsubscribe-btn');
                if (btn) {
                    e.preventDefault();
                    silvercover_sms_stock_front.handleUnsubscribe(btn);
                }
            });
        },

        bindVariationChanges: function () {
            var variationWrappers = document.querySelectorAll('.sp-notify-form-wrapper[data-is-variable="1"]');
            if (variationWrappers.length === 0) return;

            if (typeof jQuery !== 'undefined') {
                jQuery('.variations_form').on('found_variation', function (event, variation) {
                    silvercover_sms_stock_front.onVariationFound(variation, variationWrappers);
                });
                jQuery('.variations_form').on('reset_data', function () {
                    silvercover_sms_stock_front.onVariationReset(variationWrappers);
                });
            }
        },

        onVariationFound: function (variation, wrappers) {
            wrappers.forEach(function (wrapper) {
                var variationInput    = wrapper.querySelector('.sp-variation-id-input');
                var formContainer     = wrapper.querySelector('.sp-form-container');
                var alreadySubscribed = wrapper.querySelector('.sp-already-subscribed');

                // Find WooCommerce cart elements
                var variationAddToCart = document.querySelector('.woocommerce-variation-add-to-cart');
                var quantityField     = variationAddToCart ? variationAddToCart.querySelector('.quantity') : null;
                var addToCartBtn      = variationAddToCart ? variationAddToCart.querySelector('.single_add_to_cart_button') : null;

                if (variation.is_in_stock) {
                    // In stock — hide notify form, show cart elements
                    wrapper.style.display = 'none';

                    if (quantityField) quantityField.style.display = '';
                    if (addToCartBtn) addToCartBtn.style.display = '';

                    return;
                }

                // Out of stock — show notify form, hide cart elements
                wrapper.style.display = '';

                if (quantityField) quantityField.style.display = 'none';
                if (addToCartBtn) addToCartBtn.style.display = 'none';

                if (variationInput) {
                    variationInput.value = variation.variation_id || 0;
                }

                wrapper.setAttribute('data-is-subscribed', '0');
                wrapper.setAttribute('data-variation-id', variation.variation_id || 0);
                if (formContainer) formContainer.style.display = '';
                if (alreadySubscribed) alreadySubscribed.style.display = 'none';
                silvercover_sms_stock_front.resetForm(wrapper.querySelector('.sp-notify-form'));

                var productId   = wrapper.getAttribute('data-product-id');
                var variationId = variation.variation_id || 0;
                var cookieCheck = silvercover_sms_stock_front.checkCookieSubscription(productId, variationId);

                if (cookieCheck) {
                    silvercover_sms_stock_front.showAlreadySubscribed(wrapper);
                    return;
                }

                silvercover_sms_stock_front.checkSubscriptionAjax(wrapper, productId, variationId);
            });
        },

        onVariationReset: function (wrappers) {
            // Show cart elements back
            var variationAddToCart = document.querySelector('.woocommerce-variation-add-to-cart');
            var quantityField     = variationAddToCart ? variationAddToCart.querySelector('.quantity') : null;
            var addToCartBtn      = variationAddToCart ? variationAddToCart.querySelector('.single_add_to_cart_button') : null;

            if (quantityField) quantityField.style.display = '';
            if (addToCartBtn) addToCartBtn.style.display = '';

            wrappers.forEach(function (wrapper) {
                wrapper.style.display = 'none';
                wrapper.setAttribute('data-variation-id', '0');

                var variationInput = wrapper.querySelector('.sp-variation-id-input');
                if (variationInput) variationInput.value = '0';

                silvercover_sms_stock_front.resetForm(wrapper.querySelector('.sp-notify-form'));
            });
        },

        checkSubscriptionAjax: function (wrapper, productId, variationId) {
            var formData = new FormData();
            formData.append('action', 'silvercover_sms_stock_check_subscription');
            formData.append('nonce', silvercover_sms_stock_front.nonce);
            formData.append('product_id', productId);
            formData.append('variation_id', variationId);

            fetch(silvercover_sms_stock_front.ajax_url, {
                method: 'POST',
                credentials: 'same-origin',
                body: formData
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.success && data.data.subscribed) {
                    silvercover_sms_stock_front.showAlreadySubscribed(wrapper);
                }
            })
            .catch(function () {});
        },

        handleSubmit: function (form) {
            var wrapper      = form.closest('.sp-notify-form-wrapper');
            var phoneInput   = form.querySelector('.sp-phone-input');
            var submitBtn    = form.querySelector('.sp-submit-btn');
            var messageEl    = form.querySelector('.sp-form-message');
            var productId    = wrapper ? wrapper.getAttribute('data-product-id') : '';
            var variationId  = form.querySelector('.sp-variation-id-input');

            var phone = phoneInput ? phoneInput.value.trim() : '';

            if (!silvercover_sms_stock_front.validatePhone(phone)) {
                silvercover_sms_stock_front.showMessage(messageEl, silvercover_sms_stock_front.i18n.error_phone, 'error');
                silvercover_sms_stock_front.setInputState(phoneInput, 'error');
                return;
            }

            silvercover_sms_stock_front.setLoading(submitBtn, true);
            phoneInput.disabled = true;
            silvercover_sms_stock_front.setInputState(phoneInput, '');
            silvercover_sms_stock_front.hideMessage(messageEl);

            var formData = new FormData();
            formData.append('action', 'silvercover_sms_stock_subscribe');
            formData.append('nonce', silvercover_sms_stock_front.nonce);
            formData.append('phone', phone);
            formData.append('product_id', productId);
            formData.append('variation_id', variationId ? variationId.value : '0');

            fetch(silvercover_sms_stock_front.ajax_url, {
                method: 'POST',
                credentials: 'same-origin',
                body: formData
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.success) {
                    silvercover_sms_stock_front.showMessage(messageEl, data.data.message, 'success');
                    silvercover_sms_stock_front.setInputState(phoneInput, 'success');
                    submitBtn.disabled = true;

                    setTimeout(function () {
                        silvercover_sms_stock_front.showAlreadySubscribed(wrapper);
                    }, 2000);
                } else {
                    silvercover_sms_stock_front.showMessage(messageEl, data.data.message, 'error');
                    silvercover_sms_stock_front.setInputState(phoneInput, 'error');
                    phoneInput.disabled = false;
                }
            })
            .catch(function () {
                silvercover_sms_stock_front.showMessage(messageEl, silvercover_sms_stock_front.i18n.error_generic, 'error');
                silvercover_sms_stock_front.setInputState(phoneInput, 'error');
                phoneInput.disabled = false;
            })
            .finally(function () {
                silvercover_sms_stock_front.setLoading(submitBtn, false);
            });
        },

        handleUnsubscribe: function (btn) {
            var wrapper     = btn.closest('.sp-notify-form-wrapper');
            var productId   = wrapper ? wrapper.getAttribute('data-product-id') : '0';
            var variationId = wrapper ? (wrapper.getAttribute('data-variation-id') || '0') : '0';
            var phoneInput  = wrapper ? wrapper.querySelector('.sp-phone-input') : null;
            var phone       = phoneInput ? phoneInput.value.trim() : '';
            var messageEl   = wrapper ? wrapper.querySelector('.sp-unsub-message') : null;

            var textSpan    = btn.querySelector('.sp-unsub-text');
            var loadingSpan = btn.querySelector('.sp-unsub-loading');

            btn.disabled = true;
            if (textSpan) textSpan.style.display = 'none';
            if (loadingSpan) loadingSpan.style.display = '';

            var formData = new FormData();
            formData.append('action', 'silvercover_sms_stock_unsubscribe');
            formData.append('nonce', silvercover_sms_stock_front.nonce);
            formData.append('product_id', productId);
            formData.append('variation_id', variationId);
            formData.append('phone', phone);

            fetch(silvercover_sms_stock_front.ajax_url, {
                method: 'POST',
                credentials: 'same-origin',
                body: formData
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.success) {
                    silvercover_sms_stock_front.showMessage(messageEl, data.data.message, 'success');
                    silvercover_sms_stock_front.removeCookieSubscription(productId, variationId);

                    setTimeout(function () {
                        silvercover_sms_stock_front.showFormContainer(wrapper);
                    }, 2000);
                } else {
                    silvercover_sms_stock_front.showMessage(messageEl, data.data.message, 'error');
                    btn.disabled = false;
                    if (textSpan) textSpan.style.display = '';
                    if (loadingSpan) loadingSpan.style.display = 'none';
                }
            })
            .catch(function () {
                silvercover_sms_stock_front.showMessage(messageEl, silvercover_sms_stock_front.i18n.error_generic, 'error');
                btn.disabled = false;
                if (textSpan) textSpan.style.display = '';
                if (loadingSpan) loadingSpan.style.display = 'none';
            });
        },

        showAlreadySubscribed: function (wrapper) {
            if (!wrapper) return;
            var formContainer     = wrapper.querySelector('.sp-form-container');
            var alreadySubscribed = wrapper.querySelector('.sp-already-subscribed');
            wrapper.setAttribute('data-is-subscribed', '1');
            if (formContainer) formContainer.style.display = 'none';
            if (alreadySubscribed) alreadySubscribed.style.display = '';
        },

        showFormContainer: function (wrapper) {
            if (!wrapper) return;
            var formContainer     = wrapper.querySelector('.sp-form-container');
            var alreadySubscribed = wrapper.querySelector('.sp-already-subscribed');
            var unsubMessage      = wrapper.querySelector('.sp-unsub-message');
            var unsubBtn          = wrapper.querySelector('.sp-unsubscribe-btn');

            wrapper.setAttribute('data-is-subscribed', '0');
            if (alreadySubscribed) alreadySubscribed.style.display = 'none';
            if (formContainer) formContainer.style.display = '';
            silvercover_sms_stock_front.hideMessage(unsubMessage);

            if (unsubBtn) {
                unsubBtn.disabled = false;
                var textSpan    = unsubBtn.querySelector('.sp-unsub-text');
                var loadingSpan = unsubBtn.querySelector('.sp-unsub-loading');
                if (textSpan) textSpan.style.display = '';
                if (loadingSpan) loadingSpan.style.display = 'none';
            }

            silvercover_sms_stock_front.resetForm(wrapper.querySelector('.sp-notify-form'));
        },

        checkCookieSubscription: function (productId, variationId) {
            var cookieValue = silvercover_sms_stock_front.getCookieValue('silvercover_sms_stock_subscriptions');
            if (!cookieValue) return false;
            try {
                var subscriptions = JSON.parse(cookieValue);
                if (!Array.isArray(subscriptions)) return false;
                var key = productId + '_' + (variationId || 0);
                return subscriptions.indexOf(key) !== -1;
            } catch (e) {
                return false;
            }
        },

        removeCookieSubscription: function (productId, variationId) {
            var cookieValue = silvercover_sms_stock_front.getCookieValue('silvercover_sms_stock_subscriptions');
            if (!cookieValue) return;
            try {
                var subscriptions = JSON.parse(cookieValue);
                if (!Array.isArray(subscriptions)) return;
                var key   = productId + '_' + (variationId || 0);
                var index = subscriptions.indexOf(key);
                if (index !== -1) subscriptions.splice(index, 1);
                var expires = new Date();
                expires.setTime(expires.getTime() + (90 * 24 * 60 * 60 * 1000));
                document.cookie = 'silvercover_sms_stock_subscriptions=' +
                    encodeURIComponent(JSON.stringify(subscriptions)) +
                    ';expires=' + expires.toUTCString() +
                    ';path=/;SameSite=Lax';
            } catch (e) {}
        },

        getCookieValue: function (name) {
            var cookies = document.cookie.split(';');
            for (var i = 0; i < cookies.length; i++) {
                var cookie = cookies[i].trim();
                if (cookie.indexOf(name + '=') === 0) {
                    return decodeURIComponent(cookie.substring(name.length + 1));
                }
            }
            return null;
        },

        validatePhone: function (phone) {
            return /^(\+98|0)?9\d{9}$/.test(phone);
        },

        setLoading: function (btn, loading) {
            if (!btn) return;
            if (loading) { btn.classList.add('sp-loading'); btn.disabled = true; }
            else { btn.classList.remove('sp-loading'); btn.disabled = false; }
        },

        setInputState: function (input, state) {
            if (!input) return;
            input.classList.remove('sp-input-error', 'sp-input-success');
            if (state === 'error') input.classList.add('sp-input-error');
            else if (state === 'success') input.classList.add('sp-input-success');
        },

        showMessage: function (el, message, type) {
            if (!el) return;
            el.textContent = message;
            el.className = 'sp-form-message';
            el.classList.add(type === 'success' ? 'sp-msg-success' : 'sp-msg-error');
            el.style.display = '';
        },

        hideMessage: function (el) {
            if (!el) return;
            el.textContent = '';
            el.className = 'sp-form-message';
            el.style.display = 'none';
        },

        resetForm: function (form) {
            if (!form) return;
            var phoneInput = form.querySelector('.sp-phone-input');
            var submitBtn  = form.querySelector('.sp-submit-btn');
            var messageEl  = form.querySelector('.sp-form-message');
            if (phoneInput) { phoneInput.disabled = false; silvercover_sms_stock_front.setInputState(phoneInput, ''); }
            if (submitBtn) { submitBtn.disabled = false; silvercover_sms_stock_front.setLoading(submitBtn, false); }
            silvercover_sms_stock_front.hideMessage(messageEl);
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { silvercover_sms_stock_front.init(); });
    } else {
        silvercover_sms_stock_front.init();
    }

})();
