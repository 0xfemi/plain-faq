/**
 * Registers the FAQ block in the editor.
 *
 * Settings that WordPress needs on the server too (attributes, supports,
 * assets) live in block.json. Only the editor UI is defined here.
 */
import { registerBlockType } from '@wordpress/blocks';

import './style.scss';
import Edit from './edit';
import metadata from './block.json';

registerBlockType( metadata.name, {
	edit: Edit,
	// Dynamic block: post content stores attributes only, and render.php
	// builds the HTML on each request. Nothing to save means no block
	// validation errors and no deprecations when the markup changes.
	save: () => null,
} );
