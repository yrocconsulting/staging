<?php
/**
 * Share buttons on blog posts: LinkedIn, Facebook, X, email and copy link, plus the phone's own share
 * sheet where the browser has one. Plain share links (no third-party scripts or tracking pixels).
 * Added under the post date (compact) and after the article (with a heading), through render_block so it
 * works even if the single template is edited in the Site Editor.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function yroc_share_bar( $variant = 'end' ) {
	$post = get_post();
	if ( ! $post ) {
		return '';
	}
	$url   = get_permalink( $post );
	$title = html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' );
	$u     = rawurlencode( $url );
	$t     = rawurlencode( $title );

	$icons = array(
		'linkedin' => '<path d="M20.45 20.45h-3.56v-5.57c0-1.33-.02-3.04-1.85-3.04-1.85 0-2.14 1.45-2.14 2.94v5.67H9.35V9h3.41v1.56h.05c.48-.9 1.64-1.85 3.37-1.85 3.6 0 4.27 2.37 4.27 5.46v6.28zM5.34 7.43a2.06 2.06 0 1 1 0-4.13 2.06 2.06 0 0 1 0 4.13zM7.12 20.45H3.56V9h3.56v11.45zM22.22 0H1.77C.79 0 0 .77 0 1.73v20.54C0 23.23.79 24 1.77 24h20.45c.98 0 1.78-.77 1.78-1.73V1.73C24 .77 23.2 0 22.22 0z"/>',
		'facebook' => '<path d="M24 12.07C24 5.4 18.63 0 12 0S0 5.4 0 12.07C0 18.1 4.39 23.1 10.13 24v-8.44H7.08v-3.49h3.05V9.41c0-3.02 1.79-4.69 4.53-4.69 1.31 0 2.68.24 2.68.24v2.97h-1.51c-1.49 0-1.96.93-1.96 1.89v2.26h3.33l-.53 3.49h-2.8V24C19.61 23.1 24 18.1 24 12.07z"/>',
		'x'        => '<path d="M18.24 2.25h3.31l-7.23 8.26 8.5 11.24h-6.66l-5.21-6.82-5.97 6.82H1.67l7.73-8.84L1.25 2.25h6.83l4.71 6.23 5.45-6.23zm-1.16 17.52h1.83L7.08 4.13H5.12l11.96 15.64z"/>',
		'email'    => '<path d="M2 4h20a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2zm0 2v.4l10 6.25L22 6.4V6H2zm20 2.75-9.47 5.92a1 1 0 0 1-1.06 0L2 8.75V18h20V8.75z"/>',
		'link'     => '<path d="M10.6 13.4a1 1 0 0 1 0-1.4l3.5-3.5a1 1 0 1 1 1.4 1.4L12 13.4a1 1 0 0 1-1.4 0zm-2.8 6.4a4.5 4.5 0 0 1-3.18-7.68l2.12-2.12a1 1 0 0 1 1.42 1.42l-2.13 2.12a2.5 2.5 0 0 0 3.54 3.54l2.12-2.13a1 1 0 0 1 1.42 1.42l-2.12 2.12a4.48 4.48 0 0 1-3.19 1.31zm8.6-6.47a1 1 0 0 1-.7-1.71l2.12-2.12a2.5 2.5 0 0 0-3.54-3.54l-2.12 2.13a1 1 0 1 1-1.42-1.42l2.12-2.12a4.5 4.5 0 0 1 6.37 6.37l-2.13 2.12a1 1 0 0 1-.7.29z"/>',
		'share'    => '<path d="M18 16.08c-.76 0-1.44.3-1.96.77L8.91 12.7c.05-.23.09-.46.09-.7s-.04-.47-.09-.7l7.05-4.11A2.99 2.99 0 0 0 21 5a3 3 0 1 0-5.91.7L8.04 9.81A3 3 0 0 0 3 12a3 3 0 0 0 5.04 2.19l7.12 4.16c-.05.21-.08.43-.08.65A2.92 2.92 0 1 0 18 16.08z"/>',
	);
	$svg = function ( $k ) use ( $icons ) {
		return '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false" fill="currentColor">' . $icons[ $k ] . '</svg>';
	};

	$links = array(
		array( 'linkedin', 'LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url=' . $u ),
		array( 'facebook', 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . $u ),
		array( 'x', 'X', 'https://x.com/intent/post?url=' . $u . '&text=' . $t ),
		array( 'email', 'Email', 'mailto:?subject=' . $t . '&body=' . rawurlencode( $title . "\n\n" . $url ) ),
	);

	$label = 'end' === $variant ? 'Share this article' : 'Share';
	$out   = '<div class="yr-share yr-share--' . esc_attr( $variant ) . '" data-yr-share data-url="' . esc_url( $url ) . '" data-title="' . esc_attr( $title ) . '">';
	$out  .= '<span class="yr-share__label">' . esc_html( $label ) . '</span><ul class="yr-share__list">';
	foreach ( $links as $l ) {
		$external = 'email' !== $l[0];
		$out     .= sprintf(
			'<li><a class="yr-share__btn yr-share__btn--%1$s" href="%2$s"%3$s aria-label="%4$s">%5$s</a></li>',
			esc_attr( $l[0] ),
			esc_url( $l[2], array( 'https', 'mailto' ) ),
			$external ? ' target="_blank" rel="noopener noreferrer"' : '',
			esc_attr( 'email' === $l[0] ? 'Share by email' : 'Share on ' . $l[1] ),
			$svg( $l[0] )
		);
	}
	$out .= '<li><button type="button" class="yr-share__btn yr-share__btn--copy" data-yr-copy aria-label="Copy link">' . $svg( 'link' ) . '</button></li>';
	$out .= '<li hidden><button type="button" class="yr-share__btn yr-share__btn--native" data-yr-native aria-label="More ways to share">' . $svg( 'share' ) . '</button></li>';
	$out .= '</ul><span class="yr-share__status" role="status" aria-live="polite"></span></div>';
	return $out;
}

add_filter( 'render_block', function ( $html, $block ) {
	static $top_done = false;
	if ( is_admin() || ! is_singular( 'post' ) ) {
		return $html;
	}
	if ( 'core/post-date' === $block['blockName'] && ! $top_done && get_the_ID() === get_queried_object_id() ) {
		$top_done = true;
		return $html . yroc_share_bar( 'top' );
	}
	if ( 'core/post-content' === $block['blockName'] && get_the_ID() === get_queried_object_id() ) {
		return $html . yroc_share_bar( 'end' );
	}
	return $html;
}, 10, 2 );
