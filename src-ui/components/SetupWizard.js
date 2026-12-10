/**
 * First-run setup: "What would you like to do?"
 *
 * Instead of asking people to understand watermarks, download rules, storage
 * and store settings before anything works, they pick a goal. The server then
 * switches on exactly what that goal needs (creating a starter watermark if
 * there isn't one) and reports back, in plain words, what is now happening and
 * what to do next.
 */
import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import { Button, Icon } from '@wordpress/components';
import { image, lock, store, gallery, check, caution } from '@wordpress/icons';
import { mgFetch } from '../app/api';
import { goTo } from '../app/routes';

const GOALS = [
	{
		key: 'images',
		icon: image,
		title: __( 'Watermark my images', 'rayetun-media-protection' ),
		desc: __( 'New photos you upload get your watermark automatically. The original is kept safe.', 'rayetun-media-protection' ),
	},
	{
		key: 'files',
		icon: lock,
		title: __( 'Protect and share files', 'rayetun-media-protection' ),
		desc: __( 'Keep PDFs and other downloads private. Share them with secure links, stamped with who downloaded them.', 'rayetun-media-protection' ),
	},
	{
		key: 'store',
		icon: store,
		title: __( 'Watermark store downloads', 'rayetun-media-protection' ),
		desc: __( 'Stamp each buyer’s email and order on files sold through WooCommerce, Easy Digital Downloads or Download Monitor.', 'rayetun-media-protection' ),
	},
	{
		key: 'gallery',
		icon: gallery,
		title: __( 'Show a protected photo gallery', 'rayetun-media-protection' ),
		desc: __( 'Visitors see watermarked previews. People you approve can download the originals.', 'rayetun-media-protection' ),
	},
];

function Results( { results, onDone } ) {
	return (
		<div className="mg-card mg-setup">
			<div className="mg-setup__head">
				<div>
					<h2 className="mg-setup__title">{ __( 'You’re all set', 'rayetun-media-protection' ) }</h2>
					<p className="mg-setup__lead">{ __( 'Here is what is switched on now. You can change any of it below or in Settings.', 'rayetun-media-protection' ) }</p>
				</div>
			</div>
			<ul className="mg-steps">
				{ results.map( ( r ) => (
					<li key={ r.label } className={ `mg-step ${ r.tone === 'warn' ? 'is-warn' : 'is-done' }` }>
						<span className="mg-step__check" aria-hidden="true">
							<Icon icon={ r.tone === 'warn' ? caution : check } size={ 16 } />
						</span>
						<span className="mg-step__body">
							<span className="mg-step__label">{ r.label }</span>
							{ r.detail && <span className="mg-step__detail">{ r.detail }</span> }
							{ r.link && (
								r.link.href ? (
									<a className="mg-step__link" href={ r.link.href }>{ r.link.label }</a>
								) : (
									<Button className="mg-step__link" variant="link" onClick={ () => goTo( r.link.route, r.link.tab || '' ) }>
										{ r.link.label }
									</Button>
								)
							) }
						</span>
						<span className="screen-reader-text">
							{ r.tone === 'warn' ? __( '(needs attention)', 'rayetun-media-protection' ) : __( '(done)', 'rayetun-media-protection' ) }
						</span>
					</li>
				) ) }
			</ul>
			<div className="mg-setup__actions">
				<Button variant="primary" onClick={ onDone }>{ __( 'Done', 'rayetun-media-protection' ) }</Button>
			</div>
		</div>
	);
}

export default function SetupWizard( { integrations = [], onApplied, onComplete, onSkip } ) {
	const [ picked, setPicked ] = useState( [] );
	const [ busy, setBusy ] = useState( false );
	const [ error, setError ] = useState( '' );
	const [ results, setResults ] = useState( null );

	const toggle = ( key ) =>
		setPicked( ( p ) => ( p.includes( key ) ? p.filter( ( k ) => k !== key ) : [ ...p, key ] ) );

	const apply = async () => {
		setBusy( true );
		setError( '' );
		try {
			const res = await mgFetch( '/setup', { method: 'POST', data: { goals: picked } } );
			setResults( res.results || [] );
			if ( onApplied ) {
				onApplied();
			}
		} catch ( e ) {
			setError( __( 'Something went wrong while setting things up. Please try again.', 'rayetun-media-protection' ) );
		} finally {
			setBusy( false );
		}
	};

	if ( results ) {
		return <Results results={ results } onDone={ onComplete } />;
	}

	return (
		<section className="mg-card mg-setup" aria-labelledby="mg-setup-title">
			<div className="mg-setup__head">
				<div>
					<h2 className="mg-setup__title" id="mg-setup-title">{ __( 'What would you like to do?', 'rayetun-media-protection' ) }</h2>
					<p className="mg-setup__lead">
						{ __( 'Pick one or more. We’ll switch on the right things for you, and you can change anything later.', 'rayetun-media-protection' ) }
					</p>
				</div>
			</div>

			<fieldset className="mg-goals">
				<legend className="screen-reader-text">{ __( 'Choose what you want to do', 'rayetun-media-protection' ) }</legend>
				{ GOALS.map( ( g ) => {
					const selected = picked.includes( g.key );
					const noStore = g.key === 'store' && integrations.length === 0;
					return (
						<label key={ g.key } className={ `mg-goal${ selected ? ' is-selected' : '' }` }>
							<input
								className="mg-goal__input"
								type="checkbox"
								checked={ selected }
								onChange={ () => toggle( g.key ) }
							/>
							<span className="mg-goal__top">
								<span className="mg-goal__icon" aria-hidden="true"><Icon icon={ g.icon } size={ 21 } /></span>
								<span className="mg-goal__tick" aria-hidden="true">{ selected && <Icon icon={ check } size={ 16 } /> }</span>
							</span>
							<span className="mg-goal__title">{ g.title }</span>
							<span className="mg-goal__desc">
								{ g.desc }
								{ noStore && ' ' + __( '(No store plugin is active yet.)', 'rayetun-media-protection' ) }
							</span>
						</label>
					);
				} ) }
			</fieldset>

			{ error && <p className="mg-field__hint" role="alert" style={ { color: 'var(--mg-danger)' } }>{ error }</p> }

			<div className="mg-setup__actions">
				<Button variant="primary" onClick={ apply } isBusy={ busy } disabled={ busy || picked.length === 0 }>
					{ __( 'Set it up', 'rayetun-media-protection' ) }
				</Button>
				<Button variant="tertiary" onClick={ onSkip } disabled={ busy }>
					{ __( 'Skip for now', 'rayetun-media-protection' ) }
				</Button>
			</div>
		</section>
	);
}
