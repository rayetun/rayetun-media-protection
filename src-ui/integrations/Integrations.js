/**
 * Settings → Store tab: which store plugins are active, and the watermark
 * stamped on each buyer's downloads. By default the site's default watermark
 * is used, so there is one less thing to set up.
 */
import { __ } from '@wordpress/i18n';
import { useState, useEffect } from '@wordpress/element';
import { Spinner, ToggleControl, SelectControl, Button } from '@wordpress/components';
import { mgFetch } from '../app/api';
import { goTo } from '../app/routes';

export default function StoreSettings( { setNotice } ) {
	const [ data, setData ] = useState( null );

	useEffect( () => {
		mgFetch( '/integrations' ).then( setData );
	}, [] );

	const save = async ( enabled, presetId ) => {
		setData( ( d ) => ( { ...d, config: { enabled, presetId } } ) );
		try {
			const res = await mgFetch( '/integrations', { method: 'POST', data: { enabled, presetId } } );
			setData( ( d ) => ( { ...d, config: res } ) );
			setNotice( __( 'Saved.', 'rayetun-media-protection' ) );
		} catch ( e ) {
			setNotice( __( 'Could not save.', 'rayetun-media-protection' ) );
		}
	};

	if ( ! data ) {
		return <div className="mg-placeholder"><Spinner /></div>;
	}

	const { enabled, presetId } = data.config;
	const anyActive = data.integrations.some( ( i ) => i.active );
	const presetOptions = [
		{ label: __( 'My default watermark', 'rayetun-media-protection' ), value: '0' },
		...data.presets.map( ( p ) => ( { label: p.name, value: String( p.id ) } ) ),
	];

	return (
		<div className="mg-form mg-tab-body">
			<p className="mg-field__hint">
				{ __( 'When a customer buys a downloadable file, they get their own copy stamped with their email, order number and the date. If the file is shared, you can see whose copy it was.', 'rayetun-media-protection' ) }
			</p>

			<div>
				<span className="mg-field__label">{ __( 'Store plugins', 'rayetun-media-protection' ) }</span>
				<ul className="mg-health">
					{ data.integrations.map( ( i ) => (
						<li key={ i.id } className={ `mg-health__row${ i.active ? '' : ' is-off' }` }>
							<span className="mg-health__label">
								<span className="mg-health__dot" aria-hidden="true" />
								{ i.label }
							</span>
							<span className="mg-health__detail">
								{ i.active ? __( 'Active', 'rayetun-media-protection' ) : __( 'Not active', 'rayetun-media-protection' ) }
							</span>
						</li>
					) ) }
				</ul>
			</div>

			{ ! anyActive && (
				<div className="mg-notice mg-notice--warn">
					<p>{ __( 'None of the supported store plugins is active, so there is nothing to watermark yet. If you only want to share files privately, use Protected Files instead: it works without a store.', 'rayetun-media-protection' ) }</p>
				</div>
			) }

			<ToggleControl
				__nextHasNoMarginBottom
				label={ __( 'Stamp a watermark on each buyer’s downloads', 'rayetun-media-protection' ) }
				help={ __( 'Works for images and PDFs. Other file types are delivered unchanged.', 'rayetun-media-protection' ) }
				checked={ enabled }
				onChange={ ( v ) => save( v, presetId ) }
			/>

			{ enabled && data.presets.length === 0 && (
				<div className="mg-notice mg-notice--warn">
					<p>{ __( 'You haven’t designed a watermark yet, so nothing is stamped.', 'rayetun-media-protection' ) }</p>
					<p>
						<Button variant="link" onClick={ () => goTo( 'watermarks' ) }>
							{ __( 'Design a watermark', 'rayetun-media-protection' ) }
						</Button>
					</p>
				</div>
			) }

			{ enabled && data.presets.length > 0 && (
				<SelectControl
					__nextHasNoMarginBottom
					label={ __( 'Which watermark?', 'rayetun-media-protection' ) }
					help={ __( 'Tip: include the buyer’s email and order number in the watermark text so each copy can be traced.', 'rayetun-media-protection' ) }
					value={ String( presetId ) }
					options={ presetOptions }
					onChange={ ( v ) => save( enabled, parseInt( v, 10 ) ) }
				/>
			) }
		</div>
	);
}
