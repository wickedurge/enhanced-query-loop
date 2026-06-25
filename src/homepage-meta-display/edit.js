import { useBlockProps } from '@wordpress/block-editor';
import { useEntityProp } from '@wordpress/core-data';
import { __ } from '@wordpress/i18n';
import { RawHTML } from '@wordpress/element';

export default function Edit( { context } ) {
	const { postId, postType = 'post' } = context;
	const [ meta ] = useEntityProp( 'postType', postType, 'meta', postId );

	const excerpt = meta?._eql_homepage_excerpt;
	const buttonText = meta?._eql_homepage_button_text;
	const buttonUrl = meta?._eql_homepage_button_url;

	const blockProps = useBlockProps();

	if ( ! excerpt && ! buttonText ) {
		return null;
	}

	return (
		<div { ...blockProps }>
			{ excerpt && (
				<div className="eql-homepage-excerpt">
					<RawHTML>{ excerpt }</RawHTML>
				</div>
			) }
			{ buttonUrl && buttonText && (
				<div className="wp-block-button eql-homepage-button">
					<span className="wp-block-button__link">{ buttonText }</span>
				</div>
			) }
		</div>
	);
}
