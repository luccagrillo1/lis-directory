<?php
/**
 * Site search (0.77.0): one search for businesses, events, jobs and Brief posts.
 *
 *  - Header search: the magnifying glass grows into a field in the header with
 *    suggested words + top matches as you type (assets/js/site-search.js).
 *  - Results page (/?s=): grouped sections (best match, businesses, events by
 *    day, jobs, articles). Rendered here in PHP for the first paint; after that
 *    the page's own box updates the results in place as you type, no reload.
 *
 * Page speed: nothing heavy loads with the page. A ~1 KB inline loader pulls
 * site-search.css/js once the page is idle (or right away when someone taps a
 * search button first), and the index (REST, cached) is fetched only when a
 * search box opens or a search button is hovered.
 *
 * Ranking (same rules in PHP and JS): exact business name first; past events
 * never; filled/expired jobs never; typo fix to the closest word the site uses;
 * a few synonyms; "this weekend"/"tonight", town names and "jobs" understood.
 *
 * Events come from LIS Events when it is active (lis_events_query_range());
 * without it, search simply has no events.
 *
 * Off switch: LIS Listings → Site search (option lis_directory_site_search).
 * Off = the theme's old search comes back untouched.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LIS_SS_TRANSIENT', 'lis_ss_index_v1' );

function lis_directory_site_search_on() {
	return '0' !== (string) get_option( 'lis_directory_site_search', '1' );
}

/* ---------- settings: on/off ---------- */

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=lis_listing', 'Site search', 'Site search', 'manage_options', 'lis-site-search', 'lis_directory_site_search_settings_page' );
} );
add_action( 'admin_init', function () {
	register_setting( 'lis_ss_group', 'lis_directory_site_search', array(
		'type'              => 'string',
		'sanitize_callback' => function ( $v ) { return '1' === (string) $v ? '1' : '0'; },
		'default'           => '1',
	) );
} );
function lis_directory_site_search_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1>Site search</h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'lis_ss_group' ); ?>
			<input type="hidden" name="lis_directory_site_search" value="0">
			<p><label><input type="checkbox" name="lis_directory_site_search" value="1" <?php checked( lis_directory_site_search_on() ); ?>> Use the new site search (header search box + grouped results page)</label></p>
			<p class="description">Turn this off to go straight back to the theme's old search. Nothing is deleted either way.</p>
			<?php submit_button(); ?>
		</form>
		<?php if ( lis_directory_site_search_on() ) : $ix = lis_directory_site_search_index(); ?>
			<p>Index: <?php echo (int) count( $ix['items'] ); ?> items, built <?php echo esc_html( wp_date( 'M j, g:i a', (int) $ix['built'] ) ); ?>. It rebuilds itself when a listing, event, job or post is saved, and every hour.</p>
		<?php endif; ?>
	</div>
	<?php
}

/* ---------- words the search understands ---------- */

function lis_directory_site_search_cfg() {
	return apply_filters( 'lis_directory_site_search_cfg', array(
		'stop'     => array( 'the', 'a', 'an', 'and', 'of', 'in', 'at', 'for', 'to', 'on', 'with', 'near', 'me', 'my', 'best', 'good', 'find' ),
		'towns'    => array( 'sandpoint', 'sagle', 'ponderay', 'dover', 'kootenai', 'hope', 'clark fork', 'priest river', 'bonners ferry', 'coolin', 'schweitzer' ),
		'jobwords' => array( 'job', 'jobs', 'hiring', 'work', 'career', 'careers', 'employment', 'gig', 'gigs' ),
		'when'     => array( 'this weekend' => 'weekend', 'weekend' => 'weekend', 'tonight' => 'today', 'today' => 'today', 'tomorrow' => 'tomorrow', 'this week' => 'week' ),
		'syn'      => array(
			'plumber' => array( 'plumbing', 'plumb', 'drain', 'handyman' ), 'plumbing' => array( 'plumber', 'handyman' ),
			'dentist' => array( 'dental', 'dentistry', 'teeth' ), 'dental' => array( 'dentist' ), 'doctor' => array( 'clinic', 'medical', 'health' ),
			'coffee' => array( 'cafe', 'cafes', 'espresso', 'latte' ), 'cafe' => array( 'coffee' ), 'bar' => array( 'pub', 'brewery', 'tavern' ), 'pub' => array( 'bar' ), 'beer' => array( 'brewery', 'pub', 'bar' ),
			'food' => array( 'restaurant', 'restaurants', 'eat' ), 'eat' => array( 'restaurant', 'restaurants' ), 'dinner' => array( 'restaurant', 'restaurants' ), 'lunch' => array( 'restaurant', 'restaurants' ), 'breakfast' => array( 'cafe', 'bakery', 'bagel' ),
			'hike' => array( 'trail', 'hiking' ), 'hiking' => array( 'trail', 'hike' ), 'ski' => array( 'schweitzer', 'skiing' ), 'skiing' => array( 'schweitzer', 'ski' ),
			'church' => array( 'churches', 'faith' ), 'haircut' => array( 'barber', 'barbershops', 'hair', 'salon' ), 'barber' => array( 'barbershops', 'haircut' ),
			'music' => array( 'concert', 'band' ), 'pizza' => array( 'pizzeria' ), 'kids' => array( 'family', 'children' ), 'christmas' => array( 'holiday', 'santa', 'tree', 'lights' ), 'holiday' => array( 'christmas' ),
		),
		'popular'  => array( 'live music', 'coffee', 'this weekend', 'pizza', 'jobs', 'christmas', 'brewery', 'church' ),
		'phrases'  => array( 'live music this weekend', 'live music tonight', 'things to do this weekend', 'kids this weekend', 'restaurants in ponderay', 'coffee in sandpoint', 'jobs in sandpoint', 'library', 'lights' ),
		'links'    => array(
			'biz'     => home_url( '/services/local-directory/local-business/?lis_q=' ),
			'ev'      => home_url( '/services/event-calendar/?q=' ),
			'job'     => home_url( '/jobs/?job_q=' ),
			'art'     => home_url( '/category/sandpoint-brief/' ),
			'gigs'    => home_url( '/jobs/#gigs' ),
			'dir'     => home_url( '/services/local-directory/local-business/' ),
			'suggest' => home_url( '/list-your-business/' ),
			'weekend' => home_url( '/services/event-calendar/?when=weekend' ),
		),
	) );
}

/* ---------- the index ---------- */

function lis_directory_site_search_text( $s, $len ) {
	$s = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( html_entity_decode( (string) $s, ENT_QUOTES, 'UTF-8' ) ) ) );
	return mb_strlen( $s ) > $len ? rtrim( mb_substr( $s, 0, $len ) ) . '…' : $s;
}

function lis_directory_site_search_index() {
	$c = get_transient( LIS_SS_TRANSIENT );
	if ( is_array( $c ) && isset( $c['items'] ) ) {
		return $c;
	}
	$items = array();
	$dec   = function ( $s ) { return html_entity_decode( (string) $s, ENT_QUOTES, 'UTF-8' ); };

	// Businesses.
	$q = new WP_Query( array( 'post_type' => 'lis_listing', 'post_status' => 'publish', 'posts_per_page' => 1000, 'no_found_rows' => true ) );
	foreach ( $q->posts as $p ) {
		$cats  = get_the_terms( $p->ID, 'lis_listing_category' );
		$names = ( $cats && ! is_wp_error( $cats ) ) ? array_map( function ( $t ) use ( $dec ) { return $dec( $t->name ); }, $cats ) : array();
		$items[] = array(
			'k' => 'biz',
			't' => $dec( get_the_title( $p ) ),
			'u' => get_permalink( $p ),
			'i' => (string) get_the_post_thumbnail_url( $p, 'thumbnail' ),
			'c' => array_values( $names ),
			'x' => lis_directory_site_search_text( $p->post_excerpt ? $p->post_excerpt : $p->post_content, 200 ),
			'a' => $dec( get_post_meta( $p->ID, '_lis_listing_address', true ) ),
		);
	}

	// Events (LIS Events): the next 4 months, at most 3 dates per repeating event.
	if ( function_exists( 'lis_events_query_range' ) ) {
		$now  = time();
		$data = lis_events_query_range( $now - DAY_IN_SECONDS, $now + 120 * DAY_IN_SECONDS );
		$seen = array();
		foreach ( (array) ( isset( $data['events'] ) ? $data['events'] : array() ) as $e ) {
			$id = (int) $e['id'];
			$seen[ $id ] = isset( $seen[ $id ] ) ? $seen[ $id ] + 1 : 1;
			if ( $seen[ $id ] > 3 ) {
				continue;
			}
			$cats = array();
			foreach ( (array) ( isset( $e['categories'] ) ? $e['categories'] : array() ) as $ct ) {
				$cats[] = is_array( $ct ) ? $ct['name'] : (string) $ct;
			}
			$items[] = array(
				'k'   => 'ev',
				't'   => (string) $e['title'],
				'u'   => (string) $e['permalink'],
				'i'   => (string) $e['thumbnail'],
				'v'   => (string) $e['venue'],
				'a'   => (string) $e['address'],
				'c'   => $cats,
				'at'  => array_values( array_map( 'strval', (array) $e['attributes'] ) ),
				'x'   => lis_directory_site_search_text( $e['description'], 140 ),
				's'   => (int) $e['start_unix'],
				'e'   => (int) $e['end_unix'],
				'ad'  => ! empty( $e['all_day'] ) ? 1 : 0,
				'tbd' => ! empty( $e['time_tbd'] ) ? 1 : 0,
				'f'   => ! empty( $e['featured'] ) ? 1 : 0,
			);
		}
	}

	// Jobs: the work board's own query (published, not filled, not expired).
	if ( function_exists( 'lis_directory_job_query_args' ) ) {
		$q = new WP_Query( array_merge( lis_directory_job_query_args( array( 'kind' => '' ) ), array( 'no_found_rows' => true ) ) );
		foreach ( $q->posts as $p ) {
			$kind    = function_exists( 'lis_directory_get_job_kind' ) ? lis_directory_get_job_kind( $p->ID ) : 'hiring';
			$items[] = array(
				'k'  => 'job',
				'jk' => $kind,
				't'  => $dec( get_the_title( $p ) ),
				'u'  => get_permalink( $p ),
				'x'  => lis_directory_site_search_text( $p->post_content, 160 ),
				'a'  => $dec( get_post_meta( $p->ID, '_lis_job_location', true ) ),
			);
		}
	}

	// Sandpoint Brief posts (the category also holds scavenger-hunt posts: title must start "Sandpoint Brief").
	$q = new WP_Query( array( 'post_type' => 'post', 'post_status' => 'publish', 'category_name' => 'sandpoint-brief', 'posts_per_page' => 40, 'no_found_rows' => true ) );
	foreach ( $q->posts as $p ) {
		$t = $dec( get_the_title( $p ) );
		if ( 0 !== stripos( $t, 'Sandpoint Brief' ) ) {
			continue;
		}
		$items[] = array( 'k' => 'art', 't' => $t, 'u' => get_permalink( $p ), 'i' => (string) get_the_post_thumbnail_url( $p, 'thumbnail' ), 'd' => get_post_time( 'U', true, $p ) );
	}

	$out = array( 'built' => time(), 'items' => $items );
	set_transient( LIS_SS_TRANSIENT, $out, HOUR_IN_SECONDS );
	return $out;
}

function lis_directory_site_search_flush( $post_id = 0 ) {
	if ( $post_id && ! in_array( get_post_type( $post_id ), array( 'lis_listing', 'lis_event', 'lis_job', 'post' ), true ) ) {
		return;
	}
	delete_transient( LIS_SS_TRANSIENT );
	update_option( 'lis_ss_ver', (string) time(), false );
}
add_action( 'save_post', 'lis_directory_site_search_flush' );
add_action( 'deleted_post', 'lis_directory_site_search_flush' );
add_action( 'trashed_post', 'lis_directory_site_search_flush' );

/** Changes when content changes, and every hour (events move on). */
function lis_directory_site_search_ver() {
	return get_option( 'lis_ss_ver', '1' ) . '-' . floor( time() / HOUR_IN_SECONDS );
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'lis-directory/v1', '/search-index', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			$ix  = lis_directory_site_search_index();
			$res = new WP_REST_Response( array(
				'items' => $ix['items'],
				'cfg'   => lis_directory_site_search_cfg(),
				'tz'    => wp_timezone_string(),
				'now'   => time(),
			) );
			$res->header( 'Cache-Control', 'public, max-age=900' );
			return $res;
		},
	) );
} );

/* ---------- the same ranking in PHP (first paint of the results page) ---------- */

function lis_ss_norm( $s ) {
	$s = mb_strtolower( (string) $s, 'UTF-8' );
	if ( function_exists( 'remove_accents' ) ) {
		$s = remove_accents( $s );
	}
	$s = preg_replace( "/['’‘ʼ`´]/u", '', $s );
	$s = str_replace( '&', ' and ', $s );
	$s = preg_replace( '/[^a-z0-9 ]+/', ' ', $s );
	return trim( preg_replace( '/\s+/', ' ', $s ) );
}
function lis_ss_toks( $s, $stop ) {
	$n = lis_ss_norm( $s );
	return '' === $n ? array() : array_values( array_filter( explode( ' ', $n ), function ( $t ) use ( $stop ) { return '' !== $t && ! in_array( $t, $stop, true ); } ) );
}
function lis_ss_allow( $t ) {
	$l = strlen( $t );
	return $l < 5 ? 0 : ( $l < 8 ? 1 : 2 );
}
function lis_ss_tok_score( $q, $list, $w, $strict, $syn ) {
	$best = 0;
	foreach ( $list as $t ) {
		if ( $t === $q ) {
			return $w;
		}
		if ( 2 === $strict ) {
			if ( $t === $q . 's' || $t === $q . 'es' ) {
				$best = max( $best, $w );
			}
			continue;
		}
		if ( strlen( $q ) >= 3 && 0 === strpos( $t, $q ) ) {
			$best = max( $best, $w * 0.8 );
		} elseif ( ! $strict && strlen( $q ) >= 4 && strpos( $t, $q ) > 0 ) {
			$best = max( $best, $w * 0.45 );
		} elseif ( ! $strict && ! isset( $syn[ $q ] ) ) {
			$a = lis_ss_allow( $q );
			if ( $a && abs( strlen( $q ) - strlen( $t ) ) <= $a && levenshtein( $q, $t ) <= $a ) {
				$best = max( $best, $w * 0.6 );
			}
		}
	}
	return $best;
}

/** Local date ranges for the "when" words. */
function lis_ss_ranges( $now ) {
	$tz    = wp_timezone();
	$d     = ( new DateTimeImmutable( '@' . $now ) )->setTimezone( $tz );
	$today = $d->format( 'Y-m-d' );
	$dow   = (int) $d->format( 'N' ); // 1 Mon .. 7 Sun
	$fri   = $dow >= 5 ? $d : $d->modify( '+' . ( 5 - $dow ) . ' days' );
	$sun   = $d->modify( '+' . ( 7 - $dow ) . ' days' );
	return array(
		'today'    => array( $today, $today ),
		'tomorrow' => array( $d->modify( '+1 day' )->format( 'Y-m-d' ), $d->modify( '+1 day' )->format( 'Y-m-d' ) ),
		'weekend'  => array( $fri->format( 'Y-m-d' ), $sun->format( 'Y-m-d' ) ),
		'week'     => array( $today, $d->modify( '+6 days' )->format( 'Y-m-d' ) ),
	);
}

function lis_directory_site_search_run( $raw ) {
	$cfg   = lis_directory_site_search_cfg();
	$stop  = $cfg['stop'];
	$syn   = $cfg['syn'];
	$now   = time();
	$ix    = lis_directory_site_search_index();
	$raw   = trim( (string) $raw );
	$n     = lis_ss_norm( $raw );
	$when  = null;
	$town  = null;
	$jobs  = false;
	$wk    = $cfg['when'];
	uksort( $wk, function ( $a, $b ) { return strlen( $b ) - strlen( $a ); } );
	foreach ( $wk as $w => $v ) {
		if ( ! $when && false !== strpos( ' ' . $n . ' ', ' ' . $w . ' ' ) ) {
			$when = $v;
			$n    = trim( str_replace( ' ' . $w . ' ', ' ', ' ' . $n . ' ' ) );
		}
	}
	foreach ( $cfg['towns'] as $t ) {
		if ( ! $town && false !== strpos( ' ' . $n . ' ', ' ' . $t . ' ' ) ) {
			$town = $t;
		}
	}
	$qt = lis_ss_toks( $n, $stop );
	if ( array_intersect( $qt, $cfg['jobwords'] ) ) {
		$jobs = true;
		$qt   = array_values( array_diff( $qt, $cfg['jobwords'] ) );
	}

	// Prepare items once.
	$items = array();
	$vocab = array();
	foreach ( $ix['items'] as $it ) {
		if ( 'ev' === $it['k'] && $it['e'] < $now ) {
			continue; // past events never show
		}
		$cat = 'biz' === $it['k'] ? implode( ' ', $it['c'] ) : ( 'ev' === $it['k'] ? $it['v'] . ' ' . implode( ' ', $it['c'] ) . ' ' . implode( ' ', $it['at'] ) : ( 'job' === $it['k'] ? ( 'seeking' === $it['jk'] ? 'available for work' : ( 'gig' === $it['jk'] ? 'gig' : 'job hiring' ) ) : 'brief news' ) );
		$it['nt'] = lis_ss_norm( $it['t'] );
		$it['tt'] = lis_ss_toks( $it['t'], $stop );
		$it['ct'] = lis_ss_toks( $cat, $stop );
		$it['bt'] = lis_ss_toks( ( isset( $it['x'] ) ? $it['x'] : '' ) . ' ' . ( isset( $it['a'] ) ? $it['a'] : '' ), $stop );
		foreach ( array_merge( $it['tt'], $it['ct'] ) as $t ) {
			$vocab[ $t ] = isset( $vocab[ $t ] ) ? $vocab[ $t ] + 1 : 1;
		}
		$items[] = $it;
	}

	// Typo fix: a word the site never uses becomes the closest word it does use.
	$fixed = false;
	$fq    = array();
	foreach ( $qt as $t ) {
		if ( isset( $vocab[ $t ] ) || isset( $syn[ $t ] ) || in_array( $t, $cfg['towns'], true ) ) {
			$fq[] = $t;
			continue;
		}
		$a     = lis_ss_allow( $t );
		$bestT = null;
		$bestD = 9;
		if ( $a ) {
			foreach ( $vocab as $v => $cnt ) {
				if ( abs( strlen( $v ) - strlen( $t ) ) > $a ) {
					continue;
				}
				$dd = levenshtein( $t, (string) $v );
				if ( $dd <= $a && ( $dd < $bestD || ( $dd === $bestD && $cnt > $vocab[ $bestT ] ) ) ) {
					$bestD = $dd;
					$bestT = (string) $v;
				}
			}
		}
		if ( $bestT ) {
			$fixed = true;
			$fq[]  = $bestT;
		} else {
			$fq[] = $t;
		}
	}

	$out    = array( 'q' => $raw, 'when' => $when, 'town' => $town, 'jobs' => $jobs, 'fixed' => $fixed ? implode( ' ', $fq ) : '', 'groups' => array( 'biz' => array(), 'ev' => array(), 'job' => array(), 'art' => array() ), 'total' => 0, 'best' => null );
	$range  = $when ? lis_ss_ranges( $now )[ $when ] : null;
	$joined = lis_ss_norm( implode( ' ', $fq ) );
	foreach ( $items as $it ) {
		$s    = 0;
		$hits = 0;
		if ( $fq ) {
			if ( $it['nt'] === $joined ) {
				$s += 1000;
			} elseif ( 0 === strpos( $it['nt'], $joined ) ) {
				$s += 400;
			}
			foreach ( $fq as $t ) {
				$ts = max( lis_ss_tok_score( $t, $it['tt'], 120, 0, $syn ), lis_ss_tok_score( $t, $it['ct'], 80, 0, $syn ), lis_ss_tok_score( $t, $it['bt'], 25, 1, $syn ) );
				foreach ( isset( $syn[ $t ] ) ? $syn[ $t ] : array() as $sy ) {
					$ts = max( $ts, lis_ss_tok_score( $sy, $it['tt'], 70, 2, $syn ), lis_ss_tok_score( $sy, $it['ct'], 60, 2, $syn ) );
				}
				if ( $ts > 0 ) {
					$hits++;
				}
				$s += $ts;
			}
			if ( $hits < count( $fq ) ) {
				$s = ( $hits >= 1 && count( $fq ) > 2 ) ? $s * 0.3 : 0;
			}
		} elseif ( $when || $town || $jobs ) {
			$s = 1;
		}
		if ( ! $s ) {
			continue;
		}
		if ( $range ) {
			if ( 'ev' !== $it['k'] ) {
				continue;
			}
			$d0 = wp_date( 'Y-m-d', $it['s'] );
			$d1 = wp_date( 'Y-m-d', $it['e'] );
			if ( $d1 < $range[0] || $d0 > $range[1] ) {
				continue;
			}
		}
		if ( $town && 'job' !== $it['k'] ) {
			$hay = lis_ss_norm( ( isset( $it['a'] ) ? $it['a'] : '' ) . ' ' . ( isset( $it['v'] ) ? $it['v'] : '' ) . ' ' . ( isset( $it['x'] ) ? $it['x'] : '' ) . ' ' . $it['t'] );
			if ( false === strpos( $hay, $town ) ) {
				continue;
			}
		}
		if ( $jobs && 'job' !== $it['k'] ) {
			continue;
		}
		$it['_rel'] = $s + ( 'biz' === $it['k'] ? 5 : 0 );
		if ( 'ev' === $it['k'] ) {
			$days = ( $it['s'] - $now ) / DAY_IN_SECONDS;
			$s   += max( 0, 30 - $days * 2 ) + ( $it['f'] ? 10 : 0 );
		}
		$it['_s'] = $s;
		$out['groups'][ $it['k'] ][] = $it;
	}
	foreach ( $out['groups'] as $k => &$g ) {
		usort( $g, function ( $a, $b ) use ( $k ) {
			if ( 'ev' === $k ) {
				$tier = function ( $x ) { return $x['_s'] >= 400 ? 2 : ( $x['_s'] >= 60 ? 1 : 0 ); };
				$big  = $tier( $b ) - $tier( $a );
				return $big ? $big : $a['s'] - $b['s'];
			}
			return $b['_s'] <=> $a['_s'];
		} );
		$out['total'] += count( $g );
	}
	unset( $g );
	if ( $out['groups']['biz'] && $out['groups']['biz'][0]['_s'] >= 400 ) {
		$out['best'] = $out['groups']['biz'][0];
	}
	$top   = function ( $k ) use ( $out, $when, $jobs ) {
		if ( ! $out['groups'][ $k ] ) {
			return -1;
		}
		$m = max( array_column( $out['groups'][ $k ], '_rel' ) );
		return $m + ( 'ev' === $k && $when ? 500 : 0 ) + ( 'job' === $k && $jobs ? 500 : 0 );
	};
	$order = array( 'biz', 'ev', 'job', 'art' );
	usort( $order, function ( $a, $b ) use ( $top ) { return $top( $b ) <=> $top( $a ); } );
	$out['order'] = $order;
	return $out;
}

/* ---------- results page ---------- */

function lis_directory_site_search_is_results() {
	return lis_directory_site_search_on() && is_search() && ! is_admin() && ! is_feed();
}

// The theme's own search query is no longer shown: skip it.
add_filter( 'posts_pre_query', function ( $posts, $q ) {
	if ( $q->is_main_query() && $q->is_search() && ! is_admin() && ! wp_doing_ajax() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) && lis_directory_site_search_on() ) {
		$q->found_posts   = 0;
		$q->max_num_pages = 0;
		return array();
	}
	return $posts;
}, 10, 2 );

add_filter( 'template_include', function ( $t ) {
	return lis_directory_site_search_is_results() ? LIS_DIRECTORY_PATH . 'templates/site-search.php' : $t;
}, 99 );

add_filter( 'body_class', function ( $c ) {
	if ( lis_directory_site_search_is_results() ) {
		$c[] = 'lis-ss-results';
	}
	return $c;
} );

// Search results stay out of Google (SEOPress already says noindex on search; this makes sure).
add_filter( 'wp_robots', function ( $r ) {
	if ( lis_directory_site_search_is_results() ) {
		$r['noindex'] = true;
		$r['follow']  = true;
	}
	return $r;
} );

/* ---------- markup helpers (PHP twins of the JS card builders) ---------- */

function lis_ss_esc( $s ) {
	return esc_html( (string) $s );
}
function lis_ss_hl( $t, $q ) {
	$s = esc_html( $t );
	foreach ( lis_ss_toks( $q, lis_directory_site_search_cfg()['stop'] ) as $w ) {
		if ( strlen( $w ) < 2 ) {
			continue;
		}
		$s = preg_replace( '/(^|[^a-z])(' . preg_quote( $w, '/' ) . ')/i', '$1<mark>$2</mark>', $s );
	}
	return $s;
}
function lis_ss_when( $it ) {
	$now   = time();
	$day   = wp_date( 'Y-m-d', $it['s'] );
	$label = wp_date( 'Y-m-d', $now ) === $day ? 'Today' : ( wp_date( 'Y-m-d', $now + DAY_IN_SECONDS ) === $day ? 'Tomorrow' : wp_date( 'D, M j', $it['s'] ) );
	if ( $it['s'] < $now && $it['e'] > $now && wp_date( 'Y-m-d', $now ) !== $day ) {
		$label = 'Now through ' . wp_date( 'M j', $it['e'] );
	}
	if ( $it['ad'] ) {
		return array( $label, $label . ' · All day' );
	}
	if ( $it['tbd'] ) {
		return array( $label, $label . ' · Time TBD' );
	}
	$m = (int) wp_date( 'i', $it['s'] );
	return array( $label, $label . ' · ' . wp_date( $m ? 'g:i A' : 'g A', $it['s'] ) );
}
function lis_ss_thumb( $it, $cls = '' ) {
	if ( ! empty( $it['i'] ) ) {
		return '<span class="lis-ss-th ' . esc_attr( $cls ) . '"><img src="' . esc_url( $it['i'] ) . '" alt="" loading="lazy" decoding="async"></span>';
	}
	if ( 'ev' === $it['k'] ) {
		return '<span class="lis-ss-th lis-ss-th--date ' . esc_attr( $cls ) . '"><span class="lis-ss-date"><b>' . esc_html( wp_date( 'j', $it['s'] ) ) . '</b><i>' . esc_html( wp_date( 'M', $it['s'] ) ) . '</i></span></span>';
	}
	$ch = preg_match( '/[A-Za-z0-9]/', preg_replace( '/^the /i', '', $it['t'] ), $m ) ? strtoupper( $m[0] ) : '·';
	return '<span class="lis-ss-th lis-ss-th--ini lis-ss-th--' . esc_attr( $it['k'] ) . ' ' . esc_attr( $cls ) . '">' . esc_html( $ch ) . '</span>';
}
function lis_ss_meta( $it ) {
	if ( 'ev' === $it['k'] ) {
		$w = lis_ss_when( $it );
		return '<span class="lis-ss-meta"><b>' . esc_html( $w[1] ) . '</b>' . ( $it['v'] ? ' · ' . esc_html( $it['v'] ) : '' ) . '</span>';
	}
	if ( 'job' === $it['k'] ) {
		$lbl = 'seeking' === $it['jk'] ? 'Available for work' : ( 'gig' === $it['jk'] ? 'Local gig' : 'Hiring' );
		return '<span class="lis-ss-meta"><span class="lis-ss-tag lis-ss-tag--' . esc_attr( $it['jk'] ) . '">' . esc_html( $lbl ) . '</span>' . ( ! empty( $it['a'] ) ? ' ' . esc_html( $it['a'] ) : '' ) . '</span>';
	}
	if ( 'art' === $it['k'] ) {
		return '<span class="lis-ss-meta">Sandpoint Brief</span>';
	}
	return '<span class="lis-ss-meta">' . esc_html( $it['c'] ? $it['c'][0] : 'Local business' ) . '</span>';
}
function lis_ss_card( $it, $q ) {
	return '<a class="lis-ss-c" href="' . esc_url( $it['u'] ) . '">' . lis_ss_thumb( $it ) . '<span class="lis-ss-c-b"><span class="lis-ss-c-t">' . lis_ss_hl( $it['t'], $q ) . '</span>' . lis_ss_meta( $it ) . '</span></a>';
}

/* ---------- assets: results page loads them normally, every other page lazily ---------- */

add_action( 'wp_enqueue_scripts', function () {
	if ( lis_directory_site_search_is_results() ) {
		wp_enqueue_style( 'lis-site-search', LIS_DIRECTORY_URL . 'assets/css/site-search.css', array(), LIS_DIRECTORY_VERSION );
	}
} );

add_action( 'wp_footer', function () {
	if ( ! lis_directory_site_search_on() || is_admin() ) {
		return;
	}
	$cfg = array(
		'css'     => LIS_DIRECTORY_URL . 'assets/css/site-search.css?ver=' . LIS_DIRECTORY_VERSION,
		'js'      => LIS_DIRECTORY_URL . 'assets/js/site-search.js?ver=' . LIS_DIRECTORY_VERSION,
		'index'   => add_query_arg( 'v', lis_directory_site_search_ver(), rest_url( 'lis-directory/v1/search-index' ) ),
		'results' => home_url( '/' ),
		'page'    => lis_directory_site_search_is_results(),
	);
	?>
<script id="lis-ss-loader">
/* LIS site search loader: the real search (CSS + JS + index) loads after the page is usable. */
(function(){var C=window.LIS_SS=<?php echo wp_json_encode( $cfg ); ?>,SEL='.astra-search-icon,.ast-search-menu-icon .search-field,.slide-search .search-submit,.lis-m-search-btn,.lis-tabbar-search,.ast-header-search a',st=0;
function load(){if(st)return;st=1;function js(){var s=document.createElement('script');s.src=C.js;s.async=true;document.head.appendChild(s);}if(C.page){js();return;}var l=document.createElement('link');l.rel='stylesheet';l.href=C.css;l.onload=js;l.onerror=js;document.head.appendChild(l);}
C.load=load;
document.addEventListener('click',function(e){if(window.LISSearch)return;var el=e.target.closest&&e.target.closest(SEL);if(!el)return;e.preventDefault();e.stopImmediatePropagation();C.pending={el:el};load();},true);
document.addEventListener('submit',function(e){if(window.LISSearch)return;var i=e.target.querySelector&&e.target.querySelector('input[name="s"]');if(!i||e.target.closest('.lis-ss'))return;e.preventDefault();e.stopImmediatePropagation();C.pending={el:e.target,q:i.value};load();},true);
['pointerover','focusin','touchstart'].forEach(function(t){document.addEventListener(t,function(e){if(e.target.closest&&e.target.closest(SEL)){C.warm=1;load();}},{capture:true,passive:true});});
function idle(){(window.requestIdleCallback||function(f){setTimeout(f,1500);})(load,{timeout:5000});}
if(document.readyState==='complete')idle();else addEventListener('load',idle);
})();
</script>
	<?php
}, 100 );

/* ---------- results page body (PHP twin of renderResults() in site-search.js) ---------- */

function lis_ss_kind_label( $k ) {
	$m = array( 'biz' => 'Businesses', 'ev' => 'Events', 'job' => 'Jobs & gigs', 'art' => 'Articles' );
	return $m[ $k ];
}

function lis_directory_site_search_head_html( $r ) {
	$h = '';
	if ( $r['fixed'] ) {
		$h .= '<p class="lis-ss-fixed">Showing results for <b>' . esc_html( $r['fixed'] ) . '</b>.</p>';
	}
	$ks = array_values( array_filter( $r['order'], function ( $k ) use ( $r ) { return (bool) $r['groups'][ $k ]; } ) );
	if ( $r['total'] ) {
		$parts = array();
		foreach ( $ks as $k ) {
			$parts[] = count( $r['groups'][ $k ] ) . ' ' . strtolower( lis_ss_kind_label( $k ) );
		}
		$h .= '<p class="lis-ss-sum"><b>' . (int) $r['total'] . ' result' . ( $r['total'] > 1 ? 's' : '' ) . '</b> for “' . esc_html( $r['q'] ) . '”' . ( count( $ks ) > 1 ? ': ' . esc_html( implode( ', ', $parts ) ) : '' ) . '</p>';
		if ( count( $ks ) > 1 ) {
			$h .= '<nav class="lis-ss-jump" aria-label="Jump to">';
			foreach ( $ks as $k ) {
				$h .= '<a href="#lis-ss-' . $k . '">' . esc_html( lis_ss_kind_label( $k ) ) . ' <i>' . count( $r['groups'][ $k ] ) . '</i></a>';
			}
			$h .= '</nav>';
		}
	} elseif ( '' !== $r['q'] ) {
		$h .= '<p class="lis-ss-sum"><b>No results</b> for “' . esc_html( $r['q'] ) . '”</p>';
	}
	return $h;
}

function lis_directory_site_search_weekend_html( $limit ) {
	$w = lis_directory_site_search_run( 'this weekend' );
	if ( ! $w['groups']['ev'] ) {
		return '';
	}
	$h = '<div class="lis-ss-wk"><div class="lis-ss-gh"><h2>Happening this weekend</h2></div>';
	foreach ( array_slice( $w['groups']['ev'], 0, $limit ) as $it ) {
		$h .= lis_ss_card( $it, '' );
	}
	return $h . '</div>';
}

function lis_directory_site_search_zero_html( $q ) {
	$l = lis_directory_site_search_cfg()['links'];
	$n = 0;
	foreach ( lis_directory_site_search_index()['items'] as $it ) {
		$n += 'biz' === $it['k'] ? 1 : 0;
	}
	return '<div class="lis-ss-zero"><p class="lis-ss-zero-h">Nothing for <b>“' . esc_html( $q ) . '”</b> yet.</p><p class="lis-ss-zero-s">We\'re still adding local businesses. Here\'s what might help:</p><ul class="lis-ss-zero-l">' .
		'<li><a href="' . esc_url( $l['gigs'] ) . '"><b>Post a Local Gig</b><span>Neighbors who do this kind of work can reply.</span></a></li>' .
		'<li><a href="' . esc_url( $l['dir'] ) . '"><b>Browse the directory</b><span>' . (int) $n . ' local places, by kind.</span></a></li>' .
		'<li><a href="' . esc_url( $l['suggest'] ) . '"><b>Know someone good?</b><span>Tell us who\'s missing and we\'ll add them.</span></a></li></ul></div>';
}

function lis_directory_site_search_body_html( $r ) {
	if ( '' === $r['q'] ) {
		return lis_directory_site_search_weekend_html( 6 );
	}
	if ( ! $r['total'] ) {
		return '<div class="lis-ss-zero-wrap">' . lis_directory_site_search_zero_html( $r['q'] ) . lis_directory_site_search_weekend_html( 4 ) . '</div>';
	}
	$links = lis_directory_site_search_cfg()['links'];
	$limit = array( 'biz' => 8, 'ev' => 8, 'job' => 6, 'art' => 4 );
	$more  = array( 'biz' => 'Open in the directory', 'ev' => 'Open in the calendar', 'job' => 'Open the work board', 'art' => 'All Briefs' );
	$h     = '';
	$b     = $r['best'];
	if ( $b ) {
		$h .= '<section class="lis-ss-best"><p class="lis-ss-best-k">Best match</p><a href="' . esc_url( $b['u'] ) . '" class="lis-ss-best-c">' . lis_ss_thumb( $b, 'lis-ss-best-img' ) .
			'<span><b>' . esc_html( $b['t'] ) . '</b>' . lis_ss_meta( $b ) . ( $b['x'] ? '<span class="lis-ss-best-x">' . esc_html( mb_substr( $b['x'], 0, 170 ) ) . '</span>' : '' ) . '<span class="lis-ss-best-a">Hours, map and contact →</span></span></a></section>';
	}
	foreach ( $r['order'] as $k ) {
		$items = array_values( array_filter( $r['groups'][ $k ], function ( $it ) use ( $b ) { return ! $b || $it['u'] !== $b['u']; } ) );
		if ( ! $items ) {
			continue;
		}
		$all  = 'art' === $k ? $links['art'] : $links[ $k ] . rawurlencode( $r['q'] );
		$h   .= '<section class="lis-ss-sec lis-ss-sec--' . $k . '" id="lis-ss-' . $k . '"><div class="lis-ss-sh"><h2>' . esc_html( lis_ss_kind_label( $k ) ) . ' <span>' . count( $items ) . '</span></h2><a href="' . esc_url( $all ) . '">' . esc_html( $more[ $k ] ) . ' →</a></div>';
		$shown = array_slice( $items, 0, 60 );
		if ( 'ev' === $k ) {
			$cur = null;
			foreach ( $shown as $i => $it ) {
				$d = lis_ss_when( $it )[0];
				if ( $d !== $cur ) {
					$h  .= ( null === $cur ? '' : '</div></div>' ) . '<div class="lis-ss-day"><h3>' . esc_html( $d ) . '</h3><div class="lis-ss-day-l">';
					$cur = $d;
				}
				$h .= '<div data-in' . ( $i >= $limit[ $k ] ? ' hidden class="lis-ss-x"' : '' ) . '>' . lis_ss_card( $it, $r['q'] ) . '</div>';
			}
			$h .= '</div></div>';
		} else {
			$h .= '<div class="lis-ss-list">';
			foreach ( $shown as $i => $it ) {
				$h .= '<div data-in' . ( $i >= $limit[ $k ] ? ' hidden class="lis-ss-x"' : '' ) . '>' . lis_ss_card( $it, $r['q'] ) . '</div>';
			}
			$h .= '</div>';
		}
		if ( count( $items ) > $limit[ $k ] ) {
			$h .= '<a class="lis-ss-more" data-more="' . $k . '" href="' . esc_url( $all ) . '">Show all ' . count( $items ) . ' ' . esc_html( strtolower( lis_ss_kind_label( $k ) ) ) . '</a>';
		}
		$h .= '</section>';
	}
	return $h;
}
