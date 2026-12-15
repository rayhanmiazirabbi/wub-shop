/**
 * Product Showcase and Product Showcase with Banner: editor UI.
 *
 * Both render on the server (blocks/product-showcase/render.php); the
 * canvas shows a live preview and the sidebar edits the attributes.
 */
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import {
	PanelBody,
	RangeControl,
	SelectControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import {
	ImageItems,
	ORDERS,
	Preview,
	ProductPicker,
	STORE,
	TermPicker,
	useStoreList,
} from './shared';

const SOURCES = [
	{ label: __( 'All products', 'wub-shop' ), value: 'all' },
	{ label: __( 'Hand-picked products', 'wub-shop' ), value: 'products' },
	{ label: __( 'Products in categories', 'wub-shop' ), value: 'categories' },
	{ label: __( 'Products with tags', 'wub-shop' ), value: 'tags' },
];

function ShowcaseEdit( { name, attributes, setAttributes } ) {
	const {
		heading,
		linkText,
		linkUrl,
		source,
		products,
		categories,
		tags,
		onSale,
		featured,
		inStockOnly,
		order,
		limit,
		layout,
		columns,
		autoplay,
		interval,
	} = attributes;
	const withBanner = 'wub-shop/product-showcase-banner' === name;
	const categoryList = useStoreList(
		'categories' === source ? `${ STORE }/categories` : null
	);
	const tagList = useStoreList(
		'tags' === source ? `${ STORE }/tags` : null
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Products', 'wub-shop' ) }>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Show', 'wub-shop' ) }
						value={ source }
						options={ SOURCES }
						onChange={ ( value ) =>
							setAttributes( { source: value } )
						}
					/>
					{ 'products' === source && (
						<ProductPicker
							label={ __( 'Products, in order', 'wub-shop' ) }
							help={ __( 'Type to search.', 'wub-shop' ) }
							value={ products }
							max={ 24 }
							onChange={ ( value ) =>
								setAttributes( { products: value } )
							}
						/>
					) }
					{ 'categories' === source && (
						<TermPicker
							label={ __( 'Categories', 'wub-shop' ) }
							help={ __(
								'Products in any of these categories.',
								'wub-shop'
							) }
							terms={ categoryList }
							value={ categories }
							onChange={ ( value ) =>
								setAttributes( { categories: value } )
							}
						/>
					) }
					{ 'tags' === source && (
						<TermPicker
							label={ __( 'Tags', 'wub-shop' ) }
							help={ __(
								'Products with any of these tags.',
								'wub-shop'
							) }
							terms={ tagList }
							value={ tags }
							onChange={ ( value ) =>
								setAttributes( { tags: value } )
							}
						/>
					) }
					{ 'products' !== source && (
						<>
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
							<RangeControl
								__next40pxDefaultSize
								__nextHasNoMarginBottom
								label={ __( 'Number of products', 'wub-shop' ) }
								min={ 1 }
								max={ 24 }
								value={ limit }
								onChange={ ( value ) =>
									setAttributes( { limit: value ?? 8 } )
								}
							/>
						</>
					) }
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Only products on sale', 'wub-shop' ) }
						checked={ onSale }
						onChange={ ( value ) =>
							setAttributes( { onSale: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Only featured products', 'wub-shop' ) }
						checked={ featured }
						onChange={ ( value ) =>
							setAttributes( { featured: value } )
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
				<PanelBody title={ __( 'Heading', 'wub-shop' ) }>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Heading', 'wub-shop' ) }
						value={ heading }
						onChange={ ( value ) =>
							setAttributes( { heading: value } )
						}
					/>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( '"View all" link text', 'wub-shop' ) }
						help={ __( 'Leave empty for no link.', 'wub-shop' ) }
						value={ linkText }
						onChange={ ( value ) =>
							setAttributes( { linkText: value } )
						}
					/>
					{ !! linkText && (
						<TextControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							type="url"
							label={ __( 'Link URL', 'wub-shop' ) }
							help={ __(
								'Leave empty to link to the category or tag (when only one is chosen) or the shop.',
								'wub-shop'
							) }
							value={ linkUrl }
							onChange={ ( value ) =>
								setAttributes( { linkUrl: value } )
							}
						/>
					) }
				</PanelBody>
				<PanelBody title={ __( 'Layout', 'wub-shop' ) }>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Layout', 'wub-shop' ) }
						value={ layout }
						options={ [
							{
								label: __( 'Slider', 'wub-shop' ),
								value: 'slider',
							},
							{ label: __( 'Grid', 'wub-shop' ), value: 'grid' },
						] }
						onChange={ ( value ) =>
							setAttributes( { layout: value } )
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
					{ 'slider' === layout && (
						<ToggleControl
							__nextHasNoMarginBottom
							label={ __( 'Auto-scroll products', 'wub-shop' ) }
							help={ __(
								'Pauses on hover, focus and for visitors who prefer reduced motion.',
								'wub-shop'
							) }
							checked={ autoplay }
							onChange={ ( value ) =>
								setAttributes( { autoplay: value } )
							}
						/>
					) }
					{ 'slider' === layout && autoplay && (
						<RangeControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __( 'Seconds per scroll', 'wub-shop' ) }
							min={ 3 }
							max={ 15 }
							value={ interval }
							onChange={ ( value ) =>
								setAttributes( { interval: value ?? 6 } )
							}
						/>
					) }
				</PanelBody>
				{ withBanner && (
					<BannerPanel
						attributes={ attributes }
						setAttributes={ setAttributes }
					/>
				) }
			</InspectorControls>
			<div { ...useBlockProps() }>
				<Preview
					block={ name }
					attributes={ attributes }
					empty={ __(
						'No products match these settings yet.',
						'wub-shop'
					) }
				/>
			</div>
		</>
	);
}

function BannerPanel( { attributes, setAttributes } ) {
	const {
		banners,
		bannerPosition,
		bannerWidth,
		bannerAutoplay,
		bannerInterval,
	} = attributes;
	return (
		<PanelBody title={ __( 'Banner', 'wub-shop' ) }>
			<SelectControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __( 'Banner position', 'wub-shop' ) }
				value={ bannerPosition }
				options={ [
					{ label: __( 'Left', 'wub-shop' ), value: 'left' },
					{ label: __( 'Right', 'wub-shop' ), value: 'right' },
				] }
				onChange={ ( value ) =>
					setAttributes( { bannerPosition: value } )
				}
			/>
			<SelectControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __( 'Banner width', 'wub-shop' ) }
				value={ bannerWidth }
				options={ [
					{ label: __( 'Narrow', 'wub-shop' ), value: 'narrow' },
					{ label: __( 'Medium', 'wub-shop' ), value: 'medium' },
					{ label: __( 'Wide', 'wub-shop' ), value: 'wide' },
				] }
				onChange={ ( value ) =>
					setAttributes( { bannerWidth: value } )
				}
			/>
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __( 'Auto-play banner slides', 'wub-shop' ) }
				checked={ bannerAutoplay }
				onChange={ ( value ) =>
					setAttributes( { bannerAutoplay: value } )
				}
			/>
			{ bannerAutoplay && (
				<RangeControl
					__next40pxDefaultSize
					__nextHasNoMarginBottom
					label={ __( 'Seconds per slide', 'wub-shop' ) }
					min={ 3 }
					max={ 15 }
					value={ bannerInterval }
					onChange={ ( value ) =>
						setAttributes( { bannerInterval: value ?? 5 } )
					}
				/>
			) }
			<ImageItems
				items={ banners }
				max={ 8 }
				/* translators: %d: slide number. */
				itemLabel={ __( 'Slide %d', 'wub-shop' ) }
				addLabel={ __( 'Add slide', 'wub-shop' ) }
				fields={ [
					{ key: 'url', label: __( 'Link URL', 'wub-shop' ) },
					{ key: 'heading', label: __( 'Heading', 'wub-shop' ) },
					{ key: 'text', label: __( 'Text', 'wub-shop' ) },
					{ key: 'button', label: __( 'Button text', 'wub-shop' ) },
				] }
				onChange={ ( value ) => setAttributes( { banners: value } ) }
			/>
		</PanelBody>
	);
}

const save = () => null;

registerBlockType( 'wub-shop/product-showcase', { edit: ShowcaseEdit, save } );
registerBlockType( 'wub-shop/product-showcase-banner', {
	edit: ShowcaseEdit,
	save,
} );
