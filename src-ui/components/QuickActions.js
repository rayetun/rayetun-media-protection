/**
 * Shortcut cards to the most common jobs.
 */
import { __ } from '@wordpress/i18n';
import { Icon, image, lock, gallery, chartBar } from '@wordpress/icons';
import { goTo } from '../app/routes';

const ACTIONS = [
	{
		to: [ 'watermarks' ],
		icon: image,
		title: __( 'Design a watermark', 'rayetun-media-protection' ),
		desc: __( 'Your name, logo or a buyer stamp, placed where you like.', 'rayetun-media-protection' ),
	},
	{
		to: [ 'files' ],
		icon: lock,
		title: __( 'Share a file securely', 'rayetun-media-protection' ),
		desc: __( 'Lock a PDF or ZIP and send a private download link.', 'rayetun-media-protection' ),
	},
	{
		to: [ 'blocks' ],
		icon: gallery,
		title: __( 'Add a protected gallery', 'rayetun-media-protection' ),
		desc: __( 'Show photos with watermarked previews on any page.', 'rayetun-media-protection' ),
	},
	{
		to: [ 'analytics' ],
		icon: chartBar,
		title: __( 'See who downloaded what', 'rayetun-media-protection' ),
		desc: __( 'Downloads and blocked attempts, day by day.', 'rayetun-media-protection' ),
	},
];

export default function QuickActions() {
	return (
		<>
			<h2 className="mg-section-title">{ __( 'Common jobs', 'rayetun-media-protection' ) }</h2>
			<div className="mg-grid mg-grid--actions">
				{ ACTIONS.map( ( a ) => (
					<button key={ a.title } type="button" className="mg-quick-action" onClick={ () => goTo( ...a.to ) }>
						<span className="mg-quick-action__icon" aria-hidden="true">
							<Icon icon={ a.icon } size={ 20 } />
						</span>
						<span className="mg-quick-action__text">
							<span className="mg-quick-action__title">{ a.title }</span>
							<span className="mg-quick-action__desc">{ a.desc }</span>
						</span>
					</button>
				) ) }
			</div>
		</>
	);
}
