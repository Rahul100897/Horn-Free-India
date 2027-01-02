<?php
/** Dedicated CRM test view, served only by the theme route. */
defined( 'ABSPATH' ) || exit;
global $wp;
if ( 'crm-test/thank-you' === trim( $wp->request, '/' ) ) {
	get_header();
	?>
	<main id="main" class="section">
		<div class="container crm-test-shell">
			<p class="eyebrow">Horn Free India</p>
			<h1 class="section-title">Thank you for adding your voice!</h1>
			<p class="lede">Together, we can make our roads calmer, safer and quieter.</p>
			<p><a class="btn btn-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>">Back to home</a></p>
		</div>
	</main>
	<?php
	get_footer();
	return;
}
$crm_states = horn_free_theme_crm_test_states();
get_header();
?>
<main id="main" class="section">
	<div class="container crm-test-shell">
		<p class="eyebrow">CRM integration test</p>
		<h1 class="section-title">Test the CRM form</h1>
		<p class="lede">Use this separate form to check supporter registration and automatic emails.</p>
			<div class="crm-test-notice"><strong>This sends real emails.</strong> The CRM automatically emails the submitted address and the campaign recipients configured in the CRM. Submit only when you are ready to test.</div>
			<section class="section-dark crm-test-card" aria-labelledby="crm-form-title">
				<h2 id="crm-form-title" class="section-title">Add a test supporter</h2>
				<form id="crm-test-form" class="join-form crm-test-form" method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
					<input type="hidden" name="action" value="hfi_crm_test_submit">
					<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'hfi_crm_test' ) ); ?>">
					<input type="hidden" name="request_id" value="<?php echo esc_attr( wp_generate_uuid4() ); ?>">
					<div hidden aria-hidden="true"><label for="crm-website">Leave this field empty</label><input id="crm-website" name="website" tabindex="-1" autocomplete="off"></div>
					<div class="field-row">
						<div class="field"><label for="crm-name">Full Name</label><input id="crm-name" name="full_name" autocomplete="name" maxlength="200" required></div>
						<div class="field"><label for="crm-email">Email</label><input id="crm-email" name="email" type="email" autocomplete="email" maxlength="254" required></div>
					</div>
					<div class="field-row">
						<div class="field"><label for="crm-country">Country</label><select id="crm-country" name="country" required><option value="India" selected>India</option></select></div>
						<div class="field"><label for="crm-state">State</label><select id="crm-state" name="state" autocomplete="address-level1" aria-describedby="crm-state-help" required <?php disabled( empty( $crm_states ) ); ?>><option value="">Select state / union territory</option><?php foreach ( $crm_states as $crm_state ) : ?><option value="<?php echo esc_attr( $crm_state ); ?>"><?php echo esc_html( $crm_state ); ?></option><?php endforeach; ?></select><small id="crm-state-help"><?php echo $crm_states ? 'India — states and union territories' : 'States could not be loaded. Please reload the page to try again.'; ?></small></div>
					</div>
					<p class="crm-test-status" id="crm-location-status" role="status" aria-live="polite"></p>
					<button class="btn btn-primary btn-block" type="submit" <?php disabled( empty( $crm_states ) ); ?>>Submit test &amp; send emails</button>
					<p class="crm-test-status" id="crm-test-status" role="status" aria-live="polite" tabindex="-1"></p>
				</form>
			</section>
			<p class="aside">IP-based suggestions are approximate and use ipwho.is. You can change the selected state. This test does not add to the homepage supporter count.</p>
			<noscript><p>Please enable JavaScript to use the test form.</p></noscript>
	</div>
</main>
<?php get_footer(); ?>
