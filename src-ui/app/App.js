/**
 * Admin shell: the rail + the routed main column. Hash routing keeps deep links
 * working without a router dependency.
 */
import { useState, useEffect, useRef } from '@wordpress/element';
import Sidebar from '../components/Sidebar';
import { ROUTES, parseHash, goTo } from './routes';

export default function App() {
	const [ route, setRoute ] = useState( parseHash() );
	const [ announce, setAnnounce ] = useState( '' );
	const firstRender = useRef( true );

	useEffect( () => {
		const onHashChange = () => setRoute( parseHash() );
		window.addEventListener( 'hashchange', onHashChange );
		return () => window.removeEventListener( 'hashchange', onHashChange );
	}, [] );

	const active = ROUTES.find( ( r ) => r.key === route.key ) || ROUTES[ 0 ];
	const Screen = active.component;

	// On navigation (not the first load): announce the screen name through a
	// targeted live region, and move focus to the new screen's heading so
	// keyboard and screen-reader users land on it.
	useEffect( () => {
		if ( firstRender.current ) {
			firstRender.current = false;
			return;
		}
		setAnnounce( active.label );
		// The main column is its own scroll area; start each screen at the top.
		const main = document.getElementById( 'mg-main' );
		if ( main ) {
			main.scrollTop = 0;
		}
		const heading = document.querySelector( '#mg-main h1' );
		if ( heading ) {
			heading.setAttribute( 'tabindex', '-1' );
			heading.focus();
		}
	}, [ route.key, active.label ] );

	return (
		<div className="mg-app">
			<Sidebar current={ route.key } onNavigate={ ( key ) => goTo( key ) } />
			<main className="mg-main" id="mg-main">
				<Screen sub={ route.sub } key={ route.key } />
			</main>
			<div className="screen-reader-text" role="status" aria-live="polite">{ announce }</div>
		</div>
	);
}
