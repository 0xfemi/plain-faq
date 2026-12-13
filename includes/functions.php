<?php
/**
 * Helpers used by the block's render.php.
 *
 * Kept out of render.php because that file is included once per block
 * instance: defining functions there would fatal on the second FAQ block
 * on a page. Everything here is a pure function, so it is easy to test.
 *
 * @package PlainFAQ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Inline markup allowed in a question.
 *
 * Questions sit inside <summary>, which is the click target that opens the
 * answer. Links there would compete with that click, so they are not allowed.
 *
 * @return array<string, array> Allowed tags for wp_kses().
 */
function plain_faq_allowed_question_html() {
	return array(
		'strong' => array(),
		'em'     => array(),
		'code'   => array(),
	);
}

/**
 * Cleans the stored items and drops any that are not complete.
 *
 * Attributes live in post content, where anyone who can edit the post can
 * change them by hand. They are therefore treated as untrusted on every
 * render, not only when they were saved.
 *
 * @param mixed $items The `items` attribute.
 * @return array<int, array{question: string, answer: string}> Items ready to print.
 */
function plain_faq_prepare_items( $items ) {
	if ( ! is_array( $items ) ) {
		return array();
	}

	$prepared = array();

	foreach ( $items as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}

		$question = isset( $item['question'] ) && is_string( $item['question'] )
			? trim( wp_kses( $item['question'], plain_faq_allowed_question_html() ) )
			: '';
		$answer   = isset( $item['answer'] ) && is_string( $item['answer'] )
			? trim( wp_kses_post( $item['answer'] ) )
			: '';

		// A question with no answer opens onto nothing. Skip half-written items.
		if ( '' === wp_strip_all_tags( $question ) || '' === wp_strip_all_tags( $answer ) ) {
			continue;
		}

		$prepared[] = array(
			'question' => $question,
			'answer'   => $answer,
		);
	}

	return $prepared;
}

/**
 * Maps the headingLevel attribute to a tag name.
 *
 * @param mixed $level 0 for no heading, or 2 to 6.
 * @return string Tag name such as 'h3', or '' for no heading.
 */
function plain_faq_heading_tag( $level ) {
	$level = (int) $level;

	return ( $level >= 2 && $level <= 6 ) ? 'h' . $level : '';
}
