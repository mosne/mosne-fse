import { createBlock } from '@wordpress/blocks';
import {
	BlockControls,
	InspectorControls,
	store as blockEditorStore,
	useBlockProps,
	useInnerBlocksProps,
} from '@wordpress/block-editor';
import {
	PanelBody,
	RangeControl,
	TextControl,
	ToggleControl,
	ToolbarButton,
	ToolbarGroup,
} from '@wordpress/components';
import { useDispatch, useSelect } from '@wordpress/data';
import { useEffect, useRef, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import { getIndex, getVisible, scrollToSlide } from './track';

export default function Edit( { attributes, setAttributes, clientId } ) {
	const { columns, showArrows, showDots, label } = attributes;
	const track = useRef();
	const [ index, setIndex ] = useState( 0 );
	const [ visible, setVisible ] = useState( 1 );

	const count = useSelect(
		( select ) => select( blockEditorStore ).getBlockCount( clientId ),
		[ clientId ]
	);
	const { insertBlock } = useDispatch( blockEditorStore );
	const last = Math.max( 0, count - visible );

	useEffect( () => {
		const element = track.current;
		const observer = new element.ownerDocument.defaultView.ResizeObserver(
			() => {
				setVisible( getVisible( element ) );
				setIndex( getIndex( element ) );
			}
		);
		observer.observe( element );
		return () => observer.disconnect();
	}, [ columns, count ] );

	const blockProps = useBlockProps( {
		className: 'is-ready',
		style: { '--mosne-slider-columns': columns },
	} );
	const trackProps = useInnerBlocksProps(
		{
			ref: track,
			className: 'wp-block-mosne-blocks-slider__track',
			onScroll: () => setIndex( getIndex( track.current ) ),
		},
		{
			allowedBlocks: [ 'mosne-blocks/slide' ],
			orientation: 'horizontal',
			renderAppender: false,
		}
	);

	return (
		<>
			<BlockControls>
				<ToolbarGroup>
					<ToolbarButton
						onClick={ () =>
							insertBlock(
								createBlock( 'mosne-blocks/slide' ),
								count,
								clientId
							)
						}
					>
						{ __( 'Add slide', 'mosne-blocks' ) }
					</ToolbarButton>
				</ToolbarGroup>
			</BlockControls>
			<InspectorControls>
				<PanelBody title={ __( 'Settings', 'mosne-blocks' ) }>
					<RangeControl
						label={ __( 'Slides side by side', 'mosne-blocks' ) }
						help={ __(
							'On wide screens. Tablets show up to two, phones one.',
							'mosne-blocks'
						) }
						value={ columns }
						onChange={ ( value ) =>
							setAttributes( { columns: value } )
						}
						min={ 1 }
						max={ 4 }
						__next40pxDefaultSize
					/>
					<ToggleControl
						label={ __( 'Show arrows', 'mosne-blocks' ) }
						checked={ showArrows }
						onChange={ ( value ) =>
							setAttributes( { showArrows: value } )
						}
					/>
					<ToggleControl
						label={ __( 'Show dots', 'mosne-blocks' ) }
						checked={ showDots }
						onChange={ ( value ) =>
							setAttributes( { showDots: value } )
						}
					/>
					<TextControl
						label={ __(
							'Name for screen readers',
							'mosne-blocks'
						) }
						help={ __(
							'Says what the slider shows, such as “Client testimonials”.',
							'mosne-blocks'
						) }
						value={ label }
						onChange={ ( value ) =>
							setAttributes( { label: value } )
						}
						__next40pxDefaultSize
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<div { ...trackProps } />
				{ last > 0 && ( showArrows || showDots ) && (
					<div className="wp-block-mosne-blocks-slider__controls">
						{ showDots && (
							<div className="wp-block-mosne-blocks-slider__dots">
								{ Array.from(
									{ length: last + 1 },
									( _, i ) => (
										<button
											key={ i }
											type="button"
											className="wp-block-mosne-blocks-slider__dot"
											aria-label={ sprintf(
												/* translators: 1: slide number, 2: number of slides. */
												__(
													'Slide %1$d of %2$d',
													'mosne-blocks'
												),
												i + 1,
												count
											) }
											aria-disabled={ i === index }
											onClick={ () =>
												scrollToSlide(
													track.current,
													i
												)
											}
										/>
									)
								) }
							</div>
						) }
						{ showArrows && (
							<div className="wp-block-mosne-blocks-slider__arrows">
								<button
									type="button"
									className="wp-block-mosne-blocks-slider__arrow is-previous"
									aria-label={ __(
										'Previous slide',
										'mosne-blocks'
									) }
									aria-disabled={ index <= 0 }
									onClick={ () =>
										scrollToSlide(
											track.current,
											index - 1
										)
									}
								/>
								<button
									type="button"
									className="wp-block-mosne-blocks-slider__arrow is-next"
									aria-label={ __(
										'Next slide',
										'mosne-blocks'
									) }
									aria-disabled={ index >= last }
									onClick={ () =>
										scrollToSlide(
											track.current,
											index + 1
										)
									}
								/>
							</div>
						) }
					</div>
				) }
			</div>
		</>
	);
}
