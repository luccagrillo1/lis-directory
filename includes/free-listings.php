<?php
/**
 * Free listings (0.76.0).
 *
 * Two ways for an admin to give a business a listing without payment, both
 * ending up in the same place (lis_directory_free_listing_grant()):
 *
 * 1. Gift link — LIS Listings → Free listings → "Give a free listing". Type
 *    an email, pick Standard or Featured and how long, and we email them a
 *    one-time link to the normal Add Listing form. With the link, the form's
 *    "Pick a plan" step becomes "Your free listing" and Submit publishes
 *    straight away, no checkout. The clock starts when they publish.
 * 2. Toggle — a "Free listing" box on every listing's edit screen in
 *    wp-admin: tick it, pick a plan and an end date (or Forever).
 *
 * A free listing rides on the existing expiry system: its end date is the
 * listing's `_lis_listing_expiry` (or `_lis_listing_never_expire` for
 * Forever), so the daily sweep drafts it when it ends, and My Listings
 * offers "Keep it listed / Renew: Standard (annual)" exactly as it does for
 * any listing on a term. A week before the end the owner gets an email
 * asking them to pick a plan. Paying for a plan ends the free period
 * (the subscription takes over).
 *
 * Meta on the listing:
 *   _lis_listing_free            1 while free
 *   _lis_listing_free_plan       standard | featured
 *   _lis_listing_free_until      Y-m-d, or '' for forever
 *   _lis_listing_free_source     'admin' or 'gift:<token>'
 *   _lis_listing_free_since      Y-m-d
 *   _lis_listing_free_reminded   Y-m-d the week-before email went out
 *   _lis_listing_free_set_never  1 when Forever is what set never_expire
 *   _lis_listing_featured_via_free 1 when the free plan is what made it Featured
 *   _lis_listing_free_ended      Y-m-d|why, kept after it ends
 *   _lis_listing_gift_token      on a "Save & finish later" draft made with a gift link
 *
 * Gift links live in the option `lis_directory_free_gifts` (token => row).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', 'lis_directory_free_listings_menu', 20 );
add_action( 'admin_post_lis_directory_free_gift_create', 'lis_directory_free_gift_handle_create' );
add_action( 'admin_post_lis_directory_free_gift_action', 'lis_directory_free_gift_handle_action' );
add_action( 'add_meta_boxes', 'lis_directory_free_listing_add_meta_box' );
add_action( 'save_post_lis_listing', 'lis_directory_free_listing_save_meta_box', 20 );
add_action( 'template_redirect', 'lis_directory_free_gift_remember_cookie' );
add_action( 'lis_directory_daily_expiry_check', 'lis_directory_free_listing_send_reminders', 20 );
add_action( 'lis_directory_listing_expired', 'lis_directory_free_listing_on_expired' );
add_action( 'lis_directory_listing_paid', 'lis_directory_free_listing_on_paid', 10, 2 );

const LIS_DIRECTORY_FREE_GIFTS_OPTION = 'lis_directory_free_gifts';
const LIS_DIRECTORY_FREE_GIFT_COOKIE  = 'lis_gift';

/* ------------------------------------------------------------------ */
/* Core: grant / end                                                   */
/* ------------------------------------------------------------------ */

function lis_directory_free_plans() {
	return array(
		'standard' => 'Standard',
		'featured' => 'Featured',
	);
}

/** Lengths offered for gift links. */
function lis_directory_free_lengths() {
	return array(
		'3m'      => '3 months',
		'6m'      => '6 months',
		'1y'      => '1 year',
		'2y'      => '2 years',
		'forever' => 'Forever',
	);
}

/** End date (Y-m-d) for a length key counted from today, '' for forever. */
function lis_directory_free_until_from_length( $length ) {
	$map = array( '3m' => '+3 months', '6m' => '+6 months', '1y' => '+1 year', '2y' => '+2 years' );
	if ( ! isset( $map[ $length ] ) ) {
		return '';
	}
	return wp_date( 'Y-m-d', strtotime( $map[ $length ], current_time( 'timestamp', true ) ) );
}

function lis_directory_is_free_listing( $listing_id ) {
	return (bool) get_post_meta( $listing_id, '_lis_listing_free', true );
}

/** "Dec 6, 2027" or "Forever". */
function lis_directory_free_until_label( $until ) {
	return '' === (string) $until ? 'Forever' : wp_date( 'M j, Y', strtotime( $until . ' 12:00:00' ) );
}

/**
 * Make a listing free: publish it, set its end date, and (for Featured)
 * feature it. Safe to call again on a listing that's already free — it just
 * updates the plan/date.
 *
 * @param int    $listing_id
 * @param string $plan   standard|featured
 * @param string $until  Y-m-d, or '' for forever
 * @param string $source 'admin' or 'gift:<token>'
 */
function lis_directory_free_listing_grant( $listing_id, $plan, $until, $source = 'admin' ) {
	$listing_id = (int) $listing_id;
	if ( ! $listing_id || 'lis_listing' !== get_post_type( $listing_id ) ) {
		return false;
	}
	$plan  = isset( lis_directory_free_plans()[ $plan ] ) ? $plan : 'standard';
	$until = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $until ) ? $until : '';

	$was_free   = lis_directory_is_free_listing( $listing_id );
	$prev_until = (string) get_post_meta( $listing_id, '_lis_listing_free_until', true );

	// Publish FIRST: wp_update_post re-runs every save_post_lis_listing box
	// with the current form, which would overwrite Featured / Never expires
	// if we set them before.
	if ( in_array( get_post_status( $listing_id ), array( 'draft', 'pending', 'auto-draft' ), true ) ) {
		wp_update_post( array( 'ID' => $listing_id, 'post_status' => 'publish' ) );
	}

	update_post_meta( $listing_id, '_lis_listing_free', 1 );
	update_post_meta( $listing_id, '_lis_listing_free_plan', $plan );
	update_post_meta( $listing_id, '_lis_listing_free_until', $until );
	if ( ! $was_free ) {
		update_post_meta( $listing_id, '_lis_listing_free_source', $source );
		update_post_meta( $listing_id, '_lis_listing_free_since', wp_date( 'Y-m-d' ) );
		delete_post_meta( $listing_id, '_lis_listing_free_ended' );
	}
	if ( ! $was_free || $prev_until !== $until ) {
		delete_post_meta( $listing_id, '_lis_listing_free_reminded' );
	}

	// End date → the listing's own expiry, so the daily sweep handles the end.
	if ( '' !== $until ) {
		update_post_meta( $listing_id, '_lis_listing_expiry', $until . ' 23:59:59' );
		if ( get_post_meta( $listing_id, '_lis_listing_free_set_never', true ) ) {
			delete_post_meta( $listing_id, '_lis_listing_free_set_never' );
			update_post_meta( $listing_id, '_lis_listing_never_expire', false );
		}
	} elseif ( ! get_post_meta( $listing_id, '_lis_listing_never_expire', true ) ) {
		update_post_meta( $listing_id, '_lis_listing_never_expire', true );
		update_post_meta( $listing_id, '_lis_listing_free_set_never', 1 );
	}

	// Featured on the free plan; taken back if the plan drops to Standard.
	if ( 'featured' === $plan ) {
		if ( ! get_post_meta( $listing_id, '_lis_listing_featured', true ) ) {
			update_post_meta( $listing_id, '_lis_listing_featured', true );
			update_post_meta( $listing_id, '_lis_listing_featured_via_free', 1 );
		}
	} elseif ( get_post_meta( $listing_id, '_lis_listing_featured_via_free', true ) ) {
		delete_post_meta( $listing_id, '_lis_listing_featured_via_free' );
		update_post_meta( $listing_id, '_lis_listing_featured', false );
	}

	delete_post_meta( $listing_id, '_lis_listing_expired' );
	delete_post_meta( $listing_id, '_lis_listing_gift_token' );
	return true;
}

/**
 * Stop a listing being free.
 *
 * @param string $why admin (unticked / "End free" — drafts it unless a paid
 *                    plan keeps it live), expired (the sweep already drafted
 *                    it), paid (a subscription takes over).
 */
function lis_directory_free_listing_end( $listing_id, $why = 'admin' ) {
	$listing_id = (int) $listing_id;
	if ( ! lis_directory_is_free_listing( $listing_id ) ) {
		return;
	}

	// Unpublish FIRST (see the note in grant()): would anything paid keep it
	// live once the free Featured is gone?
	if ( 'admin' === $why ) {
		$featured_paid = get_post_meta( $listing_id, '_lis_listing_featured', true ) && ! get_post_meta( $listing_id, '_lis_listing_featured_via_free', true );
		$paid          = get_post_meta( $listing_id, '_lis_listing_standard_active', true ) || $featured_paid
			|| ( function_exists( 'lis_directory_listing_is_active_showcase' ) && lis_directory_listing_is_active_showcase( $listing_id ) );
		if ( ! $paid ) {
			// Same end state as any listing whose term ran out: draft + Expired,
			// so My Listings offers "Renew".
			if ( 'publish' === get_post_status( $listing_id ) ) {
				wp_update_post( array( 'ID' => $listing_id, 'post_status' => 'draft' ) );
				update_post_meta( $listing_id, '_lis_listing_expired', 1 );
			}
			update_post_meta( $listing_id, '_lis_listing_expiry', current_time( 'mysql' ) );
		}
	}

	if ( get_post_meta( $listing_id, '_lis_listing_featured_via_free', true ) ) {
		delete_post_meta( $listing_id, '_lis_listing_featured_via_free' );
		update_post_meta( $listing_id, '_lis_listing_featured', false );
	}
	if ( get_post_meta( $listing_id, '_lis_listing_free_set_never', true ) ) {
		delete_post_meta( $listing_id, '_lis_listing_free_set_never' );
		update_post_meta( $listing_id, '_lis_listing_never_expire', false );
	}
	foreach ( array( '_lis_listing_free', '_lis_listing_free_plan', '_lis_listing_free_until', '_lis_listing_free_reminded' ) as $key ) {
		delete_post_meta( $listing_id, $key );
	}
	update_post_meta( $listing_id, '_lis_listing_free_ended', wp_date( 'Y-m-d' ) . '|' . $why );
}

/** The daily sweep just drafted this listing (its end date passed). */
function lis_directory_free_listing_on_expired( $listing_id ) {
	if ( ! lis_directory_is_free_listing( $listing_id ) ) {
		return;
	}
	$plan = (string) get_post_meta( $listing_id, '_lis_listing_free_plan', true );
	lis_directory_free_listing_end( $listing_id, 'expired' );
	lis_directory_free_listing_email_owner( $listing_id, 'ended', $plan );
}

/** A paid order for this listing went through: the subscription takes over. */
function lis_directory_free_listing_on_paid( $listing_id, $tier ) {
	if ( ! lis_directory_is_free_listing( $listing_id ) ) {
		return;
	}
	if ( in_array( $tier, array( 'featured', 'showcase' ), true ) ) {
		delete_post_meta( $listing_id, '_lis_listing_featured_via_free' ); // Paid for now — keep it.
	}
	lis_directory_free_listing_end( $listing_id, 'paid' );
}

/**
 * Daily: a week before a free listing ends, email the owner to pick a plan.
 * Runs after the expiry sweep on the same cron hook.
 */
function lis_directory_free_listing_send_reminders() {
	$today = wp_date( 'Y-m-d' );
	$soon  = wp_date( 'Y-m-d', strtotime( '+7 days', current_time( 'timestamp', true ) ) );
	$due   = get_posts( array(
		'post_type'      => 'lis_listing',
		'post_status'    => 'publish',
		'posts_per_page' => 200,
		'fields'         => 'ids',
		'meta_query'     => array(
			'relation' => 'AND',
			array( 'key' => '_lis_listing_free', 'value' => '1' ),
			array( 'key' => '_lis_listing_free_until', 'value' => array( $today, $soon ), 'compare' => 'BETWEEN', 'type' => 'DATE' ),
			array( 'key' => '_lis_listing_free_reminded', 'compare' => 'NOT EXISTS' ),
		),
	) );
	foreach ( $due as $listing_id ) {
		if ( get_post_meta( $listing_id, '_lis_listing_standard_active', true ) ) {
			continue; // Already paying.
		}
		lis_directory_free_listing_email_owner( $listing_id, 'reminder' );
		update_post_meta( $listing_id, '_lis_listing_free_reminded', $today );
	}
}

/** Where an owner picks a plan: My Listings, else the site home. */
function lis_directory_free_listing_plan_url() {
	$url = function_exists( 'lis_directory_account_page_url' ) ? lis_directory_account_page_url( 'listings' ) : '';
	return $url ? $url : home_url( '/' );
}

/**
 * @param string $kind reminder | ended
 */
function lis_directory_free_listing_email_owner( $listing_id, $kind, $plan = '' ) {
	$owner = get_userdata( (int) get_post_field( 'post_author', $listing_id ) );
	$to    = $owner ? $owner->user_email : (string) get_post_meta( $listing_id, '_lis_listing_email', true );
	if ( ! $to || ! is_email( $to ) ) {
		return false;
	}
	$site  = html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );
	$title = html_entity_decode( get_post_field( 'post_title', $listing_id ), ENT_QUOTES, 'UTF-8' );
	$name  = $owner && $owner->first_name ? $owner->first_name : '';
	$hi    = $name ? "Hi {$name}," : 'Hi,';
	$link  = lis_directory_free_listing_plan_url();

	if ( 'reminder' === $kind ) {
		$until   = lis_directory_free_until_label( get_post_meta( $listing_id, '_lis_listing_free_until', true ) );
		$subject = "Your free listing for {$title} ends {$until}";
		$body    = "{$hi}\n\n"
			. "Your free listing for {$title} on {$site} ends on {$until}.\n\n"
			. "To keep it up, pick a plan before then. Go to My Listings and choose \"Keep it listed\":\n{$link}\n\n"
			. "If you don't, the listing comes down on that date. Nothing is deleted, and you can renew it later.\n\n"
			. "Thanks for being part of the directory!\n{$site}";
	} else {
		$subject = "Your free listing for {$title} has ended";
		$body    = "{$hi}\n\n"
			. "Your free listing for {$title} on {$site} has ended, so it's off the directory for now. Nothing is deleted.\n\n"
			. "To bring it back, go to My Listings and choose \"Renew\":\n{$link}\n\n"
			. "{$site}";
	}
	return wp_mail( $to, $subject, $body, array( 'Reply-To: ' . get_option( 'admin_email' ) ) );
}

/* ------------------------------------------------------------------ */
/* Gift links                                                          */
/* ------------------------------------------------------------------ */

function lis_directory_free_gifts() {
	$gifts = get_option( LIS_DIRECTORY_FREE_GIFTS_OPTION, array() );
	return is_array( $gifts ) ? $gifts : array();
}

function lis_directory_free_gifts_save( array $gifts ) {
	update_option( LIS_DIRECTORY_FREE_GIFTS_OPTION, $gifts, false );
}

function lis_directory_free_gift_get( $token ) {
	$token = preg_replace( '/[^A-Za-z0-9]/', '', (string) $token );
	if ( '' === $token ) {
		return null;
	}
	$gifts = lis_directory_free_gifts();
	return isset( $gifts[ $token ] ) ? $gifts[ $token ] + array( 'token' => $token ) : null;
}

/** A gift link that can still be used. */
function lis_directory_free_gift_usable( $token ) {
	$gift = lis_directory_free_gift_get( $token );
	return ( $gift && 'sent' === $gift['status'] ) ? $gift : null;
}

function lis_directory_free_gift_url( $token ) {
	$base = function_exists( 'lis_directory_add_listing_url' ) ? lis_directory_add_listing_url() : '';
	if ( ! $base ) {
		$base = home_url( '/services/local-directory/add-listing/' );
	}
	return add_query_arg( 'lis_gift', rawurlencode( $token ), $base );
}

/**
 * The gift link this visitor arrived with: ?lis_gift=, else the cookie set
 * when they first opened it (it has to survive logging in / signing up).
 */
function lis_directory_free_gift_current() {
	$token = '';
	if ( isset( $_GET['lis_gift'] ) ) {
		$token = sanitize_text_field( wp_unslash( $_GET['lis_gift'] ) );
	} elseif ( isset( $_COOKIE[ LIS_DIRECTORY_FREE_GIFT_COOKIE ] ) ) {
		$token = sanitize_text_field( wp_unslash( $_COOKIE[ LIS_DIRECTORY_FREE_GIFT_COOKIE ] ) );
	}
	return '' !== $token ? lis_directory_free_gift_usable( $token ) : null;
}

function lis_directory_free_gift_remember_cookie() {
	if ( empty( $_GET['lis_gift'] ) || headers_sent() ) {
		return;
	}
	$gift = lis_directory_free_gift_usable( sanitize_text_field( wp_unslash( $_GET['lis_gift'] ) ) );
	if ( $gift ) {
		setcookie( LIS_DIRECTORY_FREE_GIFT_COOKIE, $gift['token'], time() + 60 * DAY_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
	}
}

function lis_directory_free_gift_forget_cookie() {
	if ( ! headers_sent() ) {
		setcookie( LIS_DIRECTORY_FREE_GIFT_COOKIE, '', time() - HOUR_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
	}
}

/** "Standard listing, free for 1 year". */
function lis_directory_free_gift_summary( array $gift ) {
	$plans   = lis_directory_free_plans();
	$lengths = lis_directory_free_lengths();
	$plan    = isset( $plans[ $gift['plan'] ] ) ? $plans[ $gift['plan'] ] : 'Standard';
	$length  = isset( $lengths[ $gift['length'] ] ) ? $lengths[ $gift['length'] ] : '1 year';
	return 'forever' === $gift['length'] ? "{$plan} listing, free for good" : "{$plan} listing, free for {$length}";
}

/**
 * Redeem: make the listing free and mark the link used. Emails whoever sent
 * the link so they know it was used.
 */
function lis_directory_free_gift_redeem( $token, $listing_id ) {
	$gift = lis_directory_free_gift_usable( $token );
	if ( ! $gift ) {
		return false;
	}
	$until = lis_directory_free_until_from_length( $gift['length'] );
	lis_directory_free_listing_grant( $listing_id, $gift['plan'], $until, 'gift:' . $gift['token'] );

	$gifts                              = lis_directory_free_gifts();
	$gifts[ $gift['token'] ]['status']     = 'used';
	$gifts[ $gift['token'] ]['listing_id'] = (int) $listing_id;
	$gifts[ $gift['token'] ]['used_by']    = get_current_user_id();
	$gifts[ $gift['token'] ]['used_at']    = time();
	lis_directory_free_gifts_save( $gifts );
	lis_directory_free_gift_forget_cookie();

	$sender = get_userdata( (int) $gift['created_by'] );
	$to     = $sender ? $sender->user_email : get_option( 'admin_email' );
	$title  = html_entity_decode( get_post_field( 'post_title', $listing_id ), ENT_QUOTES, 'UTF-8' );
	wp_mail(
		$to,
		"Free listing used: {$title}",
		"{$gift['email']} used the free listing link you sent.\n\n"
		. "{$title} is now live: " . get_permalink( $listing_id ) . "\n"
		. lis_directory_free_gift_summary( $gift ) . ( '' !== $until ? ', until ' . lis_directory_free_until_label( $until ) : '' ) . ".\n\n"
		. 'All free listings: ' . admin_url( 'edit.php?post_type=lis_listing&page=lis_free_listings' )
	);
	return true;
}

function lis_directory_free_gift_send_email( array $gift ) {
	$site   = html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );
	$sender = get_userdata( (int) $gift['created_by'] );
	$from   = $sender && $sender->display_name ? $sender->display_name : $site;
	$hi     = '' !== $gift['name'] ? "Hi {$gift['name']}," : 'Hi,';
	$what   = lis_directory_free_gift_summary( $gift );
	$note   = '' !== $gift['note'] ? "\n{$gift['note']}\n" : '';
	$body   = "{$hi}\n\n"
		. "{$from} at {$site} set you up with a free listing in our Local Directory: a {$what}.\n"
		. $note . "\n"
		. "Add your business here (no payment needed):\n" . lis_directory_free_gift_url( $gift['token'] ) . "\n\n"
		. "You'll log in or create an account first, then fill in your business details. The link works once.\n\n"
		. "{$site}";
	return wp_mail( $gift['email'], "A free listing on {$site}, for you", $body, array( 'Reply-To: ' . ( $sender ? $sender->user_email : get_option( 'admin_email' ) ) ) );
}

/* ------------------------------------------------------------------ */
/* Admin page: LIS Listings → Free listings                            */
/* ------------------------------------------------------------------ */

function lis_directory_free_listings_cap() {
	return apply_filters( 'lis_directory_free_listings_cap', 'edit_others_posts' );
}

function lis_directory_free_listings_menu() {
	add_submenu_page( 'edit.php?post_type=lis_listing', 'Free listings', 'Free listings', lis_directory_free_listings_cap(), 'lis_free_listings', 'lis_directory_render_free_listings_page' );
}

function lis_directory_free_listings_page_url( $args = array() ) {
	return add_query_arg( $args, admin_url( 'edit.php?post_type=lis_listing&page=lis_free_listings' ) );
}

function lis_directory_free_gift_handle_create() {
	if ( ! current_user_can( lis_directory_free_listings_cap() ) ) {
		wp_die( 'Not allowed.' );
	}
	check_admin_referer( 'lis_free_gift_create' );

	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	if ( ! is_email( $email ) ) {
		wp_safe_redirect( lis_directory_free_listings_page_url( array( 'lis_free_msg' => 'bad_email' ) ) );
		exit;
	}
	$plan   = isset( $_POST['plan'] ) ? sanitize_key( $_POST['plan'] ) : 'standard';
	$length = isset( $_POST['length'] ) ? sanitize_key( $_POST['length'] ) : '1y';
	$token  = wp_generate_password( 24, false, false );
	$gift   = array(
		'email'      => $email,
		'name'       => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '',
		'plan'       => isset( lis_directory_free_plans()[ $plan ] ) ? $plan : 'standard',
		'length'     => isset( lis_directory_free_lengths()[ $length ] ) ? $length : '1y',
		'note'       => isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '',
		'status'     => 'sent',
		'created_by' => get_current_user_id(),
		'created_at' => time(),
		'listing_id' => 0,
	);
	$gifts           = lis_directory_free_gifts();
	$gifts[ $token ] = $gift;
	lis_directory_free_gifts_save( $gifts );

	$sent = ! empty( $_POST['send'] ) ? ( lis_directory_free_gift_send_email( $gift + array( 'token' => $token ) ) ? 'sent' : 'send_failed' ) : 'made';
	wp_safe_redirect( lis_directory_free_listings_page_url( array( 'lis_free_msg' => $sent, 'lis_free_new' => $token ) ) );
	exit;
}

/** Resend / cancel a gift link, or end a listing's free period. */
function lis_directory_free_gift_handle_action() {
	if ( ! current_user_can( lis_directory_free_listings_cap() ) ) {
		wp_die( 'Not allowed.' );
	}
	$do = isset( $_GET['do'] ) ? sanitize_key( $_GET['do'] ) : '';
	check_admin_referer( 'lis_free_action_' . $do );
	$msg = '';

	if ( 'end' === $do ) {
		$listing_id = isset( $_GET['listing_id'] ) ? absint( $_GET['listing_id'] ) : 0;
		if ( $listing_id && current_user_can( 'edit_post', $listing_id ) ) {
			lis_directory_free_listing_end( $listing_id, 'admin' );
			$msg = 'ended';
		}
	} else {
		$token = isset( $_GET['token'] ) ? sanitize_text_field( wp_unslash( $_GET['token'] ) ) : '';
		$gift  = lis_directory_free_gift_usable( $token );
		if ( $gift && 'resend' === $do ) {
			$msg = lis_directory_free_gift_send_email( $gift ) ? 'resent' : 'send_failed';
		} elseif ( $gift && 'cancel' === $do ) {
			$gifts                        = lis_directory_free_gifts();
			$gifts[ $gift['token'] ]['status'] = 'cancelled';
			lis_directory_free_gifts_save( $gifts );
			$msg = 'cancelled';
		}
	}
	wp_safe_redirect( lis_directory_free_listings_page_url( $msg ? array( 'lis_free_msg' => $msg ) : array() ) );
	exit;
}

function lis_directory_free_action_url( $do, $args ) {
	return wp_nonce_url( add_query_arg( array_merge( array( 'action' => 'lis_directory_free_gift_action', 'do' => $do ), $args ), admin_url( 'admin-post.php' ) ), 'lis_free_action_' . $do );
}

function lis_directory_render_free_listings_page() {
	if ( ! current_user_can( lis_directory_free_listings_cap() ) ) {
		return;
	}
	$plans   = lis_directory_free_plans();
	$lengths = lis_directory_free_lengths();
	$gifts   = lis_directory_free_gifts();
	uasort( $gifts, function ( $a, $b ) {
		return (int) $b['created_at'] - (int) $a['created_at'];
	} );
	$msg  = isset( $_GET['lis_free_msg'] ) ? sanitize_key( $_GET['lis_free_msg'] ) : '';
	$new  = isset( $_GET['lis_free_new'] ) ? lis_directory_free_gift_get( sanitize_text_field( wp_unslash( $_GET['lis_free_new'] ) ) ) : null;
	$msgs = array(
		'sent'        => array( 'success', $new ? 'Sent the free listing link to ' . $new['email'] . '.' : 'Sent.' ),
		'made'        => array( 'success', 'Link made. Copy it below and send it to them yourself.' ),
		'send_failed' => array( 'warning', "The link is made, but the email didn't send. Copy the link below and send it yourself." ),
		'resent'      => array( 'success', 'Sent the link again.' ),
		'cancelled'   => array( 'success', "Link cancelled. It won't work any more." ),
		'ended'       => array( 'success', 'That listing is no longer free. It is in draft until the owner picks a plan.' ),
		'bad_email'   => array( 'error', 'That email address doesn\'t look right.' ),
	);

	$free_now = get_posts( array(
		'post_type'      => 'lis_listing',
		'post_status'    => array( 'publish', 'draft', 'pending' ),
		'posts_per_page' => 200,
		'meta_key'       => '_lis_listing_free',
		'meta_value'     => '1',
		'orderby'        => 'title',
		'order'          => 'ASC',
	) );
	?>
	<div class="wrap lis-free-listings">
		<h1>Free listings</h1>
		<p class="description" style="max-width:720px;">Give a business a listing without paying. They get a link to the normal Add Listing form, with no checkout at the end. The free time starts when they publish. A week before it ends we email them to pick a plan; if they don't, the listing comes down like any expired listing.<br />To make a listing that already exists free, open it and use the <strong>Free listing</strong> box on the right.</p>

		<?php if ( isset( $msgs[ $msg ] ) ) : ?>
			<div class="notice notice-<?php echo esc_attr( $msgs[ $msg ][0] ); ?> is-dismissible"><p><?php echo esc_html( $msgs[ $msg ][1] ); ?></p></div>
		<?php endif; ?>

		<?php if ( $new && in_array( $msg, array( 'sent', 'made', 'send_failed' ), true ) ) : ?>
			<p><input type="text" readonly="readonly" class="large-text code" id="lis-free-new-link" value="<?php echo esc_attr( lis_directory_free_gift_url( $new['token'] ) ); ?>" onclick="this.select();" style="max-width:720px;" />
			<button type="button" class="button" onclick="var i=document.getElementById('lis-free-new-link');i.select();navigator.clipboard?navigator.clipboard.writeText(i.value):document.execCommand('copy');this.textContent='Copied';">Copy link</button></p>
		<?php endif; ?>

		<div class="card" style="max-width:720px;padding:8px 20px 16px;">
			<h2>Give a free listing</h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="lis_directory_free_gift_create" />
				<?php wp_nonce_field( 'lis_free_gift_create' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="lis-free-email">Their email</label></th>
						<td><input type="email" id="lis-free-email" name="email" class="regular-text" required placeholder="owner@business.com" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="lis-free-name">Their first name</label></th>
						<td><input type="text" id="lis-free-name" name="name" class="regular-text" placeholder="Optional, for the email greeting" /></td>
					</tr>
					<tr>
						<th scope="row">Plan</th>
						<td>
							<?php foreach ( $plans as $key => $label ) : ?>
								<label style="margin-right:16px;"><input type="radio" name="plan" value="<?php echo esc_attr( $key ); ?>" <?php checked( 'standard', $key ); ?> /> <?php echo esc_html( $label ); ?></label>
							<?php endforeach; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="lis-free-length">Free for</label></th>
						<td>
							<select id="lis-free-length" name="length">
								<?php foreach ( $lengths as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( '1y', $key ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="description">Counted from the day they publish.</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="lis-free-note">Note to them</label></th>
						<td><textarea id="lis-free-note" name="note" rows="3" class="large-text" placeholder="Optional. Goes in the email."></textarea></td>
					</tr>
					<tr>
						<th scope="row">Email</th>
						<td><label><input type="checkbox" name="send" value="1" checked /> Email the link to them now</label></td>
					</tr>
				</table>
				<?php submit_button( 'Give free listing', 'primary', 'submit', false ); ?>
			</form>
		</div>

		<h2 style="margin-top:32px;">Free right now</h2>
		<?php if ( ! $free_now ) : ?>
			<p>No free listings yet.</p>
		<?php else : ?>
			<table class="widefat striped" style="max-width:960px;">
				<thead><tr><th>Listing</th><th>Owner</th><th>Plan</th><th>Free until</th><th>Status</th><th></th></tr></thead>
				<tbody>
				<?php foreach ( $free_now as $listing ) : ?>
					<?php
					$owner = get_userdata( (int) $listing->post_author );
					$plan  = (string) get_post_meta( $listing->ID, '_lis_listing_free_plan', true );
					$until = (string) get_post_meta( $listing->ID, '_lis_listing_free_until', true );
					?>
					<tr>
						<td><a href="<?php echo esc_url( get_edit_post_link( $listing->ID ) ); ?>"><strong><?php echo esc_html( get_the_title( $listing ) ); ?></strong></a></td>
						<td><?php echo esc_html( $owner ? $owner->user_email : '—' ); ?></td>
						<td><?php echo esc_html( isset( $plans[ $plan ] ) ? $plans[ $plan ] : 'Standard' ); ?></td>
						<td><?php echo esc_html( lis_directory_free_until_label( $until ) ); ?></td>
						<td><?php echo esc_html( 'publish' === $listing->post_status ? 'Live' : ucfirst( $listing->post_status ) ); ?></td>
						<td><a href="<?php echo esc_url( lis_directory_free_action_url( 'end', array( 'listing_id' => $listing->ID ) ) ); ?>" onclick="return confirm('Stop this listing being free? It goes to draft until they pick a paid plan.');">End free</a></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

		<h2 style="margin-top:32px;">Links sent</h2>
		<?php if ( ! $gifts ) : ?>
			<p>No links sent yet.</p>
		<?php else : ?>
			<table class="widefat striped" style="max-width:960px;">
				<thead><tr><th>To</th><th>What</th><th>Sent</th><th>Status</th><th></th></tr></thead>
				<tbody>
				<?php foreach ( $gifts as $token => $gift ) : ?>
					<?php $gift += array( 'token' => $token ); ?>
					<tr>
						<td><?php echo esc_html( $gift['email'] ); ?><?php echo '' !== $gift['name'] ? '<br /><span class="description">' . esc_html( $gift['name'] ) . '</span>' : ''; ?></td>
						<td><?php echo esc_html( lis_directory_free_gift_summary( $gift ) ); ?></td>
						<td><?php echo esc_html( wp_date( 'M j, Y', (int) $gift['created_at'] ) ); ?></td>
						<td>
							<?php if ( 'used' === $gift['status'] && $gift['listing_id'] ) : ?>
								Used: <a href="<?php echo esc_url( get_edit_post_link( (int) $gift['listing_id'] ) ); ?>"><?php echo esc_html( get_the_title( (int) $gift['listing_id'] ) ); ?></a>
							<?php elseif ( 'cancelled' === $gift['status'] ) : ?>
								Cancelled
							<?php else : ?>
								Waiting for them
							<?php endif; ?>
						</td>
						<td>
							<?php if ( 'sent' === $gift['status'] ) : ?>
								<a href="#" onclick="var u=<?php echo esc_attr( wp_json_encode( lis_directory_free_gift_url( $token ) ) ); ?>;navigator.clipboard&&navigator.clipboard.writeText(u);this.textContent='Copied';return false;">Copy link</a> ·
								<a href="<?php echo esc_url( lis_directory_free_action_url( 'resend', array( 'token' => $token ) ) ); ?>">Resend</a> ·
								<a href="<?php echo esc_url( lis_directory_free_action_url( 'cancel', array( 'token' => $token ) ) ); ?>" onclick="return confirm('Cancel this link? It will stop working.');">Cancel</a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}

/* ------------------------------------------------------------------ */
/* Toggle: "Free listing" box on the listing edit screen               */
/* ------------------------------------------------------------------ */

function lis_directory_free_listing_add_meta_box() {
	if ( current_user_can( lis_directory_free_listings_cap() ) ) {
		add_meta_box( 'lis_listing_free', 'Free listing', 'lis_directory_free_listing_render_meta_box', 'lis_listing', 'side', 'high' );
	}
}

function lis_directory_free_listing_render_meta_box( $post ) {
	wp_nonce_field( 'lis_free_listing_meta', 'lis_free_listing_meta_nonce' );
	$free   = lis_directory_is_free_listing( $post->ID );
	$plan   = $free ? (string) get_post_meta( $post->ID, '_lis_listing_free_plan', true ) : 'standard';
	$until  = $free ? (string) get_post_meta( $post->ID, '_lis_listing_free_until', true ) : '';
	$forever = $free && '' === $until;
	$source = (string) get_post_meta( $post->ID, '_lis_listing_free_source', true );
	$ended  = (string) get_post_meta( $post->ID, '_lis_listing_free_ended', true );
	$default_until = lis_directory_free_until_from_length( '1y' );
	?>
	<input type="hidden" name="lis_free_listing_present" value="1" />
	<p><label><input type="checkbox" name="lis_free_listing" value="1" id="lis-free-toggle" <?php checked( $free ); ?> /> <strong>Free (no payment)</strong></label></p>
	<div id="lis-free-fields" <?php echo $free ? '' : 'style="display:none"'; ?>>
		<p><label for="lis-free-plan">Plan</label><br />
			<select name="lis_free_plan" id="lis-free-plan">
				<?php foreach ( lis_directory_free_plans() as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $plan, $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select></p>
		<p><label for="lis-free-until">Free until</label><br />
			<input type="date" name="lis_free_until" id="lis-free-until" value="<?php echo esc_attr( $until ? $until : ( $forever ? '' : $default_until ) ); ?>" <?php disabled( $forever ); ?> /></p>
		<p><label><input type="checkbox" name="lis_free_forever" value="1" id="lis-free-forever" <?php checked( $forever ); ?> /> Forever</label></p>
		<p class="description">Saving publishes it. A week before the end date we email the owner to pick a plan. If they don't, it goes to draft like any expired listing.</p>
		<?php if ( 0 === strpos( $source, 'gift:' ) ) : ?>
			<p class="description">From a free listing link.</p>
		<?php endif; ?>
	</div>
	<?php if ( ! $free && $ended ) : ?>
		<?php list( $date, $why ) = array_pad( explode( '|', $ended ), 2, '' ); ?>
		<p class="description">Was free until <?php echo esc_html( lis_directory_free_until_label( $date ) ); ?><?php echo 'paid' === $why ? ' (they started paying)' : ''; ?>.</p>
	<?php endif; ?>
	<script>
	( function () {
		var t = document.getElementById( 'lis-free-toggle' ), f = document.getElementById( 'lis-free-fields' );
		var fe = document.getElementById( 'lis-free-forever' ), u = document.getElementById( 'lis-free-until' );
		t.addEventListener( 'change', function () { f.style.display = t.checked ? '' : 'none'; } );
		fe.addEventListener( 'change', function () {
			u.disabled = fe.checked;
			if ( ! fe.checked && ! u.value ) { u.value = <?php echo wp_json_encode( $default_until ); ?>; }
		} );
	}() );
	</script>
	<?php
}

function lis_directory_free_listing_save_meta_box( $post_id ) {
	static $running = false;
	if ( $running || empty( $_POST['lis_free_listing_present'] ) ) {
		return;
	}
	if ( ! isset( $_POST['lis_free_listing_meta_nonce'] ) || ! wp_verify_nonce( $_POST['lis_free_listing_meta_nonce'], 'lis_free_listing_meta' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) || ! current_user_can( lis_directory_free_listings_cap() ) ) {
		return;
	}
	$running = true;
	if ( ! empty( $_POST['lis_free_listing'] ) ) {
		$plan  = isset( $_POST['lis_free_plan'] ) ? sanitize_key( $_POST['lis_free_plan'] ) : 'standard';
		$until = '';
		if ( empty( $_POST['lis_free_forever'] ) ) {
			$until = isset( $_POST['lis_free_until'] ) ? sanitize_text_field( wp_unslash( $_POST['lis_free_until'] ) ) : '';
			if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $until ) ) {
				$until = lis_directory_free_until_from_length( '1y' );
			}
		}
		lis_directory_free_listing_grant( $post_id, $plan, $until, 'admin' );
	} elseif ( lis_directory_is_free_listing( $post_id ) ) {
		lis_directory_free_listing_end( $post_id, 'admin' );
	}
	$running = false;
}

/* ------------------------------------------------------------------ */
/* Front end: the Add Listing form with a gift link                    */
/* ------------------------------------------------------------------ */

/** Banner shown above the form (and on the log-in prompt). */
function lis_directory_free_gift_banner_html( array $gift, $logged_in = true ) {
	$site = get_bloginfo( 'name' );
	if ( 'confirm' === $logged_in ) {
		$text = 'Confirm your email first (see below), then come back to this page. We\'ll remember your free listing.';
	} elseif ( $logged_in ) {
		$text = 'Fill in your business below. When you submit, it goes live with no payment.';
	} else {
		$text = 'Log in or create an account first, then come back to this page. We\'ll remember your free listing.';
	}
	return '<div class="lis-free-gift-banner"><p class="lis-free-gift-banner-title">You have a free listing from ' . esc_html( $site ) . '</p>'
		. '<p>' . esc_html( lis_directory_free_gift_summary( $gift ) ) . '. ' . esc_html( $text ) . '</p></div>';
}

/** Replaces the "Pick a plan" step when the visitor has a gift link. */
function lis_directory_free_gift_plan_panel( array $gift ) {
	ob_start();
	?>
	<div class="lis-listing-panel" id="lis-listing-plan-step" data-panel-section="Your plan" data-panel-question="Your free listing" data-panel-hint="No payment needed.">
		<input type="hidden" name="lis_gift_token" value="<?php echo esc_attr( $gift['token'] ); ?>" />
		<div class="lis-free-gift-plan">
			<p class="lis-free-gift-plan-name"><?php echo esc_html( lis_directory_free_gift_summary( $gift ) ); ?></p>
			<p>Courtesy of <?php echo esc_html( get_bloginfo( 'name' ) ); ?>. It goes live as soon as you submit. Before it ends we'll email you about keeping it up.</p>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

/** The gift attached to a "Save & finish later" draft, if still usable. */
function lis_directory_free_gift_for_listing( $listing_id ) {
	$token = (string) get_post_meta( $listing_id, '_lis_listing_gift_token', true );
	return '' !== $token ? lis_directory_free_gift_usable( $token ) : null;
}

/** The "it's live" screen after redeeming (?lis_free_listing=<id>). */
function lis_directory_free_gift_done_html( $listing_id ) {
	$listing = get_post( $listing_id );
	if ( ! $listing || 'lis_listing' !== $listing->post_type || (int) $listing->post_author !== get_current_user_id() ) {
		return '';
	}
	$dash = lis_directory_free_listing_plan_url();
	ob_start();
	?>
	<div class="lis-listing-thankyou">
		<div class="lis-listing-thankyou-icon" aria-hidden="true">
			<svg viewBox="0 0 52 52" width="56" height="56" role="img"><circle cx="26" cy="26" r="24" fill="none" stroke="currentColor" stroke-width="2.5" opacity="0.35"/><path fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" d="M16 27.5l7 7 14-16"/></svg>
		</div>
		<h2 class="lis-listing-thankyou-title">You're all set. Your listing is live!</h2>
		<p class="lis-listing-thankyou-text"><?php echo esc_html( get_the_title( $listing ) ); ?> is in the directory now, free. You can edit it any time from My Listings.</p>
		<div class="lis-listing-thankyou-actions">
			<a class="lis-listing-thankyou-btn" href="<?php echo esc_url( get_permalink( $listing ) ); ?>">See your listing</a>
			<a class="lis-listing-thankyou-btn lis-listing-thankyou-btn--ghost" href="<?php echo esc_url( $dash ); ?>">My Listings</a>
		</div>
	</div>
	<?php
	return ob_get_clean();
}
