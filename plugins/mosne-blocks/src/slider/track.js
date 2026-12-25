/**
 * Reads and moves the scrolling track. Shared by the site and the editor.
 *
 * Positions come from the slides on screen, so they hold for any slide width
 * and for right-to-left languages, where scrollLeft is negative.
 */

/** How far a slide's start edge is from the track's, in pixels to scroll. */
function getOffset( track, slide ) {
	const trackBox = track.getBoundingClientRect();
	const slideBox = slide.getBoundingClientRect();
	return track.ownerDocument.defaultView.getComputedStyle( track )
		.direction === 'rtl'
		? slideBox.right - trackBox.right
		: slideBox.left - trackBox.left;
}

/** The slide at the start of the track, counted from 0. */
export function getIndex( track ) {
	const offsets = Array.from( track.children, ( slide ) =>
		Math.abs( getOffset( track, slide ) )
	);
	return Math.max( 0, offsets.indexOf( Math.min( ...offsets ) ) );
}

/** How many slides fit in the track at its current width. */
export function getVisible( track ) {
	const [ first, second ] = track.children;
	if ( ! second ) {
		return 1;
	}
	const step = Math.abs(
		getOffset( track, second ) - getOffset( track, first )
	);
	return Math.max( 1, Math.round( track.clientWidth / step ) );
}

/** Scrolls to a slide. The stylesheet decides if the movement is smooth. */
export function scrollToSlide( track, index ) {
	const slide = track.children[ index ];
	if ( slide ) {
		track.scrollBy( { left: getOffset( track, slide ) } );
	}
}
