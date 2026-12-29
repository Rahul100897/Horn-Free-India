<?php
/** Dedicated CRM test view, served only by the theme route. */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main" class="section">
	<div class="container crm-test-shell">
		<p class="eyebrow">Private integration test</p>
		<h1 class="section-title">Test the CRM form</h1>
		<p class="lede">Use this separate form to check supporter registration and automatic emails.</p>
		<?php if ( current_user_can( 'edit_posts' ) ) : ?>
			<div class="crm-test-notice"><strong>This sends real emails.</strong> The CRM automatically emails the submitted address and the campaign recipients configured in the CRM. Submit only when you are ready to test.</div>
			<section class="section-dark crm-test-card" aria-labelledby="crm-form-title">
				<h2 id="crm-form-title" class="section-title">Add a test supporter</h2>
				<form id="crm-test-form" class="join-form crm-test-form" method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
					<input type="hidden" name="action" value="hfi_crm_test_submit">
					<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'hfi_crm_test' ) ); ?>">
					<input type="hidden" name="request_id" value="<?php echo esc_attr( wp_generate_uuid4() ); ?>">
					<div class="field-row">
						<div class="field"><label for="crm-name">Full Name</label><input id="crm-name" name="full_name" autocomplete="name" maxlength="200" required></div>
						<div class="field"><label for="crm-state">State</label><input id="crm-state" name="state" autocomplete="address-level1" maxlength="200" required></div>
					</div>
					<div class="field"><label for="crm-email">Email</label><input id="crm-email" name="email" type="email" autocomplete="email" maxlength="254" required></div>
					<button class="btn btn-primary btn-block" type="submit">Submit test &amp; send emails</button>
					<p class="crm-test-status" id="crm-test-status" role="status" aria-live="polite" tabindex="-1"></p>
				</form>
			</section>
			<p class="aside">This test uses the CRM’s supported fields: full name, state and email. It does not add to the homepage supporter count.</p>
			<noscript><p>Please enable JavaScript to use the test form.</p></noscript>
		<?php else : ?>
			<div class="crm-test-notice"><p>Log in with a WordPress editor or administrator account to use this test form.</p><a class="btn btn-primary" href="<?php echo esc_url( wp_login_url( home_url( '/crm-test/' ) ) ); ?>">Log in to test</a></div>
		<?php endif; ?>
	</div>
</main>
<?php get_footer(); ?>
