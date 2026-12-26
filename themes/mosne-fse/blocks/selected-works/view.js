import { getContext, getElement, store } from '@wordpress/interactivity';

// Skips the works that the pointer only crosses.
const HOVER_DELAY = 50;
const timers = new WeakMap();

/**
 * Moves the circle just above a work's strip and writes the work's name in it.
 *
 * @param {HTMLElement} link    The work's link.
 * @param {Object}      context The block's context.
 */
function show( link, context ) {
	const root = link.closest( '.selected-works' );
	const radius =
		root.querySelector( '.selected-works__tooltip' ).offsetWidth / 2;
	const linkBox = link.getBoundingClientRect();
	const rootBox = root.getBoundingClientRect();
	const x = linkBox.left - rootBox.left + linkBox.width / 2 - radius;
	const y = linkBox.top - rootBox.top - linkBox.height / 2 - radius;

	context.label = link.getAttribute( 'aria-label' );
	context.transform = `translate(${ x }px, ${ y }px)`;
}

store( 'mosne-fse/selected-works', {
	actions: {
		enter() {
			const context = getContext();
			const { ref } = getElement();
			clearTimeout( timers.get( context ) );
			timers.set(
				context,
				setTimeout( () => show( ref, context ), HOVER_DELAY )
			);
		},
		leave() {
			clearTimeout( timers.get( getContext() ) );
		},
		focus() {
			show( getElement().ref, getContext() );
		},
	},
} );
