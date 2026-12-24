<?php
/**
 * Block "CSD: Seiten als Kacheln" plus redirects for retired pages.
 *
 * Tiles that link to our own pages, used for the mottos and "Rückblick". In
 * the editor every tile only needs a link and a text. The picture comes from
 * the linked page itself: featured image, otherwise the first media library
 * image in the text. A picture picked in the sidebar wins over both.
 *
 * @package csd-darmstadt
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function csd_kachel_image_id( $item ) {
	if ( ! empty( $item['imgId'] ) ) {
		return (int) $item['imgId'];
	}
	$pid = url_to_postid( home_url( wp_make_link_relative( (string) $item['url'] ) ) );
	if ( ! $pid ) {
		return 0;
	}
	// sharepic in the text first: featured images of the motto pages are often wide header photos
	if ( preg_match( '/wp-image-(\d+)/', get_post( $pid )->post_content, $m ) && wp_attachment_is_image( (int) $m[1] ) ) {
		return (int) $m[1];
	}
	return (int) get_post_thumbnail_id( $pid );
}

function csd_block_kacheln( $attributes = array() ) {
	$items  = isset( $attributes['items'] ) && is_array( $attributes['items'] ) ? $attributes['items'] : array();
	$colors = array( 'purple', 'blue', 'green', 'orange', 'ink' );
	$out    = '';
	$n      = 0;
	foreach ( $items as $item ) {
		$item = wp_parse_args( (array) $item, array( 'kicker' => '', 'label' => '', 'url' => '', 'imgId' => 0 ) );
		if ( '' === trim( $item['label'] ) || '' === trim( $item['url'] ) ) {
			continue;
		}
		$id    = csd_kachel_image_id( $item );
		$img   = $id ? wp_get_attachment_image( $id, 'medium_large', false, array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '(max-width: 600px) 50vw, 240px' ) ) : '';
		$url   = esc_url( $item['url'] );
		$media = $img
			? '<span class="vba-card__media">' . $img . '</span>'
			: '<span class="vba-card__media vba-card__media--text is-' . $colors[ $n % count( $colors ) ] . '"><span>' . esc_html( '' !== $item['kicker'] ? $item['kicker'] : $item['label'] ) . '</span></span>';
		$out  .= '<li class="vba-card csd-kachel">' . $media . '<div class="vba-card__body">'
			. ( '' !== $item['kicker'] ? '<span class="vba-card__cat">' . esc_html( $item['kicker'] ) . '</span>' : '' )
			. '<h3 class="vba-card__title"><a href="' . $url . '">' . esc_html( $item['label'] ) . '</a></h3></div></li>';
		$n++;
	}
	return $out ? '<ul class="csd-kacheln">' . $out . '</ul>' : '';
}

function csd_register_kacheln() {
	register_block_type(
		'csd/kacheln',
		array(
			'api_version'     => 3,
			'attributes'      => array( 'items' => array( 'type' => 'array', 'default' => array(), 'items' => array( 'type' => 'object' ) ) ),
			'render_callback' => 'csd_block_kacheln',
		)
	);
}
add_action( 'init', 'csd_register_kacheln' );

/* old addresses of pages we merged or retired. only kicks in once the page is
   gone (draft or trash), so nothing happens as long as it is published */
function csd_old_pages() {
	if ( ! is_404() ) {
		return;
	}
	$map  = array(
		'ansprechpersonen' => home_url( '/kontakt/' ),
		'spenden'          => home_url( '/jetzt-spenden/' ),
		'shop'             => 'https://shop.spreadshirt.de/vielbunt/',
	);
	$path = isset( $_SERVER['REQUEST_URI'] ) ? trim( (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ), '/' ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( isset( $map[ $path ] ) ) {
		wp_redirect( $map[ $path ], 302 ); // phpcs:ignore WordPress.Security.SafeRedirect -- fixed list above
		exit;
	}
}
add_action( 'template_redirect', 'csd_old_pages', 1 );
