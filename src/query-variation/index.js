import { registerBlockVariation } from '@wordpress/blocks';
import { addFilter } from '@wordpress/hooks';
import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody, ToggleControl } from '@wordpress/components';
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
 * Inspector controls for the Enhanced Query Loop variation.
 * Exported for unit testing.
 *
 * @param {Object}   props
 * @param {Object}   props.query         The block's current query attribute.
 * @param {Function} props.setAttributes The block's setAttributes callback.
 */
export function EnhancedInspectorControls( { query, setAttributes } ) {
	return createElement(
		PanelBody,
		{ title: __( 'Enhanced Options', 'enhanced-query-loop' ) },
		createElement( ToggleControl, {
			label: __( 'Hide expired posts', 'enhanced-query-loop' ),
			help: __(
				'Exclude posts whose expiration date has passed.',
				'enhanced-query-loop'
			),
			checked: !! query?.hideExpired,
			onChange: ( value ) =>
				setAttributes( { query: { ...query, hideExpired: value } } ),
		} ),
		createElement( ToggleControl, {
			label: __( 'Sort by event date (soonest first)', 'enhanced-query-loop' ),
			help: __(
				'Order posts by their event date, soonest first. Posts without an event date are placed last.',
				'enhanced-query-loop'
			),
			checked: !! query?.sortByEventDate,
			onChange: ( value ) =>
				setAttributes( { query: { ...query, sortByEventDate: value } } ),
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
