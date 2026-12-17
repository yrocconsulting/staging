<?php
/**
 * Client checklists at yrocconsulting.com/checklists/<token>/ (for example a website launch punch list).
 * Anyone with the link can tick items, add notes and add items; there is no login. Private: noindex, never cached,
 * no referrer. Each checklist is stored in the option yroc_checklist_<slug>; its link is listed under
 * Tools > Client checklists in wp-admin. Checklists are created (import) and reshaped (update) through endpoints that
 * need a key whose SHA-256 is YROC_CHECKLIST_IMPORT_HASH (the key itself is never stored in the code or the repo).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const YROC_CHECKLIST_IMPORT_HASH = '188d3c6cbd1c62f5fbe937d32a8f71125682b1ef5ab6f14ee1d5c7d0d7dcd567';
const YROC_CHECKLIST_MAX_ITEMS   = 400;

function yroc_checklist_index() {
	$i = get_option( 'yroc_checklist_index', array() );
	return is_array( $i ) ? $i : array();
}

function yroc_checklist_by_token( $token ) {
	if ( ! is_string( $token ) || ! preg_match( '/^[A-Za-z0-9]{32}$/', $token ) ) {
		return null;
	}
	$index = yroc_checklist_index();
	foreach ( $index as $tok => $slug ) {
		if ( hash_equals( (string) $tok, $token ) ) {
			$c = get_option( 'yroc_checklist_' . $slug );
			return is_array( $c ) ? $c : null;
		}
	}
	return null;
}

function yroc_checklist_save( $c ) {
	$c['updated'] = gmdate( 'c' );
	update_option( 'yroc_checklist_' . $c['slug'], $c, false );
}

function yroc_checklist_url( $c ) {
	return home_url( '/checklists/' . $c['token'] . '/' );
}

function yroc_checklist_public( $c ) {
	return array(
		'heading' => $c['heading'],
		'lede'    => $c['lede'],
		'keynote' => $c['keynote'],
		'owners'  => $c['owners'],
		'groups'  => $c['groups'],
		'items'   => array_values( $c['items'] ),
		'updated' => $c['updated'] ?? '',
	);
}

function yroc_checklist_clean_item( $it, $c ) {
	$groups = wp_list_pluck( $c['groups'], 'id' );
	$out    = array(
		'id'       => preg_replace( '/[^A-Za-z0-9_-]/', '', (string) ( $it['id'] ?? '' ) ),
		'group'    => in_array( $it['group'] ?? '', $groups, true ) ? $it['group'] : $groups[0],
		'owner'    => in_array( $it['owner'] ?? '', $c['owners'], true ) ? $it['owner'] : $c['owners'][0],
		'priority' => in_array( $it['priority'] ?? '', array( 'blocker', 'launch', 'later', 'phase2' ), true ) ? $it['priority'] : 'launch',
		'title'    => mb_substr( sanitize_text_field( (string) ( $it['title'] ?? '' ) ), 0, 200 ),
		'detail'   => mb_substr( sanitize_textarea_field( (string) ( $it['detail'] ?? '' ) ), 0, 1000 ),
		'done'     => ! empty( $it['done'] ),
		'doneAt'   => preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $it['doneAt'] ?? '' ) ) ? $it['doneAt'] : '',
		'note'     => mb_substr( sanitize_textarea_field( (string) ( $it['note'] ?? '' ) ), 0, 2000 ),
		'order'    => (int) ( $it['order'] ?? 0 ),
	);
	return $out;
}

/* ---------- Routing ---------- */

add_action( 'init', function () {
	add_rewrite_rule( '^checklists/([A-Za-z0-9]{32})/?$', 'index.php?yroc_checklist=$matches[1]', 'top' );
	if ( get_option( 'yroc_checklists_rewrite' ) !== '1' ) {
		flush_rewrite_rules( false );
		update_option( 'yroc_checklists_rewrite', '1' );
	}
} );

add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'yroc_checklist';
	return $vars;
} );

add_action( 'template_redirect', function () {
	$token = get_query_var( 'yroc_checklist' );
	if ( ! $token ) {
		return;
	}
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	nocache_headers();
	header( 'X-Robots-Tag: noindex, nofollow' );
	header( 'Referrer-Policy: no-referrer' );
	header( 'Content-Type: text/html; charset=utf-8' );
	$c = yroc_checklist_by_token( $token );
	if ( ! $c ) {
		status_header( 404 );
		echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>Checklist not available</title>'
			. '<style>body{margin:0;min-height:100vh;display:grid;place-items:center;font-family:Inter,ui-sans-serif,system-ui,sans-serif;background:#F6F7F9;color:#0B1220;padding:16px}main{max-width:460px;text-align:center}h1{font-size:1.5rem;margin:0 0 .5rem}p{color:#6B7585;line-height:1.6}a{color:#3F8F1C}</style></head>'
			. '<body><main><h1>This checklist isn&rsquo;t available</h1><p>The link may have changed. Please ask your Yroc contact for the current link, or <a href="' . esc_url( home_url( '/contact/' ) ) . '">contact us</a>.</p></main></body></html>';
		exit;
	}
	status_header( 200 );
	$api = rest_url( 'yroc/v1/checklists/' . $c['token'] );
	include __DIR__ . '/client-checklist-page.php';
	exit;
}, 0 );

/* ---------- REST API ---------- */

add_action( 'rest_api_init', function () {
	register_rest_route( 'yroc/v1', '/checklists/(?P<token>[A-Za-z0-9]{32})', array(
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => function ( WP_REST_Request $r ) {
				$c = yroc_checklist_by_token( $r['token'] );
				if ( ! $c ) {
					return new WP_Error( 'not_found', 'Not found', array( 'status' => 404 ) );
				}
				$res = new WP_REST_Response( yroc_checklist_public( $c ) );
				$res->header( 'Cache-Control', 'no-store, max-age=0' );
				$res->header( 'X-Robots-Tag', 'noindex, nofollow' );
				return $res;
			},
		),
		array(
			'methods'             => 'POST',
			'permission_callback' => '__return_true',
			'callback'            => function ( WP_REST_Request $r ) {
				$c = yroc_checklist_by_token( $r['token'] );
				if ( ! $c ) {
					return new WP_Error( 'not_found', 'Not found', array( 'status' => 404 ) );
				}
				$p      = $r->get_json_params();
				$action = $p['action'] ?? '';
				$id     = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) ( $p['id'] ?? '' ) );
				if ( 'done' === $action || 'note' === $action ) {
					if ( ! isset( $c['items'][ $id ] ) ) {
						return new WP_Error( 'no_item', 'No such item', array( 'status' => 404 ) );
					}
					if ( 'done' === $action ) {
						$c['items'][ $id ]['done']   = ! empty( $p['done'] );
						$c['items'][ $id ]['doneAt'] = $c['items'][ $id ]['done'] ? wp_date( 'Y-m-d' ) : '';
					} else {
						$c['items'][ $id ]['note'] = mb_substr( sanitize_textarea_field( (string) ( $p['note'] ?? '' ) ), 0, 2000 );
					}
				} elseif ( 'add' === $action ) {
					if ( count( $c['items'] ) >= YROC_CHECKLIST_MAX_ITEMS ) {
						return new WP_Error( 'full', 'This checklist is full', array( 'status' => 400 ) );
					}
					$title = trim( sanitize_text_field( (string) ( $p['title'] ?? '' ) ) );
					if ( '' === $title ) {
						return new WP_Error( 'empty', 'Title required', array( 'status' => 400 ) );
					}
					$group = (string) ( $p['group'] ?? '' );
					$max   = 0;
					foreach ( $c['items'] as $it ) {
						if ( $it['group'] === $group ) {
							$max = max( $max, (int) $it['order'] );
						}
					}
					$new                        = yroc_checklist_clean_item( array( 'id' => 'x' . wp_generate_password( 10, false, false ), 'group' => $group, 'owner' => $p['owner'] ?? '', 'priority' => 'launch', 'title' => $title, 'order' => $max + 1 ), $c );
					$c['items'][ $new['id'] ] = $new;
				} else {
					return new WP_Error( 'bad_action', 'Unknown action', array( 'status' => 400 ) );
				}
				yroc_checklist_save( $c );
				$res = new WP_REST_Response( yroc_checklist_public( $c ) );
				$res->header( 'Cache-Control', 'no-store, max-age=0' );
				return $res;
			},
		),
	) );

	// Reshape an existing checklist: replace its texts, owners and sections, reorder or remove items, and drop items whose owner or section is gone.
	register_rest_route( 'yroc/v1', '/checklists/update', array(
		'methods'             => 'POST',
		'permission_callback' => function ( WP_REST_Request $r ) {
			$key = (string) ( $r->get_json_params()['key'] ?? '' );
			return '' !== $key && hash_equals( YROC_CHECKLIST_IMPORT_HASH, hash( 'sha256', $key ) );
		},
		'callback'            => function ( WP_REST_Request $r ) {
			$p = $r->get_json_params();
			$c = get_option( 'yroc_checklist_' . sanitize_key( (string) ( $p['slug'] ?? '' ) ) );
			if ( ! is_array( $c ) ) {
				return new WP_Error( 'not_found', 'No such checklist', array( 'status' => 404 ) );
			}
			foreach ( array( 'title', 'heading' ) as $f ) {
				if ( isset( $p[ $f ] ) ) {
					$c[ $f ] = sanitize_text_field( (string) $p[ $f ] );
				}
			}
			foreach ( array( 'lede', 'keynote' ) as $f ) {
				if ( isset( $p[ $f ] ) ) {
					$c[ $f ] = sanitize_textarea_field( (string) $p[ $f ] );
				}
			}
			if ( isset( $p['owners'] ) ) {
				$owners = array_values( array_filter( array_map( 'sanitize_text_field', (array) $p['owners'] ) ) );
				if ( $owners ) {
					$c['owners'] = $owners;
				}
			}
			if ( isset( $p['groups'] ) && is_array( $p['groups'] ) && $p['groups'] ) {
				$c['groups'] = array();
				foreach ( $p['groups'] as $g ) {
					$c['groups'][] = array(
						'id'    => sanitize_key( (string) ( $g['id'] ?? '' ) ),
						'n'     => sanitize_text_field( (string) ( $g['n'] ?? '' ) ),
						'o'     => sanitize_text_field( (string) ( $g['o'] ?? $c['owners'][0] ) ),
						'p'     => sanitize_text_field( (string) ( $g['p'] ?? '' ) ),
						'phase' => '',
						'p2'    => ! empty( $g['p2'] ),
					);
				}
			}
			foreach ( (array) ( $p['item_patches'] ?? array() ) as $patch ) {
				$id = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) ( $patch['id'] ?? '' ) );
				if ( ! isset( $c['items'][ $id ] ) ) {
					continue;
				}
				if ( isset( $patch['group'] ) ) {
					$c['items'][ $id ]['group'] = sanitize_key( (string) $patch['group'] );
				}
				if ( isset( $patch['order'] ) ) {
					$c['items'][ $id ]['order'] = (int) $patch['order'];
				}
				if ( isset( $patch['priority'] ) && in_array( $patch['priority'], array( 'blocker', 'launch', 'later', 'phase2' ), true ) ) {
					$c['items'][ $id ]['priority'] = $patch['priority'];
				}
			}
			foreach ( (array) ( $p['remove_ids'] ?? array() ) as $rid ) {
				unset( $c['items'][ preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $rid ) ] );
			}
			if ( isset( $p['keep_groups'] ) ) {
				$keep        = array_map( 'sanitize_key', (array) $p['keep_groups'] );
				$c['groups'] = array_values( array_filter( $c['groups'], function ( $g ) use ( $keep ) {
					return in_array( $g['id'], $keep, true );
				} ) );
			}
			$groups     = wp_list_pluck( $c['groups'], 'id' );
			$before     = count( $c['items'] );
			$c['items'] = array_filter( $c['items'], function ( $i ) use ( $c, $groups ) {
				return in_array( $i['owner'], $c['owners'], true ) && in_array( $i['group'], $groups, true );
			} );
			yroc_checklist_save( $c );
			return array( 'url' => yroc_checklist_url( $c ), 'items' => count( $c['items'] ), 'removed' => $before - count( $c['items'] ) );
		},
	) );

	// One-time creation of a checklist. Needs the import key; refuses to overwrite an existing checklist.
	register_rest_route( 'yroc/v1', '/checklists/import', array(
		'methods'             => 'POST',
		'permission_callback' => function ( WP_REST_Request $r ) {
			$key = (string) ( $r->get_json_params()['key'] ?? '' );
			return '' !== $key && hash_equals( YROC_CHECKLIST_IMPORT_HASH, hash( 'sha256', $key ) );
		},
		'callback'            => function ( WP_REST_Request $r ) {
			$p    = $r->get_json_params();
			$slug = sanitize_key( (string) ( $p['slug'] ?? '' ) );
			if ( '' === $slug || get_option( 'yroc_checklist_' . $slug ) ) {
				return new WP_Error( 'exists', 'Missing slug or checklist already exists', array( 'status' => 409 ) );
			}
			$owners = array_values( array_filter( array_map( 'sanitize_text_field', (array) ( $p['owners'] ?? array() ) ) ) );
			$groups = array();
			foreach ( (array) ( $p['groups'] ?? array() ) as $g ) {
				$groups[] = array(
					'id'    => sanitize_key( (string) ( $g['id'] ?? '' ) ),
					'n'     => sanitize_text_field( (string) ( $g['n'] ?? '' ) ),
					'o'     => in_array( $g['o'] ?? '', $owners, true ) ? $g['o'] : ( $owners[0] ?? '' ),
					'p'     => sanitize_text_field( (string) ( $g['p'] ?? '' ) ),
					'phase' => sanitize_text_field( (string) ( $g['phase'] ?? '' ) ),
					'p2'    => ! empty( $g['p2'] ),
				);
			}
			if ( ! $owners || ! $groups ) {
				return new WP_Error( 'invalid', 'Owners and groups are required', array( 'status' => 400 ) );
			}
			$c = array(
				'slug'    => $slug,
				'token'   => wp_generate_password( 32, false, false ),
				'title'   => sanitize_text_field( (string) ( $p['title'] ?? $slug ) ),
				'heading' => sanitize_text_field( (string) ( $p['heading'] ?? '' ) ),
				'lede'    => sanitize_textarea_field( (string) ( $p['lede'] ?? '' ) ),
				'keynote' => sanitize_textarea_field( (string) ( $p['keynote'] ?? '' ) ),
				'owners'  => $owners,
				'groups'  => $groups,
				'items'   => array(),
				'created' => gmdate( 'c' ),
			);
			foreach ( array_slice( (array) ( $p['items'] ?? array() ), 0, YROC_CHECKLIST_MAX_ITEMS ) as $it ) {
				$clean = yroc_checklist_clean_item( (array) $it, $c );
				if ( '' !== $clean['id'] && '' !== $clean['title'] ) {
					$c['items'][ $clean['id'] ] = $clean;
				}
			}
			yroc_checklist_save( $c );
			$index                = yroc_checklist_index();
			$index[ $c['token'] ] = $slug;
			update_option( 'yroc_checklist_index', $index, false );
			return array( 'url' => yroc_checklist_url( $c ), 'items' => count( $c['items'] ) );
		},
	) );
} );

/* ---------- wp-admin: Tools > Client checklists ---------- */

add_action( 'admin_menu', function () {
	add_management_page( 'Client checklists', 'Client checklists', 'manage_options', 'yroc-checklists', function () {
		echo '<div class="wrap"><h1>Client checklists</h1><p>Anyone with a link can view and update that checklist, so share it only with the client.</p><table class="widefat striped"><thead><tr><th>Checklist</th><th>Progress</th><th>Last change</th><th>Link</th></tr></thead><tbody>';
		$rows = 0;
		foreach ( yroc_checklist_index() as $slug ) {
			$c = get_option( 'yroc_checklist_' . $slug );
			if ( ! is_array( $c ) ) {
				continue;
			}
			$rows++;
			$done = count( array_filter( $c['items'], function ( $i ) {
				return ! empty( $i['done'] );
			} ) );
			$url  = yroc_checklist_url( $c );
			printf( '<tr><td>%s</td><td>%d of %d done</td><td>%s</td><td><a href="%s" target="_blank" rel="noopener">%s</a></td></tr>', esc_html( $c['title'] ), (int) $done, count( $c['items'] ), esc_html( $c['updated'] ?? '' ), esc_url( $url ), esc_html( $url ) );
		}
		if ( ! $rows ) {
			echo '<tr><td colspan="4">No checklists yet.</td></tr>';
		}
		echo '</tbody></table></div>';
	} );
} );
