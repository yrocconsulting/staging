<?php
/**
 * Serve WebP images. Every upload has a "<file>.webp" copy next to it (made by SiteGround Optimizer for new uploads
 * and by yroc-wp's make-webp step for older ones). Images shown on pages point straight at the copy when it exists,
 * so no server rewrite rules or cache settings are involved. Social sharing images (og:image) keep the original format.
 */

function yroc_webp_url( $url ) {
	static $cache = array();
	static $up    = null;
	if ( null === $up ) {
		$up = wp_get_upload_dir();
	}
	if ( ! is_string( $url ) || ! preg_match( '/\.(png|jpe?g)$/i', $url ) ) {
		return $url;
	}
	if ( isset( $cache[ $url ] ) ) {
		return $cache[ $url ];
	}
	$base = set_url_scheme( $up['baseurl'], 'https' );
	$test = set_url_scheme( $url, 'https' );
	if ( 0 !== strpos( $test, $base . '/' ) ) {
		return $cache[ $url ] = $url;
	}
	$path = $up['basedir'] . substr( $test, strlen( $base ) );
	return $cache[ $url ] = file_exists( $path . '.webp' ) ? $url . '.webp' : $url;
}

function yroc_webp_srcset( $srcset ) {
	return preg_replace_callback( '/(\S+)(\s+[\d.]+[wx])/', function ( $m ) {
		return yroc_webp_url( $m[1] ) . $m[2];
	}, (string) $srcset );
}

// Featured images and any image printed with wp_get_attachment_image().
add_filter( 'wp_get_attachment_image_attributes', function ( $attr ) {
	if ( is_admin() ) {
		return $attr;
	}
	if ( ! empty( $attr['src'] ) ) {
		$attr['src'] = yroc_webp_url( $attr['src'] );
	}
	if ( ! empty( $attr['srcset'] ) ) {
		$attr['srcset'] = yroc_webp_srcset( $attr['srcset'] );
	}
	return $attr;
}, 20 );

// Images inside post and page content.
add_filter( 'wp_content_img_tag', function ( $img ) {
	if ( is_admin() ) {
		return $img;
	}
	return preg_replace_callback( '/\s(src|srcset)="([^"]+)"/', function ( $m ) {
		$v = 'src' === $m[1] ? yroc_webp_url( $m[2] ) : yroc_webp_srcset( $m[2] );
		return ' ' . $m[1] . '="' . $v . '"';
	}, $img );
}, 20 );
