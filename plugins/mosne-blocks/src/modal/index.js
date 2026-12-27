import { registerBlockType } from '@wordpress/blocks';
import { InnerBlocks } from '@wordpress/block-editor';

import metadata from './block.json';
import Edit from './edit';
import './style.scss';
import './editor.scss';

registerBlockType( metadata.name, {
	edit: Edit,
	template: [ [ 'core/paragraph' ] ],
	// render.php builds the button and the window. Only the content is saved.
	save: () => <InnerBlocks.Content />,
} );
