/**
 * Conditional visibility panel for every block. The rule is stored in the
 * `wubVisibility` attribute and enforced by WubShop\Layout\Visibility.
 */
import { InspectorControls } from '@wordpress/block-editor';
import {
	CheckboxControl,
	PanelBody,
	SelectControl,
} from '@wordpress/components';
import { createHigherOrderComponent } from '@wordpress/compose';
import { addFilter } from '@wordpress/hooks';
import { __ } from '@wordpress/i18n';

const ATTRIBUTE = 'wubVisibility';

const DEVICES = [
	{ value: 'mobile', label: __( 'Mobile (under 600px)', 'wub-shop' ) },
	{ value: 'tablet', label: __( 'Tablet (600–1023px)', 'wub-shop' ) },
	{ value: 'desktop', label: __( 'Desktop (1024px and up)', 'wub-shop' ) },
];

const PAGES = [
	{ value: 'front', label: __( 'Front page', 'wub-shop' ) },
	{ value: 'blog', label: __( 'Blog', 'wub-shop' ) },
	{ value: 'shop', label: __( 'Shop and categories', 'wub-shop' ) },
	{ value: 'product', label: __( 'Product', 'wub-shop' ) },
	{ value: 'cart', label: __( 'Cart', 'wub-shop' ) },
	{ value: 'checkout', label: __( 'Checkout', 'wub-shop' ) },
	{ value: 'account', label: __( 'My account', 'wub-shop' ) },
	{ value: 'other', label: __( 'Other pages', 'wub-shop' ) },
];

const toggle = ( list = [], value, on ) =>
	on
		? [ ...new Set( [ ...list, value ] ) ]
		: list.filter( ( v ) => v !== value );

const withVisibility = createHigherOrderComponent(
	( BlockEdit ) => ( props ) => {
		const rule = props.attributes?.[ ATTRIBUTE ] ?? {};
		const update = ( patch ) => {
			const next = { ...rule, ...patch };
			const empty =
				! next.devices?.length &&
				! next.pages?.length &&
				( ! next.login || next.login === 'all' );
			props.setAttributes( { [ ATTRIBUTE ]: empty ? undefined : next } );
		};

		return (
			<>
				<BlockEdit { ...props } />
				<InspectorControls>
					<PanelBody
						title={ __( 'Visibility', 'wub-shop' ) }
						initialOpen={ false }
					>
						<SelectControl
							__nextHasNoMarginBottom
							label={ __( 'Show to', 'wub-shop' ) }
							value={ rule.login ?? 'all' }
							options={ [
								{
									value: 'all',
									label: __( 'Everyone', 'wub-shop' ),
								},
								{
									value: 'in',
									label: __(
										'Signed-in visitors only',
										'wub-shop'
									),
								},
								{
									value: 'out',
									label: __( 'Guests only', 'wub-shop' ),
								},
							] }
							onChange={ ( login ) => update( { login } ) }
						/>
						<fieldset className="wub-visibility__group">
							<legend>{ __( 'Hide on', 'wub-shop' ) }</legend>
							{ DEVICES.map( ( { value, label } ) => (
								<CheckboxControl
									key={ value }
									__nextHasNoMarginBottom
									label={ label }
									checked={
										!! rule.devices?.includes( value )
									}
									onChange={ ( on ) =>
										update( {
											devices: toggle(
												rule.devices,
												value,
												on
											),
										} )
									}
								/>
							) ) }
						</fieldset>
						<fieldset className="wub-visibility__group">
							<legend>
								{ __( 'Only show on', 'wub-shop' ) }
							</legend>
							{ PAGES.map( ( { value, label } ) => (
								<CheckboxControl
									key={ value }
									__nextHasNoMarginBottom
									label={ label }
									checked={ !! rule.pages?.includes( value ) }
									onChange={ ( on ) =>
										update( {
											pages: toggle(
												rule.pages,
												value,
												on
											),
										} )
									}
								/>
							) ) }
							<p className="description">
								{ __(
									'Leave all unchecked to show on every page.',
									'wub-shop'
								) }
							</p>
						</fieldset>
					</PanelBody>
				</InspectorControls>
			</>
		);
	},
	'withWubVisibility'
);

addFilter( 'editor.BlockEdit', 'wub-shop/visibility', withVisibility );
