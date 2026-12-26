import { getContext, getElement, store } from '@wordpress/interactivity';

const idleTimers = new WeakMap();

const isLast = ( { index, count } ) => index >= count - 1;

/**
 * Scrolls to an image. The stylesheet decides if the movement is smooth.
 *
 * @param {number} index The image, counted from 0.
 */
function goTo( index ) {
	const context = getContext();
	const { ref } = getElement();
	const track = ref
		.closest( '.m-carousel' )
		.querySelector( '.m-carousel__wrapper' );
	const next = Math.min( Math.max( index, 0 ), context.count - 1 );

	context.index = next;
	track.scrollTo( {
		left:
			track.children[ next ].offsetLeft - track.children[ 0 ].offsetLeft,
	} );

	// Prev and Next disappear at the ends: keep the keyboard in the gallery.
	if (
		( ref.matches( '.m-carousel__prev' ) && next === 0 ) ||
		( ref.matches( '.m-carousel__next' ) && isLast( context ) )
	) {
		track.focus( { preventScroll: true } );
	}
}

store( 'mosne-fse/custom-gallery', {
	// custom-gallery.php computes the same values for the first paint.
	state: {
		get number() {
			return getContext().index + 1;
		},
		get isAtStart() {
			return getContext().index === 0;
		},
		get isAtEnd() {
			return isLast( getContext() );
		},
		get isCurrent() {
			const { position, index } = getContext();
			return position === index;
		},
	},
	actions: {
		previous: () => goTo( getContext().index - 1 ),
		next: () => goTo( getContext().index + 1 ),
		select: () => goTo( getContext().position ),
		// After a swipe or the arrow keys. Waits for the scroll to stop, so the
		// images passing by on the way to another one don't count.
		scrolled() {
			const context = getContext();
			const { ref } = getElement();
			clearTimeout( idleTimers.get( ref ) );
			idleTimers.set(
				ref,
				setTimeout( () => {
					const [ first, second ] = ref.children;
					if ( second ) {
						context.index = Math.round(
							ref.scrollLeft /
								( second.offsetLeft - first.offsetLeft )
						);
					}
				}, 100 )
			);
		},
	},
} );
