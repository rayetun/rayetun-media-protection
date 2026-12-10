/**
 * Protected Files → "Who can download" tab: reusable download rules (for
 * example "Logged-in customers, 3 downloads, link valid 7 days").
 */
import { __, sprintf } from '@wordpress/i18n';
import { useState, useEffect } from '@wordpress/element';
import { Button, Spinner, Snackbar } from '@wordpress/components';
import PolicyEditor from './PolicyEditor';
import ConfirmDialog from '../components/ConfirmDialog';
import { policyPhrase } from '../components/PolicySummary';
import { mgFetch } from '../app/api';

export default function AccessPolicies( { onCount } ) {
	const [ policies, setPolicies ] = useState( null );
	const [ roles, setRoles ] = useState( {} );
	const [ editing, setEditing ] = useState( null );
	const [ deleting, setDeleting ] = useState( null );
	const [ saving, setSaving ] = useState( false );
	const [ notice, setNotice ] = useState( null );

	const load = () =>
		mgFetch( '/access-policies' ).then( ( r ) => {
			setPolicies( r.policies );
			setRoles( r.roles );
			if ( onCount ) {
				onCount( r.policies.length );
			}
		} );

	useEffect( () => {
		load();
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [] );

	const save = async ( payload ) => {
		setSaving( true );
		try {
			if ( editing && editing.id ) {
				await mgFetch( `/access-policies/${ editing.id }`, { method: 'PUT', data: { id: editing.id, ...payload } } );
			} else {
				await mgFetch( '/access-policies', { method: 'POST', data: payload } );
			}
			setEditing( null );
			await load();
			setNotice( __( 'Rule saved.', 'rayetun-media-protection' ) );
		} catch ( e ) {
			setNotice( __( 'Could not save the rule.', 'rayetun-media-protection' ) );
		} finally {
			setSaving( false );
		}
	};

	const doDelete = async () => {
		setSaving( true );
		try {
			await mgFetch( `/access-policies/${ deleting.id }`, { method: 'DELETE', data: { id: deleting.id } } );
			setDeleting( null );
			await load();
			setNotice( __( 'Rule deleted.', 'rayetun-media-protection' ) );
		} finally {
			setSaving( false );
		}
	};

	return (
		<>
			<div className="mg-toolbar">
				<p className="mg-toolbar__lead">
					{ __( 'Rules decide who may download a protected file, how many times, and for how long a link works. Make a rule once, then use it for as many files as you like.', 'rayetun-media-protection' ) }
				</p>
				<Button variant="primary" onClick={ () => setEditing( {} ) }>
					{ __( 'New rule', 'rayetun-media-protection' ) }
				</Button>
			</div>

			{ ! policies && (
				<div className="mg-card mg-placeholder"><Spinner /></div>
			) }

			{ policies && policies.length === 0 && (
				<div className="mg-card mg-placeholder">
					<span className="mg-placeholder__badge">{ __( 'No rules yet', 'rayetun-media-protection' ) }</span>
					<p>{ __( 'Without a rule, anyone who has a file’s secure link can download it. Make a rule to limit downloads to logged-in users, certain roles, or a number of downloads.', 'rayetun-media-protection' ) }</p>
					<Button variant="primary" onClick={ () => setEditing( {} ) }>
						{ __( 'Make a rule', 'rayetun-media-protection' ) }
					</Button>
				</div>
			) }

			{ policies && policies.length > 0 && (
				<div className="mg-grid mg-grid--presets">
					{ policies.map( ( p ) => (
						<div key={ p.id } className="mg-card mg-preset-card">
							<h3 className="mg-preset-card__name">{ p.name }</h3>
							<p className="mg-preset-card__summary">{ policyPhrase( p.rule, roles ) }.</p>
							<div className="mg-preset-card__actions">
								<Button
									onClick={ () => setEditing( p ) }
									aria-label={ sprintf( /* translators: %s: name of the item */ __( 'Edit %s', 'rayetun-media-protection' ), p.name ) }
								>
									{ __( 'Edit', 'rayetun-media-protection' ) }
								</Button>
								<Button
									onClick={ () => setEditing( { name: p.name + __( ' (copy)', 'rayetun-media-protection' ), rule: p.rule } ) }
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
				<PolicyEditor
					policy={ editing.id ? editing : ( editing.rule ? editing : null ) }
					roles={ roles }
					onClose={ () => setEditing( null ) }
					onSave={ save }
					saving={ saving }
				/>
			) }

			{ deleting && (
				<ConfirmDialog
					title={ __( 'Delete this rule?', 'rayetun-media-protection' ) }
					confirmLabel={ __( 'Delete rule', 'rayetun-media-protection' ) }
					destructive
					busy={ saving }
					onCancel={ () => setDeleting( null ) }
					onConfirm={ doDelete }
				>
					<p>
						{
							/* translators: %s: rule name */
							sprintf( __( 'Files that use “%s” will no longer have a rule, so anyone with their secure link can download them.', 'rayetun-media-protection' ), deleting.name )
						}
					</p>
				</ConfirmDialog>
			) }

			{ notice && <Snackbar onRemove={ () => setNotice( null ) }>{ notice }</Snackbar> }
		</>
	);
}
