<?php
/**
 * Holiday season touches on the homepage: a slim greeting ribbon above the header, a light snowfall in
 * the hero and a warm glow. On automatically from December 1 through January 6 (site time zone), then
 * off with nothing to remove. Force it with the option yroc_holiday = 'on' or 'off' (default 'auto').
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function yroc_holiday_active() {
	$mode = get_option( 'yroc_holiday', 'auto' );
	if ( 'on' === $mode || 'off' === $mode ) {
		return 'on' === $mode;
	}
	$md = current_datetime()->format( 'm-d' );
	return $md >= '12-01' || $md <= '01-06';
}

function yroc_holiday_here() {
	return is_front_page() && yroc_holiday_active();
}

add_filter( 'body_class', function ( $classes ) {
	if ( yroc_holiday_here() ) {
		$classes[] = 'yr-holiday';
	}
	return $classes;
} );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! yroc_holiday_here() ) {
		return;
	}
	$file = get_theme_file_path( 'assets/css/holiday.css' );
	wp_enqueue_style( 'yroc-holiday', get_theme_file_uri( 'assets/css/holiday.css' ), array( 'yroc-main' ), YROC_VERSION . '.' . filemtime( $file ) );
}, 20 );

add_action( 'wp_body_open', function () {
	if ( ! yroc_holiday_here() ) {
		return;
	}
	$year = (int) current_datetime()->format( 'Y' ) + ( current_datetime()->format( 'm' ) === '12' ? 1 : 0 );
	echo '<div class="yr-holiday-ribbon" role="note"><span class="yr-holiday-ribbon__flake" aria-hidden="true"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M12 2v20M3.3 7l17.4 10M3.3 17L20.7 7M12 2l-2.2 2.2M12 2l2.2 2.2M12 22l-2.2-2.2M12 22l2.2-2.2"/></svg></span>'
		. esc_html(
			// Closure notice through January 1, 2027, then the usual greeting.
			current_datetime() < new DateTimeImmutable( '2027-01-02 00:00:00', wp_timezone() )
				? sprintf( 'Happy holidays! All Yroc locations are closed Dec 28 \u{2013} Jan 1. Wishing you a bright %d.', $year )
				: sprintf( 'Season\'s greetings from all of us at Yroc Consulting. Wishing you a bright %d.', $year )
		)
		. '</div>';
} );
