/**
 * Custom cursor: a dot that trails the mouse and grows over links and buttons.
 *
 * It is only decoration. The normal cursor stays visible, and the dot is left
 * out for touch, reduced motion and forced colors. Its look is in assets/scss/blocks/_cursor.scss.
 */
import { MainLoopEntry } from 'oneloop.js';

const allowed = window.matchMedia(
	'(hover: hover) and (pointer: fine) and (prefers-reduced-motion: no-preference) and (forced-colors: none)'
);
const interactive =
	'a[href], button, summary, label, select, input:is([type="submit"], [type="button"], [type="reset"], [type="checkbox"], [type="radio"]), [role="button"]';

// The part of the remaining distance covered in 1/60 of a second.
const SPEED = 0.15;

function createCursor() {
	const dot = document.createElement( 'div' );
	dot.className = 'custom-cursor';
	dot.setAttribute( 'aria-hidden', 'true' );
	document.body.append( dot );

	const mouse = { x: 0, y: 0 };
	const position = { x: 0, y: 0 };
	let visible = false;

	const follow = new MainLoopEntry( {
		// `tick` is 1 at 60 frames per second, 0.5 at 120: same speed on any screen.
		onUpdate( timestamp, tick ) {
			const share = 1 - ( 1 - SPEED ) ** tick;
			position.x += ( mouse.x - position.x ) * share;
			position.y += ( mouse.y - position.y ) * share;
			const distance = Math.hypot(
				mouse.x - position.x,
				mouse.y - position.y
			);
			if ( distance < 0.1 ) {
				Object.assign( position, mouse );
				follow.stop();
			}
			dot.style.transform = `translate(${ position.x }px, ${ position.y }px)`;
		},
	} );

	function hide() {
		visible = false;
		dot.classList.remove( 'is-visible' );
	}

	const events = new AbortController();
	const listen = ( target, type, callback ) =>
		target.addEventListener( type, callback, {
			passive: true,
			signal: events.signal,
		} );

	listen( document, 'pointermove', ( event ) => {
		// The page gets no mouse events from inside an iframe, such as a video.
		if (
			event.pointerType === 'touch' ||
			event.target instanceof window.HTMLIFrameElement
		) {
			hide();
			return;
		}
		mouse.x = event.clientX;
		mouse.y = event.clientY;
		if ( ! visible ) {
			// Appears under the mouse instead of flying in from its last place.
			visible = true;
			Object.assign( position, mouse );
			dot.classList.add( 'is-visible' );
		}
		follow.start();
	} );
	listen( document, 'pointerover', ( event ) => {
		if ( event.target instanceof window.HTMLIFrameElement ) {
			hide();
		}
		dot.classList.toggle(
			'is-active',
			!! event.target.closest( interactive )
		);
	} );
	listen( document.documentElement, 'pointerleave', hide );

	return () => {
		events.abort();
		follow.stop();
		dot.remove();
	};
}

let remove = null;

/** Follows the visitor's settings, also when they change on an open page. */
function update() {
	if ( allowed.matches && ! remove ) {
		remove = createCursor();
	} else if ( ! allowed.matches && remove ) {
		remove();
		remove = null;
	}
}

allowed.addEventListener( 'change', update );
update();
