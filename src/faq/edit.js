/**
 * Editor UI for the FAQ block.
 *
 * Questions and answers are edited in place. The editor shows every answer
 * open, in plain divs rather than <details>: inside a <summary>, the space
 * bar and clicks toggle the item, which makes typing a question impossible.
 */
import { __, sprintf } from '@wordpress/i18n';
import {
	InspectorControls,
	RichText,
	useBlockProps,
} from '@wordpress/block-editor';
import {
	Button,
	PanelBody,
	Placeholder,
	SelectControl,
	ToggleControl,
} from '@wordpress/components';
import { arrowDown, arrowUp, help, plus, trash } from '@wordpress/icons';

import './editor.scss';

/**
 * A short, stable key for each item, so React does not confuse rows when
 * items are moved or removed.
 *
 * @return {string} Random id.
 */
const newId = () => Math.random().toString( 36 ).slice( 2, 10 );

const HEADING_OPTIONS = [
	{ label: __( 'Heading 2', 'plain-faq' ), value: '2' },
	{ label: __( 'Heading 3', 'plain-faq' ), value: '3' },
	{ label: __( 'Heading 4', 'plain-faq' ), value: '4' },
	{ label: __( 'Heading 5', 'plain-faq' ), value: '5' },
	{ label: __( 'Heading 6', 'plain-faq' ), value: '6' },
	{ label: __( 'Plain text (no heading)', 'plain-faq' ), value: '0' },
];

export default function Edit( { attributes, setAttributes } ) {
	const { items, headingLevel, openFirst, exclusive, schema } = attributes;
	const blockProps = useBlockProps();

	const setItems = ( next ) => setAttributes( { items: next } );

	const addItem = () =>
		setItems( [ ...items, { id: newId(), question: '', answer: '' } ] );

	const updateItem = ( index, key, value ) =>
		setItems(
			items.map( ( item, i ) =>
				i === index ? { ...item, [ key ]: value } : item
			)
		);

	const removeItem = ( index ) =>
		setItems( items.filter( ( _item, i ) => i !== index ) );

	const moveItem = ( from, to ) => {
		// The end buttons stay focusable (aria-disabled), so guard here.
		if ( to < 0 || to >= items.length ) {
			return;
		}
		const next = [ ...items ];
		const [ moved ] = next.splice( from, 1 );
		next.splice( to, 0, moved );
		setItems( next );
	};

	const inspector = (
		<InspectorControls>
			<PanelBody title={ __( 'FAQ settings', 'plain-faq' ) }>
				<SelectControl
					__next40pxDefaultSize
					__nextHasNoMarginBottom
					label={ __( 'Question level', 'plain-faq' ) }
					help={ __(
						'Pick the level that follows the heading above this block, so the page outline stays in order.',
						'plain-faq'
					) }
					value={ String( headingLevel ) }
					options={ HEADING_OPTIONS }
					onChange={ ( value ) =>
						setAttributes( { headingLevel: parseInt( value, 10 ) } )
					}
				/>
				<ToggleControl
					__nextHasNoMarginBottom
					label={ __( 'Open the first question', 'plain-faq' ) }
					checked={ openFirst }
					onChange={ ( value ) =>
						setAttributes( { openFirst: value } )
					}
				/>
				<ToggleControl
					__nextHasNoMarginBottom
					label={ __( 'Only one open at a time', 'plain-faq' ) }
					help={ __(
						'Opening a question closes the others. Older browsers allow several to stay open.',
						'plain-faq'
					) }
					checked={ exclusive }
					onChange={ ( value ) =>
						setAttributes( { exclusive: value } )
					}
				/>
			</PanelBody>
			<PanelBody
				title={ __( 'Structured data', 'plain-faq' ) }
				initialOpen={ false }
			>
				<ToggleControl
					__nextHasNoMarginBottom
					label={ __( 'Add FAQPage structured data', 'plain-faq' ) }
					help={ __(
						'Describes these questions to search engines. Google shows FAQ results only for some government and health sites, so most sites can leave this off. Leave it off if an SEO plugin already adds FAQ data.',
						'plain-faq'
					) }
					checked={ schema }
					onChange={ ( value ) => setAttributes( { schema: value } ) }
				/>
			</PanelBody>
		</InspectorControls>
	);

	if ( items.length === 0 ) {
		return (
			<div { ...blockProps }>
				{ inspector }
				<Placeholder
					icon={ help }
					label={ __( 'FAQ', 'plain-faq' ) }
					instructions={ __(
						'Add questions your visitors ask. Each one opens to show its answer.',
						'plain-faq'
					) }
				>
					<Button
						__next40pxDefaultSize
						variant="primary"
						onClick={ addItem }
					>
						{ __( 'Add the first question', 'plain-faq' ) }
					</Button>
				</Placeholder>
			</div>
		);
	}

	return (
		<div { ...blockProps }>
			{ inspector }
			{ items.map( ( item, index ) => (
				<div
					key={ item.id || index }
					className="wp-block-plain-faq-faq__item is-editing"
				>
					<div className="wp-block-plain-faq-faq__item-tools">
						<Button
							size="small"
							icon={ arrowUp }
							label={ __( 'Move up', 'plain-faq' ) }
							// aria-disabled rather than disabled: the button
							// stays in the tab order so keyboard focus is not
							// lost after moving an item to the top. Works in
							// every supported WordPress version, unlike the
							// newer accessibleWhenDisabled prop.
							aria-disabled={ index === 0 }
							onClick={ () => moveItem( index, index - 1 ) }
						/>
						<Button
							size="small"
							icon={ arrowDown }
							label={ __( 'Move down', 'plain-faq' ) }
							aria-disabled={ index === items.length - 1 }
							onClick={ () => moveItem( index, index + 1 ) }
						/>
						<Button
							size="small"
							icon={ trash }
							label={ __( 'Remove question', 'plain-faq' ) }
							isDestructive
							onClick={ () => removeItem( index ) }
						/>
					</div>
					<RichText
						tagName="div"
						className="wp-block-plain-faq-faq__question"
						aria-label={ sprintf(
							/* translators: %d: position of the question in the list. */
							__( 'Question %d', 'plain-faq' ),
							index + 1
						) }
						placeholder={ __( 'Question', 'plain-faq' ) }
						value={ item.question }
						allowedFormats={ [
							'core/bold',
							'core/italic',
							'core/code',
						] }
						disableLineBreaks
						onChange={ ( value ) =>
							updateItem( index, 'question', value )
						}
					/>
					<RichText
						tagName="div"
						className="wp-block-plain-faq-faq__answer"
						aria-label={ sprintf(
							/* translators: %d: position of the question in the list. */
							__( 'Answer %d', 'plain-faq' ),
							index + 1
						) }
						placeholder={ __( 'Answer', 'plain-faq' ) }
						value={ item.answer }
						onChange={ ( value ) =>
							updateItem( index, 'answer', value )
						}
					/>
				</div>
			) ) }
			<Button
				__next40pxDefaultSize
				variant="secondary"
				icon={ plus }
				onClick={ addItem }
				className="wp-block-plain-faq-faq__add"
			>
				{ __( 'Add question', 'plain-faq' ) }
			</Button>
			<p className="wp-block-plain-faq-faq__note">
				{ __(
					'Questions without an answer are not shown on the site.',
					'plain-faq'
				) }
			</p>
		</div>
	);
}
