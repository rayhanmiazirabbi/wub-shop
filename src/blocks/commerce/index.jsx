/**
 * Homepage commerce blocks: editor UI.
 *
 * These blocks render on the server (blocks/category-cards, product-tabs,
 * review-highlights), so the canvas shows a live server preview and the
 * sidebar edits the attributes. Term lists come from the Store API, the
 * same source the front end uses.
 */
import apiFetch from '@wordpress/api-fetch';
import {
	InspectorControls,
	MediaUpload,
	MediaUploadCheck,
	useBlockProps,
} from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import {
	Button,
	Disabled,
	FormTokenField,
	PanelBody,
	Placeholder,
	RangeControl,
	SelectControl,
	Spinner,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';

const STORE = '/wc/store/v1/products';

/**
 * Store API list, fetched once per path.
 *
 * @param {string|null} path Store API path, or null to skip.
 * @return {Array|null} Items, or null while loading.
 */
function useStoreList( path ) {
	const [ items, setItems ] = useState( null );
	useEffect( () => {
		if ( ! path ) {
			setItems( [] );
			return undefined;
		}
		let live = true;
		setItems( null );
		apiFetch( { path } )
			.then(
				( data ) =>
					live && setItems( Array.isArray( data ) ? data : [] )
			)
			.catch( () => live && setItems( [] ) );
		return () => {
			live = false;
		};
	}, [ path ] );
	return items;
}

/**
 * Pick terms by name; stores IDs in the chosen order.
 *
 * @param {Object}                  props
 * @param {string}                  props.label    Field label.
 * @param {string}                  props.help     Help text.
 * @param {Array}                   props.terms    Store API terms ({ id, name }).
 * @param {number[]}                props.value    Selected IDs.
 * @param {(ids: number[]) => void} props.onChange Receives IDs.
 */
function TermPicker( { label, help, terms, value, onChange } ) {
	if ( null === terms ) {
		return <Spinner />;
	}
	const byId = new Map( terms.map( ( term ) => [ term.id, term.name ] ) );
	const byName = new Map( terms.map( ( term ) => [ term.name, term.id ] ) );
	return (
		<FormTokenField
			__next40pxDefaultSize
			__nextHasNoMarginBottom
			__experimentalExpandOnFocus
			label={ label }
			value={ value.map( ( id ) => byId.get( id ) ).filter( Boolean ) }
			suggestions={ terms.map( ( term ) => term.name ) }
			onChange={ ( names ) =>
				onChange(
					names
						.map( ( name ) => byName.get( name ) )
						.filter( ( id ) => undefined !== id )
				)
			}
			__experimentalShowHowTo={ false }
			help={ help }
		/>
	);
}

/**
 * Live server preview.
 *
 * @param {Object} props
 * @param {string} props.block      Block name.
 * @param {Object} props.attributes Attributes.
 * @param {string} props.empty      Shown when the block renders nothing.
 */
function Preview( { block, attributes, empty } ) {
	return (
		<Disabled>
			<ServerSideRender
				block={ block }
				attributes={ attributes }
				skipBlockSupportAttributes
				EmptyResponsePlaceholder={ () => (
					<Placeholder label={ empty } />
				) }
			/>
		</Disabled>
	);
}

const LAYOUTS = [
	{ label: __( 'Grid', 'wub-shop' ), value: 'grid' },
	{ label: __( 'Scrolling row', 'wub-shop' ), value: 'scroll' },
];

function CategoryCardsEdit( { name, attributes, setAttributes } ) {
	const { categories, limit, layout, columns, ratio, showCount, hideEmpty } =
		attributes;
	const terms = useStoreList( `${ STORE }/categories` );
	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Categories', 'wub-shop' ) }>
					<TermPicker
						label={ __( 'Show these categories', 'wub-shop' ) }
						help={ __(
							'In this order. Leave empty to show top-level categories in the store order.',
							'wub-shop'
						) }
						terms={ terms }
						value={ categories }
						onChange={ ( value ) =>
							setAttributes( { categories: value } )
						}
					/>
					{ 0 === categories.length && (
						<RangeControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __( 'Number of categories', 'wub-shop' ) }
							min={ 1 }
							max={ 24 }
							value={ limit }
							onChange={ ( value ) =>
								setAttributes( { limit: value ?? 6 } )
							}
						/>
					) }
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Show product count', 'wub-shop' ) }
						checked={ showCount }
						onChange={ ( value ) =>
							setAttributes( { showCount: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Hide empty categories', 'wub-shop' ) }
						checked={ hideEmpty }
						onChange={ ( value ) =>
							setAttributes( { hideEmpty: value } )
						}
					/>
				</PanelBody>
				<PanelBody title={ __( 'Layout', 'wub-shop' ) }>
					{ name === 'wub-shop/category-cards' && (
						<SelectControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __( 'Layout', 'wub-shop' ) }
							value={ layout }
							options={ LAYOUTS }
							onChange={ ( value ) =>
								setAttributes( { layout: value } )
							}
						/>
					) }
					{ layout === 'scroll' && (
						<ToggleControl
							__nextHasNoMarginBottom
							label={ __( 'Auto-scroll categories', 'wub-shop' ) }
							checked={ attributes.autoplay }
							onChange={ ( autoplay ) =>
								setAttributes( { autoplay } )
							}
						/>
					) }
					{ layout === 'scroll' && attributes.autoplay && (
						<RangeControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __( 'Seconds per scroll', 'wub-shop' ) }
							min={ 3 }
							max={ 15 }
							value={ attributes.interval }
							onChange={ ( interval ) =>
								setAttributes( { interval: interval ?? 6 } )
							}
						/>
					) }
					<RangeControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Cards across on desktop', 'wub-shop' ) }
						min={ 2 }
						max={ 6 }
						value={ columns }
						onChange={ ( value ) =>
							setAttributes( { columns: value ?? 3 } )
						}
					/>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Image shape', 'wub-shop' ) }
						value={ ratio }
						options={ [ '1/1', '4/5', '3/4', '4/3' ].map(
							( value ) => ( {
								label: value.replace( '/', ' : ' ),
								value,
							} )
						) }
						onChange={ ( value ) =>
							setAttributes( { ratio: value } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...useBlockProps() }>
				<Preview
					block={ name }
					attributes={ attributes }
					empty={ __(
						'No product categories to show yet.',
						'wub-shop'
					) }
				/>
			</div>
		</>
	);
}

const ORDERS = [
	{ label: __( 'Best selling', 'wub-shop' ), value: 'popularity' },
	{ label: __( 'Newest', 'wub-shop' ), value: 'date' },
	{ label: __( 'Top rated', 'wub-shop' ), value: 'rating' },
	{ label: __( 'Price: low to high', 'wub-shop' ), value: 'price' },
	{ label: __( 'Price: high to low', 'wub-shop' ), value: 'price-desc' },
	{ label: __( 'Store order', 'wub-shop' ), value: 'menu_order' },
];

function ProductTabsEdit( { attributes, setAttributes } ) {
	const { label, taxonomy, terms, limit, columns, order, inStockOnly } =
		attributes;
	const attributeTaxonomies = useStoreList( `${ STORE }/attributes` ) || [];
	const attribute = attributeTaxonomies.find(
		( item ) => item.taxonomy === taxonomy
	);

	let termsPath = null;
	if ( 'product_cat' === taxonomy ) {
		termsPath = `${ STORE }/categories`;
	} else if ( 'product_tag' === taxonomy ) {
		termsPath = `${ STORE }/tags`;
	} else if ( attribute ) {
		termsPath = `${ STORE }/attributes/${ attribute.id }/terms`;
	}
	const termList = useStoreList( termsPath );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Tabs', 'wub-shop' ) }>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'One tab per', 'wub-shop' ) }
						value={ taxonomy }
						options={ [
							{
								label: __( 'Category', 'wub-shop' ),
								value: 'product_cat',
							},
							{
								label: __( 'Tag', 'wub-shop' ),
								value: 'product_tag',
							},
							...attributeTaxonomies.map( ( item ) => ( {
								label: item.name,
								value: item.taxonomy,
							} ) ),
						] }
						onChange={ ( value ) =>
							setAttributes( { taxonomy: value, terms: [] } )
						}
					/>
					<TermPicker
						label={ __( 'Tabs, in order', 'wub-shop' ) }
						help={ __(
							'Leave empty to use the first four with products.',
							'wub-shop'
						) }
						terms={ termList }
						value={ terms }
						onChange={ ( value ) =>
							setAttributes( { terms: value } )
						}
					/>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Accessible name', 'wub-shop' ) }
						help={ __(
							'Read by screen readers, e.g. "Shop by skin type".',
							'wub-shop'
						) }
						value={ label }
						onChange={ ( value ) =>
							setAttributes( { label: value } )
						}
					/>
				</PanelBody>
				<PanelBody title={ __( 'Products', 'wub-shop' ) }>
					<RangeControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Products per tab', 'wub-shop' ) }
						min={ 2 }
						max={ 24 }
						value={ limit }
						onChange={ ( value ) =>
							setAttributes( { limit: value ?? 8 } )
						}
					/>
					<RangeControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Products across on desktop', 'wub-shop' ) }
						min={ 2 }
						max={ 6 }
						value={ columns }
						onChange={ ( value ) =>
							setAttributes( { columns: value ?? 4 } )
						}
					/>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Sort by', 'wub-shop' ) }
						value={ order }
						options={ ORDERS }
						onChange={ ( value ) =>
							setAttributes( { order: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Hide out-of-stock products', 'wub-shop' ) }
						checked={ inStockOnly }
						onChange={ ( value ) =>
							setAttributes( { inStockOnly: value } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...useBlockProps() }>
				<Preview
					block="wub-shop/product-tabs"
					attributes={ attributes }
					empty={ __(
						'No terms with products to show yet.',
						'wub-shop'
					) }
				/>
			</div>
		</>
	);
}

function ReviewHighlightsEdit( { attributes, setAttributes } ) {
	const {
		limit,
		minRating,
		verifiedOnly,
		photosOnly,
		showSummary,
		layout,
		columns,
	} = attributes;
	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Reviews', 'wub-shop' ) }>
					<RangeControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Number of reviews', 'wub-shop' ) }
						min={ 1 }
						max={ 24 }
						value={ limit }
						onChange={ ( value ) =>
							setAttributes( { limit: value ?? 6 } )
						}
					/>
					<RangeControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Lowest star rating shown', 'wub-shop' ) }
						min={ 1 }
						max={ 5 }
						value={ minRating }
						onChange={ ( value ) =>
							setAttributes( { minRating: value ?? 4 } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Verified owners only', 'wub-shop' ) }
						checked={ verifiedOnly }
						onChange={ ( value ) =>
							setAttributes( { verifiedOnly: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Reviews with photos only', 'wub-shop' ) }
						help={ __(
							'Needs review photos from the commerce engine.',
							'wub-shop'
						) }
						checked={ photosOnly }
						onChange={ ( value ) =>
							setAttributes( { photosOnly: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Show average rating', 'wub-shop' ) }
						help={ __(
							'Always counts every approved review, not only the ones shown.',
							'wub-shop'
						) }
						checked={ showSummary }
						onChange={ ( value ) =>
							setAttributes( { showSummary: value } )
						}
					/>
				</PanelBody>
				<PanelBody title={ __( 'Layout', 'wub-shop' ) }>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Layout', 'wub-shop' ) }
						value={ layout }
						options={ LAYOUTS }
						onChange={ ( value ) =>
							setAttributes( { layout: value } )
						}
					/>
					<RangeControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Reviews across on desktop', 'wub-shop' ) }
						min={ 1 }
						max={ 4 }
						value={ columns }
						onChange={ ( value ) =>
							setAttributes( { columns: value ?? 3 } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...useBlockProps() }>
				<Preview
					block="wub-shop/review-highlights"
					attributes={ attributes }
					empty={ __(
						'No approved reviews match yet. This block stays hidden on the site until one does.',
						'wub-shop'
					) }
				/>
			</div>
		</>
	);
}

const save = () => null;

registerBlockType( 'wub-shop/category-cards', {
	edit: CategoryCardsEdit,
	save,
} );
registerBlockType( 'wub-shop/category-slider', {
	edit: CategoryCardsEdit,
	save,
} );
registerBlockType( 'wub-shop/product-tabs', { edit: ProductTabsEdit, save } );
registerBlockType( 'wub-shop/review-highlights', {
	edit: ReviewHighlightsEdit,
	save,
} );

function VideoReelEdit( { attributes, setAttributes } ) {
	const { videos } = attributes;
	const update = ( index, patch ) =>
		setAttributes( {
			videos: videos.map( ( clip, i ) =>
				i === index ? { ...clip, ...patch } : clip
			),
		} );
	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Videos', 'wub-shop' ) }>
					{ videos.map( ( clip, index ) => (
						<fieldset key={ index }>
							<TextControl
								label={ __(
									'YouTube or Vimeo URL',
									'wub-shop'
								) }
								value={ clip.url || '' }
								onChange={ ( url ) => update( index, { url } ) }
							/>
							<TextControl
								label={ __( 'Video title', 'wub-shop' ) }
								value={ clip.title || '' }
								onChange={ ( title ) =>
									update( index, { title } )
								}
							/>
							<TextControl
								type="number"
								min={ 1 }
								label={ __(
									'Product ID (optional)',
									'wub-shop'
								) }
								value={ clip.productId || '' }
								onChange={ ( id ) =>
									update( index, { productId: Number( id ) } )
								}
							/>
							<MediaUploadCheck>
								<MediaUpload
									allowedTypes={ [ 'image' ] }
									value={ clip.posterId }
									onSelect={ ( media ) =>
										update( index, { posterId: media.id } )
									}
									render={ ( { open } ) => (
										<Button
											variant="secondary"
											onClick={ open }
										>
											{ clip.posterId
												? __(
														'Change poster',
														'wub-shop'
													)
												: __(
														'Choose poster',
														'wub-shop'
													) }
										</Button>
									) }
								/>
							</MediaUploadCheck>
							<Button
								isDestructive
								onClick={ () =>
									setAttributes( {
										videos: videos.filter(
											( _, i ) => i !== index
										),
									} )
								}
							>
								{ __( 'Remove video', 'wub-shop' ) }
							</Button>
						</fieldset>
					) ) }
					<Button
						variant="primary"
						disabled={ videos.length >= 12 }
						onClick={ () =>
							setAttributes( { videos: [ ...videos, {} ] } )
						}
					>
						{ __( 'Add video', 'wub-shop' ) }
					</Button>
				</PanelBody>
			</InspectorControls>
			<div { ...useBlockProps() }>
				<Preview
					block="wub-shop/video-reel"
					attributes={ attributes }
					empty={ __( 'Add videos in the sidebar.', 'wub-shop' ) }
				/>
			</div>
		</>
	);
}

function BrandLogosEdit( { attributes, setAttributes } ) {
	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Layout', 'wub-shop' ) }>
					<ToggleControl
						label={ __( 'Animate logos', 'wub-shop' ) }
						checked={ attributes.marquee }
						onChange={ ( marquee ) => setAttributes( { marquee } ) }
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...useBlockProps() }>
				<Preview
					block="wub-shop/brand-logos"
					attributes={ attributes }
					empty={ __(
						'Add logos to brands with products.',
						'wub-shop'
					) }
				/>
			</div>
		</>
	);
}

registerBlockType( 'wub-shop/video-reel', { edit: VideoReelEdit, save } );
registerBlockType( 'wub-shop/brand-logos', { edit: BrandLogosEdit, save } );
registerBlockType( 'wub-shop/chat-button', {
	edit: function ChatEdit() {
		return (
			<div { ...useBlockProps() }>
				<Placeholder label={ __( 'Chat button', 'wub-shop' ) }>
					{ __(
						'Set your WhatsApp number in Theme Options → Integrations.',
						'wub-shop'
					) }
				</Placeholder>
			</div>
		);
	},
	save,
} );
