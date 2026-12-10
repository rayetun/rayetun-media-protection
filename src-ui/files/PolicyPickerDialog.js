/**
 * Choose who can download a file: anyone with its secure link, or one of
 * your rules. Used when protecting a file and when changing an existing one.
 */
import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import { Modal, SelectControl, Button } from '@wordpress/components';

export default function PolicyPickerDialog( { title, filename, policies, current = 0, confirmLabel, onConfirm, onClose, busy } ) {
	const [ policyId, setPolicyId ] = useState( String( current ) );

	const options = [
		{ label: __( 'Anyone with the secure link', 'rayetun-media-protection' ), value: '0' },
		...( policies || [] ).map( ( p ) => ( { label: p.name, value: String( p.id ) } ) ),
	];

	return (
		<Modal title={ title } onRequestClose={ onClose } className="mg-editor-modal mg-editor-modal--narrow">
			<div className="mg-form">
				{ filename && <p className="mg-field__hint"><strong>{ filename }</strong></p> }
				<SelectControl
					__nextHasNoMarginBottom
					label={ __( 'Who can download', 'rayetun-media-protection' ) }
					value={ policyId }
					options={ options }
					onChange={ setPolicyId }
				/>
				{ ( policies || [] ).length === 0 && (
					<p className="mg-field__hint">
						{ __( 'Want to require a login or limit the number of downloads? Make a rule on the “Who can download” tab, then pick it here.', 'rayetun-media-protection' ) }
					</p>
				) }
			</div>
			<div className="mg-editor__footer">
				<Button variant="tertiary" onClick={ onClose }>{ __( 'Cancel', 'rayetun-media-protection' ) }</Button>
				<Button variant="primary" onClick={ () => onConfirm( parseInt( policyId, 10 ) ) } isBusy={ busy } disabled={ busy }>
					{ confirmLabel || __( 'Apply', 'rayetun-media-protection' ) }
				</Button>
			</div>
		</Modal>
	);
}
