/* Custom WooCommerce Cart Page Interactions */
jQuery(function($) {
    'use strict';

    const $cartWrapper = $('.woocommerce-cart');

    let autoUpdateTimeout;

    // Handle Quantity Buttons
    $cartWrapper.on('click', '.cc-qty-btn', function(e) {
        e.preventDefault();
        const $btn = $(this);
        const $container = $btn.closest('.cc-cart-qty-picker');
        const $input = $container.find('.cc-qty-input');
        let currentVal = parseInt($input.val());

        if (isNaN(currentVal)) {
            currentVal = 1;
        }

        if ($btn.hasClass('cc-qty-plus')) {
            currentVal++;
        } else if ($btn.hasClass('cc-qty-minus') && currentVal > 0) {
            currentVal--;
        }

        if (currentVal !== parseInt($input.val())) {
            $input.val(currentVal).trigger('change');
            
            // Auto-trigger WooCommerce native update cart ajax after a short debounce
            clearTimeout(autoUpdateTimeout);
            autoUpdateTimeout = setTimeout(function() {
                $('[name="update_cart"]').prop('disabled', false).trigger('click');
            }, 600);
        }
    });

    // Injected elements and localization
    function refineCartUI() {
        const $thead = $('.shop_table.cart thead tr');
        if ($thead.length) {
            // Localize headers
            $thead.find('.product-name').text('Sản phẩm (' + $('.cart_item').length + ')');
            $thead.find('.product-price').text('Đơn giá');
            $thead.find('.product-quantity').text('Số lượng');
            $thead.find('.product-subtotal').text('Thành tiền');
            $thead.find('.product-remove').html('<svg viewBox="0 0 24 24" width="18" height="18" fill="#64748b"><path d="M6,19c0,1.1,0.9,2,2,2h8c1.1,0,2-0.9,2-2V7H6V19z M19,4h-3.5l-1-1h-5l-1,1H5v2h14V4z"/></svg>');
        }

        // Update Checkout button text
        const $checkoutBtn = $('.checkout-button');
        if ($checkoutBtn.length) {
            const count = $('.cart_item').length;
            $checkoutBtn.text('Mua hàng (' + count + ')');
        }

        // Add "Mua thêm" redirection
        if ($('.cc-cart-title').length && !$('.cc-cart-btn-buy-more').length) {
            $('.cc-cart-title').append('<a href="/shop" class="cc-cart-btn-buy-more">+ Mua thêm</a>');
        }
    }

    refineCartUI();

    // Re-refine on fragment refresh
    $(document.body).on('wc_fragments_refreshed wc_fragments_loaded', function() {
        refineCartUI();
    });
});
