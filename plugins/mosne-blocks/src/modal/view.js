import { getElement, store } from '@wordpress/interactivity';

const BLOCK = '.wp-block-mosne-blocks-modal';

const getDialog = () =>
	getElement().ref.closest( BLOCK ).querySelector( `${ BLOCK }__dialog` );

store( 'mosne-blocks/modal', {
	actions: {
		open: () => getDialog().showModal(),
		close: () => getDialog().close(),
		// The content fills the dialog, so a click on the dialog itself is a
		// click outside of the window.
		closeFromBackdrop( event ) {
			const dialog = getDialog();
			if ( event.target === dialog ) {
				dialog.close();
			}
		},
	},
} );
