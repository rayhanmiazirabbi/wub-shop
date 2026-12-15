/**
 * Mega menu block: editor UI.
 *
 * The block lives inside core/navigation (PHP adds it to the Navigation
 * block's allowed blocks). Its panel content is a "Mega menu" template part,
 * chosen here and edited in the Site Editor like any other part.
 */
import {
	InspectorControls,
	RichText,
	useBlockProps,
} from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import {
	ExternalLink,
	PanelBody,
	SelectControl,
	TextControl,
} from '@wordpress/components';
import { useEntityRecords } from '@wordpress/core-data';
import { addFilter } from '@wordpress/hooks';
import { __ } from '@wordpress/i18n';

const NAME = 'wub-shop/mega-menu';
const AREA = 'wub-mega-menu';

/*
 * Server metadata already allows the block in Navigation; this keeps the
 * editor in step if the client registers core/navigation from its own copy.
 */
addFilter(
	'blocks.registerBlockType',
	'wub-shop/mega-menu/allow-in-navigation',
	( settings, name ) =>
		'core/navigation' === name &&
		Array.isArray( settings.allowedBlocks ) &&
		! settings.allowedBlocks.includes( NAME )
			? {
					...settings,
					allowedBlocks: [ ...settings.allowedBlocks, NAME ],
				}
			: settings
);

function Edit( { attributes, setAttributes } ) {
	const { label, url, menuSlug } = attributes;
	const blockProps = useBlockProps( {
		className: 'wp-block-navigation-item wub-mega-menu',
	} );
	const { records, isResolving } = useEntityRecords(
		'postType',
		'wp_template_part',
		{ per_page: -1 }
	);
	const parts = ( records ?? [] ).filter( ( part ) => AREA === part.area );
	const current = parts.find( ( part ) => part.slug === menuSlug );

	const options = [
		{ label: __( 'Select a template part', 'wub-shop' ), value: '' },
		...parts.map( ( part ) => ( {
			label: part.title?.rendered || part.slug,
			value: part.slug,
		} ) ),
	];

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Mega menu', 'wub-shop' ) }>
					<TextControl
						__next40pxDefaultSize
						label={ __( 'Link', 'wub-shop' ) }
						help={ __(
							'Optional. The label links here; a separate button opens the panel.',
							'wub-shop'
						) }
						type="url"
						value={ url }
						onChange={ ( value ) =>
							setAttributes( { url: value } )
						}
					/>
					<SelectControl
						__next40pxDefaultSize
						label={ __( 'Panel content', 'wub-shop' ) }
						help={
							isResolving
								? __( 'Loading template parts…', 'wub-shop' )
								: __(
										'Template parts in the "Mega menu" area. Without content the item shows as a plain link.',
										'wub-shop'
									)
						}
						value={ menuSlug }
						options={ options }
						onChange={ ( value ) =>
							setAttributes( { menuSlug: value } )
						}
					/>
					{ current && (
						<ExternalLink
							href={ `site-editor.php?p=${ encodeURIComponent(
								`/wp_template_part/${ current.id }`
							) }&canvas=edit` }
						>
							{ __( 'Edit panel content', 'wub-shop' ) }
						</ExternalLink>
					) }
				</PanelBody>
			</InspectorControls>
			<li { ...blockProps }>
				<span className="wp-block-navigation-item__content">
					<RichText
						identifier="label"
						tagName="span"
						className="wp-block-navigation-item__label"
						value={ label }
						onChange={ ( value ) =>
							setAttributes( { label: value } )
						}
						placeholder={ __( 'Add text…', 'wub-shop' ) }
						allowedFormats={ [] }
						withoutInteractiveFormatting
					/>
					<span aria-hidden="true"> ▾</span>
				</span>
			</li>
		</>
	);
}

registerBlockType( NAME, {
	edit: Edit,
	save: () => null,
} );
