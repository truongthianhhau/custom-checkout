<?php
/**
 * Sản phẩm không có giá ("Giá liên hệ").
 *
 * Sản phẩm (hoặc biến thể) để trống giá vẫn thêm được vào giỏ hàng và đặt hàng được;
 * giá hiển thị là "Liên hệ", bấm vào gọi số điện thoại hoặc mở trang liên hệ.
 * Shop báo giá cho khách sau khi nhận đơn.
 *
 * Cài đặt: WooCommerce → Cài đặt → Sản phẩm → "Sản phẩm không có giá".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CC_Contact_Price {

	const META_KEY = '_cc_contact_price';

	public function __construct() {
		add_filter( 'woocommerce_get_settings_products', array( $this, 'add_settings' ), 20, 2 );

		if ( ! self::enabled() ) {
			return;
		}

		// Cho phép mua sản phẩm / biến thể để trống giá.
		add_filter( 'woocommerce_is_purchasable', array( $this, 'is_purchasable' ), 20, 2 );
		add_filter( 'woocommerce_variation_is_purchasable', array( $this, 'is_purchasable' ), 20, 2 );
		add_filter( 'woocommerce_variation_is_visible', array( $this, 'variation_is_visible' ), 20, 4 );

		// Hiển thị "Liên hệ" thay cho giá.
		add_filter( 'woocommerce_get_price_html', array( $this, 'price_html' ), 20, 2 );
		add_filter( 'woocommerce_empty_price_html', array( $this, 'price_html' ), 20, 2 );
		add_filter( 'woocommerce_variable_empty_price_html', array( $this, 'price_html' ), 20, 2 );
		add_filter( 'woocommerce_cart_product_price', array( $this, 'cart_price_html' ), 20, 2 );
		add_filter( 'woocommerce_cart_product_subtotal', array( $this, 'cart_subtotal_html' ), 20, 3 );

		// Lời nhắc trong giỏ hàng / thanh toán, đánh dấu dòng đơn hàng.
		add_action( 'woocommerce_before_cart', array( $this, 'cart_notice' ), 5 );
		add_action( 'woocommerce_before_checkout_form', array( $this, 'cart_notice' ), 5 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'mark_order_item' ), 10, 3 );
		add_filter( 'woocommerce_order_formatted_line_subtotal', array( $this, 'order_line_subtotal' ), 20, 2 );

		add_action( 'wp_enqueue_scripts', array( $this, 'styles' ), 20 );
	}

	public static function enabled() {
		return 'yes' === get_option( 'cc_noprice_enable', 'yes' );
	}

	public static function label() {
		$label = trim( (string) get_option( 'cc_noprice_label', '' ) );
		if ( '' === $label ) {
			$label = trim( (string) get_option( 'antigravity_custom_price_text', '' ) );
		}
		return '' !== $label ? $label : 'Liên hệ';
	}

	public static function phone() {
		return trim( (string) get_option( 'cc_noprice_phone', '' ) );
	}

	public static function link() {
		return trim( (string) get_option( 'cc_noprice_link', '' ) );
	}

	/**
	 * Sản phẩm để trống giá (không tính sản phẩm biến thể cha).
	 */
	public static function is_contact_price( $product ) {
		if ( ! $product instanceof WC_Product || $product->is_type( array( 'variable', 'grouped', 'external' ) ) ) {
			return false;
		}
		return '' === (string) $product->get_price();
	}

	public function is_purchasable( $purchasable, $product ) {
		if ( $purchasable || ! self::is_contact_price( $product ) || ! $product->exists() ) {
			return $purchasable;
		}
		$status = $product->get_status();
		if ( 'publish' !== $status && ! current_user_can( 'edit_post', $product->get_id() ) ) {
			return $purchasable;
		}
		if ( $product->is_type( 'variation' ) ) {
			$parent = wc_get_product( $product->get_parent_id() );
			if ( ! $parent || ( 'publish' !== $parent->get_status() && ! current_user_can( 'edit_post', $parent->get_id() ) ) ) {
				return $purchasable;
			}
		}
		return true;
	}

	public function variation_is_visible( $visible, $variation_id, $parent_id, $variation ) {
		if ( $visible || ! self::is_contact_price( $variation ) ) {
			return $visible;
		}
		return 'publish' === $variation->get_status();
	}

	/**
	 * HTML "Liên hệ": gọi điện nếu có số, mở trang liên hệ nếu có đường dẫn.
	 */
	public static function contact_html( $context = 'product' ) {
		$label = self::label();
		$phone = self::phone();
		$link  = self::link();

		if ( 'product' === $context && '' !== $phone ) {
			$tel = preg_replace( '/[^0-9+]/', '', $phone );
			return sprintf(
				'<a class="cc-contact-price" href="tel:%1$s" rel="nofollow">%2$s: %3$s</a>',
				esc_attr( $tel ),
				esc_html( $label ),
				esc_html( $phone )
			);
		}
		if ( 'product' === $context && '' !== $link ) {
			return sprintf(
				'<a class="cc-contact-price" href="%1$s">%2$s</a>',
				esc_url( $link ),
				esc_html( $label )
			);
		}
		return '<span class="cc-contact-price">' . esc_html( $label ) . '</span>';
	}

	public function price_html( $html, $product ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $html;
		}
		if ( $product instanceof WC_Product && $product->is_type( 'variable' ) ) {
			// Biến thể cha: chỉ thay khi không biến thể nào có giá.
			$prices = $product->get_variation_prices( true );
			return empty( $prices['price'] ) ? self::contact_html() : $html;
		}
		return self::is_contact_price( $product ) ? self::contact_html() : $html;
	}

	public function cart_price_html( $html, $product ) {
		return self::is_contact_price( $product ) ? self::contact_html( 'cart' ) : $html;
	}

	public function cart_subtotal_html( $html, $product, $quantity ) {
		return self::is_contact_price( $product ) ? self::contact_html( 'cart' ) : $html;
	}

	public static function cart_has_contact_items() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return false;
		}
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( isset( $item['data'] ) && self::is_contact_price( $item['data'] ) ) {
				return true;
			}
		}
		return false;
	}

	public function cart_notice() {
		if ( ! self::cart_has_contact_items() ) {
			return;
		}
		$label = self::label();
		$extra = '';
		$phone = self::phone();
		$link  = self::link();
		if ( '' !== $phone ) {
			$extra = sprintf(
				' Cần báo giá ngay, gọi <a href="tel:%1$s"><strong>%2$s</strong></a>.',
				esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ),
				esc_html( $phone )
			);
		} elseif ( '' !== $link ) {
			$extra = sprintf( ' Hoặc <a href="%s"><strong>liên hệ với shop</strong></a>.', esc_url( $link ) );
		}
		printf(
			'<div class="cc-contact-price-notice">Giỏ hàng có sản phẩm <strong>chưa có giá</strong> (%1$s). Shop sẽ liên hệ báo giá sau khi bạn đặt hàng.%2$s</div>',
			esc_html( $label ),
			$extra // Đã escape ở trên.
		);
	}

	public function mark_order_item( $item, $cart_item_key, $values ) {
		if ( isset( $values['data'] ) && self::is_contact_price( $values['data'] ) ) {
			$item->add_meta_data( self::META_KEY, 'yes', true );
			$item->add_meta_data( 'Giá', self::label(), true );
		}
	}

	public function order_line_subtotal( $subtotal, $item ) {
		if ( is_object( $item ) && method_exists( $item, 'get_meta' ) && 'yes' === $item->get_meta( self::META_KEY ) ) {
			return esc_html( self::label() );
		}
		return $subtotal;
	}

	public function styles() {
		$css = '.cc-contact-price{color:var(--cc-primary-color,#e11d48);font-weight:700;text-decoration:none;white-space:nowrap}'
			. 'a.cc-contact-price:hover{text-decoration:underline}'
			. '.cc-contact-price-notice{margin:0 0 16px;padding:12px 16px;border:1px solid #fde68a;border-radius:12px;background:#fffbeb;color:#92400e;font-size:14px;line-height:1.5}'
			. '.cc-contact-price-notice a{color:inherit;text-decoration:underline}';
		wp_register_style( 'cc-contact-price', false, array(), CC_VERSION );
		wp_enqueue_style( 'cc-contact-price' );
		wp_add_inline_style( 'cc-contact-price', $css );
	}

	/**
	 * Mục cài đặt ở WooCommerce → Cài đặt → Sản phẩm (trang chung).
	 */
	public function add_settings( $settings, $current_section ) {
		if ( '' !== $current_section ) {
			return $settings;
		}
		$settings[] = array(
			'title' => 'Sản phẩm không có giá (giá liên hệ)',
			'type'  => 'title',
			'desc'  => 'Sản phẩm để trống ô giá vẫn thêm được vào giỏ hàng và đặt hàng; giá hiển thị là "Liên hệ". Shop báo giá cho khách sau khi nhận đơn. (Custom Checkout)',
			'id'    => 'cc_noprice_options',
		);
		$settings[] = array(
			'title'   => 'Bật',
			'desc'    => 'Cho phép đặt hàng sản phẩm không có giá',
			'id'      => 'cc_noprice_enable',
			'type'    => 'checkbox',
			'default' => 'yes',
		);
		$settings[] = array(
			'title'       => 'Chữ hiển thị',
			'id'          => 'cc_noprice_label',
			'type'        => 'text',
			'default'     => 'Liên hệ',
			'placeholder' => 'Liên hệ',
		);
		$settings[] = array(
			'title'       => 'Số điện thoại',
			'desc'        => 'Có số thì bấm "Liên hệ" sẽ gọi điện. Để trống nếu muốn dẫn sang trang liên hệ.',
			'desc_tip'    => true,
			'id'          => 'cc_noprice_phone',
			'type'        => 'text',
			'placeholder' => '0909 123 456',
		);
		$settings[] = array(
			'title'       => 'Đường dẫn trang liên hệ',
			'desc'        => 'Dùng khi không nhập số điện thoại, ví dụ /lien-he/.',
			'desc_tip'    => true,
			'id'          => 'cc_noprice_link',
			'type'        => 'text',
			'placeholder' => home_url( '/lien-he/' ),
		);
		$settings[] = array(
			'type' => 'sectionend',
			'id'   => 'cc_noprice_options',
		);
		return $settings;
	}
}

new CC_Contact_Price();
