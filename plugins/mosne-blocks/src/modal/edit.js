import {
	RichText,
	store as blockEditorStore,
	useBlockProps,
	useInnerBlocksProps,
} from '@wordpress/block-editor';
import { useSelect } from '@wordpress/data';
import { __ } from '@wordpress/i18n';

export default function Edit( {
	attributes: { label },
	setAttributes,
	clientId,
	isSelected,
} ) {
	const isChildSelected = useSelect(
		( select ) =>
			select( blockEditorStore ).hasSelectedInnerBlock( clientId, true ),
		[ clientId ]
	);
	const contentProps = useInnerBlocksProps( {
		className: 'wp-block-mosne-blocks-modal__content',
		hidden: ! isSelected && ! isChildSelected,
	} );

	return (
		<div { ...useBlockProps() }>
			<div className="wp-block-mosne-blocks-modal__button">
				<RichText
					identifier="label"
					tagName="span"
					value={ label }
					onChange={ ( value ) => setAttributes( { label: value } ) }
					allowedFormats={ [] }
					disableLineBreaks
					aria-label={ __( 'Button text', 'mosne-blocks' ) }
					placeholder={ __( 'Button text', 'mosne-blocks' ) }
				/>
			</div>
			<div { ...contentProps } />
		</div>
	);
}
