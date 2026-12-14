/**
 * WUB Shop options screen. Loaded only on Appearance → WUB Shop.
 *
 * Values are read and saved through core's /wp/v2/settings endpoint; PHP
 * (WubShop\Core\Options) validates and applies defaults on save.
 */
import apiFetch from '@wordpress/api-fetch';
import {
	Button,
	FormFileUpload,
	Modal,
	Notice,
	Spinner,
	TabPanel,
	ToggleControl,
	SelectControl,
	TextControl,
} from '@wordpress/components';
import { createRoot, useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import './style.css';

const OPTION = 'wub_shop_options';

const HEADER_VARIANTS = [
	{ value: 'default', label: __( 'Default', 'wub-shop' ) },
	{ value: 'centered', label: __( 'Centered logo', 'wub-shop' ) },
	{ value: 'minimal', label: __( 'Minimal (no menu)', 'wub-shop' ) },
];

const POSITIONS = [
	{ value: 'header', label: __( 'Header', 'wub-shop' ) },
	{ value: 'footer', label: __( 'Footer', 'wub-shop' ) },
	{ value: 'off', label: __( 'Hidden', 'wub-shop' ) },
];

/** Field labels live here so they can be translated. */
const GROUPS = [
	{
		name: 'general',
		title: __( 'General', 'wub-shop' ),
		fields: [
			{
				key: 'content_width',
				type: 'number',
				label: __( 'Content width override (px)', 'wub-shop' ),
				help: __(
					'0 keeps the width set in Global Styles.',
					'wub-shop'
				),
				min: 0,
				max: 2000,
			},
			{
				key: 'dark_mode',
				type: 'select',
				label: __( 'Dark mode', 'wub-shop' ),
				help: __(
					'Manual shows a toggle (add the Dark mode toggle block where you want it); System follows the visitor’s device setting.',
					'wub-shop'
				),
				options: [
					{ value: 'off', label: __( 'Off', 'wub-shop' ) },
					{
						value: 'manual',
						label: __( 'Manual toggle', 'wub-shop' ),
					},
					{
						value: 'system',
						label: __( 'Follow system', 'wub-shop' ),
					},
				],
			},
		],
	},
	{
		name: 'header',
		title: __( 'Header', 'wub-shop' ),
		fields: [
			{
				key: 'sticky',
				type: 'select',
				label: __( 'Sticky header', 'wub-shop' ),
				options: [
					{ value: 'always', label: __( 'Always', 'wub-shop' ) },
					{ value: 'off', label: __( 'Off', 'wub-shop' ) },
				],
			},
			{
				key: 'variant',
				type: 'select',
				label: __( 'Header layout', 'wub-shop' ),
				help: __(
					'Each layout is a template part you can edit in the Site Editor.',
					'wub-shop'
				),
				options: HEADER_VARIANTS,
			},
			{
				key: 'front_variant',
				type: 'select',
				label: __( 'Front page header', 'wub-shop' ),
				options: [
					{
						value: 'inherit',
						label: __( 'Same as other pages', 'wub-shop' ),
					},
					...HEADER_VARIANTS,
				],
			},
			{
				key: 'login_modal',
				type: 'toggle',
				label: __( 'Sign in from a dialog in the header', 'wub-shop' ),
				help: __(
					'Guests get a sign-in dialog; without JavaScript the icon links to the account page.',
					'wub-shop'
				),
			},
		],
	},
	{
		name: 'footer',
		title: __( 'Footer', 'wub-shop' ),
		fields: [
			{
				key: 'variant',
				type: 'select',
				label: __( 'Footer layout', 'wub-shop' ),
				options: [
					{ value: 'default', label: __( 'Default', 'wub-shop' ) },
					{ value: 'minimal', label: __( 'Minimal', 'wub-shop' ) },
				],
			},
			{
				key: 'email',
				type: 'email',
				label: __( 'Contact email', 'wub-shop' ),
			},
			{
				key: 'phone',
				type: 'tel',
				label: __( 'Contact phone', 'wub-shop' ),
			},
			{
				key: 'address',
				type: 'text',
				label: __( 'Address', 'wub-shop' ),
			},
			{
				key: 'facebook',
				type: 'url',
				label: __( 'Facebook URL', 'wub-shop' ),
			},
			{
				key: 'instagram',
				type: 'url',
				label: __( 'Instagram URL', 'wub-shop' ),
			},
			{
				key: 'youtube',
				type: 'url',
				label: __( 'YouTube URL', 'wub-shop' ),
			},
			{
				key: 'tiktok',
				type: 'url',
				label: __( 'TikTok URL', 'wub-shop' ),
			},
			{
				key: 'x',
				type: 'url',
				label: __( 'X URL', 'wub-shop' ),
			},
		],
	},
	{
		name: 'shop',
		title: __( 'Shop', 'wub-shop' ),
		fields: [
			{
				key: 'view',
				type: 'select',
				label: __( 'Catalogue layout', 'wub-shop' ),
				options: [
					{ value: 'grid', label: __( 'Grid', 'wub-shop' ) },
					{ value: 'list', label: __( 'List', 'wub-shop' ) },
				],
			},
			{
				key: 'pagination',
				type: 'select',
				label: __( 'Catalogue pagination', 'wub-shop' ),
				help: __(
					'Scroll to load adds products automatically near the bottom of the list. Without JavaScript, visitors see numbered pages.',
					'wub-shop'
				),
				options: [
					{
						value: 'numbered',
						label: __( 'Numbered pages', 'wub-shop' ),
					},
					{
						value: 'load_more',
						label: __( 'Load more button', 'wub-shop' ),
					},
					{
						value: 'infinite',
						label: __( 'Scroll to load', 'wub-shop' ),
					},
				],
			},
			{
				key: 'card_glass',
				type: 'select',
				label: __( 'Thumbnail overlay glass', 'wub-shop' ),
				help: __(
					'Controls the translucency and blur of buttons and badges over product thumbnails.',
					'wub-shop'
				),
				options: [
					{ value: 'off', label: __( 'Off', 'wub-shop' ) },
					{ value: 'subtle', label: __( 'Subtle', 'wub-shop' ) },
					{ value: 'frosted', label: __( 'Frosted', 'wub-shop' ) },
				],
			},
		],
	},
	{
		name: 'product',
		title: __( 'Product page', 'wub-shop' ),
		fields: [
			{
				key: 'gallery_zoom',
				type: 'toggle',
				label: __( 'Enable gallery zoom', 'wub-shop' ),
			},
			{
				key: 'gallery_layout',
				type: 'select',
				label: __( 'Gallery thumbnails', 'wub-shop' ),
				options: [
					{
						value: 'thumbs-below',
						label: __( 'Below the main image', 'wub-shop' ),
					},
					{
						value: 'thumbs-side',
						label: __( 'Beside the main image', 'wub-shop' ),
					},
				],
			},
		],
	},
	{
		name: 'checkout',
		title: __( 'Cart & checkout', 'wub-shop' ),
		fields: [
			{
				key: 'cart_drawer',
				type: 'toggle',
				label: __(
					'Open the mini-cart drawer from the header',
					'wub-shop'
				),
			},
			{
				key: 'layout',
				type: 'select',
				label: __( 'Checkout layout', 'wub-shop' ),
				options: [
					{
						value: 'two-column',
						label: __( 'Two columns', 'wub-shop' ),
					},
					{
						value: 'one-column',
						label: __( 'One column', 'wub-shop' ),
					},
					{
						value: 'express-first',
						label: __( 'Express first', 'wub-shop' ),
					},
				],
			},
			{
				key: 'focused',
				type: 'toggle',
				label: __(
					'Use the minimal checkout header and footer',
					'wub-shop'
				),
			},
			{
				key: 'sticky_place_order',
				type: 'toggle',
				label: __(
					'Keep the Place order button at the bottom on mobile',
					'wub-shop'
				),
			},
			{
				key: 'editable_summary',
				type: 'toggle',
				label: __(
					'Let shoppers change quantities in the checkout summary',
					'wub-shop'
				),
			},
			{
				key: 'cross_sells',
				type: 'toggle',
				label: __( 'Show add-on products at checkout', 'wub-shop' ),
				help: __(
					'Uses the products or category below. When both are empty, shows the cross-sells set on the products in the cart.',
					'wub-shop'
				),
			},
			{
				key: 'cross_sell_products',
				type: 'text',
				label: __( 'Add-on product IDs', 'wub-shop' ),
				help: __(
					'Comma-separated, shown in this order. Example: 12, 48, 103',
					'wub-shop'
				),
			},
			{
				key: 'cross_sell_category',
				type: 'text',
				label: __( 'Add-on product category', 'wub-shop' ),
				help: __(
					'Category slug or ID. Its newest in-stock products fill the slider after the products above.',
					'wub-shop'
				),
			},
		],
	},
	{
		name: 'blog',
		title: __( 'Blog', 'wub-shop' ),
		fields: [
			{
				key: 'layout',
				type: 'select',
				label: __( 'Archive layout', 'wub-shop' ),
				options: [
					{ value: 'list', label: __( 'List', 'wub-shop' ) },
					{ value: 'grid', label: __( 'Grid', 'wub-shop' ) },
				],
			},
			{
				key: 'excerpt_length',
				type: 'number',
				label: __( 'Excerpt length (words)', 'wub-shop' ),
				min: 10,
				max: 200,
			},
			{
				key: 'show_excerpt',
				type: 'toggle',
				label: __( 'Show excerpts', 'wub-shop' ),
			},
			{
				key: 'show_date',
				type: 'toggle',
				label: __( 'Show date', 'wub-shop' ),
			},
			{
				key: 'show_author',
				type: 'toggle',
				label: __( 'Show author', 'wub-shop' ),
			},
			{
				key: 'show_categories',
				type: 'toggle',
				label: __( 'Show categories', 'wub-shop' ),
			},
		],
	},
	{
		name: 'integrations',
		title: __( 'Integrations', 'wub-shop' ),
		fields: [
			{
				key: 'whatsapp',
				type: 'tel',
				label: __( 'WhatsApp number', 'wub-shop' ),
				help: __(
					'Include the country code and 7–15 digits without spaces. Leave blank to hide the Chat Button block.',
					'wub-shop'
				),
			},
			{
				key: 'language_position',
				type: 'select',
				label: __( 'Language switcher position', 'wub-shop' ),
				help: __(
					'Works with Polylang, WPML and TranslatePress. Nothing shows when none is active.',
					'wub-shop'
				),
				options: POSITIONS,
			},
			{
				key: 'currency_position',
				type: 'select',
				label: __( 'Currency switcher position', 'wub-shop' ),
				help: __(
					'Works with WPML WooCommerce Multilingual, CURCY, Aelia and FOX. Nothing shows when none is active.',
					'wub-shop'
				),
				options: POSITIONS,
			},
		],
	},
	{
		name: 'performance',
		title: __( 'Performance', 'wub-shop' ),
		fields: [
			{
				key: 'speculation',
				type: 'select',
				label: __( 'Speculative prefetch', 'wub-shop' ),
				help: __(
					'Prefetches pages the visitor is likely to open. Cart, checkout and account pages are never prefetched.',
					'wub-shop'
				),
				options: [
					{
						value: 'moderate',
						label: __( 'Moderate', 'wub-shop' ),
					},
					{
						value: 'conservative',
						label: __( 'Conservative', 'wub-shop' ),
					},
					{ value: 'off', label: __( 'Off', 'wub-shop' ) },
				],
			},
			{
				key: 'view_transitions',
				type: 'toggle',
				label: __( 'Page transitions', 'wub-shop' ),
			},
			{
				key: 'remove_emoji',
				type: 'toggle',
				label: __( 'Remove emoji scripts', 'wub-shop' ),
			},
			{
				key: 'remove_oembed',
				type: 'toggle',
				label: __( 'Remove oEmbed discovery links', 'wub-shop' ),
			},
			{
				key: 'preload_font',
				type: 'toggle',
				label: __( 'Preload primary font', 'wub-shop' ),
			},
		],
	},
];

const TEXT_TYPES = [ 'tel', 'text', 'url', 'email' ];

function Field( { field, value, onChange } ) {
	if ( field.type === 'toggle' ) {
		return (
			<ToggleControl
				__nextHasNoMarginBottom
				label={ field.label }
				help={ field.help }
				checked={ !! value }
				onChange={ onChange }
			/>
		);
	}
	if ( field.type === 'select' ) {
		return (
			<SelectControl
				__nextHasNoMarginBottom
				label={ field.label }
				help={ field.help }
				value={ value }
				options={ field.options }
				onChange={ onChange }
			/>
		);
	}
	return (
		<TextControl
			type={ TEXT_TYPES.includes( field.type ) ? field.type : 'number' }
			label={ field.label }
			help={ field.help }
			value={ value }
			min={ field.min }
			max={ field.max }
			onChange={
				TEXT_TYPES.includes( field.type )
					? onChange
					: ( next ) => onChange( parseInt( next, 10 ) || 0 )
			}
		/>
	);
}

const TOOLS_TAB = 'tools';

const STATUS_LABELS = {
	theme: __( 'Theme version', 'wub-shop' ),
	wordpress: __( 'WordPress', 'wub-shop' ),
	woocommerce: __( 'WooCommerce', 'wub-shop' ),
	php: __( 'PHP', 'wub-shop' ),
	language: __( 'Language plugin', 'wub-shop' ),
	currency: __( 'Currency plugin', 'wub-shop' ),
	child_theme: __( 'Child theme', 'wub-shop' ),
	block_themes: __( 'Block theme', 'wub-shop' ),
};

function download( filename, data ) {
	const url = URL.createObjectURL(
		new Blob( [ JSON.stringify( data, null, 2 ) ], {
			type: 'application/json',
		} )
	);
	const link = document.createElement( 'a' );
	link.href = url;
	link.download = filename;
	link.click();
	URL.revokeObjectURL( url );
}

function Tools( { onImported, onReset } ) {
	const [ status, setStatus ] = useState( [] );
	const [ starters, setStarters ] = useState( [] );
	const [ message, setMessage ] = useState( null );
	const [ busy, setBusy ] = useState( false );
	const [ confirmReset, setConfirmReset ] = useState( false );

	useEffect( () => {
		apiFetch( { path: '/wub-shop/v1/tools/status' } )
			.then( setStatus )
			.catch( () => setStatus( [] ) );
		apiFetch( { path: '/wub-shop/v1/starters' } )
			.then( setStarters )
			.catch( () => setStarters( [] ) );
	}, [] );

	const run = ( request, done ) => {
		setBusy( true );
		setMessage( null );
		return request
			.then( done )
			.catch( ( error ) =>
				setMessage( {
					type: 'error',
					text: error?.message ?? __( 'Request failed.', 'wub-shop' ),
				} )
			)
			.finally( () => setBusy( false ) );
	};

	const exportOptions = () =>
		run( apiFetch( { path: '/wub-shop/v1/tools/export' } ), ( data ) =>
			download( 'wub-shop-options.json', data )
		);

	const importFile = ( event ) => {
		const file = event.target.files?.[ 0 ];
		event.target.value = '';
		if ( ! file ) {
			return;
		}
		file.text().then( ( text ) => {
			let data;
			try {
				data = JSON.parse( text );
			} catch {
				setMessage( {
					type: 'error',
					text: __( 'The file is not valid JSON.', 'wub-shop' ),
				} );
				return;
			}
			run(
				apiFetch( {
					path: '/wub-shop/v1/tools/import',
					method: 'POST',
					data,
				} ),
				( options ) => {
					onImported( options );
					setMessage( {
						type: 'success',
						text: __( 'Options imported.', 'wub-shop' ),
					} );
				}
			);
		} );
	};

	const reset = () => {
		setConfirmReset( false );
		run(
			apiFetch( {
				path: '/wub-shop/v1/tools/reset',
				method: 'POST',
			} ),
			( options ) => {
				onReset( options );
				setMessage( {
					type: 'success',
					text: __( 'Options reset.', 'wub-shop' ),
				} );
			}
		);
	};

	const importStarter = ( starter ) =>
		run(
			apiFetch( {
				path: `/wub-shop/v1/starters/${ starter.slug }/import`,
				method: 'POST',
			} ),
			( result ) =>
				setMessage( {
					type: 'success',
					text: sprintf(
						/* translators: 1: starter name, 2: pages created, 3: pages skipped. */
						__(
							'%1$s imported: %2$d draft pages created, %3$d already existed. Edit the placeholder text, then publish.',
							'wub-shop'
						),
						starter.title,
						result.created.length,
						result.skipped.length
					),
				} )
		);

	return (
		<div className="wub-options__group">
			{ message && (
				<Notice
					status={ message.type }
					onRemove={ () => setMessage( null ) }
				>
					{ message.text }
				</Notice>
			) }
			<h2>{ __( 'Export, import and reset', 'wub-shop' ) }</h2>
			<div className="wub-options__actions">
				<Button
					variant="secondary"
					disabled={ busy }
					onClick={ exportOptions }
				>
					{ __( 'Export options', 'wub-shop' ) }
				</Button>
				<FormFileUpload
					accept="application/json,.json"
					variant="secondary"
					onChange={ importFile }
				>
					{ __( 'Import options', 'wub-shop' ) }
				</FormFileUpload>
				<Button
					variant="secondary"
					isDestructive
					disabled={ busy }
					onClick={ () => setConfirmReset( true ) }
				>
					{ __( 'Reset all options', 'wub-shop' ) }
				</Button>
			</div>

			{ confirmReset && (
				<Modal
					title={ __( 'Reset all options', 'wub-shop' ) }
					onRequestClose={ () => setConfirmReset( false ) }
				>
					<p>
						{ __(
							'Reset every WUB Shop option to its default? This cannot be undone.',
							'wub-shop'
						) }
					</p>
					<div className="wub-options__actions">
						<Button
							variant="primary"
							isDestructive
							onClick={ reset }
						>
							{ __( 'Reset', 'wub-shop' ) }
						</Button>
						<Button
							variant="tertiary"
							onClick={ () => setConfirmReset( false ) }
						>
							{ __( 'Cancel', 'wub-shop' ) }
						</Button>
					</div>
				</Modal>
			) }

			<h2>{ __( 'Starter sites', 'wub-shop' ) }</h2>
			<p>
				{ __(
					'A starter creates draft pages from the pattern library, adds product categories and sets matching options. Nothing is published, and no products or reviews are invented.',
					'wub-shop'
				) }
			</p>
			<ul className="wub-options__list">
				{ starters.map( ( starter ) => (
					<li key={ starter.slug }>
						<strong>{ starter.title }</strong>
						<span>{ starter.description }</span>
						<Button
							variant="secondary"
							disabled={ busy }
							onClick={ () => importStarter( starter ) }
						>
							{ __( 'Import', 'wub-shop' ) }
						</Button>
					</li>
				) ) }
			</ul>

			<h2>{ __( 'System status', 'wub-shop' ) }</h2>
			<table className="widefat striped">
				<tbody>
					{ status.map( ( row ) => (
						<tr key={ row.key }>
							<th scope="row">
								{ STATUS_LABELS[ row.key ] ?? row.key }
							</th>
							<td>{ row.value }</td>
						</tr>
					) ) }
				</tbody>
			</table>
		</div>
	);
}

function App() {
	const defaults = window.wubShopOptions?.defaults ?? {};
	const [ values, setValues ] = useState( null );
	const [ status, setStatus ] = useState( null );
	const [ saving, setSaving ] = useState( false );

	useEffect( () => {
		apiFetch( { path: '/wp/v2/settings' } )
			.then( ( settings ) => setValues( settings[ OPTION ] ?? defaults ) )
			.catch( () => {
				setValues( defaults );
				setStatus( {
					type: 'error',
					text: __( 'Could not load settings.', 'wub-shop' ),
				} );
			} );
		// Run once on mount.
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [] );

	if ( ! values ) {
		return <Spinner />;
	}

	const setValue = ( group, key, next ) =>
		setValues( {
			...values,
			[ group ]: { ...values[ group ], [ key ]: next },
		} );

	const save = () => {
		setSaving( true );
		setStatus( null );
		apiFetch( {
			path: '/wp/v2/settings',
			method: 'POST',
			data: { [ OPTION ]: values },
		} )
			.then( ( settings ) => {
				setValues( settings[ OPTION ] );
				setStatus( {
					type: 'success',
					text: __( 'Settings saved.', 'wub-shop' ),
				} );
			} )
			.catch( () =>
				setStatus( {
					type: 'error',
					text: __( 'Could not save settings.', 'wub-shop' ),
				} )
			)
			.finally( () => setSaving( false ) );
	};

	const reset = ( group ) =>
		setValues( { ...values, [ group ]: defaults[ group ] } );

	return (
		<div className="wub-options">
			<h1>{ __( 'WUB Shop', 'wub-shop' ) }</h1>
			{ status && (
				<Notice
					status={ status.type }
					onRemove={ () => setStatus( null ) }
				>
					{ status.text }
				</Notice>
			) }
			<TabPanel
				tabs={ [
					...GROUPS.map( ( { name, title } ) => ( {
						name,
						title,
					} ) ),
					{ name: TOOLS_TAB, title: __( 'Tools', 'wub-shop' ) },
				] }
			>
				{ ( tab ) => {
					if ( tab.name === TOOLS_TAB ) {
						return (
							<Tools
								onImported={ setValues }
								onReset={ setValues }
							/>
						);
					}
					const group = GROUPS.find( ( g ) => g.name === tab.name );
					return (
						<div className="wub-options__group">
							{ group.fields.map( ( field ) => (
								<Field
									key={ field.key }
									field={ field }
									value={
										values[ group.name ]?.[ field.key ] ??
										defaults[ group.name ]?.[ field.key ]
									}
									onChange={ ( next ) =>
										setValue( group.name, field.key, next )
									}
								/>
							) ) }
							<Button
								variant="tertiary"
								onClick={ () => reset( group.name ) }
							>
								{ __(
									'Reset section to defaults',
									'wub-shop'
								) }
							</Button>
						</div>
					);
				} }
			</TabPanel>
			<Button variant="primary" isBusy={ saving } onClick={ save }>
				{ __( 'Save changes', 'wub-shop' ) }
			</Button>
		</div>
	);
}

const root = document.getElementById( 'wub-shop-options' );
if ( root ) {
	createRoot( root ).render( <App /> );
}
