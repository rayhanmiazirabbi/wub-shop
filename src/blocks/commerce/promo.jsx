/**
 * Promotional blocks: editor UI for Promo Banners, Deal Spotlight and
 * Coupon Banner. All three render on the server.
 */
import {
	InspectorControls,
	MediaUpload,
	MediaUploadCheck,
	useBlockProps,
} from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import {
	Button,
	PanelBody,
	SelectControl,
	TextControl,
	TextareaControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { ImageItems, Preview, ProductPicker } from './shared';

const save = () => null;

function PromoBannersEdit( { attributes, setAttributes } ) {
	const { layout, items, height, textPosition, priority } = attributes;
	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Layout', 'wub-shop' ) }>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Layout', 'wub-shop' ) }
						value={ layout }
						options={ [
							{
								label: __( 'One banner', 'wub-shop' ),
								value: '1',
							},
							{
								label: __( 'Two side by side', 'wub-shop' ),
								value: '2',
							},
							{
								label: __( 'Three in a row', 'wub-shop' ),
								value: '3',
							},
							{
								label: __( 'Four in a row', 'wub-shop' ),
								value: '4',
							},
							{
								label: __(
									'Large left, two stacked right',
									'wub-shop'
								),
								value: '1-2',
							},
							{
								label: __(
									'Two stacked left, large right',
									'wub-shop'
								),
								value: '2-1',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { layout: value } )
						}
					/>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Height', 'wub-shop' ) }
						value={ height }
						options={ [
							{
								label: __( 'Small', 'wub-shop' ),
								value: 'small',
							},
							{
								label: __( 'Medium', 'wub-shop' ),
								value: 'medium',
							},
							{
								label: __( 'Large', 'wub-shop' ),
								value: 'large',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { height: value } )
						}
					/>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Text position', 'wub-shop' ) }
						value={ textPosition }
						options={ [
							{
								label: __( 'Bottom', 'wub-shop' ),
								value: 'bottom',
							},
							{
								label: __( 'Centre', 'wub-shop' ),
								value: 'center',
							},
							{ label: __( 'Top', 'wub-shop' ), value: 'top' },
						] }
						onChange={ ( value ) =>
							setAttributes( { textPosition: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Load first image right away',
							'wub-shop'
						) }
						help={ __(
							'Turn on only when this block is at the top of the page.',
							'wub-shop'
						) }
						checked={ priority }
						onChange={ ( value ) =>
							setAttributes( { priority: value } )
						}
					/>
				</PanelBody>
				<PanelBody title={ __( 'Banners', 'wub-shop' ) }>
					<ImageItems
						items={ items }
						max={ 4 }
						/* translators: %d: banner number. */
						itemLabel={ __( 'Banner %d', 'wub-shop' ) }
						addLabel={ __( 'Add banner', 'wub-shop' ) }
						colors={ [
							{
								label: __( 'Soft', 'wub-shop' ),
								value: 'base-2',
							},
							{
								label: __( 'Accent', 'wub-shop' ),
								value: 'accent',
							},
							{
								label: __( 'Dark', 'wub-shop' ),
								value: 'contrast',
							},
							{ label: __( 'Sale', 'wub-shop' ), value: 'sale' },
						] }
						fields={ [
							{ key: 'url', label: __( 'Link URL', 'wub-shop' ) },
							{
								key: 'eyebrow',
								label: __( 'Small label', 'wub-shop' ),
							},
							{
								key: 'heading',
								label: __( 'Heading', 'wub-shop' ),
							},
							{ key: 'text', label: __( 'Text', 'wub-shop' ) },
							{
								key: 'button',
								label: __( 'Button text', 'wub-shop' ),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { items: value } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...useBlockProps() }>
				<Preview
					block="wub-shop/promo-banners"
					attributes={ attributes }
					empty={ __( 'Add banners in the sidebar.', 'wub-shop' ) }
				/>
			</div>
		</>
	);
}

function DealSpotlightEdit( { attributes, setAttributes } ) {
	const {
		productId,
		eyebrow,
		showCountdown,
		showStock,
		showDescription,
		inStockOnly,
		imagePosition,
	} = attributes;
	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Deal', 'wub-shop' ) }>
					<ProductPicker
						label={ __( 'Product', 'wub-shop' ) }
						help={ __(
							'Must be on sale. Leave empty to show the on-sale product whose sale ends soonest.',
							'wub-shop'
						) }
						max={ 1 }
						value={ productId > 0 ? [ productId ] : [] }
						onChange={ ( ids ) =>
							setAttributes( { productId: ids[ 0 ] || 0 } )
						}
					/>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Small label', 'wub-shop' ) }
						help={ __( 'E.g. "Weekend offer".', 'wub-shop' ) }
						value={ eyebrow }
						onChange={ ( value ) =>
							setAttributes( { eyebrow: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Show countdown', 'wub-shop' ) }
						help={ __(
							'Only appears when the sale has a scheduled end date.',
							'wub-shop'
						) }
						checked={ showCountdown }
						onChange={ ( value ) =>
							setAttributes( { showCountdown: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Show stock quantity', 'wub-shop' ) }
						help={ __(
							'Only for products that track stock.',
							'wub-shop'
						) }
						checked={ showStock }
						onChange={ ( value ) =>
							setAttributes( { showStock: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Show short description', 'wub-shop' ) }
						checked={ showDescription }
						onChange={ ( value ) =>
							setAttributes( { showDescription: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Hide when out of stock', 'wub-shop' ) }
						checked={ inStockOnly }
						onChange={ ( value ) =>
							setAttributes( { inStockOnly: value } )
						}
					/>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Image position', 'wub-shop' ) }
						value={ imagePosition }
						options={ [
							{ label: __( 'Left', 'wub-shop' ), value: 'left' },
							{
								label: __( 'Right', 'wub-shop' ),
								value: 'right',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { imagePosition: value } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...useBlockProps() }>
				<Preview
					block="wub-shop/deal-spotlight"
					attributes={ attributes }
					empty={ __(
						'No product on sale to show. This block stays hidden on the site until there is one.',
						'wub-shop'
					) }
				/>
			</div>
		</>
	);
}

function CouponBannerEdit( { attributes, setAttributes } ) {
	const { code, heading, text, showTerms, tone, imageId } = attributes;
	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Coupon', 'wub-shop' ) }>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Coupon code', 'wub-shop' ) }
						help={ __(
							'An existing WooCommerce coupon. The discount, minimum spend and end date are read from it.',
							'wub-shop'
						) }
						value={ code }
						onChange={ ( value ) =>
							setAttributes( { code: value } )
						}
					/>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Heading', 'wub-shop' ) }
						value={ heading }
						onChange={ ( value ) =>
							setAttributes( { heading: value } )
						}
					/>
					<TextareaControl
						__nextHasNoMarginBottom
						label={ __( 'Text', 'wub-shop' ) }
						value={ text }
						onChange={ ( value ) =>
							setAttributes( { text: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Show minimum spend and end date',
							'wub-shop'
						) }
						checked={ showTerms }
						onChange={ ( value ) =>
							setAttributes( { showTerms: value } )
						}
					/>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Colour', 'wub-shop' ) }
						value={ tone }
						options={ [
							{
								label: __( 'Accent', 'wub-shop' ),
								value: 'accent',
							},
							{ label: __( 'Soft', 'wub-shop' ), value: 'soft' },
							{ label: __( 'Dark', 'wub-shop' ), value: 'dark' },
						] }
						onChange={ ( value ) =>
							setAttributes( { tone: value } )
						}
					/>
					<MediaUploadCheck>
						<MediaUpload
							allowedTypes={ [ 'image' ] }
							value={ imageId }
							onSelect={ ( media ) =>
								setAttributes( { imageId: media.id } )
							}
							render={ ( { open } ) => (
								<Button variant="secondary" onClick={ open }>
									{ imageId
										? __( 'Change image', 'wub-shop' )
										: __(
												'Add image (optional)',
												'wub-shop'
											) }
								</Button>
							) }
						/>
					</MediaUploadCheck>
					{ !! imageId && (
						<Button
							variant="link"
							isDestructive
							onClick={ () => setAttributes( { imageId: 0 } ) }
						>
							{ __( 'Remove image', 'wub-shop' ) }
						</Button>
					) }
				</PanelBody>
			</InspectorControls>
			<div { ...useBlockProps() }>
				<Preview
					block="wub-shop/coupon-banner"
					attributes={ attributes }
					empty={ __(
						'Enter the code of a published coupon that has not expired or been used up.',
						'wub-shop'
					) }
				/>
			</div>
		</>
	);
}

registerBlockType( 'wub-shop/promo-banners', { edit: PromoBannersEdit, save } );
registerBlockType( 'wub-shop/deal-spotlight', {
	edit: DealSpotlightEdit,
	save,
} );
registerBlockType( 'wub-shop/coupon-banner', { edit: CouponBannerEdit, save } );
