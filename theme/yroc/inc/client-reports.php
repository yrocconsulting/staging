<?php
/**
 * Client reports at yrocconsulting.com/reports/<token>. The Yroc Portal builds and stores each report
 * (it stays up until the team switches its link off); this fetches the portal's /r/<token> page on every
 * visit and shows it here, so clients get a yrocconsulting.com link and always see the latest version.
 * White-label reports are never shown on this domain: they redirect to the portal's own link.
 * Reports are private: noindex, never cached, no referrer.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'YROC_PORTAL_URL' ) ) {
	define( 'YROC_PORTAL_URL', 'https://portal.yrocconsulting.com' );
}

add_action( 'init', function () {
	add_rewrite_rule( '^reports/([A-Za-z0-9_-]{32,64})/?$', 'index.php?yroc_report=$matches[1]', 'top' );
	// Rewrite rules are cached by WordPress: refresh them once when this rule is new.
	if ( get_option( 'yroc_reports_rewrite' ) !== '1' ) {
		flush_rewrite_rules( false );
		update_option( 'yroc_reports_rewrite', '1' );
	}
} );

add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'yroc_report';
	return $vars;
} );

/** The portal's page, made to work on this domain: its own scripts removed (the report is plain HTML), assets loaded from the portal. */
function yroc_report_html( $html ) {
	$portal = YROC_PORTAL_URL;
	$html   = preg_replace( '#<script\b[^>]*>.*?</script>#is', '', $html );
	$html   = preg_replace( '#<link\b[^>]*\b(?:rel="(?:modulepreload|preload)"[^>]*\bas="script"|as="script"[^>]*\brel="(?:modulepreload|preload)")[^>]*>#i', '', $html );
	$html   = preg_replace( '#(\b(?:href|src)=")/(?!/)#i', '$1' . $portal . '/', $html );
	$html   = preg_replace( '#url\((["\']?)/(?!/)#i', 'url($1' . $portal . '/', $html );
	return $html;
}

function yroc_report_unavailable() {
	status_header( 404 );
	nocache_headers();
	header( 'X-Robots-Tag: noindex, nofollow' );
	header( 'Content-Type: text/html; charset=utf-8' );
	echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>Report not available</title>'
		. '<style>body{margin:0;min-height:100vh;display:grid;place-items:center;font-family:Inter,ui-sans-serif,system-ui,sans-serif;background:#F6F7F9;color:#0B1220;padding:16px}main{max-width:460px;text-align:center}h1{font-size:1.5rem;margin:0 0 .5rem}p{color:#6B7585;line-height:1.6}a{color:#3F8F1C}</style></head>'
		. '<body><main><h1>This report isn&rsquo;t available</h1><p>The link may have been switched off or replaced with a newer one. Please ask your account manager for the current link, or <a href="' . esc_url( home_url( '/contact/' ) ) . '">contact us</a>.</p></main></body></html>';
	exit;
}

add_action( 'template_redirect', function () {
	$token = get_query_var( 'yroc_report' );
	if ( ! $token ) {
		return;
	}
	if ( ! preg_match( '/^[A-Za-z0-9_-]{32,64}$/', $token ) ) {
		yroc_report_unavailable();
	}
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true ); // SiteGround / page caches: always fetch the latest version.
	}
	$res = wp_remote_get(
		YROC_PORTAL_URL . '/r/' . rawurlencode( $token ),
		array(
			'timeout'     => 20,
			'redirection' => 0,
			'headers'     => array( 'Accept' => 'text/html', 'X-Yroc-Report-Proxy' => '1' ),
		)
	);
	$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
	$html = is_wp_error( $res ) ? '' : wp_remote_retrieve_body( $res );
	if ( 200 !== $code || '' === $html ) {
		if ( 404 === $code ) {
			yroc_report_unavailable();
		}
		// Portal briefly unreachable: send the visitor straight there rather than show an error.
		wp_redirect( YROC_PORTAL_URL . '/r/' . rawurlencode( $token ), 302 );
		exit;
	}
	// White label: never on a Yroc domain.
	if ( ! preg_match( '#<meta\s+name="report-brand"\s+content="yroc"#i', $html ) ) {
		wp_redirect( YROC_PORTAL_URL . '/r/' . rawurlencode( $token ), 302 );
		exit;
	}
	status_header( 200 );
	nocache_headers();
	header( 'Content-Type: text/html; charset=utf-8' );
	header( 'X-Robots-Tag: noindex, nofollow' );
	header( 'Referrer-Policy: no-referrer' );
	echo yroc_report_html( $html ); // phpcs:ignore WordPress.Security.EscapeOutput -- the portal's own rendered page.
	exit;
}, 0 );
