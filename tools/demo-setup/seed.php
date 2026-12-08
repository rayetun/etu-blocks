<?php
/**
 * Seed content for the WordPress.org Live Preview (WordPress Playground).
 *
 * This file is NOT shipped in the plugin zip (/tools is distignored).
 * It is embedded verbatim into .wordpress-org/blueprints/blueprint.json by tools/build-blueprint.php,
 * so keep it a real, lintable PHP file and regenerate the blueprint after editing:
 *
 *     php tools/build-blueprint.php
 *
 * What it builds: one landing page, set as the front page, made only from Etu Blocks
 * blocks plus core Group / Columns / Heading / Paragraph / Spacer for layout. The page
 * is about Etu Blocks itself, so a visitor reads why it exists while using the blocks.
 * Sections that need sample content (pricing, countdown) say so on screen.
 *
 * Rules this file follows (see the wp-plugin-directory-guidelines skill):
 * - Guarded and idempotent: a fatal here breaks the whole preview.
 * - Photos are CC0 from the WordPress Photo Directory, downloaded at setup time
 *   (the blueprint enables networking). Any failed download falls back to
 *   generated artwork, so the page always builds.
 * - Core block markup is written exactly as the editor saves it, so opening the
 *   page in the editor shows no "invalid block" warnings.
 *
 * The same file also builds the public demo site (etu-blocks.rayetun.com): the
 * one-off setup plugin in tools/demo-setup defines ETUBLOCKS_DEMO_PUBLIC and
 * includes it. In that mode visitors are not logged in, so "Edit this page"
 * becomes "Try it in the editor", pointing at the WordPress.org Live Preview.
 *
 * @package Etublocks
 */

// Playground runs this file on its own, outside any WordPress request.
if ( ! defined( 'ABSPATH' ) ) {
	require_once '/wordpress/wp-load.php';
}

// Idempotent: Playground may run steps more than once.
if ( get_option( 'etublocks_preview_seeded' ) ) {
	return;
}

// Guard on our own code: never fatal if the plugin failed to load.
if ( ! class_exists( '\Etublocks\CSS_Generator' ) || ! function_exists( 'wp_insert_post' ) ) {
	return;
}

// Act as the site admin, so saving the page keeps its markup as written instead
// of running it through the kses filter applied to users without unfiltered_html.
if ( ! current_user_can( 'unfiltered_html' ) ) {
	$etublocks_admin = get_user_by( 'login', 'admin' );
	wp_set_current_user( $etublocks_admin ? (int) $etublocks_admin->ID : 1 );
}

// Public demo site (see the file header) or the Live Preview sandbox.
$etublocks_public  = defined( 'ETUBLOCKS_DEMO_PUBLIC' ) && ETUBLOCKS_DEMO_PUBLIC;
$etublocks_try_url = 'https://wordpress.org/plugins/etu-blocks/?preview=1';

/* -------------------------------------------------------------------------
 * Brand tokens (from the plugin icon and banner).
 * ---------------------------------------------------------------------- */
const ETUBLOCKS_DEMO_ACCENT = '#635bff';
const ETUBLOCKS_DEMO_LIGHT  = '#7b74ff';
const ETUBLOCKS_DEMO_INK    = '#0f0c29';
const ETUBLOCKS_DEMO_TEXT   = '#475069';
const ETUBLOCKS_DEMO_MUTED  = '#c7c4f0';
const ETUBLOCKS_DEMO_TINT   = '#f6f5ff';

/* -------------------------------------------------------------------------
 * Hero background: a small SVG "aurora" in the brand colours, written to
 * uploads. No network, no image library, crisp at any size.
 * ---------------------------------------------------------------------- */
$etublocks_hero_url = '';
$etublocks_uploads  = wp_upload_dir();
if ( empty( $etublocks_uploads['error'] ) ) {
	$etublocks_dir = trailingslashit( $etublocks_uploads['basedir'] ) . 'etu-blocks-demo';
	if ( wp_mkdir_p( $etublocks_dir ) ) {
		$etublocks_svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1600 900" preserveAspectRatio="xMidYMid slice">'
			. '<defs>'
			. '<radialGradient id="a" cx="18%" cy="8%" r="62%"><stop offset="0" stop-color="#635bff" stop-opacity=".75"/><stop offset="1" stop-color="#635bff" stop-opacity="0"/></radialGradient>'
			. '<radialGradient id="b" cx="92%" cy="30%" r="55%"><stop offset="0" stop-color="#a855f7" stop-opacity=".45"/><stop offset="1" stop-color="#a855f7" stop-opacity="0"/></radialGradient>'
			. '<radialGradient id="c" cx="55%" cy="115%" r="60%"><stop offset="0" stop-color="#22d3ee" stop-opacity=".22"/><stop offset="1" stop-color="#22d3ee" stop-opacity="0"/></radialGradient>'
			. '<pattern id="g" width="56" height="56" patternUnits="userSpaceOnUse"><path d="M56 0H0V56" fill="none" stroke="#ffffff" stroke-opacity=".06"/></pattern>'
			. '<linearGradient id="f" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff" stop-opacity="1"/><stop offset=".85" stop-color="#fff" stop-opacity="0"/></linearGradient>'
			. '<mask id="m"><rect width="1600" height="900" fill="url(#f)"/></mask>'
			. '</defs>'
			. '<rect width="1600" height="900" fill="#0f0c29"/>'
			. '<rect width="1600" height="900" fill="url(#a)"/>'
			. '<rect width="1600" height="900" fill="url(#b)"/>'
			. '<rect width="1600" height="900" fill="url(#c)"/>'
			. '<rect width="1600" height="900" fill="url(#g)" mask="url(#m)"/>'
			. '</svg>';
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Playground seed, not plugin code.
		if ( false !== @file_put_contents( $etublocks_dir . '/hero.svg', $etublocks_svg ) ) {
			$etublocks_hero_url = set_url_scheme( trailingslashit( $etublocks_uploads['baseurl'] ) . 'etu-blocks-demo/hero.svg', 'https' );
		}
	}
}

/* -------------------------------------------------------------------------
 * Markup helpers.
 * ---------------------------------------------------------------------- */

/**
 * JSON for a block comment, with slashes and unicode kept readable like the editor.
 *
 * @param array $attrs Attributes.
 * @return string
 */
function etublocks_demo_json( array $attrs ) {
	// Core's serializer escapes <, >, &, " and -- inside the comment, exactly like
	// the editor does. Plain JSON would let HTML in an attribute (Tabs content)
	// break out of the block comment.
	if ( function_exists( 'serialize_block_attributes' ) ) {
		return serialize_block_attributes( $attrs );
	}
	return wp_json_encode( $attrs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT );
}

/**
 * A self-closing dynamic Etu Blocks block.
 *
 * @param string $name  Block name without the etu/ prefix.
 * @param array  $attrs Attributes.
 * @return string
 */
function etublocks_demo_block( $name, array $attrs ) {
	return '<!-- wp:etu/' . $name . ' ' . etublocks_demo_json( $attrs ) . " /-->\n";
}

/**
 * A full-width section: core Group with a background, vertical padding and a
 * constrained inner width. Margins are zeroed so sections butt together.
 *
 * @param string $inner Inner block markup.
 * @param array  $args  bg|gradient|pad|width|anchor.
 * @return string
 */
function etublocks_demo_section( $inner, array $args = array() ) {
	$args = array_merge(
		array(
			'bg'       => '',
			'gradient' => '',
			'pad'      => '104px',
			'width'    => '1180px',
			'anchor'   => '',
		),
		$args
	);

	$style   = array();
	$css     = array();
	$classes = array( 'wp-block-group', 'alignfull' );

	if ( '' !== $args['gradient'] ) {
		$style['color'] = array( 'gradient' => $args['gradient'] );
		$classes[]      = 'has-background';
		$css[]          = 'background:' . $args['gradient'];
	} elseif ( '' !== $args['bg'] ) {
		$style['color'] = array( 'background' => $args['bg'] );
		$classes[]      = 'has-background';
		$css[]          = 'background-color:' . $args['bg'];
	}
	$style['spacing'] = array(
		'margin'  => array(
			'top'    => '0',
			'bottom' => '0',
		),
		'padding' => array(
			'top'    => $args['pad'],
			'bottom' => $args['pad'],
			'left'   => '24px',
			'right'  => '24px',
		),
	);
	// A calmer base size for block body text. The default theme's 22px light
	// body would otherwise outweigh every block's own titles.
	$style['typography'] = array(
		'fontSize'   => '17px',
		'fontWeight' => '400',
	);
	$css[] = 'margin-top:0';
	$css[] = 'margin-bottom:0';
	$css[] = 'padding-top:' . $args['pad'];
	$css[] = 'padding-right:24px';
	$css[] = 'padding-bottom:' . $args['pad'];
	$css[] = 'padding-left:24px';
	$css[] = 'font-size:17px';
	$css[] = 'font-weight:400';

	$attrs = array();
	if ( '' !== $args['anchor'] ) {
		$attrs['anchor'] = $args['anchor'];
	}
	$attrs['align']  = 'full';
	$attrs['style']  = $style;
	$attrs['layout'] = array(
		'type'        => 'constrained',
		'contentSize' => $args['width'],
	);

	$id = '' !== $args['anchor'] ? ' id="' . $args['anchor'] . '"' : '';

	return '<!-- wp:group ' . etublocks_demo_json( $attrs ) . " -->\n"
		. '<div' . $id . ' class="' . implode( ' ', $classes ) . '" style="' . implode( ';', $css ) . '">'
		. $inner
		. "</div>\n<!-- /wp:group -->\n";
}

/**
 * A narrower, centred inner group.
 *
 * @param string $inner Inner markup.
 * @param string $width Content width.
 * @return string
 */
function etublocks_demo_narrow( $inner, $width = '760px' ) {
	$attrs = array(
		'layout' => array(
			'type'        => 'constrained',
			'contentSize' => $width,
		),
	);
	return '<!-- wp:group ' . etublocks_demo_json( $attrs ) . " -->\n"
		. '<div class="wp-block-group">' . $inner . "</div>\n<!-- /wp:group -->\n";
}

/**
 * Collect colour + typography attrs, classes and inline CSS shared by p and h.
 *
 * @param array $o      Options.
 * @param array $typo_k Typography keys allowed.
 * @return array{0:array,1:array,2:array} style, classes, css.
 */
function etublocks_demo_text_style( array $o, array $typo_k ) {
	$style   = array();
	$classes = array();
	$css     = array();
	if ( ! empty( $o['color'] ) ) {
		$style['color'] = array( 'text' => $o['color'] );
		$classes[]      = 'has-text-color';
		$css[]          = 'color:' . $o['color'];
	}
	$typo = array();
	foreach ( $typo_k as $k => $prop ) {
		if ( isset( $o[ $k ] ) ) {
			$typo[ $k ] = $o[ $k ];
			$css[]      = $prop . ':' . $o[ $k ];
		}
	}
	if ( $typo ) {
		$style['typography'] = $typo;
	}
	return array( $style, $classes, $css );
}

/**
 * A paragraph with optional alignment, colour and typography.
 *
 * @param string $html Inner HTML.
 * @param array  $o    align|color|fontSize|fontWeight|letterSpacing|lineHeight|textTransform.
 * @return string
 */
function etublocks_demo_p( $html, array $o = array() ) {
	$attrs   = array();
	$classes = array();
	if ( ! empty( $o['align'] ) ) {
		$attrs['align'] = $o['align'];
		$classes[]      = 'has-text-align-' . $o['align'];
	}
	list( $style, $more, $css ) = etublocks_demo_text_style(
		$o,
		array(
			'fontSize'      => 'font-size',
			'fontWeight'    => 'font-weight',
			'letterSpacing' => 'letter-spacing',
			'lineHeight'    => 'line-height',
			'textTransform' => 'text-transform',
		)
	);
	$classes = array_merge( $classes, $more );
	if ( $style ) {
		$attrs['style'] = $style;
	}

	$open = '<!-- wp:paragraph' . ( $attrs ? ' ' . etublocks_demo_json( $attrs ) : '' ) . " -->\n";
	$tag  = '<p' . ( $classes ? ' class="' . implode( ' ', $classes ) . '"' : '' ) . ( $css ? ' style="' . implode( ';', $css ) . '"' : '' ) . '>';
	return $open . $tag . $html . "</p>\n<!-- /wp:paragraph -->\n";
}

/**
 * A heading with alignment, colour and typography.
 *
 * @param string $text  Heading text.
 * @param int    $level 1-6.
 * @param array  $o     align|color|fontSize|fontWeight|letterSpacing|lineHeight.
 * @return string
 */
function etublocks_demo_h( $text, $level = 2, array $o = array() ) {
	$attrs   = array();
	$classes = array( 'wp-block-heading' );
	if ( ! empty( $o['align'] ) ) {
		$attrs['textAlign'] = $o['align'];
		$classes[]          = 'has-text-align-' . $o['align'];
	}
	if ( 2 !== $level ) {
		$attrs['level'] = $level;
	}
	list( $style, $more, $css ) = etublocks_demo_text_style(
		$o,
		array(
			'fontSize'      => 'font-size',
			'fontWeight'    => 'font-weight',
			'letterSpacing' => 'letter-spacing',
			'lineHeight'    => 'line-height',
		)
	);
	$classes = array_merge( $classes, $more );
	if ( $style ) {
		$attrs['style'] = $style;
	}

	return '<!-- wp:heading' . ( $attrs ? ' ' . etublocks_demo_json( $attrs ) : '' ) . " -->\n"
		. '<h' . $level . ' class="' . implode( ' ', $classes ) . '"' . ( $css ? ' style="' . implode( ';', $css ) . '"' : '' ) . '>' . $text . '</h' . $level . ">\n<!-- /wp:heading -->\n";
}

/**
 * Columns from an array of inner markup strings.
 *
 * @param string[] $cols   Column contents.
 * @param string   $valign '' or top|center|bottom.
 * @param string[] $widths Optional flex-basis per column, e.g. '42%'.
 * @return string
 */
function etublocks_demo_columns( array $cols, $valign = '', array $widths = array() ) {
	$attrs = '' !== $valign ? array( 'verticalAlignment' => $valign ) : array();
	$cls   = 'wp-block-columns' . ( '' !== $valign ? ' are-vertically-aligned-' . $valign : '' );
	$out   = '<!-- wp:columns' . ( $attrs ? ' ' . etublocks_demo_json( $attrs ) : '' ) . " -->\n<div class=\"" . $cls . '">';
	foreach ( array_values( $cols ) as $i => $col ) {
		$c_attrs = array();
		$c_cls   = 'wp-block-column';
		$c_style = '';
		if ( '' !== $valign ) {
			$c_attrs['verticalAlignment'] = $valign;
			$c_cls                       .= ' is-vertically-aligned-' . $valign;
		}
		if ( ! empty( $widths[ $i ] ) ) {
			$c_attrs['width'] = $widths[ $i ];
			$c_style          = ' style="flex-basis:' . $widths[ $i ] . '"';
		}
		$out .= '<!-- wp:column' . ( $c_attrs ? ' ' . etublocks_demo_json( $c_attrs ) : '' ) . " -->\n<div class=\"" . $c_cls . '"' . $c_style . '>' . $col . "</div>\n<!-- /wp:column -->\n";
	}
	return $out . "</div>\n<!-- /wp:columns -->\n";
}

/**
 * A spacer.
 *
 * @param string $h Height with unit.
 * @return string
 */
function etublocks_demo_spacer( $h ) {
	return '<!-- wp:spacer ' . etublocks_demo_json( array( 'height' => $h ) ) . " -->\n"
		. '<div style="height:' . $h . '" aria-hidden="true" class="wp-block-spacer"></div>' . "\n<!-- /wp:spacer -->\n";
}

/**
 * Section header: eyebrow, H2 and an optional lead line, centred.
 *
 * @param string $eyebrow Small label.
 * @param string $title   Heading.
 * @param string $lead    Lead paragraph, or ''.
 * @param bool   $dark    On a dark background.
 * @param string $align   center (own narrow group + spacer) or left (bare, for a column).
 * @return string
 */
function etublocks_demo_header( $eyebrow, $title, $lead, $dark = false, $align = 'center' ) {
	$out  = etublocks_demo_p(
		$eyebrow,
		array(
			'align'         => $align,
			'color'         => $dark ? ETUBLOCKS_DEMO_LIGHT : ETUBLOCKS_DEMO_ACCENT,
			'fontSize'      => '13px',
			'fontWeight'    => '700',
			'letterSpacing' => '0.14em',
			'textTransform' => 'uppercase',
		)
	);
	$out .= etublocks_demo_h(
		$title,
		2,
		array(
			'align'         => $align,
			'color'         => $dark ? '#ffffff' : ETUBLOCKS_DEMO_INK,
			'fontSize'      => 'clamp(2rem, 4vw, 2.9rem)',
			'fontWeight'    => '800',
			'letterSpacing' => '-0.02em',
			'lineHeight'    => '1.12',
		)
	);
	if ( '' !== $lead ) {
		$out .= etublocks_demo_p(
			$lead,
			array(
				'align'      => $align,
				'color'      => $dark ? ETUBLOCKS_DEMO_MUTED : ETUBLOCKS_DEMO_TEXT,
				'fontSize'   => '1.125rem',
				'lineHeight' => '1.6',
			)
		);
	}
	if ( 'left' === $align ) {
		return $out;
	}
	return etublocks_demo_narrow( $out ) . etublocks_demo_spacer( '48px' );
}

/* -------------------------------------------------------------------------
 * Demo assets. Everything is generated here: SVGs for crisp illustrations and
 * avatars, GD JPEGs for post covers (featured images must be raster). No network.
 * ---------------------------------------------------------------------- */

/**
 * Write an SVG into uploads/etu-blocks-demo and return its URL ('' on failure).
 *
 * @param string $name File name.
 * @param string $svg  SVG markup.
 * @return string
 */
function etublocks_demo_svg( $name, $svg ) {
	$up = wp_upload_dir();
	if ( ! empty( $up['error'] ) ) {
		return '';
	}
	$dir = trailingslashit( $up['basedir'] ) . 'etu-blocks-demo';
	if ( ! wp_mkdir_p( $dir ) ) {
		return '';
	}
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Playground seed, not plugin code.
	if ( false === @file_put_contents( $dir . '/' . $name, $svg ) ) {
		return '';
	}
	// runPHP sees http, but Playground serves https. Images would be upgraded,
	// fetch()/XHR (Lottie) would be blocked as mixed content, so store https.
	return set_url_scheme( trailingslashit( $up['baseurl'] ) . 'etu-blocks-demo/' . $name, 'https' );
}

/**
 * An initials avatar: brand gradient square with white initials.
 *
 * @param string $initials Two letters.
 * @param string $c1       Gradient start.
 * @param string $c2       Gradient end.
 * @return string URL.
 */
function etublocks_demo_avatar( $initials, $c1, $c2 ) {
	$id  = 'g' . strtolower( $initials );
	$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 400">'
		. '<defs><linearGradient id="' . $id . '" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="' . $c1 . '"/><stop offset="1" stop-color="' . $c2 . '"/></linearGradient></defs>'
		. '<rect width="400" height="400" fill="url(#' . $id . ')"/>'
		. '<circle cx="330" cy="70" r="120" fill="#fff" fill-opacity=".10"/>'
		. '<text x="200" y="200" dy=".35em" text-anchor="middle" font-family="Manrope, Inter, system-ui, -apple-system, Segoe UI, sans-serif" font-size="150" font-weight="800" fill="#fff">' . $initials . '</text>'
		. '</svg>';
	return etublocks_demo_svg( 'avatar-' . strtolower( $initials ) . '.svg', $svg );
}

/**
 * A portrait of a fictional person (AI-generated in Canva for this demo), with
 * the initials avatar as the fallback when the download fails.
 *
 * The files live in the plugin's GitHub repo, in tools/demo-assets/faces/
 * (excluded from the plugin zip), so the blueprint stays small.
 *
 * @param string $slug     File name without extension, e.g. "alex".
 * @param string $initials Fallback initials.
 * @param string $c1       Fallback gradient start.
 * @param string $c2       Fallback gradient end.
 * @return string URL.
 */
function etublocks_demo_face( $slug, $initials, $c1, $c2 ) {
	$up = wp_upload_dir();
	if ( empty( $up['error'] ) && wp_mkdir_p( trailingslashit( $up['basedir'] ) . 'etu-blocks-demo/faces' ) ) {
		$file = trailingslashit( $up['basedir'] ) . 'etu-blocks-demo/faces/' . $slug . '.jpg';
		if ( ! file_exists( $file ) || ! filesize( $file ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			$tmp = download_url( 'https://raw.githubusercontent.com/rayetun/etu-blocks/main/tools/demo-assets/faces/' . $slug . '.jpg', 20 );
			if ( ! is_wp_error( $tmp ) ) {
				@copy( $tmp, $file );
				@unlink( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Temp file.
			}
		}
		if ( file_exists( $file ) && wp_getimagesize( $file ) ) {
			return set_url_scheme( trailingslashit( $up['baseurl'] ) . 'etu-blocks-demo/faces/' . $slug . '.jpg', 'https' );
		}
		if ( file_exists( $file ) ) {
			@unlink( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Not an image (e.g. a 404 page).
		}
	}
	return etublocks_demo_avatar( $initials, $c1, $c2 );
}

/**
 * A mock landing page, unstyled ("before") or designed ("after"), 1600x900.
 *
 * @param bool $designed Designed version.
 * @return string URL.
 */
function etublocks_demo_page_art( $designed ) {
	$font = 'font-family="Manrope, Inter, system-ui, -apple-system, Segoe UI, sans-serif"';
	if ( ! $designed ) {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1600 900">'
			. '<rect width="1600" height="900" fill="#eceef2"/>'
			. '<rect width="1600" height="70" fill="#dcdfe5"/>'
			. '<text x="150" y="45" font-family="Times New Roman, serif" font-size="26" fill="#111">My Website</text>'
			. '<text x="1180" y="45" font-family="Times New Roman, serif" font-size="22" fill="#00e" text-decoration="underline">Home   About   Contact</text>'
			. '<text x="60" y="190" font-family="Times New Roman, serif" font-size="56" fill="#111">Welcome to our website</text>'
			. '<text x="60" y="250" font-family="Times New Roman, serif" font-size="26" fill="#333">We make things. Click here to learn more about what we do.</text>'
			. '<rect x="60" y="290" width="150" height="44" fill="#e9e9e9" stroke="#999"/>'
			. '<text x="82" y="320" font-family="Arial, sans-serif" font-size="20" fill="#111">Submit</text>'
			. '<rect x="60" y="420" width="450" height="360" fill="#ffffff" stroke="#c4c8d0"/>'
			. '<rect x="575" y="420" width="450" height="360" fill="#ffffff" stroke="#c4c8d0"/>'
			. '<rect x="1090" y="420" width="450" height="360" fill="#ffffff" stroke="#c4c8d0"/>'
			. '<text x="90" y="480" font-family="Times New Roman, serif" font-size="28" fill="#111">Feature one</text>'
			. '<text x="605" y="480" font-family="Times New Roman, serif" font-size="28" fill="#111">Feature two</text>'
			. '<text x="1120" y="480" font-family="Times New Roman, serif" font-size="28" fill="#111">Feature three</text>'
			. '<text x="90" y="530" font-family="Times New Roman, serif" font-size="20" fill="#555">Lorem ipsum dolor sit amet.</text>'
			. '<text x="605" y="530" font-family="Times New Roman, serif" font-size="20" fill="#555">Lorem ipsum dolor sit amet.</text>'
			. '<text x="1120" y="530" font-family="Times New Roman, serif" font-size="20" fill="#555">Lorem ipsum dolor sit amet.</text>'
			. '</svg>';
		return etublocks_demo_svg( 'page-before.svg', $svg );
	}

	$card = static function ( $x, $icon, $title ) use ( $font ) {
		return '<g transform="translate(' . $x . ',470)">'
			. '<rect width="450" height="330" rx="22" fill="#fff"/>'
			. '<rect x="34" y="34" width="64" height="64" rx="16" fill="#ecebff"/>'
			. '<text x="66" y="66" dy=".35em" text-anchor="middle" font-size="30" fill="#635bff" ' . $font . ' font-weight="800">' . $icon . '</text>'
			. '<text x="34" y="150" font-size="30" font-weight="800" fill="#0f0c29" ' . $font . '>' . $title . '</text>'
			. '<rect x="34" y="185" width="360" height="14" rx="7" fill="#e4e6ef"/>'
			. '<rect x="34" y="213" width="300" height="14" rx="7" fill="#e4e6ef"/>'
			. '<rect x="34" y="241" width="330" height="14" rx="7" fill="#e4e6ef"/>'
			. '</g>';
	};
	$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1600 900">'
		. '<defs><linearGradient id="h" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#0f0c29"/><stop offset=".6" stop-color="#2d2675"/><stop offset="1" stop-color="#635bff"/></linearGradient>'
		. '<radialGradient id="r" cx="15%" cy="0%" r="60%"><stop offset="0" stop-color="#7b74ff" stop-opacity=".7"/><stop offset="1" stop-color="#7b74ff" stop-opacity="0"/></radialGradient></defs>'
		. '<rect width="1600" height="900" fill="#f6f5ff"/>'
		. '<rect width="1600" height="560" fill="url(#h)"/><rect width="1600" height="560" fill="url(#r)"/>'
		. '<text x="60" y="48" font-size="26" font-weight="800" fill="#fff" ' . $font . '>Northwind</text>'
		. '<text x="1240" y="48" font-size="20" fill="#c7c4f0" ' . $font . '>Product   Pricing   Contact</text>'
		. '<text x="800" y="200" text-anchor="middle" font-size="68" font-weight="800" fill="#fff" ' . $font . '>Launch pages people love.</text>'
		. '<text x="800" y="262" text-anchor="middle" font-size="26" fill="#c7c4f0" ' . $font . '>Accessible, fast and beautiful, without writing code.</text>'
		. '<rect x="608" y="306" width="200" height="58" rx="12" fill="#635bff"/>'
		. '<text x="708" y="335" dy=".35em" text-anchor="middle" font-size="22" font-weight="700" fill="#fff" ' . $font . '>Get started</text>'
		. '<rect x="826" y="306" width="170" height="58" rx="12" fill="none" stroke="#fff" stroke-opacity=".7" stroke-width="2"/>'
		. '<text x="911" y="335" dy=".35em" text-anchor="middle" font-size="22" font-weight="700" fill="#fff" ' . $font . '>Learn more</text>'
		. $card( 60, '✓', 'Accessible' )
		. $card( 575, '⚡', 'Fast' )
		. $card( 1090, '♥', 'Loved' )
		. '</svg>';
	return etublocks_demo_svg( 'page-after.svg', $svg );
}

/**
 * The Video Popup poster: brand artwork with the film's credit, 1600x900.
 *
 * @return string URL.
 */
function etublocks_demo_poster() {
	$font = 'font-family="Manrope, Inter, system-ui, -apple-system, Segoe UI, sans-serif"';
	$svg  = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1600 900">'
		. '<defs><linearGradient id="p" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#1a1440"/><stop offset="1" stop-color="#4b45d6"/></linearGradient>'
		. '<radialGradient id="q" cx="85%" cy="15%" r="55%"><stop offset="0" stop-color="#a855f7" stop-opacity=".55"/><stop offset="1" stop-color="#a855f7" stop-opacity="0"/></radialGradient></defs>'
		. '<rect width="1600" height="900" fill="url(#p)"/><rect width="1600" height="900" fill="url(#q)"/>'
		. '<circle cx="1350" cy="760" r="260" fill="#22d3ee" fill-opacity=".10"/>'
		. '<text x="90" y="680" font-size="34" font-weight="700" fill="#c7c4f0" letter-spacing="6" ' . $font . '>SHORT FILM</text>'
		. '<text x="90" y="770" font-size="92" font-weight="800" fill="#fff" ' . $font . '>Big Buck Bunny</text>'
		. '<text x="90" y="830" font-size="30" fill="#c7c4f0" ' . $font . '>Blender Foundation · CC BY 3.0</text>'
		. '</svg>';
	return etublocks_demo_svg( 'video-poster.svg', $svg );
}

/**
 * A post cover: horizontal brand gradient with soft shapes, as a JPEG attachment
 * set as the post's featured image. Silently skipped without GD.
 *
 * @param int    $post_id Post.
 * @param string $name    File base name.
 * @param int    $w       Width.
 * @param int    $h       Height.
 * @param string $c1      Left colour.
 * @param string $c2      Right colour.
 * @return void
 */
function etublocks_demo_cover( $post_id, $name, $w, $h, $c1, $c2 ) {
	if ( ! function_exists( 'imagecreatetruecolor' ) || ! function_exists( 'imagejpeg' ) ) {
		return;
	}
	$up = wp_upload_dir();
	if ( ! empty( $up['error'] ) ) {
		return;
	}
	$dir = trailingslashit( $up['basedir'] ) . 'etu-blocks-demo';
	if ( ! wp_mkdir_p( $dir ) ) {
		return;
	}

	$im = imagecreatetruecolor( $w, $h );
	if ( ! $im ) {
		return;
	}
	list( $r1, $g1, $b1 ) = sscanf( $c1, '#%02x%02x%02x' );
	list( $r2, $g2, $b2 ) = sscanf( $c2, '#%02x%02x%02x' );
	for ( $x = 0; $x < $w; $x++ ) {
		$t   = $x / max( 1, $w - 1 );
		$col = imagecolorallocate( $im, (int) ( $r1 + ( $r2 - $r1 ) * $t ), (int) ( $g1 + ( $g2 - $g1 ) * $t ), (int) ( $b1 + ( $b2 - $b1 ) * $t ) );
		imageline( $im, $x, 0, $x, $h, $col );
	}
	imagealphablending( $im, true );
	$light = imagecolorallocatealpha( $im, 255, 255, 255, 104 );
	$dark  = imagecolorallocatealpha( $im, 15, 12, 41, 100 );
	imagefilledellipse( $im, (int) ( $w * 0.82 ), (int) ( $h * 0.22 ), (int) ( $h * 1.05 ), (int) ( $h * 1.05 ), $light );
	imagefilledellipse( $im, (int) ( $w * 0.12 ), (int) ( $h * 0.95 ), (int) ( $h * 0.8 ), (int) ( $h * 0.8 ), $dark );
	// A few "text lines" so the cover reads as a page.
	$bar = imagecolorallocatealpha( $im, 255, 255, 255, 70 );
	imagefilledrectangle( $im, (int) ( $w * 0.08 ), (int) ( $h * 0.58 ), (int) ( $w * 0.52 ), (int) ( $h * 0.58 ) + 18, $bar );
	imagefilledrectangle( $im, (int) ( $w * 0.08 ), (int) ( $h * 0.66 ), (int) ( $w * 0.40 ), (int) ( $h * 0.66 ) + 12, $bar );
	imagefilledrectangle( $im, (int) ( $w * 0.08 ), (int) ( $h * 0.72 ), (int) ( $w * 0.46 ), (int) ( $h * 0.72 ) + 12, $bar );

	$file = $dir . '/' . $name . '.jpg';
	$ok   = @imagejpeg( $im, $file, 86 );
	imagedestroy( $im );
	if ( ! $ok ) {
		return;
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';
	$att = wp_insert_attachment(
		array(
			'post_mime_type' => 'image/jpeg',
			'post_title'     => get_the_title( $post_id ),
			'post_status'    => 'inherit',
		),
		$file,
		$post_id
	);
	if ( is_wp_error( $att ) || ! $att ) {
		return;
	}
	update_post_meta( $att, '_wp_attachment_image_alt', '' );
	$meta = @wp_generate_attachment_metadata( $att, $file );
	if ( is_array( $meta ) ) {
		wp_update_attachment_metadata( $att, $meta );
	}
	set_post_thumbnail( $post_id, $att );
}

/* -------------------------------------------------------------------------
 * Photos: CC0, from the WordPress Photo Directory (wordpress.org/photos).
 * Fetched at setup time, never bundled. If a download fails the demo falls
 * back to the generated artwork above, so a network hiccup never breaks it.
 * ---------------------------------------------------------------------- */
/**
 * The photo manifest: key => [ URL, alt text ]. tools/build-blueprint.php reads
 * the URLs from here too, so keep one entry per line.
 *
 * @return array<string, array{0:string,1:string}>
 */
function etublocks_demo_photos() {
	return array(
		'hero'      => array( 'https://pd.w.org/2026/11/6656b0db540c83d51.18575723-1536x1024.jpg', 'Purple and pink evening clouds over dark hills' ),
		'peaks'     => array( 'https://pd.w.org/2026/11/3886b0d8f07b4ca51.29299772-1536x1152.jpg', 'Snow-covered mountain peaks above a valley' ),
		'keyboard'  => array( 'https://pd.w.org/2025/11/8726926e4b59f4100.38140228-1536x864.jpg', 'Close-up of a laptop keyboard' ),
		'camera'    => array( 'https://pd.w.org/2025/08/93168ab69a0b2dce0.77549379-1536x864.jpg', 'A camera on a wooden table showing a photo on its screen' ),
		'pencils'   => array( 'https://pd.w.org/2026/03/28769c130d3b7d7b2.95343123-1536x1152.jpg', 'Coloured pencils arranged in a bright starburst' ),
		'steps'     => array( 'https://pd.w.org/2025/06/344684ad23eefea18.87340306-1536x1152.jpg', 'A geometric stepped water tank in Hampi, India' ),
		'code'      => array( 'https://pd.w.org/2024/02/61365be1f7622bef3.04175582-1536x1152.jpg', 'Code on a monitor in a cosy workspace' ),
		'trail'     => array( 'https://pd.w.org/2026/11/5356aebfb66d23478.08753315-1536x1024.jpg', 'A trail sign mapping colour-coded hiking routes in a forest' ),
		'tropics'   => array( 'https://pd.w.org/2026/12/7886b166665e53a94.99191286-1536x1024.jpg', 'A green tropical headland above turquoise water' ),
		'palms'     => array( 'https://pd.w.org/2026/11/2186b0d8284780be3.43333015-1536x1152.jpg', 'Palm trees framing a beach at golden sunset' ),
		'lake'      => array( 'https://pd.w.org/2026/11/3526b0d8f4f11ac99.26735826-1536x1256.jpg', 'A blue lake below pine forest and rocky mountains' ),
		'butterfly' => array( 'https://pd.w.org/2026/12/6226b164000e97884.13636189-1536x1024.jpg', 'A swallowtail butterfly feeding on purple flowers' ),
		'aurora'    => array( 'https://pd.w.org/2023/11/53365494864c168c4.26506256-1536x1155.jpg', 'Northern lights glowing green above a dark forest' ),
	);
}

/**
 * Get a demo photo as a Media Library attachment, downloading it on first use.
 *
 * @param string $key    Key in $etublocks_photos.
 * @param bool   $before Make a flat, greyscale "before" copy instead.
 * @return array{id:int,url:string,alt:string}|array{} Empty on failure.
 */
function etublocks_demo_photo( $key, $before = false ) {
	static $done = array();
	$photos = etublocks_demo_photos();

	$slot = $key . ( $before ? '-before' : '' );
	if ( isset( $done[ $slot ] ) ) {
		return $done[ $slot ];
	}
	$done[ $slot ] = array();
	if ( empty( $photos[ $key ] ) ) {
		return array();
	}
	list( $src, $alt ) = $photos[ $key ];

	$up = wp_upload_dir();
	if ( ! empty( $up['error'] ) ) {
		return array();
	}
	$dir = trailingslashit( $up['basedir'] ) . 'etu-blocks-demo/photos';
	if ( ! wp_mkdir_p( $dir ) ) {
		return array();
	}
	$file = $dir . '/' . $key . '.jpg';

	if ( ! file_exists( $file ) || ! filesize( $file ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$tmp = download_url( $src, 30 );
		if ( is_wp_error( $tmp ) ) {
			return array();
		}
		$ok = @copy( $tmp, $file );
		@unlink( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Temp file.
		if ( ! $ok ) {
			return array();
		}
	}
	if ( ! wp_getimagesize( $file ) ) {
		@unlink( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Not an image.
		return array();
	}

	if ( $before ) {
		// The same photo, flat and grey: what an unedited original might look like.
		if ( ! function_exists( 'imagecreatefromjpeg' ) ) {
			return array();
		}
		$im = @imagecreatefromjpeg( $file );
		if ( ! $im ) {
			return array();
		}
		imagefilter( $im, IMG_FILTER_GRAYSCALE );
		imagefilter( $im, IMG_FILTER_CONTRAST, 35 );
		imagefilter( $im, IMG_FILTER_BRIGHTNESS, 18 );
		$file = $dir . '/' . $key . '-before.jpg';
		$ok   = @imagejpeg( $im, $file, 82 );
		imagedestroy( $im );
		if ( ! $ok ) {
			return array();
		}
		$alt .= ', flat and in greyscale';
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';
	$att = wp_insert_attachment(
		array(
			'post_mime_type' => 'image/jpeg',
			'post_title'     => $alt,
			'post_content'   => 'CC0 photo from the WordPress Photo Directory.',
			'post_status'    => 'inherit',
		),
		$file
	);
	if ( is_wp_error( $att ) || ! $att ) {
		return array();
	}
	update_post_meta( $att, '_wp_attachment_image_alt', $alt );
	$meta = @wp_generate_attachment_metadata( $att, $file );
	if ( is_array( $meta ) ) {
		wp_update_attachment_metadata( $att, $meta );
	}

	$done[ $slot ] = array(
		'id'  => (int) $att,
		'url' => set_url_scheme( (string) wp_get_attachment_url( $att ), 'https' ),
		'alt' => $alt,
	);
	return $done[ $slot ];
}

/**
 * A core Image block (with a fixed ratio so a row of them lines up).
 *
 * @param array  $photo   From etublocks_demo_photo().
 * @param string $ratio   CSS aspect ratio, e.g. '4/3'.
 * @param string $caption Optional caption.
 * @return string
 */
function etublocks_demo_image( array $photo, $ratio = '4/3', $caption = '' ) {
	$attrs = array(
		'id'              => $photo['id'],
		'sizeSlug'        => 'large',
		'linkDestination' => 'none',
		'aspectRatio'     => $ratio,
		'scale'           => 'cover',
		'style'           => array( 'border' => array( 'radius' => '16px' ) ),
	);
	$src   = wp_get_attachment_image_url( $photo['id'], 'large' );
	$src   = set_url_scheme( $src ? $src : $photo['url'], 'https' );
	return '<!-- wp:image ' . etublocks_demo_json( $attrs ) . " -->\n"
		. '<figure class="wp-block-image size-large has-custom-border"><img src="' . esc_url( $src ) . '" alt="' . esc_attr( $photo['alt'] ) . '" class="wp-image-' . (int) $photo['id'] . '" style="border-radius:16px;aspect-ratio:' . $ratio . ';object-fit:cover"/>'
		. ( '' !== $caption ? '<figcaption class="wp-element-caption">' . esc_html( $caption ) . '</figcaption>' : '' )
		. "</figure>\n<!-- /wp:image -->\n";
}

/* -------------------------------------------------------------------------
 * Sample blog posts: they feed Post Grid, Post Filter and Taxonomy.
 * ---------------------------------------------------------------------- */
$etublocks_cats = array(
	'accessibility' => array( 'Accessibility', 'Practical guides to building sites everyone can use.' ),
	'design'        => array( 'Design', 'Colour, type and layout that hold up on every screen.' ),
	'performance'   => array( 'Performance', 'Faster pages with less code on the front end.' ),
);
$etublocks_cat_ids = array();
foreach ( $etublocks_cats as $etublocks_slug => $etublocks_cat ) {
	$etublocks_term = term_exists( $etublocks_slug, 'category' );
	if ( ! $etublocks_term ) {
		$etublocks_term = wp_insert_term( $etublocks_cat[0], 'category', array( 'slug' => $etublocks_slug, 'description' => $etublocks_cat[1] ) );
	}
	if ( ! is_wp_error( $etublocks_term ) && ! empty( $etublocks_term['term_id'] ) ) {
		$etublocks_cat_ids[ $etublocks_slug ] = (int) $etublocks_term['term_id'];
	}
}

// Last item: the photo for the post's featured image. If it cannot be fetched,
// a generated 16:10 cover (varied pixel sizes) stands in.
$etublocks_posts = array(
	array( 'accessibility', 'Five keyboard checks to run before you publish', 'Unplug your mouse for five minutes. These quick checks catch most keyboard problems before your visitors do.', '#635bff', '#a855f7', 1200, 750, 'keyboard' ),
	array( 'design', 'Choosing a colour palette with enough contrast', 'A palette can be bold and still readable. Here is how to pick colours that pass WCAG contrast without looking timid.', '#1a1440', '#635bff', 1280, 800, 'pencils' ),
	array( 'performance', 'Why server-rendered blocks feel faster', 'When the content arrives as HTML, visitors can read it before any script runs. That is the idea behind every Etu block.', '#0ea5e9', '#635bff', 1440, 900, 'code' ),
	array( 'accessibility', 'Writing alt text that actually helps', 'Good alt text describes the purpose of an image, not just its contents. A few examples make the difference clear.', '#7b74ff', '#22d3ee', 1200, 750, 'camera' ),
	array( 'design', 'Spacing that scales from mobile to desktop', 'Consistent spacing makes a page feel calm. Set a scale once and let each block use it on every screen size.', '#a855f7', '#f472b6', 1280, 800, 'steps' ),
	array( 'performance', 'Load maps and video only when visitors ask', 'Third-party embeds are heavy and they track. A click-to-load preview keeps pages light and private by default.', '#4b45d6', '#0f0c29', 1440, 900, 'trail' ),
);
foreach ( $etublocks_posts as $etublocks_i => $etublocks_post ) {
	list( $etublocks_cat, $etublocks_title, $etublocks_excerpt, $etublocks_c1, $etublocks_c2, $etublocks_w, $etublocks_h, $etublocks_photo_key ) = $etublocks_post;
	$etublocks_body = etublocks_demo_p( esc_html( $etublocks_excerpt ) )
		. etublocks_demo_p( 'This is a sample post for the Etu Blocks demo. It gives the Post Grid, Post Filter and Taxonomy blocks real content to work with.' );
	$etublocks_pid  = wp_insert_post(
		array(
			'post_type'     => 'post',
			'post_status'   => 'publish',
			'post_title'    => $etublocks_title,
			'post_excerpt'  => $etublocks_excerpt,
			'post_content'  => wp_slash( $etublocks_body ),
			'post_category' => isset( $etublocks_cat_ids[ $etublocks_cat ] ) ? array( $etublocks_cat_ids[ $etublocks_cat ] ) : array(),
			'post_date'     => gmdate( 'Y-m-d H:i:s', time() - ( 6 - $etublocks_i ) * 3 * DAY_IN_SECONDS ),
		),
		true
	);
	if ( ! is_wp_error( $etublocks_pid ) && $etublocks_pid ) {
		$etublocks_photo = etublocks_demo_photo( $etublocks_photo_key );
		if ( $etublocks_photo ) {
			set_post_thumbnail( (int) $etublocks_pid, $etublocks_photo['id'] );
		} else {
			etublocks_demo_cover( (int) $etublocks_pid, 'post-' . ( $etublocks_i + 1 ), $etublocks_w, $etublocks_h, $etublocks_c1, $etublocks_c2 );
		}
	}
}

$etublocks_before_url = etublocks_demo_page_art( false );
$etublocks_after_url  = etublocks_demo_page_art( true );
$etublocks_poster_url = etublocks_demo_poster();

/* -------------------------------------------------------------------------
 * Create the page first: the "Edit this page" links need its ID.
 * ---------------------------------------------------------------------- */
$etublocks_page_id = wp_insert_post(
	array(
		'post_type'    => 'page',
		'post_title'   => 'Etu Blocks',
		'post_status'  => 'publish',
		'post_content' => '',
	),
	true
);
if ( is_wp_error( $etublocks_page_id ) || ! $etublocks_page_id ) {
	return;
}
$etublocks_edit_url = admin_url( 'post.php?post=' . (int) $etublocks_page_id . '&action=edit' );

// Labels and links that differ between the sandbox and the public demo site.
if ( $etublocks_public ) {
	$etublocks_edit_text = 'Try it in the editor';
	$etublocks_edit_url  = $etublocks_try_url;
	$etublocks_eyebrow   = 'Live demo · Built entirely with Etu Blocks';
	$etublocks_hero_text = 'Every section of this page is an Etu Blocks block. Move through it with your keyboard, or open the whole page in the editor and change anything, right in your browser.';
} else {
	$etublocks_edit_text = 'Edit this page';
	$etublocks_eyebrow   = 'Live preview · Everything on this page is editable';
	$etublocks_hero_text = 'Every section of this page is an Etu Blocks block. Move through it with your keyboard, open it in the editor, change anything. It is your sandbox.';
}

/* -------------------------------------------------------------------------
 * 1. Hero.
 * ---------------------------------------------------------------------- */
$etublocks_hero = array(
	'blockId'           => 'demohero',
	'align'             => 'full',
	'eyebrow'           => $etublocks_eyebrow,
	'heading'           => 'Build pages everyone can use.',
	'text'              => $etublocks_hero_text,
	// The public site leads with the download; the Live Preview is already in WordPress.
	'primaryText'       => $etublocks_public ? 'Get Etu Blocks free' : 'Explore the blocks',
	'primaryUrl'        => $etublocks_public ? 'https://wordpress.org/plugins/etu-blocks/' : '#features',
	'secondaryText'     => $etublocks_edit_text,
	'secondaryUrl'      => $etublocks_edit_url,
	'bgColor'           => ETUBLOCKS_DEMO_INK,
	'heightPreset'      => 'large',
	'contentAlign'      => 'center',
	'verticalAlign'     => 'center',
	'contentWidth'      => array(
		'value' => 820,
		'unit'  => 'px',
	),
	'textColor'         => '#ffffff',
	'accentColor'       => ETUBLOCKS_DEMO_ACCENT,
	'headingTypography' => array(
		'fontSize'      => array(
			'value' => 60,
			'unit'  => 'px',
		),
		'fontWeight'    => '800',
		'letterSpacing' => array(
			'value' => -2,
			'unit'  => 'px',
		),
		'lineHeight'    => 1.05,
	),
);
$etublocks_hero_photo = etublocks_demo_photo( 'hero' );
if ( $etublocks_hero_photo ) {
	// A real photo under a deep brand overlay: keeps the white text well above 4.5:1.
	$etublocks_hero['bgImage']        = array(
		'id'  => $etublocks_hero_photo['id'],
		'url' => $etublocks_hero_photo['url'],
		'alt' => '',
	);
	$etublocks_hero['overlayColor']   = ETUBLOCKS_DEMO_INK;
	$etublocks_hero['overlayOpacity'] = array(
		'value' => 72,
		'unit'  => '%',
	);
} elseif ( '' !== $etublocks_hero_url ) {
	$etublocks_hero['bgImage'] = array(
		'url' => $etublocks_hero_url,
		'alt' => '',
	);
}
$etublocks_content = etublocks_demo_block( 'banner', $etublocks_hero );

/* -------------------------------------------------------------------------
 * 2. Keyboard notice + numbers.
 * ---------------------------------------------------------------------- */
$etublocks_counter = static function ( $id, $number, $suffix, $label ) {
	return etublocks_demo_block(
		'counter',
		array(
			'blockId'          => $id,
			'number'           => $number,
			'prefix'           => '',
			'suffix'           => $suffix,
			'label'            => $label,
			'separator'        => false,
			'preset'           => 'minimal',
			'accentColor'      => ETUBLOCKS_DEMO_ACCENT,
			'numberColor'      => ETUBLOCKS_DEMO_INK,
			'labelColor'       => ETUBLOCKS_DEMO_TEXT,
			'numberTypography' => array(
				'fontSize'      => array(
					'value' => 56,
					'unit'  => 'px',
				),
				'fontWeight'    => '800',
				'letterSpacing' => array(
					'value' => -1,
					'unit'  => 'px',
				),
			),
		)
	);
};

$etublocks_content .= etublocks_demo_section(
	etublocks_demo_block(
		'notice',
		array(
			'blockId'     => 'demonotice',
			'title'       => 'Try it with your keyboard',
			'content'     => 'Press Tab to move through this page. Every button, tab and question is reachable, has a visible focus ring and is announced correctly by screen readers.',
			'icon'        => '⌨',
			'preset'      => 'info',
			'display'     => 'inline',
			'dismissible' => true,
			'accentColor' => ETUBLOCKS_DEMO_ACCENT,
		)
	)
	. etublocks_demo_spacer( '56px' )
	. etublocks_demo_columns(
		array(
			$etublocks_counter( 'democ1', '100', '%', 'Free. Every block, every control.' ),
			$etublocks_counter( 'democ2', '0', '', 'jQuery or framework runtime on your pages' ),
			$etublocks_counter( 'democ3', '0', '', 'Tracking or phone-home calls' ),
			$etublocks_counter( 'democ4', '1', '', 'Click before a map or video contacts Google' ),
		)
	)
	. etublocks_demo_spacer( '56px' )
	. etublocks_demo_narrow(
		etublocks_demo_block(
			'toc',
			array(
				'blockId'          => 'demotoc',
				'title'            => 'Jump to a section',
				'showTitle'        => true,
				'listType'         => 'number',
				'minLevel'         => '2',
				'maxLevel'         => '2',
				'preset'           => 'boxed',
				'collapsible'      => true,
				'initialCollapsed' => true,
				'smoothScroll'     => true,
				'scrollspy'        => false,
				'accentColor'      => ETUBLOCKS_DEMO_ACCENT,
				'background'       => ETUBLOCKS_DEMO_TINT,
				'textColor'        => ETUBLOCKS_DEMO_INK,
			)
		),
		'760px'
	),
	array(
		'bg'  => '#ffffff',
		'pad' => '72px',
	)
);

/* -------------------------------------------------------------------------
 * 3. Why Etu Blocks: six info boxes.
 * ---------------------------------------------------------------------- */
$etublocks_box = static function ( $id, $icon, $title, $text ) {
	return etublocks_demo_block(
		'info-box',
		array(
			'blockId'          => $id,
			'icon'             => $icon,
			'title'            => $title,
			'description'      => $text,
			'preset'           => 'card',
			'iconPosition'     => 'stacked',
			'headingLevel'     => 'h3',
			'accentColor'      => ETUBLOCKS_DEMO_ACCENT,
			'titleColor'       => ETUBLOCKS_DEMO_INK,
			'descriptionColor' => ETUBLOCKS_DEMO_TEXT,
			'titleTypography'  => array(
				'fontSize'   => array(
					'value' => 20,
					'unit'  => 'px',
				),
				'fontWeight' => '700',
			),
		)
	);
};

$etublocks_content .= etublocks_demo_section(
	etublocks_demo_header(
		'Why Etu Blocks',
		'Premium blocks, without the usual trade-offs.',
		'Most block libraries make you choose between polish, speed and accessibility. Etu Blocks is built so you never have to.'
	)
	. etublocks_demo_columns(
		array(
			$etublocks_box( 'demob1', '♿', 'Accessible by construction', 'Built to WCAG 2.2 AA from the first line: real dialog semantics, real range inputs, managed focus and ARIA state that cannot drift.' ),
			$etublocks_box( 'demob2', '⚡', 'Interactive without bloat', 'Runs on the native WordPress Interactivity API. Scripts load only where a block is used, and content renders on the server first.' ),
			$etublocks_box( 'demob3', '🔒', 'Private by default', 'Maps and videos show a lightweight preview and contact Google or YouTube only after a visitor chooses to load them.' ),
		)
	)
	. etublocks_demo_columns(
		array(
			$etublocks_box( 'demob4', '🎨', 'Presets for every block', 'Each block ships several designed presets. Pick one, then fine-tune colours, spacing and typography in the sidebar.' ),
			$etublocks_box( 'demob5', '📱', 'Responsive controls', 'Set sizes and spacing per device, for desktop, tablet and mobile, with a live preview as you edit.' ),
			$etublocks_box( 'demob6', '🧩', 'Native blocks, no lock-in', 'No shortcodes and no separate builder. Everything lives in the block editor you already use.' ),
		)
	),
	array(
		'bg'     => ETUBLOCKS_DEMO_TINT,
		'anchor' => 'features',
	)
);

/* -------------------------------------------------------------------------
 * 4. Interactive: tabs + an accessible dialog.
 * ---------------------------------------------------------------------- */
$etublocks_modal_inner = etublocks_demo_h( 'This is a real dialog', 3, array( 'fontWeight' => '800' ) )
	. etublocks_demo_p( 'Focus moved inside when it opened, and it stays here until you leave. The page behind is inert, so screen readers cannot wander off.' )
	. etublocks_demo_p( 'Press <strong>Esc</strong>, click outside or use the close button. Focus returns to the button that opened it.' );

$etublocks_tabs = etublocks_demo_block(
	'tabs',
	array(
		'blockId'     => 'demotabs',
		'ariaLabel'   => 'How the interactive blocks work',
		'preset'      => 'pill',
		'accentColor' => ETUBLOCKS_DEMO_ACCENT,
		'tabs'        => array(
					array(
						'label'   => 'Tabs',
						'content' => '<p><strong>One tab stop, arrow keys inside.</strong> Left and Right move between tabs, Home and End jump to the ends, and the selected tab is announced with its position. This is the WAI-ARIA Tabs pattern, implemented exactly.</p>',
					),
					array(
						'label'   => 'Accordion',
						'content' => '<p><strong>Real buttons inside real headings.</strong> Each FAQ question is a button that reports whether it is expanded, and closed answers are hidden from everyone, not just visually clipped. Try the FAQ further down.</p>',
					),
					array(
						'label'   => 'Dialogs',
						'content' => '<p><strong>Focus goes in and comes back.</strong> Opening a dialog moves focus inside and makes the page behind it inert. Esc closes it and focus returns to the button you pressed. Try the button below.</p>',
					),
					array(
						'label'   => 'Motion',
						'content' => '<p><strong>Reduced motion is respected.</strong> Counters, carousels and animations check the visitor\'s reduced-motion setting and show the final state instead of animating.</p>',
					),
		),
	)
);

$etublocks_modal = '<!-- wp:etu/modal ' . etublocks_demo_json(
	array(
		'blockId'      => 'demomodal',
		'trigger'      => 'button',
		'buttonText'   => 'Open an accessible dialog',
		'buttonAlign'  => 'left',
		'dialogLabel'  => 'Accessible dialog demo',
		'size'         => 'small',
		'animation'    => 'zoom',
		'accentColor'  => ETUBLOCKS_DEMO_ACCENT,
		'overlayColor' => ETUBLOCKS_DEMO_INK,
	)
) . " -->\n" . $etublocks_modal_inner . "<!-- /wp:etu/modal -->\n";

// Text left, tabs right. The Steps section below mirrors it for a zig-zag rhythm.
$etublocks_content .= etublocks_demo_section(
	etublocks_demo_columns(
		array(
			etublocks_demo_header(
				'Interactive blocks',
				'Real components. Real keyboard support.',
				'Click a tab, or focus one and use the arrow keys. These follow the same WAI-ARIA patterns screen readers expect.',
				false,
				'left'
			)
			. etublocks_demo_spacer( '8px' )
			. $etublocks_modal,
			$etublocks_tabs,
		),
		'center',
		array( '44%', '56%' )
	),
	array(
		'bg'     => '#ffffff',
		'anchor' => 'interactive',
	)
);

/* -------------------------------------------------------------------------
 * 5. How it works.
 * ---------------------------------------------------------------------- */
$etublocks_steps = etublocks_demo_block(
	'steps',
	array(
		'blockId'         => 'demosteps',
		'preset'          => 'connected',
		'accentColor'     => ETUBLOCKS_DEMO_ACCENT,
		'titleColor'      => ETUBLOCKS_DEMO_INK,
		'descColor'       => ETUBLOCKS_DEMO_TEXT,
		'titleTypography' => array(
			'fontSize'   => array(
				'value' => 19,
				'unit'  => 'px',
			),
			'fontWeight' => '700',
		),
		'items'           => array(
				array(
					'title'       => 'Install',
					'description' => 'Add Etu Blocks from Plugins, Add New. It is free on WordPress.org.',
				),
				array(
					'title'       => 'Insert',
					'description' => 'Type / in the editor and search for any Etu block, or browse the Etu Blocks category.',
				),
				array(
					'title'       => 'Style',
					'description' => 'Pick a preset, then adjust colours, spacing and type per device in the sidebar.',
				),
				array(
					'title'       => 'Publish',
					'description' => 'Ship a page that is fast, private and usable by everyone, keyboard and screen reader included.',
				),
			),
	)
);

$etublocks_content .= etublocks_demo_section(
	etublocks_demo_columns(
		array(
			$etublocks_steps,
			etublocks_demo_header(
				'How it works',
				'From install to published in minutes.',
				'No new editor to learn and no shortcodes to remember. Etu Blocks adds to the block editor you already know.',
				false,
				'left'
			),
		),
		'center',
		array( '52%', '48%' )
	),
	array( 'bg' => ETUBLOCKS_DEMO_TINT )
);

/* -------------------------------------------------------------------------
 * Media: video, map and Lottie. Video and map stay local until a visitor clicks.
 * ---------------------------------------------------------------------- */
$etublocks_video = array(
	'blockId'     => 'demovideo',
	'videoType'   => 'youtube',
	'videoUrl'    => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
	'title'       => 'Big Buck Bunny, a short film by the Blender Foundation',
	'showTitle'   => false,
	'autoplay'    => true,
	'aspectRatio' => '16x9',
	'accentColor' => ETUBLOCKS_DEMO_ACCENT,
	'rounded'     => array(
		'value' => 18,
		'unit'  => 'px',
	),
);
if ( '' !== $etublocks_poster_url ) {
	$etublocks_video['posterImage'] = array(
		'url' => $etublocks_poster_url,
		'alt' => '',
	);
}

$etublocks_media_note = static function ( $title, $text ) {
	return etublocks_demo_h(
		$title,
		3,
		array(
			'color'      => '#ffffff',
			'fontSize'   => '20px',
			'fontWeight' => '700',
		)
	)
	. etublocks_demo_p(
		$text,
		array(
			'color'      => ETUBLOCKS_DEMO_MUTED,
			'fontSize'   => '16px',
			'lineHeight' => '1.6',
		)
	);
};

$etublocks_content .= etublocks_demo_section(
	etublocks_demo_header(
		'Media blocks',
		'Video and maps, private until clicked.',
		'Nothing below has contacted YouTube or Google yet. Each block shows a local preview, and loads the real thing only when you ask.',
		true
	)
	. etublocks_demo_columns(
		array(
			etublocks_demo_block( 'video-popup', $etublocks_video )
			. etublocks_demo_spacer( '20px' )
			. $etublocks_media_note( 'Video Popup', 'Press play to open the film in an accessible dialog. Esc closes it and stops playback. Film: Big Buck Bunny, © Blender Foundation, CC BY 3.0.' ),
			etublocks_demo_block(
				'map',
				array(
					'blockId'        => 'demomap',
					'query'          => 'Sydney Opera House, Sydney NSW, Australia',
					'zoom'           => 15,
					'mapType'        => 'm',
					'aspectRatio'    => '4x3',
					'clickToLoad'    => true,
					'title'          => 'Sydney Opera House',
					'address'        => 'Bennelong Point, Sydney NSW 2000, Australia',
					'showInfoCard'   => true,
					'showDirections' => true,
					'accentColor'    => ETUBLOCKS_DEMO_ACCENT,
					'rounded'        => array(
						'value' => 18,
						'unit'  => 'px',
					),
				)
			)
			. etublocks_demo_spacer( '20px' )
			. $etublocks_media_note( 'Google Map', 'No API key needed. The map loads after one click, and directions open in Google Maps.' ),
		),
		'top',
		array( '58%', '42%' )
	)
	. etublocks_demo_spacer( '40px' )
	. etublocks_demo_columns(
		array(
			etublocks_demo_block(
				'lottie',
				array(
					'blockId'    => 'demolottie',
					'source'     => 'url',
					'src'        => set_url_scheme( plugins_url( 'assets/lottie/pulse.json', ETUBLOCKS_FILE ), 'https' ),
					'trigger'    => 'viewport',
					'loop'       => true,
					'speedPct'   => 100,
					'align'      => 'center',
					'decorative' => true,
					'maxWidth'   => array(
						'value' => 160,
						'unit'  => 'px',
					),
				)
			),
			$etublocks_media_note( 'Lottie', 'This pulse is a Lottie animation, played from a JSON file on this site. It starts when it scrolls into view and stays still for visitors who prefer reduced motion. Upload your own .json or .lottie file.' ),
		),
		'center',
		array( '22%', '78%' )
	),
	array(
		'gradient' => 'linear-gradient(180deg,#0f0c29 0%,#1a1440 100%)',
		'anchor'   => 'media',
	)
);

/* -------------------------------------------------------------------------
 * Before / After, then a photo carousel (core Image blocks inside Slides).
 * ---------------------------------------------------------------------- */
$etublocks_ba_after  = etublocks_demo_photo( 'peaks' );
$etublocks_ba_before = $etublocks_ba_after ? etublocks_demo_photo( 'peaks', true ) : array();
if ( $etublocks_ba_after && $etublocks_ba_before ) {
	$etublocks_ba_images = array(
		'beforeImage' => array(
			'id'  => $etublocks_ba_before['id'],
			'url' => $etublocks_ba_before['url'],
			'alt' => $etublocks_ba_before['alt'],
		),
		'afterImage'  => array(
			'id'  => $etublocks_ba_after['id'],
			'url' => $etublocks_ba_after['url'],
			'alt' => $etublocks_ba_after['alt'] . ', in full colour',
		),
		'beforeLabel' => 'Original',
		'afterLabel'  => 'Edited',
		'aspectRatio' => '3x2',
	);
	$etublocks_ba_lead = 'Compare an original photo with the edited one. The slider is a real range input, so it works with a keyboard and screen readers, not just a mouse.';
} elseif ( '' !== $etublocks_before_url && '' !== $etublocks_after_url ) {
	$etublocks_ba_images = array(
		'beforeImage' => array(
			'url' => $etublocks_before_url,
			'alt' => 'A plain, unstyled landing page',
		),
		'afterImage'  => array(
			'url' => $etublocks_after_url,
			'alt' => 'The same landing page, designed with a hero and feature cards',
		),
		'beforeLabel' => 'Before',
		'afterLabel'  => 'After',
		'aspectRatio' => '16x9',
	);
	$etublocks_ba_lead = 'The slider is a real range input, so it works with a keyboard and screen readers, not just a mouse.';
} else {
	$etublocks_ba_images = array();
}

$etublocks_ba_inner = '';
if ( $etublocks_ba_images ) {
	$etublocks_ba_inner .= etublocks_demo_header(
		'Before / After',
		'Show the difference. Drag, or use your arrow keys.',
		$etublocks_ba_lead
	)
	. etublocks_demo_narrow(
		etublocks_demo_block(
			'before-after',
			array_merge(
				array(
					'blockId'       => 'demobeforeafter',
					'showLabels'    => true,
					'startPosition' => 50,
					'orientation'   => 'horizontal',
					'accentColor'   => ETUBLOCKS_DEMO_ACCENT,
					'rounded'       => array(
						'value' => 18,
						'unit'  => 'px',
					),
				),
				$etublocks_ba_images
			)
		),
		'980px'
	);
}

// The carousel needs at least three photos to make sense.
$etublocks_gallery = array();
foreach ( array( 'tropics', 'palms', 'lake', 'butterfly', 'aurora' ) as $etublocks_key ) {
	$etublocks_photo = etublocks_demo_photo( $etublocks_key );
	if ( $etublocks_photo ) {
		$etublocks_gallery[] = "<!-- wp:etu/slide -->
<div class=\"wp-block-etu-slide etu-slide\">" . etublocks_demo_image( $etublocks_photo, '4/3', $etublocks_photo['alt'] ) . "</div>
<!-- /wp:etu/slide -->
";
	}
}
if ( count( $etublocks_gallery ) >= 3 ) {
	$etublocks_ba_inner .= ( '' !== $etublocks_ba_inner ? etublocks_demo_spacer( '96px' ) : '' )
		. etublocks_demo_header(
			'Slides',
			'A carousel for any block.',
			'These are ordinary Image blocks inside the Slides carousel. Swipe, use the arrows, or Tab to the dots. Photos: WordPress Photo Directory, CC0.'
		)
		. '<!-- wp:etu/slides ' . etublocks_demo_json(
			array(
				'blockId'       => 'demogallery',
				'ariaLabel'     => 'Photo carousel',
				'perView'       => array(
					'desktop' => 3,
					'tablet'  => 2,
					'mobile'  => 1,
				),
				'gap'           => array(
					'value' => 20,
					'unit'  => 'px',
				),
				'showArrows'    => true,
				'arrowPosition' => 'edge',
				'showDots'      => true,
				'autoplay'      => false,
				'loop'          => true,
				'accentColor'   => ETUBLOCKS_DEMO_ACCENT,
			)
		) . " -->
" . implode( '', $etublocks_gallery ) . "<!-- /wp:etu/slides -->
";
}

if ( '' !== $etublocks_ba_inner ) {
	$etublocks_content .= etublocks_demo_section( $etublocks_ba_inner, array( 'bg' => '#ffffff' ) );
}

/* -------------------------------------------------------------------------
 * Testimonials in a carousel (placeholder people, clearly labelled).
 * ---------------------------------------------------------------------- */
$etublocks_quote = static function ( $id, $quote, $name, $role, $avatar ) {
	$block = etublocks_demo_block(
		'testimonial',
		array(
			'blockId'         => $id,
			'quote'           => $quote,
			'authorName'      => $name,
			'authorRole'      => $role,
			'avatarUrl'       => $avatar,
			'rating'          => 5,
			'showRating'      => true,
			'preset'          => 'card',
			'contentAlign'    => 'left',
			'accentColor'     => ETUBLOCKS_DEMO_ACCENT,
			'quoteColor'      => ETUBLOCKS_DEMO_INK,
			'authorColor'     => ETUBLOCKS_DEMO_INK,
			'quoteTypography' => array(
				'fontSize'   => array(
					'value' => 18,
					'unit'  => 'px',
				),
				'lineHeight' => 1.6,
			),
		)
	);
	return "<!-- wp:etu/slide -->\n<div class=\"wp-block-etu-slide etu-slide\">" . $block . "</div>\n<!-- /wp:etu/slide -->\n";
};

$etublocks_slides = '<!-- wp:etu/slides ' . etublocks_demo_json(
	array(
		'blockId'       => 'demoslides',
		'ariaLabel'     => 'Sample testimonials',
		'perView'       => array(
			'desktop' => 2,
			'tablet'  => 2,
			'mobile'  => 1,
		),
		'gap'           => array(
			'value' => 24,
			'unit'  => 'px',
		),
		'showArrows'    => true,
		'arrowPosition' => 'bottom',
		'showDots'      => true,
		'autoplay'      => false,
		'loop'          => true,
		'accentColor'   => ETUBLOCKS_DEMO_ACCENT,
	)
) . " -->\n"
	. $etublocks_quote( 'demoq1', 'Northwind rebuilt our booking page in two weeks. It finally works with a screen reader, and two customers wrote in just to say thanks.', 'Casey Customer', 'Owner, Sample Bakery', etublocks_demo_face( 'casey', 'CC', '#635bff', '#a855f7' ) )
	. $etublocks_quote( 'demoq2', 'Our new landing page loads instantly on a phone. Sign-ups went up the week it launched.', 'Morgan Client', 'Marketing lead, Placeholder Co.', etublocks_demo_face( 'morgan', 'MC', '#0ea5e9', '#635bff' ) )
	. $etublocks_quote( 'demoq3', 'Clear pricing, a FAQ that answers real questions, and a contact map. Exactly what we asked for.', 'Taylor Buyer', 'Founder, Demo Studio', etublocks_demo_face( 'taylor', 'TB', '#a855f7', '#f472b6' ) )
	. $etublocks_quote( 'demoq4', 'They kept the site fast and private. Videos and maps load only when a visitor wants them.', 'Jamie Patron', 'Web manager, Example Clinic', etublocks_demo_face( 'jamie', 'JP', '#4b45d6', '#22d3ee' ) )
	. "<!-- /wp:etu/slides -->\n";

$etublocks_content .= etublocks_demo_section(
	etublocks_demo_header(
		'Testimonials · Sample content',
		'Let your customers tell the story.',
		'Testimonial cards inside the Slides carousel. Use the arrows, the dots or swipe. The people and quotes are placeholders for a fictional studio.'
	)
	. $etublocks_slides
	. etublocks_demo_spacer( '40px' )
	. etublocks_demo_block(
		'star-rating',
		array(
			'blockId'      => 'demorating',
			'rating'       => 4.8,
			'maxStars'     => 5,
			'showValue'    => true,
			'label'        => 'Sample average rating',
			'preset'       => 'star',
			'contentAlign' => 'center',
			'accentColor'  => '#d97706',
			'size'         => array(
				'value' => 28,
				'unit'  => 'px',
			),
		)
	),
	array( 'bg' => ETUBLOCKS_DEMO_TINT )
);

/* -------------------------------------------------------------------------
 * 6. Marketing blocks (clearly labelled sample content).
 * ---------------------------------------------------------------------- */
$etublocks_feature = static function ( $text, $included = true ) {
	return array(
		'text'     => $text,
		'included' => $included,
	);
};

$etublocks_plan = static function ( $name, $badge, $hi, $price, $yearly, $desc, array $features, $button ) {
	return array(
		'name'         => $name,
		'badge'        => $badge,
		'highlighted'  => $hi,
		'currency'     => '$',
		'price'        => $price,
		'priceYearly'  => $yearly,
		'period'       => '/mo',
		'periodYearly' => '/yr',
		'description'  => $desc,
		'features'     => $features,
		'buttonText'   => $button,
		'buttonUrl'    => '#pricing',
	);
};

$etublocks_content .= etublocks_demo_section(
	etublocks_demo_header(
		'Marketing blocks · Sample content',
		'Everything a page that sells needs.',
		'A pricing table with a monthly and yearly switch, and a countdown for your launch. The plans below are examples: swap in your own.',
		true
	)
	. etublocks_demo_block(
		'pricing-table',
		array(
			'blockId'        => 'demopricing',
			'preset'         => 'modern',
			'columns'        => '3',
			'enableBilling'  => true,
			'monthlyLabel'   => 'Monthly',
			'yearlyLabel'    => 'Yearly',
			'yearlyBadge'    => 'Save 20%',
			'accentColor'    => ETUBLOCKS_DEMO_ACCENT,
			'cardBackground' => '#ffffff',
			'headingColor'   => ETUBLOCKS_DEMO_INK,
			'priceColor'     => ETUBLOCKS_DEMO_INK,
			'textColor'      => ETUBLOCKS_DEMO_TEXT,
			'plans'          => array(
				$etublocks_plan( 'Starter', '', false, '0', '0', 'For trying things out', array( $etublocks_feature( '1 website' ), $etublocks_feature( 'Community support' ), $etublocks_feature( 'Custom domain', false ), $etublocks_feature( 'Team seats', false ) ), 'Start free' ),
				$etublocks_plan( 'Growth', 'Most popular', true, '19', '182', 'For growing businesses', array( $etublocks_feature( '5 websites' ), $etublocks_feature( 'Priority support' ), $etublocks_feature( 'Custom domain' ), $etublocks_feature( 'Team seats', false ) ), 'Choose Growth' ),
				$etublocks_plan( 'Scale', '', false, '49', '470', 'For teams and agencies', array( $etublocks_feature( 'Unlimited websites' ), $etublocks_feature( 'Priority support' ), $etublocks_feature( 'Custom domain' ), $etublocks_feature( '10 team seats' ) ), 'Choose Scale' ),
			),
		)
	)
	. etublocks_demo_spacer( '64px' )
	. etublocks_demo_p(
		'Sample launch offer ends in',
		array(
			'align'         => 'center',
			'color'         => ETUBLOCKS_DEMO_MUTED,
			'fontSize'      => '13px',
			'fontWeight'    => '700',
			'letterSpacing' => '0.14em',
			'textTransform' => 'uppercase',
		)
	)
	. etublocks_demo_block(
		'countdown',
		array(
			'blockId'       => 'democountdown',
			'mode'          => 'evergreen',
			'evDays'        => 3,
			'evHours'       => 0,
			'evMinutes'     => 0,
			'showLabels'    => true,
			'preset'        => 'cards',
			'contentAlign'  => 'center',
			'onComplete'    => 'message',
			'completedText' => 'The sample offer has ended. Reload to start it again.',
			'accentColor'   => ETUBLOCKS_DEMO_ACCENT,
			'numberColor'   => ETUBLOCKS_DEMO_INK,
			'labelColor'    => ETUBLOCKS_DEMO_ACCENT,
		)
	),
	array(
		'gradient' => 'linear-gradient(180deg,#0f0c29 0%,#1a1440 100%)',
		'anchor'   => 'pricing',
	)
);

/* -------------------------------------------------------------------------
 * Comparison table (same sample plans as the pricing table).
 * ---------------------------------------------------------------------- */
$etublocks_cell = static function ( $type, $text = '' ) {
	return array(
		'type' => $type,
		'text' => $text,
	);
};

$etublocks_content .= etublocks_demo_section(
	etublocks_demo_header(
		'Compare plans · Sample content',
		'Make the choice obvious.',
		'The Comparison Table block. Ticks and crosses carry text for screen readers, never colour alone.'
	)
	. etublocks_demo_narrow(
		etublocks_demo_block(
			'comparison-table',
			array(
				'blockId'      => 'democompare',
				'preset'       => 'modern',
				'cellAlign'    => 'center',
				'stripe'       => true,
				'accentColor'  => ETUBLOCKS_DEMO_ACCENT,
				'headingColor' => ETUBLOCKS_DEMO_INK,
				'textColor'    => ETUBLOCKS_DEMO_TEXT,
				'stripeColor'  => '#f8f8fd',
				'columns'      => array(
					array(
						'title'       => 'Starter',
						'badge'       => '',
						'highlighted' => false,
						'buttonText'  => 'Start free',
						'buttonUrl'   => '#pricing',
					),
					array(
						'title'       => 'Growth',
						'badge'       => 'Most popular',
						'highlighted' => true,
						'buttonText'  => 'Choose Growth',
						'buttonUrl'   => '#pricing',
					),
					array(
						'title'       => 'Scale',
						'badge'       => '',
						'highlighted' => false,
						'buttonText'  => 'Choose Scale',
						'buttonUrl'   => '#pricing',
					),
				),
				'rows'         => array(
					array(
						'label' => 'Websites',
						'cells' => array( $etublocks_cell( 'text', '1' ), $etublocks_cell( 'text', '5' ), $etublocks_cell( 'text', 'Unlimited' ) ),
					),
					array(
						'label' => 'Custom domain',
						'cells' => array( $etublocks_cell( 'cross' ), $etublocks_cell( 'check' ), $etublocks_cell( 'check' ) ),
					),
					array(
						'label' => 'Priority support',
						'cells' => array( $etublocks_cell( 'cross' ), $etublocks_cell( 'check' ), $etublocks_cell( 'check' ) ),
					),
					array(
						'label' => 'Analytics',
						'cells' => array( $etublocks_cell( 'text', 'Basic' ), $etublocks_cell( 'text', 'Advanced' ), $etublocks_cell( 'text', 'Advanced' ) ),
					),
					array(
						'label' => 'Team seats',
						'cells' => array( $etublocks_cell( 'cross' ), $etublocks_cell( 'cross' ), $etublocks_cell( 'text', '10' ) ),
					),
				),
			)
		),
		'980px'
	),
	array( 'bg' => '#ffffff' )
);

/* -------------------------------------------------------------------------
 * Team (placeholder people, clearly labelled).
 * ---------------------------------------------------------------------- */
$etublocks_member = static function ( $id, $name, $role, $bio, $avatar ) {
	return etublocks_demo_block(
		'team-member',
		array(
			'blockId'        => $id,
			'name'           => $name,
			'role'           => $role,
			'bio'            => $bio,
			'avatarUrl'      => $avatar,
			'preset'         => 'card',
			'contentAlign'   => 'center',
			'accentColor'    => ETUBLOCKS_DEMO_ACCENT,
			'nameColor'      => ETUBLOCKS_DEMO_INK,
			'roleColor'      => ETUBLOCKS_DEMO_ACCENT,
			'bioColor'       => ETUBLOCKS_DEMO_TEXT,
			'nameTypography' => array(
				'fontSize'   => array(
					'value' => 20,
					'unit'  => 'px',
				),
				'fontWeight' => '700',
			),
			'socialWebsite'  => 'https://example.com',
			'socialEmail'    => 'hello@example.com',
		)
	);
};

$etublocks_content .= etublocks_demo_section(
	etublocks_demo_header(
		'Team · Sample content',
		'Introduce the people behind the work.',
		'Team Member cards with four layouts and labelled social links. These people are placeholders.'
	)
	. etublocks_demo_columns(
		array(
			$etublocks_member( 'demot1', 'Alex Example', 'Founder & designer', 'Turns rough ideas into calm, readable pages.', etublocks_demo_face( 'alex', 'AE', '#635bff', '#a855f7' ) ),
			$etublocks_member( 'demot2', 'Sam Sample', 'Developer', 'Keeps every page fast, tidy and keyboard friendly.', etublocks_demo_face( 'sam', 'SS', '#0ea5e9', '#635bff' ) ),
			$etublocks_member( 'demot3', 'Jordan Placeholder', 'Accessibility lead', 'Tests with screen readers before anything ships.', etublocks_demo_face( 'jordan', 'JO', '#a855f7', '#f472b6' ) ),
			$etublocks_member( 'demot4', 'Riley Demo', 'Content strategist', 'Writes copy that is short, clear and useful.', etublocks_demo_face( 'riley', 'RD', '#4b45d6', '#22d3ee' ) ),
		)
	),
	array( 'bg' => ETUBLOCKS_DEMO_TINT )
);

/* -------------------------------------------------------------------------
 * Progress bars + the real Etu Blocks timeline.
 * ---------------------------------------------------------------------- */
$etublocks_bar = static function ( $id, $label, $value ) {
	return etublocks_demo_block(
		'progress-bar',
		array(
			'blockId'         => $id,
			'label'           => $label,
			'value'           => $value,
			'showValue'       => true,
			'preset'          => 'rounded',
			'accentColor'     => ETUBLOCKS_DEMO_ACCENT,
			'trackColor'      => '#e9e8fb',
			'labelColor'      => ETUBLOCKS_DEMO_INK,
			'height'          => array(
				'value' => 12,
				'unit'  => 'px',
			),
			'labelTypography' => array(
				'fontSize'   => array(
					'value' => 16,
					'unit'  => 'px',
				),
				'fontWeight' => '600',
			),
			'blockMargin'     => array( 'bottom' => '22px' ),
		)
	);
};

$etublocks_content .= etublocks_demo_section(
	etublocks_demo_columns(
		array(
			etublocks_demo_header(
				'Progress Bar · Sample content',
				'Show how far along things are.',
				'Each bar has real progressbar semantics, so screen readers announce the value.',
				false,
				'left'
			)
			. etublocks_demo_spacer( '12px' )
			. $etublocks_bar( 'demop1', 'Design', 100 )
			. $etublocks_bar( 'demop2', 'Content', 85 )
			. $etublocks_bar( 'demop3', 'Accessibility review', 100 )
			. $etublocks_bar( 'demop4', 'Search optimisation', 70 ),
			etublocks_demo_header(
				'Timeline',
				'The story so far.',
				'',
				false,
				'left'
			)
			. etublocks_demo_spacer( '12px' )
			. etublocks_demo_block(
				'timeline',
				array(
					'blockId'         => 'demotimeline',
					'preset'          => 'line',
					'accentColor'     => ETUBLOCKS_DEMO_ACCENT,
					'dateColor'       => ETUBLOCKS_DEMO_ACCENT,
					'titleColor'      => ETUBLOCKS_DEMO_INK,
					'descColor'       => ETUBLOCKS_DEMO_TEXT,
					'titleTypography' => array(
						'fontSize'   => array(
							'value' => 19,
							'unit'  => 'px',
						),
						'fontWeight' => '700',
					),
					'items'           => array(
						array(
							'date'        => 'Sep 2026',
							'title'       => 'Etu Blocks 1.0',
							'description' => '29 accessible blocks arrive on WordPress.org.',
						),
						array(
							'date'        => 'Nov 2026',
							'title'       => 'Version 1.0.1',
							'description' => 'A clearer name and listing, so the right people find it.',
						),
						array(
							'date'        => 'Dec 2026',
							'title'       => 'Live preview',
							'description' => 'This page. Try every block before you install.',
						),
						array(
							'date'        => 'Next',
							'title'       => 'More free blocks',
							'description' => 'New blocks and controls, built to the same standard.',
						),
					),
				)
			),
		),
		'top',
		array( '50%', '50%' )
	),
	array( 'bg' => '#ffffff' )
);

/* -------------------------------------------------------------------------
 * Dynamic blocks: Taxonomy + Post Grid (carousel), fed by the sample posts.
 * ---------------------------------------------------------------------- */
$etublocks_content .= etublocks_demo_section(
	etublocks_demo_header(
		'Dynamic blocks',
		'Your posts, presented beautifully.',
		'Taxonomy and Post Grid read your real content and stay up to date on their own. The posts here are samples.'
	)
	. etublocks_demo_block(
		'taxonomy',
		array(
			'blockId'         => 'demotaxonomy',
			'taxonomy'        => 'category',
			'layout'          => 'grid',
			'columns'         => '3',
			'imageSource'     => 'auto',
			'showCount'       => true,
			'showDescription' => true,
			'hideEmpty'       => true,
			'orderBy'         => 'name',
			'order'           => 'asc',
			'accentColor'     => ETUBLOCKS_DEMO_ACCENT,
			'textColor'       => ETUBLOCKS_DEMO_INK,
		)
	)
	. etublocks_demo_spacer( '48px' )
	. etublocks_demo_block(
		'post-grid',
		array(
			'blockId'         => 'demopostgrid',
			'postType'        => 'post',
			'perPage'         => 6,
			'orderBy'         => 'date',
			'order'           => 'desc',
			'layout'          => 'carousel',
			'carouselPerView' => array(
				'desktop' => 3,
				'tablet'  => 2,
				'mobile'  => 1,
			),
			'cardStyle'       => 'elevated',
			'hoverEffect'     => 'lift',
			'showImage'       => true,
			'imageRatio'      => 'landscape',
			'showExcerpt'     => true,
			'excerptLength'   => 16,
			'showMeta'        => true,
			'showCategory'    => true,
			'showArrows'      => true,
			'showDots'        => true,
			'accentColor'     => ETUBLOCKS_DEMO_ACCENT,
			'titleColor'      => ETUBLOCKS_DEMO_INK,
			'textColor'       => ETUBLOCKS_DEMO_TEXT,
			'titleTypography' => array(
				'fontSize'   => array(
					'value' => 19,
					'unit'  => 'px',
				),
				'fontWeight' => '700',
			),
		)
	),
	array( 'bg' => ETUBLOCKS_DEMO_TINT )
);

/* -------------------------------------------------------------------------
 * Post Filter.
 * ---------------------------------------------------------------------- */
$etublocks_content .= etublocks_demo_section(
	etublocks_demo_header(
		'Post Filter',
		'Let visitors find what they need.',
		'Search as you type or pick a category. Results update in place, and the count is announced to screen readers.'
	)
	. etublocks_demo_block(
		'post-filter',
		array(
			'blockId'          => 'demopostfilter',
			'postType'         => 'post',
			'filterTaxonomies' => array( 'category' ),
			'enableSearch'     => true,
			'enableReset'      => true,
			'perPage'          => 6,
			'columns'          => '3',
			'orderBy'          => 'date',
			'order'            => 'desc',
			'cardStyle'        => 'card',
			'showImage'        => true,
			'imageRatio'       => 'landscape',
			'hoverEffect'      => 'lift',
			'showCategory'     => true,
			'showDate'         => true,
			'showExcerpt'      => true,
			'excerptWords'     => 14,
			'accentColor'      => ETUBLOCKS_DEMO_ACCENT,
			'titleColor'       => ETUBLOCKS_DEMO_INK,
			'textColor'        => ETUBLOCKS_DEMO_TEXT,
		)
	),
	array( 'bg' => '#ffffff' )
);

/* -------------------------------------------------------------------------
 * 7. Every block, in a sortable, searchable data table.
 * ---------------------------------------------------------------------- */
$etublocks_rows = array(
	array( 'Banner', 'Marketing', 'Hero with image, overlay and buttons' ),
	array( 'Call to Action', 'Marketing', 'Bold heading, text and two buttons' ),
	array( 'Comparison Table', 'Marketing', 'Plans side by side' ),
	array( 'Countdown', 'Marketing', 'Date or evergreen timer' ),
	array( 'Pricing Table', 'Marketing', 'Plans with a monthly / yearly switch' ),
	array( 'Counter', 'Content', 'Animated number' ),
	array( 'Data Table', 'Content', 'Sortable, searchable table' ),
	array( 'Icon List', 'Content', 'Checklist with icons' ),
	array( 'Info Box', 'Content', 'Icon, heading and text card' ),
	array( 'Progress Bar', 'Content', 'Labelled progress bar' ),
	array( 'Star Rating', 'Content', 'Rating with a text alternative' ),
	array( 'Steps', 'Content', 'Numbered process' ),
	array( 'Table of Contents', 'Content', 'Built from your headings' ),
	array( 'Team Member', 'Content', 'Profile card with social links' ),
	array( 'Testimonial', 'Content', 'Quote card with rating' ),
	array( 'Timeline', 'Content', 'Milestones on a line' ),
	array( 'FAQ', 'Interactive', 'Accordion with optional schema' ),
	array( 'Modal / Popup', 'Interactive', 'Accessible dialog' ),
	array( 'Notice', 'Interactive', 'Dismissible notice or bar' ),
	array( 'Slides', 'Interactive', 'Carousel for any blocks' ),
	array( 'Tabs', 'Interactive', 'Tabs with arrow-key support' ),
	array( 'Before / After', 'Media', 'Image comparison slider' ),
	array( 'Google Map', 'Media', 'Map behind a click-to-load preview' ),
	array( 'Lottie', 'Media', 'Lottie and dotLottie animation' ),
	array( 'Social Share', 'Media', 'Share links and copy link' ),
	array( 'Video Popup', 'Media', 'Video in a dialog, loaded on click' ),
	array( 'Post Filter', 'Dynamic', 'Live search and category filters' ),
	array( 'Post Grid', 'Dynamic', 'Posts as grid, masonry or carousel' ),
	array( 'Taxonomy', 'Dynamic', 'Browse categories or tags' ),
);

$etublocks_content .= etublocks_demo_section(
	etublocks_demo_header(
		'The full library',
		'All 29 blocks, at a glance.',
		'Search by name, or select a column heading to sort. This list is itself a Data Table block.'
	)
	. etublocks_demo_block(
		'data-table',
		array(
			'blockId'      => 'demotable',
			'caption'      => 'All Etu Blocks blocks',
			'columns'      => array(
				array(
					'label' => 'Block',
					'align' => 'left',
					'type'  => 'text',
				),
				array(
					'label' => 'Group',
					'align' => 'left',
					'type'  => 'text',
				),
				array(
					'label' => 'What it does',
					'align' => 'left',
					'type'  => 'text',
				),
			),
			'rows'         => $etublocks_rows,
			'sortable'     => true,
			'searchable'   => true,
			'stickyHeader' => false,
			'striped'      => true,
			'bordered'     => false,
			'compact'      => false,
			'responsive'   => 'stack',
			'headerBg'     => ETUBLOCKS_DEMO_INK,
			'headerColor'  => '#ffffff',
			'accentColor'  => ETUBLOCKS_DEMO_ACCENT,
			'stripeColor'  => '#f8f8fd',
		)
	),
	array(
		'bg'     => ETUBLOCKS_DEMO_TINT,
		'width'  => '920px',
		'anchor' => 'blocks',
	)
);

/* -------------------------------------------------------------------------
 * 8. What you will not find.
 * ---------------------------------------------------------------------- */
$etublocks_content .= etublocks_demo_section(
	etublocks_demo_header(
		'Promises',
		'What you will never find here.',
		''
	)
	. etublocks_demo_narrow(
		etublocks_demo_block(
			'icon-list',
			array(
				'blockId'     => 'demolist',
				'preset'      => 'boxed',
				'columns'     => '2',
				'accentColor' => ETUBLOCKS_DEMO_ACCENT,
				'iconColor'   => ETUBLOCKS_DEMO_ACCENT,
				'textColor'   => ETUBLOCKS_DEMO_INK,
				'items'       => array(
					array(
						'icon' => '✓',
						'text' => 'No locked panels or upgrade nags',
					),
					array(
						'icon' => '✓',
						'text' => 'No jQuery on your visitors\' pages',
					),
					array(
						'icon' => '✓',
						'text' => 'No tracking or phone-home calls',
					),
					array(
						'icon' => '✓',
						'text' => 'No third-party requests before consent',
					),
					array(
						'icon' => '✓',
						'text' => 'No shortcodes or proprietary format',
					),
					array(
						'icon' => '✓',
						'text' => 'No meaning carried by colour alone',
					),
				),
			)
		),
		'920px'
	),
	array( 'bg' => '#ffffff' )
);

/* -------------------------------------------------------------------------
 * 9. FAQ.
 * ---------------------------------------------------------------------- */
$etublocks_content .= etublocks_demo_section(
	etublocks_demo_header(
		'Questions',
		'Frequently asked.',
		''
	)
	. etublocks_demo_narrow(
		etublocks_demo_block(
			'faq',
			array(
				'blockId'           => 'demofaq',
				'preset'            => 'boxed',
				'allowMultipleOpen' => false,
				'showSchema'        => false,
				'accentColor'       => ETUBLOCKS_DEMO_ACCENT,
				'questionColor'     => ETUBLOCKS_DEMO_INK,
				'answerColor'       => ETUBLOCKS_DEMO_TEXT,
				'items'             => array(
					array(
						'question' => 'Is Etu Blocks really free?',
						'answer'   => 'Yes. Every block and every control on this page comes from the free plugin on WordPress.org. Nothing is locked behind an upgrade.',
					),
					array(
						'question' => 'Will it work with my theme?',
						'answer'   => 'Yes. Etu Blocks works with block themes and classic themes. Blocks inherit your theme\'s fonts, and you can override colours, spacing and typography per block.',
					),
					array(
						'question' => 'What does accessible mean here?',
						'answer'   => 'Every interactive block is built to WCAG 2.2 AA: fully keyboard operable, with correct roles and states, visible focus, and support for reduced motion.',
					),
					array(
						'question' => 'Will it slow my site down?',
						'answer'   => 'Scripts load only on pages that use a block, they run on the WordPress Interactivity API, and content is rendered on the server first. There is no jQuery.',
					),
					array(
						'question' => 'Do maps and videos track my visitors?',
						'answer'   => 'Not until they choose to. Map and video blocks show a lightweight preview and contact Google or YouTube only after a visitor clicks.',
					),
				),
			)
		),
		'820px'
	),
	array(
		'bg'     => ETUBLOCKS_DEMO_TINT,
		'anchor' => 'faq',
	)
);

/* -------------------------------------------------------------------------
 * 10. Closing call to action.
 * ---------------------------------------------------------------------- */
$etublocks_content .= etublocks_demo_section(
	etublocks_demo_block(
		'cta',
		array(
			'blockId'           => 'democta',
			'preset'            => 'banner',
			'heading'           => 'Start building pages everyone can use.',
			'description'       => 'Etu Blocks is free on WordPress.org. Keep exploring this page, or open it in the editor and make it yours.',
			'primaryText'       => 'Get Etu Blocks free',
			'primaryUrl'        => 'https://wordpress.org/plugins/etu-blocks/',
			'secondaryText'     => $etublocks_edit_text,
			'secondaryUrl'      => $etublocks_edit_url,
			'buttonNewTab'      => false,
			'contentAlign'      => 'center',
			'accentColor'       => ETUBLOCKS_DEMO_ACCENT,
			'headingColor'      => '#ffffff',
			'descriptionColor'  => 'rgba(255,255,255,0.85)',
			'headingTypography' => array(
				'fontSize'      => array(
					'value' => 44,
					'unit'  => 'px',
				),
				'fontWeight'    => '800',
				'letterSpacing' => array(
					'value' => -1,
					'unit'  => 'px',
				),
				'lineHeight'    => 1.1,
			),
			'blockPadding'      => array(
				'top'    => '72px',
				'right'  => '48px',
				'bottom' => '72px',
				'left'   => '48px',
			),
		)
	)
	. etublocks_demo_spacer( '40px' )
	. etublocks_demo_p(
		'Know someone building with WordPress? Share Etu Blocks.',
		array(
			'align'      => 'center',
			'color'      => ETUBLOCKS_DEMO_TEXT,
			'fontSize'   => '16px',
			'fontWeight' => '600',
		)
	)
	. etublocks_demo_block(
		'social-share',
		array(
			'blockId'        => 'demoshare',
			'preset'         => 'solid',
			'buttonShape'    => 'pill',
			'shareAlign'     => 'center',
			'showLabels'     => true,
			'useBrandColors' => false,
			'networks'       => array( 'x', 'linkedin', 'facebook', 'reddit', 'email', 'copy' ),
			'shareUrl'       => 'https://wordpress.org/plugins/etu-blocks/',
			'shareText'      => 'Etu Blocks: accessible blocks and page builder for the WordPress block editor',
			'openInNewTab'   => true,
			'accentColor'    => ETUBLOCKS_DEMO_ACCENT,
		)
	),
	array(
		'bg'  => '#ffffff',
		'pad' => '96px',
	)
);

/* -------------------------------------------------------------------------
 * Save, make it the front page, tidy the site.
 * ---------------------------------------------------------------------- */
// wp_update_post() unslashes its input, which would turn the serializer's
// < escapes into literal "u003c" text. Slash first, as core does.
wp_update_post(
	array(
		'ID'           => (int) $etublocks_page_id,
		'post_content' => wp_slash( $etublocks_content ),
	)
);

// Hide the page title: the hero carries the heading. Use the theme's own
// title-less template when it has one; otherwise keep the default.
$etublocks_templates = function_exists( 'get_block_templates' ) ? get_block_templates( array( 'post_type' => 'page' ) ) : array();
foreach ( $etublocks_templates as $etublocks_tpl ) {
	if ( in_array( $etublocks_tpl->slug, array( 'page-no-title', 'blank', 'page-blank' ), true ) ) {
		update_post_meta( (int) $etublocks_page_id, '_wp_page_template', $etublocks_tpl->slug );
		break;
	}
}

// Remove the default sample content so the header menu shows only the demo.
foreach ( array( 'sample-page' => 'page', 'hello-world' => 'post' ) as $etublocks_slug => $etublocks_type ) {
	$etublocks_default = get_page_by_path( $etublocks_slug, OBJECT, $etublocks_type );
	if ( $etublocks_default ) {
		wp_delete_post( (int) $etublocks_default->ID, true );
	}
}

update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', (int) $etublocks_page_id );
// The public site keeps the title its owner chose (it is also the SEO title).
if ( ! $etublocks_public ) {
	update_option( 'blogname', 'Etu Blocks' );
}
update_option( 'blogdescription', 'Accessible blocks and page builder for the block editor' );

// Skip the editor's "Welcome to the editor" guide, so "Edit this page" opens
// straight onto the blocks.
$etublocks_user_id = get_current_user_id();
if ( $etublocks_user_id ) {
	global $wpdb;
	update_user_meta(
		$etublocks_user_id,
		$wpdb->get_blog_prefix() . 'persisted_preferences',
		array(
			'core'           => array( 'welcomeGuide' => false ),
			'core/edit-post' => array( 'welcomeGuide' => false ),
			'_modified'      => gmdate( 'Y-m-d\TH:i:s.v\Z' ),
		)
	);
}

/* -------------------------------------------------------------------------
 * Site header and footer: logo, a menu of section links, a download button.
 * Only when the theme's own header and footer are still untouched, so a site
 * owner's custom header is never replaced.
 * ---------------------------------------------------------------------- */
$etublocks_theme = get_stylesheet();
$etublocks_parts = array();
foreach ( array( 'header', 'footer' ) as $etublocks_area ) {
	$etublocks_part = function_exists( 'get_block_template' ) ? get_block_template( $etublocks_theme . '//' . $etublocks_area, 'wp_template_part' ) : null;
	if ( $etublocks_part && 'theme' === $etublocks_part->source ) {
		$etublocks_parts[] = $etublocks_area;
	}
}

if ( $etublocks_parts ) {
	$etublocks_home  = set_url_scheme( home_url( '/' ), 'https' );
	$etublocks_wporg = 'https://wordpress.org/plugins/etu-blocks/';

	// Logo and site icon: the plugin icon.
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	foreach ( array( 'https://ps.w.org/etu-blocks/assets/icon-256x256.png', 'https://raw.githubusercontent.com/rayetun/etu-blocks/main/.wordpress-org/icon-256x256.png' ) as $etublocks_icon_src ) {
		$etublocks_tmp = download_url( $etublocks_icon_src, 20 );
		if ( is_wp_error( $etublocks_tmp ) ) {
			continue;
		}
		$etublocks_icon_id = media_handle_sideload(
			array(
				'name'     => 'etu-blocks-icon.png',
				'tmp_name' => $etublocks_tmp,
			),
			0,
			'Etu Blocks'
		);
		if ( is_wp_error( $etublocks_icon_id ) ) {
			@unlink( $etublocks_tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Temp file.
			continue;
		}
		update_option( 'site_logo', (int) $etublocks_icon_id );
		update_option( 'site_icon', (int) $etublocks_icon_id );
		break;
	}
	// No logo, no empty slot: the logo block renders nothing without one.

	// The menu: links to sections of the landing page.
	$etublocks_links = '';
	foreach ( array( 'Blocks' => '#blocks', 'Interactive' => '#interactive', 'Media' => '#media', 'FAQ' => '#faq' ) as $etublocks_label => $etublocks_hash ) {
		$etublocks_links .= '<!-- wp:navigation-link ' . serialize_block_attributes(
			array(
				'label'          => $etublocks_label,
				'url'            => $etublocks_home . $etublocks_hash,
				'kind'           => 'custom',
				'isTopLevelLink' => true,
			)
		) . ' /-->';
	}
	$etublocks_nav_id = wp_insert_post(
		array(
			'post_type'    => 'wp_navigation',
			'post_status'  => 'publish',
			'post_title'   => 'Etu Blocks demo',
			'post_content' => wp_slash( $etublocks_links ),
		)
	);
	$etublocks_nav_ref = ( $etublocks_nav_id && ! is_wp_error( $etublocks_nav_id ) ) ? '"ref":' . (int) $etublocks_nav_id . ',' : '';

	// The public site sends visitors to the Live Preview; the Live Preview
	// already is the editor, so it points to the public demo instead.
	$etublocks_link2 = $etublocks_public
		? array( 'Try it in the editor', $etublocks_try_url )
		: array( 'See the live demo', 'https://etu-blocks.rayetun.com/' );

	// Markup serialized by the block editor (core blocks only), so it stays valid.
	$etublocks_markup = array(
		'header' => <<<'HTML'
<!-- wp:group {"align":"full","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull"><!-- wp:group {"layout":{"type":"constrained"}} -->
<div class="wp-block-group"><!-- wp:group {"align":"wide","style":{"spacing":{"padding":{"top":"var:preset|spacing|30","bottom":"var:preset|spacing|30"}}},"layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between"}} -->
<div class="wp-block-group alignwide" style="padding-top:var(--wp--preset--spacing--30);padding-bottom:var(--wp--preset--spacing--30)"><!-- wp:group {"style":{"spacing":{"blockGap":"10px"}},"layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group"><!-- wp:site-logo {"width":34,"isLink":false} /-->
<!-- wp:site-title {"level":0} /--></div>
<!-- /wp:group -->
<!-- wp:group {"style":{"spacing":{"blockGap":"28px"}},"layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"right"}} -->
<div class="wp-block-group"><!-- wp:navigation {%NAV_REF%"overlayBackgroundColor":"base","overlayTextColor":"contrast","layout":{"type":"flex","justifyContent":"right","flexWrap":"wrap"}} /-->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"style":{"color":{"background":"#635bff","text":"#ffffff"},"typography":{"fontSize":"15px","fontWeight":"600"},"spacing":{"padding":{"top":"10px","bottom":"10px","left":"18px","right":"18px"}}}} -->
<div class="wp-block-button"><a class="wp-block-button__link has-text-color has-background has-custom-font-size wp-element-button" href="{{WPORG}}" style="color:#ffffff;background-color:#635bff;padding-top:10px;padding-right:18px;padding-bottom:10px;padding-left:18px;font-size:15px;font-weight:600">Download free</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
HTML
		,
		'footer' => <<<'HTML'
<!-- wp:group {"align":"full","style":{"color":{"background":"#0f0c29","text":"#c7c4f0"},"elements":{"link":{"color":{"text":"#ffffff"}}},"spacing":{"padding":{"top":"64px","bottom":"40px","left":"24px","right":"24px"},"margin":{"top":"0"}},"typography":{"fontSize":"16px"}},"layout":{"type":"constrained","contentSize":"1180px"}} -->
<div class="wp-block-group alignfull has-text-color has-background has-link-color" style="color:#c7c4f0;background-color:#0f0c29;margin-top:0;padding-top:64px;padding-right:24px;padding-bottom:40px;padding-left:24px;font-size:16px"><!-- wp:columns {"verticalAlignment":"top"} -->
<div class="wp-block-columns are-vertically-aligned-top"><!-- wp:column {"width":"45%"} -->
<div class="wp-block-column" style="flex-basis:45%"><!-- wp:group {"style":{"spacing":{"blockGap":"10px"}},"layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group"><!-- wp:site-logo {"width":40,"isLink":false} /-->
<!-- wp:paragraph {"style":{"color":{"text":"#ffffff"},"typography":{"fontSize":"22px"}}} -->
<p class="has-text-color" style="color:#ffffff;font-size:22px"><strong>Etu Blocks</strong></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:paragraph -->
<p>Accessible, interactive page builder blocks for the block editor. Built to WCAG 2.2 AA. Free, in full.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"width":"55%"} -->
<div class="wp-block-column" style="flex-basis:55%"><!-- wp:group {"style":{"spacing":{"blockGap":"28px"}},"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"right"}} -->
<div class="wp-block-group"><!-- wp:paragraph -->
<p><a href="{{WPORG}}">Get the plugin</a></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a href="{{LINK2_URL}}">{{LINK2_TEXT}}</a></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a href="https://wordpress.org/support/plugin/etu-blocks/">Support forum</a></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a href="https://github.com/rayetun/etu-blocks">Source on GitHub</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:separator {"className":"is-style-wide","style":{"color":{"background":"#2a2550"},"spacing":{"margin":{"top":"40px","bottom":"24px"}}}} -->
<hr class="wp-block-separator has-text-color has-alpha-channel-opacity has-background is-style-wide" style="margin-top:40px;margin-bottom:24px;background-color:#2a2550;color:#2a2550"/>
<!-- /wp:separator -->

<!-- wp:paragraph {"style":{"typography":{"fontSize":"14px"}}} -->
<p style="font-size:14px">Every page on this site is built with Etu Blocks and WordPress. Photos from the WordPress Photo Directory (CC0). The people and reviews shown are fictional samples.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
HTML
		,
	);
	$etublocks_fill = array(
		'%NAV_REF%'      => $etublocks_nav_ref,
		'{{WPORG}}'      => esc_url( $etublocks_wporg ),
		'{{LINK2_URL}}'  => esc_url( $etublocks_link2[1] ),
		'{{LINK2_TEXT}}' => esc_html( $etublocks_link2[0] ),
	);

	foreach ( $etublocks_parts as $etublocks_area ) {
		$etublocks_part_id = wp_insert_post(
			array(
				'post_type'    => 'wp_template_part',
				'post_status'  => 'publish',
				'post_name'    => $etublocks_area,
				'post_title'   => ucfirst( $etublocks_area ),
				'post_content' => wp_slash( strtr( $etublocks_markup[ $etublocks_area ], $etublocks_fill ) ),
			)
		);
		if ( $etublocks_part_id && ! is_wp_error( $etublocks_part_id ) ) {
			wp_set_object_terms( $etublocks_part_id, $etublocks_theme, 'wp_theme' );
			wp_set_object_terms( $etublocks_part_id, $etublocks_area, 'wp_template_part_area' );
		}
	}
}

// Clear any generated-CSS cache so the first paint uses these attributes.
wp_cache_flush();

update_option( 'etublocks_preview_seeded', 1 );
