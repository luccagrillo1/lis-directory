/**
 * LIS site search (0.77.0). Loaded late by the inline loader in includes/site-search.php.
 *  - Header: the search icon grows into a field in the header; as you type, suggested
 *    words + top matches drop down under it. Enter / "See all" goes to /?s=.
 *  - Results page (/?s=): the page's own box re-runs the search as you type and
 *    swaps the results in place (no reload); the address follows, Back works.
 * Ranking matches lis_directory_site_search_run() in PHP.
 */
( function () {
	'use strict';
	if ( window.LISSearch ) return;
	var C = window.LIS_SS || {};
	var ICON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>';
	var SEL = '.astra-search-icon,.ast-search-menu-icon .search-field,.slide-search .search-submit,.lis-m-search-btn,.lis-tabbar-search,.ast-header-search a';
	var REDUCED = window.matchMedia && matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	/* ---------- text ---------- */
	function esc( s ) { return String( s == null ? '' : s ).replace( /[&<>"]/g, function ( c ) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ c ]; } ); }
	function norm( s ) {
		return String( s || '' ).toLowerCase().normalize( 'NFD' ).replace( /[̀-ͯ]/g, '' )
			.replace( /['’‘ʼ`´]/g, '' ).replace( /&/g, ' and ' ).replace( /[^a-z0-9 ]+/g, ' ' ).replace( /\s+/g, ' ' ).trim();
	}
	var CFG = null, STOP = [];
	function toks( s ) { return norm( s ).split( ' ' ).filter( function ( t ) { return t && STOP.indexOf( t ) < 0; } ); }
	function dist( a, b, max ) {
		if ( Math.abs( a.length - b.length ) > max ) return max + 1;
		var d = [], i, j;
		for ( i = 0; i <= a.length; i++ ) d[ i ] = [ i ];
		for ( j = 0; j <= b.length; j++ ) d[ 0 ][ j ] = j;
		for ( i = 1; i <= a.length; i++ ) {
			var best = 99;
			for ( j = 1; j <= b.length; j++ ) {
				var c = a[ i - 1 ] === b[ j - 1 ] ? 0 : 1;
				d[ i ][ j ] = Math.min( d[ i - 1 ][ j ] + 1, d[ i ][ j - 1 ] + 1, d[ i - 1 ][ j - 1 ] + c );
				if ( d[ i ][ j ] < best ) best = d[ i ][ j ];
			}
			if ( best > max ) return max + 1;
		}
		return d[ a.length ][ b.length ];
	}
	function allow( t ) { return t.length < 5 ? 0 : t.length < 8 ? 1 : 2; }

	/* ---------- dates in the site's time zone ---------- */
	var TZ = 'America/Los_Angeles', FD = null, FM = null;
	function parts( u ) {
		var o = {};
		FD.formatToParts( new Date( u * 1000 ) ).forEach( function ( p ) { o[ p.type ] = p.value; } );
		return o;
	}
	function day( u ) { var o = parts( u ); return o.year + '-' + o.month + '-' + o.day; }
	function nowU() { return Date.now() / 1000; }

	/* ---------- the index ---------- */
	var IDX = null, VOCAB = {}, PHRASES = [], loading = null;
	function fetchIndex() {
		if ( IDX ) return Promise.resolve();
		if ( loading ) return loading;
		loading = fetch( C.index, { credentials: 'omit' } ).then( function ( r ) { return r.json(); } ).then( build ).catch( function () { loading = null; } );
		return loading;
	}
	function build( d ) {
		CFG = d.cfg; STOP = CFG.stop; TZ = d.tz || TZ;
		try {
			FD = new Intl.DateTimeFormat( 'en-US', { timeZone: TZ, year: 'numeric', month: '2-digit', day: '2-digit', weekday: 'short', hour: 'numeric', minute: '2-digit', hour12: true } );
			FM = new Intl.DateTimeFormat( 'en-US', { timeZone: TZ, month: 'short' } );
		} catch ( e ) {
			FD = new Intl.DateTimeFormat( 'en-US', { year: 'numeric', month: '2-digit', day: '2-digit', weekday: 'short', hour: 'numeric', minute: '2-digit', hour12: true } );
			FM = new Intl.DateTimeFormat( 'en-US', { month: 'short' } );
		}
		var out = [];
		d.items.forEach( function ( it ) {
			var cat = it.k === 'biz' ? it.c.join( ' ' ) : it.k === 'ev' ? it.v + ' ' + it.c.join( ' ' ) + ' ' + it.at.join( ' ' ) : it.k === 'job' ? ( it.jk === 'seeking' ? 'available for work' : it.jk === 'gig' ? 'gig' : 'job hiring' ) : 'brief news';
			it.nt = norm( it.t ); it.tt = toks( it.t ); it.ct = toks( cat ); it.bt = toks( ( it.x || '' ) + ' ' + ( it.a || '' ) );
			if ( it.k === 'ev' ) { it.d0 = day( it.s ); it.d1 = day( it.e ); }
			it.tt.concat( it.ct ).forEach( function ( t ) { VOCAB[ t ] = ( VOCAB[ t ] || 0 ) + 1; } );
			out.push( it );
		} );
		IDX = out;
		// suggested words: popular searches, categories, names, event title starts, job titles
		var PH = {};
		function add( p, w ) { p = String( p ).toLowerCase().replace( /\s+/g, ' ' ).trim(); if ( p.length > 2 && p.length < 40 ) PH[ p ] = ( PH[ p ] || 0 ) + w; }
		CFG.popular.forEach( function ( p ) { add( p, 50 ); } );
		CFG.phrases.forEach( function ( p ) { add( p, 20 ); } );
		IDX.forEach( function ( it ) {
			if ( it.k === 'biz' ) { it.c.forEach( function ( c ) { add( c, 6 ); } ); add( it.t, 3 ); }
			if ( it.k === 'ev' ) { var m = it.t.match( /^([A-Za-z’' ]+?)( with | at |:| –| -|$)/ ); if ( m ) add( m[ 1 ], 1 ); }
			if ( it.k === 'job' ) add( it.t, 1 );
		} );
		PHRASES = Object.keys( PH ).sort( function ( a, b ) { return PH[ b ] - PH[ a ]; } );
	}

	function ranges() {
		var n = nowU(), o = parts( n ), dows = { Mon: 1, Tue: 2, Wed: 3, Thu: 4, Fri: 5, Sat: 6, Sun: 7 }, w = dows[ o.weekday ] || 1;
		var at = function ( k ) { return day( n + k * 86400 ); };
		return { today: [ at( 0 ), at( 0 ) ], tomorrow: [ at( 1 ), at( 1 ) ], weekend: [ at( w >= 5 ? 0 : 5 - w ), at( 7 - w ) ], week: [ at( 0 ), at( 6 ) ] };
	}

	function tokScore( q, list, w, strict ) {
		var best = 0;
		for ( var i = 0; i < list.length; i++ ) {
			var t = list[ i ];
			if ( t === q ) return w;
			if ( strict === 2 ) { if ( t === q + 's' || t === q + 'es' ) best = Math.max( best, w ); continue; }
			if ( q.length >= 3 && t.indexOf( q ) === 0 ) best = Math.max( best, w * 0.8 );
			else if ( ! strict && q.length >= 4 && t.indexOf( q ) > 0 ) best = Math.max( best, w * 0.45 );
			else if ( ! strict && ! CFG.syn[ q ] ) { var a = allow( q ); if ( a && dist( q, t, a ) <= a ) best = Math.max( best, w * 0.6 ); }
		}
		return best;
	}

	function search( q ) {
		var raw = String( q || '' ).trim(), n = norm( raw ), when = null, town = null, jobs = false, now = nowU();
		Object.keys( CFG.when ).sort( function ( a, b ) { return b.length - a.length; } ).forEach( function ( w ) {
			if ( ! when && ( ' ' + n + ' ' ).indexOf( ' ' + w + ' ' ) > -1 ) { when = CFG.when[ w ]; n = ( ' ' + n + ' ' ).replace( ' ' + w + ' ', ' ' ).trim(); }
		} );
		CFG.towns.forEach( function ( t ) { if ( ! town && ( ' ' + n + ' ' ).indexOf( ' ' + t + ' ' ) > -1 ) town = t; } );
		var qt = toks( n );
		if ( qt.some( function ( t ) { return CFG.jobwords.indexOf( t ) > -1; } ) ) { jobs = true; qt = qt.filter( function ( t ) { return CFG.jobwords.indexOf( t ) < 0; } ); }
		var fixed = false, fq = qt.map( function ( t ) {
			if ( VOCAB[ t ] || CFG.syn[ t ] || CFG.towns.indexOf( t ) > -1 ) return t;
			var a = allow( t ), bestT = null, bestD = 9;
			if ( a ) Object.keys( VOCAB ).forEach( function ( v ) { var dd = dist( t, v, a ); if ( dd <= a && ( dd < bestD || ( dd === bestD && VOCAB[ v ] > VOCAB[ bestT ] ) ) ) { bestD = dd; bestT = v; } } );
			if ( bestT ) { fixed = true; return bestT; }
			return t;
		} );
		var out = { q: raw, when: when, town: town, jobs: jobs, fixed: fixed ? fq.join( ' ' ) : '', groups: { biz: [], ev: [], job: [], art: [] }, total: 0, best: null };
		var range = when ? ranges()[ when ] : null, joined = norm( fq.join( ' ' ) );
		IDX.forEach( function ( it ) {
			if ( it.k === 'ev' && it.e < now ) return; // past events never show
			var s = 0, hits = 0;
			if ( fq.length ) {
				if ( it.nt === joined ) s += 1000;
				else if ( it.nt.indexOf( joined ) === 0 ) s += 400;
				fq.forEach( function ( t ) {
					var ts = Math.max( tokScore( t, it.tt, 120 ), tokScore( t, it.ct, 80 ), tokScore( t, it.bt, 25, 1 ) );
					( CFG.syn[ t ] || [] ).forEach( function ( sy ) { ts = Math.max( ts, tokScore( sy, it.tt, 70, 2 ), tokScore( sy, it.ct, 60, 2 ) ); } );
					if ( ts > 0 ) hits++;
					s += ts;
				} );
				if ( hits < fq.length ) s = hits >= 1 && fq.length > 2 ? s * 0.3 : 0;
			} else if ( when || town || jobs ) s = 1;
			if ( ! s ) return;
			if ( range ) { if ( it.k !== 'ev' || it.d1 < range[ 0 ] || it.d0 > range[ 1 ] ) return; }
			if ( town && it.k !== 'job' && norm( ( it.a || '' ) + ' ' + ( it.v || '' ) + ' ' + ( it.x || '' ) + ' ' + it.t ).indexOf( town ) < 0 ) return;
			if ( jobs && it.k !== 'job' ) return;
			it._rel = s + ( it.k === 'biz' ? 5 : 0 );
			if ( it.k === 'ev' ) { s += Math.max( 0, 30 - ( it.s - now ) / 86400 * 2 ) + ( it.f ? 10 : 0 ); }
			it._s = s;
			out.groups[ it.k ].push( it );
		} );
		var ks = [ 'biz', 'ev', 'job', 'art' ];
		ks.forEach( function ( k ) {
			out.groups[ k ].sort( function ( a, b ) {
				if ( k === 'ev' ) { var tier = function ( x ) { return x._s >= 400 ? 2 : x._s >= 60 ? 1 : 0; }; return ( tier( b ) - tier( a ) ) || ( a.s - b.s ); }
				return b._s - a._s;
			} );
			out.total += out.groups[ k ].length;
		} );
		if ( out.groups.biz[ 0 ] && out.groups.biz[ 0 ]._s >= 400 ) out.best = out.groups.biz[ 0 ];
		var top = function ( k ) {
			if ( ! out.groups[ k ].length ) return -1;
			return out.groups[ k ].reduce( function ( m, x ) { return Math.max( m, x._rel ); }, -1 ) + ( k === 'ev' && when ? 500 : 0 ) + ( k === 'job' && jobs ? 500 : 0 );
		};
		out.order = ks.slice().sort( function ( a, b ) { return top( b ) - top( a ); } );
		return out;
	}

	function suggest( q, n ) {
		var x = norm( q ); if ( ! x ) return [];
		var starts = PHRASES.filter( function ( p ) { var np = norm( p ); return np.indexOf( x ) === 0 && np !== x; } );
		var mids = PHRASES.filter( function ( p ) { var np = norm( p ); return starts.indexOf( p ) < 0 && ( ' ' + np ).indexOf( ' ' + x ) > 0 && np !== x; } );
		return starts.concat( mids ).slice( 0, n );
	}

	/* ---------- tracking: finished searches only, never each keystroke ---------- */
	var lastTracked = '';
	function track( r, source ) {
		if ( ! r || ! r.q || r.q === lastTracked ) return;
		lastTracked = r.q;
		var p = { search_term: r.q, results: r.total, fixed: r.fixed || '', biz: r.groups.biz.length, ev: r.groups.ev.length, job: r.groups.job.length, source: source };
		var name = r.total ? 'site_search' : 'site_search_none';
		try {
			if ( typeof window.lisTrack === 'function' ) window.lisTrack( name, p );
			else if ( typeof window.gtag === 'function' ) window.gtag( 'event', name, p );
			else if ( Array.isArray( window.dataLayer ) ) { var o = { event: name }; for ( var k in p ) o[ k ] = p[ k ]; window.dataLayer.push( o ); }
		} catch ( e ) {}
	}

	/* ---------- labels + cards ---------- */
	var KIND = { biz: 'Businesses', ev: 'Events', job: 'Jobs & gigs', art: 'Articles' };
	function whenLbl( it ) {
		var n = nowU(), dd = it.d0, today = day( n ), lbl;
		var o = parts( it.s );
		lbl = dd === today ? 'Today' : dd === day( n + 86400 ) ? 'Tomorrow' : o.weekday + ', ' + FM.format( new Date( it.s * 1000 ) ) + ' ' + parseInt( o.day, 10 );
		if ( it.s < n && it.e > n && dd !== today ) lbl = 'Now through ' + FM.format( new Date( it.e * 1000 ) ) + ' ' + parseInt( parts( it.e ).day, 10 );
		if ( it.ad ) return [ lbl, lbl + ' · All day' ];
		if ( it.tbd ) return [ lbl, lbl + ' · Time TBD' ];
		return [ lbl, lbl + ' · ' + o.hour + ( o.minute !== '00' ? ':' + o.minute : '' ) + ' ' + o.dayPeriod ];
	}
	function thumb( it, cls ) {
		cls = cls || '';
		if ( it.i ) return '<span class="lis-ss-th ' + cls + '"><img src="' + esc( it.i ) + '" alt="" loading="lazy" decoding="async"></span>';
		if ( it.k === 'ev' ) return '<span class="lis-ss-th lis-ss-th--date ' + cls + '"><span class="lis-ss-date"><b>' + parseInt( parts( it.s ).day, 10 ) + '</b><i>' + FM.format( new Date( it.s * 1000 ) ) + '</i></span></span>';
		return '<span class="lis-ss-th lis-ss-th--ini lis-ss-th--' + it.k + ' ' + cls + '">' + esc( ( it.t.replace( /^the /i, '' ).match( /[A-Za-z0-9]/ ) || [ '·' ] )[ 0 ].toUpperCase() ) + '</span>';
	}
	function meta( it ) {
		if ( it.k === 'ev' ) return '<span class="lis-ss-meta"><b>' + esc( whenLbl( it )[ 1 ] ) + '</b>' + ( it.v ? ' · ' + esc( it.v ) : '' ) + '</span>';
		if ( it.k === 'job' ) return '<span class="lis-ss-meta"><span class="lis-ss-tag lis-ss-tag--' + it.jk + '">' + ( it.jk === 'seeking' ? 'Available for work' : it.jk === 'gig' ? 'Local gig' : 'Hiring' ) + '</span>' + ( it.a ? ' ' + esc( it.a ) : '' ) + '</span>';
		if ( it.k === 'art' ) return '<span class="lis-ss-meta">Sandpoint Brief</span>';
		return '<span class="lis-ss-meta">' + esc( it.c[ 0 ] || 'Local business' ) + '</span>';
	}
	function hl( t, q ) {
		var s = esc( t );
		toks( q ).filter( function ( x ) { return x.length > 1; } ).forEach( function ( w ) { s = s.replace( new RegExp( '(^|[^a-z])(' + w + ')', 'ig' ), '$1<mark>$2</mark>' ); } );
		return s;
	}
	var uid = 0;
	function card( it, q, opt ) {
		return '<a class="lis-ss-c" href="' + esc( it.u ) + '"' + ( opt ? ' role="option" id="lis-ss-o' + ( ++uid ) + '"' : '' ) + '>' + thumb( it ) + '<span class="lis-ss-c-b"><span class="lis-ss-c-t">' + hl( it.t, q ) + '</span>' + meta( it ) + '</span></a>';
	}
	function weekend() { return search( 'this weekend' ).groups.ev; }
	function resultsUrl( q ) { return C.results + '?s=' + encodeURIComponent( q ); }

	/* ---------- dropdown under the header field: suggested words, then top matches ---------- */
	function dropHTML( q ) {
		var h = '';
		if ( ! q ) {
			var w = weekend(), pick = w.filter( function ( e ) { return e.f || /market|christmas|lights|live music|concert|festival|parade/i.test( e.t ); } );
			pick = pick.concat( w.filter( function ( e ) { return pick.indexOf( e ) < 0; } ) ).slice( 0, 4 );
			if ( pick.length ) return '<section class="lis-ss-i-sec"><div class="lis-ss-gh"><h3>This weekend</h3><a href="' + esc( CFG.links.weekend ) + '">All ' + w.length + '</a></div>' + pick.map( function ( it ) { return card( it, '', 1 ); } ).join( '' ) + '</section>';
			return '<section class="lis-ss-i-sec"><div class="lis-ss-gh"><h3>Popular right now</h3></div><div class="lis-ss-chips">' + CFG.popular.map( function ( p ) { return '<button type="button" class="lis-ss-chip" data-q="' + esc( p ) + '">' + esc( p ) + '</button>'; } ).join( '' ) + '</div></section>';
		}
		var r = search( q ), base = r.fixed || r.q;
		if ( r.fixed ) h += '<p class="lis-ss-fixed lis-ss-i-pad">Did you mean <b>' + esc( r.fixed ) + '</b>? <button type="button" data-q="' + esc( r.fixed ) + '">Use it</button></p>';
		var sg = suggest( base, 3 );
		if ( sg.length ) h += '<section class="lis-ss-i-sec lis-ss-words">' + sg.map( function ( p ) {
			var i = p.toLowerCase().indexOf( base.toLowerCase() ), b = i < 0 ? '<b>' + esc( p ) + '</b>' : esc( p.slice( 0, i + base.length ) ) + '<b>' + esc( p.slice( i + base.length ) ) + '</b>';
			return '<button type="button" role="option" id="lis-ss-o' + ( ++uid ) + '" class="lis-ss-s" data-q="' + esc( p ) + '">' + ICON + '<span>' + b + '</span><i aria-hidden="true">↖</i></button>';
		} ).join( '' ) + '</section>';
		var rr = r.total ? r : ( sg.length ? search( sg[ 0 ] ) : r ); // short input: matches for the first suggestion
		if ( rr.total ) {
			if ( rr.best ) h += '<section class="lis-ss-i-sec"><div class="lis-ss-gh"><h3>Best match</h3></div>' + card( rr.best, base, 1 ) + '</section>';
			rr.order.forEach( function ( k ) {
				var items = rr.groups[ k ].filter( function ( it ) { return it !== rr.best; } );
				if ( items.length ) h += '<section class="lis-ss-i-sec"><div class="lis-ss-gh"><h3>' + KIND[ k ] + '</h3></div>' + items.slice( 0, 2 ).map( function ( it ) { return card( it, base, 1 ); } ).join( '' ) + '</section>';
			} );
		}
		if ( ! sg.length && ! r.total ) h += '<div class="lis-ss-i-pad lis-ss-none"><p><b>No matches for “' + esc( r.q ) + '” yet.</b></p><p>Press Enter to see what might help, or <a href="' + esc( CFG.links.gigs ) + '">post a Local Gig</a>.</p></div>';
		h += '<a class="lis-ss-all" role="option" id="lis-ss-o' + ( ++uid ) + '" href="' + esc( resultsUrl( r.q ) ) + '">' + ( r.total ? 'See all ' + r.total + ' results' : 'Search everything' ) + ' for “' + esc( r.q ) + '” <span aria-hidden="true">↵</span></a>';
		return h;
	}

	/* ---------- header search (popover) ---------- */
	var H = null;
	function header() {
		if ( H ) return H;
		var ui = document.createElement( 'div' );
		ui.className = 'lis-ss lis-ss-pop';
		ui.setAttribute( 'popover', 'manual' );
		ui.setAttribute( 'role', 'dialog' );
		ui.setAttribute( 'aria-label', 'Search Living in Sandpoint' );
		ui.innerHTML = '<form class="lis-ss-bar" role="search" action="' + esc( C.results ) + '"><label class="lis-ss-field">' + ICON + '<span class="lis-ss-sr">Search Living in Sandpoint</span>' +
			'<input name="s" type="search" placeholder="Businesses, events, jobs…" autocomplete="off" autocapitalize="none" spellcheck="false" enterkeyhint="search" role="combobox" aria-expanded="false" aria-autocomplete="list" aria-controls="lis-ss-list">' +
			'<button type="button" class="lis-ss-clear" aria-label="Clear search" hidden>×</button></label><button type="button" class="lis-ss-x">Cancel</button></form>' +
			'<div class="lis-ss-drop"><div class="lis-ss-i" id="lis-ss-list" role="listbox" aria-label="Suggestions and results"></div></div>';
		document.body.appendChild( ui );
		var inp = ui.querySelector( 'input' ), list = ui.querySelector( '.lis-ss-i' ), clear = ui.querySelector( '.lis-ss-clear' ), sel = -1, t = 0;
		var supportsPop = typeof ui.showPopover === 'function';
		function isOpen() { return supportsPop ? ui.matches( ':popover-open' ) : ui.classList.contains( 'is-open' ); }
		function opts() { return [].slice.call( list.querySelectorAll( '[role="option"]' ) ); }
		function draw() {
			clear.hidden = ! inp.value;
			if ( ! IDX ) { list.innerHTML = '<p class="lis-ss-i-pad lis-ss-wait">Loading…</p>'; fetchIndex().then( function () { if ( isOpen() ) draw(); } ); return; }
			list.innerHTML = dropHTML( inp.value.trim() );
			sel = -1; inp.removeAttribute( 'aria-activedescendant' ); inp.setAttribute( 'aria-expanded', 'true' );
		}
		function go( q ) { q = q.trim(); if ( ! q ) return; if ( IDX ) track( search( q ), 'header' ); location.href = resultsUrl( q ); }
		inp.addEventListener( 'input', function () { clearTimeout( t ); t = setTimeout( draw, 90 ); } );
		inp.addEventListener( 'keydown', function ( e ) {
			var os = opts();
			if ( e.key === 'ArrowDown' || e.key === 'ArrowUp' ) {
				e.preventDefault(); if ( ! os.length ) return;
				sel = e.key === 'ArrowDown' ? ( sel + 1 >= os.length ? -1 : sel + 1 ) : ( sel - 1 < -1 ? os.length - 1 : sel - 1 );
				os.forEach( function ( x, i ) { x.setAttribute( 'aria-selected', i === sel ); } );
				if ( sel > -1 ) { inp.setAttribute( 'aria-activedescendant', os[ sel ].id ); os[ sel ].scrollIntoView( { block: 'nearest' } ); } else inp.removeAttribute( 'aria-activedescendant' );
			} else if ( e.key === 'Enter' ) {
				e.preventDefault();
				if ( sel > -1 && os[ sel ] ) { os[ sel ].click(); return; }
				go( inp.value );
			} else if ( e.key === 'Escape' ) { close(); }
		} );
		ui.querySelector( 'form' ).addEventListener( 'submit', function ( e ) { e.preventDefault(); go( inp.value ); } );
		clear.addEventListener( 'click', function () { inp.value = ''; draw(); inp.focus(); } );
		list.addEventListener( 'click', function ( e ) {
			var c = e.target.closest( '[data-q]' ); if ( c ) { e.preventDefault(); inp.value = c.dataset.q; draw(); inp.focus(); return; }
			var all = e.target.closest( '.lis-ss-all' ); if ( all ) { e.preventDefault(); go( inp.value ); return; }
			var a = e.target.closest( 'a' ); if ( a && inp.value.trim() && IDX ) track( search( inp.value.trim() ), 'header' );
		} );
		ui.querySelector( '.lis-ss-x' ).addEventListener( 'click', close );
		document.addEventListener( 'pointerdown', function ( e ) { if ( isOpen() && ! ui.contains( e.target ) && ! ( e.target.closest && e.target.closest( SEL ) ) ) close(); } );
		addEventListener( 'resize', function () { if ( isOpen() ) place(); } );

		function place( trigger ) {
			var phone = innerWidth < 922;
			ui.classList.toggle( 'is-phone', phone );
			var head = document.querySelector( phone ? '#ast-mobile-header .main-header-bar, #ast-mobile-header' : '#masthead .main-header-bar, #masthead' ) || document.body;
			var hr = head.getBoundingClientRect();
			var ico = trigger && trigger.getBoundingClientRect && trigger.getBoundingClientRect().width ? trigger.getBoundingClientRect() : null;
			if ( ! ico || ico.bottom < 0 || ico.top > innerHeight - 100 ) { var f = document.querySelector( phone ? '.lis-m-search-btn' : '.ast-header-search, .astra-search-icon' ); ico = ( f || head ).getBoundingClientRect(); }
			var top = Math.max( 8, hr.top + ( Math.min( hr.height || 70, 110 ) - 52 ) / 2 );
			if ( hr.bottom < 0 ) top = 8;
			var l, wd;
			if ( phone ) { l = 12; wd = innerWidth - 24; } else {
				var logo = document.querySelector( '#masthead .site-branding, #masthead .ast-site-identity' );
				var right = Math.min( innerWidth - 24, ico.right + 8 );
				l = Math.max( ( logo ? logo.getBoundingClientRect().right : 260 ) + 32, right - 720 ); wd = right - l;
			}
			ui.style.setProperty( '--t', top + 'px' ); ui.style.setProperty( '--l', l + 'px' ); ui.style.setProperty( '--w', wd + 'px' );
			ui.style.setProperty( '--clip-l', Math.max( 0, Math.min( wd - 52, ico.left - l - 4 ) ) + 'px' );
			ui.style.setProperty( '--clip-r', Math.max( 0, l + wd - ico.right - 4 ) + 'px' );
		}
		function open( trigger, q ) {
			place( trigger );
			if ( ! isOpen() ) { if ( supportsPop ) ui.showPopover(); else ui.classList.add( 'is-open' ); }
			document.documentElement.classList.add( 'lis-ss-on' );
			if ( q != null ) inp.value = q;
			draw();
			inp.focus( { preventScroll: true } );
		}
		function close() {
			if ( ! isOpen() ) return;
			if ( supportsPop ) ui.hidePopover(); else ui.classList.remove( 'is-open' );
			document.documentElement.classList.remove( 'lis-ss-on' );
			inp.setAttribute( 'aria-expanded', 'false' );
		}
		H = { open: open, close: close };
		return H;
	}

	/* ---------- results page: same search, swapped in place as you type ---------- */
	var PAGE = document.querySelector( '.lis-ss-page' );
	var LIMIT = { biz: 8, ev: 8, job: 6, art: 4 }, MORE = { biz: 'Open in the directory', ev: 'Open in the calendar', job: 'Open the work board', art: 'All Briefs' };
	function moreUrl( k, q ) { return k === 'art' ? CFG.links.art : CFG.links[ k ] + encodeURIComponent( q ); }
	function headHTML( r ) {
		var ks = r.order.filter( function ( k ) { return r.groups[ k ].length; } ), m = '';
		if ( r.fixed ) m += '<p class="lis-ss-fixed">Showing results for <b>' + esc( r.fixed ) + '</b>.</p>';
		if ( r.total ) {
			m += '<p class="lis-ss-sum"><b>' + r.total + ' result' + ( r.total > 1 ? 's' : '' ) + '</b> for “' + esc( r.q ) + '”' + ( ks.length > 1 ? ': ' + ks.map( function ( k ) { return r.groups[ k ].length + ' ' + KIND[ k ].toLowerCase(); } ).join( ', ' ) : '' ) + '</p>';
			if ( ks.length > 1 ) m += '<nav class="lis-ss-jump" aria-label="Jump to">' + ks.map( function ( k ) { return '<a href="#lis-ss-' + k + '">' + KIND[ k ] + ' <i>' + r.groups[ k ].length + '</i></a>'; } ).join( '' ) + '</nav>';
		} else if ( r.q ) m += '<p class="lis-ss-sum"><b>No results</b> for “' + esc( r.q ) + '”</p>';
		return m;
	}
	function wkHTML( n ) {
		var w = weekend().slice( 0, n );
		return w.length ? '<div class="lis-ss-wk"><div class="lis-ss-gh"><h2>Happening this weekend</h2></div>' + w.map( function ( it ) { return card( it, '' ); } ).join( '' ) + '</div>' : '';
	}
	function zeroHTML( q ) {
		var n = IDX.filter( function ( it ) { return it.k === 'biz'; } ).length, L = CFG.links;
		return '<div class="lis-ss-zero"><p class="lis-ss-zero-h">Nothing for <b>“' + esc( q ) + '”</b> yet.</p><p class="lis-ss-zero-s">We\'re still adding local businesses. Here\'s what might help:</p><ul class="lis-ss-zero-l">' +
			'<li><a href="' + esc( L.gigs ) + '"><b>Post a Local Gig</b><span>Neighbors who do this kind of work can reply.</span></a></li>' +
			'<li><a href="' + esc( L.dir ) + '"><b>Browse the directory</b><span>' + n + ' local places, by kind.</span></a></li>' +
			'<li><a href="' + esc( L.suggest ) + '"><b>Know someone good?</b><span>Tell us who\'s missing and we\'ll add them.</span></a></li></ul></div>';
	}
	function bodyHTML( r ) {
		if ( ! r.q ) return wkHTML( 6 );
		if ( ! r.total ) return '<div class="lis-ss-zero-wrap">' + zeroHTML( r.q ) + wkHTML( 4 ) + '</div>';
		var h = '', b = r.best;
		if ( b ) h += '<section class="lis-ss-best"><p class="lis-ss-best-k">Best match</p><a href="' + esc( b.u ) + '" class="lis-ss-best-c">' + thumb( b, 'lis-ss-best-img' ) + '<span><b>' + esc( b.t ) + '</b>' + meta( b ) + ( b.x ? '<span class="lis-ss-best-x">' + esc( b.x.slice( 0, 170 ) ) + '</span>' : '' ) + '<span class="lis-ss-best-a">Hours, map and contact →</span></span></a></section>';
		r.order.forEach( function ( k ) {
			var items = r.groups[ k ].filter( function ( it ) { return it !== b; } );
			if ( ! items.length ) return;
			var shown = items.slice( 0, 60 ), row = function ( it, i ) { return '<div data-in' + ( i >= LIMIT[ k ] ? ' hidden class="lis-ss-x"' : '' ) + '>' + card( it, r.q ) + '</div>'; };
			h += '<section class="lis-ss-sec lis-ss-sec--' + k + '" id="lis-ss-' + k + '"><div class="lis-ss-sh"><h2>' + KIND[ k ] + ' <span>' + items.length + '</span></h2><a href="' + esc( moreUrl( k, r.q ) ) + '">' + MORE[ k ] + ' →</a></div>';
			if ( k === 'ev' ) {
				var cur = null;
				shown.forEach( function ( it, i ) {
					var d = whenLbl( it )[ 0 ];
					if ( d !== cur ) { h += ( cur === null ? '' : '</div></div>' ) + '<div class="lis-ss-day"><h3>' + esc( d ) + '</h3><div class="lis-ss-day-l">'; cur = d; }
					h += row( it, i );
				} );
				h += '</div></div>';
			} else h += '<div class="lis-ss-list">' + shown.map( row ).join( '' ) + '</div>';
			if ( items.length > LIMIT[ k ] ) h += '<a class="lis-ss-more" data-more="' + k + '" href="' + esc( moreUrl( k, r.q ) ) + '">Show all ' + items.length + ' ' + KIND[ k ].toLowerCase() + '</a>';
			h += '</section>';
		} );
		return h;
	}

	/* scroll reveal: only things below the fold arrive with motion; what's on screen just shows */
	function reveal( root ) {
		if ( REDUCED ) return;
		var els = [].slice.call( root.querySelectorAll( '[data-in]:not(.is-in)' ) );
		els.forEach( function ( e ) { if ( e.getBoundingClientRect().top < innerHeight * 0.95 ) e.classList.add( 'is-in' ); else e.classList.add( 'is-wait' ); } );
	}
	function revealCheck() {
		[].forEach.call( document.querySelectorAll( '.lis-ss-page [data-in].is-wait' ), function ( e ) {
			if ( e.getBoundingClientRect().top < innerHeight * 0.88 ) { e.classList.remove( 'is-wait' ); e.classList.add( 'is-in' ); }
		} );
	}

	function page() {
		var inp = PAGE.querySelector( '#lis-ss-q' ), top = PAGE.querySelector( '.lis-ss-top' ), body = PAGE.querySelector( '.lis-ss-body' ), clear = PAGE.querySelector( '.lis-ss-clear' );
		var shown = PAGE.getAttribute( 'data-q' ) || '', committed = true, liveT = 0, idleT = 0;
		var tm = document.title.match( /\s[–|-]\s[^–|-]*$/ ), tail = tm ? tm[0] : '';
		reveal( body );
		var ticking = false;
		addEventListener( 'scroll', function () { if ( ticking ) return; ticking = true; requestAnimationFrame( function () { ticking = false; revealCheck(); } ); }, { passive: true } );
		history.replaceState( { lisq: shown }, '' );
		function crumb( q ) {
			[].forEach.call( document.querySelectorAll( '.ast-breadcrumbs-wrapper *, .ast-breadcrumbs *, .breadcrumb *, #breadcrumbs *' ), function ( n ) {
				if ( n.children.length === 0 && /Search Results for/i.test( n.textContent ) ) n.textContent = q ? 'Search Results for: ' + q : 'Search';
			} );
		}
		function run( v, commit ) {
			v = v.trim();
			clear.hidden = ! inp.value;
			if ( ! IDX ) { fetchIndex().then( function () { run( v, commit ); } ); return; }
			var push = committed;
			committed = !! commit;
			if ( v !== shown ) {
				var r = search( v );
				top.innerHTML = headHTML( r );
				body.innerHTML = bodyHTML( r );
				[].forEach.call( body.querySelectorAll( '[data-in]' ), function ( e ) { e.classList.add( e.getBoundingClientRect().top < innerHeight ? 'is-in' : 'is-wait' ); } );
				if ( REDUCED ) [].forEach.call( body.querySelectorAll( '[data-in]' ), function ( e ) { e.classList.remove( 'is-wait' ); e.classList.add( 'is-in' ); } );
				PAGE.setAttribute( 'data-q', v );
				document.title = ( v ? '"' + v + '"' : 'Search' ) + tail;
				crumb( v );
				var u = new URL( location.href ); u.searchParams.set( 's', v );
				history[ push && v !== shown ? 'pushState' : 'replaceState' ]( { lisq: v }, '', u );
				shown = v;
			}
			clearTimeout( idleT );
			var r2 = function () { if ( v ) track( search( v ), 'results' ); };
			if ( commit ) r2(); else idleT = setTimeout( r2, 2000 ); // typed and stopped: counts as a search
		}
		inp.addEventListener( 'input', function () { clear.hidden = ! inp.value; clearTimeout( liveT ); liveT = setTimeout( function () { run( inp.value, false ); }, 200 ); } );
		PAGE.querySelector( 'form' ).addEventListener( 'submit', function ( e ) { e.preventDefault(); clearTimeout( liveT ); run( inp.value, true ); inp.blur(); } );
		clear.addEventListener( 'click', function () { inp.value = ''; run( '', false ); inp.focus(); } );
		addEventListener( 'popstate', function ( e ) { var v = ( e.state && e.state.lisq != null ) ? e.state.lisq : ( new URLSearchParams( location.search ).get( 's' ) || '' ); inp.value = v; committed = false; run( v, true ); } );
		PAGE.addEventListener( 'click', function ( e ) {
			var m = e.target.closest( '[data-more]' );
			if ( m ) { e.preventDefault(); var sec = m.closest( 'section' ); [].forEach.call( sec.querySelectorAll( '.lis-ss-x' ), function ( x ) { x.hidden = false; x.classList.add( 'is-in' ); } ); m.remove(); return; }
			var j = e.target.closest( '.lis-ss-jump a' );
			if ( j ) { e.preventDefault(); var t = document.querySelector( j.getAttribute( 'href' ) ); if ( t ) t.scrollIntoView( { behavior: REDUCED ? 'auto' : 'smooth', block: 'start' } ); return; }
			if ( e.target.closest( '.lis-ss-body a' ) && shown ) { clearTimeout( idleT ); if ( IDX ) track( search( shown ), 'results' ); }
		} );
		fetchIndex().then( function () { if ( shown ) track( search( shown ), 'results' ); } );
		return {
			focus: function ( q ) {
				if ( q != null ) { inp.value = q; run( q, true ); }
				scrollTo( { top: 0, behavior: REDUCED ? 'auto' : 'smooth' } );
				inp.focus( { preventScroll: true } ); inp.select();
			}
		};
	}

	/* ---------- wiring ---------- */
	var P = PAGE ? page() : null;
	function openFrom( el, q ) {
		if ( P ) { P.focus( q ); return; }
		header().open( el, q );
		fetchIndex();
	}
	document.addEventListener( 'click', function ( e ) {
		var el = e.target.closest && e.target.closest( SEL ); if ( ! el ) return;
		if ( el.closest( '.lis-ss' ) ) return;
		e.preventDefault(); e.stopImmediatePropagation(); openFrom( el );
	}, true );
	document.addEventListener( 'submit', function ( e ) {
		var i = e.target.querySelector && e.target.querySelector( 'input[name="s"]' );
		if ( ! i || e.target.closest( '.lis-ss' ) ) return;
		e.preventDefault(); e.stopImmediatePropagation(); openFrom( e.target, i.value );
	}, true );
	[ 'pointerover', 'focusin', 'touchstart' ].forEach( function ( t ) {
		document.addEventListener( t, function ( e ) { if ( e.target.closest && e.target.closest( SEL ) ) fetchIndex(); }, { capture: true, passive: true } );
	} );

	window.LISSearch = { open: openFrom, search: function ( q ) { return fetchIndex().then( function () { return search( q ); } ); } };
	if ( C.pending ) { var p = C.pending; C.pending = null; openFrom( p.el, p.q ); }
	else if ( C.warm ) fetchIndex();
} )();
