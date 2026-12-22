jQuery(document).ready(function($) {
    'use strict';

    // --- Custom Color Picker Logic ---
    $(document).on('input', '.cc-color-input-hidden', function() {
        const color = $(this).val();
        const wrapper = $(this).closest('.cc-color-picker-wrapper');
        wrapper.find('.cc-color-hex-input').val(color);
        wrapper.find('.cc-color-swatch').css('background', color);
        
        // If it's the primary color, update preview
        if (wrapper.find('#cc_primary_color').length > 0) {
            updateDashboardColor(color);
        }
    });

    $(document).on('input', '.cc-color-hex-input', function() {
        const color = $(this).val();
        if (/^#[0-9A-F]{6}$/i.test(color)) {
            const wrapper = $(this).closest('.cc-color-picker-wrapper');
            wrapper.find('.cc-color-input-hidden').val(color);
            wrapper.find('.cc-color-swatch').css('background', color);
            
            if (wrapper.find('#cc_primary_color').length > 0) {
                updateDashboardColor(color);
            }
        }
    });

    $(document).on('click', '.cc-color-reset', function() {
        const defaultColor = $(this).data('default');
        const wrapper = $(this).closest('.cc-color-picker-wrapper');
        wrapper.find('.cc-color-input-hidden').val(defaultColor).trigger('input');
    });

    // --- Color Presets ---
    $('.cc-preset-item').on('click', function() {
        const color = $(this).data('color');
        const primaryWrapper = $('#cc_primary_color').closest('.cc-color-picker-wrapper');
        primaryWrapper.find('.cc-color-input-hidden').val(color).trigger('input');
    });

    function updateDashboardColor(color) {
        $('.cc-admin-dashboard').css('--cc-primary', color);
    }

    // --- Checkout Layout Manager ---
    function serializeLayout() {
        const layout = {
            left: [],
            right: []
        };

        $('#cc-layout-left .cc-sortable-item').each(function() {
            layout.left.push({
                id: $(this).data('id'),
                label: $(this).find('.cc-item-label').text(),
                enabled: $(this).find('.cc-card-visibility').is(':checked')
            });
        });

        $('#cc-layout-right .cc-sortable-item').each(function() {
            layout.right.push({
                id: $(this).data('id'),
                label: $(this).find('.cc-item-label').text(),
                enabled: $(this).find('.cc-card-visibility').is(':checked')
            });
        });

        $('#cc_checkout_layout_json').val(JSON.stringify(layout));
    }

    if ($.isFunction($.fn.sortable)) {
        $('.cc-sortable-list').sortable({
            connectWith: '.cc-sortable-list',
            handle: '.cc-drag-handle',
            placeholder: 'cc-sort-placeholder',
            update: function() {
                serializeLayout();
            }
        }).disableSelection();
    }

    $(document).on('change', '.cc-card-visibility', function() {
        serializeLayout();
    });

    // --- Store Management ---
    $('#cc-add-store-btn').on('click', function() {
        const container = $('#cc-store-items-container');
        const index = container.find('.cc-store-item').length;
        const html = `
            <div class="cc-repeatable-item cc-store-item" data-index="${index}">
                <div class="cc-item-handle">:::</div>
                <div class="cc-item-content">
                    <div class="cc-item-row">
                        <div class="cc-field-group">
                            <label>Tên cửa hàng</label>
                            <input type="text" name="cc_store_list[${index}][name]" value="" class="cc-input" placeholder="VD: Showroom Hà Nội">
                        </div>
                        <div class="cc-field-group flex-2">
                            <label>Địa chỉ cụ thể</label>
                            <input type="text" name="cc_store_list[${index}][address]" value="" class="cc-input" placeholder="Số nhà, đường, quận...">
                        </div>
                        <div class="cc-field-group">
                            <label>Hotline</label>
                            <input type="text" name="cc_store_list[${index}][hotline]" value="" class="cc-input" placeholder="09xx xxx xxx">
                        </div>
                    </div>
                </div>
                <button type="button" class="cc-item-remove-btn" title="Xóa">🗑</button>
            </div>
        `;
        container.append(html);
    });

    $(document).on('click', '.cc-item-remove-btn', function() {
        if (confirm(ccAdminParams.i18n.confirm_delete)) {
            $(this).closest('.cc-repeatable-item').fadeOut(300, function() {
                $(this).remove();
                // Optionally re-index remaining rows for safety
            });
        }
    });

    // --- Shipping Zone Management ---
    $(document).on('click', '.cc-zone-header', function(e) {
        if ($(e.target).hasClass('cc-zone-delete-btn')) return;
        $(this).next('.cc-zone-details').slideToggle(300);
    });

    $(document).on('click', '.cc-zone-toggle-btn', function(e) {
        e.stopPropagation();
        $(this).closest('.cc-zone-header').next('.cc-zone-details').slideToggle(300);
    });

    $('#cc-add-zone-btn').on('click', function() {
        const container = $('#cc-shipping-zones-container');
        const index = container.find('.cc-zone-box').length;
        
        // Clone an existing zone or use a template (simplified clone here)
        // For production, a script template is better, but this works for now.
        const firstZone = container.find('.cc-zone-box').first();
        let newZone;
        
        if (firstZone.length > 0) {
            newZone = firstZone.clone();
            newZone.attr('data-index', index);
            newZone.find('input').val('').prop('checked', false);
            newZone.find('.cc-province-tags').html('<span class="cc-no-provinces">Chưa có tỉnh nào được chọn</span>');
            newZone.find('.cc-zone-title').text('Khu vực mới');
            newZone.find('.cc-zone-badge').text('Miễn phí');
            newZone.find('.cc-zone-details').hide();
            
            // Fix input names
            newZone.find('[name*="cc_shipping_zones[0]"]').each(function() {
                const name = $(this).attr('name').replace('[0]', `[${index}]`);
                $(this).attr('name', name);
            });
        }
        
        if (newZone) container.append(newZone);
    });

    $(document).on('click', '.cc-zone-delete-btn', function(e) {
        e.stopPropagation();
        if (confirm(ccAdminParams.i18n.confirm_delete)) {
            $(this).closest('.cc-zone-box').fadeOut(300, function() { $(this).remove(); });
        }
    });

    // Sync zone title and badge
    $(document).on('input', '.cc-zone-name-sync', function() {
        const val = $(this).val() || 'Khu vực chưa đặt tên';
        $(this).closest('.cc-zone-box').find('.cc-zone-title').text(val);
    });

    $(document).on('input', '.cc-zone-fee-sync', function() {
        const rawVal = $(this).val().replace(/[^0-9]/g, '');
        const text = rawVal ? new Intl.NumberFormat('vi-VN').format(rawVal) + 'đ' : 'Miễn phí';
        $(this).closest('.cc-zone-box').find('.cc-zone-badge').text(text);
    });

    // --- Dynamic Number Formatting (Dots) ---
    function formatNumberWithDots(val) {
        val = val.replace(/[^0-9]/g, '');
        if (!val) return '';
        return parseInt(val, 10).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
    }

    $(document).on('input', '.cc-format-number', function(e) {
        let cursorPos = this.selectionStart;
        const originalLength = this.value.length;
        
        this.value = formatNumberWithDots(this.value);
        
        const newLength = this.value.length;
        cursorPos = cursorPos + (newLength - originalLength);
        this.setSelectionRange(cursorPos, cursorPos);
    });

    // Strip formatting right before saving
    $('form').on('submit', function() {
        $(this).find('.cc-format-number').each(function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    });

    // --- Province Modal Logic ---
    let activeZoneContext = null;

    $(document).on('click', '.cc-add-prov-tag-btn, .cc-province-tags', function() {
        activeZoneContext = $(this).closest('.cc-province-selection');
        openProvinceModal();
    });

    function openProvinceModal() {
        const modal = $('#cc-province-modal');
        modal.css('display', 'flex');
        
        // Reset modal state from context
        modal.find('input[type="checkbox"]').prop('checked', false);
        activeZoneContext.find('.cc-hidden-checks input:checked').each(function() {
            const code = $(this).val();
            modal.find(`.cc-province-checkbox-item input[data-code="${code}"]`).prop('checked', true);
        });
    }

    $('.cc-modal-close').on('click', function() {
        $('#cc-province-modal').hide();
    });

    $('.cc-modal-select-all').on('click', function() {
        const checkboxes = $('.cc-province-checkbox-item:visible input');
        const allChecked = checkboxes.length === checkboxes.filter(':checked').length;
        checkboxes.prop('checked', !allChecked);
    });

    $('#cc-province-search').on('input', function() {
        const q = $(this).val().toLowerCase();
        $('.cc-province-checkbox-item').each(function() {
            const text = $(this).text().toLowerCase();
            $(this).toggle(text.includes(q));
        });
    });

    $('.cc-modal-apply').on('click', function() {
        if (!activeZoneContext) return;
        
        const modal = $('#cc-province-modal');
        const selected = modal.find('input:checked');
        const tagsContainer = activeZoneContext.find('.cc-province-tags');
        const hiddenContainer = activeZoneContext.find('.cc-hidden-checks');
        
        tagsContainer.empty();
        hiddenContainer.find('input').prop('checked', false);
        
        if (selected.length === 0) {
            tagsContainer.html('<span class="cc-no-provinces">Chưa có tỉnh nào được chọn</span>');
        } else {
            selected.each(function() {
                const code = $(this).data('code');
                const name = $(this).data('name');
                
                tagsContainer.append(`<span class="cc-prov-tag" data-code="${code}">${name}<i class="cc-tag-remove">×</i></span>`);
                hiddenContainer.find(`input[value="${code}"]`).prop('checked', true);
            });
        }
        
        $('#cc-province-modal').hide();
    });

    $(document).on('click', '.cc-tag-remove', function(e) {
        e.stopPropagation();
        const tag = $(this).parent();
        const code = tag.data('code');
        const context = $(this).closest('.cc-province-selection');
        
        context.find(`.cc-hidden-checks input[value="${code}"]`).prop('checked', false);
        tag.remove();
        
        if (context.find('.cc-prov-tag').length === 0) {
            context.find('.cc-province-tags').html('<span class="cc-no-provinces">Chưa có tỉnh nào được chọn</span>');
        }
    });

    // --- Media Upload Logic ---
    let frame;
    $(document).on('click', '.cc-upload-btn', function(e) {
        e.preventDefault();
        const btn = $(this);
        const targetInput = $(btn.data('target'));
        const previewEl = $(btn.data('preview'));
        const removeBtn = btn.siblings('.cc-remove-media');

        if (frame) { frame.open(); return; }

        frame = wp.media({
            title: ccAdminParams.i18n.select_image,
            button: { text: ccAdminParams.i18n.use_image },
            multiple: false
        });

        frame.on('select', function() {
            const attachment = frame.state().get('selection').first().toJSON();
            targetInput.val(attachment.id);
            previewEl.html(`<img src="${attachment.url}">`).addClass('has-image');
            removeBtn.show();
        });

        frame.open();
    });

    $(document).on('click', '.cc-remove-media', function() {
        const btn = $(this);
        const parent = btn.closest('.cc-media-upload');
        parent.find('input[type="hidden"]').val('');
        parent.find('.cc-image-preview').html('<div class="cc-placeholder">No Image</div>').removeClass('has-image');
        btn.hide();
    });

    // --- Telegram test (Integrations tab) ---
    $(document).on('click', '#cc-telegram-test-btn', function() {
        const $btn = $(this);
        const $result = $('#cc-telegram-test-result');
        $btn.prop('disabled', true);
        $result.text('Đang gửi…').css('color', '#64748b');

        $.post(ccAdminParams.ajax_url, {
            action: 'cc_telegram_test',
            nonce: ccAdminParams.nonce,
            cc_telegram_bot_token: $('input[name="cc_telegram_bot_token"]').val(),
            cc_telegram_chat_id: $('input[name="cc_telegram_chat_id"]').val()
        }).done(function(res) {
            if (res && res.success) {
                $result.text('Đã gửi thành công.').css('color', '#15803d');
            } else {
                const msg = (res && res.data && res.data.message) ? res.data.message : 'Gửi thất bại.';
                $result.text(msg).css('color', '#b91c1c');
            }
        }).fail(function() {
            $result.text('Lỗi kết nối.').css('color', '#b91c1c');
        }).always(function() {
            $btn.prop('disabled', false);
        });
    });

    // --- Cart Settings Toggle ---
    $(document).on('change', 'input[name="cc_cart_icon_type"]', function() {
        const val = $(this).val();
        
        // Update active class on parent labels
        $('.cc-icon-option').removeClass('cc-active');
        $(this).closest('.cc-icon-option').addClass('cc-active');

        if (val === 'custom') {
            $('#cc-custom-icon-settings').slideDown(200);
        } else {
            $('#cc-custom-icon-settings').slideUp(200);
        }
    });
});
