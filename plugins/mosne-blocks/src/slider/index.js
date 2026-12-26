import { registerBlockType } from '@wordpress/blocks';
import { InnerBlocks } from '@wordpress/block-editor';

import metadata from './block.json';
import Edit from './edit';
import './style.scss';
import './editor.scss';

registerBlockType( metadata.name, {
	edit: Edit,
	template: Array( 3 ).fill( [ 'mosne-blocks/slide' ] ),
	// render.php builds the slider. Only the slides are saved.
	save: () => <InnerBlocks.Content />,
} );
