/**
 * Watermarks screen: your watermark designs. One of them is the default,
 * used everywhere a watermark is stamped (new uploads, protected downloads,
 * gallery previews and, unless the Store tab picks another, store downloads).
 */
import { __, sprintf } from '@wordpress/i18n';
import { useState, useEffect } from '@wordpress/element';
import { Button, Spinner, Snackbar } from '@wordpress/components';
import PageHeader from '../components/PageHeader';
import ConfirmDialog from '../components/ConfirmDialog';
import PresetEditor from './PresetEditor';
import { mgFetch } from '../app/api';

// Show fill-in codes as the words people chose them by.
const TOKEN_WORDS = {
	'{site}': __( '[site name]', 'rayetun-media-protection' ),
	'{date}': __( '[date]', 'rayetun-media-protection' ),
	'{datetime}': __( '[date and time]', 'rayetun-media-protection' ),
	'{user_email}': __( '[downloader’s email]', 'rayetun-media-protection' ),
	'{order_id}': __( '[order number]', 'rayetun-media-protection' ),
	'{user_id}': __( '[user ID]', 'rayetun-media-protection' ),
	'{user_ip}': __( '[IP address]', 'rayetun-media-protection' ),
	'{download_id}': __( '[download code]', 'rayetun-media-protection' ),
};

function summary( rule ) {
	if ( rule.type === 'image' ) {
		return __( 'Logo image', 'rayetun-media-protection' );
	}
	let text = rule.text || __( '(no text)', 'rayetun-media-protection' );
	Object.entries( TOKEN_WORDS ).forEach( ( [ token, words ] ) => {
		text = text.split( token ).join( words );
	} );
	return text.length > 80 ? text.slice( 0, 80 ) + '…' : text;
}

function positionLabel( position ) {
	return ( position || '' ).replace( '-', ' ' );
}

export default function Watermarks() {
	const [ presets, setPresets ] = useState( null );
	const [ editing, setEditing ] = useState( null ); // preset object, or {} for new
	const [ deleting, setDeleting ] = useState( null );
	const [ saving, setSaving ] = useState( false );
	const [ notice, setNotice ] = useState( null );

	const load = () => mgFetch( '/watermark-presets' ).then( ( r ) => setPresets( r.presets ) );

	useEffect( () => {
		load();
	}, [] );

	const save = async ( payload ) => {
		setSaving( true );
		try {
			if ( editing && editing.id ) {
				await mgFetch( `/watermark-presets/${ editing.id }`, { method: 'PUT', data: { id: editing.id, ...payload } } );
			} else {
				await mgFetch( '/watermark-presets', { method: 'POST', data: payload } );
			}
			setEditing( null );
			await load();
			setNotice( __( 'Watermark saved.', 'rayetun-media-protection' ) );
		} catch ( e ) {
			setNotice( __( 'Could not save the watermark.', 'rayetun-media-protection' ) );
		} finally {
			setSaving( false );
		}
	};

	const makeDefault = async ( preset ) => {
		const res = await mgFetch( `/watermark-presets/${ preset.id }/default`, { method: 'POST' } );
		setPresets( res.presets );
		/* translators: %s: watermark name */
		setNotice( sprintf( __( '“%s” is now your default watermark.', 'rayetun-media-protection' ), preset.name ) );
	};

	const doDelete = async () => {
		setSaving( true );
		try {
			await mgFetch( `/watermark-presets/${ deleting.id }`, { method: 'DELETE', data: { id: deleting.id } } );
			setDeleting( null );
			await load();
			setNotice( __( 'Watermark deleted.', 'rayetun-media-protection' ) );
		} finally {
			setSaving( false );
		}
	};

	const duplicate = ( preset ) => {
		setEditing( {
			name: preset.name + __( ' (copy)', 'rayetun-media-protection' ),
			rule: preset.rule,
			isDefaultUpload: false,
		} );
	};

	return (
		<>
			<PageHeader
				title={ __( 'Watermarks', 'rayetun-media-protection' ) }
				subtitle={ __( 'Design how your watermark looks. Your default watermark is used on new uploads, protected downloads, gallery previews and store downloads.', 'rayetun-media-protection' ) }
				actions={
					presets && presets.length > 0 && (
						<Button variant="primary" onClick={ () => setEditing( {} ) }>
							{ __( 'New watermark', 'rayetun-media-protection' ) }
						</Button>
					)
				}
			/>

			{ ! presets && (
				<div className="mg-card mg-placeholder">
					<Spinner />
				</div>
			) }

			{ presets && presets.length === 0 && (
				<div className="mg-card mg-placeholder">
					<span className="mg-placeholder__badge">{ __( 'No watermark yet', 'rayetun-media-protection' ) }</span>
					<p>{ __( 'Design your watermark once: your name, your logo, or a stamp showing who downloaded the file. You can see a live preview as you go.', 'rayetun-media-protection' ) }</p>
					<Button variant="primary" onClick={ () => setEditing( {} ) }>
						{ __( 'Design my watermark', 'rayetun-media-protection' ) }
					</Button>
				</div>
			) }

			{ presets && presets.length > 0 && (
				<div className="mg-grid mg-grid--presets">
					{ presets.map( ( p ) => (
						<div key={ p.id } className="mg-card mg-preset-card">
							<div className="mg-preset-card__head">
								<h3 className="mg-preset-card__name">{ p.name }</h3>
								{ p.isDefault && (
									<span className="mg-badge">{ __( 'Default', 'rayetun-media-protection' ) }</span>
								) }
							</div>
							<p className="mg-preset-card__summary">{ summary( p.rule ) }</p>
							<div className="mg-preset-card__meta">
								<span>{ positionLabel( p.rule.position ) }</span>
								<span aria-hidden="true">·</span>
								<span>
									{
										/* translators: %d: opacity percentage */
										sprintf( __( '%d%% solid', 'rayetun-media-protection' ), p.rule.opacity )
									}
								</span>
							</div>
							<div className="mg-preset-card__actions">
								<Button
									onClick={ () => setEditing( p ) }
									aria-label={ sprintf( /* translators: %s: name of the item */ __( 'Edit %s', 'rayetun-media-protection' ), p.name ) }
								>
									{ __( 'Edit', 'rayetun-media-protection' ) }
								</Button>
								{ ! p.isDefault && (
									<Button
										onClick={ () => makeDefault( p ) }
										aria-label={ sprintf(
											/* translators: %s: watermark name */
											__( 'Make %s the default', 'rayetun-media-protection' ),
											p.name
										) }
									>
										{ __( 'Make default', 'rayetun-media-protection' ) }
									</Button>
								) }
								<Button
									onClick={ () => duplicate( p ) }
									aria-label={ sprintf( /* translators: %s: name of the item */ __( 'Duplicate %s', 'rayetun-media-protection' ), p.name ) }
								>
									{ __( 'Duplicate', 'rayetun-media-protection' ) }
								</Button>
								<Button
									isDestructive
									onClick={ () => setDeleting( p ) }
									aria-label={ sprintf( /* translators: %s: name of the item */ __( 'Delete %s', 'rayetun-media-protection' ), p.name ) }
								>
									{ __( 'Delete', 'rayetun-media-protection' ) }
								</Button>
							</div>
						</div>
					) ) }
				</div>
			) }

			{ editing && (
				<PresetEditor
					preset={ editing.id ? editing : ( editing.rule ? editing : null ) }
					onClose={ () => setEditing( null ) }
					onSave={ save }
					saving={ saving }
				/>
			) }

			{ deleting && (
				<ConfirmDialog
					title={ __( 'Delete this watermark?', 'rayetun-media-protection' ) }
					confirmLabel={ __( 'Delete watermark', 'rayetun-media-protection' ) }
					destructive
					busy={ saving }
					onCancel={ () => setDeleting( null ) }
					onConfirm={ doDelete }
				>
					<p>
						{ deleting.isDefault
							? __( 'This is your default watermark. If you delete it, your oldest remaining watermark becomes the default; with none left, nothing is stamped.', 'rayetun-media-protection' )
							: __( 'Anything set to use this watermark will use your default one instead.', 'rayetun-media-protection' ) }
					</p>
					<p>{ __( 'Files that were already watermarked are not changed.', 'rayetun-media-protection' ) }</p>
				</ConfirmDialog>
			) }

			{ notice && <Snackbar onRemove={ () => setNotice( null ) }>{ notice }</Snackbar> }
		</>
	);
}
