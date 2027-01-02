<?php
/** Shared CRM form; only the homepage action affects the public supporter count. */
defined( 'ABSPATH' ) || exit;
$crm_production = is_front_page();
$crm_states = horn_free_theme_crm_test_states();
?>
<form id="crm-test-form" class="join-form crm-test-form" method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
	<input type="hidden" name="action" value="<?php echo $crm_production ? 'hfi_crm_join_submit' : 'hfi_crm_test_submit'; ?>">
	<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'hfi_crm_test' ) ); ?>">
	<input type="hidden" name="request_id" value="<?php echo esc_attr( wp_generate_uuid4() ); ?>">
	<div hidden aria-hidden="true"><label for="crm-website">Leave this field empty</label><input id="crm-website" name="website" tabindex="-1" autocomplete="off"></div>
	<div class="field-row">
		<div class="field"><label for="crm-name">Full Name</label><input id="crm-name" name="full_name" autocomplete="name" maxlength="200" required></div>
		<div class="field"><label for="crm-email">Email</label><input id="crm-email" name="email" type="email" autocomplete="email" maxlength="254" required></div>
	</div>
	<div class="field-row">
		<div class="field"><label for="crm-country">Country</label><select id="crm-country" name="country" required><option value="India" selected>India</option></select></div>
		<div class="field"><label for="crm-state">State</label><select id="crm-state" name="state" autocomplete="address-level1" aria-describedby="crm-state-help" required <?php disabled( empty( $crm_states ) ); ?>><option value="">Select state / union territory</option><?php foreach ( $crm_states as $crm_state ) : ?><option value="<?php echo esc_attr( $crm_state ); ?>"><?php echo esc_html( $crm_state ); ?></option><?php endforeach; ?></select><small id="crm-state-help"><?php echo $crm_states ? 'You can select or change your state.' : 'States are temporarily unavailable. Please reload the page.'; ?></small></div>
	</div>
	<p class="crm-test-status" id="crm-location-status" role="status" aria-live="polite"></p>
	<button class="btn btn-primary btn-block" type="submit" <?php disabled( empty( $crm_states ) ); ?>><?php echo $crm_production ? 'Join the movement' : 'Submit test &amp; send emails'; ?></button>
	<p class="crm-test-status" id="crm-test-status" role="status" aria-live="polite" tabindex="-1"></p>
	<noscript><p>Please enable JavaScript to submit this form.</p></noscript>
</form>
