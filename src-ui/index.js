/**
 * RayEtun Media Protection admin entry point. Applies the saved theme before
 * the first paint, then mounts the React app into the container the PHP page
 * renders.
 */
import { createRoot } from '@wordpress/element';
import App from './app/App';
import { storedTheme } from './app/theme';
import './styles/app.css';

const data = window.markguardData || {};

// Light is the default. A per-browser choice wins (instant on reload); the
// server copy covers a new browser. Set the attribute directly here so this
// first paint does not write anything back.
document.documentElement.setAttribute( 'data-mg-theme', storedTheme( data.theme ) );

document.addEventListener( 'DOMContentLoaded', () => {
	const mount = document.getElementById( 'markguard-admin-app' );
	if ( mount ) {
		createRoot( mount ).render( <App /> );
	}
} );
