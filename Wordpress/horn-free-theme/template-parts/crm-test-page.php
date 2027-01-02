<?php
/** Dedicated CRM test view, served only by the theme route. */
defined( 'ABSPATH' ) || exit;
global $wp;
if ( in_array( trim( $wp->request, '/' ), array( 'crm-test/thank-you', 'thank-you' ), true ) ) {
	get_header();
	?>
	<main id="main" class="section">
		<div class="container crm-test-shell">
			<p class="eyebrow">Horn Free India</p>
			<h1 class="section-title">Thank you for adding your voice!</h1>
			<p class="lede">Together, we can make our roads calmer, safer and quieter.</p>
			<p>Help the movement grow by sharing it with friends.</p>
			<p><a class="btn btn-whatsapp" href="<?php echo esc_url( 'https://wa.me/?text=' . rawurlencode( 'Join Horn Free India for calmer, safer and quieter roads. Add your voice: ' . home_url( '/' ) ) ); ?>" target="_blank" rel="noopener">Share on WhatsApp</a></p>
			<p><a class="btn btn-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>">Back to home</a></p>
		</div>
	</main>
	<?php
	get_footer();
	return;
}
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
				<?php get_template_part( 'template-parts/crm-form' ); ?>
			</section>
			<p class="aside">IP-based suggestions are approximate and use ipwho.is. You can change the selected state. This test does not add to the homepage supporter count.</p>
			<noscript><p>Please enable JavaScript to use the test form.</p></noscript>
	</div>
</main>
<?php get_footer(); ?>
