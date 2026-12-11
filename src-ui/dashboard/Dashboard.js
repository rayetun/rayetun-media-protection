/**
 * Dashboard: first-run setup, headline numbers, the main switches (each with a
 * status line saying whether it is really working), common jobs and a system
 * check. Switches persist through the REST API.
 */
import { __, sprintf } from '@wordpress/i18n';
import { useState, useEffect } from '@wordpress/element';
import { Spinner, Snackbar, Button } from '@wordpress/components';
import { lock, download, shield, image } from '@wordpress/icons';
import PageHeader from '../components/PageHeader';
import StatCard from '../components/StatCard';
import FeatureToggleCard from '../components/FeatureToggleCard';
import QuickActions from '../components/QuickActions';
import SetupWizard from '../components/SetupWizard';
import ConfirmDialog from '../components/ConfirmDialog';
import { mgFetch } from '../app/api';
import { goTo } from '../app/routes';

function statusFor( key, on, data ) {
	const wm = data.watermark || {};
	const hasWatermark = wm.count > 0;
	const named = wm.defaultName
		? /* translators: %s: name of the watermark */ sprintf( __( 'Using your watermark “%s”.', 'rayetun-media-protection' ), wm.defaultName )
		: '';
	const designIt = { label: __( 'Design one', 'rayetun-media-protection' ), onClick: () => goTo( 'watermarks' ) };

	switch ( key ) {
		case 'autoWatermark':
			if ( ! on ) {
				return { tone: 'info', text: __( 'Off. New uploads are left exactly as they are.', 'rayetun-media-protection' ) };
			}
			return hasWatermark
				? { tone: 'ok', text: named }
				: { tone: 'warn', text: __( 'On, but you haven’t designed a watermark yet, so nothing is stamped.', 'rayetun-media-protection' ), action: designIt };

		case 'autoProtect':
			return on
				? { tone: 'ok', text: __( 'New files are stored securely. Share them from Protected Files or with the Protected Download block.', 'rayetun-media-protection' ) }
				: { tone: 'info', text: __( 'Off. New files stay public in your Media Library.', 'rayetun-media-protection' ) };

		case 'protectedWatermark':
			if ( ! on ) {
				return { tone: 'info', text: __( 'Off. Secure links hand over the file exactly as stored.', 'rayetun-media-protection' ) };
			}
			return hasWatermark
				? { tone: 'ok', text: named + ' ' + __( 'Works for images and PDFs.', 'rayetun-media-protection' ) }
				: { tone: 'warn', text: __( 'On, but you haven’t designed a watermark yet, so downloads are not stamped.', 'rayetun-media-protection' ), action: designIt };

		case 'ecommerce': {
			const stores = data.stores || [];
			if ( stores.length === 0 ) {
				return {
					tone: on ? 'warn' : 'info',
					text: __( 'Needs WooCommerce, Easy Digital Downloads or Download Monitor to be active.', 'rayetun-media-protection' ),
				};
			}
			if ( ! on ) {
				return {
					tone: 'info',
					text: sprintf(
						/* translators: %s: list of active store plugins */
						__( 'Off. Ready for %s.', 'rayetun-media-protection' ),
						stores.join( ', ' )
					),
				};
			}
			if ( ! hasWatermark ) {
				return { tone: 'warn', text: __( 'On, but you haven’t designed a watermark yet.', 'rayetun-media-protection' ), action: designIt };
			}
			return {
				tone: 'ok',
				/* translators: %s: list of active store plugins */
				text: sprintf( __( 'Stamping downloads sold through %s.', 'rayetun-media-protection' ), stores.join( ', ' ) ),
				action: { label: __( 'Store settings', 'rayetun-media-protection' ), onClick: () => goTo( 'settings', 'store' ) },
			};
		}

		case 'deterrents':
			return on
				? { tone: 'ok', text: __( 'On for your public pages.', 'rayetun-media-protection' ) }
				: { tone: 'info', text: __( 'Off.', 'rayetun-media-protection' ) };
	}
	return null;
}

const FEATURES = [
	{
		key: 'autoWatermark',
		title: __( 'Watermark new uploads', 'rayetun-media-protection' ),
		description: __( 'Every image and PDF you add to the Media Library gets your watermark. The original is kept, so you can restore it from the Media Library.', 'rayetun-media-protection' ),
	},
	{
		key: 'protectedWatermark',
		title: __( 'Watermark protected downloads', 'rayetun-media-protection' ),
		description: __( 'Each download from a secure link is stamped with your watermark, so every copy shows who downloaded it and when.', 'rayetun-media-protection' ),
	},
	{
		key: 'autoProtect',
		title: __( 'Keep new files private', 'rayetun-media-protection' ),
		description: __( 'New PDFs, ZIPs and other non-image files go into secure storage and can only be downloaded through a secure link.', 'rayetun-media-protection' ),
	},
	{
		key: 'ecommerce',
		title: __( 'Watermark store downloads', 'rayetun-media-protection' ),
		description: __( 'Stamp each buyer’s email and order number on the files they buy, so a shared copy can be traced.', 'rayetun-media-protection' ),
	},
	{
		key: 'deterrents',
		title: __( 'Discourage copying', 'rayetun-media-protection' ),
		description: __( 'Turns off right-click and dragging on your images. Determined people can still copy what is on screen, so treat this as a deterrent, not protection.', 'rayetun-media-protection' ),
	},
];

export default function Dashboard() {
	const [ data, setData ] = useState( null );
	const [ error, setError ] = useState( null );
	const [ busyKey, setBusyKey ] = useState( null );
	const [ notice, setNotice ] = useState( null );
	const [ confirmProtect, setConfirmProtect ] = useState( false );
	const [ showSetup, setShowSetup ] = useState( false );
	const [ rechecking, setRechecking ] = useState( false );

	// Only the first load decides whether to offer the setup; later refreshes
	// (after setup or a change) just update the numbers and switches.
	const refresh = () => mgFetch( '/dashboard' ).then( setData ).catch( () => {} );

	useEffect( () => {
		mgFetch( '/dashboard' )
			.then( ( res ) => {
				setData( res );
				setShowSetup( ! res.setup?.done );
			} )
			.catch( ( err ) => setError( err ) );
	}, [] );

	const setFeature = async ( key, enabled ) => {
		setBusyKey( key );
		const previous = data.features;
		setData( { ...data, features: { ...data.features, [ key ]: enabled } } );
		try {
			const res = await mgFetch( '/features', { method: 'POST', data: { key, enabled } } );
			setData( ( d ) => ( { ...d, features: res.features } ) );
			setNotice( enabled ? __( 'Switched on.', 'rayetun-media-protection' ) : __( 'Switched off.', 'rayetun-media-protection' ) );
		} catch ( err ) {
			setData( ( d ) => ( { ...d, features: previous } ) );
			setNotice( __( 'Could not save that change.', 'rayetun-media-protection' ) );
		} finally {
			setBusyKey( null );
		}
	};

	// The clipboard API only exists on HTTPS (and localhost); elsewhere the
	// rule can still be selected and copied by hand.
	const canCopy = typeof window !== 'undefined' && window.isSecureContext && !! window.navigator?.clipboard;

	const copyFix = async ( text ) => {
		try {
			await window.navigator.clipboard.writeText( text );
			setNotice( __( 'Copied.', 'rayetun-media-protection' ) );
		} catch ( err ) {
			setNotice( __( 'Could not copy. Select the line and copy it instead.', 'rayetun-media-protection' ) );
		}
	};

	const recheckFolder = async () => {
		setRechecking( true );
		try {
			const res = await mgFetch( '/dashboard/folder-check', { method: 'POST' } );
			setData( ( d ) => ( { ...d, health: res.health } ) );
			const row = res.health.find( ( r ) => r.id === 'folder' );
			setNotice( row?.status === 'ok' ? __( 'The private folder is locked.', 'rayetun-media-protection' ) : __( 'The private folder is still not locked.', 'rayetun-media-protection' ) );
		} catch ( err ) {
			setNotice( __( 'Could not run the check.', 'rayetun-media-protection' ) );
		} finally {
			setRechecking( false );
		}
	};

	const onToggle = ( key, enabled ) => {
		if ( key === 'autoProtect' && enabled ) {
			setConfirmProtect( true );
			return;
		}
		setFeature( key, enabled );
	};

	const markSetupDone = async () => {
		setShowSetup( false );
		try {
			await mgFetch( '/onboarding/dismiss', { method: 'POST' } );
		} catch ( err ) {
			/* non-critical */
		}
	};

	const finishSetup = async () => {
		await markSetupDone();
		refresh();
	};

	return (
		<>
			<PageHeader
				title={ __( 'Dashboard', 'rayetun-media-protection' ) }
				subtitle={ __( 'Watermark your media, keep files private, and see what is being downloaded.', 'rayetun-media-protection' ) }
				actions={
					data && ! showSetup && (
						<Button variant="secondary" onClick={ () => setShowSetup( true ) }>
							{ __( 'Guided setup', 'rayetun-media-protection' ) }
						</Button>
					)
				}
			/>

			{ ! data && ! error && (
				<div className="mg-card mg-placeholder"><Spinner /></div>
			) }

			{ error && (
				<div className="mg-notice mg-notice--warn" role="alert">
					<p>{ __( 'The dashboard could not load. Please reload the page.', 'rayetun-media-protection' ) }</p>
				</div>
			) }

			{ data && (
				<>
					{ showSetup && (
						<SetupWizard
							integrations={ data.integrations || [] }
							onApplied={ refresh }
							onComplete={ finishSetup }
							onSkip={ markSetupDone }
						/>
					) }

					<div className="mg-grid mg-grid--stats">
						<StatCard
							icon={ lock }
							value={ data.stats.protectedFiles }
							label={ __( 'Protected files', 'rayetun-media-protection' ) }
							sub={ __( 'Only reachable by secure link', 'rayetun-media-protection' ) }
						/>
						<StatCard
							icon={ download }
							value={ data.stats.served7d }
							label={ __( 'Downloads', 'rayetun-media-protection' ) }
							sub={ __( 'In the last 7 days', 'rayetun-media-protection' ) }
						/>
						<StatCard
							icon={ shield }
							value={ data.stats.blocked7d }
							label={ __( 'Blocked attempts', 'rayetun-media-protection' ) }
							sub={ __( 'In the last 7 days', 'rayetun-media-protection' ) }
							tone={ data.stats.blocked7d > 0 ? 'danger' : 'default' }
						/>
						<StatCard
							icon={ image }
							value={ data.stats.presets }
							label={ __( 'Watermarks', 'rayetun-media-protection' ) }
							sub={
								data.watermark?.defaultName
									? /* translators: %s: name of the default watermark */ sprintf( __( 'Default: %s', 'rayetun-media-protection' ), data.watermark.defaultName )
									: __( 'None designed yet', 'rayetun-media-protection' )
							}
						/>
					</div>

					<h2 className="mg-section-title">{ __( 'What’s switched on', 'rayetun-media-protection' ) }</h2>
					<p className="mg-section-sub">{ __( 'Each switch tells you whether it is working right now.', 'rayetun-media-protection' ) }</p>
					<div className="mg-grid mg-grid--features">
						{ FEATURES.map( ( f ) => {
							const on = !! data.features[ f.key ];
							return (
								<FeatureToggleCard
									key={ f.key }
									title={ f.title }
									description={ f.description }
									checked={ on }
									busy={ busyKey === f.key }
									onChange={ ( val ) => onToggle( f.key, val ) }
									status={ statusFor( f.key, on, data ) }
								/>
							);
						} ) }
					</div>

					<QuickActions />

					<h2 className="mg-section-title">{ __( 'System check', 'rayetun-media-protection' ) }</h2>
					<div className="mg-card">
						<ul className="mg-health">
							{ data.health.map( ( row ) => (
								<li key={ row.id } className={ `mg-health__row${ row.status === 'ok' ? '' : ' is-warn' }` }>
									<span className="mg-health__label">
										<span className="mg-health__dot" aria-hidden="true" />
										{ row.label }
									</span>
									<span className="mg-health__detail">
										{ row.detail }
										<span className="screen-reader-text">
											{ row.status === 'ok' ? __( '(working)', 'rayetun-media-protection' ) : __( '(needs attention)', 'rayetun-media-protection' ) }
										</span>
									</span>
									{ row.fix && (
										<div className="mg-health__fix">
											<code className="mg-health__code">{ row.fix }</code>
											<div className="mg-health__actions">
												{ canCopy && (
													<Button variant="secondary" size="compact" onClick={ () => copyFix( row.fix ) }>
														{ __( 'Copy', 'rayetun-media-protection' ) }
													</Button>
												) }
												{ row.recheck && (
													<Button variant="secondary" size="compact" isBusy={ rechecking } disabled={ rechecking } onClick={ recheckFolder }>
														{ __( 'Check again', 'rayetun-media-protection' ) }
													</Button>
												) }
											</div>
										</div>
									) }
								</li>
							) ) }
						</ul>
					</div>

					{ confirmProtect && (
						<ConfirmDialog
							title={ __( 'Keep new files private?', 'rayetun-media-protection' ) }
							confirmLabel={ __( 'Yes, keep new files private', 'rayetun-media-protection' ) }
							busy={ busyKey === 'autoProtect' }
							onCancel={ () => setConfirmProtect( false ) }
							onConfirm={ async () => {
								await setFeature( 'autoProtect', true );
								setConfirmProtect( false );
							} }
						>
							<p>{ __( 'From now on, PDFs, ZIPs and other non-image files you upload are moved into secure storage.', 'rayetun-media-protection' ) }</p>
							<p>{ __( 'Their normal Media Library link will not work, so share them with a secure link instead: use Share on the Protected Files screen, or add a Protected Download block to a page.', 'rayetun-media-protection' ) }</p>
							<p>{ __( 'Files already in your library are not changed, and images are never moved.', 'rayetun-media-protection' ) }</p>
						</ConfirmDialog>
					) }

					{ notice && <Snackbar onRemove={ () => setNotice( null ) }>{ notice }</Snackbar> }
				</>
			) }
		</>
	);
}
