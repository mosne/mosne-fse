import { getContext, getElement, store } from '@wordpress/interactivity';

import { getIndex, getVisible, scrollToSlide } from './track';

const BLOCK = '.wp-block-mosne-blocks-slider';
const idleTimers = new WeakMap();

const getLast = ( { count, visible } ) => Math.max( 0, count - visible );

/** Moves to a slide and tells screen readers which one it is. */
function goTo( index ) {
	const context = getContext();
	const track = getElement()
		.ref.closest( BLOCK )
		.querySelector( `${ BLOCK }__track` );
	const next = Math.min( Math.max( index, 0 ), getLast( context ) );

	if ( next !== context.index ) {
		context.index = next;
		context.status = track.children[ next ].getAttribute( 'aria-label' );
		scrollToSlide( track, next );
	}
}

store( 'mosne-blocks/slider', {
	// render.php computes the same values for the first paint.
	state: {
		get isAtStart() {
			return getContext().index <= 0;
		},
		get isAtEnd() {
			const context = getContext();
			return context.index >= getLast( context );
		},
		get isCurrent() {
			const { position, index } = getContext();
			return position === index;
		},
		get isBeyondEnd() {
			const context = getContext();
			return context.position > getLast( context );
		},
		get allVisible() {
			return getLast( getContext() ) === 0;
		},
	},
	actions: {
		previous: () => goTo( getContext().index - 1 ),
		next: () => goTo( getContext().index + 1 ),
		select: () => goTo( getContext().position ),
		// Waits for the scroll to stop: on the way, a click on an arrow would
		// otherwise count from a slide that is only passing by.
		scrolled() {
			const context = getContext();
			const { ref } = getElement();
			clearTimeout( idleTimers.get( ref ) );
			idleTimers.set(
				ref,
				setTimeout( () => {
					context.index = getIndex( ref );
				}, 100 )
			);
		},
	},
	callbacks: {
		setup() {
			const context = getContext();
			const track = getElement().ref.querySelector( `${ BLOCK }__track` );
			const observer = new ResizeObserver( () => {
				context.visible = getVisible( track );
				context.index = getIndex( track );
			} );
			observer.observe( track );
			context.isReady = true;
			return () => observer.disconnect();
		},
	},
} );
