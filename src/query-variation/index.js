import { registerBlockVariation } from '@wordpress/blocks';
import { addFilter } from '@wordpress/hooks';
import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody, SelectControl, TextareaControl, ToggleControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { createElement, Fragment } from '@wordpress/element';

const icon = createElement(
	'svg',
	{ viewBox: '0 0 24 24', xmlns: 'http://www.w3.org/2000/svg', fill: 'none' },
	createElement( 'rect', { x: '3', y: '4', width: '12', height: '2', rx: '1', fill: 'currentColor' } ),
	createElement( 'rect', { x: '3', y: '9', width: '12', height: '2', rx: '1', fill: 'currentColor' } ),
	createElement( 'rect', { x: '3', y: '14', width: '8', height: '2', rx: '1', fill: 'currentColor' } ),
	createElement( 'circle', { cx: '18', cy: '18', r: '5', fill: 'currentColor' } ),
	createElement( 'path', {
		d: 'M18 15v6M15 18h6',
		stroke: 'white',
		strokeWidth: '1.5',
		strokeLinecap: 'round',
	} )
);

registerBlockVariation( 'core/query', {
	name: 'enhanced-query-loop',
	title: __( 'Enhanced Query Loop', 'enhanced-query-loop' ),
	description: __(
		'A query loop with additional filtering options including post expiration.',
		'enhanced-query-loop'
	),
	icon,
	scope: [ 'inserter', 'transform' ],
	attributes: {
		namespace: 'enhanced-query-loop',
	},
	isActive: ( blockAttributes ) =>
		blockAttributes.namespace === 'enhanced-query-loop',
} );

/**
 * Derives the combined order-by value from the query attributes.
 * Returns 'event_date' when sortByEventDate is active; otherwise combines
 * orderBy + order into a single string used by the SelectControl.
 *
 * @param {Object} query The block's current query attribute.
 * @return {string}
 */
export function getOrderByValue( query ) {
	if ( query?.sortByEventDate ) {
		return 'event_date';
	}
	const orderBy = query?.orderBy ?? 'date';
	const order   = ( query?.order ?? 'desc' ).toLowerCase();
	return `${ orderBy }/${ order }`;
}

/**
 * Inspector controls for the Enhanced Query Loop variation.
 * Exported for unit testing.
 *
 * @param {Object}   props
 * @param {Object}   props.query         The block's current query attribute.
 * @param {Function} props.setAttributes The block's setAttributes callback.
 */
export function EnhancedInspectorControls( { query, setAttributes } ) {
	const orderByOptions = [
		{ label: __( 'Newest to oldest', 'enhanced-query-loop' ), value: 'date/desc' },
		{ label: __( 'Oldest to newest', 'enhanced-query-loop' ), value: 'date/asc' },
		{ label: __( 'A → Z', 'enhanced-query-loop' ), value: 'title/asc' },
		{ label: __( 'Z → A', 'enhanced-query-loop' ), value: 'title/desc' },
		{ label: __( 'Event date (soonest first)', 'enhanced-query-loop' ), value: 'event_date' },
	];

	function handleOrderByChange( value ) {
		if ( value === 'event_date' ) {
			setAttributes( { query: { ...query, sortByEventDate: true, orderBy: 'date', order: 'desc' } } );
			return;
		}
		const [ orderBy, order ] = value.split( '/' );
		setAttributes( { query: { ...query, sortByEventDate: false, orderBy, order } } );
	}

	return createElement(
		PanelBody,
		{ title: __( 'Enhanced Options', 'enhanced-query-loop' ) },
		createElement( SelectControl, {
			__next40pxDefaultSize: true,
			label: __( 'Order by', 'enhanced-query-loop' ),
			value: getOrderByValue( query ),
			options: orderByOptions,
			onChange: handleOrderByChange,
		} ),
		createElement( ToggleControl, {
			label: __( 'Hide expired posts', 'enhanced-query-loop' ),
			help: __(
				'Exclude posts whose expiration date, or event date if no expiration is set, has passed.',
				'enhanced-query-loop'
			),
			checked: !! query?.hideExpired,
			onChange: ( value ) =>
				setAttributes( { query: { ...query, hideExpired: value } } ),
		} ),
		createElement( TextareaControl, {
			label: __( 'Message when no posts are found', 'enhanced-query-loop' ),
			help: __(
				'Shown in place of the list when it is empty. You can add a link with <a href="https://…">text</a>.',
				'enhanced-query-loop'
			),
			placeholder: __( 'No posts found.', 'enhanced-query-loop' ),
			value: query?.noResultsMessage ?? '',
			onChange: ( value ) =>
				setAttributes( { query: { ...query, noResultsMessage: value } } ),
		} )
	);
}

addFilter(
	'editor.BlockEdit',
	'enhanced-query-loop/inspector-controls',
	( BlockEdit ) =>
		( props ) => {
			if (
				props.name !== 'core/query' ||
				props.attributes.namespace !== 'enhanced-query-loop'
			) {
				return createElement( BlockEdit, props );
			}

			return createElement(
				Fragment,
				null,
				createElement( BlockEdit, props ),
				createElement(
					InspectorControls,
					null,
					createElement( EnhancedInspectorControls, {
						query: props.attributes.query ?? {},
						setAttributes: props.setAttributes,
					} )
				)
			);
		}
);
