/**
 * Protected Files → "Files" tab: the files kept in secure storage, who can
 * download each one, how often they were downloaded, and Share / Change who /
 * Delete actions. "Protect a file" picks one from the Media Library.
 */
import { __, sprintf } from '@wordpress/i18n';
import { useState, useEffect } from '@wordpress/element';
import { Button, Spinner, Snackbar } from '@wordpress/components';
import LinkDialog from './LinkDialog';
import PolicyPickerDialog from './PolicyPickerDialog';
import ConfirmDialog from '../components/ConfirmDialog';
import { mgFetch } from '../app/api';

function formatBytes( n ) {
	if ( ! n ) {
		return '0 B';
	}
	const u = [ 'B', 'KB', 'MB', 'GB' ];
	const i = Math.floor( Math.log( n ) / Math.log( 1024 ) );
	return ( n / Math.pow( 1024, i ) ).toFixed( i ? 1 : 0 ) + ' ' + u[ i ];
}
function formatDate( mysqlUtc ) {
	if ( ! mysqlUtc ) {
		return __( 'Never', 'rayetun-media-protection' );
	}
	const d = new Date( mysqlUtc.replace( ' ', 'T' ) + 'Z' );
	if ( isNaN( d ) ) {
		return mysqlUtc;
	}
	return d.toLocaleDateString( undefined, { year: 'numeric', month: 'short', day: 'numeric' } );
}
function shortMime( m ) {
	if ( ! m ) {
		return '-';
	}
	if ( m === 'application/pdf' ) {
		return 'PDF';
	}
	if ( m.startsWith( 'image/' ) ) {
		return m.replace( 'image/', '' ).toUpperCase();
	}
	return m.split( '/' ).pop().toUpperCase();
}

export default function ProtectedFiles( { onCount } ) {
	const [ data, setData ] = useState( null );
	const [ search, setSearch ] = useState( '' );
	const [ page, setPage ] = useState( 1 );
	const [ linkFile, setLinkFile ] = useState( null );
	const [ policyFile, setPolicyFile ] = useState( null ); // existing file: change who can download
	const [ protecting, setProtecting ] = useState( null ); // { attachmentId, name } awaiting a rule
	const [ deleting, setDeleting ] = useState( null );
	const [ busy, setBusy ] = useState( false );
	const [ notice, setNotice ] = useState( null );

	const load = ( p = page, s = search ) =>
		mgFetch( `/files?page=${ p }&per_page=20&search=${ encodeURIComponent( s ) }` ).then( ( res ) => {
			setData( res );
			if ( onCount && ! s ) {
				onCount( res.total );
			}
		} );

	useEffect( () => {
		load( 1, search );
		setPage( 1 );
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [ search ] );

	const chooseFile = () => {
		const frame = window.wp.media( {
			title: __( 'Choose a file to protect', 'rayetun-media-protection' ),
			button: { text: __( 'Protect this file', 'rayetun-media-protection' ) },
			multiple: false,
		} );
		frame.on( 'select', () => {
			const att = frame.state().get( 'selection' ).first().toJSON();
			setProtecting( { attachmentId: att.id, name: att.filename || att.title } );
		} );
		frame.open();
	};

	const doProtect = async ( policyId ) => {
		setBusy( true );
		try {
			await mgFetch( '/files/protect', { method: 'POST', data: { attachmentId: protecting.attachmentId, policyId } } );
			setProtecting( null );
			await load();
			setNotice( __( 'File protected. Use Share to get its download link.', 'rayetun-media-protection' ) );
		} catch ( e ) {
			setNotice( __( 'Could not protect that file.', 'rayetun-media-protection' ) );
		} finally {
			setBusy( false );
		}
	};

	const changePolicy = async ( policyId ) => {
		setBusy( true );
		try {
			await mgFetch( `/files/${ policyFile.id }`, { method: 'PATCH', data: { policyId, custom: {} } } );
			setPolicyFile( null );
			await load();
			setNotice( __( 'Saved.', 'rayetun-media-protection' ) );
		} finally {
			setBusy( false );
		}
	};

	const doDelete = async () => {
		setBusy( true );
		try {
			await mgFetch( `/files/${ deleting.id }`, { method: 'DELETE', data: { id: deleting.id } } );
			setDeleting( null );
			await load();
			setNotice( __( 'File deleted.', 'rayetun-media-protection' ) );
		} finally {
			setBusy( false );
		}
	};

	const totalPages = data ? Math.max( 1, Math.ceil( data.total / data.perPage ) ) : 1;

	return (
		<>
			<div className="mg-toolbar">
				<p className="mg-toolbar__lead">
					{ __( 'These files are kept out of public reach. People can only download them through a secure link, and only if your rule allows it.', 'rayetun-media-protection' ) }
				</p>
				<Button variant="primary" onClick={ chooseFile }>
					{ __( 'Protect a file', 'rayetun-media-protection' ) }
				</Button>
			</div>

			{ data && ( data.total > 0 || search ) && (
				<div style={ { maxWidth: 360, marginBottom: 16 } }>
					<input
						type="search"
						className="mg-search"
						value={ search }
						onChange={ ( e ) => setSearch( e.target.value ) }
						placeholder={ __( 'Search files…', 'rayetun-media-protection' ) }
						aria-label={ __( 'Search files', 'rayetun-media-protection' ) }
					/>
				</div>
			) }

			{ ! data && <div className="mg-card mg-placeholder"><Spinner /></div> }

			{ data && data.files.length === 0 && (
				<div className="mg-card mg-placeholder">
					<span className="mg-placeholder__badge">
						{ search ? __( 'No matches', 'rayetun-media-protection' ) : __( 'No protected files yet', 'rayetun-media-protection' ) }
					</span>
					{ ! search && (
						<>
							<p>{ __( 'Pick a PDF, ZIP or any other file from your Media Library. It moves into secure storage and you get a private download link to share.', 'rayetun-media-protection' ) }</p>
							<Button variant="primary" onClick={ chooseFile }>{ __( 'Protect a file', 'rayetun-media-protection' ) }</Button>
						</>
					) }
				</div>
			) }

			{ data && data.files.length > 0 && (
				<div className="mg-card mg-table-wrap">
					<table className="mg-table">
						<thead>
							<tr>
								<th>{ __( 'File', 'rayetun-media-protection' ) }</th>
								<th>{ __( 'Who can download', 'rayetun-media-protection' ) }</th>
								<th className="mg-num">{ __( 'Downloads', 'rayetun-media-protection' ) }</th>
								<th className="mg-num">{ __( 'Blocked', 'rayetun-media-protection' ) }</th>
								<th>{ __( 'Last download', 'rayetun-media-protection' ) }</th>
								<th><span className="screen-reader-text">{ __( 'Actions', 'rayetun-media-protection' ) }</span></th>
							</tr>
						</thead>
						<tbody>
							{ data.files.map( ( f ) => (
								<tr key={ f.id }>
									<td className="mg-table__name">
										{ f.name }
										<span className="mg-table__sub">{ `${ shortMime( f.mime ) } · ${ formatBytes( f.size ) }` }</span>
									</td>
									<td><span className="mg-badge mg-badge--muted">{ f.policyLabel }</span></td>
									<td className="mg-num">{ f.activity.served }</td>
									<td className="mg-num">{ f.activity.blocked > 0 ? <span className="mg-danger-text">{ f.activity.blocked }</span> : 0 }</td>
									<td>{ formatDate( f.activity.last ) }</td>
									<td className="mg-actions-cell">
										<div className="mg-row-actions">
											<Button
												onClick={ () => setLinkFile( f ) }
												aria-label={ sprintf( /* translators: %s: file name */ __( 'Share %s', 'rayetun-media-protection' ), f.name ) }
											>
												{ __( 'Share', 'rayetun-media-protection' ) }
											</Button>
											<Button
												onClick={ () => setPolicyFile( f ) }
												aria-label={ sprintf( /* translators: %s: file name */ __( 'Change who can download %s', 'rayetun-media-protection' ), f.name ) }
											>
												{ __( 'Change who', 'rayetun-media-protection' ) }
											</Button>
											<Button
												isDestructive
												onClick={ () => setDeleting( f ) }
												aria-label={ sprintf( /* translators: %s: name of the item */ __( 'Delete %s', 'rayetun-media-protection' ), f.name ) }
											>
												{ __( 'Delete', 'rayetun-media-protection' ) }
											</Button>
										</div>
									</td>
								</tr>
							) ) }
						</tbody>
					</table>

					{ totalPages > 1 && (
						<div className="mg-pager">
							<Button size="small" variant="secondary" disabled={ page <= 1 } onClick={ () => { const p = page - 1; setPage( p ); load( p ); } }>
								{ __( 'Previous', 'rayetun-media-protection' ) }
							</Button>
							<span>
								{
									/* translators: 1: current page number, 2: total number of pages */
									sprintf( __( 'Page %1$d of %2$d', 'rayetun-media-protection' ), page, totalPages )
								}
							</span>
							<Button size="small" variant="secondary" disabled={ page >= totalPages } onClick={ () => { const p = page + 1; setPage( p ); load( p ); } }>
								{ __( 'Next', 'rayetun-media-protection' ) }
							</Button>
						</div>
					) }
				</div>
			) }

			{ linkFile && <LinkDialog file={ linkFile } onClose={ () => setLinkFile( null ) } /> }

			{ policyFile && (
				<PolicyPickerDialog
					title={ __( 'Who can download this file?', 'rayetun-media-protection' ) }
					filename={ policyFile.name }
					policies={ data.policies }
					current={ policyFile.policyId }
					confirmLabel={ __( 'Save', 'rayetun-media-protection' ) }
					onConfirm={ changePolicy }
					onClose={ () => setPolicyFile( null ) }
					busy={ busy }
				/>
			) }

			{ protecting && (
				<PolicyPickerDialog
					title={ __( 'Protect this file', 'rayetun-media-protection' ) }
					filename={ protecting.name }
					policies={ data ? data.policies : [] }
					confirmLabel={ __( 'Protect file', 'rayetun-media-protection' ) }
					onConfirm={ doProtect }
					onClose={ () => setProtecting( null ) }
					busy={ busy }
				/>
			) }

			{ deleting && (
				<ConfirmDialog
					title={ __( 'Delete this file?', 'rayetun-media-protection' ) }
					confirmLabel={ __( 'Delete file', 'rayetun-media-protection' ) }
					destructive
					busy={ busy }
					onCancel={ () => setDeleting( null ) }
					onConfirm={ doDelete }
				>
					<p>
						{
							/* translators: %s: file name */
							sprintf( __( '“%s” will be removed from secure storage and its download links will stop working.', 'rayetun-media-protection' ), deleting.name )
						}
					</p>
					<p>{ __( 'This cannot be undone.', 'rayetun-media-protection' ) }</p>
				</ConfirmDialog>
			) }

			{ notice && <Snackbar onRemove={ () => setNotice( null ) }>{ notice }</Snackbar> }
		</>
	);
}
