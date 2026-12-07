<?php
/**
 * Theme setup for danielmallory.
 */

add_action(
	'wp_enqueue_scripts',
	function () {
		// Inline style.css to avoid a render-blocking stylesheet round-trip.
		$css_path = get_stylesheet_directory() . '/style.css';
		if ( is_readable( $css_path ) ) {
			wp_register_style( 'danielmallory-style', false, array(), wp_get_theme()->get( 'Version' ) );
			wp_enqueue_style( 'danielmallory-style' );
			wp_add_inline_style( 'danielmallory-style', file_get_contents( $css_path ) );
		}

		wp_register_script( 'danielmallory-theme', false, array(), false, true );
		wp_enqueue_script( 'danielmallory-theme' );

		// LIGHT / DARK independent buttons in the top bar.
		wp_add_inline_script(
			'danielmallory-theme',
			"document.addEventListener('DOMContentLoaded',function(){" .
			"var btns=document.querySelectorAll('.dm-scheme-btn');if(!btns.length){return;}" .
			"var root=document.documentElement;" .
			"function sync(){var dark=root.classList.contains('dm-dark');" .
			"btns.forEach(function(b){var isDark=b.dataset.scheme==='dark';b.setAttribute('aria-pressed',(isDark===dark)?'true':'false');});" .
			"var m=document.querySelector('meta[name=\"theme-color\"]');" .
			"if(m){m.setAttribute('content',dark?'#0B0B0C':'#FFFFFF');}}" .
			"btns.forEach(function(b){b.addEventListener('click',function(){" .
			"var wantDark=b.dataset.scheme==='dark';" .
			"root.classList.toggle('dm-dark',wantDark);" .
			"try{localStorage.setItem('dm-scheme',wantDark?'dark':'light');}catch(e){}" .
			"sync();});});sync();});"
		);

		// Progressive marginalia: lift native WP Footnotes (and .is-style-sidenote
		// paragraphs) into the right rail on wide screens, falling back cleanly on mobile.
		wp_add_inline_script(
			'danielmallory-theme',
			"document.addEventListener('DOMContentLoaded',function(){" .
			"var body=document.querySelector('.dm-poster-body');" .
			"var content=document.querySelector('.dm-article-body');" .
			"var rail=document.querySelector('.dm-marginalia');" .
			"if(!body||!content||!rail){return;}" .
			"var fnList=content.querySelector('ol.wp-block-footnotes');" .
			"var sidenotes=Array.prototype.slice.call(content.querySelectorAll('p.is-style-sidenote'));" .
			"var items=[];" .
			"if(fnList){Array.prototype.slice.call(fnList.children).forEach(function(li,i){" .
			"var id=li.id;var ref=id?content.querySelector('sup[data-fn=\"'+id+'\"]'):null;" .
			"var clone=li.cloneNode(true);var back=clone.querySelector('a[href^=\"#\"]:last-child');if(back&&back.textContent.indexOf('\\u21a9')!==-1){back.remove();}" .
			"items.push({num:String(i+1).padStart(2,'0'),html:clone.innerHTML.trim(),anchor:ref?ref.closest('p,li,blockquote,h2,h3')||ref:null});});}" .
			"sidenotes.forEach(function(p,i){items.push({num:String(items.length+1).padStart(2,'0'),html:p.innerHTML.trim(),anchor:p.previousElementSibling||p,el:p});});" .
			"if(!items.length){return;}" .
			"function layout(){" .
			"var wide=window.innerWidth>=1120;" .
			"body.classList.toggle('has-marginalia',wide);" .
			"rail.hidden=!wide;" .
			"if(fnList){fnList.hidden=wide;}" .
			"sidenotes.forEach(function(p){p.hidden=wide;});" .
			"if(!wide){return;}" .
			"rail.innerHTML='';" .
			"var railTop=rail.getBoundingClientRect().top+window.scrollY;" .
			"var minY=0;" .
			"items.forEach(function(it){" .
			"var note=document.createElement('div');note.className='dm-margin-note';" .
			"note.innerHTML='<span class=\"dm-margin-num\">['+it.num+']</span> '+it.html;" .
			"rail.appendChild(note);" .
			"var targetY=it.anchor?(it.anchor.getBoundingClientRect().top+window.scrollY-railTop):minY;" .
			"var y=Math.max(minY,targetY);" .
			"note.style.top=y+'px';" .
			"minY=y+note.offsetHeight+16;});}" .
			"layout();window.addEventListener('resize',layout);});"
		);
	}
);

// Disable Jetpack Carousel completely (runs at init, before is_front_page() exists).
add_filter( 'jp_carousel_maybe_disable', '__return_true' );
add_filter( 'wpl_is_likes_visible', '__return_false' );

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_dequeue_style( 'gravatar-enhanced-patterns-view' );
		wp_dequeue_style( 'jetpack_likes' );
		wp_dequeue_script( 'tiled-gallery' );
		wp_dequeue_style( 'tiled-gallery' );
	},
	100
);

// Preload primary fonts so Switzer and IBM Plex Mono paint without a discovery waterfall.
add_action(
	'wp_head',
	function () {
		$fonts = array(
			'assets/fonts/switzer-variable.woff2',
			'assets/fonts/ibm-plex-mono-400.woff2',
		);
		foreach ( $fonts as $font ) {
			printf(
				'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
				esc_url( get_theme_file_uri( $font ) )
			);
		}
	},
	2
);

// Drop unused third-party dns-prefetch / preconnect hints.
add_filter(
	'wp_resource_hints',
	function ( $urls ) {
		$drop = array(
			'gravatar.com',
			'i0.wp.com',
			'c0.wp.com',
			'widgets.wp.com',
			'jetpack.wordpress.com',
			'public-api.wordpress.com',
		);

		return array_values(
			array_filter(
				$urls,
				function ( $url ) use ( $drop ) {
					$href = is_array( $url ) ? ( $url['href'] ?? '' ) : (string) $url;
					foreach ( $drop as $domain ) {
						if ( false !== strpos( $href, $domain ) ) {
							return false;
						}
					}
					return true;
				}
			)
		);
	},
	99
);

// Modern browsers render emoji natively.
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );

// Tint browser chrome and restore saved (or OS-preferred) dark mode before first paint.
add_action(
	'wp_head',
	function () {
		echo '<meta name="theme-color" content="#FFFFFF">' . "\n";
		echo "<script>(function(){try{var s=localStorage.getItem('dm-scheme');var dark=s==='dark'||(!s&&window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches);if(dark){document.documentElement.classList.add('dm-dark');var m=document.querySelector('meta[name=\"theme-color\"]');if(m){m.setAttribute('content','#0B0B0C');}}}catch(e){}})();</script>" . "\n";
	},
	1
);

// Favicon: the spiral. SVG for modern browsers, PNG fallbacks for the rest.
add_action(
	'wp_head',
	function () {
		printf( '<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_url( get_theme_file_uri( 'assets/favicon.svg' ) ) );
		printf( '<link rel="icon" href="%s" type="image/png" sizes="32x32">' . "\n", esc_url( get_theme_file_uri( 'assets/favicon-32.png' ) ) );
		printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( get_theme_file_uri( 'assets/apple-touch-icon.png' ) ) );
	},
	4
);

// Open Graph and meta description tags.
add_action(
	'wp_head',
	function () {
		$title = is_singular() ? get_the_title() : get_bloginfo( 'name' );
		$url   = is_singular() ? get_permalink() : home_url( '/' );
		$type  = is_singular( 'post' ) ? 'article' : 'website';
		$desc  = is_singular() ? get_the_excerpt() : get_bloginfo( 'description' );

		if ( ! $desc ) {
			$desc = "Hi, I'm Dan. I work on WooPayments to help make selling online open to everyone.";
		}

		$clean_desc = wp_strip_all_tags( $desc );

		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $clean_desc ) );
		printf( '<meta property="og:site_name" content="%s">' . "\n", esc_attr( get_bloginfo( 'name' ) ) );
		printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $title ) );
		printf( '<meta property="og:type" content="%s">' . "\n", esc_attr( $type ) );
		printf( '<meta property="og:url" content="%s">' . "\n", esc_url( $url ) );
		printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $clean_desc ) );
		printf( '<meta property="og:image" content="%s">' . "\n", esc_url( get_theme_file_uri( 'assets/og-card.png' ) ) );
		echo '<meta property="og:image:width" content="1200">' . "\n";
		echo '<meta property="og:image:height" content="630">' . "\n";
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	},
	5
);

// The theme prints its own Open Graph tags; stop Jetpack duplicating them.
add_filter( 'jetpack_enable_open_graph', '__return_false' );

// Links off the site open in a new tab.
add_filter(
	'the_content',
	function ( $content ) {
		if ( ! class_exists( 'WP_HTML_Tag_Processor' ) || false === strpos( $content, '<a' ) ) {
			return $content;
		}

		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		$tags = new WP_HTML_Tag_Processor( $content );

		while ( $tags->next_tag( 'a' ) ) {
			$href = $tags->get_attribute( 'href' );
			if ( ! is_string( $href ) ) {
				continue;
			}

			$link_host = wp_parse_url( $href, PHP_URL_HOST );
			if ( ! $link_host || $link_host === $host ) {
				continue;
			}

			$rel = (string) $tags->get_attribute( 'rel' );
			if ( false === strpos( $rel, 'noopener' ) ) {
				$rel = trim( $rel . ' noopener' );
			}

			$tags->set_attribute( 'target', '_blank' );
			$tags->set_attribute( 'rel', $rel );
		}

		return $tags->get_updated_html();
	}
);

// Source pointer.
add_action(
	'wp_head',
	function () {
		echo "<!-- source: https://github.com/dmallory42/danielmallory-blog -->\n";
	},
	2
);
