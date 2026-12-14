/**
 * Editor helpers shared by the commerce blocks.
 */
import apiFetch from '@wordpress/api-fetch';
import { MediaUpload, MediaUploadCheck } from '@wordpress/block-editor';
import {
	Button,
	Disabled,
	FormTokenField,
	Placeholder,
	SelectControl,
	Spinner,
	TextControl,
} from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';
import { useDebounce } from '@wordpress/compose';

export const STORE = '/wc/store/v1/products';

/**
 * Store API list, fetched once per path.
 *
 * @param {string|null} path Store API path, or null to skip.
 * @return {Array|null} Items, or null while loading.
 */
export function useStoreList( path ) {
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
export function TermPicker( { label, help, terms, value, onChange } ) {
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
export function Preview( { block, attributes, empty } ) {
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

export const ORDERS = [
	{ label: __( 'Best selling', 'wub-shop' ), value: 'popularity' },
	{ label: __( 'Newest', 'wub-shop' ), value: 'date' },
	{ label: __( 'Top rated', 'wub-shop' ), value: 'rating' },
	{ label: __( 'Price: low to high', 'wub-shop' ), value: 'price' },
	{ label: __( 'Price: high to low', 'wub-shop' ), value: 'price-desc' },
	{ label: __( 'Store order', 'wub-shop' ), value: 'menu_order' },
];

/**
 * Pick products by searching their names; stores IDs in the chosen order.
 *
 * Tokens read "Name (#ID)" so two products with the same name stay apart.
 *
 * @param {Object}                  props
 * @param {string}                  props.label    Field label.
 * @param {string}                  props.help     Help text.
 * @param {number[]}                props.value    Selected IDs.
 * @param {(ids: number[]) => void} props.onChange Receives IDs.
 * @param {number}                  [props.max]    Most products allowed.
 */
/**
 * Plain text of a Store API name (which may contain HTML entities).
 *
 * @param {string} html Encoded name.
 * @return {string} Decoded text.
 */
function decodeEntities( html ) {
	const field = document.createElement( 'textarea' );
	field.innerHTML = html;
	return field.value;
}

export function ProductPicker( { label, help, value, onChange, max } ) {
	const [ search, setSearch ] = useState( '' );
	const onSearch = useDebounce( setSearch, 300 );
	const chosen = useStoreList(
		value.length
			? `${ STORE }?include=${ value.join( ',' ) }&per_page=${ value.length }`
			: null
	);
	const found = useStoreList(
		`${ STORE }?per_page=20&search=${ encodeURIComponent( search ) }`
	);

	const token = ( product ) =>
		`${ decodeEntities( product.name ) } (#${ product.id })`;
	const names = new Map(
		[ ...( chosen || [] ), ...( found || [] ) ].map( ( product ) => [
			product.id,
			token( product ),
		] )
	);

	return (
		<FormTokenField
			__next40pxDefaultSize
			__nextHasNoMarginBottom
			__experimentalExpandOnFocus
			__experimentalShowHowTo={ false }
			label={ label }
			help={ help }
			maxLength={ max }
			value={ value.map( ( id ) => names.get( id ) || `#${ id }` ) }
			suggestions={ ( found || [] ).map( token ) }
			onInputChange={ onSearch }
			onChange={ ( tokens ) =>
				onChange(
					tokens
						.map( ( item ) =>
							Number( /#(\d+)\)?$/.exec( String( item ) )?.[ 1 ] )
						)
						.filter( ( id ) => id > 0 )
				)
			}
		/>
	);
}

/**
 * Editable list of image items (banner slides, promo tiles).
 *
 * @param {Object}                              props
 * @param {Object[]}                            props.items     Items.
 * @param {(items: Object[]) => void}           props.onChange  Receives the new list.
 * @param {Array<{key: string, label: string}>} props.fields    Text fields per item.
 * @param {number}                              props.max       Most items allowed.
 * @param {string}                              props.addLabel  "Add" button text.
 * @param {string}                              props.itemLabel Item heading, %d = number.
 * @param {Array}                               [props.colors]  Background colour options.
 */
export function ImageItems( {
	items,
	onChange,
	fields,
	max,
	addLabel,
	itemLabel,
	colors,
} ) {
	const update = ( index, patch ) =>
		onChange(
			items.map( ( item, i ) =>
				i === index ? { ...item, ...patch } : item
			)
		);
	const move = ( index, to ) => {
		const next = [ ...items ];
		const [ item ] = next.splice( index, 1 );
		next.splice( to, 0, item );
		onChange( next );
	};
	return (
		<>
			{ items.map( ( item, index ) => (
				<fieldset key={ index } className="wub-image-item">
					<legend>{ sprintf( itemLabel, index + 1 ) }</legend>
					<MediaUploadCheck>
						<MediaUpload
							allowedTypes={ [ 'image' ] }
							value={ item.imageId }
							onSelect={ ( media ) =>
								update( index, { imageId: media.id } )
							}
							render={ ( { open } ) => (
								<Button variant="secondary" onClick={ open }>
									{ item.imageId
										? __( 'Change image', 'wub-shop' )
										: __( 'Choose image', 'wub-shop' ) }
								</Button>
							) }
						/>
					</MediaUploadCheck>
					{ !! item.imageId && (
						<Button
							variant="link"
							isDestructive
							onClick={ () => update( index, { imageId: 0 } ) }
						>
							{ __( 'Remove image', 'wub-shop' ) }
						</Button>
					) }
					{ fields.map( ( field ) => (
						<TextControl
							key={ field.key }
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ field.label }
							type={ 'url' === field.key ? 'url' : 'text' }
							value={ item[ field.key ] || '' }
							onChange={ ( value ) =>
								update( index, { [ field.key ]: value } )
							}
						/>
					) ) }
					{ colors && (
						<SelectControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __(
								'Background without image',
								'wub-shop'
							) }
							value={ item.color || 'base-2' }
							options={ colors }
							onChange={ ( color ) => update( index, { color } ) }
						/>
					) }
					<div className="wub-image-item__actions">
						<Button
							size="small"
							variant="tertiary"
							disabled={ 0 === index }
							onClick={ () => move( index, index - 1 ) }
						>
							{ __( 'Move up', 'wub-shop' ) }
						</Button>
						<Button
							size="small"
							variant="tertiary"
							disabled={ index === items.length - 1 }
							onClick={ () => move( index, index + 1 ) }
						>
							{ __( 'Move down', 'wub-shop' ) }
						</Button>
						<Button
							size="small"
							variant="tertiary"
							isDestructive
							onClick={ () =>
								onChange(
									items.filter( ( _, i ) => i !== index )
								)
							}
						>
							{ __( 'Remove', 'wub-shop' ) }
						</Button>
					</div>
				</fieldset>
			) ) }
			<Button
				variant="primary"
				disabled={ items.length >= max }
				onClick={ () => onChange( [ ...items, {} ] ) }
			>
				{ addLabel }
			</Button>
		</>
	);
}
