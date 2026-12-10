/**
 * A plain confirmation dialog in our style, used before anything with a side
 * effect people might not expect (for example, moving new uploads into secure
 * storage). Replaces window.confirm, which can't explain anything.
 */
import { __ } from '@wordpress/i18n';
import { Modal, Button } from '@wordpress/components';

export default function ConfirmDialog( { title, children, confirmLabel, onConfirm, onCancel, destructive = false, busy = false } ) {
	return (
		<Modal title={ title } onRequestClose={ onCancel } className="mg-confirm">
			<div className="mg-confirm__body">{ children }</div>
			<div className="mg-confirm__footer">
				<Button variant="tertiary" onClick={ onCancel }>
					{ __( 'Cancel', 'rayetun-media-protection' ) }
				</Button>
				<Button variant="primary" isDestructive={ destructive } onClick={ onConfirm } isBusy={ busy } disabled={ busy }>
					{ confirmLabel || __( 'Continue', 'rayetun-media-protection' ) }
				</Button>
			</div>
		</Modal>
	);
}
