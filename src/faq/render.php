<?php
/**
 * Front-end markup for the FAQ block.
 *
 * This file is the only place the block's HTML is defined. The editor saves
 * nothing but attributes (save() returns null), so a change here reaches
 * every existing FAQ on the site without block validation errors.
 *
 * @package PlainFAQ
 *
 * @var array    $attributes Block attributes, defaults already applied.
 * @var string   $content    Unused: the block has no inner blocks.
 * @var WP_Block $block      The block instance.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$plain_faq_items = plain_faq_prepare_items( $attributes['items'] ?? array() );

if ( empty( $plain_faq_items ) ) {
	return;
}

$plain_faq_heading = plain_faq_heading_tag( $attributes['headingLevel'] ?? 3 );

// Structured data is printed once, in the footer: see plain_faq_print_schema().
if ( ! empty( $attributes['schema'] ) && plain_faq_should_collect_schema() ) {
	plain_faq_schema_items( $plain_faq_items );
}

// A shared name makes the browser close the other items when one opens.
// Browsers without support ignore it and let several stay open.
$plain_faq_group = ! empty( $attributes['exclusive'] ) ? wp_unique_id( 'plain-faq-' ) : '';
?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core. ?>>
	<?php foreach ( $plain_faq_items as $plain_faq_index => $plain_faq_item ) : ?>
		<details class="wp-block-plain-faq-faq__item"<?php echo $plain_faq_group ? ' name="' . esc_attr( $plain_faq_group ) . '"' : ''; ?><?php echo ( 0 === $plain_faq_index && ! empty( $attributes['openFirst'] ) ) ? ' open' : ''; ?>>
			<summary class="wp-block-plain-faq-faq__question">
				<?php if ( $plain_faq_heading ) : ?>
					<<?php echo esc_html( $plain_faq_heading ); ?> class="wp-block-plain-faq-faq__heading"><?php echo wp_kses( $plain_faq_item['question'], plain_faq_allowed_question_html() ); ?></<?php echo esc_html( $plain_faq_heading ); ?>>
				<?php else : ?>
					<span class="wp-block-plain-faq-faq__heading"><?php echo wp_kses( $plain_faq_item['question'], plain_faq_allowed_question_html() ); ?></span>
				<?php endif; ?>
			</summary>
			<div class="wp-block-plain-faq-faq__answer">
				<p><?php echo wp_kses_post( $plain_faq_item['answer'] ); ?></p>
			</div>
		</details>
	<?php endforeach; ?>
</div>
