/**
 * Buttons that insert a fill-in placeholder into the watermark text at the
 * caret. Downloader details are only filled in on downloads; on uploads and
 * gallery previews they are left out automatically.
 */
import { __, sprintf } from '@wordpress/i18n';

const TOKENS = [
	{ token: '{site}', label: __( 'Site name', 'rayetun-media-protection' ) },
	{ token: '{date}', label: __( 'Date', 'rayetun-media-protection' ) },
	{ token: '{user_email}', label: __( 'Downloader’s email', 'rayetun-media-protection' ) },
	{ token: '{order_id}', label: __( 'Order number', 'rayetun-media-protection' ) },
	{ token: '{user_id}', label: __( 'User ID', 'rayetun-media-protection' ) },
	{ token: '{user_ip}', label: __( 'IP address', 'rayetun-media-protection' ) },
];

export default function TokenInserter( { onInsert } ) {
	return (
		<div className="mg-tokens">
			<span className="mg-tokens__label">{ __( 'Add:', 'rayetun-media-protection' ) }</span>
			{ TOKENS.map( ( t ) => (
				<button
					key={ t.token }
					type="button"
					className="mg-token-chip"
					onClick={ () => onInsert( t.token ) }
					title={ t.token }
					aria-label={ sprintf( /* translators: %s: name of a fill-in value, e.g. Date */ __( 'Add %s to the text', 'rayetun-media-protection' ), t.label ) }
				>
					{ t.label }
				</button>
			) ) }
		</div>
	);
}
