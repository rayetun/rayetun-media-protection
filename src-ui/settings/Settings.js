/**
 * Settings screen, in tabs: General, Store, New uploads, Team access,
 * Security, Tools and About. Each tab has its own address (#/settings/<tab>)
 * so other screens can link straight to it.
 */
import { __, sprintf } from '@wordpress/i18n';
import { useState, useEffect, useRef } from '@wordpress/element';
import {
	TabPanel,
	Spinner,
	SelectControl,
	__experimentalNumberControl as NumberControl,
	CheckboxControl,
	ToggleControl,
	Button,
	Notice,
	Snackbar,
} from '@wordpress/components';
import PageHeader from '../components/PageHeader';
import ConfirmDialog from '../components/ConfirmDialog';
import StoreSettings from '../integrations/Integrations';
import { mgFetch } from '../app/api';
import { applyTheme } from '../app/theme';

export default function Settings( { sub } ) {
	const [ data, setData ] = useState( null );
	const [ notice, setNotice ] = useState( null );
	const [ saving, setSaving ] = useState( false );
	const importRef = useRef( null );

	const load = () => mgFetch( '/settings' ).then( setData );
	useEffect( () => {
		load();
	}, [] );

	const post = async ( body, msg ) => {
		setSaving( true );
		try {
			const res = await mgFetch( '/settings', { method: 'POST', data: body } );
			setData( res );
			setNotice( msg || __( 'Saved.', 'rayetun-media-protection' ) );
		} catch ( e ) {
			setNotice( __( 'Could not save.', 'rayetun-media-protection' ) );
		} finally {
			setSaving( false );
		}
	};

	if ( ! data ) {
		return (
			<>
				<PageHeader title={ __( 'Settings', 'rayetun-media-protection' ) } />
				<div className="mg-card mg-placeholder"><Spinner /></div>
			</>
		);
	}

	const TABS = [
		{ name: 'general', title: __( 'General', 'rayetun-media-protection' ) },
		{ name: 'store', title: __( 'Store', 'rayetun-media-protection' ) },
		{ name: 'uploads', title: __( 'New uploads', 'rayetun-media-protection' ) },
		{ name: 'access', title: __( 'Team access', 'rayetun-media-protection' ) },
		{ name: 'security', title: __( 'Security', 'rayetun-media-protection' ) },
		{ name: 'tools', title: __( 'Tools', 'rayetun-media-protection' ) },
		{ name: 'about', title: __( 'About', 'rayetun-media-protection' ) },
	];

	return (
		<>
			<PageHeader
				title={ __( 'Settings', 'rayetun-media-protection' ) }
				subtitle={ __( 'Appearance, store downloads, new uploads, who on your team can use this plugin, and backups.', 'rayetun-media-protection' ) }
			/>
			<div className="mg-card">
				<TabPanel
					className="mg-tabs"
					tabs={ TABS }
					initialTabName={ TABS.some( ( t ) => t.name === sub ) ? sub : 'general' }
					onSelect={ ( name ) => {
						if ( name !== ( sub || 'general' ) ) {
							window.history.replaceState( null, '', `#/settings/${ name }` );
						}
					} }
				>
					{ ( tab ) => {
						if ( tab.name === 'general' ) {
							return <GeneralTab data={ data } post={ post } saving={ saving } />;
						}
						if ( tab.name === 'store' ) {
							return <StoreSettings setNotice={ setNotice } />;
						}
						if ( tab.name === 'uploads' ) {
							return <UploadsTab data={ data } post={ post } saving={ saving } />;
						}
						if ( tab.name === 'access' ) {
							return <AccessTab data={ data } post={ post } saving={ saving } />;
						}
						if ( tab.name === 'security' ) {
							return <SecurityTab setNotice={ setNotice } />;
						}
						if ( tab.name === 'tools' ) {
							return <ToolsTab importRef={ importRef } reload={ load } setNotice={ setNotice } />;
						}
						return <AboutTab />;
					} }
				</TabPanel>
			</div>

			{ notice && <Snackbar onRemove={ () => setNotice( null ) }>{ notice }</Snackbar> }
		</>
	);
}

function GeneralTab( { data, post, saving } ) {
	const [ theme, setTheme ] = useState( data.general.theme );
	const [ days, setDays ] = useState( data.general.logRetentionDays );

	return (
		<div className="mg-form mg-tab-body">
			<SelectControl
				__nextHasNoMarginBottom
				label={ __( 'Appearance', 'rayetun-media-protection' ) }
				help={ __( 'Only changes how these plugin screens look for you. Your website is not affected.', 'rayetun-media-protection' ) }
				value={ theme }
				options={ [
					{ label: __( 'Light', 'rayetun-media-protection' ), value: 'light' },
					{ label: __( 'Dark', 'rayetun-media-protection' ), value: 'dark' },
					{ label: __( 'Match my device', 'rayetun-media-protection' ), value: 'auto' },
				] }
				onChange={ ( v ) => {
					setTheme( v );
					applyTheme( v );
				} }
			/>
			<NumberControl
				__next40pxDefaultSize
				label={ __( 'Keep the download history for (days)', 'rayetun-media-protection' ) }
				help={ __( 'Older entries are deleted automatically. Analytics only show what is kept.', 'rayetun-media-protection' ) }
				min={ 1 }
				max={ 3650 }
				value={ days }
				onChange={ ( v ) => setDays( parseInt( v, 10 ) || 90 ) }
			/>
			<div>
				<Button variant="primary" isBusy={ saving } onClick={ () => post( { group: 'general', theme, logRetentionDays: days } ) }>
					{ __( 'Save', 'rayetun-media-protection' ) }
				</Button>
			</div>
		</div>
	);
}

function UploadsTab( { data, post, saving } ) {
	const [ policyId, setPolicyId ] = useState( String( data.uploads.autoProtectPolicyId ) );
	const cd = data.cleanDownloads || { enabled: false, policyId: 0 };
	const [ cleanEnabled, setCleanEnabled ] = useState( !! cd.enabled );
	const [ cleanPolicy, setCleanPolicy ] = useState( String( cd.policyId || 0 ) );

	const protectOptions = [
		{ label: __( 'Anyone with the secure link', 'rayetun-media-protection' ), value: '0' },
		...data.policies.map( ( p ) => ( { label: p.name, value: String( p.id ) } ) ),
	];
	const cleanOptions = [
		{ label: __( 'Logged-in users', 'rayetun-media-protection' ), value: '0' },
		...data.policies.map( ( p ) => ( { label: p.name, value: String( p.id ) } ) ),
	];

	return (
		<div className="mg-form mg-tab-body">
			<SelectControl
				__nextHasNoMarginBottom
				label={ __( 'Who can download new private files', 'rayetun-media-protection' ) }
				help={ __( 'When “Keep new files private” is switched on (Dashboard), each new PDF, ZIP or other file gets this rule.', 'rayetun-media-protection' ) }
				value={ policyId }
				options={ protectOptions }
				onChange={ setPolicyId }
			/>
			<div>
				<Button variant="primary" isBusy={ saving } onClick={ () => post( { group: 'uploads', autoProtectPolicyId: parseInt( policyId, 10 ) } ) }>
					{ __( 'Save', 'rayetun-media-protection' ) }
				</Button>
			</div>

			<hr className="mg-divider" />

			<span className="mg-field__label">{ __( 'Original (unwatermarked) downloads', 'rayetun-media-protection' ) }</span>
			<p className="mg-field__hint">
				{ __( 'Everyone sees the watermarked image, but people you approve can download the original without a watermark. This works for images watermarked on upload from now on.', 'rayetun-media-protection' ) }
			</p>
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __( 'Keep originals so approved people can download them', 'rayetun-media-protection' ) }
				checked={ cleanEnabled }
				onChange={ setCleanEnabled }
			/>
			{ cleanEnabled && (
				<SelectControl
					__nextHasNoMarginBottom
					label={ __( 'Who can download the original', 'rayetun-media-protection' ) }
					value={ cleanPolicy }
					options={ cleanOptions }
					onChange={ setCleanPolicy }
				/>
			) }
			<p className="mg-field__hint">
				{ __( 'To show a download button for an image, paste this shortcode into a post or page and replace 123 with the image’s ID:', 'rayetun-media-protection' ) }
				{ ' ' }
				<code>[markguard_clean_download id=&quot;123&quot;]</code>
			</p>
			<p className="mg-field__hint">
				{ __( 'To find an image’s ID, open it in Media → Library: the number after “item=” in the address bar is its ID.', 'rayetun-media-protection' ) }
			</p>
			<div>
				<Button variant="primary" isBusy={ saving } onClick={ () => post( { group: 'cleanDownloads', enabled: cleanEnabled, policyId: parseInt( cleanPolicy, 10 ) } ) }>
					{ __( 'Save', 'rayetun-media-protection' ) }
				</Button>
			</div>
		</div>
	);
}

function AccessTab( { data, post, saving } ) {
	const [ manage, setManage ] = useState( data.capabilities.manage );
	const [ analytics, setAnalytics ] = useState( data.capabilities.analytics );

	const toggle = ( list, setList, slug, on ) => {
		const set = new Set( list );
		on ? set.add( slug ) : set.delete( slug );
		setList( [ ...set ] );
	};

	return (
		<div className="mg-form mg-tab-body">
			<p className="mg-field__hint">{ __( 'Choose who on your team can use these screens. Administrators always can.', 'rayetun-media-protection' ) }</p>
			<div className="mg-caps-grid">
				<div>
					<span className="mg-field__label">{ __( 'Can change watermarks, files and settings', 'rayetun-media-protection' ) }</span>
					{ Object.entries( data.roles ).map( ( [ slug, label ] ) => (
						<CheckboxControl
							__nextHasNoMarginBottom
							key={ slug }
							label={ label }
							disabled={ slug === 'administrator' }
							checked={ manage.includes( slug ) }
							onChange={ ( on ) => toggle( manage, setManage, slug, on ) }
						/>
					) ) }
				</div>
				<div>
					<span className="mg-field__label">{ __( 'Can view analytics', 'rayetun-media-protection' ) }</span>
					{ Object.entries( data.roles ).map( ( [ slug, label ] ) => (
						<CheckboxControl
							__nextHasNoMarginBottom
							key={ slug }
							label={ label }
							disabled={ slug === 'administrator' }
							checked={ analytics.includes( slug ) }
							onChange={ ( on ) => toggle( analytics, setAnalytics, slug, on ) }
						/>
					) ) }
				</div>
			</div>
			<div>
				<Button variant="primary" isBusy={ saving } onClick={ () => post( { group: 'capabilities', manage, analytics } ) }>
					{ __( 'Save', 'rayetun-media-protection' ) }
				</Button>
			</div>
		</div>
	);
}

function SecurityTab( { setNotice } ) {
	const [ busy, setBusy ] = useState( false );
	const [ asking, setAsking ] = useState( false );
	const rotate = async () => {
		setBusy( true );
		try {
			await mgFetch( '/settings/rotate-salt', { method: 'POST' } );
			setNotice( __( 'Done. Every link you shared before now stops working.', 'rayetun-media-protection' ) );
		} finally {
			setBusy( false );
			setAsking( false );
		}
	};
	return (
		<div className="mg-form mg-tab-body">
			<div>
				<span className="mg-field__label">{ __( 'Cancel all shared links', 'rayetun-media-protection' ) }</span>
				<p className="mg-field__hint">{ __( 'If a download link ended up somewhere it shouldn’t, this cancels every secure link you have ever shared, in one go. Your files are not touched, and you can create new links straight away.', 'rayetun-media-protection' ) }</p>
			</div>
			<div>
				<Button variant="secondary" isDestructive isBusy={ busy } onClick={ () => setAsking( true ) }>
					{ __( 'Cancel all links', 'rayetun-media-protection' ) }
				</Button>
			</div>
			{ asking && (
				<ConfirmDialog
					title={ __( 'Cancel every shared link?', 'rayetun-media-protection' ) }
					confirmLabel={ __( 'Yes, cancel all links', 'rayetun-media-protection' ) }
					destructive
					busy={ busy }
					onCancel={ () => setAsking( false ) }
					onConfirm={ rotate }
				>
					<p>{ __( 'Every download link you have shared will stop working immediately, including links customers already have. This cannot be undone.', 'rayetun-media-protection' ) }</p>
				</ConfirmDialog>
			) }
		</div>
	);
}

function ToolsTab( { importRef, reload, setNotice } ) {
	const doExport = async () => {
		const bundle = await mgFetch( '/settings/export' );
		const blob = new Blob( [ JSON.stringify( bundle, null, 2 ) ], { type: 'application/json' } );
		const url = URL.createObjectURL( blob );
		const a = document.createElement( 'a' );
		a.href = url;
		a.download = 'markguard-settings.json';
		document.body.appendChild( a );
		a.click();
		a.remove();
		URL.revokeObjectURL( url );
	};

	const onFile = ( e ) => {
		const file = e.target.files?.[ 0 ];
		if ( ! file ) {
			return;
		}
		const reader = new FileReader();
		reader.onload = async () => {
			try {
				const bundle = JSON.parse( reader.result );
				const res = await mgFetch( '/settings/import', { method: 'POST', data: bundle } );
				setNotice(
					sprintf(
						/* translators: 1: number of watermarks imported, 2: number of download rules imported */
						__( 'Added %1$d watermarks and %2$d download rules.', 'rayetun-media-protection' ),
						res.imported.presets,
						res.imported.policies
					)
				);
				reload();
			} catch ( err ) {
				setNotice( __( 'That file could not be imported.', 'rayetun-media-protection' ) );
			}
		};
		reader.readAsText( file );
		e.target.value = '';
	};

	return (
		<div className="mg-form mg-tab-body">
			<div>
				<span className="mg-field__label">{ __( 'Back up your settings', 'rayetun-media-protection' ) }</span>
				<p className="mg-field__hint">{ __( 'Download your watermarks, download rules and settings as a file, to keep or to copy to another site.', 'rayetun-media-protection' ) }</p>
				<Button variant="secondary" onClick={ doExport }>{ __( 'Download backup', 'rayetun-media-protection' ) }</Button>
			</div>
			<div>
				<span className="mg-field__label">{ __( 'Restore from a backup', 'rayetun-media-protection' ) }</span>
				<p className="mg-field__hint">{ __( 'Adds the watermarks and rules from a backup file. Nothing you already have is removed.', 'rayetun-media-protection' ) }</p>
				<input ref={ importRef } type="file" accept="application/json" style={ { display: 'none' } } onChange={ onFile } />
				<Button variant="secondary" onClick={ () => importRef.current?.click() }>{ __( 'Choose backup file', 'rayetun-media-protection' ) }</Button>
			</div>
		</div>
	);
}

function AboutTab() {
	return (
		<div className="mg-tab-body">
			<p>{ __( 'RayEtun Media Protection stores everything in your own WordPress database and uploads folder. There is no telemetry, no account, and no external service.', 'rayetun-media-protection' ) }</p>
			<span className="mg-field__label">{ __( 'What uninstalling removes', 'rayetun-media-protection' ) }</span>
			<ul className="mg-list">
				<li>{ __( 'This plugin’s own database tables (protected files, download history, watermarks, download rules)', 'rayetun-media-protection' ) }</li>
				<li>{ __( 'All RayEtun Media Protection options and capabilities', 'rayetun-media-protection' ) }</li>
				<li>{ __( 'The protected-uploads directory and its contents', 'rayetun-media-protection' ) }</li>
			</ul>
			<p className="mg-field__hint">{ __( 'Your posts, pages, and original media are never touched.', 'rayetun-media-protection' ) }</p>
		</div>
	);
}
