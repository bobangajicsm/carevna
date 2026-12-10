<?php
/**
 * Naplata: polja forme, dostava, pouzeće i poruka za poklon karticu.
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

/* ===================== Polja ===================== */

/*
 * Polja adrese. Isti niz koristi i Woo JS za lokalizaciju po državi,
 * pa se nazivi i obaveznost podešavaju ovde, a ne samo u formi naplate.
 */
add_filter(
	'woocommerce_default_address_fields',
	static function ( $fields ) {
		unset( $fields['company'], $fields['address_2'], $fields['state'], $fields['last_name'] );

		$fields['phone'] = array_merge(
			$fields['phone'] ?? array(),
			array(
				'label'        => 'Telefon',
				'type'         => 'tel',
				'required'     => true,
				'class'        => array( 'form-row-first' ),
				'validate'     => array( 'phone' ),
				'autocomplete' => 'tel',
				'priority'     => 10,
				'placeholder'  => '06x xxx xxxx',
				'carevna_hint' => 'Kurir te zove pre dostave.',
			)
		);
		$fields['first_name'] = array_merge(
			$fields['first_name'],
			array(
				'label'        => 'Ime i prezime',
				'required'     => true,
				'class'        => array( 'form-row-wide' ),
				'autocomplete' => 'name',
				'priority'     => 30,
			)
		);
		$fields['address_1'] = array_merge(
			$fields['address_1'],
			array(
				'label'        => 'Ulica i broj',
				'placeholder'  => '',
				'class'        => array( 'form-row-wide' ),
				'autocomplete' => 'street-address',
				'priority'     => 40,
			)
		);
		$fields['city'] = array_merge(
			$fields['city'],
			array(
				'label'       => 'Mesto',
				'placeholder' => '',
				'required'    => true,
				'class'       => array( 'form-row-first' ),
				'priority'    => 50,
			)
		);
		$fields['postcode'] = array_merge(
			$fields['postcode'],
			array(
				'label'             => 'Poštanski broj',
				'placeholder'       => '',
				'required'          => true,
				'class'             => array( 'form-row-last' ),
				'priority'          => 60,
				'custom_attributes' => array( 'inputmode' => 'numeric' ),
			)
		);
		// Prodaja je samo u Srbiji: država postoji u formi (zbog zone dostave), ali se ne vidi.
		$fields['country']['class']    = array( 'form-row-wide', 'is-hidden' );
		$fields['country']['priority'] = 90;
		return $fields;
	}
);

add_filter(
	'woocommerce_billing_fields',
	static function ( $fields ) {
		// Woo telefon za račun definiše posebno (prioritet 100), pa ga ovde vraćamo na prvo mesto.
		if ( isset( $fields['billing_phone'] ) ) {
			$fields['billing_phone'] = array_merge(
				$fields['billing_phone'],
				array(
					'label'        => 'Telefon',
					'required'     => true,
					'class'        => array( 'form-row-first' ),
					'priority'     => 10,
					'placeholder'  => '06x xxx xxxx',
					'carevna_hint' => 'Kurir te zove pre dostave.',
				)
			);
		}
		if ( isset( $fields['billing_email'] ) ) {
			$fields['billing_email'] = array_merge(
				$fields['billing_email'],
				array(
					'label'        => 'Email',
					'required'     => false,
					'class'        => array( 'form-row-last' ),
					'priority'     => 20,
					'placeholder'  => 'ime@primer.rs',
					'carevna_hint' => 'Šaljemo ti potvrdu porudžbine.',
				)
			);
		}
		return $fields;
	},
	20
);

add_filter(
	'woocommerce_checkout_fields',
	static function ( $fields ) {
		if ( isset( $fields['order']['order_comments'] ) ) {
			$fields['order']['order_comments'] = array_merge(
				$fields['order']['order_comments'],
				array(
					'type'        => 'text',
					'label'       => 'Napomena za kurira <span class="label-hint">(sprat, interfon, kad si kod kuće)</span>',
					'placeholder' => '',
					'class'       => array( 'form-row-wide', 'notes' ),
				)
			);
		}
		return $fields;
	}
);

/*
 * Kratko objašnjenje ispod polja koje se uvek vidi
 * (Woo-ov "description" se prikazuje tek na fokus).
 */
add_filter(
	'woocommerce_form_field',
	static function ( $field, $key, $args ) {
		if ( empty( $args['carevna_hint'] ) || '' === $field ) {
			return $field;
		}
		$id    = $args['id'] ?? $key;
		$hint  = sprintf( '<span class="field-hint" id="%s-hint">%s</span>', esc_attr( $id ), esc_html( $args['carevna_hint'] ) );
		$field = preg_replace( '/id="' . preg_quote( $id, '/' ) . '"/', 'id="' . esc_attr( $id ) . '" aria-describedby="' . esc_attr( $id ) . '-hint"', $field, 1 );
		$pos   = strrpos( $field, '</p>' );
		return false === $pos ? $field . $hint : substr_replace( $field, $hint . '</p>', $pos, 4 );
	},
	10,
	3
);

/*
 * "Ime i prezime" je jedno polje; u porudžbinu ide kao ime + prezime
 * (podela na poslednjem razmaku: "Ana Marija Petrović" → "Ana Marija" + "Petrović").
 */
add_filter(
	'woocommerce_checkout_posted_data',
	static function ( $data ) {
		if ( ! isset( $data['billing_first_name'] ) ) {
			return $data;
		}
		$full  = trim( (string) preg_replace( '/\s+/u', ' ', $data['billing_first_name'] ) );
		$pos   = mb_strrpos( $full, ' ' );
		$first = false === $pos ? $full : mb_substr( $full, 0, $pos );
		$last  = false === $pos ? '' : mb_substr( $full, $pos + 1 );

		$data['billing_first_name'] = $first;
		$data['billing_last_name']  = $last;
		if ( array_key_exists( 'shipping_first_name', $data ) || wc_ship_to_billing_address_only() ) {
			$data['shipping_first_name'] = $first;
			$data['shipping_last_name']  = $last;
		}
		return $data;
	}
);

// Kupcu koji se vraća polje pokazuje celo ime.
add_filter(
	'woocommerce_checkout_get_value',
	static function ( $value, $input ) {
		if ( 'billing_first_name' !== $input || ! WC()->customer ) {
			return $value;
		}
		$full = trim( WC()->customer->get_billing_first_name() . ' ' . WC()->customer->get_billing_last_name() );
		return '' !== $full ? $full : $value;
	},
	10,
	2
);

/* ===================== Poklon kartica ===================== */

/**
 * Poklon i poruka sa kartice za porudžbinu.
 *
 * @param WC_Order $order Porudžbina.
 * @return array{gift: bool, message: string}
 */
function carevna_order_gift( WC_Order $order ): array {
	return array(
		'gift'    => 'yes' === $order->get_meta( '_carevna_gift' ),
		'message' => (string) $order->get_meta( '_carevna_gift_message' ),
	);
}

/**
 * Poruka iz forme naplate (Woo je već proverio nonce).
 */
function carevna_posted_gift_message(): string {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing
	return isset( $_POST['carevna_gift_message'] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST['carevna_gift_message'] ) ) ) : '';
}

add_action(
	'woocommerce_after_checkout_validation',
	static function ( $data, $errors ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! empty( $_POST['carevna_gift'] ) && mb_strlen( carevna_posted_gift_message() ) > 200 ) {
			$errors->add( 'carevna_gift', 'Poruka na kartici može da ima najviše 200 karaktera.' );
		}
	},
	10,
	2
);

add_action(
	'woocommerce_checkout_create_order',
	static function ( WC_Order $order ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( empty( $_POST['carevna_gift'] ) ) {
			return;
		}
		$order->update_meta_data( '_carevna_gift', 'yes' );
		$message = carevna_posted_gift_message();
		if ( '' !== $message ) {
			$order->update_meta_data( '_carevna_gift_message', mb_substr( $message, 0, 200 ) );
		}
	}
);

// Admin: vidi se odmah ispod adrese za dostavu.
add_action(
	'woocommerce_admin_order_data_after_shipping_address',
	static function ( $order ) {
		$gift = carevna_order_gift( $order );
		if ( ! $gift['gift'] ) {
			return;
		}
		echo '<p><strong>Poklon:</strong> da';
		if ( '' !== $gift['message'] ) {
			echo '<br><strong>Poruka na kartici:</strong> ' . nl2br( esc_html( $gift['message'] ) );
		}
		echo '</p>';
	}
);

// Mejlovi (kupcu i prodavnici).
add_filter(
	'woocommerce_email_order_meta_fields',
	static function ( $fields, $sent_to_admin, $order ) {
		if ( ! $order instanceof WC_Order ) {
			return $fields;
		}
		$gift = carevna_order_gift( $order );
		if ( $gift['gift'] ) {
			$fields['carevna_gift'] = array(
				'label' => 'Poruka na kartici',
				'value' => '' !== $gift['message'] ? $gift['message'] : 'Poklon, bez poruke',
			);
		}
		return $fields;
	},
	10,
	3
);

/* ===================== Dostava ===================== */

// Kad je dostava besplatna, kurirsku sa cenom ne nudimo.
add_filter(
	'woocommerce_package_rates',
	static function ( $rates ) {
		$free = array_filter( $rates, static fn( $rate ) => 'free_shipping' === $rate->get_method_id() );
		return $free ? $free : $rates;
	},
	100
);

/**
 * Iznos od kog je dostava besplatna (iz Woo zone dostave), 0 ako nije podešen.
 */
function carevna_free_shipping_min(): float {
	$cached = get_transient( 'carevna_free_min' );
	if ( false !== $cached ) {
		return (float) $cached;
	}
	$min = 0.0;
	if ( class_exists( 'WC_Shipping_Zones' ) ) {
		foreach ( WC_Shipping_Zones::get_zones() as $zone ) {
			foreach ( $zone['shipping_methods'] as $method ) {
				if ( 'free_shipping' !== $method->id || 'yes' !== $method->enabled ) {
					continue;
				}
				if ( ! in_array( $method->requires, array( 'min_amount', 'either' ), true ) ) {
					continue;
				}
				$amount = (float) $method->min_amount;
				if ( $amount > 0 && ( 0.0 === $min || $amount < $min ) ) {
					$min = $amount;
				}
			}
		}
	}
	set_transient( 'carevna_free_min', (string) $min, DAY_IN_SECONDS );
	return $min;
}

/**
 * Cena kurirske dostave (prva uključena "Fiksna cena" u zonama), 0 ako nije podešena.
 */
function carevna_flat_shipping_cost(): float {
	$cached = get_transient( 'carevna_flat_cost' );
	if ( false !== $cached ) {
		return (float) $cached;
	}
	$cost = 0.0;
	if ( class_exists( 'WC_Shipping_Zones' ) ) {
		foreach ( WC_Shipping_Zones::get_zones() as $zone ) {
			foreach ( $zone['shipping_methods'] as $method ) {
				if ( 'flat_rate' === $method->id && 'yes' === $method->enabled ) {
					$cost = (float) preg_replace( '/[^\d.]/', '', str_replace( ',', '.', (string) $method->get_option( 'cost' ) ) );
					break 2;
				}
			}
		}
	}
	set_transient( 'carevna_flat_cost', (string) $cost, DAY_IN_SECONDS );
	return $cost;
}

/**
 * Briše keš iznosa za dostavu.
 */
function carevna_flush_free_min(): void {
	delete_transient( 'carevna_free_min' );
	delete_transient( 'carevna_flat_cost' );
}
add_action( 'woocommerce_shipping_zone_method_added', 'carevna_flush_free_min' );
add_action( 'woocommerce_shipping_zone_method_deleted', 'carevna_flush_free_min' );
add_action( 'woocommerce_shipping_zone_method_status_toggled', 'carevna_flush_free_min' );
add_action( 'woocommerce_delete_shipping_zone', 'carevna_flush_free_min' );
add_action(
	'updated_option',
	static function ( $option ) {
		if ( 0 === strpos( $option, 'woocommerce_free_shipping_' ) || 0 === strpos( $option, 'woocommerce_flat_rate_' ) ) {
			carevna_flush_free_min();
		}
	}
);
add_action(
	'added_option',
	static function ( $option ) {
		if ( 0 === strpos( $option, 'woocommerce_free_shipping_' ) || 0 === strpos( $option, 'woocommerce_flat_rate_' ) ) {
			carevna_flush_free_min();
		}
	}
);

/* ===================== Postavka prodavnice ===================== */

/**
 * Podešavanja Woo-a za naplatu, dostavu i pouzeće.
 * Zonu dostave i pouzeće pravi samo prvi put, da ne pregazi kasnije izmene u adminu.
 */
function carevna_setup_store(): array {
	$log = array();

	$options = array(
		'woocommerce_allowed_countries'                     => 'specific',
		'woocommerce_specific_allowed_countries'            => array( 'RS' ),
		'woocommerce_ship_to_countries'                     => '',
		'woocommerce_ship_to_destination'                   => 'billing_only',
		'woocommerce_calc_taxes'                            => 'no',
		'woocommerce_enable_coupons'                        => 'no',
		'woocommerce_enable_guest_checkout'                 => 'yes',
		'woocommerce_enable_checkout_login_reminder'        => 'no',
		'woocommerce_enable_signup_and_login_from_checkout' => 'no',
		'woocommerce_enable_shipping_calc'                  => 'no',
		'woocommerce_shipping_cost_requires_address'        => 'no',
		'woocommerce_checkout_phone_field'                  => 'required',
		'woocommerce_checkout_company_field'                => 'hidden',
		'woocommerce_checkout_address_2_field'              => 'hidden',
		'woocommerce_checkout_privacy_policy_text'          => '',
		'woocommerce_cart_redirect_after_add'               => 'no',
		'woocommerce_enable_ajax_add_to_cart'               => 'yes',
	);
	foreach ( $options as $key => $value ) {
		update_option( $key, $value );
	}
	$log[] = 'Naplata: bez registracije, bez kupona, samo Srbija, dostava na adresu kupca';

	// Pravne strane (tekst stiže pre puštanja sajta).
	$legal = array(
		'uslovi-kupovine'      => array( 'Uslovi kupovine', 'woocommerce_terms_page_id' ),
		'politika-privatnosti' => array( 'Politika privatnosti', 'wp_page_for_privacy_policy' ),
	);
	foreach ( $legal as $slug => $page ) {
		$existing = get_page_by_path( $slug );
		$id       = $existing ? $existing->ID : wp_insert_post(
			array(
				'post_title'   => $page[0],
				'post_name'    => $slug,
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_content' => '<p>[Tekst stiže pre puštanja sajta.]</p>',
				'meta_input'   => array( '_carevna_setup' => 1 ),
			)
		);
		update_option( $page[1], (int) $id );
	}
	$log[] = 'Strane: uslovi-kupovine, politika-privatnosti';

	// Zona "Srbija": kurirska služba i besplatna dostava od iznosa.
	$zone_id = 0;
	foreach ( WC_Shipping_Zones::get_zones() as $zone ) {
		if ( 'Srbija' === $zone['zone_name'] ) {
			$zone_id = (int) $zone['id'];
		}
	}
	if ( ! $zone_id ) {
		$zone = new WC_Shipping_Zone();
		$zone->set_zone_name( 'Srbija' );
		$zone->set_zone_order( 0 );
		$zone->add_location( 'RS', 'country' );
		$zone->save();

		$flat = $zone->add_shipping_method( 'flat_rate' );
		update_option(
			'woocommerce_flat_rate_' . $flat . '_settings',
			array(
				'title'      => 'BEX kurirska služba',
				'tax_status' => 'none',
				'cost'       => '450',
			)
		);
		$free = $zone->add_shipping_method( 'free_shipping' );
		update_option(
			'woocommerce_free_shipping_' . $free . '_settings',
			array(
				'title'            => 'Besplatna dostava (BEX)',
				'requires'         => 'min_amount',
				'min_amount'       => '4000',
				'ignore_discounts' => 'no',
			)
		);
		$log[] = 'Dostava: zona Srbija, BEX 450 din, besplatno od 4.000 din';
	} else {
		$log[] = 'Dostava: zona Srbija već postoji, nije menjana';
	}
	carevna_flush_free_min();

	// Plaćanje pouzećem.
	$cod = get_option( 'woocommerce_cod_settings', array() );
	if ( empty( $cod['enabled'] ) || 'yes' !== $cod['enabled'] ) {
		update_option(
			'woocommerce_cod_settings',
			array(
				'enabled'            => 'yes',
				'title'              => 'Plaćanje pouzećem',
				'description'        => 'Plaćaš kuriru kad paket stigne. Ništa unapred.',
				'instructions'       => 'Plaćaš kuriru kad paket stigne.',
				'enable_for_methods' => array(),
				'enable_for_virtual' => 'yes',
			)
		);
		$log[] = 'Plaćanje: pouzećem uključeno';
	}
	update_option( 'woocommerce_gateway_order', array( 'cod' => 0 ) );

	return $log;
}

/**
 * Dostava preko BEX-a (dec 2026): kupac ispod 4.000 din plaća 450 din (BEX 374 din do 0,5 kg + 75 din za otkupninu),
 * od 4.000 din je besplatno. Rok 2–3 radna dana. Proizvodi kojih nema na stanju se ne prikazuju u katalogu.
 * Pokreće se jednom, posle deploya.
 */
function carevna_store_migrate_bex(): void {
	if ( (int) get_option( 'carevna_store_v' ) >= 2 || ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	foreach ( WC_Shipping_Zones::get_zones() as $zone ) {
		if ( 'Srbija' !== $zone['zone_name'] ) {
			continue;
		}
		foreach ( $zone['shipping_methods'] as $method ) {
			$option   = 'woocommerce_' . $method->id . '_' . $method->instance_id . '_settings';
			$settings = (array) get_option( $option, array() );
			if ( 'flat_rate' === $method->id ) {
				$settings['title'] = 'BEX kurirska služba';
				$settings['cost']  = '450';
			} elseif ( 'free_shipping' === $method->id ) {
				$settings['title']      = 'Besplatna dostava (BEX)';
				$settings['requires']   = 'min_amount';
				$settings['min_amount'] = '4000';
			}
			update_option( $option, $settings );
		}
	}
	carevna_flush_free_min();
	if ( '' === trim( (string) get_theme_mod( 'carevna_delivery_time', '' ) ) ) {
		set_theme_mod( 'carevna_delivery_time', '2–3 radna dana' );
	}
	$page = get_page_by_path( 'dostava-i-placanje' );
	if ( $page && false !== strpos( $page->post_content, '[NAZIV KURIRSKE SLUŽBE]' ) ) {
		wp_update_post(
			array(
				'ID'           => $page->ID,
				'post_content' => str_replace( '[NAZIV KURIRSKE SLUŽBE]', 'BEX', $page->post_content ),
			)
		);
	}
	update_option( 'woocommerce_hide_out_of_stock_items', 'yes' );
	update_option( 'carevna_store_v', 2 );
}
add_action( 'admin_init', 'carevna_store_migrate_bex' );
