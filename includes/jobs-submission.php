<?php
/**
 * Job board employer side: [lis_job_submit] (post + edit form), the save
 * handler, and [lis_job_dashboard] (an employer's own postings, with pay /
 * renew / mark-filled / delete). Separate from the business-directory
 * submission wizard and dashboard — different form, handler, nonces and
 * shortcodes, and jobs never show up in the listing dashboard.
 *
 * Posting is free: a new post (an opening, or a person looking for work —
 * `_lis_job_kind`) goes live as soon as it's saved, and an expired one renews
 * for free from the dashboard. A paid mode still exists for later: if a Job
 * Posting product is configured and purchasable, a new job is saved as a
 * draft flagged `_lis_job_awaiting_payment` and sent to checkout instead, and
 * payment publishes it (includes/jobs-pricing.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'lis_job_submit', 'lis_directory_render_job_form_shortcode' );
add_shortcode( 'lis_job_dashboard', 'lis_directory_render_job_dashboard_shortcode' );
add_action( 'admin_post_lis_directory_save_job', 'lis_directory_handle_job_save' );
add_action( 'admin_post_lis_directory_job_action', 'lis_directory_handle_job_action' );
add_filter( 'body_class', 'lis_directory_job_form_body_class' );

/**
 * The post form brings its own headline (it changes with what you're
 * posting), so mark the page and let work-post.css hide the theme's title.
 * Only for signed-in visitors: signed out, the form is a sign-in prompt and
 * the page title still explains the page.
 */
function lis_directory_job_form_body_class( $classes ) {
	if ( is_singular() && is_user_logged_in() ) {
		$post = get_post();
		if ( $post && has_shortcode( (string) $post->post_content, 'lis_job_submit' ) ) {
			$classes[] = 'lis-post-page';
		}
	}
	return $classes;
}

/**
 * Whether the current user may edit / pay for / close this job — its author,
 * or staff who can edit it in wp-admin.
 */
function lis_directory_user_can_manage_job( $job_id ) {
	if ( ! is_user_logged_in() ) {
		return false;
	}
	$job = get_post( $job_id );
	if ( ! $job || 'lis_job' !== $job->post_type ) {
		return false;
	}
	return (int) $job->post_author === get_current_user_id() || current_user_can( 'edit_post', $job_id );
}

function lis_directory_get_job_edit_url( $job_id ) {
	$submit = lis_directory_get_job_page_url( 'submit' );
	if ( $submit ) {
		return add_query_arg( 'job_id', (int) $job_id, $submit );
	}
	return current_user_can( 'edit_post', $job_id ) ? get_edit_post_link( $job_id, 'raw' ) : '';
}

function lis_directory_job_error_message( $key ) {
	$messages = array(
		'title'           => 'A job title is required.',
		'company'         => 'The company name (or, for someone looking for work, your name) is required.',
		'skills'          => 'Add at least one skill so neighbors can find you.',
		'description'     => 'Please describe the job.',
		'category'        => 'Please choose a category.',
		'employment_type' => 'Please choose an employment type.',
		'workplace'       => 'Please choose on-site, hybrid, or remote.',
		'apply'           => 'Add a link or an email address so people can reach you.',
		'apply_url'       => 'The application link must start with http:// or https://.',
		'apply_email'     => 'That application email address doesn\'t look right.',
		'salary'          => 'Check the pay range — it can\'t be negative, and the maximum can\'t be below the minimum.',
		'logo_type'       => 'The logo must be a real PNG or JPG file.',
		'logo_too_large'  => 'The logo must be under 2MB.',
		'logo_failed'     => 'The logo failed to upload — please try again.',
		'save_failed'     => 'Something went wrong saving the job — please try again.',
	);
	return isset( $messages[ $key ] ) ? $messages[ $key ] : 'Please check the form and try again.';
}

/**
 * Human status for the dashboard.
 */
function lis_directory_get_job_status_label( $job_id ) {
	$status = get_post_status( $job_id );
	if ( get_post_meta( $job_id, '_lis_job_filled', true ) ) {
		return 'Filled';
	}
	if ( 'publish' === $status ) {
		return 'Live';
	}
	if ( get_post_meta( $job_id, '_lis_job_expired', true ) ) {
		return 'Expired';
	}
	if ( 'pending' === $status ) {
		return 'Pending review';
	}
	if ( get_post_meta( $job_id, '_lis_job_awaiting_payment', true ) ) {
		return 'Awaiting payment';
	}
	return 'Draft';
}

/* ---------- The form ---------- */

function lis_directory_render_job_form_shortcode() {
	wp_enqueue_style( 'lis-directory-jobs', LIS_DIRECTORY_URL . 'assets/css/jobs.css', array(), LIS_DIRECTORY_VERSION );

	if ( ! is_user_logged_in() ) {
		return '<p class="lis-job-notice">You need an account to post a job. <a href="' . esc_url( wp_login_url( get_permalink() ) ) . '">Log in</a> or <a href="' . esc_url( wp_registration_url() ) . '">register</a> first.</p>';
	}

	$job_id = isset( $_GET['job_id'] ) ? absint( $_GET['job_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$job    = null;
	if ( $job_id ) {
		if ( ! lis_directory_user_can_manage_job( $job_id ) ) {
			return '<p class="lis-job-notice lis-job-notice--error">You can only edit your own job posts.</p>';
		}
		$job = get_post( $job_id );
	}

	// 0.54.0: new job posts need a confirmed email (includes/account-security.php).
	// Editing an existing post is unaffected.
	if ( ! $job_id && function_exists( 'lis_account_email_confirmed' ) && ! lis_account_email_confirmed() ) {
		return lis_account_confirm_notice_html( 'a job post' );
	}

	// After a failed save, re-show what the person typed.
	$prefill = array();
	$errors  = array();
	if ( ! empty( $_GET['lis_job_error'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$errors = array_map( 'sanitize_key', explode( ',', wp_unslash( $_GET['lis_job_error'] ) ) );
		$stash  = get_transient( 'lis_job_form_' . get_current_user_id() );
		if ( is_array( $stash ) ) {
			$prefill = $stash;
		}
		delete_transient( 'lis_job_form_' . get_current_user_id() );
	}

	$meta = function ( $key ) use ( $job, &$prefill ) { // by reference: the work-board GET prefill below adds to it
		if ( isset( $prefill[ 'lis_job_' . $key ] ) ) {
			return $prefill[ 'lis_job_' . $key ];
		}
		return $job ? get_post_meta( $job->ID, '_lis_job_' . $key, true ) : '';
	};
	$title       = isset( $prefill['lis_job_title'] ) ? $prefill['lis_job_title'] : ( $job ? $job->post_title : '' );
	$description = isset( $prefill['lis_job_description'] ) ? $prefill['lis_job_description'] : ( $job ? $job->post_content : '' );
	$cats        = $job ? get_the_terms( $job->ID, 'lis_job_category' ) : false;
	$cat_id      = isset( $prefill['lis_job_category'] ) ? (int) $prefill['lis_job_category'] : ( ( $cats && ! is_wp_error( $cats ) ) ? (int) $cats[0]->term_id : 0 );
	$company     = $meta( 'company' );
	if ( '' === $company && ! $job ) {
		$company = ''; // Don't guess a company from the user's name.
	}
	$current_url = remove_query_arg( array( 'lis_job_error', 'lis_job_updated', 'lis_job_submitted' ) );
	$price       = $job ? '' : lis_directory_get_job_price_text();

	ob_start();
	wp_enqueue_style( 'lis-directory-work-post', LIS_DIRECTORY_URL . 'assets/css/work-post.css', array( 'lis-directory-jobs' ), LIS_DIRECTORY_VERSION );
	echo '<div class="lis-job-formwrap lp">';

	if ( isset( $_GET['lis_job_updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="lis-job-notice lis-job-notice--success">Job updated.</div>';
	}
	if ( isset( $_GET['lis_job_submitted'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="lis-job-notice lis-job-notice--success">Thanks — your post is submitted.</div>';
	}
	if ( $errors ) {
		echo '<div class="lis-job-notice lis-job-notice--error"><p>Please fix the following:</p><ul>';
		foreach ( $errors as $key ) {
			echo '<li>' . esc_html( lis_directory_job_error_message( $key ) ) . '</li>';
		}
		echo '</ul></div>';
	}
	if ( $job && get_post_meta( $job->ID, '_lis_job_awaiting_payment', true ) ) {
		$pay = lis_directory_get_job_checkout_url( $job->ID );
		if ( $pay ) {
			echo '<div class="lis-job-notice">This job isn\'t live yet. <a class="lis-job-btn lis-job-btn--primary" href="' . esc_url( $pay ) . '">Pay &amp; publish</a></div>';
		}
	}
	$days = lis_directory_get_job_duration_days();
	$note = '';
	if ( $price ) {
		$note = '<p class="lis-job-price-note">Posting a job is <strong>' . esc_html( $price ) . '</strong>' . ( $days ? ' for ' . (int) $days . ' days' : '' ) . '. You\'ll pay at checkout after you save it.</p>';
	} elseif ( ! $job ) {
		$note = '<p class="lis-job-price-note">Free, and live as soon as you save it' . ( $days ? '. It stays up ' . (int) $days . ' days, and you can renew it free from My Job Postings' : '' ) . '.</p>';
	}
	$valid_kinds = array( 'hiring', 'gig', 'seeking' );
	$get_kind    = isset( $_GET['kind'] ) ? sanitize_key( wp_unslash( $_GET['kind'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$kind        = isset( $prefill['lis_job_kind'] ) && in_array( $prefill['lis_job_kind'], $valid_kinds, true ) ? $prefill['lis_job_kind']
		: ( $job ? lis_directory_get_job_kind( $job->ID ) : ( in_array( $get_kind, $valid_kinds, true ) ? $get_kind : 'hiring' ) );
	// "Looking for work" turned off (Job Settings): no seeking option, unless
	// this is an existing looking-for-work post being edited.
	$allow_seeking = lis_directory_jobs_allow_seeking() || ( $job && lis_directory_job_is_seeking( $job->ID ) );
	if ( 'seeking' === $kind && ! $allow_seeking ) {
		$kind = 'hiring';
	}
	// New posts from the work board can arrive with a title and town filled in.
	if ( ! $job && ! $prefill ) {
		if ( '' === $title && isset( $_GET['title'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$title = sanitize_text_field( wp_unslash( $_GET['title'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		foreach ( array( 'location', 'when' ) as $k ) {
			if ( isset( $_GET[ $k ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$prefill[ 'lis_job_' . $k ] = sanitize_text_field( wp_unslash( $_GET[ $k ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			}
		}
		// A profile started from the board: tick the town they typed.
		if ( 'seeking' === $kind && ! empty( $prefill['lis_job_location'] ) && function_exists( 'lis_directory_work_hub_town_of' ) ) {
			$town = lis_directory_work_hub_town_of( $prefill['lis_job_location'] );
			if ( $town ) {
				$prefill['lis_job_areas'] = array( $town );
			}
		}
	}
	// Labels that read differently per post type; the inline script below
	// swaps them when the type changes. $gig falls back to the hiring text.
	$lbl = function ( $hiring, $seeking, $gig = null ) use ( $kind ) {
		$gig = null === $gig ? $hiring : $gig;
		$out = '';
		foreach ( array( 'hiring' => $hiring, 'gig' => $gig, 'seeking' => $seeking ) as $k => $text ) {
			$out .= '<span data-kind="' . $k . '"' . ( $k === $kind ? '' : ' hidden' ) . '>' . $text . '</span>';
		}
		return $out;
	};
	$kind_labels = array( 'hiring' => 'I\'m hiring', 'gig' => 'I need a hand (a one-time gig)', 'seeking' => 'I\'m looking for work' );
	// Tiles at the top of the form: same order and colors as the work board.
	$kind_tiles = array(
		'gig'     => array( 'I need a hand', 'A one-time job, like raking a yard or moving a couch' ),
		'hiring'  => array( 'I\'m hiring', 'A job at your business: full-time, part-time or seasonal' ),
		'seeking' => array( 'I\'m available', 'List what you do so neighbors can find you' ),
	);
	$board_url = get_post_type_archive_link( 'lis_job' );
	?>
	<header class="lp-head">
		<?php if ( $board_url ) : ?><a class="lp-back" href="<?php echo esc_url( $board_url ); ?>">&larr; Back to the work board</a><?php endif; ?>
		<p class="lp-kick"><?php echo $job ? 'Edit your post' : 'Post on the work board'; ?></p>
		<h1 class="lp-h1"><?php echo $job ? esc_html( get_the_title( $job ) ) : $lbl( 'Hire someone <span>local.</span>', 'List <span>yourself.</span>', 'Get a <span>hand.</span>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static text or escaped. ?></h1>
		<?php echo $note; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above. ?>
	</header>
	<div class="lp-grid"><div class="lp-main">
	<form class="lis-job-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="lis_directory_save_job" />
		<input type="hidden" name="job_id" value="<?php echo (int) $job_id; ?>" />
		<input type="hidden" name="lis_job_redirect_to" value="<?php echo esc_url( $current_url ); ?>" />
		<?php wp_nonce_field( 'lis_job_save_' . $job_id, 'lis_job_save_nonce' ); ?>

		<fieldset class="lis-job-kind">
			<legend>What are you posting?</legend>
			<?php foreach ( $kind_tiles as $value => $tile ) : ?>
				<?php if ( 'seeking' === $value && ! $allow_seeking ) { continue; } ?>
				<label class="lis-job-kind-option lp-tile lp-tile--<?php echo esc_attr( $value ); ?>"><input type="radio" name="lis_job_kind" value="<?php echo esc_attr( $value ); ?>" <?php checked( $kind, $value ); ?> /> <b><?php echo esc_html( $tile[0] ); ?></b><small><?php echo esc_html( $tile[1] ); ?></small></label>
			<?php endforeach; ?>
		</fieldset>

		<fieldset>
			<legend><?php echo $lbl( 'The job', 'The work you want', 'What you need done' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static text. ?></legend>
			<p><label for="lis_job_title"><?php echo $lbl( 'Job title *', 'What do you do? * <span class="lis-job-optional">(one line, e.g. &ldquo;Handyman and snow removal&rdquo;)</span>', 'What do you need done? *' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></label>
			<input type="text" id="lis_job_title" name="lis_job_title" value="<?php echo esc_attr( $title ); ?>" required /></p>

			<p><label for="lis_job_category">Category *</label>
			<select id="lis_job_category" name="lis_job_category" required>
				<option value="">— Select a category —</option>
				<?php foreach ( get_terms( array( 'taxonomy' => 'lis_job_category', 'hide_empty' => false ) ) as $term ) : ?>
					<option value="<?php echo (int) $term->term_id; ?>" <?php selected( $cat_id, $term->term_id ); ?>><?php echo esc_html( $term->name ); ?></option>
				<?php endforeach; ?>
			</select></p>

			<div data-kind="seeking"<?php echo 'seeking' === $kind ? '' : ' hidden'; ?>>
				<p><label for="lis_job_skills">Skills * <span class="lis-job-optional">(separate with commas, up to 10)</span></label>
				<input type="text" id="lis_job_skills" name="lis_job_skills" value="<?php echo esc_attr( $meta( 'skills' ) ); ?>" placeholder="Snow removal, Hauling, Small repairs" /></p>
				<p class="lis-job-hint">Neighbors search by these, so use the words they'd type.</p>
				<?php $areas_now = $job ? lis_directory_job_areas( $job->ID ) : array(); ?>
				<?php if ( isset( $prefill['lis_job_areas'] ) || isset( $prefill['lis_job_areas_sent'] ) ) { $areas_now = isset( $prefill['lis_job_areas'] ) ? (array) $prefill['lis_job_areas'] : array(); } ?>
				<fieldset class="lis-job-areas"><legend>Towns you'll work in</legend>
					<input type="hidden" name="lis_job_areas_sent" value="1" />
					<?php foreach ( lis_directory_job_area_choices() as $town ) : ?>
						<label><input type="checkbox" name="lis_job_areas[]" value="<?php echo esc_attr( $town ); ?>" <?php checked( in_array( $town, $areas_now, true ) ); ?> /> <?php echo esc_html( $town ); ?></label>
					<?php endforeach; ?>
				</fieldset>
				<p><label for="lis_job_availability">When you're available <span class="lis-job-optional">(optional)</span></label>
				<input type="text" id="lis_job_availability" name="lis_job_availability" value="<?php echo esc_attr( $meta( 'availability' ) ); ?>" placeholder="e.g. Weekends and evenings" /></p>
			</div>

			<div class="lis-job-form-row" data-kind-not="gig seeking">
				<p><label for="lis_job_employment_type">Type *</label>
				<select id="lis_job_employment_type" name="lis_job_employment_type" required>
					<?php foreach ( lis_directory_get_job_employment_types() as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $meta( 'employment_type' ), $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select></p>
				<p><label for="lis_job_workplace">Workplace *</label>
				<select id="lis_job_workplace" name="lis_job_workplace" required>
					<?php foreach ( lis_directory_get_job_workplaces() as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $meta( 'workplace' ), $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select></p>
			</div>

			<p><label for="lis_job_location"><?php echo $lbl( 'Location', 'Where you\'re based', 'Location' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></label>
			<input type="text" id="lis_job_location" name="lis_job_location" value="<?php echo esc_attr( $meta( 'location' ) ); ?>" placeholder="e.g. Sandpoint, ID" /></p>

			<p data-kind="gig"<?php echo 'gig' === $kind ? '' : ' hidden'; ?>><label for="lis_job_when">When</label>
			<input type="text" id="lis_job_when" name="lis_job_when" value="<?php echo esc_attr( $meta( 'when' ) ); ?>" placeholder="e.g. This Saturday morning, or every snow day" /></p>

			<p><label><?php echo $lbl( 'Pay <span class="lis-job-optional">(optional, but posts with pay get more applicants)</span>', 'Pay you\'re hoping for <span class="lis-job-optional">(optional)</span>', 'What you\'ll pay <span class="lis-job-optional">(pick &ldquo;for the job&rdquo; for a flat amount)</span>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></label></p>
			<div class="lis-job-form-row lis-job-form-row--pay">
				<input type="number" step="0.01" min="0" name="lis_job_salary_min" value="<?php echo esc_attr( $meta( 'salary_min' ) ); ?>" placeholder="Min $" aria-label="Minimum pay" />
				<input type="number" step="0.01" min="0" name="lis_job_salary_max" value="<?php echo esc_attr( $meta( 'salary_max' ) ); ?>" placeholder="Max $" aria-label="Maximum pay" />
				<select name="lis_job_salary_period" aria-label="Pay period">
					<option value="">Period</option>
					<?php foreach ( lis_directory_get_job_salary_periods() as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $meta( 'salary_period' ), $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="lis-job-form-editor">
				<label for="lis_job_description"><?php echo $lbl( 'Description *', 'About you * <span class="lis-job-optional">(experience, skills, availability)</span>', 'Details * <span class="lis-job-optional">(what it involves, tools on hand, how long it takes)</span>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></label>
				<?php
				wp_editor( $description, 'lis_job_description', array(
					'textarea_name' => 'lis_job_description',
					'textarea_rows' => 10,
					'media_buttons' => false,
					'teeny'         => true,
					'quicktags'     => true,
				) );
				?>
			</div>
		</fieldset>

		<fieldset>
			<legend><?php echo $lbl( 'The company', 'About you', 'About you' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></legend>
			<?php
			// Connect a Local Directory listing (0.64.0): the job shows under
			// "Now hiring" on the listing, and the listing fills name/site/logo.
			$my_listings = lis_directory_user_job_listings( $job ? (int) $job->post_author : get_current_user_id() );
			$listing_sel = (int) $meta( 'listing_id' );
			$get_listing = isset( $_GET['listing'] ) ? absint( $_GET['listing'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( ! $job && ! isset( $prefill['lis_job_listing_id'] ) ) {
				if ( $get_listing && in_array( $get_listing, wp_list_pluck( $my_listings, 'ID' ), true ) ) {
					$listing_sel = $get_listing;
				} elseif ( 1 === count( $my_listings ) ) {
					$listing_sel = (int) $my_listings[0]->ID;
				}
			}
			$add_listing = function_exists( 'lis_directory_add_listing_url' ) ? lis_directory_add_listing_url() : '';
			if ( $my_listings || $add_listing ) :
				?>
			<div class="lp-connect" data-kind="hiring">
				<p class="lp-connect-kick">Get found twice</p>
				<?php if ( $my_listings ) : ?>
					<p class="lp-connect-p">Connect your Local Directory listing and this job shows on your business page too, so people browsing the directory see you're hiring. We'll fill in your name, website and logo from it.</p>
					<label class="lp-connect-label" for="lis_job_listing_id">Your listing</label>
					<select id="lis_job_listing_id" name="lis_job_listing_id">
						<option value="0">Don't connect</option>
						<?php foreach ( $my_listings as $l ) : ?>
							<option value="<?php echo (int) $l->ID; ?>" data-name="<?php echo esc_attr( get_the_title( $l ) ); ?>" data-site="<?php echo esc_attr( (string) get_post_meta( $l->ID, '_lis_listing_website', true ) ); ?>" data-logo="<?php echo lis_directory_listing_logo_for_job( $l->ID ) ? '1' : ''; ?>" <?php selected( $listing_sel, $l->ID ); ?>><?php echo esc_html( get_the_title( $l ) ); ?></option>
						<?php endforeach; ?>
					</select>
				<?php else : ?>
					<p class="lp-connect-p">Businesses in the Local Directory can connect their job posts, so the job also shows on their business page where people are already looking. Your listing comes with a logo, hours and a map.</p>
					<p class="lp-connect-p"><a class="lp-connect-add" href="<?php echo esc_url( $add_listing ); ?>" target="_blank" rel="noopener">Add your business to the directory</a> <span>Opens in a new tab, so you won't lose this form.</span></p>
				<?php endif; ?>
			</div>
			<?php endif; ?>
			<p><label for="lis_job_company"><?php echo $lbl( 'Company name *', 'Your name *', 'Your first name *' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></label>
			<input type="text" id="lis_job_company" name="lis_job_company" value="<?php echo esc_attr( $company ); ?>" required /></p>
			<p data-kind-not="gig"><label for="lis_job_company_website"><?php echo $lbl( 'Company website', 'Website or portfolio' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <span class="lis-job-optional">(optional)</span></label>
			<input type="text" inputmode="url" autocapitalize="off" spellcheck="false" pattern="\s*\S*[^\s.]\.[^\s.]\S*\s*" title="A web address, like sandpointbakery.com" id="lis_job_company_website" name="lis_job_company_website" value="<?php echo esc_attr( $meta( 'company_website' ) ); ?>" placeholder="https://" /></p>
			<p data-kind-not="gig"><label for="lis_job_logo"><?php echo $lbl( 'Logo', 'Photo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <span class="lis-job-optional">(optional — PNG or JPG, under 2MB)</span></label>
			<?php if ( $job && has_post_thumbnail( $job->ID ) ) : ?>
				<span class="lis-job-form-logo"><?php echo get_the_post_thumbnail( $job->ID, 'thumbnail' ); ?> <label><input type="checkbox" name="lis_job_remove_logo" value="1" /> Remove</label></span>
			<?php endif; ?>
			<input type="file" id="lis_job_logo" name="lis_job_logo" accept="image/png,image/jpeg" />
			<?php if ( ! empty( $my_listings ) ) : ?><span class="lp-connect-logo"<?php echo ( $listing_sel && lis_directory_listing_logo_for_job( $listing_sel ) ) ? '' : ' hidden'; ?>>Leave this empty to use your listing's logo.</span><?php endif; ?></p>
		</fieldset>

		<fieldset>
			<legend><?php echo $lbl( 'How to apply', 'How to reach you', 'How neighbors reach you' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></legend>
			<p><label for="lis_job_apply_email"><?php echo $lbl( 'Application email', 'Your email', 'Your email' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></label>
			<input type="email" id="lis_job_apply_email" name="lis_job_apply_email" value="<?php echo esc_attr( $meta( 'apply_email' ) ); ?>" /></p>
			<p><label for="lis_job_apply_url"><?php echo $lbl( 'Application link', 'Link <span class="lis-job-optional">(website, photos of your work, LinkedIn)</span>', 'Link <span class="lis-job-optional">(optional, e.g. photos or a sign-up sheet)</span>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></label>
			<input type="text" inputmode="url" autocapitalize="off" spellcheck="false" pattern="\s*\S*[^\s.]\.[^\s.]\S*\s*" title="A web address, like sandpointbakery.com" id="lis_job_apply_url" name="lis_job_apply_url" value="<?php echo esc_attr( $meta( 'apply_url' ) ); ?>" placeholder="https://" /></p>
			<p class="lis-job-hint"><?php echo $lbl( 'Add at least one. Applicants go straight to you — we don\'t collect applications.', 'Add at least one. Employers contact you directly — it\'s shown on your post.', 'Add at least one. Neighbors contact you directly to offer a hand.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
			<p data-kind="hiring"<?php echo 'hiring' === $kind ? '' : ' hidden'; ?>><label for="lis_job_deadline">Application deadline <span class="lis-job-optional">(optional)</span></label>
			<input type="date" id="lis_job_deadline" name="lis_job_deadline" value="<?php echo esc_attr( $meta( 'deadline' ) ); ?>" /></p>
		</fieldset>

		<div class="lp-submit">
			<button type="submit" class="lis-job-btn lis-job-btn--primary"><?php echo $job ? 'Save changes' : ( $price ? 'Save &amp; continue' : $lbl( 'Post the job', 'Publish my profile', 'Post my gig' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static text. ?></button>
			<?php if ( ! $job ) : ?><small>You can edit or close it any time from My Job Postings.</small><?php endif; ?>
		</div>
	</form>
	<script>
	( function () {
		var form = document.currentScript.previousElementSibling;
		if ( ! form ) { return; }
		var wrap = form.closest( '.lis-job-formwrap' ) || form;
		function val( name ) { var f = form.querySelector( '[name="' + name + '"]' ); return f && ! f.disabled ? f.value.trim() : ''; }
		function kind() { return ( form.querySelector( 'input[name="lis_job_kind"]:checked' ) || form.querySelector( 'input[name="lis_job_kind"][type="hidden"]' ) || {} ).value || 'hiring'; }
		function sync() {
			var k = kind();
			wrap.setAttribute( 'data-kind-now', k );
			wrap.querySelectorAll( '[data-kind]' ).forEach( function ( el ) { el.hidden = el.getAttribute( 'data-kind' ) !== k; } );
			form.querySelectorAll( '[data-kind-not]' ).forEach( function ( el ) {
				el.hidden = el.getAttribute( 'data-kind-not' ).split( ' ' ).indexOf( k ) > -1;
				el.querySelectorAll( 'select,input' ).forEach( function ( f ) { f.disabled = el.hidden; } );
			} );
			preview();
		}
		// Live preview: the card as it will sit on the work board.
		var card = null; // the preview sits after this script, so look it up once the page is parsed
		function txt( sel, s ) { var el = card.querySelector( sel ); if ( el ) { el.textContent = s; el.hidden = ! s; } }
		function preview() {
			card = card || wrap.querySelector( '.lp-card' );
			if ( ! card ) { return; }
			var k = kind(), title = val( 'lis_job_title' ), name = val( 'lis_job_company' ), where = val( 'lis_job_location' ), when = val( 'lis_job_when' );
			var min = val( 'lis_job_salary_min' ), max = val( 'lis_job_salary_max' ), per = form.querySelector( '[name="lis_job_salary_period"]' );
			var perTxt = per && per.value ? ' ' + per.options[ per.selectedIndex ].text : '';
			var pay = min || max ? '$' + ( min && max ? min + '–' + max : ( min || max ) ) + perTxt : '';
			card.setAttribute( 'data-k', k );
			var ph = { gig: [ 'Rake leaves in the front yard', 'Your name' ], hiring: [ 'Line cook, evenings', 'Your business' ], seeking: [ 'Handyman and snow removal', 'Your name' ] }[ k ];
			if ( k === 'seeking' ) {
				txt( '.lp-card-h', name || ph[ 1 ] );
				txt( '.lp-card-s', title || ph[ 0 ] );
			} else {
				txt( '.lp-card-h', title || ph[ 0 ] );
				txt( '.lp-card-s', k === 'gig' ? [ where, when ].filter( Boolean ).join( ' · ' ) || 'Where · When' : [ name || ph[ 1 ], where ].filter( Boolean ).join( ' · ' ) );
			}
			txt( '.lp-card-pay', pay );
			var av = card.querySelector( '.lp-card-av' ); if ( av ) { av.textContent = ( ( k === 'hiring' || k === 'seeking' ? name : title ) || '?' ).charAt( 0 ).toUpperCase(); }
			var skills = card.querySelector( '.lp-card-skills' );
			if ( skills ) {
				var list = k === 'seeking' ? val( 'lis_job_skills' ).split( /[,;\n]+/ ).map( function ( s ) { return s.trim(); } ).filter( Boolean ).slice( 0, 4 ) : [];
				skills.innerHTML = '';
				list.forEach( function ( s ) { var li = document.createElement( 'li' ); li.textContent = s; skills.appendChild( li ); } );
				skills.hidden = ! list.length;
			}
		}
		// Picking a listing fills empty company fields from it.
		var pick = form.querySelector( '#lis_job_listing_id' );
		function fillFromListing() {
				var o = pick.options[ pick.selectedIndex ];
				[ [ 'lis_job_company', o.getAttribute( 'data-name' ) ], [ 'lis_job_company_website', o.getAttribute( 'data-site' ) ] ].forEach( function ( p ) {
					var f = form.querySelector( '[name="' + p[ 0 ] + '"]' );
					if ( f && ! f.value.trim() && p[ 1 ] ) { f.value = p[ 1 ]; }
				} );
				var note = form.querySelector( '.lp-connect-logo' );
				if ( note ) { note.hidden = ! o.getAttribute( 'data-logo' ); }
				preview();
		}
		if ( pick ) {
			pick.addEventListener( 'change', fillFromListing );
			if ( pick.value !== '0' ) { fillFromListing(); }
		}
		form.querySelectorAll( 'input[name="lis_job_kind"]' ).forEach( function ( r ) { r.addEventListener( 'change', sync ); } );
		form.addEventListener( 'input', preview );
		form.addEventListener( 'change', preview );
		sync();
		if ( document.readyState === 'loading' ) { document.addEventListener( 'DOMContentLoaded', preview ); }
	}() );
	</script>
	</div>
	<aside class="lp-side" aria-hidden="true">
		<p class="lp-side-k">Your post will look like this</p>
		<div class="lp-card" data-k="<?php echo esc_attr( $kind ); ?>">
			<span class="lp-card-kind"><?php echo $lbl( 'Job', 'Available for work', 'Local gig' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static text. ?></span>
			<div class="lp-card-row">
				<span class="lp-card-av">?</span>
				<span class="lp-card-t"><b class="lp-card-h"></b><small class="lp-card-s"></small></span>
				<em class="lp-card-pay" hidden></em>
			</div>
			<ul class="lp-card-skills" hidden></ul>
		</div>
		<p class="lp-side-note"><?php echo $lbl( 'Shows in the Jobs column on the work board.', 'Shows in Available for Work, under every town you pick.', 'Shows in Local Gigs on the work board.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static text. ?></p>
	</aside>
	</div>
	<?php
	echo '</div>';
	return ob_get_clean();
}

/* ---------- Save ---------- */

/**
 * Upload the optional logo. Returns the attachment id, or 0 (with an error key
 * appended when a file WAS supplied but is bad).
 */
function lis_directory_job_handle_logo_upload( array &$errors ) {
	if ( empty( $_FILES['lis_job_logo'] ) || empty( $_FILES['lis_job_logo']['name'] ) || UPLOAD_ERR_NO_FILE === $_FILES['lis_job_logo']['error'] ) {
		return 0;
	}
	$file = $_FILES['lis_job_logo'];
	if ( UPLOAD_ERR_OK !== $file['error'] ) {
		$errors[] = 'logo_failed';
		return 0;
	}
	if ( $file['size'] > 2 * MB_IN_BYTES ) {
		$errors[] = 'logo_too_large';
		return 0;
	}
	$type = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'] );
	if ( empty( $type['ext'] ) || ! in_array( $type['ext'], array( 'jpg', 'jpeg', 'png' ), true ) || false === @getimagesize( $file['tmp_name'] ) ) { // phpcs:ignore -- failure handled here.
		$errors[] = 'logo_type';
		return 0;
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	$restrict = function () {
		return array( 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png' );
	};
	add_filter( 'upload_mimes', $restrict );
	$attachment_id = media_handle_sideload( $file, 0 );
	remove_filter( 'upload_mimes', $restrict );

	if ( is_wp_error( $attachment_id ) ) {
		$errors[] = 'logo_failed';
		return 0;
	}
	return (int) $attachment_id;
}

function lis_directory_handle_job_save() {
	$fallback = home_url( '/' );
	$back     = isset( $_POST['lis_job_redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['lis_job_redirect_to'] ) ), $fallback ) : $fallback;

	if ( ! is_user_logged_in() ) {
		wp_die( 'You must be logged in to post a job.' );
	}
	$job_id = isset( $_POST['job_id'] ) ? absint( $_POST['job_id'] ) : 0;
	if ( ! isset( $_POST['lis_job_save_nonce'] ) || ! wp_verify_nonce( $_POST['lis_job_save_nonce'], 'lis_job_save_' . $job_id ) ) {
		wp_die( 'Security check failed. Please go back and try again.' );
	}
	if ( $job_id && ! lis_directory_user_can_manage_job( $job_id ) ) {
		wp_die( 'You can only edit your own job posts.' );
	}
	if ( ! $job_id && function_exists( 'lis_account_email_confirmed' ) && ! lis_account_email_confirmed() ) {
		wp_die( 'Please confirm your email address before posting a job. Check your inbox for the confirmation link, or go back and use "Resend confirmation email".', 'Confirm your email', array( 'response' => 403, 'back_link' => true ) );
	}

	$src    = wp_unslash( $_POST );
	$errors = lis_directory_validate_job_fields( $src );
	if ( '' === trim( isset( $src['lis_job_description'] ) ? wp_strip_all_tags( $src['lis_job_description'] ) : '' ) ) {
		$errors[] = 'description';
	}
	$logo_id = $errors ? 0 : lis_directory_job_handle_logo_upload( $errors );

	if ( $errors ) {
		set_transient( 'lis_job_form_' . get_current_user_id(), $src, 10 * MINUTE_IN_SECONDS );
		wp_safe_redirect( add_query_arg( 'lis_job_error', implode( ',', array_unique( $errors ) ), $back ) );
		exit;
	}

	$title       = sanitize_text_field( $src['lis_job_title'] );
	$description = wp_kses_post( $src['lis_job_description'] );

	if ( $job_id ) {
		wp_update_post( array( 'ID' => $job_id, 'post_title' => $title, 'post_content' => $description ) );
		lis_directory_save_job_fields( $job_id, $src );
		wp_set_post_terms( $job_id, array( (int) $src['lis_job_category'] ), 'lis_job_category' );
		lis_directory_job_apply_logo( $job_id, $logo_id, ! empty( $src['lis_job_remove_logo'] ) );
		wp_safe_redirect( add_query_arg( array( 'job_id' => $job_id, 'lis_job_updated' => '1' ), $back ) );
		exit;
	}

	$staff    = current_user_can( 'edit_others_posts' );
	$new_id   = wp_insert_post( array(
		'post_type'    => 'lis_job',
		'post_status'  => 'draft',
		'post_title'   => $title,
		'post_content' => $description,
		'post_author'  => get_current_user_id(),
	), true );
	if ( is_wp_error( $new_id ) || ! $new_id ) {
		set_transient( 'lis_job_form_' . get_current_user_id(), $src, 10 * MINUTE_IN_SECONDS );
		wp_safe_redirect( add_query_arg( 'lis_job_error', 'save_failed', $back ) );
		exit;
	}
	lis_directory_save_job_fields( $new_id, $src );
	wp_set_post_terms( $new_id, array( (int) $src['lis_job_category'] ), 'lis_job_category' );
	lis_directory_job_apply_logo( $new_id, $logo_id, false );

	if ( $staff ) {
		wp_update_post( array( 'ID' => $new_id, 'post_status' => 'publish' ) );
		wp_safe_redirect( get_permalink( $new_id ) );
		exit;
	}

	$checkout = lis_directory_get_job_checkout_url( $new_id );
	if ( $checkout ) {
		update_post_meta( $new_id, '_lis_job_awaiting_payment', 1 );
		wp_safe_redirect( $checkout );
		exit;
	}

	// Free posting (no Job Posting product configured): live right away. The
	// publish hook starts its posting window. The admin gets a heads-up email
	// with an edit link, so a bad post can be pulled quickly.
	wp_update_post( array( 'ID' => $new_id, 'post_status' => 'publish' ) );
	wp_mail(
		get_option( 'admin_email' ),
		'New job board post: ' . $title,
		"A new post just went live on the job board (" . ( 'seeking' === lis_directory_get_job_kind( $new_id ) ? 'looking for work' : lis_directory_get_job_kind( $new_id ) ) . "):\n\n" . $title . "\n" . get_permalink( $new_id ) . "\n\nEdit or remove it: " . admin_url( 'post.php?post=' . $new_id . '&action=edit' ) . "\n"
	);
	wp_safe_redirect( add_query_arg( 'lis_job_posted', '1', get_permalink( $new_id ) ) );
	exit;
}

function lis_directory_job_apply_logo( $job_id, $new_logo_id, $remove ) {
	if ( $new_logo_id ) {
		set_post_thumbnail( $job_id, $new_logo_id );
	} elseif ( $remove ) {
		delete_post_thumbnail( $job_id );
	}
}

/* ---------- Dashboard ---------- */

function lis_directory_render_job_dashboard_shortcode() {
	wp_enqueue_style( 'lis-directory-jobs', LIS_DIRECTORY_URL . 'assets/css/jobs.css', array(), LIS_DIRECTORY_VERSION );

	if ( ! is_user_logged_in() ) {
		return '<p class="lis-job-notice">Please <a href="' . esc_url( wp_login_url( get_permalink() ) ) . '">log in</a> to see your job postings.</p>';
	}

	$jobs = get_posts( array(
		'post_type'      => 'lis_job',
		'post_status'    => array( 'publish', 'draft', 'pending', 'future' ),
		'author'         => get_current_user_id(),
		'posts_per_page' => -1,
		'orderby'        => 'date',
		'order'          => 'DESC',
	) );

	$messages = array(
		'fill'   => 'Marked as filled — it\'s off the job board.',
		'reopen' => 'Reopened.',
		'delete' => 'Job deleted.',
		'renew'  => 'Renewed — it\'s back on the job board.',
	);
	$msg = isset( $_GET['lis_job_msg'] ) ? sanitize_key( wp_unslash( $_GET['lis_job_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	ob_start();
	echo '<div class="lis-job-dashboard">';
	if ( isset( $messages[ $msg ] ) ) {
		echo '<div class="lis-job-notice lis-job-notice--success">' . esc_html( $messages[ $msg ] ) . '</div>';
	}
	$post_url = lis_directory_get_job_page_url( 'submit' );
	if ( $post_url ) {
		echo '<p><a class="lis-job-btn lis-job-btn--primary" href="' . esc_url( $post_url ) . '">Post a new job</a></p>';
	}

	if ( ! $jobs ) {
		echo '<p class="lis-job-empty">You haven\'t posted any jobs yet.</p></div>';
		return ob_get_clean();
	}

	echo '<div class="lis-job-dash-list">';
	foreach ( $jobs as $job ) {
		$id      = $job->ID;
		$label   = lis_directory_get_job_status_label( $id );
		$filled  = (bool) get_post_meta( $id, '_lis_job_filled', true );
		$expiry  = (string) get_post_meta( $id, '_lis_job_expiry', true );
		$edit    = lis_directory_get_job_edit_url( $id );
		$pay     = lis_directory_get_job_checkout_url( $id );
		$action  = function ( $do ) use ( $id ) {
			return wp_nonce_url( add_query_arg( array( 'action' => 'lis_directory_job_action', 'do' => $do, 'job_id' => $id ), admin_url( 'admin-post.php' ) ), 'lis_job_action_' . $id );
		};
		echo '<div class="lis-job-dash-item">';
		echo '<div class="lis-job-dash-main">';
		echo 'publish' === $job->post_status
			? '<a class="lis-job-dash-title" href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( $job->post_title ) . '</a>'
			: '<span class="lis-job-dash-title">' . esc_html( $job->post_title ) . '</span>';
		echo ' <span class="lis-job-status lis-job-status--' . esc_attr( sanitize_html_class( strtolower( str_replace( ' ', '-', $label ) ) ) ) . '">' . esc_html( $label ) . '</span>';
		if ( $expiry && 'publish' === $job->post_status && ! $filled ) {
			echo '<span class="lis-job-dash-meta">Live until ' . esc_html( mysql2date( get_option( 'date_format' ), $expiry ) ) . '</span>';
		}
		echo '</div><div class="lis-job-dash-actions">';
		if ( $edit ) {
			echo '<a href="' . esc_url( $edit ) . '">Edit</a>';
		}
		if ( $pay && get_post_meta( $id, '_lis_job_awaiting_payment', true ) ) {
			echo '<a class="lis-job-dash-pay" href="' . esc_url( $pay ) . '">Pay &amp; publish</a>';
		} elseif ( $pay && ! $filled && ( 'publish' === $job->post_status || get_post_meta( $id, '_lis_job_expired', true ) ) ) {
			echo '<a class="lis-job-dash-pay" href="' . esc_url( $pay ) . '">' . ( 'publish' === $job->post_status ? 'Extend' : 'Renew' ) . '</a>';
		}
		if ( ! $pay && ! $filled && 'publish' !== $job->post_status && get_post_meta( $id, '_lis_job_expired', true ) ) {
			echo '<a class="lis-job-dash-pay" href="' . esc_url( $action( 'renew' ) ) . '">Renew (free)</a>';
		}
		if ( 'publish' === $job->post_status || $filled ) {
			echo $filled
				? '<a href="' . esc_url( $action( 'reopen' ) ) . '">Reopen</a>'
				: '<a href="' . esc_url( $action( 'fill' ) ) . '">Mark filled</a>';
		}
		echo '<a class="lis-job-dash-delete" href="' . esc_url( $action( 'delete' ) ) . '" onclick="return confirm(\'Delete this job post?\');">Delete</a>';
		echo '</div></div>';
	}
	echo '</div></div>';
	return ob_get_clean();
}

/**
 * Dashboard actions: mark filled / reopen / delete (to trash). Plain
 * nonce-protected GET links, same style as the plugin's other admin-post links.
 */
function lis_directory_handle_job_action() {
	$job_id = isset( $_GET['job_id'] ) ? absint( $_GET['job_id'] ) : 0;
	$do     = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
	if ( ! $job_id || ! lis_directory_user_can_manage_job( $job_id ) ) {
		wp_die( 'You can only manage your own job posts.' );
	}
	check_admin_referer( 'lis_job_action_' . $job_id );

	if ( 'fill' === $do ) {
		update_post_meta( $job_id, '_lis_job_filled', 1 );
	} elseif ( 'reopen' === $do ) {
		delete_post_meta( $job_id, '_lis_job_filled' );
	} elseif ( 'delete' === $do ) {
		wp_trash_post( $job_id );
	} elseif ( 'renew' === $do ) {
		// Free renewal only — a paid board renews through checkout instead.
		if ( '' !== lis_directory_get_job_checkout_url( $job_id ) || ! get_post_meta( $job_id, '_lis_job_expired', true ) ) {
			wp_die( 'This post can\'t be renewed here.' );
		}
		wp_update_post( array( 'ID' => $job_id, 'post_status' => 'publish' ) ); // The publish hook gives it a fresh posting window.
	} else {
		wp_die( 'Unknown action.' );
	}

	$dash = lis_directory_get_job_page_url( 'dashboard' );
	wp_safe_redirect( add_query_arg( 'lis_job_msg', $do, $dash ? $dash : home_url( '/' ) ) );
	exit;
}
