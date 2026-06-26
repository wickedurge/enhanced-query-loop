import { registerBlockType } from '@wordpress/blocks';
import { useBlockProps } from '@wordpress/block-editor';
import { __ } from '@wordpress/i18n';
import { createElement } from '@wordpress/element';
import metadata from './block.json';

registerBlockType( metadata.name, {
	edit() {
		const blockProps = useBlockProps( { className: 'wp-block-button' } );
		return createElement(
			'div',
			blockProps,
			createElement(
				'a',
				{ className: 'wp-block-button__link', href: '#', onClick: ( e ) => e.preventDefault() },
				__( 'Add to Calendar', 'enhanced-query-loop' )
			)
		);
	},
} );
