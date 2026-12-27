<?php
/**
 * Make the search look at the categories of the works.
 *
 * WordPress only searches titles, excerpts and texts, so "E-commerce" missed the
 * works filed under E-commerce.
 */

/**
 * Categories of works that a searched word names: a word of the category starts
 * with it ("design" finds Graphic Design), hyphens and spaces aside ("ecommerce"
 * finds E-commerce).
 *
 * @param string    $word  Searched word, or phrase between quotes.
 * @param WP_Term[] $terms Categories of works.
 *
 * @return int[] Term taxonomy IDs.
 */
function mosne_search_categories( string $word, array $terms ): array {
	$plain = static fn( string $text ): string => (string) preg_replace( '/[^\p{L}\p{N}]+/u', '', mb_strtolower( remove_accents( $text ) ) );
	$start = $plain( $word );

	// One or two letters would match too many categories.
	if ( mb_strlen( $start ) < 3 ) {
		return [];
	}

	$found = [];

	foreach ( $terms as $term ) {
		$name = html_entity_decode( $term->name, ENT_QUOTES );

		if ( str_starts_with( $plain( $name ), $start ) || preg_match( '/(?<![\p{L}\p{N}])' . preg_quote( $word, '/' ) . '/iu', $name ) ) {
			$found[] = (int) $term->term_taxonomy_id;
		}
	}

	return $found;
}

/**
 * Accept a category in place of a word in the text. Every word still has to be
 * found somewhere: "fashion paris" is fashion works that mention Paris.
 *
 * @param string   $search SQL conditions of the search.
 * @param WP_Query $query  Query.
 *
 * @return string
 */
function mosne_search_in_categories( $search, $query ) {
	global $wpdb;

	$words = $query->get( 'search_terms' );

	if ( ! $search || is_admin() || ! $query->is_main_query() || ! $query->is_search() || ! is_array( $words ) ) {
		return $search;
	}

	$terms = get_terms( [ 'taxonomy' => 'work-category' ] );

	if ( ! is_array( $terms ) ) {
		return $search;
	}

	$categories = [];

	foreach ( $words as $word ) {
		// A leading hyphen excludes a word: leave that search to WordPress.
		if ( str_starts_with( $word, '-' ) ) {
			return $search;
		}

		$categories[] = mosne_search_categories( $word, $terms );
	}

	if ( ! array_filter( $categories ) ) {
		return $search;
	}

	$conditions = [];

	foreach ( $words as $index => $word ) {
		$like      = '%' . $wpdb->esc_like( $word ) . '%';
		$condition = $wpdb->prepare( "{$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.post_excerpt LIKE %s OR {$wpdb->posts}.post_content LIKE %s", $like, $like, $like );

		if ( $categories[ $index ] ) {
			$ids        = implode( ',', $categories[ $index ] );
			$condition .= " OR {$wpdb->posts}.ID IN ( SELECT object_id FROM {$wpdb->term_relationships} WHERE term_taxonomy_id IN ( $ids ) )";
		}

		$conditions[] = "( $condition )";
	}

	// Like WordPress, leave pages with a password out for visitors.
	$password = is_user_logged_in() ? '' : " AND ( {$wpdb->posts}.post_password = '' )";

	return ' AND ( ' . implode( ' AND ', $conditions ) . ' )' . $password;
}

add_filter( 'posts_search', 'mosne_search_in_categories', 10, 2 );
