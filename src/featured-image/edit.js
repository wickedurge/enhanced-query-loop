import { useBlockProps } from '@wordpress/block-editor';
import { useEntityProp } from '@wordpress/core-data';
import { useSelect } from '@wordpress/data';
import { __ } from '@wordpress/i18n';

export default function Edit( { context } ) {
	const { postId, postType = 'post' } = context;

	const [ featuredMediaId ] = useEntityProp( 'postType', postType, 'featured_media', postId );

	const featuredMediaUrl = useSelect(
		( select ) => {
			if ( ! featuredMediaId ) return null;
			const media = select( 'core' ).getMedia( featuredMediaId );
			return media?.source_url;
		},
		[ featuredMediaId ]
	);

	const blockProps = useBlockProps( { className: 'eql-featured-image' } );

	if ( ! featuredMediaUrl ) {
		return (
			<figure { ...blockProps }>
				<p>{ __( 'No featured image set.', 'enhanced-query-loop' ) }</p>
			</figure>
		);
	}

	return (
		<figure { ...blockProps }>
			<img
				className="eql-featured-image__fg"
				src={ featuredMediaUrl }
				alt=""
			/>
		</figure>
	);
}
