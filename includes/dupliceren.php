<?php
/**
 * Dupliceren (sinds 1.8.0, in plaats van de plugin Duplicate Page).
 *
 * Een link Dupliceren bij elk item in de lijstschermen, in het vak Publiceren van de klassieke editor en in de
 * adminbalk. De kopie is een concept van de huidige gebruiker met "(kopie)" achter de titel, en neemt over: inhoud en
 * samenvatting, alle velden (ACF, secties, SEO, uitgelichte afbeelding, template), categorieën, tags en eigen
 * taxonomieën, de bovenliggende pagina en de plaats in de volgorde. Niet: de slug, de datum, reacties en revisies.
 *
 * Met Polylang blijft de kopie in dezelfde taal, zonder koppeling met de vertalingen van het origineel.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! hlwr_extra_aan( 'dupliceren' ) ) {
	return;
}

/**
 * Mag de huidige gebruiker dit item dupliceren? Enkel wie het mag bewerken en zelf items van dat type mag aanmaken.
 *
 * @param mixed $post Het origineel.
 * @return bool
 */
function hlwr_dupliceer_mag( $post ) {
	if ( ! $post instanceof WP_Post || in_array( $post->post_status, array( 'trash', 'auto-draft' ), true ) || ! in_array( $post->post_type, hlwr_inhoudstypes(), true ) ) {
		return false;
	}
	$type = get_post_type_object( $post->post_type );
	return $type && current_user_can( 'edit_post', $post->ID ) && current_user_can( $type->cap->create_posts );
}

/**
 * Het adres dat een item dupliceert.
 *
 * @param int $id ID van het origineel.
 * @return string
 */
function hlwr_dupliceer_adres( $id ) {
	return wp_nonce_url( admin_url( 'admin.php?action=hlwr_dupliceer&post=' . (int) $id ), 'hlwr_dupliceer_' . (int) $id );
}

/**
 * Maakt de kopie.
 *
 * @param WP_Post $post Het origineel.
 * @return int|WP_Error ID van de kopie.
 */
function hlwr_dupliceer( WP_Post $post ) {
	global $wpdb;

	// Zonder unfiltered_html zou WordPress de inhoud opschonen en bijvoorbeeld een iframe van een beheerder schrappen.
	// De inhoud staat al op de site; een letterlijke kopie voegt niets toe wat er nog niet was.
	$opschonen = ! current_user_can( 'unfiltered_html' );
	if ( $opschonen ) {
		kses_remove_filters();
	}
	$nieuw = wp_insert_post( wp_slash( array(
		'post_type'             => $post->post_type,
		'post_status'           => 'draft',
		'post_author'           => get_current_user_id(),
		/* translators: %s: titel van het origineel */
		'post_title'            => sprintf( '%s (kopie)', $post->post_title ),
		'post_content'          => $post->post_content,
		'post_content_filtered' => $post->post_content_filtered,
		'post_excerpt'          => $post->post_excerpt,
		'post_parent'           => $post->post_parent,
		'menu_order'            => $post->menu_order,
		'comment_status'        => $post->comment_status,
		'ping_status'           => $post->ping_status,
		'post_password'         => $post->post_password,
	) ), true );
	if ( $opschonen ) {
		kses_init_filters();
	}
	if ( is_wp_error( $nieuw ) ) {
		return $nieuw;
	}
	$nieuw = (int) $nieuw;

	// Termen. De vertaalgroep van Polylang (post_translations) gaat niet mee: de kopie is geen vertaling van het
	// origineel. De taal (language) wel.
	foreach ( get_object_taxonomies( $post->post_type ) as $taxonomie ) {
		if ( 'post_translations' === $taxonomie ) {
			continue;
		}
		$termen = wp_get_object_terms( $post->ID, $taxonomie, array( 'fields' => 'ids' ) );
		if ( ! is_wp_error( $termen ) ) {
			wp_set_object_terms( $nieuw, array_map( 'intval', $termen ), $taxonomie );
		}
	}

	// Velden: rij per rij zoals ze in de database staan, zodat een geserialiseerde waarde exact gelijk blijft.
	/**
	 * Velden die niet meegaan naar de kopie.
	 *
	 * @param string[] $sleutels Meta-sleutels.
	 * @param WP_Post  $post     Het origineel.
	 */
	$overslaan = (array) apply_filters( 'hlwr_dupliceer_overslaan', array( '_edit_lock', '_edit_last', '_wp_old_slug', '_wp_old_date', '_wp_trash_meta_status', '_wp_trash_meta_time', '_wp_desired_post_slug' ), $post );
	$rijen     = $wpdb->get_results( $wpdb->prepare( "SELECT meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d ORDER BY meta_id ASC", $post->ID ) );
	$gewist    = array();
	foreach ( (array) $rijen as $rij ) {
		if ( in_array( $rij->meta_key, $overslaan, true ) ) {
			continue;
		}
		// Wat het aanmaken van de kopie zelf al invulde (een standaardwaarde van een andere plugin), wijkt voor het origineel.
		if ( ! isset( $gewist[ $rij->meta_key ] ) ) {
			$wpdb->delete( $wpdb->postmeta, array( 'post_id' => $nieuw, 'meta_key' => $rij->meta_key ) );
			$gewist[ $rij->meta_key ] = true;
		}
		$wpdb->insert( $wpdb->postmeta, array( 'post_id' => $nieuw, 'meta_key' => $rij->meta_key, 'meta_value' => $rij->meta_value ) );
	}
	wp_cache_delete( $nieuw, 'post_meta' );
	clean_post_cache( $nieuw );

	/**
	 * Na het dupliceren: voor wie nog iets wil aanpassen aan de kopie.
	 *
	 * @param int     $nieuw ID van de kopie.
	 * @param WP_Post $post  Het origineel.
	 */
	do_action( 'hlwr_gedupliceerd', $nieuw, $post );

	return $nieuw;
}

// Het adres admin.php?action=hlwr_dupliceer&post=…: de kopie maken en ze meteen openen om verder te bewerken.
add_action( 'admin_action_hlwr_dupliceer', function () {
	$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
	check_admin_referer( 'hlwr_dupliceer_' . $id );
	$post = get_post( $id );
	if ( ! hlwr_dupliceer_mag( $post ) ) {
		wp_die( 'Je mag dit item niet dupliceren.', 'Dupliceren', array( 'response' => 403, 'back_link' => true ) );
	}
	$nieuw = hlwr_dupliceer( $post );
	if ( is_wp_error( $nieuw ) ) {
		wp_die( esc_html( $nieuw->get_error_message() ), 'Dupliceren', array( 'back_link' => true ) );
	}
	wp_safe_redirect( admin_url( 'post.php?action=edit&post=' . $nieuw . '&hlwr_kopie=' . $id ) );
	exit;
} );

// In de lijstschermen: de link bij de andere acties onder de titel, net voor Prullenbak.
$hlwr_dupliceer_rij = function ( $acties, $post ) {
	if ( ! hlwr_dupliceer_mag( $post ) ) {
		return $acties;
	}
	/* translators: %s: titel van het item */
	$link  = '<a href="' . esc_url( hlwr_dupliceer_adres( $post->ID ) ) . '" aria-label="' . esc_attr( sprintf( '“%s” dupliceren', $post->post_title ) ) . '">Dupliceren</a>';
	$nieuw = array();
	foreach ( (array) $acties as $sleutel => $actie ) {
		if ( 'trash' === $sleutel ) {
			$nieuw['hlwr_dupliceer'] = $link;
		}
		$nieuw[ $sleutel ] = $actie;
	}
	$nieuw['hlwr_dupliceer'] = $link; // geen Prullenbak in de lijst: achteraan
	return $nieuw;
};
add_filter( 'post_row_actions', $hlwr_dupliceer_rij, 20, 2 );
add_filter( 'page_row_actions', $hlwr_dupliceer_rij, 20, 2 );
unset( $hlwr_dupliceer_rij );

// In de klassieke editor: onderaan het vak Publiceren.
add_action( 'post_submitbox_misc_actions', function ( $post ) {
	if ( ! hlwr_dupliceer_mag( $post ) ) {
		return;
	}
	echo '<div class="misc-pub-section hlwr-dupliceer"><span class="dashicons dashicons-admin-page" aria-hidden="true" style="color:#8c8f94;margin-right:2px"></span> <a href="' . esc_url( hlwr_dupliceer_adres( $post->ID ) ) . '">Dupliceren</a> <span class="description">(de opgeslagen versie)</span></div>';
} );

// In de adminbalk: bij het bewerken (ook in de blokeditor) en op de voorkant bij een enkel item.
add_action( 'admin_bar_menu', function ( $balk ) {
	$post = null;
	if ( is_admin() ) {
		global $pagenow;
		if ( 'post.php' === $pagenow ) {
			$post = get_post();
		}
	} elseif ( is_singular() ) {
		$post = get_queried_object();
	}
	if ( ! hlwr_dupliceer_mag( $post ) ) {
		return;
	}
	$balk->add_node( array(
		'id'    => 'hlwr-dupliceer',
		'title' => 'Dupliceren',
		'href'  => hlwr_dupliceer_adres( $post->ID ),
	) );
}, 81 );

// Na het dupliceren: een melding boven de kopie, met een link terug naar het origineel.
add_action( 'admin_notices', function () {
	global $pagenow;
	if ( 'post.php' !== $pagenow || empty( $_GET['hlwr_kopie'] ) ) {
		return;
	}
	$origineel = get_post( absint( $_GET['hlwr_kopie'] ) );
	if ( ! $origineel || ! current_user_can( 'edit_post', $origineel->ID ) ) {
		return;
	}
	$link = get_edit_post_link( $origineel->ID );
	echo '<div class="notice notice-success is-dismissible"><p>Dit is een kopie van <a href="' . esc_url( (string) $link ) . '">' . esc_html( $origineel->post_title ) . '</a>. Ze staat als concept, dus bezoekers zien ze pas na publiceren.</p></div>';
} );
add_filter( 'removable_query_args', function ( $args ) {
	$args[] = 'hlwr_kopie';
	return $args;
} );
