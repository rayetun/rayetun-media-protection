/**
 * Watermark editor: the everyday choices (text or logo, size, colour,
 * position, see-through) on the left, a live preview on the right, and the
 * fine-tuning (nudge, rotate) under "More options". Renders inside a Modal.
 */
import { __ } from '@wordpress/i18n';
import { useState, useRef } from '@wordpress/element';
import {
	Modal,
	TextControl,
	RangeControl,
	Button,
	__experimentalToggleGroupControl as ToggleGroupControl,
	__experimentalToggleGroupControlOption as ToggleGroupControlOption,
	Flex,
	FlexBlock,
} from '@wordpress/components';
import PositionGrid from '../components/PositionGrid';
import TokenInserter from '../components/TokenInserter';
import LivePreview from './LivePreview';

export const DEFAULT_CONFIG = {
	type: 'text',
	text: '© {site} · {user_email}',
	overlayId: 0,
	overlayPath: '',
	position: 'bottom-right',
	offsetX: 20,
	offsetY: 20,
	offsetUnit: 'px',
	opacity: 60,
	rotation: 0,
	fontSize: 28,
	fontColor: '#FFFFFF',
	imageScale: 0.2,
};

export default function PresetEditor( { preset, onClose, onSave, saving } ) {
	const [ name, setName ] = useState( preset?.name || '' );
	const [ cfg, setCfg ] = useState( { ...DEFAULT_CONFIG, ...( preset?.rule || {} ) } );
	const [ more, setMore ] = useState( false );
	const textRef = useRef( null );

	const update = ( patch ) => setCfg( ( c ) => ( { ...c, ...patch } ) );

	const insertToken = ( token ) => {
		const el = textRef.current;
		if ( ! el ) {
			update( { text: cfg.text + token } );
			return;
		}
		const start = el.selectionStart ?? cfg.text.length;
		const end = el.selectionEnd ?? cfg.text.length;
		const next = cfg.text.slice( 0, start ) + token + cfg.text.slice( end );
		update( { text: next } );
		requestAnimationFrame( () => {
			el.focus();
			el.selectionStart = el.selectionEnd = start + token.length;
		} );
	};

	const chooseImage = () => {
		const frame = window.wp.media( {
			title: __( 'Choose a logo image', 'rayetun-media-protection' ),
			button: { text: __( 'Use this image', 'rayetun-media-protection' ) },
			library: { type: 'image' },
			multiple: false,
		} );
		frame.on( 'select', () => {
			const att = frame.state().get( 'selection' ).first().toJSON();
			update( { overlayId: att.id, overlayPath: att.url } );
		} );
		frame.open();
	};

	// Which watermark is the default is chosen on the list ("Make default");
	// saving here keeps whatever it was.
	const save = () =>
		onSave( {
			name: name.trim() || __( 'My watermark', 'rayetun-media-protection' ),
			rule: cfg,
			isDefaultUpload: !! preset?.isDefaultUpload,
		} );

	return (
		<Modal
			title={ preset?.id ? __( 'Edit watermark', 'rayetun-media-protection' ) : __( 'New watermark', 'rayetun-media-protection' ) }
			onRequestClose={ onClose }
			className="mg-editor-modal"
			shouldCloseOnClickOutside={ false }
		>
			<div className="mg-editor">
				<div className="mg-editor__controls">
					<TextControl
						__nextHasNoMarginBottom
						label={ __( 'Name', 'rayetun-media-protection' ) }
						help={ __( 'Only you see this.', 'rayetun-media-protection' ) }
						value={ name }
						onChange={ setName }
						placeholder={ __( 'e.g. My watermark', 'rayetun-media-protection' ) }
					/>

					<ToggleGroupControl
						__nextHasNoMarginBottom
						label={ __( 'Use', 'rayetun-media-protection' ) }
						value={ cfg.type }
						onChange={ ( v ) => update( { type: v } ) }
						isBlock
					>
						<ToggleGroupControlOption value="text" label={ __( 'Text', 'rayetun-media-protection' ) } />
						<ToggleGroupControlOption value="image" label={ __( 'Logo image', 'rayetun-media-protection' ) } />
					</ToggleGroupControl>

					{ cfg.type === 'text' ? (
						<div className="mg-field">
							<label className="mg-field__label" htmlFor="mg-wm-text">
								{ __( 'What should it say?', 'rayetun-media-protection' ) }
							</label>
							<textarea
								id="mg-wm-text"
								ref={ textRef }
								className="mg-textarea"
								rows={ 2 }
								value={ cfg.text }
								onChange={ ( e ) => update( { text: e.target.value } ) }
							/>
							<TokenInserter onInsert={ insertToken } />
							<p className="mg-field__hint">
								{ __( 'Words in {braces} are filled in for you. The downloader’s details only appear on downloads; on uploads they are left out.', 'rayetun-media-protection' ) }
							</p>
							<Flex className="mg-field" align="flex-end" gap={ 4 }>
								<FlexBlock>
									<RangeControl
										__nextHasNoMarginBottom
										label={ __( 'Text size', 'rayetun-media-protection' ) }
										value={ cfg.fontSize }
										onChange={ ( v ) => update( { fontSize: v } ) }
										min={ 8 }
										max={ 120 }
									/>
								</FlexBlock>
								<div className="mg-color-field">
									<label className="mg-field__label" htmlFor="mg-wm-color">
										{ __( 'Colour', 'rayetun-media-protection' ) }
									</label>
									<input
										id="mg-wm-color"
										type="color"
										className="mg-color-input"
										value={ cfg.fontColor }
										onChange={ ( e ) => update( { fontColor: e.target.value } ) }
									/>
								</div>
							</Flex>
						</div>
					) : (
						<div className="mg-field">
							<Button variant="secondary" onClick={ chooseImage }>
								{ cfg.overlayPath ? __( 'Change logo image', 'rayetun-media-protection' ) : __( 'Choose a logo image', 'rayetun-media-protection' ) }
							</Button>
							{ cfg.overlayPath && (
								<img className="mg-overlay-thumb" src={ cfg.overlayPath } alt="" />
							) }
							<RangeControl
								__nextHasNoMarginBottom
								label={ __( 'Size (% of the image width)', 'rayetun-media-protection' ) }
								value={ Math.round( cfg.imageScale * 100 ) }
								onChange={ ( v ) => update( { imageScale: v / 100 } ) }
								min={ 5 }
								max={ 100 }
							/>
						</div>
					) }

					<div className="mg-field">
						<span className="mg-field__label">{ __( 'Where should it go?', 'rayetun-media-protection' ) }</span>
						<PositionGrid value={ cfg.position } onChange={ ( p ) => update( { position: p } ) } />
					</div>

					<RangeControl
						__nextHasNoMarginBottom
						label={ __( 'See-through (opacity)', 'rayetun-media-protection' ) }
						help={ __( '100 is solid. Lower lets the picture show through.', 'rayetun-media-protection' ) }
						value={ cfg.opacity }
						onChange={ ( v ) => update( { opacity: v } ) }
						min={ 0 }
						max={ 100 }
					/>

					<div>
						<Button variant="link" aria-expanded={ more } onClick={ () => setMore( ! more ) }>
							{ more ? __( 'Fewer options', 'rayetun-media-protection' ) : __( 'More options (nudge, rotate)', 'rayetun-media-protection' ) }
						</Button>
					</div>

					{ more && (
					<>
					<Flex gap={ 4 }>
						<FlexBlock>
							<RangeControl
								__nextHasNoMarginBottom
								label={ __( 'Distance from side (px)', 'rayetun-media-protection' ) }
								value={ cfg.offsetX }
								onChange={ ( v ) => update( { offsetX: v } ) }
								min={ 0 }
								max={ 300 }
							/>
						</FlexBlock>
						<FlexBlock>
							<RangeControl
								__nextHasNoMarginBottom
								label={ __( 'Distance from top/bottom (px)', 'rayetun-media-protection' ) }
								value={ cfg.offsetY }
								onChange={ ( v ) => update( { offsetY: v } ) }
								min={ 0 }
								max={ 300 }
							/>
						</FlexBlock>
					</Flex>

					<RangeControl
						__nextHasNoMarginBottom
						label={ __( 'Rotate (degrees)', 'rayetun-media-protection' ) }
						value={ cfg.rotation }
						onChange={ ( v ) => update( { rotation: v } ) }
						min={ -180 }
						max={ 180 }
					/>
					</>
					) }
				</div>

				<div className="mg-editor__preview">
					<LivePreview rule={ cfg } />
				</div>
			</div>

			<div className="mg-editor__footer">
				<Button variant="tertiary" onClick={ onClose }>
					{ __( 'Cancel', 'rayetun-media-protection' ) }
				</Button>
				<Button variant="primary" onClick={ save } isBusy={ saving } disabled={ saving }>
					{ __( 'Save watermark', 'rayetun-media-protection' ) }
				</Button>
			</div>
		</Modal>
	);
}
