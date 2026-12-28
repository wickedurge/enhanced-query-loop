import { createElement } from '@wordpress/element';
import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { getBlockVariations } from '@wordpress/blocks';

// Trigger registration side effects
import './index';
import { EnhancedInspectorControls, getOrderByValue } from './index';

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

describe( 'getOrderByValue', () => {
	it( 'returns event_date when sortByEventDate is true', () => {
		expect( getOrderByValue( { sortByEventDate: true } ) ).toBe( 'event_date' );
	} );

	it( 'returns date/desc for default (no attrs)', () => {
		expect( getOrderByValue( {} ) ).toBe( 'date/desc' );
	} );

	it( 'returns date/desc when orderBy is date and order is desc', () => {
		expect( getOrderByValue( { orderBy: 'date', order: 'desc' } ) ).toBe( 'date/desc' );
	} );

	it( 'returns date/asc when orderBy is date and order is asc', () => {
		expect( getOrderByValue( { orderBy: 'date', order: 'asc' } ) ).toBe( 'date/asc' );
	} );

	it( 'returns title/asc when orderBy is title and order is asc', () => {
		expect( getOrderByValue( { orderBy: 'title', order: 'asc' } ) ).toBe( 'title/asc' );
	} );

	it( 'prefers event_date over orderBy/order when sortByEventDate is true', () => {
		expect( getOrderByValue( { sortByEventDate: true, orderBy: 'title', order: 'asc' } ) ).toBe( 'event_date' );
	} );
} );

describe( 'EnhancedInspectorControls', () => {
	it( 'renders the Order by select', () => {
		render(
			createElement( EnhancedInspectorControls, {
				query: {},
				setAttributes: jest.fn(),
			} )
		);
		expect( screen.getByRole( 'combobox', { name: /order by/i } ) ).toBeInTheDocument();
	} );

	it( 'selects Newest to oldest by default', () => {
		render(
			createElement( EnhancedInspectorControls, {
				query: { orderBy: 'date', order: 'desc' },
				setAttributes: jest.fn(),
			} )
		);
		expect( screen.getByRole( 'combobox', { name: /order by/i } ) ).toHaveValue( 'date/desc' );
	} );

	it( 'selects Event date when sortByEventDate is true', () => {
		render(
			createElement( EnhancedInspectorControls, {
				query: { sortByEventDate: true },
				setAttributes: jest.fn(),
			} )
		);
		expect( screen.getByRole( 'combobox', { name: /order by/i } ) ).toHaveValue( 'event_date' );
	} );

	it( 'calls setAttributes with sortByEventDate:true when Event date is chosen', async () => {
		const setAttributes = jest.fn();
		const user = userEvent.setup();
		render(
			createElement( EnhancedInspectorControls, {
				query: { orderBy: 'date', order: 'desc' },
				setAttributes,
			} )
		);
		await user.selectOptions(
			screen.getByRole( 'combobox', { name: /order by/i } ),
			'event_date'
		);
		expect( setAttributes ).toHaveBeenCalledWith( {
			query: expect.objectContaining( { sortByEventDate: true } ),
		} );
	} );

	it( 'calls setAttributes with sortByEventDate:false when a native option is chosen', async () => {
		const setAttributes = jest.fn();
		const user = userEvent.setup();
		render(
			createElement( EnhancedInspectorControls, {
				query: { sortByEventDate: true },
				setAttributes,
			} )
		);
		await user.selectOptions(
			screen.getByRole( 'combobox', { name: /order by/i } ),
			'title/asc'
		);
		expect( setAttributes ).toHaveBeenCalledWith( {
			query: expect.objectContaining( { sortByEventDate: false, orderBy: 'title', order: 'asc' } ),
		} );
	} );

	it( 'renders the Hide expired posts toggle', () => {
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

	it( 'calls setAttributes with hideExpired:true when toggle is turned on', async () => {
		const setAttributes = jest.fn();
		const user = userEvent.setup();
		render(
			createElement( EnhancedInspectorControls, {
				query: { hideExpired: false },
				setAttributes,
			} )
		);
		await user.click( screen.getByRole( 'checkbox', { name: /hide expired posts/i } ) );
		expect( setAttributes ).toHaveBeenCalledWith( {
			query: expect.objectContaining( { hideExpired: true } ),
		} );
	} );

	it( 'saves the message for an empty list alongside the rest of the query', async () => {
		const setAttributes = jest.fn();
		const user = userEvent.setup();
		render(
			createElement( EnhancedInspectorControls, {
				query: { hideExpired: true },
				setAttributes,
			} )
		);
		const field = screen.getByRole( 'textbox', { name: /no posts are found/i } );
		expect( field ).toHaveAttribute( 'placeholder', 'No posts found.' );
		await user.click( field );
		await user.paste( 'Next season coming soon' );
		expect( setAttributes ).toHaveBeenCalledWith( {
			query: { hideExpired: true, noResultsMessage: 'Next season coming soon' },
		} );
	} );
} );
