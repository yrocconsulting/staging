<?php
/**
 * Google Analytics 4 (gtag.js) on every public page. Not loaded for people logged into WordPress who can
 * edit content, so the team's own visits don't count. Client report pages (/reports/<token>) are printed
 * without the theme head, so they aren't tracked.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const YROC_GA4_ID = 'G-958NGZK0RF';

add_action( 'wp_head', function () {
	if ( is_user_logged_in() && current_user_can( 'edit_posts' ) ) {
		return;
	}
	$id = esc_js( YROC_GA4_ID );
	echo "<script async src=\"https://www.googletagmanager.com/gtag/js?id={$id}\"></script>\n";
	echo "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','{$id}');</script>\n";
}, 1 );
