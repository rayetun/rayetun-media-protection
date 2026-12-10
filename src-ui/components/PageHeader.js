/**
 * Standard page header: title, an optional one-line explanation, and an
 * optional actions slot.
 */
export default function PageHeader( { title, subtitle, actions } ) {
	return (
		<header className="mg-page-header">
			<div>
				<h1 className="mg-page-header__title">{ title }</h1>
				{ subtitle && <p className="mg-page-header__subtitle">{ subtitle }</p> }
			</div>
			{ actions && <div className="mg-page-header__actions">{ actions }</div> }
		</header>
	);
}
