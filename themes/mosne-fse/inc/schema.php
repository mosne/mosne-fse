<?php
/**
 * Structured data (schema.org) for search engines and AI tools: what each work
 * is, and who Mosne is. It says only what the pages themselves show.
 *
 * With Yoast SEO, it completes Yoast's data. Without it, it prints its own.
 */

/** The identifier Yoast gives to Mosne, so that both describe the same thing. */
function mosne_schema_organization_id(): string {
	return home_url( '/#organization' );
}

/**
 * Who Mosne is, from the home, About and Contact pages.
 *
 * @return array
 */
function mosne_schema_organization(): array {
	$about   = get_page_by_path( 'about' );
	$members = $about ? get_pages(
		[
			'parent'      => $about->ID,
			'sort_column' => 'menu_order,post_title',
		]
	) : [];

	return array_filter(
		[
			'description' => 'Mosne is the WordPress partner of design studios and agencies, based in Paris. It also designs and develops complete websites for artists, cultural institutions and companies.',
			'address'     => [
				'@type'           => 'PostalAddress',
				'addressLocality' => 'Paris',
				'addressCountry'  => 'FR',
			],
			'knowsAbout'  => [
				'WordPress',
				'Web development',
				'E-commerce',
				'Art direction',
				'UX design',
				'Graphic design',
				'Web accessibility',
				'Web quality',
				'Eco-design of digital services',
				'WordPress training',
			],
			'member'      => array_map(
				static fn( $page ) => array_filter(
					[
						'@type'         => 'Person',
						'name'          => wp_strip_all_tags( get_the_title( $page ) ),
						'url'           => get_permalink( $page ),
						// The certification is Paolo's own, not the team's.
						'hasCredential' => 'paolo-tesei' === $page->post_name ? [
							'@type' => 'EducationalOccupationalCredential',
							'name'  => 'Opquast® Certification',
						] : null,
					]
				),
				$members
			),
		]
	);
}

/**
 * One work of the portfolio.
 *
 * @param WP_Post $work The work.
 * @return array
 */
function mosne_schema_work( WP_Post $work ): array {
	$url    = get_permalink( $work );
	$text   = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( strip_shortcodes( $work->post_content ) ), ENT_QUOTES, 'UTF-8' ) ) );
	// The description written for Google in Yoast, else the text of the page.
	$text   = get_post_meta( $work->ID, '_yoast_wpseo_metadesc', true ) ?: $text;
	$images = function_exists( 'get_field' ) ? array_filter( (array) get_field( 'images', $work->ID ) ) : [];
	$site   = function_exists( 'get_field' ) ? get_field( 'link', $work->ID ) : '';
	$terms  = get_the_terms( $work, 'work-category' );
	// "Selected" only picks the works to put forward.
	$terms = is_array( $terms ) ? array_filter( $terms, static fn( $term ) => 'selected' !== $term->slug ) : [];

	return array_filter(
		[
			'@type'            => 'CreativeWork',
			'@id'              => $url . '#work',
			'name'             => html_entity_decode( wp_strip_all_tags( get_the_title( $work ) ), ENT_QUOTES, 'UTF-8' ),
			'description'      => $text,
			'url'              => $url,
			'mainEntityOfPage' => [ '@id' => $url ],
			'dateCreated'      => get_the_date( 'Y', $work ),
			'genre'            => array_values( array_map( static fn( $term ) => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ), $terms ) ),
			'image'            => array_values( array_filter( array_map( static fn( $image ) => wp_get_attachment_image_url( (int) $image, 'large' ), $images ) ) ),
			// Older works have an address without http://, which esc_url_raw() adds.
			'sameAs'           => is_string( $site ) ? esc_url_raw( trim( $site ) ) : '',
			'creator'          => [ '@id' => mosne_schema_organization_id() ],
		]
	);
}

/**
 * Completes Yoast's data.
 *
 * @param array $graph Yoast's pieces.
 * @return array
 */
function mosne_schema_graph( $graph ) {
	if ( is_front_page() || is_page( 'about' ) ) {
		foreach ( $graph as $key => $piece ) {
			if ( in_array( 'Organization', (array) ( $piece['@type'] ?? '' ), true ) ) {
				// What is set in Yoast wins.
				$graph[ $key ] = $piece + mosne_schema_organization();
			}
		}
	}
	if ( is_singular( 'works' ) ) {
		$graph[] = mosne_schema_work( get_queried_object() );
	}
	return $graph;
}
add_filter( 'wpseo_schema_graph', 'mosne_schema_graph' );

/** Without Yoast: prints the same pieces, with a minimal Organization. */
function mosne_schema_print(): void {
	if ( defined( 'WPSEO_VERSION' ) || ! ( is_front_page() || is_page( 'about' ) || is_singular( 'works' ) ) ) {
		return;
	}
	$graph = mosne_schema_graph(
		[
			[
				'@type' => 'Organization',
				'@id'   => mosne_schema_organization_id(),
				'name'  => get_bloginfo( 'name' ),
				'url'   => home_url( '/' ),
			],
		]
	);
	wp_print_inline_script_tag(
		wp_json_encode(
			[
				'@context' => 'https://schema.org',
				'@graph'   => $graph,
			],
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG
		),
		[ 'type' => 'application/ld+json' ]
	);
}
add_action( 'wp_head', 'mosne_schema_print' );
