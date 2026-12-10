/**
 * A switch card: what it does, the switch, and a status line that says whether
 * it is actually working. A switch that is on but cannot do anything (for
 * example, no watermark exists yet) says so, with the fix one click away.
 */
import { ToggleControl, Button, Icon } from '@wordpress/components';
import { check, caution, info } from '@wordpress/icons';

export default function FeatureToggleCard( { title, description, checked, onChange, busy, status } ) {
	const statusIcon = status?.tone === 'ok' ? check : status?.tone === 'warn' ? caution : info;
	return (
		<div className="mg-card mg-feature-card">
			<div className="mg-feature-card__head">
				<h3 className="mg-feature-card__title">{ title }</h3>
				<ToggleControl
					__nextHasNoMarginBottom
					checked={ checked }
					disabled={ busy }
					onChange={ onChange }
					label={ <span className="screen-reader-text">{ title }</span> }
				/>
			</div>
			<p className="mg-feature-card__desc">{ description }</p>
			{ status && (
				<div className={ `mg-status mg-status--${ status.tone || 'info' }` }>
					<Icon icon={ statusIcon } size={ 17 } />
					<span>{ status.text }</span>
					{ status.action && (
						<Button className="mg-status__action" variant="link" onClick={ status.action.onClick }>
							{ status.action.label }
						</Button>
					) }
				</div>
			) }
		</div>
	);
}
