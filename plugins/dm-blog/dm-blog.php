<?php
/**
 * Plugin Name: Daniel Mallory Blog
 * Description: Site functionality for danielmallory.blog.
 * Version: 0.5.0
 * Author: Daniel Mallory
 * License: GPL-2.0-or-later
 * Text Domain: dm-blog
 */

defined( 'ABSPATH' ) || exit;

/**
 * Projects — the "Building" index.
 */
add_action(
	'init',
	function () {
		register_post_type(
			'project',
			array(
				'labels'              => array(
					'name'          => 'Projects',
					'singular_name' => 'Project',
				),
				'public'              => true,
				'show_in_rest'        => true,
				'exclude_from_search' => true,
				'menu_icon'           => 'dashicons-hammer',
				'supports'            => array( 'title', 'editor', 'excerpt' ),
				'has_archive'         => false,
				'rewrite'             => array( 'slug' => 'projects' ),
			)
		);
	}
);

/**
 * Projects live on the homepage index, and /about/ redirects to /#about.
 */
add_action(
	'template_redirect',
	function () {
		if ( is_singular( 'project' ) ) {
			wp_safe_redirect( home_url( '/#projects' ), 301 );
			exit;
		}

		if ( is_page( 'about' ) ) {
			wp_safe_redirect( home_url( '/#about' ), 301 );
			exit;
		}
	}
);

/**
 * Post meta for projects (GitHub repo path + short category tag).
 */
add_action(
	'init',
	function () {
		$auth = function () {
			return current_user_can( 'edit_posts' );
		};

		register_post_meta(
			'project',
			'dm_repo',
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => $auth,
			)
		);

		register_post_meta(
			'project',
			'dm_tag',
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => $auth,
			)
		);
	}
);

/**
 * Helper: zero-padded 1-based position of a published post within its post type.
 */
function dm_get_publish_position( $post_id, $post_type, $order = 'ASC' ) {
	static $cache = array();
	$key          = $post_type . ':' . $order;

	if ( ! isset( $cache[ $key ] ) ) {
		$cache[ $key ] = get_posts(
			array(
				'post_type'   => $post_type,
				'post_status' => 'publish',
				'orderby'     => 'date',
				'order'       => $order,
				'numberposts' => -1,
				'fields'      => 'ids',
			)
		);
	}

	$pos = array_search( (int) $post_id, $cache[ $key ], true );
	return false === $pos ? null : $pos + 1;
}

/**
 * Enhance project titles in the Building index:
 * - Prepend zero-padded row number (01, 02...)
 * - Link title directly to GitHub repo (opening in a new tab)
 * - Append right-aligned tag metadata for the tabular grid
 */
add_filter(
	'render_block_core/post-title',
	function ( $content, $block, $instance ) {
		$post_id = $instance->context['postId'] ?? 0;
		if ( ! $post_id || 'project' !== get_post_type( $post_id ) ) {
			return $content;
		}

		$pos  = dm_get_publish_position( $post_id, 'project', 'DESC' );
		$num  = $pos ? sprintf( '<span class="dm-row-num">%02d</span>', $pos ) : '';
		$repo = get_post_meta( $post_id, 'dm_repo', true );
		$tag  = get_post_meta( $post_id, 'dm_tag', true );

		if ( $repo && false === strpos( $content, '<a ' ) ) {
			$url     = esc_url( 'https://github.com/' . $repo );
			$content = preg_replace(
				'/(<h[1-6][^>]*>)(.*?)(<\/h[1-6]>)/s',
				'$1<a href="' . $url . '" target="_blank" rel="noopener">$2</a>$3',
				$content,
				1
			);
		}

		$tag_html = $tag ? sprintf( '<span class="dm-project-tag">%s</span>', esc_html( $tag ) ) : '';

		return $num . $content . $tag_html;
	},
	10,
	3
);

/**
 * In Writing index loops (front page & archive), prepend zero-padded issue number
 * before the post title.
 */
add_filter(
	'render_block_core/post-title',
	function ( $content, $block, $instance ) {
		if ( is_singular( 'post' ) ) {
			return $content;
		}

		$post_id = $instance->context['postId'] ?? 0;
		if ( ! $post_id || 'post' !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) ) {
			return $content;
		}

		$pos = dm_get_publish_position( $post_id, 'post', 'ASC' );
		if ( ! $pos ) {
			return $content;
		}

		return sprintf( '<span class="dm-row-num">%02d</span>', $pos ) . $content;
	},
	10,
	3
);

/**
 * Format post dates in index rows with a directional arrow.
 */
add_filter(
	'render_block_core/post-date',
	function ( $content, $block, $instance ) {
		$post_id = $instance->context['postId'] ?? 0;
		if ( ! $post_id || 'post' !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) ) {
			return $content;
		}

		if ( is_singular( 'post' ) ) {
			return $content;
		}

		return preg_replace( '/(<\/div>)$/', '<span class="dm-row-arrow" aria-hidden="true">&rarr;</span>$1', $content, 1 );
	},
	10,
	3
);

/**
 * Register dynamic blocks for the single-post Swiss poster layout
 * (giant issue number + ruled spec sidebar) and a Sidenote paragraph style.
 */
add_action(
	'init',
	function () {
		register_block_type(
			'dm/issue-number',
			array(
				'render_callback' => function () {
					$post_id = get_the_ID();
					if ( ! $post_id ) {
						return '';
					}

					$pos = dm_get_publish_position( $post_id, 'post', 'ASC' );
					$num = $pos ? sprintf( '%02d', $pos ) : '01';

					return sprintf(
						'<div class="dm-issue-block"><span class="dm-issue-label">Essay</span><span class="dm-issue-num">%s</span></div>',
						esc_html( $num )
					);
				},
			)
		);

		register_block_type(
			'dm/post-specs',
			array(
				'render_callback' => function () {
					$post_id = get_the_ID();
					if ( ! $post_id ) {
						return '';
					}

					$date  = get_the_date( 'Y.m.d', $post_id );
					$words = str_word_count( wp_strip_all_tags( get_post_field( 'post_content', $post_id ) ) );
					$mins  = max( 1, (int) ceil( $words / 220 ) );

					return sprintf(
						'<div class="dm-specs">' .
						'<div class="dm-spec-row"><span class="dm-spec-k">DATE</span><span class="dm-spec-sep" aria-hidden="true">/</span><span class="dm-spec-v">%s</span></div>' .
						'<div class="dm-spec-row"><span class="dm-spec-k">READ</span><span class="dm-spec-sep" aria-hidden="true">/</span><span class="dm-spec-v">%d MIN</span></div>' .
						'<div class="dm-spec-row"><span class="dm-spec-k">WORDS</span><span class="dm-spec-sep" aria-hidden="true">/</span><span class="dm-spec-v">%s</span></div>' .
						'<div class="dm-spec-row dm-spec-back"><a href="%s">&larr; BACK TO WRITING</a></div>' .
						'</div>',
						esc_html( $date ),
						(int) $mins,
						esc_html( number_format_i18n( $words ) ),
						esc_url( home_url( '/#writing' ) )
					);
				},
			)
		);

		if ( function_exists( 'register_block_style' ) ) {
			register_block_style(
				'core/paragraph',
				array(
					'name'  => 'sidenote',
					'label' => 'Sidenote',
				)
			);
		}
	}
);

/**
 * Serve /humans.txt with HTTP 200.
 */
add_action(
	'template_redirect',
	function () {
		$path = wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH );
		if ( '/humans.txt' !== untrailingslashit( $path ) ) {
			return;
		}

		status_header( 200 );
		header( 'Content-Type: text/plain; charset=utf-8' );
		echo "/* TEAM */\n";
		echo "Author: Daniel Mallory\n";
		echo "Role: Software engineer\n";
		echo "Site: https://danielmallory.blog\n";
		echo "\n/* SITE */\n";
		echo "Platform: WordPress (custom block theme)\n";
		echo "Type: Switzer, IBM Plex Mono\n";
		echo "Source: https://github.com/dmallory42/danielmallory-blog\n";
		exit;
	}
);

add_action(
	'wp_head',
	function () {
		printf( '<link rel="author" href="%s">' . "\n", esc_url( home_url( '/humans.txt' ) ) );
	}
);
