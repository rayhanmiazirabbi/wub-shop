/**
 * Slider and slide blocks: editor UI.
 *
 * Both blocks are rendered on the server (blocks/slider, blocks/slide); the
 * editor saves only the inner blocks. Slides show side by side in a
 * scrollable track, like on the front end.
 */
import {
	BlockControls,
	InnerBlocks,
	InspectorControls,
	MediaPlaceholder,
	MediaReplaceFlow,
	MediaUpload,
	MediaUploadCheck,
	useBlockProps,
	useInnerBlocksProps,
} from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import {
	Button,
	Notice,
	PanelBody,
	RangeControl,
	SelectControl,
	TextControl,
	TextareaControl,
	ToggleControl,
} from '@wordpress/components';
import { store as coreStore } from '@wordpress/core-data';
import { useSelect } from '@wordpress/data';
import { __ } from '@wordpress/i18n';

const RATIOS = [
	'3/1',
	'21/9',
	'16/9',
	'3/2',
	'4/3',
	'1/1',
	'4/5',
	'3/4',
	'2/3',
	'9/16',
].map( ( value ) => ( { label: value.replace( '/', ' : ' ), value } ) );

const SLIDE = 'wub-shop/slide';
const TEXT_BLOCKS = [ 'core/heading', 'core/paragraph', 'core/buttons' ];

function SliderEdit( { attributes, setAttributes } ) {
	const { label, ratio, mobileRatio, autoplay, interval, priority } =
		attributes;
	const blockProps = useBlockProps( {
		className: 'wub-slider',
		style: {
			'--wub-slider-ratio': ratio.replace( '/', ' / ' ),
			'--wub-slider-ratio-mobile': mobileRatio.replace( '/', ' / ' ),
		},
	} );
	const innerBlocksProps = useInnerBlocksProps(
		{ className: 'wub-slider__track' },
		{
			allowedBlocks: [ SLIDE ],
			template: [ [ SLIDE ], [ SLIDE ] ],
			orientation: 'horizontal',
			renderAppender: InnerBlocks.ButtonBlockAppender,
		}
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Slider', 'wub-shop' ) }>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Accessible name', 'wub-shop' ) }
						help={ __(
							'Read by screen readers, e.g. "Current offers". Defaults to "Featured".',
							'wub-shop'
						) }
						value={ label }
						onChange={ ( value ) =>
							setAttributes( { label: value } )
						}
					/>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Shape on desktop', 'wub-shop' ) }
						value={ ratio }
						options={ RATIOS }
						onChange={ ( value ) =>
							setAttributes( { ratio: value } )
						}
					/>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Shape on mobile', 'wub-shop' ) }
						value={ mobileRatio }
						options={ RATIOS }
						onChange={ ( value ) =>
							setAttributes( { mobileRatio: value } )
						}
					/>
				</PanelBody>
				<PanelBody title={ __( 'Behaviour', 'wub-shop' ) }>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Play automatically', 'wub-shop' ) }
						help={ __(
							'Adds a pause button. Stops on hover, focus, when off screen and for visitors who prefer reduced motion.',
							'wub-shop'
						) }
						checked={ autoplay }
						onChange={ ( value ) =>
							setAttributes( { autoplay: value } )
						}
					/>
					{ autoplay && (
						<RangeControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __( 'Seconds per slide', 'wub-shop' ) }
							min={ 3 }
							max={ 15 }
							value={ interval }
							onChange={ ( value ) =>
								setAttributes( { interval: value ?? 6 } )
							}
						/>
					) }
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Load first image first', 'wub-shop' ) }
						help={ __(
							'Keep on when this slider is at the top of the page. Turn off for sliders further down.',
							'wub-shop'
						) }
						checked={ priority }
						onChange={ ( value ) =>
							setAttributes( { priority: value } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<section { ...blockProps }>
				<div { ...innerBlocksProps } />
			</section>
		</>
	);
}

function ImagePicker( { label, id, onSelect, onRemove } ) {
	return (
		<MediaUploadCheck>
			<MediaUpload
				allowedTypes={ [ 'image' ] }
				value={ id }
				onSelect={ ( media ) => onSelect( media.id ) }
				render={ ( { open } ) => (
					<div className="wub-slide-picker">
						<Button variant="secondary" onClick={ open }>
							{ id ? label.replace : label.choose }
						</Button>
						{ !! id && onRemove && (
							<Button
								variant="link"
								isDestructive
								onClick={ onRemove }
							>
								{ __( 'Remove', 'wub-shop' ) }
							</Button>
						) }
					</div>
				) }
			/>
		</MediaUploadCheck>
	);
}

function SlideEdit( { attributes, setAttributes, clientId } ) {
	const { imageId, mobileImageId, alt, url, contentPosition, panel } =
		attributes;
	const { media, hasText } = useSelect(
		( select ) => ( {
			media: imageId ? select( coreStore ).getMedia( imageId ) : null,
			hasText:
				select( 'core/block-editor' ).getBlockCount( clientId ) > 0,
		} ),
		[ imageId, clientId ]
	);

	let className = `wub-slide is-content-${ contentPosition }`;
	if ( hasText && panel ) {
		className += ' has-panel';
	}
	const blockProps = useBlockProps( { className } );
	const innerBlocksProps = useInnerBlocksProps(
		{ className: 'wub-slide__content' },
		{
			allowedBlocks: TEXT_BLOCKS,
			renderAppender: hasText
				? undefined
				: InnerBlocks.ButtonBlockAppender,
		}
	);

	const source = imageId ? media?.source_url : attributes.imageUrl;
	const effectiveAlt = alt || media?.alt_text || '';

	if ( ! imageId && ! source ) {
		return (
			<div { ...blockProps }>
				<MediaPlaceholder
					icon="format-image"
					labels={ {
						title: __( 'Slide image', 'wub-shop' ),
						instructions: __(
							'Use a wide image for desktop. You can add a separate mobile image in the sidebar.',
							'wub-shop'
						),
					} }
					accept="image/*"
					allowedTypes={ [ 'image' ] }
					onSelect={ ( item ) =>
						setAttributes( { imageId: item.id } )
					}
				/>
			</div>
		);
	}

	return (
		<>
			<BlockControls group="other">
				<MediaReplaceFlow
					mediaId={ imageId }
					allowedTypes={ [ 'image' ] }
					accept="image/*"
					onSelect={ ( item ) =>
						setAttributes( { imageId: item.id } )
					}
					name={ __( 'Replace image', 'wub-shop' ) }
				/>
			</BlockControls>
			<InspectorControls>
				<PanelBody title={ __( 'Images', 'wub-shop' ) }>
					<ImagePicker
						label={ {
							choose: __( 'Choose mobile image', 'wub-shop' ),
							replace: __( 'Replace mobile image', 'wub-shop' ),
						} }
						id={ mobileImageId }
						onSelect={ ( id ) =>
							setAttributes( { mobileImageId: id } )
						}
						onRemove={ () => setAttributes( { mobileImageId: 0 } ) }
					/>
					<TextareaControl
						__nextHasNoMarginBottom
						label={ __( 'Alternative text', 'wub-shop' ) }
						help={ __(
							'Describe the image, including any text printed on it. Leave empty to use the alt text from the Media Library.',
							'wub-shop'
						) }
						value={ alt }
						placeholder={ media?.alt_text || '' }
						onChange={ ( value ) =>
							setAttributes( { alt: value } )
						}
					/>
					{ ! effectiveAlt && (
						<Notice status="warning" isDismissible={ false }>
							{ __(
								'This image has no alternative text.',
								'wub-shop'
							) }
						</Notice>
					) }
				</PanelBody>
				<PanelBody title={ __( 'Link and text', 'wub-shop' ) }>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						type="url"
						label={ __( 'Slide link', 'wub-shop' ) }
						help={
							hasText
								? __(
										'Not used while the slide has text: add a button to the text instead.',
										'wub-shop'
									)
								: __(
										'The whole image links here.',
										'wub-shop'
									)
						}
						value={ url }
						onChange={ ( value ) =>
							setAttributes( { url: value } )
						}
					/>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Text position', 'wub-shop' ) }
						value={ contentPosition }
						options={ [
							{ label: __( 'Left', 'wub-shop' ), value: 'left' },
							{
								label: __( 'Centre', 'wub-shop' ),
								value: 'center',
							},
							{
								label: __( 'Right', 'wub-shop' ),
								value: 'right',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { contentPosition: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Solid text panel', 'wub-shop' ) }
						help={
							panel
								? __(
										'Keeps text readable on any image.',
										'wub-shop'
									)
								: __(
										'Check the text is readable on every screen size.',
										'wub-shop'
									)
						}
						checked={ panel }
						onChange={ ( value ) =>
							setAttributes( { panel: value } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<picture className="wub-slide__media">
					{ source && (
						<img
							className="wub-slide__image"
							src={ source }
							alt={ effectiveAlt }
						/>
					) }
				</picture>
				<div className="wub-slide__overlay">
					<div { ...innerBlocksProps } />
				</div>
			</div>
		</>
	);
}

const saveInner = () => <InnerBlocks.Content />;

registerBlockType( 'wub-shop/slider', {
	edit: SliderEdit,
	save: saveInner,
} );

registerBlockType( SLIDE, {
	edit: SlideEdit,
	save: saveInner,
} );
