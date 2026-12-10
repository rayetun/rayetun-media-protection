/**
 * The rail: brand, the six screens, a light/dark switch, and Documentation
 * and Support links.
 */
import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import { Icon } from '@wordpress/components';
import { help, page } from '@wordpress/icons';
import { ROUTES } from '../app/routes';
import { isDarkNow, saveTheme } from '../app/theme';
import BrandMark from './BrandMark';

const data = window.markguardData || {};

const SUN = (
	<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
		<path d="M12 7a5 5 0 1 0 0 10 5 5 0 0 0 0-10Zm0-5a1 1 0 0 1 1 1v1.5a1 1 0 1 1-2 0V3a1 1 0 0 1 1-1Zm0 17.5a1 1 0 0 1 1 1V21a1 1 0 1 1-2 0v-.5a1 1 0 0 1 1-1ZM3 11h1.5a1 1 0 1 1 0 2H3a1 1 0 1 1 0-2Zm16.5 0H21a1 1 0 1 1 0 2h-1.5a1 1 0 1 1 0-2ZM5.64 4.22l1.06 1.06a1 1 0 0 1-1.41 1.41L4.22 5.64a1 1 0 0 1 1.42-1.42Zm12.72 12.72 1.06 1.06a1 1 0 0 1-1.42 1.42l-1.06-1.06a1 1 0 0 1 1.42-1.42ZM4.22 18.36l1.07-1.06a1 1 0 1 1 1.41 1.41l-1.06 1.07a1 1 0 0 1-1.42-1.42ZM17.3 5.28l1.06-1.06a1 1 0 0 1 1.42 1.42L18.71 6.7a1 1 0 0 1-1.41-1.41Z" />
	</svg>
);
const MOON = (
	<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
		<path d="M20.7 14.6A8.5 8.5 0 0 1 9.4 3.3a.75.75 0 0 0-.98-.93A10 10 0 1 0 21.63 15.6a.75.75 0 0 0-.93-1Z" />
	</svg>
);

export default function Sidebar( { current, onNavigate } ) {
	const [ dark, setDark ] = useState( isDarkNow() );

	const toggleTheme = () => {
		saveTheme( dark ? 'light' : 'dark' );
		setDark( ! dark );
	};

	return (
		<nav className="mg-sidebar" aria-label={ __( 'RayEtun Media Protection', 'rayetun-media-protection' ) }>
			<div className="mg-brand">
				<BrandMark className="mg-brand__logo" />
				<span className="mg-brand__text">
					<span className="mg-brand__name">RayEtun Media Protection</span>
					{ data.version && <span className="mg-brand__version">{ `v${ data.version }` }</span> }
				</span>
			</div>

			<div className="mg-nav">
				{ ROUTES.map( ( route ) => (
					<button
						key={ route.key }
						type="button"
						className={ `mg-nav__item${ current === route.key ? ' is-active' : '' }` }
						aria-current={ current === route.key ? 'page' : undefined }
						onClick={ () => onNavigate( route.key ) }
					>
						<Icon className="mg-nav__icon" icon={ route.icon } size={ 20 } />
						<span className="mg-nav__label">{ route.label }</span>
					</button>
				) ) }
			</div>

			<div className="mg-sidebar__footer">
				<button
					type="button"
					className="mg-rail-btn"
					onClick={ toggleTheme }
					aria-label={ dark ? __( 'Switch to light mode', 'rayetun-media-protection' ) : __( 'Switch to dark mode', 'rayetun-media-protection' ) }
				>
					{ dark ? SUN : MOON }
					<span className="mg-rail-btn__label">
						{ dark ? __( 'Light mode', 'rayetun-media-protection' ) : __( 'Dark mode', 'rayetun-media-protection' ) }
					</span>
				</button>
				{ data.docsUrl && (
					<a className="mg-rail-btn" href={ data.docsUrl } target="_blank" rel="noreferrer">
						<Icon icon={ page } size={ 17 } />
						<span className="mg-rail-btn__label">{ __( 'Documentation', 'rayetun-media-protection' ) }</span>
						<span className="screen-reader-text">{ __( '(opens in a new tab)', 'rayetun-media-protection' ) }</span>
					</a>
				) }
				{ data.supportUrl && (
					<a className="mg-rail-btn" href={ data.supportUrl } target="_blank" rel="noreferrer">
						<Icon icon={ help } size={ 17 } />
						<span className="mg-rail-btn__label">{ __( 'Get support', 'rayetun-media-protection' ) }</span>
						<span className="screen-reader-text">{ __( '(opens in a new tab)', 'rayetun-media-protection' ) }</span>
					</a>
				) }
			</div>
		</nav>
	);
}
