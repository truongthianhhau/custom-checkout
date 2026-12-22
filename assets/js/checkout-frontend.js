jQuery(function($) {
    // Only run on checkout page
    if ($('form.checkout').length === 0) return;

    // Checkout Frontend JS
    console.log('Custom Checkout Loaded: v1.4.0 (Dynamic Layout)');

    // ─────────────────────────────────────────────────
    // HELPERS
    // ─────────────────────────────────────────────────
    function destroySelect2OnAddressFields() {
        $('select#billing_state, select#billing_city, select#shipping_state, select#shipping_city').each(function() {
            const $sel = $(this);
            if (typeof $.fn.select2 !== 'undefined' && $sel.hasClass('select2-hidden-accessible')) {
                $sel.select2('destroy');
            }
        });
    }

    function fixSelectPlaceholders() {
        $('select#billing_state, select#shipping_state, select#billing_city, select#shipping_city').each(function() {
            const $this = $(this);
            const placeholder = $this.data('placeholder') || $this.attr('placeholder');
            if (placeholder) {
                $this.find('option[value=""]').text(placeholder);
            }
        });
    }

    function addPaymentIcons($scope) {
        const $container = $scope || $(document);
        const icons = {
            'bacs':    '<svg viewBox="0 0 24 24"><path d="M11.5,1L2,6V8H21V6L11.5,1M11.5,3.58L18,7H5L11.5,3.58M4,9V17H6V9H4M10,9V17H12V9H10M16,9V17H18V9H16M2,18V21H21V18H2M2,22V24H21V22H2Z"/></svg>',
            'cod':     '<svg viewBox="0 0 24 24"><path d="M2,2H4V20H2V2M22,2H20V20H22V2M6,13H12V11H6V13M6,9H18V7H6V9M6,17H15V15H6V17Z"/></svg>',
            'default': '<svg viewBox="0 0 24 24"><path d="M20,4H4C2.89,4 2,4.89 2,6V18A2,2 0 0,0 4,20H20A2,2 0 0,0 22,18V6C22,4.89 21.1,4 20,4M20,11H4V8H20V11Z"/></svg>'
        };
        $container.find('li.wc_payment_method').each(function() {
            const $li     = $(this);
            const method  = $li.find('input[type="radio"]').val();
            const $label  = $li.find('label');
            if ($label.length && !$label.find('.cc-payment-icon').length) {
                const icon = icons[method] || icons['default'];
                $label.prepend('<span class="cc-payment-icon">' + icon + '</span>');
            }
        });
    }

    const CHECKOUT_UPDATE_DEBOUNCE_MS = 180;
    const QTY_UPDATE_DEBOUNCE_MS = 250;
    let checkoutUpdateTimer = null;
    let qtyTimers = {};
    let pendingQtyUpdates = {};
    // Only refresh cart fragments after the cart really changed here (qty/remove).
    // Refreshing on every updated_checkout loops forever: WooCommerce runs
    // update_checkout again after each wc_fragments_refreshed.
    let cartChangedNeedsFragmentRefresh = false;

    function triggerCheckoutUpdate() {
        if (checkoutUpdateTimer) clearTimeout(checkoutUpdateTimer);
        checkoutUpdateTimer = setTimeout(function() {
            $(document.body).trigger('update_checkout');
        }, CHECKOUT_UPDATE_DEBOUNCE_MS);
    }

    // ─────────────────────────────────────────────────
    // SECTION BUILDERS
    // ─────────────────────────────────────────────────
    const SECTION_BUILDERS = {
        coupon_card: function() {
            const $slot = $('#cc-slot-coupon_card');
            if (!$slot.length || $slot.children().length > 0) return;
            const $couponSource = $('.woocommerce-form-coupon-toggle');
            if (!$couponSource.length) return;
            const $couponCard = $('<div class="cc-card cc-coupon-card"></div>');
            $couponCard.append(`
                <div class="cc-coupon-trigger">
                    <div class="cc-coupon-left">
                        <svg class="cc-icon-ticket" viewBox="0 0 24 24"><path d="M15.5,8.51L14.09,7.1L12,9.19L9.91,7.1L8.5,8.51L10.59,10.6L8.5,12.69L9.91,14.1L12,12.01L14.09,14.1L15.5,12.69L13.41,10.6L15.5,8.51M12,2A10,10 0 0,1 22,12A10,10 0 0,1 12,22A10,10 0 0,1 2,12A10,10 0 0,1 12,2M12,4A8,8 0 0,0 4,12A8,8 0 0,0 12,20A8,8 0 0,0 20,12A8,8 0 0,0 12,4Z"/></svg>
                        <span>Ưu đãi</span>
                    </div>
                    <div class="cc-coupon-right">
                        <span>Nhập ưu đãi</span>
                        <svg class="cc-icon-arrow" viewBox="0 0 24 24"><path d="M8.59,16.59L13.17,12L8.59,7.41L10,6L16,12L10,18L8.59,16.59Z"/></svg>
                    </div>
                </div>
                <div class="cc-coupon-input-wrap" style="display:none;">
                    <input type="text" name="coupon_code" class="input-text" placeholder="Mã giảm giá" id="cc_coupon_code">
                    <button type="button" class="button" id="cc_apply_coupon">Áp dụng</button>
                </div>
            `);
            $couponSource.hide();
            $slot.append($couponCard);
        },
        summary_card: function() {
            const $slot = $('#cc-slot-summary_card');
            if (!$slot.length) return;
            const $orderReview = $('#order_review');
            const $tableSource = $orderReview.find('table.shop_table');
            if (!$tableSource.length) return;

            $slot.empty();
            const $summaryCard = $('<div class="cc-card cc-summary-card"></div>');
            $summaryCard.append('<h3 class="cc-card-title">Tóm tắt đơn hàng</h3>');
            
            // Clone totals
            const $totals = $tableSource.find('tfoot').clone();
            const $totalsTable = $('<table class="cc-totals-table"></table>').append($totals);
            $summaryCard.append($totalsTable);

            $orderReview.addClass('cc-hidden-source');
            $slot.append($summaryCard);
        },
        payment_card: function() {
            const $slot = $('#cc-slot-payment_card');
            const $paymentSource = $('#payment');

            // 1. Move #payment if it's in the hidden source
            if ($slot.length && $paymentSource.length && !$slot.find('#payment').length) {
                $slot.empty();
                const $paymentCard = $('<div class="cc-card cc-payment-card"></div>');
                $paymentCard.append('<h3 class="cc-card-title">Phương thức thanh toán</h3>');
                $paymentSource.show().appendTo($paymentCard);
                $slot.append($paymentCard);
            }

            // 2. Always move the .place-order button into the LAST card of the right column
            //    (summary or payment card, whichever comes later), so it never stays
            //    inside the hidden #order_review source.
            const $buttonWrap = $('#payment .place-order');
            let $target = $('.cc-right-col').find('.cc-summary-card, .cc-payment-card').last();
            if (!$target.length) $target = $('.cc-right-col');
            if ($target.length && $buttonWrap.length) {
                $target.find('.place-order').not($buttonWrap).remove();
                $target.append($buttonWrap.addClass('cc-place-order'));
            }

            if ($slot.length) addPaymentIcons($slot);
        },
        user_info: function() {
            const $slot = $('#cc-slot-user_info');
            if (!$slot.length || $slot.children().length > 0) return;
            const $userInfoWrap = $(
                '<div class="cc-card cc-user-info">' +
                    '<h3 class="cc-card-title">Thông tin khách hàng</h3>' +
                    '<div class="cc-card-body cc-grid-2"></div>' +
                '</div>'
            );
            $userInfoWrap.find('.cc-card-body').append($('#billing_first_name_field, #billing_phone_field, #billing_email_field'));
            $userInfoWrap.find('#billing_email_field').addClass('cc-full-width-field');
            $slot.append($userInfoWrap);
        },
        shipping_info: function() {
            const $slot = $('#cc-slot-shipping_info');
            if (!$slot.length || $slot.children().length > 0) return;
            const $shippingWrap = $(
                '<div class="cc-card cc-shipping-info">' +
                    '<h3 class="cc-card-title">Hình thức nhận hàng</h3>' +
                    '<div class="cc-card-body"></div>' +
                '</div>'
            );
            const $body = $shippingWrap.find('.cc-card-body');
            const savedDeliveryType = cc_params.delivery_type || 'giao_hang';
            const isGiaoHang = savedDeliveryType === 'giao_hang' ? 'checked' : '';
            const isNhanCuaHang = savedDeliveryType === 'nhan_cua_hang' ? 'checked' : '';

            $body.append(`
                <div class="cc-shipping-methods">
                    <label class="cc-radio-label"><input type="radio" name="cc_delivery_type" ${isGiaoHang} value="giao_hang"> <span class="cc-radio-custom"></span> Giao hàng tận nơi</label>
                    <label class="cc-radio-label"><input type="radio" name="cc_delivery_type" ${isNhanCuaHang} value="nhan_cua_hang"> <span class="cc-radio-custom"></span> Nhận tại cửa hàng</label>
                </div>
            `);
            const $addressFields = $('<div class="cc-address-fields cc-grid-2"></div>');
            const $address1Wrap = $('<div class="cc-full-width-field cc-address-1-wrapper"></div>');
            $body.append($addressFields, $address1Wrap);
            let storeListHtml = '';
            if (cc_params.store_list && cc_params.store_list.length > 0) {
                storeListHtml = '<div class="cc-store-list-wrap">';
                cc_params.store_list.forEach((store, index) => {
                    const checked = index === 0 ? 'checked' : '';
                    storeListHtml += `<label class="cc-store-item ${checked ? 'active' : ''}"><input type="radio" name="cc_selected_store_index" value="${index}" ${checked}><div class="cc-store-item-inner"><div class="cc-store-name">${store.name}</div><div class="cc-store-address-text">${store.address}</div>${store.hotline ? `<div class="cc-store-hotline">Hotline: ${store.hotline}</div>` : ''}</div></label>`;
                });
                storeListHtml += '</div>';
            } else {
                const storeAddressHtml = cc_params.store_address ? cc_params.store_address.replace(/\n/g, '<br>') : 'Số showroom';
                storeListHtml = `<div class="cc-store-box"><strong>Địa chỉ nhận hàng:</strong><br>${storeAddressHtml}</div>`;
            }
            const $storeAddress = $(`<div class="cc-store-address" style="display:none;">${storeListHtml}</div>`);
            $body.append($storeAddress);
            $addressFields.append($('#billing_state_field, #billing_city_field'));
            $address1Wrap.append($('#billing_address_1_field'));
            const $shippingFieldsWrap = $('<div class="cc-shipping-address-fields cc-grid-2" style="display:none;"></div>');
            $addressFields.after($shippingFieldsWrap);
            $shippingFieldsWrap.append($('#shipping_state_field, #shipping_city_field'));
            const $shippingAddr1Wrap = $('<div class="cc-shipping-address1-wrapper cc-full-width-field" style="display:none;"></div>');
            $address1Wrap.after($shippingAddr1Wrap);
            $shippingAddr1Wrap.append($('#shipping_address_1_field'));
            $slot.append($shippingWrap);
        },
        product_card: function() {
            const $slot = $('#cc-slot-product_card');
            if (!$slot.length) return;
            const $orderReview = $('#order_review');
            const $tableSource = $orderReview.find('table.shop_table');
            if (!$tableSource.length) return;
            $slot.empty();
            const productCount = $tableSource.find('tbody tr.cart_item').length;
            const $productCard = $('<div class="cc-card cc-product-card"></div>');
            $productCard.append('<h3 class="cc-card-title">Sản phẩm (' + productCount + ')</h3>');
            const $productTable = $('<table class="cc-product-table"><thead><tr class="cc-custom-header"><th class="cc-h-remove"></th><th class="cc-h-product">Sản phẩm</th><th class="cc-h-unit-price">Đơn giá</th><th class="cc-h-qty">Số lượng</th><th class="cc-h-total">Thành tiền</th></tr></thead></table>');
            const $tbody = $('<tbody></tbody>');
            $tableSource.find('tbody tr.cart_item').each(function() {
                const $origRow = $(this);
                const $nameTd  = $origRow.find('td.product-name');
                const $totalTd = $origRow.find('td.product-total').clone();
                const $img       = $nameTd.find('.cc-item-img').clone();
                const $name      = $nameTd.find('.cc-item-name').clone();
                const $unitPrice = $nameTd.find('.cc-item-unit-price').clone().show();
                const $actions   = $nameTd.find('.cc-checkout-item-actions').clone().show();
                const priceHtml  = $totalTd.html();
                const $removeBtn = $actions.find('.cc-item-remove');
                const $qtyPicker = $actions.find('.cc-checkout-qty-picker');
                
                const $newRow = $('<tr class="cc-product-row"><td class="cc-td-remove"></td><td class="cc-td-product"></td><td class="cc-td-price"></td><td class="cc-td-qty"></td><td class="cc-td-total"></td></tr>');
                $newRow.find('.cc-td-remove').append($removeBtn);
                const $info = $('<div class="cc-item-info"></div>');
                $info.append('<div class="cc-item-name-mobile">' + ($name.html() || $nameTd.text().trim()) + '</div>');
                const $mobileMeta = $('<div class="cc-item-meta-row"></div>').append($qtyPicker.clone(true), '<div class="cc-item-price-mobile">' + priceHtml + '</div>');
                $info.append($mobileMeta);
                $newRow.find('.cc-td-product').append($('<div class="cc-item-product-wrap"></div>').append($('<div class="cc-item-thumb"></div>').append($img), $info));
                $newRow.find('.cc-td-price').append($unitPrice);
                $newRow.find('.cc-td-qty').append($qtyPicker);
                $newRow.find('.cc-td-total').append($totalTd.contents());
                $tbody.append($newRow);
            });
            $productTable.append($tbody);
            $productCard.append($productTable);
            $slot.append($productCard);
        },
        vat_card: function() {
            const $slot = $('#cc-slot-vat_card');
            if (!$slot.length || $slot.children().length > 0) return;
            let $vatToggleField = $('#cc_vat_checkbox_field');
            if (!$vatToggleField.length) $vatToggleField = $('#cc-vat-hidden-fields').find('#cc_vat_checkbox_field');
            if (!$vatToggleField.length) return;
            const $vatCard = $('<div class="cc-card cc-vat-card"></div>');
            $vatCard.append('<h3 class="cc-card-title">Hóa đơn VAT</h3>');
            const $checkbox = $vatToggleField.find('input[type="checkbox"]');
            $vatCard.append(`<div class="cc-vat-header"><label class="cc-vat-label"><span class="cc-vat-text">Tôi muốn xuất hóa đơn VAT</span><div class="cc-switch"><input type="checkbox" id="cc_vat_trigger" ${$checkbox.is(':checked') ? 'checked' : ''}><span class="cc-slider"></span></div></label></div>`);
            const $fieldsContainer = $('<div class="cc-vat-details cc-grid-2" style="display:none;"></div>');
            const getField = (id) => {
                let $f = $('#' + id + '_field');
                if (!$f.length) $f = $('#cc-vat-hidden-fields').find('#' + id + '_field');
                return $f;
            };
            $fieldsContainer.append(getField('cc_vat_company'), getField('cc_vat_tax_id'), getField('cc_vat_address'), getField('cc_vat_email'));
            // All fields will now follow the cc-grid-2 layout (2 columns)
            $vatCard.append($fieldsContainer);
            $slot.append($vatCard);
        },
        order_comments: function() {
            const $slot = $('#cc-slot-order_comments');
            if (!$slot.length || $slot.children().length > 0) return;
            const $source = $('#order_comments_field');
            if (!$source.length) return;
            const $card = $('<div class="cc-card cc-order-comments"><h3 class="cc-card-title">Ghi chú đơn hàng</h3><div class="cc-card-body"></div></div>');
            $card.find('.cc-card-body').append($source);
            $slot.append($card);
        }
    };

    function initCheckoutLayout() {
        try {
            // Before building/updating sections, ensure the place-order button is back in its original home
            // so it doesn't get destroyed when slots are emptied.
            const $button = $('.place-order');
            const $payment = $('#payment');
            if ($button.length && $payment.length && !$payment.find('.place-order').length) {
                $payment.append($button);
            }

            const $billingWrapper = $('.woocommerce-billing-fields__field-wrapper');
            if (!$billingWrapper.length && !$('#customer_details').length) return;

            const defaultLayout = {
                left: [{id:'user_info',enabled:true},{id:'shipping_info',enabled:true},{id:'product_card',enabled:true},{id:'vat_card',enabled:true},{id:'order_comments',enabled:true}],
                right: [{id:'coupon_card',enabled:true},{id:'summary_card',enabled:true},{id:'payment_card',enabled:true}]
            };

            const layoutData = (cc_params.checkout_layout && cc_params.checkout_layout.left)
                ? JSON.parse(JSON.stringify(cc_params.checkout_layout))
                : defaultLayout;
            layoutData.right = layoutData.right || [];
            // Layouts saved before payment_card existed would hide the payment methods
            // and the "Đặt hàng" button: always make sure the card is there.
            const knownIds = layoutData.left.concat(layoutData.right).map(function(i) { return i.id; });
            if (knownIds.indexOf('payment_card') === -1) {
                layoutData.right.push({id:'payment_card',enabled:true});
            }

            // 1. Initialize Slots ONCE
            if (!$('form.checkout').hasClass('cc-layout-initialized')) {
                $('form.checkout').addClass('cc-layout-initialized');
                
                const $leftCol = $('#customer_details');
                const $rightCol = $('<div class="cc-right-col"></div>');
                $('#order_review').before($rightCol);

                layoutData.left.forEach(function(item) {
                    if (item.enabled) $leftCol.append($(`<div class="cc-card-slot cc-slot-left" id="cc-slot-${item.id}"></div>`));
                });
                layoutData.right.forEach(function(item) {
                    if (item.enabled) $rightCol.append($(`<div class="cc-card-slot cc-slot-right" id="cc-slot-${item.id}"></div>`));
                });

                $billingWrapper.hide();
                $('.woocommerce-shipping-fields__field-wrapper').hide();
                $('.woocommerce-additional-fields').hide();
                $('#order_review_heading').hide();

                // Setup Ship-to-different binding once
                const syncShipping = () => {
                    const checked = $('#ship-to-different-address-wrapper input').is(':checked');
                    $('.cc-shipping-info .cc-address-fields, .cc-shipping-info .cc-address-1-wrapper').toggle(!checked);
                    $('.cc-shipping-info .cc-shipping-address-fields, .cc-shipping-info .cc-shipping-address1-wrapper').toggle(checked);
                };
                $(document.body).on('change', '#ship-to-different-address-wrapper input', syncShipping);
                setTimeout(syncShipping, 100);

                // Ensure UI is correctly toggled based on the saved session delivery type
                setTimeout(() => {
                    $('input[name="cc_delivery_type"]:checked').trigger('change');
                }, 150);
            }

            // 2. Populate/Update slots
            Object.keys(SECTION_BUILDERS).forEach(function(key) {
                SECTION_BUILDERS[key]();
            });

            // Sync initial states if built for the first time
            if ($('#cc_vat_trigger').length && !$('#cc_vat_trigger').data('initialized')) {
                $('#cc_vat_trigger').data('initialized', true);
                if ($('#cc_vat_trigger').is(':checked')) $('.cc-vat-details').show();
            }

            applySearchableAddress();
            fixSelectPlaceholders();
        } catch(e) { console.error('Checkout build error:', e); }
    }

    // ─────────────────────────────────────────────────
    // GLOBAL DELEGATED EVENTS
    // ─────────────────────────────────────────────────
    $(document.body).on('change', '#cc_vat_trigger', function() {
        const checked = $(this).is(':checked');
        $('.cc-vat-details').slideToggle(checked);
        $('#cc_vat_checkbox').prop('checked', checked).trigger('change');
    });

    $(document.body).on('change', 'input[name="cc_delivery_type"]', function() {
        const val = $(this).val();
        const $shippingCard = $('.cc-shipping-info');
        const $addr = $shippingCard.find('.cc-address-fields, .cc-address-1-wrapper');
        const $store = $shippingCard.find('.cc-store-address');

        // ── 1. INSTANT UI TOGGLE ──
        if (val === 'nhan_cua_hang') {
            $addr.hide();
            $store.show();
            if (!$('.cc-store-list-wrap').length) {
                $('#billing_state').val('HOCHIMINH').trigger('change');
                $('#billing_address_1').val(cc_params.store_address || '');
            } else {
                $('input[name="cc_selected_store_index"]:checked').trigger('change');
            }
        } else {
            $store.hide();
            $addr.show();
        }

        // ── 2. TRIGGER CHECKOUT UPDATE (Standard WC Refresh) ──
        // No need for a custom AJAX call here because we hooked into save_delivery_type_on_update in PHP
        triggerCheckoutUpdate();
    });

    $(document.body).on('change', 'input[name="cc_selected_store_index"]', function() {
        const store = cc_params.store_list[$(this).val()];
        if (store) {
            $('.cc-store-item').removeClass('active');
            $(this).closest('.cc-store-item').addClass('active');
            $('#billing_address_1').val(store.address);
        }
    });

    $(document.body).on('click', '.cc-coupon-trigger', function() { 
        $(this).next('.cc-coupon-input-wrap').slideToggle(200); 
    });
    
    $(document.body).on('click', '#cc_apply_coupon', function(e) {
        e.preventDefault();
        const code = $('#cc_coupon_code').val();
        if (code) { 
            $('form.checkout_coupon').find('input[name="coupon_code"]').val(code); 
            $('form.checkout_coupon').submit(); 
        }
    });

    // --- Giỏ hàng logic ---
    function updateCheckoutCart(key, qty, action = 'cc_update_checkout_qty') {
        $('.cc-product-card').addClass('cc-loading');
        $.ajax({
            url: cc_params.ajax_url,
            type: 'POST',
            data: { action: action, cart_item_key: key, quantity: qty },
            success: function(r) {
                if (r.success) {
                    // update_checkout already refreshes totals/shipping on checkout.
                    cartChangedNeedsFragmentRefresh = true;
                    triggerCheckoutUpdate();
                } else {
                    $('.cc-product-card').removeClass('cc-loading');
                }
            },
            error: function() {
                triggerCheckoutUpdate();
            }
        });
    }

    $(document.body).on('click', '.cc-qty-btn', function(e) {
        e.preventDefault();
        const key = $(this).data('key');
        if (!key || $('.cc-product-card').hasClass('cc-loading')) return;

        const $input = $(this).closest('.cc-checkout-qty-picker').find('.cc-qty-input');
        let val = parseInt($input.text()) || 1;
        val = $(this).hasClass('cc-qty-plus') ? val + 1 : Math.max(0, val - 1);
        
        // Instant UI update
        $input.text(val);

        // Per-product Debounce
        if (qtyTimers[key]) clearTimeout(qtyTimers[key]);
        
        pendingQtyUpdates[key] = val;

        qtyTimers[key] = setTimeout(function() {
            const finalQty = pendingQtyUpdates[key];
            if (finalQty !== undefined) {
                updateCheckoutCart(key, finalQty);
                delete pendingQtyUpdates[key];
                delete qtyTimers[key];
            }
        }, QTY_UPDATE_DEBOUNCE_MS);
    });

    $(document.body).on('click', '.cc-item-remove', function(e) { e.preventDefault(); updateCheckoutCart($(this).data('key'), 0, 'cc_remove_checkout_item'); });

    // --- Searchable Select ---
    function initSearchableSelect($select) {
        if (!$select.length || $select.hasClass('cc-initialized')) return;
        $select.addClass('cc-initialized');
        const id = $select.attr('id');
        const placeholder = $select.find('option[value=""]').text() || 'Chọn...';
        const $wrap = $(`<div class="cc-searchable-wrap" ${id ? `id="cc-wrap-${id}"` : ''}></div>`);
        const $display = $(`<div class="cc-searchable-display"><span class="cc-current-val">${placeholder}</span><svg class="cc-arrow" viewBox="0 0 24 24"><path d="M7.41,8.58L12,13.17L16.59,8.58L18,10L12,16L6,10L7.41,8.58Z" fill="currentColor"/></svg></div>`);
        const $panel = $(`<div class="cc-dropdown-panel"><div class="cc-search-input-wrap"><input type="text" class="cc-search-input" placeholder="Tìm kiếm..."></div><ul class="cc-results-list"></ul></div>`);
        $select.addClass('cc-original-select').hide().after($wrap); $wrap.append($select, $display, $panel);
        const update = () => { $wrap.find('.cc-current-val').text($select.find('option:selected').text() || placeholder); };
        const build = (f = '') => {
            const $l = $panel.find('.cc-results-list').empty();
            const low = f.toLowerCase();
            $select.find('option').each(function() {
                const v = $(this).val(), t = $(this).text();
                if (!v || (low && !t.toLowerCase().includes(low))) return;
                const $it = $(`<li class="cc-result-item" data-value="${v}">${t}</li>`);
                if (v === $select.val()) $it.addClass('cc-selected');
                $l.append($it);
            });
        };
        $display.on('click', function(e) { 
            if ($select.prop('disabled')) return;
            e.stopPropagation(); 
            $('.cc-searchable-wrap').not($wrap).removeClass('cc-open'); 
            $wrap.toggleClass('cc-open'); 
            if ($wrap.hasClass('cc-open')) { build(''); $panel.find('.cc-search-input').val('').focus(); } 
        });
        $panel.on('input', '.cc-search-input', function() { build($(this).val()); });
        $panel.on('click', '.cc-result-item', function() { 
            const v = $(this).data('value'); 
            $select.val(v).trigger('change'); 
            // Explicitly trigger checkout update if it's a state field to ensure shipping recalculation
            if (id && (id.includes('state') || id.includes('city'))) {
                $(document.body).trigger('update_checkout');
            }
            $wrap.removeClass('cc-open'); 
            update(); 
        });
        $select.on('change', update);
        $(document).on('click', function(e) { if (!$wrap.is(e.target) && !$wrap.has(e.target).length) $wrap.removeClass('cc-open'); });
        update();
    }

    function applySearchableAddress() { destroySelect2OnAddressFields(); $('select#billing_state, select#billing_city, select#shipping_state, select#shipping_city').each(function() { initSearchableSelect($(this)); }); }

    let wardAjaxRequests = {};

    $(document.body).on('change', '#billing_state, #shipping_state', function() {
        const type = $(this).attr('id').startsWith('billing') ? 'billing' : 'shipping';
        const matp = $(this).val();
        const $city = $(`#${type}_city`);
        
        if (wardAjaxRequests[type]) {
            wardAjaxRequests[type].abort();
        }

        if (!matp) { $city.html(`<option value="">${cc_params.i18n_ward || 'Chọn Xã/Phường'}</option>`).prop('disabled', false).trigger('change'); return; }
        
        $city.prop('disabled', true);
        $city.html(`<option value="">Đang tải...</option>`).trigger('change');

        wardAjaxRequests[type] = $.ajax({ 
            url: cc_params.ajax_url, 
            type: 'POST', 
            data: { action: 'cc_load_vietnam_wards_by_province', matp: matp }, 
            success: function(res) { 
                if (res.success) { 
                    let opts = `<option value="">${cc_params.i18n_ward || 'Chọn Xã/Phường'}</option>`; 
                    res.data.forEach(i => { opts += `<option value="${i.id}">${i.text}</option>`; }); 
                    $city.html(opts).prop('disabled', false).trigger('change'); 
                } 
            },
            error: function(jqXHR, textStatus) {
                if (textStatus !== 'abort') {
                    $city.html(`<option value="">${cc_params.i18n_ward || 'Chọn Xã/Phường'}</option>`).prop('disabled', false).trigger('change');
                }
            }
        });
    });

    // ─────────────────────────────────────────────────
    // PROCESSING POPUP
    // ─────────────────────────────────────────────────
    $('form.checkout').on('checkout_place_order', function() {
        if ($('.cc-processing-popup').length === 0) {
            $(document.body).append('<div class="cc-processing-popup" style="display:flex; opacity:0;"><div class="cc-processing-content"><div class="cc-spinner"></div><p>Đơn hàng của bạn đang được xử lý...</p></div></div>');
        } else {
            $('.cc-processing-popup').css({display: 'flex', opacity: 0});
        }
        $('.cc-processing-popup').animate({opacity: 1}, 200);
        return true;
    });

    $(document.body).on('checkout_error', function() {
        $('.cc-processing-popup').fadeOut(200, function() {
            $(this).hide();
        });
    });

    $(document.body).on('updated_checkout', function() {
        initCheckoutLayout();
    });

    // ─────────────────────────────────────────────────
    // LIVE DATA VALIDATION
    // ─────────────────────────────────────────────────
    function validateField($input, type) {
        const val = $input.val().trim();
        const $wrapper = $input.closest('.woocommerce-input-wrapper');
        // Do not validate if completely empty
        if (!val) {
            $wrapper.removeClass('cc-valid-field cc-invalid-field');
            return;
        }
        let isValid = false;
        if (type === 'phone') {
            // Vietnamese phone numbers (03, 05, 07, 08, 09)
            isValid = /^(0|\+84)[3|5|7|8|9][0-9]{8}$/.test(val);
        } else if (type === 'email') {
            isValid = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/.test(val);
        } else if (type === 'text') {
            isValid = val.length > 1;
        }
        
        if (isValid) {
            $wrapper.removeClass('cc-invalid-field').addClass('cc-valid-field');
        } else {
            $wrapper.removeClass('cc-valid-field').addClass('cc-invalid-field');
        }
    }

    // Bind events
    $(document.body).on('input blur change', '#billing_phone', function() { validateField($(this), 'phone'); });
    $(document.body).on('input blur change', '#billing_email', function() { validateField($(this), 'email'); });
    $(document.body).on('input blur change', '#billing_first_name, #billing_last_name', function() { validateField($(this), 'text'); });

    // Initial load
    if ($('form.checkout').length) {
        if (!$('.cc-page-title').length) $('form.checkout').prepend('<h2 class="cc-page-title">Xác nhận đơn hàng</h2>');
        initCheckoutLayout(); applySearchableAddress(); fixSelectPlaceholders();
    }
    $(document.body).on('updated_checkout', function() {
        initCheckoutLayout();
        // Refresh fragments (mini-cart drawer, badge) once, only after a real cart change.
        if (cartChangedNeedsFragmentRefresh) {
            cartChangedNeedsFragmentRefresh = false;
            $(document.body).trigger('wc_fragment_refresh');
        }
    });
});
