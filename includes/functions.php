<?php
/**
 * Helpers used by the block's render.php, and the structured data output.
 *
 * Kept out of render.php because that file is included once per block
 * instance: defining functions there would fatal on the second FAQ block
 * on a page.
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

/**
 * Whether FAQ items rendered now belong in this page's structured data.
 *
 * Only the post being viewed counts. A query loop on an archive page can
 * render other posts' FAQ blocks, and those answers do not belong to the
 * page at that URL.
 *
 * @return bool
 */
function plain_faq_should_collect_schema() {
	return is_singular() && get_the_ID() === get_queried_object_id();
}

/**
 * Collects items for the page's single FAQPage object, and returns them.
 *
 * Google expects one FAQPage per page, so every FAQ block on the page adds
 * to one list, printed once in the footer. Items are keyed by question so a
 * theme or plugin that renders the content twice does not double them.
 *
 * @param array $items Prepared items to add. Pass none to read the list.
 * @return array<int, array{question: string, answer: string}> All collected items.
 */
function plain_faq_schema_items( array $items = array() ) {
	static $collected = array();

	foreach ( $items as $item ) {
		$key = md5( wp_strip_all_tags( $item['question'] ) );

		if ( ! isset( $collected[ $key ] ) ) {
			$collected[ $key ] = $item;
		}
	}

	return array_values( $collected );
}

/**
 * Builds the FAQPage object.
 *
 * Questions are plain text. Answers keep the few tags Google documents as
 * supported in FAQ answers; everything else is removed.
 *
 * @param array $items Prepared items.
 * @return array<string, mixed> Schema.org FAQPage data, or an empty array.
 */
function plain_faq_build_schema( array $items ) {
	if ( empty( $items ) ) {
		return array();
	}

	$answer_html = array(
		'a'      => array( 'href' => array() ),
		'br'     => array(),
		'p'      => array(),
		'strong' => array(),
		'b'      => array(),
		'em'     => array(),
		'i'      => array(),
		'ul'     => array(),
		'ol'     => array(),
		'li'     => array(),
	);

	$entities = array();

	foreach ( $items as $item ) {
		$entities[] = array(
			'@type'          => 'Question',
			'name'           => html_entity_decode( wp_strip_all_tags( $item['question'] ), ENT_QUOTES, 'UTF-8' ),
			'acceptedAnswer' => array(
				'@type' => 'Answer',
				'text'  => wp_kses( $item['answer'], $answer_html ),
			),
		);
	}

	return array(
		'@context'   => 'https://schema.org',
		'@type'      => 'FAQPage',
		'mainEntity' => $entities,
	);
}

/**
 * Prints the collected FAQPage JSON-LD in the footer.
 *
 * @return void
 */
function plain_faq_print_schema() {
	$schema = plain_faq_build_schema( plain_faq_schema_items() );

	/**
	 * Filters the FAQPage data before it is printed.
	 *
	 * Return an empty array to print nothing, for example when an SEO plugin
	 * already builds FAQPage data for the site.
	 *
	 * @param array $schema FAQPage data, or an empty array.
	 */
	$schema = apply_filters( 'plain_faq_schema', $schema );

	if ( empty( $schema ) || ! is_array( $schema ) ) {
		return;
	}

	// JSON_HEX_TAG turns < and > into < and >, so answer HTML
	// cannot close the script element early.
	$json = wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG );

	if ( $json ) {
		wp_print_inline_script_tag( $json, array( 'type' => 'application/ld+json' ) );
	}
}
add_action( 'wp_footer', 'plain_faq_print_schema' );
