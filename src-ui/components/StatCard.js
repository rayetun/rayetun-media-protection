/**
 * A stat tile: label, icon, a big tabular number and an optional one-liner.
 */
import { Icon } from '@wordpress/components';

export default function StatCard( { value, label, sub, icon, tone = 'default' } ) {
	return (
		<div className={ `mg-card mg-stat${ tone === 'danger' ? ' mg-stat--danger' : '' }` }>
			<div className="mg-stat__top">
				<span className="mg-stat__label">{ label }</span>
				{ icon && (
					<span className="mg-stat__icon" aria-hidden="true">
						<Icon icon={ icon } size={ 19 } />
					</span>
				) }
			</div>
			<span className="mg-stat__value">{ value }</span>
			{ sub && <span className="mg-stat__sub">{ sub }</span> }
		</div>
	);
}
