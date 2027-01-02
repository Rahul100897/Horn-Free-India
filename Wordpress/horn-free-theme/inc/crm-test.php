<?php
/** CRM supporter registration shared by the homepage and isolated test form. */

function horn_free_theme_is_crm_test() {
	global $wp;
	return isset( $wp->request ) && in_array( trim( $wp->request, '/' ), array( 'crm-test', 'crm-test/thank-you', 'thank-you' ), true );
}

/** Serve a separate test URL without creating or modifying homepage content. */
function horn_free_theme_crm_test_page() {
	if ( ! horn_free_theme_is_crm_test() ) {
		return;
	}
	global $wp_query;
	$wp_query->is_404 = false;
	$wp_query->is_home = false;
	status_header( 200 );
	nocache_headers();
	header( 'X-Robots-Tag: noindex, nofollow, noarchive', true );
	remove_action( 'wp_head', 'rel_canonical' );
	add_filter( 'pre_get_document_title', static function () {
		global $wp;
		return 'crm-test' !== trim( $wp->request, '/' ) ? 'Thank you — Horn Free India' : 'CRM integration test — Horn Free India';
	} );
	require get_template_directory() . '/template-parts/crm-test-page.php';
	exit;
}
add_action( 'template_redirect', 'horn_free_theme_crm_test_page', 0 );

function horn_free_theme_crm_test_assets() {
	if ( ! horn_free_theme_is_crm_test() && ! is_front_page() ) {
		return;
	}
	wp_add_inline_style( 'horn-free-theme-site', '
		.crm-test-shell{max-width:780px}
		.crm-test-card{padding:clamp(1.25rem,4vw,2rem);border-radius:var(--radius)}
		.crm-test-card h2{margin-top:0}
		.crm-test-notice{padding:1rem 1.2rem;border:1px solid var(--line);border-radius:10px;margin:1.5rem 0}
		.crm-test-status{margin:0;color:var(--dark-soft)}
		.crm-test-status:empty{display:none}
		.crm-test-form .field-row{align-items:start}
		.crm-test-form .field{align-content:start}
		.crm-test-form input:not([type="hidden"]),.crm-test-form select{height:52px;line-height:1.4;margin:0}
		.crm-test-form small{font-size:.78rem;line-height:1.45;color:var(--dark-soft)}
		.crm-test-form .btn{white-space:normal}
		.crm-test-form .btn:disabled{opacity:.65;cursor:wait}
	' );
	$path = get_template_directory() . '/assets/js/crm-test.js';
	wp_enqueue_script( 'horn-free-crm-test', get_template_directory_uri() . '/assets/js/crm-test.js', array(), filemtime( $path ), true );
	wp_localize_script( 'horn-free-crm-test', 'hfiCrmTest', array(
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'thankYouUrl' => home_url( is_front_page() ? '/thank-you/' : '/crm-test/thank-you/' ),
		'isProduction' => is_front_page(),
	) );
}
add_action( 'wp_enqueue_scripts', 'horn_free_theme_crm_test_assets', 20 );

/** Cache the CRM's allowed India state names for the dropdown and submission validation. */
function horn_free_theme_crm_test_states() {
	$cached = get_transient( 'hfi_crm_india_states' );
	if ( is_array( $cached ) && $cached ) {
		return $cached;
	}
	$response = wp_remote_get( 'https://hornfreeindia.advantium.in/api/states?country=India', array(
		'timeout' => 10,
		'redirection' => 0,
		'limit_response_size' => 65536,
		'headers' => array( 'Accept' => 'application/json' ),
	) );
	$body = ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response )
		? json_decode( wp_remote_retrieve_body( $response ), true ) : null;
	$states = array();
	foreach ( is_array( $body ) && isset( $body['data'] ) && is_array( $body['data'] ) ? $body['data'] : array() as $state ) {
		if ( is_string( $state ) && '' !== trim( $state ) ) {
			$states[] = sanitize_text_field( $state );
		}
	}
	$states = array_values( array_unique( $states ) );
	if ( $states ) {
		update_option( 'hfi_crm_india_states_last_good', $states, false );
		set_transient( 'hfi_crm_india_states', $states, HOUR_IN_SECONDS );
		return $states;
	}
	// A failed lookup must not disable the form or reject an otherwise valid state.
	$states = get_option( 'hfi_crm_india_states_last_good', array() );
	if ( ! is_array( $states ) || ! $states ) {
		// Canonical names verified against the CRM's India states endpoint.
		$states = array(
			'Andaman and Nicobar Islands', 'Andhra Pradesh', 'Arunachal Pradesh',
			'Assam', 'Bihar', 'Chandigarh', 'Chhattisgarh',
			'Dadra and Nagar Haveli and Daman and Diu', 'Delhi', 'Goa', 'Gujarat',
			'Haryana', 'Himachal Pradesh', 'Jammu and Kashmir', 'Jharkhand',
			'Karnataka', 'Kerala', 'Ladakh', 'Lakshadweep', 'Madhya Pradesh',
			'Maharashtra', 'Manipur', 'Meghalaya', 'Mizoram', 'Nagaland',
			'Odisha', 'Puducherry', 'Punjab', 'Rajasthan', 'Sikkim',
			'Tamil Nadu', 'Telangana', 'Tripura', 'Uttar Pradesh',
			'Uttarakhand', 'West Bengal',
		);
	}
	// Retry the API after a short backoff, using the same list for validation.
	set_transient( 'hfi_crm_india_states', $states, 5 * MINUTE_IN_SECONDS );
	return $states;
}

/** Match location-provider names to the CRM's canonical state names. */
function horn_free_theme_crm_test_match_state( $region, $states ) {
	$normalize = static function ( $value ) { return preg_replace( '/[^a-z0-9]/', '', strtolower( $value ) ); };
	$region = $normalize( $region );
	$aliases = array(
		'nationalcapitalterritoryofdelhi' => 'delhi', 'nctofdelhi' => 'delhi',
		'orissa' => 'odisha', 'pondicherry' => 'puducherry', 'uttaranchal' => 'uttarakhand',
		'dadraandnagarhaveli' => 'dadraandnagarhavelianddamananddiu',
		'damananddiu' => 'dadraandnagarhavelianddamananddiu',
	);
	$region = $aliases[ $region ] ?? $region;
	foreach ( $states as $state ) {
		if ( $region && $normalize( $state ) === $region ) {
			return $state;
		}
	}
	return '';
}

/** Approximate visitor location; never accept an arbitrary IP from request parameters. */
function horn_free_theme_crm_test_location() {
	check_ajax_referer( 'hfi_crm_test', 'nonce' );
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '';
	$fallback = array( 'country_code' => '', 'state' => '' );
	if ( ! is_string( $ip ) || ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
		wp_send_json_success( $fallback );
	}
	$key = 'hfi_crm_geo_' . substr( wp_hash( $ip ), 0, 32 );
	$location = get_transient( $key );
	if ( false === $location ) {
		$response = wp_remote_get( 'https://ipwho.is/' . rawurlencode( $ip ) . '?fields=success,country_code,region', array(
			'timeout' => 4, 'redirection' => 0, 'limit_response_size' => 8192,
			'headers' => array( 'Accept' => 'application/json' ),
		) );
		$body = ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ? json_decode( wp_remote_retrieve_body( $response ), true ) : null;
		$location = array( 'country_code' => '', 'region' => '' );
		if ( is_array( $body ) && ! empty( $body['success'] ) && isset( $body['country_code'] ) && is_string( $body['country_code'] ) && preg_match( '/^[A-Z]{2}$/', $body['country_code'] ) ) {
			$location['country_code'] = $body['country_code'];
			$location['region'] = isset( $body['region'] ) && is_string( $body['region'] ) ? sanitize_text_field( $body['region'] ) : '';
		}
		// Only coarse location is cached, under a hashed key; no raw IP is stored here.
		set_transient( $key, $location, $location['country_code'] ? 6 * HOUR_IN_SECONDS : 5 * MINUTE_IN_SECONDS );
	}
	wp_send_json_success( array(
		'country_code' => $location['country_code'],
		'state' => 'IN' === $location['country_code'] ? horn_free_theme_crm_test_match_state( $location['region'], horn_free_theme_crm_test_states() ) : '',
	) );
}
add_action( 'wp_ajax_hfi_crm_test_location', 'horn_free_theme_crm_test_location' );
add_action( 'wp_ajax_nopriv_hfi_crm_test_location', 'horn_free_theme_crm_test_location' );

/** Extract bounded plain-text validation details without exposing a raw CRM response. */
function horn_free_theme_crm_test_validation_message( $body ) {
	$details = array();
	if ( is_array( $body ) && isset( $body['errors'] ) && is_array( $body['errors'] ) ) {
		foreach ( $body['errors'] as $field => $messages ) {
			$messages = is_array( $messages ) ? $messages : array( $messages );
			array_walk_recursive( $messages, static function ( $message ) use ( &$details, $field ) {
				if ( is_string( $message ) && count( $details ) < 5 ) {
					$label = is_string( $field ) ? sanitize_text_field( $field ) . ': ' : '';
					$details[] = $label . sanitize_text_field( $message );
				}
			} );
		}
	}
	if ( ! $details && is_array( $body ) ) {
		foreach ( array( 'message', 'error' ) as $field ) {
			if ( ! empty( $body[ $field ] ) && is_string( $body[ $field ] ) ) {
				$details[] = sanitize_text_field( $body[ $field ] );
				break;
			}
		}
	}
	return $details ? substr( implode( ' ', $details ), 0, 600 ) : 'The CRM did not provide field details. Ask the CRM developer to check the validation rules or duplicate-email restriction.';
}

/** Recognize an explicit duplicate-email rejection without masking other errors. */
function horn_free_theme_crm_test_duplicate_email( $body ) {
	if ( ! is_array( $body ) ) {
		return false;
	}
	$messages = array();
	foreach ( array( 'message', 'error', 'code' ) as $field ) {
		if ( isset( $body[ $field ] ) && is_string( $body[ $field ] ) ) {
			$messages[] = $body[ $field ];
		}
	}
	if ( isset( $body['errors']['email'] ) ) {
		$email_errors = (array) $body['errors']['email'];
		array_walk_recursive( $email_errors, static function ( $message ) use ( &$messages ) {
			if ( is_string( $message ) ) {
				$messages[] = 'email ' . $message;
			}
		} );
	}
	foreach ( $messages as $message ) {
		$message = str_replace( array( '_', '-' ), ' ', strtolower( $message ) );
		if ( false !== strpos( $message, 'email' ) && preg_match( '/already.{0,40}(taken|registered|used|exists|exist)|duplicate|email.{0,30}(exists|taken|not unique)/', $message ) ) {
			return true;
		}
	}
	return false;
}

/** Mirror only CRM-confirmed homepage registrations into the existing public count. */
function horn_free_theme_crm_record_supporter( $name, $email, $state ) {
	$existing = get_posts( array(
		'post_type' => 'hfi_supporter', 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids',
		'meta_key' => '_hfi_email_hash', 'meta_value' => hash( 'sha256', strtolower( $email ) ),
	) );
	$post_id = $existing ? absint( $existing[0] ) : wp_insert_post( array(
		'post_type' => 'hfi_supporter', 'post_status' => 'publish', 'post_title' => $name . ' — India',
	), true );
	if ( is_wp_error( $post_id ) || ! $post_id ) {
		// CRM already accepted the request; never ask the visitor to resend it.
		error_log( 'Horn Free India: CRM registration accepted but local supporter count could not be saved.' );
		return;
	}
	foreach ( array(
		'_hfi_name' => $name, '_hfi_state' => $state, '_hfi_country' => 'India',
		'_hfi_country_code' => 'IN', '_hfi_email' => $email,
		'_hfi_email_hash' => hash( 'sha256', strtolower( $email ) ), '_hfi_crm_registered' => '1',
		'_hfi_email_clicked' => '1',
	) as $key => $value ) {
		update_post_meta( $post_id, $key, $value );
	}
	if ( ! get_post_meta( $post_id, '_hfi_email_clicked_at', true ) ) {
		update_post_meta( $post_id, '_hfi_email_clicked_at', current_time( 'mysql', true ) );
	}
}

/** Both actions use the same CRM validation and duplicate-submission safeguards. */
function horn_free_theme_crm_test_submit() {
	$production = in_array( current_action(), array( 'wp_ajax_hfi_crm_join_submit', 'wp_ajax_nopriv_hfi_crm_join_submit' ), true );
	check_ajax_referer( 'hfi_crm_test', 'nonce' );
	if ( ! empty( $_POST['website'] ) ) {
		wp_send_json_error( array( 'message' => 'The submission could not be accepted.' ), 400 );
	}
	$name = isset( $_POST['full_name'] ) ? sanitize_text_field( wp_unslash( $_POST['full_name'] ) ) : '';
	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$state = isset( $_POST['state'] ) ? sanitize_text_field( wp_unslash( $_POST['state'] ) ) : '';
	$country = isset( $_POST['country'] ) ? sanitize_text_field( wp_unslash( $_POST['country'] ) ) : 'India';
	$request_id = isset( $_POST['request_id'] ) ? sanitize_text_field( wp_unslash( $_POST['request_id'] ) ) : '';
	if ( ! $name || strlen( $name ) > 200 || ! $state || strlen( $state ) > 200 || ! is_email( $email ) || ! preg_match( '/^[a-f0-9-]{36}$/i', $request_id ) ) {
		wp_send_json_error( array( 'message' => 'Enter a valid full name, state and email, then try again.' ), 422 );
	}
	if ( 'India' !== $country ) {
		wp_send_json_error( array( 'message' => 'Please select a valid country from the dropdown.' ), 422 );
	}
	$states = horn_free_theme_crm_test_states();
	if ( ! $states ) {
		wp_send_json_error( array( 'message' => 'States are temporarily unavailable. Please reload the page and try again.' ), 503 );
	}
	if ( ! in_array( $state, $states, true ) ) {
		wp_send_json_error( array( 'message' => 'Please select a state or union territory from the dropdown.' ), 422 );
	}

	// A single page submission must not trigger the CRM twice, including after a timeout.
	$key = 'hfi_crm_test_' . get_current_user_id() . '_' . str_replace( '-', '', $request_id );
	if ( ! add_option( $key, time(), '', false ) ) {
		wp_send_json_error( array( 'message' => 'This submission was already attempted. Please check your inbox before trying again.', 'attempted' => true ), 409 );
	}
	// Limit public submissions without storing the visitor's raw IP address.
	$address = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	$rate_key = 'hfi_crm_rate_' . substr( wp_hash( $address ), 0, 32 );
	if ( get_transient( $rate_key ) ) {
		delete_option( $key );
		wp_send_json_error( array( 'message' => 'Please wait one minute before submitting again.', 'attempted' => false ), 429 );
	}
	set_transient( $rate_key, 1, MINUTE_IN_SECONDS );
	wp_schedule_single_event( time() + DAY_IN_SECONDS, 'hfi_crm_test_cleanup', array( $key ) );
	$response = wp_remote_post( 'https://hornfreeindia.advantium.in/api/supporters', array(
		'timeout' => 20,
		'redirection' => 0,
		'limit_response_size' => 65536,
		'headers' => array( 'Content-Type' => 'application/json', 'Accept' => 'application/json' ),
		'body' => wp_json_encode( array( 'full_name' => $name, 'email' => $email, 'state' => $state, 'country' => $country ) ),
	) );
	if ( is_wp_error( $response ) ) {
		wp_send_json_error( array( 'message' => 'We could not confirm your submission. Please check your inbox before trying again; your request may have been received.', 'attempted' => true ), 502 );
	}
	$code = wp_remote_retrieve_response_code( $response );
	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	$rejected = $code < 200 || $code >= 300 || ( is_array( $body ) && ( ( isset( $body['success'] ) && false === $body['success'] ) || ! empty( $body['error'] ) ) );
	if ( $rejected && horn_free_theme_crm_test_duplicate_email( $body ) ) {
		delete_option( $key );
		delete_transient( $rate_key );
		wp_send_json_error( array(
			'message' => 'This email is already registered. Thank you for supporting Horn Free India — you do not need to submit again.',
			'code' => 'email_exists',
			'attempted' => false,
		), 422 );
	}
	if ( 422 === $code ) {
		// A validation rejection can be corrected and explicitly submitted again.
		delete_option( $key );
		delete_transient( $rate_key );
		wp_send_json_error( array(
			'message' => 'Please check your details: ' . horn_free_theme_crm_test_validation_message( $body ),
			'attempted' => false,
		), 422 );
	}
	if ( $code < 200 || $code >= 300 || ( 204 !== $code && ! is_array( $body ) ) || ( is_array( $body ) && isset( $body['success'] ) && false === $body['success'] ) || ( is_array( $body ) && ! empty( $body['error'] ) ) ) {
		wp_send_json_error( array( 'message' => 'We could not confirm your submission. Please check your inbox before trying again.', 'attempted' => true ), 502 );
	}
	if ( $production ) {
		horn_free_theme_crm_record_supporter( $name, $email, $state );
	}
	wp_send_json_success( array( 'message' => $production ? 'Thank you for adding your voice!' : 'The CRM accepted your submission. Check the CRM record and recipient inboxes to verify the automatic emails. Email delivery is not confirmed by this page.' ) );
}
add_action( 'wp_ajax_hfi_crm_test_submit', 'horn_free_theme_crm_test_submit' );
add_action( 'wp_ajax_nopriv_hfi_crm_test_submit', 'horn_free_theme_crm_test_submit' );
add_action( 'wp_ajax_hfi_crm_join_submit', 'horn_free_theme_crm_test_submit' );
add_action( 'wp_ajax_nopriv_hfi_crm_join_submit', 'horn_free_theme_crm_test_submit' );

function horn_free_theme_crm_test_cleanup( $key ) {
	if ( is_string( $key ) && 0 === strpos( $key, 'hfi_crm_test_' ) ) {
		delete_option( $key );
	}
}
add_action( 'hfi_crm_test_cleanup', 'horn_free_theme_crm_test_cleanup' );
