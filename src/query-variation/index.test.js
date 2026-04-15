import { createElement } from '@wordpress/element';
import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { getBlockVariations } from '@wordpress/blocks';

// Trigger registration side effects
import './index';
import { EnhancedInspectorControls } from './index';

describe( 'block variation registration', () => {
	it( 'registers the enhanced-query-loop variation on core/query', () => {
		const variations = getBlockVariations( 'core/query' ) ?? [];
		const eql = variations.find( ( v ) => v.name === 'enhanced-query-loop' );
		expect( eql ).toBeDefined();
	} );

	it( 'sets the correct title', () => {
		const variations = getBlockVariations( 'core/query' ) ?? [];
		const eql = variations.find( ( v ) => v.name === 'enhanced-query-loop' );
		expect( eql?.title ).toBe( 'Enhanced Query Loop' );
	} );

	it( 'isActive returns true when namespace matches', () => {
		const variations = getBlockVariations( 'core/query' ) ?? [];
		const eql = variations.find( ( v ) => v.name === 'enhanced-query-loop' );
		expect( eql?.isActive( { namespace: 'enhanced-query-loop' }, {} ) ).toBe( true );
	} );

	it( 'isActive returns false for other namespaces', () => {
		const variations = getBlockVariations( 'core/query' ) ?? [];
		const eql = variations.find( ( v ) => v.name === 'enhanced-query-loop' );
		expect( eql?.isActive( { namespace: 'core/query' }, {} ) ).toBe( false );
	} );
} );

describe( 'EnhancedInspectorControls', () => {
	it( 'renders toggle unchecked when hideExpired is false', () => {
		render(
			createElement( EnhancedInspectorControls, {
				query: { hideExpired: false },
				setAttributes: jest.fn(),
			} )
		);
		expect(
			screen.getByRole( 'checkbox', { name: /hide expired posts/i } )
		).not.toBeChecked();
	} );

	it( 'renders toggle checked when hideExpired is true', () => {
		render(
			createElement( EnhancedInspectorControls, {
				query: { hideExpired: true },
				setAttributes: jest.fn(),
			} )
		);
		expect(
			screen.getByRole( 'checkbox', { name: /hide expired posts/i } )
		).toBeChecked();
	} );

	it( 'calls setAttributes with hideExpired:true when toggled on', async () => {
		const setAttributes = jest.fn();
		const user = userEvent.setup();
		render(
			createElement( EnhancedInspectorControls, {
				query: { postType: 'post', hideExpired: false },
				setAttributes,
			} )
		);
		await user.click(
			screen.getByRole( 'checkbox', { name: /hide expired posts/i } )
		);
		expect( setAttributes ).toHaveBeenCalledWith( {
			query: { postType: 'post', hideExpired: true },
		} );
	} );

	it( 'calls setAttributes with hideExpired:false when toggled off', async () => {
		const setAttributes = jest.fn();
		const user = userEvent.setup();
		render(
			createElement( EnhancedInspectorControls, {
				query: { postType: 'post', hideExpired: true },
				setAttributes,
			} )
		);
		await user.click(
			screen.getByRole( 'checkbox', { name: /hide expired posts/i } )
		);
		expect( setAttributes ).toHaveBeenCalledWith( {
			query: { postType: 'post', hideExpired: false },
		} );
	} );

	it( 'treats absent hideExpired as false', () => {
		render(
			createElement( EnhancedInspectorControls, {
				query: {},
				setAttributes: jest.fn(),
			} )
		);
		expect(
			screen.getByRole( 'checkbox', { name: /hide expired posts/i } )
		).not.toBeChecked();
	} );
} );
