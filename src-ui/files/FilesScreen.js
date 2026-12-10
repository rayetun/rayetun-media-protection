/**
 * Protected Files screen with two tabs: the files themselves, and the rules
 * for who can download them. Tabs are links (#/files, #/files/rules) so they
 * can be bookmarked and the old #/policies address lands on the right tab.
 */
import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import PageHeader from '../components/PageHeader';
import ProtectedFiles from './ProtectedFiles';
import AccessPolicies from '../policies/AccessPolicies';
import { goTo } from '../app/routes';

const TABS = [
	{ key: '', label: __( 'Files', 'rayetun-media-protection' ) },
	{ key: 'rules', label: __( 'Who can download', 'rayetun-media-protection' ) },
];

export default function FilesScreen( { sub } ) {
	const active = sub === 'rules' ? 'rules' : '';
	const [ counts, setCounts ] = useState( {} );

	return (
		<>
			<PageHeader
				title={ __( 'Protected Files', 'rayetun-media-protection' ) }
				subtitle={ __( 'Keep downloads private, share them with secure links, and choose who is allowed to download.', 'rayetun-media-protection' ) }
			/>
			<div className="mg-subtabs" role="tablist" aria-label={ __( 'Protected Files sections', 'rayetun-media-protection' ) }>
				{ TABS.map( ( t ) => (
					<button
						key={ t.key || 'files' }
						type="button"
						role="tab"
						id={ `mg-subtab-${ t.key || 'files' }` }
						aria-selected={ active === t.key }
						aria-controls="mg-subtab-panel"
						className={ `mg-subtab${ active === t.key ? ' is-active' : '' }` }
						onClick={ () => goTo( 'files', t.key ) }
					>
						{ t.label }
						{ typeof counts[ t.key ] === 'number' && <span className="mg-subtab__count">{ counts[ t.key ] }</span> }
					</button>
				) ) }
			</div>
			<div role="tabpanel" id="mg-subtab-panel" aria-labelledby={ `mg-subtab-${ active || 'files' }` }>
				{ active === 'rules' ? (
					<AccessPolicies onCount={ ( n ) => setCounts( ( c ) => ( { ...c, rules: n } ) ) } />
				) : (
					<ProtectedFiles onCount={ ( n ) => setCounts( ( c ) => ( { ...c, '': n } ) ) } />
				) }
			</div>
		</>
	);
}
