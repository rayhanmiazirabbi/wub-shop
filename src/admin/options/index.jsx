/**
 * WUB Shop options screen. Loaded only on Appearance → WUB Shop.
 *
 * Values are read and saved through core's /wp/v2/settings endpoint; PHP
 * (WubShop\Core\Options) validates and applies defaults on save.
 */
import apiFetch from '@wordpress/api-fetch';
import {
	Button,
	Notice,
	Spinner,
	TabPanel,
	ToggleControl,
	SelectControl,
	TextControl,
} from '@wordpress/components';
import { createRoot, useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import './style.css';

const OPTION = 'wub_shop_options';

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
					'Load more keeps numbered page links in the page for search engines and visitors without JavaScript.',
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
			type="number"
			label={ field.label }
			help={ field.help }
			value={ value }
			min={ field.min }
			max={ field.max }
			onChange={ ( next ) => onChange( parseInt( next, 10 ) || 0 ) }
		/>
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
				tabs={ GROUPS.map( ( { name, title } ) => ( {
					name,
					title,
				} ) ) }
			>
				{ ( tab ) => {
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
