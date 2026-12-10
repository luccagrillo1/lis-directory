<?php
/**
 * Site search results page (/?s=). See includes/site-search.php.
 * The page's box searches again in place (assets/js/site-search.js); this
 * PHP render is the first paint and the no-JavaScript version.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$lis_ss_q = trim( get_search_query( false ) );
$lis_ss_r = lis_directory_site_search_run( $lis_ss_q );
get_header();
?>
<div id="primary" class="content-area primary lis-ss lis-ss-page" data-q="<?php echo esc_attr( $lis_ss_q ); ?>" data-total="<?php echo (int) $lis_ss_r['total']; ?>">
	<header class="lis-ss-head"><div class="lis-ss-wrap">
		<h1 class="lis-ss-eyebrow">Search Living in Sandpoint</h1>
		<form class="lis-ss-form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<label class="lis-ss-field">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
				<span class="lis-ss-sr">Search Living in Sandpoint</span>
				<input id="lis-ss-q" name="s" type="search" value="<?php echo esc_attr( $lis_ss_q ); ?>" placeholder="Businesses, events, jobs…" autocomplete="off" autocapitalize="none" spellcheck="false" enterkeyhint="search">
				<button type="button" class="lis-ss-clear" aria-label="Clear search"<?php echo '' === $lis_ss_q ? ' hidden' : ''; ?>>×</button>
				<button type="submit" class="lis-ss-go">Search</button>
			</label>
		</form>
		<div class="lis-ss-top" aria-live="polite"><?php echo lis_directory_site_search_head_html( $lis_ss_r ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
	</div></header>
	<div class="lis-ss-wrap lis-ss-body"><?php echo lis_directory_site_search_body_html( $lis_ss_r ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
</div>
<?php
get_footer();
