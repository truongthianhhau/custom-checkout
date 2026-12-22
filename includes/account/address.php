<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Xử lý địa chỉ VN (Tỉnh/Thành, Quận/Huyện) và hiển thị
 */

// Tắt script địa chỉ mặc định của WC để tự xử lý
add_action( 'wp_enqueue_scripts', 'antigravity_disable_wc_address_scripts', 9999 );
function antigravity_disable_wc_address_scripts() {
    if ( is_account_page() || is_checkout() ) {
        wp_dequeue_script( 'wc-country-select' );
        wp_dequeue_script( 'wc-address-i18n' );
    }
}

// Xây dựng giao diện chọn địa chỉ VN (Tỉnh/Thành -> Xã/Phường) tại frontend
add_action('wp_footer', 'antigravity_build_vn_address_frontend', 999);
function antigravity_build_vn_address_frontend() {
    if ( ! is_account_page() ) return;
    
    // Path inside custom-checkout
    $tinh_thanhpho_path = CC_PLUGIN_DIR . 'includes/data/cities/tinh_thanhpho.php';
    $quan_huyen_path = CC_PLUGIN_DIR . 'includes/data/cities/quan_huyen.php';
    
    $provinces = array();
    $wards = array();
    
    if (file_exists($tinh_thanhpho_path)) {
        include $tinh_thanhpho_path;
        if (isset($tinh_thanhpho)) $provinces = $tinh_thanhpho;
    }
    if (file_exists($quan_huyen_path)) {
        include $quan_huyen_path;
        if (isset($quan_huyen)) $wards = $quan_huyen;
        
        // Get saved address data directly from PHP as a source of truth
        $user_id = get_current_user_id();
        $saved_data = array(
            'billing' => array(
                'state' => get_user_meta($user_id, 'billing_state', true),
                'city'  => get_user_meta($user_id, 'billing_city', true),
            ),
            'shipping' => array(
                'state' => get_user_meta($user_id, 'shipping_state', true),
                'city'  => get_user_meta($user_id, 'shipping_city', true),
            )
        );
    }
    
    if (empty($provinces)) return;
    ?>
    <script>
    jQuery(document).ready(function($) {
        // More global check: if there's any state or city input/select
        if ($('input[id*="_state"], select[id*="_state"], input[id*="_city"], select[id*="_city"]').length === 0) return;

        var vnProvinces = <?php echo json_encode($provinces); ?>;
        var vnWards = <?php echo json_encode($wards); ?>;
        var savedAddress = <?php echo json_encode($saved_data); ?>;

        function getProvinceIdByName(name) {
            if (!name) return '';
            var normalizedName = name.trim().toLowerCase();
            for (var id in vnProvinces) {
                if (vnProvinces[id].toLowerCase() === normalizedName || id.toLowerCase() === normalizedName) {
                    return id;
                }
            }
            return '';
        }

        function forceAddressUI() {
            ['billing', 'shipping'].forEach(function(type) {
                var stateField = $('#' + type + '_state_field');
                var cityField = $('#' + type + '_city_field');
                var addrField = $('#' + type + '_address_1_field');
                
                if (stateField.length === 0) return;

                if (cityField.length && addrField.length && stateField.nextAll().filter(cityField).length === 0) {
                    stateField.insertBefore(addrField);
                    cityField.insertBefore(addrField);
                }

                stateField.find('label').html('Tỉnh / Thành phố <abbr class="required" title="bắt buộc">*</abbr>');
                cityField.find('label').html('Xã / Phường <abbr class="required" title="bắt buộc">*</abbr>');
                
                var stateInput = $('#' + type + '_state');
                var cityInput = $('#' + type + '_city');

                // Convert State Input to Select
                if (stateInput.length && (stateInput.is('input[type="text"]') || stateInput.is('input[type="hidden"]'))) {
                    var currentVal = stateInput.val() || savedAddress[type].state || '';
                    var stateSelectHtml = '<select name="' + type + '_state" id="' + type + '_state" class="state_select" required>';
                    stateSelectHtml += '<option value="">Chọn Tỉnh/Thành phố</option>';
                    Object.keys(vnProvinces).forEach(function(key) {
                        var selected = (key === currentVal || vnProvinces[key] === currentVal) ? 'selected' : '';
                        stateSelectHtml += '<option value="' + key + '" ' + selected + '>' + vnProvinces[key] + '</option>';
                    });
                    stateSelectHtml += '</select>';
                    stateInput.replaceWith(stateSelectHtml);
                }

                // Convert City Input to Select
                if (cityInput.length && (cityInput.is('input[type="text"]') || cityInput.is('input[type="hidden"]'))) {
                    var currentVal = cityInput.val() || savedAddress[type].city || '';
                    var citySelectHtml = '<select name="' + type + '_city" id="' + type + '_city" class="city_select" required data-val="' + currentVal + '">';
                    citySelectHtml += '<option value="">Chọn Xã/Phường</option>';
                    citySelectHtml += '</select>';
                    cityInput.replaceWith(citySelectHtml);
                }
				 if ($('#' + type + '_country').length) {
                    $('#' + type + '_country').val('VN');
                }
            });
            
            if (typeof $.fn.select2 !== 'undefined') {
                $('select.state_select:not(.select2-hidden-accessible), select.city_select:not(.select2-hidden-accessible)').select2({ width: '100%' });
            }
        }

        function renderWards(type, provinceId, selectedWard) {
            var $citySelect = $('#' + type + '_city');
            if ($citySelect.length === 0) return;

            if ($citySelect.hasClass('cc-populated') && $citySelect.val() && $citySelect.find('option').length > 1 && !selectedWard) {
                return;
            }

            if (!selectedWard && savedAddress[type].city) {
                selectedWard = savedAddress[type].city;
            }

            if (provinceId && !vnWards[provinceId]) {
                provinceId = getProvinceIdByName(provinceId);
            }

            var wardsData = vnWards[provinceId] || {};
            if (Object.keys(wardsData).length === 0) {
                $citySelect.html('<option value="">Chọn Xã/Phường</option>').removeClass('cc-populated');
                return;
            }

            var html = '<option value="">Chọn Xã/Phường</option>';
            var foundMatch = false;
            
            Object.keys(wardsData).forEach(function(key) {
                var wardName = wardsData[key];
                var isSelected = (selectedWard && (
                    key.toString() === selectedWard.toString() || 
                    wardName.toLowerCase() === selectedWard.toString().toLowerCase()
                ));
                if (isSelected) foundMatch = true;
                var selectedAttr = isSelected ? 'selected' : '';
                html += '<option value="' + key + '" ' + selectedAttr + '>' + wardName + '</option>';
            });
            
            $citySelect.html(html);
            $citySelect.addClass('cc-populated');
            
            if (typeof $.fn.select2 !== 'undefined' && $citySelect.hasClass('select2-hidden-accessible')) {
                $citySelect.trigger('change.select2');
            } else {
                $citySelect.trigger('change');
            }
        }

        function initAddressFields() {
            forceAddressUI();
            ['billing', 'shipping'].forEach(function(type) {
                var $state = $('#' + type + '_state');
                var $city = $('#' + type + '_city');
                if ($state.length && $city.length) {
                    if (!$city.hasClass('cc-populated') || $city.find('option').length <= 1) {
                        var provinceId = $state.val() || savedAddress[type].state;
                        var selectedWard = $city.attr('data-val') || $city.val() || savedAddress[type].city;
                        if (provinceId) {
                            renderWards(type, provinceId, selectedWard);
                        }
                    }
                }
            });
        }

        initAddressFields();
        setTimeout(initAddressFields, 500);
        setTimeout(initAddressFields, 2000);
        
        setInterval(forceAddressUI, 3000);

        $(document).off('change', 'select[id$="_state"]').on('change', 'select[id$="_state"]', function() {
            var id = $(this).attr('id');
            var type = id.indexOf('billing') !== -1 ? 'billing' : 'shipping';
            var $city = $('#' + type + '_city');
            $city.removeClass('cc-populated').html('<option value="">Chọn Xã/Phường</option>');
            renderWards(type, $(this).val(), '');
        });
        
        $(document.body).off('updated_wc_div updated_checkout country_to_state_changed').on('updated_wc_div updated_checkout country_to_state_changed', function() {
            initAddressFields();
        });
    });
    </script>
    <?php
}

// Cấu hình danh sách Tỉnh thành cho backend
add_filter( 'woocommerce_states', 'antigravity_custom_vn_states_backend', 9999 );
function antigravity_custom_vn_states_backend( $states ) {
    $tinh_thanhpho_path = CC_PLUGIN_DIR . 'includes/data/cities/tinh_thanhpho.php';
    if (file_exists($tinh_thanhpho_path)) {
        include $tinh_thanhpho_path;
        if (isset($tinh_thanhpho)) {
            $states['VN'] = $tinh_thanhpho;
        }
    }
    return $states;
}

// Bắt buộc nhập Số điện thoại trong địa chỉ
add_filter( 'woocommerce_billing_fields', 'antigravity_require_phone_backend', 9999 );
add_filter( 'woocommerce_shipping_fields', 'antigravity_require_phone_backend', 9999 );
function antigravity_require_phone_backend( $fields ) {
    $type = (strpos(current_filter(), 'billing') !== false) ? 'billing' : 'shipping';
    if ( isset( $fields[$type . '_phone'] ) ) {
        $fields[$type . '_phone']['required'] = true;
    }
    return $fields;
}

// Định dạng hiển thị địa chỉ VN
add_filter( 'woocommerce_localisation_address_formats', 'antigravity_vn_address_display_format', 9999 );
function antigravity_vn_address_display_format( $formats ) {
    $formats['VN'] = "{name}<br>Địa chỉ: {address_1}, {city}, {state}<br>Điện thoại: {phone}";
    return $formats;
}

// Chèn số điện thoại và chuyển đổi mã ID sang tên địa chỉ khi hiển thị
add_filter( 'woocommerce_formatted_address_replacements', 'antigravity_inject_phone_to_address', 10, 2 );
function antigravity_inject_phone_to_address( $replacements, $args ) {
    $phone = '';
    if ( is_user_logged_in() ) {
        $user_id = get_current_user_id();
        if ( isset( $_GET['address'] ) && $_GET['address'] == 'shipping' ) {
            $phone = get_user_meta( $user_id, 'shipping_phone', true );
        } else {
            $phone = get_user_meta( $user_id, 'billing_phone', true );
        }
        if (empty($phone)) {
            $phone = get_user_meta( $user_id, 'billing_phone', true );
        }
    }

    $replacements['{phone}'] = $phone ? $phone : 'Chưa cập nhật';

    // Sửa thứ tự tên: Họ trước Tên (Vietnamese Style)
    if (!empty($args['first_name']) || !empty($args['last_name'])) {
        $replacements['{name}'] = trim(($args['last_name'] ?? '') . ' ' . ($args['first_name'] ?? ''));
    }
    
    if (!empty($replacements['{city}'])) {
        $raw_city = trim($replacements['{city}']);
        $quan_huyen_path = CC_PLUGIN_DIR . 'includes/data/cities/quan_huyen.php';
        if (file_exists($quan_huyen_path)) {
            include $quan_huyen_path;
            if (isset($quan_huyen)) {
                foreach ($quan_huyen as $province_id => $wards) {
                    if (isset($wards[$raw_city])) {
                        $replacements['{city}'] = $wards[$raw_city];
                        break;
                    }
                }
            }
        }
    }
    
    if (empty($replacements['{city}'])) {
        $replacements['{city}'] = '';
    }
    
    return $replacements;
}
