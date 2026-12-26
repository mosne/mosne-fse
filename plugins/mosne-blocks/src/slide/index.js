import { registerBlockType } from '@wordpress/blocks';
import {
	InnerBlocks,
	useBlockProps,
	useInnerBlocksProps,
} from '@wordpress/block-editor';
import { __ } from '@wordpress/i18n';

import metadata from './block.json';

const TEMPLATE = [
	[
		'core/paragraph',
		{ placeholder: __( 'Add text, images or any block…', 'mosne-blocks' ) },
	],
];

function Edit() {
	const innerBlocksProps = useInnerBlocksProps( useBlockProps(), {
		renderAppender: InnerBlocks.DefaultBlockAppender,
	} );
	return <div { ...innerBlocksProps } />;
}

function save() {
	return <div { ...useInnerBlocksProps.save( useBlockProps.save() ) } />;
}

registerBlockType( metadata.name, { edit: Edit, save, template: TEMPLATE } );
