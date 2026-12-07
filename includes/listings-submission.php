<?php
/**
 * Front-end listing submission: [lis_listing_submit] shortcode +
 * admin-post.php handler. Same pattern as includes/submission.php (the
 * Vendor Showcase submission form) — requires a WordPress account,
 * honeypot + nonce, real server-side upload validation.
 *
 * Unlike the vendor form, this doesn't need a custom '_lis_pv_status'-style
 * workflow meta: `lis_listing` has no "one active per category" concept to
 * enforce, so submissions land as native WordPress `pending` post status —
 * an editor reviews and clicks Publish in the normal admin editor.
 *
 * v0.15.0 shipped with a deliberately minimal field set (one photo, no
 * hours/features) to keep the form short. Widened in v0.15.1 to cover
 * business hours and features too, on request — those are real parts of a
 * listing, not admin-only follow-ups, once the form exists at all.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LIS_DIRECTORY_SUBMIT_MAX_PHOTOS', 6 );

add_shortcode( 'lis_listing_submit', 'lis_directory_render_listing_submission_form_shortcode' );
add_action( 'admin_post_lis_directory_submit_listing', 'lis_directory_handle_listing_submission' );

/**
 * Shared by both [lis_listing_submit] and [lis_listing_edit] — loads the
 * Maps JavaScript API with the `places` library and this plugin's own
 * autocomplete script (assets/js/listing-places-autocomplete.js), which
 * binds to #lis_listing_business_name and auto-fills address/phone/
 * website/hours from Google's Place Details when a real business is
 * picked. No-op if no Maps API key is configured yet (Settings > LIS
 * Directory Settings) — same key already used for the single-listing and
 * archive maps, so nothing new to set up if that's already there.
 */
function lis_directory_enqueue_places_autocomplete() {
	$maps_api_key = get_option( 'lis_directory_google_maps_api_key' );
	if ( ! $maps_api_key ) {
		return;
	}
	wp_enqueue_script( 'lis-directory-listing-places-autocomplete', LIS_DIRECTORY_URL . 'assets/js/listing-places-autocomplete.js', array(), LIS_DIRECTORY_VERSION, true );
	wp_enqueue_script(
		'lis-directory-google-maps-places',
		'https://maps.googleapis.com/maps/api/js?key=' . rawurlencode( $maps_api_key ) . '&libraries=places&callback=lisDirectoryInitPlacesAutocomplete&loading=async',
		array( 'lis-directory-listing-places-autocomplete' ),
		null,
		true
	);
}

function lis_directory_render_listing_submission_form_shortcode() {
	wp_enqueue_style( 'lis-directory-listings', LIS_DIRECTORY_URL . 'assets/css/listings.css', array(), LIS_DIRECTORY_VERSION );
	wp_enqueue_script( 'lis-directory-listing-photos', LIS_DIRECTORY_URL . 'assets/js/listing-photos.js', array(), LIS_DIRECTORY_VERSION, true );
	wp_enqueue_script( 'lis-directory-listing-form-wizard', LIS_DIRECTORY_URL . 'assets/js/listing-form-wizard.js', array(), LIS_DIRECTORY_VERSION, true );
	lis_directory_enqueue_places_autocomplete();

	// 0.76.0: a free listing link (?lis_gift= or the cookie it leaves).
	$gift = function_exists( 'lis_directory_free_gift_current' ) ? lis_directory_free_gift_current() : null;

	if ( ! is_user_logged_in() ) {
		ob_start();
		if ( $gift ) {
			echo lis_directory_free_gift_banner_html( $gift, false ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
		}
		?>
		<p class="lis-listing-submit-login-required">
			You need an account to submit a listing.
			<a href="<?php echo esc_url( wp_login_url( $gift ? add_query_arg( 'lis_gift', $gift['token'], get_permalink() ) : get_permalink() ) ); ?>">Log in</a>
			or <a href="<?php echo esc_url( wp_registration_url() ); ?>">register</a> first.
		</p>
		<?php
		return ob_get_clean();
	}

	// 0.54.0: new accounts confirm their email before submitting (includes/account-security.php).
	if ( function_exists( 'lis_account_email_confirmed' ) && ! lis_account_email_confirmed() ) {
		return ( $gift ? lis_directory_free_gift_banner_html( $gift, 'confirm' ) : '' ) . lis_account_confirm_notice_html( 'a listing' );
	}

	$current_url  = remove_query_arg( array( 'lis_listing_submitted', 'lis_listing_error', 'lis_listing_draft_saved' ) );
	$current_user = wp_get_current_user();
	$cat_terms    = get_terms( array( 'taxonomy' => 'lis_listing_category', 'hide_empty' => false ) );
	$feature_terms = lis_directory_get_public_feature_terms();

	ob_start();

	// 0.76.0: redeemed a free listing link — it's already live.
	if ( ! empty( $_GET['lis_free_listing'] ) && function_exists( 'lis_directory_free_gift_done_html' ) ) {
		$done = lis_directory_free_gift_done_html( absint( $_GET['lis_free_listing'] ) );
		if ( '' !== $done ) {
			echo $done; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
			return ob_get_clean();
		}
	}

	// On a successful submit we land here via a redirect (?lis_listing_submitted=1).
	// Show a dedicated thank-you screen instead of the form — not a banner
	// sitting on top of the still-present wizard — and stop here.
	if ( isset( $_GET['lis_listing_submitted'] ) ) {
		?>
		<div class="lis-listing-thankyou">
			<div class="lis-listing-thankyou-icon" aria-hidden="true">
				<svg viewBox="0 0 52 52" width="56" height="56" role="img"><circle cx="26" cy="26" r="24" fill="none" stroke="currentColor" stroke-width="2.5" opacity="0.35"/><path fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" d="M16 27.5l7 7 14-16"/></svg>
			</div>
			<h2 class="lis-listing-thankyou-title">Thanks — your listing is in!</h2>
			<p class="lis-listing-thankyou-text">We've received your submission and it's in the review queue. We'll publish it as soon as it's approved — you can check its status any time from your dashboard.</p>
			<div class="lis-listing-thankyou-actions">
				<a class="lis-listing-thankyou-btn" href="<?php echo esc_url( $current_url ); ?>">Submit another listing</a>
				<a class="lis-listing-thankyou-btn lis-listing-thankyou-btn--ghost" href="<?php echo esc_url( get_post_type_archive_link( 'lis_listing' ) ); ?>">Browse the directory</a>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	// Landed here after "Save & finish later" (?lis_listing_draft_saved=<draft id>).
	if ( ! empty( $_GET['lis_listing_draft_saved'] ) ) {
		$draft_id  = absint( wp_unslash( $_GET['lis_listing_draft_saved'] ) );
		$draft     = $draft_id ? get_post( $draft_id ) : null;
		$is_mine   = $draft && 'lis_listing' === $draft->post_type && (int) $draft->post_author === get_current_user_id();
		$resume_url = ( $is_mine && function_exists( 'lis_directory_get_listing_edit_url' ) ) ? lis_directory_get_listing_edit_url( $draft_id ) : '';
		?>
		<div class="lis-listing-thankyou">
			<div class="lis-listing-thankyou-icon" aria-hidden="true">
				<svg viewBox="0 0 52 52" width="56" height="56" role="img"><circle cx="26" cy="26" r="24" fill="none" stroke="currentColor" stroke-width="2.5" opacity="0.35"/><path fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" d="M16 27.5l7 7 14-16"/></svg>
			</div>
			<h2 class="lis-listing-thankyou-title">Draft saved</h2>
			<p class="lis-listing-thankyou-text">We've saved your progress. Come back any time to finish and submit it — nothing goes live until you do. You'll also find it in your dashboard.</p>
			<div class="lis-listing-thankyou-actions">
				<?php if ( $resume_url ) : ?>
					<a class="lis-listing-thankyou-btn" href="<?php echo esc_url( $resume_url ); ?>">Continue editing</a>
				<?php endif; ?>
				<a class="lis-listing-thankyou-btn lis-listing-thankyou-btn--ghost" href="<?php echo esc_url( $current_url ); ?>">Start another listing</a>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	if ( ! empty( $_GET['lis_listing_error'] ) ) {
		$error_keys = array_map( 'sanitize_key', explode( ',', wp_unslash( $_GET['lis_listing_error'] ) ) );
		?>
		<div class="lis-listing-submit-errors">
			<p>Please fix the following:</p>
			<ul>
				<?php foreach ( $error_keys as $key ) : ?>
					<li><?php echo esc_html( lis_directory_listing_submission_error_message( $key ) ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}

	if ( is_wp_error( $cat_terms ) || empty( $cat_terms ) ) {
		echo lis_directory_card_admin_hint( 'No listing categories exist yet — create some under LIS Listings > Categories before showing this form.' ); // phpcs:ignore -- escaped inside helper.
		return ob_get_clean();
	}
	?>
	<?php
	if ( $gift ) {
		echo lis_directory_free_gift_banner_html( $gift ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
	}
	?>
	<form class="lis-listing-submit-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="lis_directory_submit_listing" />
		<input type="hidden" name="lis_listing_redirect_to" value="<?php echo esc_url( $current_url ); ?>" />
		<?php wp_nonce_field( 'lis_listing_submit', 'lis_listing_submit_nonce' ); ?>

		<div style="position:absolute;left:-9999px;top:-9999px;" aria-hidden="true">
			<label for="lis_listing_hp">Leave this field blank</label>
			<input type="text" id="lis_listing_hp" name="lis_listing_hp" tabindex="-1" autocomplete="off" />
		</div>

		<div class="lis-listing-draft-bar">
			<button type="submit" name="lis_listing_save_draft" value="1" class="lis-listing-draft-save" formnovalidate>Save &amp; finish later</button>
		</div>
		<script>
		( function () {
			var s = document.currentScript;
			var btn = s.previousElementSibling ? s.previousElementSibling.querySelector( '.lis-listing-draft-save' ) : null;
			if ( ! btn ) { return; }
			var form = btn.closest( 'form' );
			btn.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				if ( window.tinymce ) { window.tinymce.triggerSave(); }
				if ( ! form.querySelector( 'input[name="lis_listing_save_draft"][type="hidden"]' ) ) {
					var i = document.createElement( 'input' );
					i.type = 'hidden'; i.name = 'lis_listing_save_draft'; i.value = '1';
					form.appendChild( i );
				}
				HTMLFormElement.prototype.submit.call( form ); // native submit: skips HTML5 validation + the wizard's submit backstop.
			} );
		}() );
		</script>

		<div class="lis-listing-panel" data-panel-section="Get Started" data-panel-question="What's your business called?" data-panel-hint="Start typing to find it on Google — or just type your name and fill the rest in yourself.">
			<p>
				<label for="lis_listing_business_name" class="screen-reader-text">Business Name</label>
				<input type="text" id="lis_listing_business_name" name="lis_listing_business_name" placeholder="Start typing your business name…" autocomplete="off" required />
			</p>
		</div>

		<div class="lis-listing-panel" data-panel-section="Basics" data-panel-question="Which category fits best?">
			<p>
				<label for="lis_listing_category" class="screen-reader-text">Category</label>
				<select id="lis_listing_category" name="lis_listing_category" required>
					<option value="">— Select a category —</option>
					<?php foreach ( $cat_terms as $term ) : ?>
						<option value="<?php echo esc_attr( $term->term_id ); ?>"><?php echo esc_html( $term->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
		</div>

		<div class="lis-listing-panel" data-panel-section="Basics" data-panel-question="Tell us about your business">
			<div class="lis-listing-submit-editor">
				<label for="lis_listing_description" class="screen-reader-text">Description</label>
				<?php
				wp_editor( '', 'lis_listing_description', array(
					'textarea_name' => 'lis_listing_description',
					'textarea_rows' => 6,
					'media_buttons' => false,
					'teeny'         => true,
					'quicktags'     => true,
				) );
				?>
			</div>
		</div>

		<div class="lis-listing-panel" data-panel-section="Contact" data-panel-question="Where are you located?" data-panel-skip="1" data-google-fillable="true">
			<p>
				<label for="lis_listing_address" class="screen-reader-text">Address</label>
				<input type="text" id="lis_listing_address" name="lis_listing_address" />
			</p>
		</div>

		<div class="lis-listing-panel" data-panel-section="Contact" data-panel-question="What's your phone number?" data-panel-skip="1" data-google-fillable="true">
			<p>
				<label for="lis_listing_phone" class="screen-reader-text">Phone</label>
				<input type="text" id="lis_listing_phone" name="lis_listing_phone" />
			</p>
		</div>

		<div class="lis-listing-panel" data-panel-section="Contact" data-panel-question="What's your website?" data-panel-skip="1" data-google-fillable="true">
			<p>
				<label for="lis_listing_website" class="screen-reader-text">Website</label>
				<input type="text" inputmode="url" autocapitalize="off" spellcheck="false" pattern="\s*\S*[^\s.]\.[^\s.]\S*\s*" title="A web address, like sandpointbakery.com" autocomplete="url" id="lis_listing_website" name="lis_listing_website" placeholder="yourbusiness.com" />
			</p>
		</div>

		<div class="lis-listing-panel" data-panel-section="Contact" data-panel-question="Best email to reach you?">
			<p>
				<label for="lis_listing_email" class="screen-reader-text">Contact Email</label>
				<input type="email" id="lis_listing_email" name="lis_listing_email" value="<?php echo esc_attr( $current_user->user_email ); ?>" required />
			</p>
		</div>

		<div class="lis-listing-panel" data-panel-section="Photos &amp; Video" data-panel-question="Show off your business" data-panel-hint="At least one photo required — up to <?php echo (int) LIS_DIRECTORY_SUBMIT_MAX_PHOTOS; ?>">
			<p>
				<label for="lis_listing_photos" class="lis-listing-photos-dropzone">
					<span class="lis-listing-photos-dropzone-label">Click to choose photos, or drag them here</span>
					<span class="lis-listing-photos-dropzone-hint">PNG or JPG, up to 2MB each. Tap “Cover” on the one you want as your main photo.</span>
				</label>
				<input type="file" id="lis_listing_photos" name="lis_listing_photos[]" accept="image/png,image/jpeg" multiple required />
			</p>
			<div class="lis-listing-photos-preview" data-photos-preview data-photos-cover></div>
		</div>

		<div class="lis-listing-panel" data-panel-section="Photos &amp; Video" data-panel-question="Got a video?" data-panel-skip="1" data-panel-hint="Optional — YouTube or Vimeo link">
			<p>
				<label for="lis_listing_video_url" class="screen-reader-text">Video</label>
				<input type="text" inputmode="url" autocapitalize="off" spellcheck="false" pattern="\s*\S*[^\s.]\.[^\s.]\S*\s*" title="A web address, like sandpointbakery.com" id="lis_listing_video_url" name="lis_listing_video_url" placeholder="YouTube or Vimeo link" />
			</p>
		</div>

		<div class="lis-listing-panel" data-panel-section="Branding" data-panel-question="Add your branding" data-panel-skip="1" data-panel-hint="All optional — but they unlock where your business can appear">
			<p>
				<label for="lis_pv_tagline">Tagline <span class="lis-listing-optional">(optional)</span></label>
				<input type="text" id="lis_pv_tagline" name="lis_pv_tagline" placeholder="e.g. For all your insurance needs" />
			</p>
			<p>
				<label for="lis_pv_logo_color">Logo (transparent PNG) <span class="lis-listing-optional">(optional)</span></label>
				<input type="file" id="lis_pv_logo_color" name="lis_pv_logo_color" accept="image/png" />
				<small>A transparent PNG looks cleanest — it's recolored to black or white where needed. Without a logo, your business won't appear in the logo showcase.</small>
			</p>
			<p>
				<label for="lis_pv_business_card">Business card <span class="lis-listing-optional">(optional)</span></label>
				<input type="file" id="lis_pv_business_card" name="lis_pv_business_card" accept="image/png,image/jpeg" />
				<small>A photo/scan of your card (3.5&quot;&times;2&quot;). Without one, your business won't appear in the business-card ticker.</small>
			</p>
		</div>

		<div class="lis-listing-panel" data-panel-section="Business Hours" data-panel-question="When are you open?" data-panel-hint="Leave a day blank if closed" data-google-fillable="true">
			<p class="lis-listing-no-hours-toggle">
				<label><input type="checkbox" name="lis_listing_no_hours" value="1" /> No set hours (by appointment / not applicable)</label>
			</p>
			<div class="lis-listing-hours-wrap">
				<table class="lis-listing-submit-hours-table">
					<?php foreach ( LIS_DIRECTORY_WEEKDAYS as $day => $label ) : ?>
						<tr>
							<th><label for="lis_listing_hours_<?php echo esc_attr( $day ); ?>_open"><?php echo esc_html( $label ); ?></label></th>
							<td>
								<input type="time" id="lis_listing_hours_<?php echo esc_attr( $day ); ?>_open" name="lis_listing_hours_<?php echo esc_attr( $day ); ?>_open" />
								<span>to</span>
								<input type="time" id="lis_listing_hours_<?php echo esc_attr( $day ); ?>_close" name="lis_listing_hours_<?php echo esc_attr( $day ); ?>_close" />
							</td>
						</tr>
					<?php endforeach; ?>
				</table>
			</div>
			<script>
			( function () {
				var s = document.currentScript;
				var panel = s.closest( '.lis-listing-panel' );
				if ( ! panel ) { return; }
				var cb = panel.querySelector( 'input[name="lis_listing_no_hours"]' );
				var wrap = panel.querySelector( '.lis-listing-hours-wrap' );
				function sync() { if ( wrap ) { wrap.style.display = cb.checked ? 'none' : ''; } }
				cb.addEventListener( 'change', sync );
				sync();
			}() );
			</script>
		</div>

		<div class="lis-listing-panel" data-panel-section="Services" data-panel-question="What services do you offer?" data-panel-skip="1" data-panel-hint="One per line">
			<p>
				<label for="lis_listing_services" class="screen-reader-text">Services</label>
				<textarea id="lis_listing_services" name="lis_listing_services" rows="4" placeholder="Oil changes&#10;Tire rotation&#10;Brake inspection"></textarea>
			</p>
		</div>

		<div class="lis-listing-panel" data-panel-section="Features" data-panel-question="Any special features?" data-panel-skip="1">
			<?php if ( ! empty( $feature_terms ) ) : ?>
				<div class="lis-listing-submit-checkbox-grid">
					<?php foreach ( $feature_terms as $feature ) : ?>
						<label class="lis-listing-submit-checkbox">
							<input type="checkbox" name="lis_listing_features[]" value="<?php echo esc_attr( $feature->term_id ); ?>" />
							<?php echo esc_html( $feature->name ); ?>
						</label>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<p class="lis-listing-feature-suggest">
				<label for="lis_listing_feature_new">Don't see it? Suggest one</label>
				<input type="text" id="lis_listing_feature_new" name="lis_listing_feature_new" maxlength="40" placeholder="e.g. Rooftop seating" />
				<span class="lis-listing-feature-suggest-hint">We'll review it before it shows publicly.</span>
			</p>
		</div>

		<div class="lis-listing-panel" data-panel-section="Social Media" data-panel-question="Where can people follow you?" data-panel-skip="1" data-panel-hint="All optional">
			<p>
				<label for="lis_listing_facebook">Facebook</label>
				<input type="text" inputmode="url" autocapitalize="off" spellcheck="false" pattern="\s*\S*[^\s.]\.[^\s.]\S*\s*" title="A web address, like sandpointbakery.com" id="lis_listing_facebook" name="lis_listing_facebook" placeholder="facebook.com/..." />
			</p>
			<p>
				<label for="lis_listing_instagram">Instagram</label>
				<input type="text" inputmode="url" autocapitalize="off" spellcheck="false" pattern="\s*\S*[^\s.]\.[^\s.]\S*\s*" title="A web address, like sandpointbakery.com" id="lis_listing_instagram" name="lis_listing_instagram" placeholder="instagram.com/..." />
			</p>
			<p>
				<label for="lis_listing_twitter">X / Twitter</label>
				<input type="text" inputmode="url" autocapitalize="off" spellcheck="false" pattern="\s*\S*[^\s.]\.[^\s.]\S*\s*" title="A web address, like sandpointbakery.com" id="lis_listing_twitter" name="lis_listing_twitter" placeholder="x.com/..." />
			</p>
			<p>
				<label for="lis_listing_linkedin">LinkedIn</label>
				<input type="text" inputmode="url" autocapitalize="off" spellcheck="false" pattern="\s*\S*[^\s.]\.[^\s.]\S*\s*" title="A web address, like sandpointbakery.com" id="lis_listing_linkedin" name="lis_listing_linkedin" placeholder="linkedin.com/..." />
			</p>
		</div>

		<?php echo $gift ? lis_directory_free_gift_plan_panel( $gift ) : lis_directory_render_plan_step( $cat_terms ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>

		<p class="lis-listing-real-submit"><button type="submit" class="lis-listing-submit-button">Submit</button></p>
	</form>
	<?php
	return ob_get_clean();
}

/**
 * The "Choose your plan" step: tier cards (Standard < Featured < Vendor
 * Showcase), Showcase billing + occupied-category warning, and the small
 * script that keeps them in sync with #lis_listing_category. Shared by the
 * Add Listing wizard and the edit form (for a draft that hasn't been paid
 * for yet — see lis_directory_listing_can_choose_plan()). Returns '' when no
 * plan product is configured.
 *
 * @param WP_Term[] $cat_terms        All lis_listing_category terms.
 * @param string    $selected         Pre-selected tier key ('' = first).
 * @param string    $selected_billing 'month' or 'year' — the Showcase radio, or
 *                                    with $selected set, a 3-month start pick.
 */
function lis_directory_render_plan_step( $cat_terms, $selected = '', $selected_billing = 'month' ) {
	$cat_terms = is_array( $cat_terms ) ? $cat_terms : array();
	ob_start();
	$std_pid  = function_exists( 'lis_directory_get_standard_listing_product_id' ) ? lis_directory_get_standard_listing_product_id() : 0;
	$feat_pid = (int) get_option( 'lis_directory_featured_listing_product_id' );
	$fmt_price = function ( $price ) {
		if ( null === $price || '' === $price ) {
			return '—';
		}
		// Drop the ".00" on whole-number prices (all tiers are whole dollars),
		// but keep decimals if a price ever isn't round.
		$is_whole = ( (float) $price == (int) round( (float) $price ) );
		if ( ! function_exists( 'wc_price' ) ) {
			return '$' . ( $is_whole ? (string) (int) $price : number_format( (float) $price, 2 ) );
		}
		$decimals = $is_whole ? 0 : wc_get_price_decimals();
		return wp_strip_all_tags( wc_price( $price, array( 'decimals' => $decimals ) ) );
	};

	// Plans are single-select tiers, each including the ones below it:
	// Standard < Featured < Vendor Showcase. A card's price is the WHOLE
	// total for that tier — Featured and Vendor Showcase are each their own
	// flat price that already includes everything below (see
	// lis_directory_read_plan_upgrades() / lis_directory_sync_featured_with_showcase())
	// — so the number on the card is what checkout charges.
	$raw_price = function ( $price ) {
		return ( null !== $price && '' !== $price ) ? (float) $price : 0;
	};
	$std_m = $std_pid ? $raw_price( lis_directory_resolve_plan_variation( $std_pid, 'month' )['price'] ) : 0;
	$std_y = $std_pid ? $raw_price( lis_directory_resolve_plan_variation( $std_pid, 'year' )['price'] ) : 0;

	$plan_tiers = array();
	if ( $std_pid ) {
		$plan_tiers['standard'] = array(
			'label' => 'Standard',
			'blurb' => 'Your business listed in the directory.',
			'm'     => $std_m,
			'y'     => $std_y,
		);
	}
	if ( $feat_pid ) {
		$plan_tiers['featured'] = array(
			'label' => 'Featured',
			'blurb' => 'Everything in Standard, plus a Featured badge and priority placement.',
			'm'     => $raw_price( lis_directory_resolve_plan_variation( $feat_pid, 'month' )['price'] ),
			'y'     => $raw_price( lis_directory_resolve_plan_variation( $feat_pid, 'year' )['price'] ),
		);
	}

	// Vendor Showcase — the exclusive one-per-category tier. Single-product
	// model: offered whenever the product exists. The category a buyer
	// occupies is their listing's OWN category (chosen earlier), so there's
	// no category picker here; if that category is already taken we warn at
	// this step (and the submit handler re-checks server-side).
	$vs_pid = function_exists( 'lis_directory_get_vendor_showcase_product_id' ) ? lis_directory_get_vendor_showcase_product_id() : 0;
	$vs_product = ( $vs_pid && function_exists( 'wc_get_product' ) ) ? wc_get_product( $vs_pid ) : null;
	if ( $vs_product && 'publish' === $vs_product->get_status() ) {
		$vs_month_v = lis_directory_get_showcase_variation( 0, 'month' );
		$vs_year_v  = lis_directory_get_showcase_variation( 0, 'year' );
		$vs_month_p = $vs_month_v && wc_get_product( $vs_month_v ) ? wc_get_product( $vs_month_v )->get_price() : null;
		$vs_year_p  = $vs_year_v && wc_get_product( $vs_year_v ) ? wc_get_product( $vs_year_v )->get_price() : null;
		$plan_tiers['showcase'] = array(
			'label' => 'Vendor Showcase',
			'blurb' => 'Everything in Featured (Standard included), plus the exclusive one-per-category slot — your logo in the showcase.',
			'm'     => $raw_price( $vs_month_p ),
			'y'     => $raw_price( $vs_year_p ),
		);
	}

	// Which listing categories already have an active showcase vendor — used
	// to warn (client-side) if the user's chosen category is occupied.
	$vs_taken_cats = array();
	if ( isset( $plan_tiers['showcase'] ) && function_exists( 'lis_directory_is_listing_category_showcase_taken' ) ) {
		foreach ( $cat_terms as $ct ) {
			if ( ! is_wp_error( $ct ) && lis_directory_is_listing_category_showcase_taken( $ct->term_id ) ) {
				$vs_taken_cats[] = (int) $ct->term_id;
			}
		}
	}
	$vs_contact_url = apply_filters( 'lis_directory_showcase_contact_url', home_url( '/contact/' ) );

	if ( ! empty( $plan_tiers ) ) :
		$selected_plan = ( $selected && isset( $plan_tiers[ $selected ] ) ) ? $selected : key( $plan_tiers );
		?>
		<div class="lis-listing-panel" id="lis-listing-plan-step" data-panel-section="Your plan" data-panel-question="Pick a plan" data-panel-hint="Each plan includes everything in the ones before it.">
			<div class="lis-listing-plans" role="radiogroup" aria-label="Plan">
				<?php foreach ( $plan_tiers as $key => $t ) : ?>
					<label class="lis-listing-plan-card">
						<input type="radio" name="lis_listing_plan" value="<?php echo esc_attr( $key ); ?>" <?php checked( $key, $selected_plan ); ?> />
						<span class="lis-listing-plan-name"><?php echo esc_html( $t['label'] ); ?></span>
						<?php if ( lis_directory_plan_has_billing_choice( $key ) ) : ?>
							<span class="lis-listing-plan-price"><?php echo esc_html( $fmt_price( $t['m'] ) . '/mo' ); ?></span>
							<span class="lis-listing-plan-price-alt"><?php echo esc_html( 'or ' . $fmt_price( $t['y'] ) . '/yr' ); ?></span>
						<?php else : ?>
							<span class="lis-listing-plan-price"><?php echo esc_html( $fmt_price( $t['y'] ) . '/yr' ); ?></span>
							<?php if ( lis_directory_plan_has_trial( $key ) && $t['m'] > 0 ) : ?>
								<span class="lis-listing-plan-price-alt"><?php echo esc_html( 'or start at ' . $fmt_price( $t['m'] ) . '/mo for ' . lis_directory_trial_months() . ' months' ); ?></span>
							<?php endif; ?>
						<?php endif; ?>
						<span class="lis-listing-plan-blurb"><?php echo esc_html( $t['blurb'] ); ?></span>
					</label>
				<?php endforeach; ?>
			</div>

			<?php
			// Standard / Featured: annual, or the 3-month monthly start. One
			// group per tier (prices differ); only the selected tier's group is
			// shown and enabled, so exactly one `lis_listing_start` posts.
			foreach ( $plan_tiers as $key => $t ) :
				if ( ! lis_directory_plan_has_trial( $key ) || $t['m'] <= 0 || $t['y'] <= 0 ) {
					continue;
				}
				// Annual unless re-showing a 3-month start picked earlier (edit form).
				$trial_on = '' !== $selected && 'month' === $selected_billing && $key === $selected_plan;
				?>
				<div class="lis-listing-plan-billing lis-listing-plan-start" role="radiogroup" aria-label="<?php echo esc_attr( $t['label'] ); ?> billing" data-start-tier="<?php echo esc_attr( $key ); ?>" hidden>
					<label><input type="radio" name="lis_listing_start" value="year" <?php checked( ! $trial_on ); ?> /> Annually &middot; <?php echo esc_html( $fmt_price( $t['y'] ) ); ?>/yr</label>
					<label><input type="radio" name="lis_listing_start" value="trial" <?php checked( $trial_on ); ?> /> Start monthly &middot; <?php echo esc_html( $fmt_price( $t['m'] ) ); ?>/mo for <?php echo (int) lis_directory_trial_months(); ?> months, then <?php echo esc_html( $fmt_price( $t['y'] ) ); ?>/yr</label>
					<p class="lis-listing-plan-start-note">Not sure yet? Start monthly. After your last monthly payment, your plan switches to annual automatically. We'll email you then, a month before the first annual charge, and you can cancel any time before it.</p>
				</div>
			<?php endforeach; ?>

			<?php if ( isset( $plan_tiers['showcase'] ) ) : ?>
				<div class="lis-listing-showcase-fields" hidden data-taken-cats="<?php echo esc_attr( wp_json_encode( $vs_taken_cats ) ); ?>">
					<div class="lis-listing-showcase-occupied" hidden>
						<p>This category is currently occupied. If you'd like to recommend a new category, or ask about filling this spot, <a href="<?php echo esc_url( $vs_contact_url ); ?>">contact us</a>.</p>
					</div>
					<div class="lis-listing-showcase-inputs">
						<div class="lis-listing-plan-billing" role="radiogroup" aria-label="Vendor Showcase billing">
							<label><input type="radio" name="lis_listing_billing" value="month" <?php checked( 'year' !== $selected_billing ); ?> /> Monthly &middot; <?php echo esc_html( $fmt_price( $plan_tiers['showcase']['m'] ) ); ?>/mo</label>
							<label><input type="radio" name="lis_listing_billing" value="year" <?php checked( 'year', $selected_billing ); ?> /> Annually &middot; <?php echo esc_html( $fmt_price( $plan_tiers['showcase']['y'] ) ); ?>/yr <span class="lis-listing-plan-save">save ~2 months</span></label>
						</div>
						<p class="lis-listing-showcase-note">Your Vendor Showcase card uses the tagline, logo, and business card from the <strong>Branding</strong> step. Go back and add them if you haven't — a card without a logo won't appear in the logo showcase.</p>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<script>
		( function () {
			var form = document.currentScript.closest( 'form' );
			if ( ! form ) { return; }
			var showcase = form.querySelector( '.lis-listing-showcase-fields' );
			var taken = [];
			if ( showcase ) {
				try { taken = JSON.parse( showcase.getAttribute( 'data-taken-cats' ) || '[]' ); } catch ( e ) { taken = []; }
			}
			function sync() {
				var plan = ( form.querySelector( 'input[name="lis_listing_plan"]:checked' ) || {} ).value || '';
				form.querySelectorAll( '[data-start-tier]' ).forEach( function ( g ) {
					var mine = g.getAttribute( 'data-start-tier' ) === plan;
					g.hidden = ! mine;
					g.querySelectorAll( 'input' ).forEach( function ( i ) { i.disabled = ! mine; } );
					// The groups share one radio name, so make sure the shown one
					// has a pick (its own "Annually" by default).
					if ( mine && ! g.querySelector( 'input:checked' ) ) {
						var first = g.querySelector( 'input[value="year"]' );
						if ( first ) { first.checked = true; }
					}
				} );
				if ( showcase ) {
					var on = 'showcase' === ( ( form.querySelector( 'input[name="lis_listing_plan"]:checked' ) || {} ).value || '' );
					showcase.hidden = ! on;
					var catSel = form.querySelector( '#lis_listing_category' );
					var chosen = catSel ? parseInt( catSel.value, 10 ) : 0;
					var occupied = on && chosen && taken.indexOf( chosen ) !== -1;
					var warn = showcase.querySelector( '.lis-listing-showcase-occupied' );
					var inputs = showcase.querySelector( '.lis-listing-showcase-inputs' );
					if ( warn ) { warn.hidden = ! occupied; }
					if ( inputs ) { inputs.hidden = !! occupied; }
					var submitBtn = form.querySelector( '.lis-listing-submit-button' );
					if ( submitBtn ) { submitBtn.disabled = !! occupied; }
				}
			}
			form.querySelectorAll( 'input[name="lis_listing_plan"]' ).forEach( function ( r ) {
				r.addEventListener( 'change', sync );
			} );
			var catSel = form.querySelector( '#lis_listing_category' );
			if ( catSel ) { catSel.addEventListener( 'change', sync ); }
			sync();
		}() );
		</script>
	<?php
	endif;
	return ob_get_clean();
}

/**
 * Vendor Showcase tier: single-product model. The category the vendor
 * occupies is the listing's OWN category — there's no separate slot picker.
 * Mirrors that listing category to a lis_vendor_category term just-in-time so
 * the exclusivity engine works. Appends error keys to $errors.
 *
 * @return array { WP_Term|null $vendor_term, int $checkout_category } —
 *               $checkout_category is a lis_listing_category term id (for the
 *               taken-check in the checkout URL builder), 0 when not Showcase.
 */
function lis_directory_resolve_showcase_vendor_term( $upgrades, $term, $term_id, &$errors ) {
	if ( ! in_array( 'showcase', (array) $upgrades, true ) ) {
		return array( null, 0 );
	}
	if ( ! $term || is_wp_error( $term ) ) {
		$errors[] = 'category';
		return array( null, 0 );
	}
	if ( function_exists( 'lis_directory_is_listing_category_showcase_taken' ) && lis_directory_is_listing_category_showcase_taken( $term_id ) ) {
		$errors[] = 'pv_category_taken';
		return array( null, 0 );
	}
	// Creates the vendor category if this is the first showcase vendor in it.
	$vendor_term_id = function_exists( 'lis_directory_vendor_category_for_listing_category' ) ? lis_directory_vendor_category_for_listing_category( $term_id ) : 0;
	$vendor_term    = $vendor_term_id ? get_term( $vendor_term_id, 'lis_vendor_category' ) : null;
	if ( ! $vendor_term || is_wp_error( $vendor_term ) ) {
		$errors[] = 'pv_category';
		return array( null, 0 );
	}
	return array( $vendor_term, (int) $term_id );
}

/**
 * Create (or, for a draft whose owner already went to checkout once, refresh)
 * the pending Vendor Showcase entry linked to a listing, so the whole
 * application lives in the listing form. Payment activates it (see
 * lis_directory_handle_featured_listing_order).
 */
function lis_directory_save_pending_showcase_vendor( $post_id, $vendor_term, $business_name, $tagline, $email, $logo_id, $card_id ) {
	if ( ! $vendor_term || is_wp_error( $vendor_term ) ) {
		return 0;
	}
	$vendor_id = function_exists( 'lis_directory_get_vendor_for_listing' ) ? lis_directory_get_vendor_for_listing( $post_id ) : 0;
	if ( $vendor_id && 'pending' !== get_post_meta( $vendor_id, '_lis_pv_status', true ) ) {
		return 0; // An active/expired entry is managed elsewhere — never downgrade it here.
	}
	if ( $vendor_id ) {
		wp_update_post( array( 'ID' => $vendor_id, 'post_title' => $business_name ) );
	} else {
		$vendor_id = wp_insert_post( array(
			'post_type'   => 'lis_preferred_vendor',
			'post_title'  => $business_name,
			'post_status' => 'publish', // The CPT isn't public; it uses its own _lis_pv_status workflow.
			'post_author' => get_current_user_id(),
		), true );
		if ( is_wp_error( $vendor_id ) ) {
			return 0;
		}
	}
	wp_set_post_terms( $vendor_id, array( $vendor_term->term_id ), 'lis_vendor_category' );
	lis_directory_set_vendor_status( $vendor_id, 'pending' );
	update_post_meta( $vendor_id, '_lis_pv_tagline', $tagline );
	update_post_meta( $vendor_id, '_lis_pv_contact_email', $email );
	update_post_meta( $vendor_id, '_lis_pv_link_url', get_permalink( $post_id ) );
	update_post_meta( $vendor_id, '_lis_pv_listing_id', $post_id );
	if ( $logo_id ) {
		update_post_meta( $vendor_id, '_lis_pv_logo_color_id', $logo_id );
	} else {
		delete_post_meta( $vendor_id, '_lis_pv_logo_color_id' );
	}
	if ( $card_id ) {
		update_post_meta( $vendor_id, '_lis_pv_business_card_id', $card_id );
	} else {
		delete_post_meta( $vendor_id, '_lis_pv_business_card_id' );
	}
	return (int) $vendor_id;
}

/**
 * Record the chosen plan on an unpaid draft and return the checkout URL ('' if
 * no purchasable product). Standard is always part of the purchase, so it's
 * always the first entry — 'standard', 'standard,featured',
 * 'standard,showcase', ... See the Dashboard "Plan" column
 * (includes/listings-account.php) for where this gets displayed.
 */
function lis_directory_start_listing_checkout( $post_id, $upgrades, $billing, $checkout_category ) {
	$checkout_url = function_exists( 'lis_directory_build_listing_checkout_url' )
		? lis_directory_build_listing_checkout_url( $upgrades, $billing, $post_id, $checkout_category )
		: '';
	if ( '' === $checkout_url ) {
		return '';
	}
	update_post_meta( $post_id, '_lis_listing_pending_tier', implode( ',', array_merge( array( 'standard' ), $upgrades ) ) );
	update_post_meta( $post_id, '_lis_listing_pending_billing', $billing );
	return $checkout_url;
}

/**
 * Whether the current user may pick a plan (and go to checkout) for this
 * listing from the edit form: their own business listing, still a draft that
 * was never paid for — "Save & finish later", or an abandoned checkout.
 * Expired listings renew from My Listings instead; real estate has its own flow.
 */
function lis_directory_listing_can_choose_plan( $listing ) {
	$listing = get_post( $listing );
	if ( ! $listing || 'lis_listing' !== $listing->post_type || 'draft' !== $listing->post_status ) {
		return false;
	}
	if ( (int) $listing->post_author !== get_current_user_id() ) {
		return false;
	}
	if ( get_post_meta( $listing->ID, '_lis_listing_expired', true ) ) {
		return false;
	}
	if ( function_exists( 'lis_directory_is_real_estate_listing' ) && lis_directory_is_real_estate_listing( $listing->ID ) ) {
		return false;
	}
	return true;
}

function lis_directory_listing_submission_error_message( $key ) {
	$messages = array(
		'business_name'                     => 'Business name is required.',
		'category'                          => 'Please select a valid category.',
		'email'                              => 'A valid contact email is required.',
		'lis_listing_photos'                => 'At least one photo is required.',
		'lis_listing_photos_type'           => 'Photos must be real PNG or JPG files.',
		'lis_listing_photos_too_large'      => 'Each photo must be under 2MB.',
		'lis_listing_photos_upload_failed'  => 'One or more photos failed to upload — please try again.',
		'pv_category'                       => 'Please pick a Vendor Showcase category.',
		'pv_category_taken'                 => 'That category slot was just taken — please pick another.',
		'lis_pv_logo_color'                 => 'A logo is required for the Vendor Showcase.',
		'lis_pv_logo_color_type'            => 'Logo must be a real PNG file with a transparent background.',
		'lis_pv_logo_color_too_large'       => 'Logo must be under 2MB.',
		'lis_pv_logo_color_upload_failed'   => 'Logo failed to upload — please try again.',
		'lis_pv_business_card_type'         => 'Business card must be a real PNG or JPEG file.',
		'lis_pv_business_card_too_large'    => 'Business card must be under 2MB.',
		'lis_pv_business_card_upload_failed' => 'Business card failed to upload — please try again.',
		'save_failed'                       => 'Something went wrong saving your submission — please try again.',
	);
	return isset( $messages[ $key ] ) ? $messages[ $key ] : 'Please check your submission and try again.';
}

function lis_directory_handle_listing_submission() {
	$redirect_base = isset( $_POST['lis_listing_redirect_to'] ) ? esc_url_raw( wp_unslash( $_POST['lis_listing_redirect_to'] ) ) : home_url( '/' );

	if ( ! is_user_logged_in() ) {
		wp_die( 'You must be logged in to submit a listing.' );
	}

	if ( function_exists( 'lis_account_email_confirmed' ) && ! lis_account_email_confirmed() ) {
		wp_die( 'Please confirm your email address before submitting a listing. Check your inbox for the confirmation link, or go back and use "Resend confirmation email".', 'Confirm your email', array( 'response' => 403, 'back_link' => true ) );
	}

	if ( ! isset( $_POST['lis_listing_submit_nonce'] ) || ! wp_verify_nonce( $_POST['lis_listing_submit_nonce'], 'lis_listing_submit' ) ) {
		wp_die( 'Security check failed. Please go back and try again.' );
	}

	// Honeypot: a bot that fills the hidden field gets a fake "success" redirect
	// with nothing actually created, so it doesn't learn the submission failed.
	if ( ! empty( $_POST['lis_listing_hp'] ) ) {
		wp_safe_redirect( add_query_arg( 'lis_listing_submitted', '1', $redirect_base ) );
		exit;
	}

	// "Save & finish later": a relaxed save that never blocks on missing required
	// fields (no business name/category/email/photo requirement, no plan/checkout).
	// Bad uploads (wrong type/too large) are still surfaced.
	$is_draft = ! empty( $_POST['lis_listing_save_draft'] );

	$errors = array();

	$business_name = isset( $_POST['lis_listing_business_name'] ) ? sanitize_text_field( wp_unslash( $_POST['lis_listing_business_name'] ) ) : '';
	if ( '' === $business_name && ! $is_draft ) {
		$errors[] = 'business_name';
	}

	$term_id = isset( $_POST['lis_listing_category'] ) ? (int) $_POST['lis_listing_category'] : 0;
	$term    = $term_id ? get_term( $term_id, 'lis_listing_category' ) : null;
	if ( ( ! $term || is_wp_error( $term ) ) && ! $is_draft ) {
		$errors[] = 'category';
	}

	$email = isset( $_POST['lis_listing_email'] ) ? sanitize_email( wp_unslash( $_POST['lis_listing_email'] ) ) : '';
	if ( ( '' === $email || ! is_email( $email ) ) && ! $is_draft ) {
		$errors[] = 'email';
	}

	$description = isset( $_POST['lis_listing_description'] ) ? wp_kses_post( wp_unslash( $_POST['lis_listing_description'] ) ) : '';
	$address     = isset( $_POST['lis_listing_address'] ) ? sanitize_text_field( wp_unslash( $_POST['lis_listing_address'] ) ) : '';
	$phone       = isset( $_POST['lis_listing_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['lis_listing_phone'] ) ) : '';
	$website     = isset( $_POST['lis_listing_website'] ) ? lis_directory_normalize_url( wp_unslash( $_POST['lis_listing_website'] ) ) : '';

	if ( ! function_exists( 'wp_handle_upload' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	$photo_ids = lis_directory_handle_listing_photos_upload( 'lis_listing_photos', ! $is_draft, $errors, $photo_ids_by_index );
	$photo_ids = lis_directory_cover_photo_first( $photo_ids, $photo_ids_by_index );

	// Branding assets — collected in the early "Branding" step, optional for
	// every listing (a listing without them just won't appear where those assets
	// are required). Processed ONCE here and reused by the Vendor Showcase vendor
	// below, so a file is never uploaded twice.
	$tagline = isset( $_POST['lis_pv_tagline'] ) ? sanitize_text_field( wp_unslash( $_POST['lis_pv_tagline'] ) ) : '';
	$logo_id = lis_directory_handle_logo_upload( 'lis_pv_logo_color', false, $errors );
	$card_id = lis_directory_handle_business_card_upload( 'lis_pv_business_card', $errors );

	// Chosen plan (final wizard step, single-select tiers that each include the
	// ones below — see lis_directory_read_plan_upgrades()). Skipped entirely for
	// a "save as draft".
	// 0.76.0: a free listing link replaces the plan + checkout.
	$gift     = ( ! empty( $_POST['lis_gift_token'] ) && function_exists( 'lis_directory_free_gift_usable' ) ) ? lis_directory_free_gift_usable( sanitize_text_field( wp_unslash( $_POST['lis_gift_token'] ) ) ) : null;
	$upgrades = ( $is_draft || $gift ) ? array() : lis_directory_read_plan_upgrades( wp_unslash( $_POST ) );
	// Standard/Featured are annual; Showcase is the buyer's monthly/annual pick.
	$billing  = lis_directory_plan_billing( $upgrades, lis_directory_requested_billing( $upgrades, wp_unslash( $_POST ) ) );

	// Vendor Showcase tier: single-product model. The category the vendor
	// occupies is the listing's OWN category ($term, chosen earlier) — there's
	// no separate slot picker. Mirror that one listing category to a
	// lis_vendor_category term just-in-time so the exclusivity engine works.
	// Logo/card/tagline are reused from the Branding step ($logo_id/$card_id/$tagline).
	list( $vendor_term, $checkout_category ) = lis_directory_resolve_showcase_vendor_term( $upgrades, $term, $term_id, $errors );

	if ( ! empty( $errors ) ) {
		wp_safe_redirect( add_query_arg( 'lis_listing_error', implode( ',', array_unique( $errors ) ), $redirect_base ) );
		exit;
	}

	// Standard is mandatory, so this is checked regardless of $upgrades — if
	// its product is live/purchasable (with or without Featured/Showcase
	// added on) we route through WooCommerce checkout and the listing starts
	// as a draft "awaiting payment" (auto-published by the order-complete
	// hook). If no purchasable product is configured yet, fall back to the
	// original free pending flow so the form keeps working while products
	// are still draft. Skipped for a draft save regardless.
	$can_checkout = ( ! $is_draft && ! $gift && function_exists( 'lis_directory_build_listing_checkout_url' ) && '' !== lis_directory_build_listing_checkout_url( $upgrades, $billing, 0, $checkout_category ) );

	// draft = "save & finish later" OR awaiting payment; pending = free fallback reviewed in admin.
	$post_status = ( $is_draft || $can_checkout || $gift ) ? 'draft' : 'pending';

	$post_id = wp_insert_post( array(
		'post_type'      => 'lis_listing',
		'post_title'     => '' !== $business_name ? $business_name : 'Untitled listing',
		'post_content'   => $description,
		'post_status'    => $post_status,
		'post_author'    => get_current_user_id(),
		'comment_status' => 'open', // Explicit, not left to the site-wide Discussion default — a listing with reviews turned off has a permanently empty, unusable Reviews section (see Talus Rock Retreat, which predated this and needed a one-time fix).
	), true );

	if ( is_wp_error( $post_id ) ) {
		wp_safe_redirect( add_query_arg( 'lis_listing_error', 'save_failed', $redirect_base ) );
		exit;
	}

	if ( $term && ! is_wp_error( $term ) ) {
		wp_set_post_terms( $post_id, array( $term->term_id ), 'lis_listing_category' );
	}

	update_post_meta( $post_id, '_lis_listing_type', 'local-business' );
	update_post_meta( $post_id, '_lis_listing_address', $address );
	update_post_meta( $post_id, '_lis_listing_phone', $phone );
	update_post_meta( $post_id, '_lis_listing_website', $website );
	update_post_meta( $post_id, '_lis_listing_email', $email );

	// Branding assets on the listing itself (used everywhere, not just Showcase).
	if ( '' !== $tagline ) {
		update_post_meta( $post_id, '_lis_listing_tagline', $tagline );
	}
	if ( $logo_id ) {
		update_post_meta( $post_id, '_lis_listing_logo_id', $logo_id );
	}
	if ( $card_id ) {
		update_post_meta( $post_id, '_lis_listing_business_card_id', $card_id );
	}

	if ( ! empty( $photo_ids ) ) {
		set_post_thumbnail( $post_id, $photo_ids[0] );
		update_post_meta( $post_id, '_lis_listing_gallery_ids', implode( ',', $photo_ids ) );
	}

	// Use the uploaded logo as the listing image when no photo set one.
	if ( $logo_id && ! has_post_thumbnail( $post_id ) ) {
		set_post_thumbnail( $post_id, $logo_id );
	}

	if ( ! empty( $_POST['lis_listing_video_url'] ) ) {
		update_post_meta( $post_id, '_lis_listing_video_url', lis_directory_normalize_url( wp_unslash( $_POST['lis_listing_video_url'] ) ) );
	}
	if ( ! empty( $_POST['lis_listing_services'] ) ) {
		update_post_meta( $post_id, '_lis_listing_services', sanitize_textarea_field( wp_unslash( $_POST['lis_listing_services'] ) ) );
	}
	foreach ( array( 'facebook', 'instagram', 'twitter', 'linkedin' ) as $network ) {
		$field = "lis_listing_{$network}";
		if ( ! empty( $_POST[ $field ] ) ) {
			update_post_meta( $post_id, "_{$field}", lis_directory_normalize_url( wp_unslash( $_POST[ $field ] ) ) );
		}
	}

	lis_directory_save_submitted_hours( $post_id );
	lis_directory_save_submitted_features( $post_id );

	// 0.76.0: free listing link — publish now, no checkout. A draft save keeps
	// the link on the draft so finishing it later (edit form) is free too.
	if ( $gift ) {
		if ( $is_draft ) {
			update_post_meta( $post_id, '_lis_listing_gift_token', $gift['token'] );
		} elseif ( lis_directory_free_gift_redeem( $gift['token'], $post_id ) ) {
			wp_safe_redirect( add_query_arg( 'lis_free_listing', $post_id, remove_query_arg( 'lis_gift', $redirect_base ) ) );
			exit;
		}
	}

	// "Save & finish later": everything present is now stored on a draft the
	// submitter owns. Send them to the confirmation screen with a link to resume
	// editing — no plan, no checkout, no vendor entry.
	if ( $is_draft ) {
		wp_safe_redirect( add_query_arg( 'lis_listing_draft_saved', $post_id, $redirect_base ) );
		exit;
	}

	// Vendor Showcase: create the pending vendor entry now (linked to this
	// listing), so the whole application lives in the one wizard. Payment
	// activates it (see lis_directory_handle_featured_listing_order).
	if ( in_array( 'showcase', $upgrades, true ) ) {
		lis_directory_save_pending_showcase_vendor( $post_id, $vendor_term, $business_name, $tagline, $email, $logo_id, $card_id );
	}

	if ( $can_checkout ) {
		$checkout_url = lis_directory_start_listing_checkout( $post_id, $upgrades, $billing, $checkout_category );
		if ( $checkout_url ) {
			wp_safe_redirect( $checkout_url );
			exit;
		}
	}

	// Free fallback (no purchasable product configured yet): the original
	// pending-listing + immediate thank-you behaviour.
	wp_safe_redirect( add_query_arg( 'lis_listing_submitted', '1', $redirect_base ) );
	exit;
}

/**
 * Same HH:MM validation as the admin meta box save
 * (lis_directory_save_listing_hours_meta_box() in includes/listings-hours.php)
 * — blank means closed that day, anything not matching HH:MM is silently
 * dropped rather than stored malformed.
 */
function lis_directory_save_submitted_hours( $post_id ) {
	// "No set hours" toggle: record the flag and clear any hours (e.g. ones
	// Google prefilled), so nothing shows for a by-appointment business.
	if ( ! empty( $_POST['lis_listing_no_hours'] ) ) {
		update_post_meta( $post_id, '_lis_listing_no_hours', 1 );
		foreach ( array_keys( LIS_DIRECTORY_WEEKDAYS ) as $day ) {
			delete_post_meta( $post_id, "_lis_listing_hours_{$day}_open" );
			delete_post_meta( $post_id, "_lis_listing_hours_{$day}_close" );
		}
		return;
	}
	delete_post_meta( $post_id, '_lis_listing_no_hours' );

	foreach ( array_keys( LIS_DIRECTORY_WEEKDAYS ) as $day ) {
		foreach ( array( 'open', 'close' ) as $edge ) {
			$field = "lis_listing_hours_{$day}_{$edge}";
			if ( ! isset( $_POST[ $field ] ) ) {
				continue;
			}
			$value = sanitize_text_field( wp_unslash( $_POST[ $field ] ) );
			if ( '' === $value || preg_match( '/^\d{2}:\d{2}$/', $value ) ) {
				update_post_meta( $post_id, "_{$field}", $value );
			}
		}
	}
}

/**
 * Only accepts feature IDs that resolve to real, existing lis_listing_feature
 * terms — a public form must not be able to create arbitrary new taxonomy
 * terms via a tampered request.
 */
function lis_directory_save_submitted_features( $post_id ) {
	$valid_ids = array();

	// Checkbox selections: only IDs that resolve to real existing terms (a
	// public form must not be able to attach arbitrary term IDs).
	if ( ! empty( $_POST['lis_listing_features'] ) && is_array( $_POST['lis_listing_features'] ) ) {
		$submitted_ids = array_map( 'absint', wp_unslash( $_POST['lis_listing_features'] ) );
		foreach ( $submitted_ids as $term_id ) {
			$term = get_term( $term_id, 'lis_listing_feature' );
			if ( $term && ! is_wp_error( $term ) ) {
				$valid_ids[] = $term->term_id;
			}
		}
	}

	// "Suggest a feature" free text: creates any new term as pending (kept out
	// of public lists until an admin approves it — see listings-features.php).
	if ( isset( $_POST['lis_listing_feature_new'] ) ) {
		$valid_ids = array_merge( $valid_ids, lis_directory_ingest_suggested_features( wp_unslash( $_POST['lis_listing_feature_new'] ) ) );
	}

	$valid_ids = array_unique( array_map( 'intval', $valid_ids ) );
	if ( ! empty( $valid_ids ) ) {
		wp_set_post_terms( $post_id, $valid_ids, 'lis_listing_feature' );
	}
}

/**
 * Validates and sideloads every file in a multi-file input
 * (`name="field[]"` + `multiple`). PNG or JPG — unlike the vendor logo
 * upload, these photos are never CSS-recolored, so there's no reason to
 * restrict to PNG-only. Same real-mime-type + getimagesize() validation as
 * lis_directory_handle_logo_upload() in includes/submission.php, just
 * looped per file since PHP's multi-file $_FILES shape isn't compatible
 * with media_handle_upload() (which reads a single named field directly) —
 * media_handle_sideload() is used instead, which takes an explicit file
 * array rather than reading $_FILES itself.
 *
 * @return int[] Attachment IDs of everything that uploaded successfully.
 */
function lis_directory_handle_listing_photos_upload( $field_name, $required, array &$errors, &$by_index = null ) {
	$by_index = array();
	if ( empty( $_FILES[ $field_name ] ) || empty( $_FILES[ $field_name ]['name'] ) ) {
		if ( $required ) {
			$errors[] = $field_name;
		}
		return array();
	}

	$files    = $_FILES[ $field_name ];
	$count    = min( count( (array) $files['name'] ), LIS_DIRECTORY_SUBMIT_MAX_PHOTOS );
	$has_any  = false;
	$ids      = array();

	for ( $i = 0; $i < $count; $i++ ) {
		if ( UPLOAD_ERR_NO_FILE === $files['error'][ $i ] ) {
			continue;
		}
		$has_any = true;

		$file = array(
			'name'     => $files['name'][ $i ],
			'type'     => $files['type'][ $i ],
			'tmp_name' => $files['tmp_name'][ $i ],
			'error'    => $files['error'][ $i ],
			'size'     => $files['size'][ $i ],
		);

		if ( UPLOAD_ERR_OK !== $file['error'] ) {
			$errors[] = $field_name . '_upload_failed';
			continue;
		}

		$max_bytes = 2 * MB_IN_BYTES;
		if ( $file['size'] > $max_bytes ) {
			$errors[] = $field_name . '_too_large';
			continue;
		}

		$filetype = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'] );
		if ( empty( $filetype['ext'] ) || ! in_array( $filetype['ext'], array( 'jpg', 'jpeg', 'png' ), true ) ) {
			$errors[] = $field_name . '_type';
			continue;
		}

		// Extension can lie; confirm the bytes actually decode as an image.
		if ( false === @getimagesize( $file['tmp_name'] ) ) { // phpcs:ignore -- deliberate suppression, failure handled below.
			$errors[] = $field_name . '_type';
			continue;
		}

		add_filter( 'upload_mimes', 'lis_directory_restrict_listing_photo_mimes' );
		$attachment_id = media_handle_sideload( $file, 0 );
		remove_filter( 'upload_mimes', 'lis_directory_restrict_listing_photo_mimes' );

		if ( is_wp_error( $attachment_id ) ) {
			$errors[] = $field_name . '_upload_failed';
			continue;
		}

		$ids[]          = (int) $attachment_id;
		$by_index[ $i ] = (int) $attachment_id;
	}

	if ( ! $has_any && $required ) {
		$errors[] = $field_name;
	}

	return $ids;
}

function lis_directory_restrict_listing_photo_mimes( $mimes ) {
	return array(
		'jpg|jpeg|jpe' => 'image/jpeg',
		'png'          => 'image/png',
	);
}
