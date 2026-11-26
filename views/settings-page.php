<?php
/**
 * Settings page template.
 *
 * @package ShabanCodLimits
 */

defined( 'ABSPATH' ) || exit;

/**
 * Output the settings page.
 *
 * @param array $data Page data: settings, symbol, gateways, categories, saved.
 */
function shaban_cod_limits_render_settings_page( $data ) {
	$s          = $data['settings'];
	$symbol     = $data['symbol'];
	$gateways   = $data['gateways'];
	$categories = $data['categories'];
	$saved      = $data['saved'];
	$support    = $data['support'];
	$opt        = SHABAN_COD_LIMITS_OPTION;
	$name       = function ( $key ) use ( $opt ) {
		return $opt . '[' . $key . ']';
	};
	?>
<div class="wrap scl-wrap" id="scl-app">
	<h1 class="screen-reader-text"><?php esc_html_e( 'Shaban COD Limits', 'shaban-cod-limits' ); ?></h1>
	<hr class="wp-header-end">

	<?php if ( $saved ) : ?>
		<div class="scl-toast" role="status"><?php esc_html_e( 'Settings saved', 'shaban-cod-limits' ); ?></div>
	<?php endif; ?>

	<form method="post" action="options.php" id="scl-form">
		<?php settings_fields( 'shaban_cod_limits_group' ); ?>

		<header class="scl-head">
			<div class="scl-brand">
				<span class="scl-mark" aria-hidden="true">
					<svg viewBox="0 0 32 32" width="26" height="26"><circle cx="16" cy="16" r="12" fill="none" stroke="currentColor" stroke-width="2.6"/><path d="M8.5 23.5 23.5 8.5" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/></svg>
				</span>
				<div>
					<h2><?php esc_html_e( 'Shaban COD Limits', 'shaban-cod-limits' ); ?></h2>
					<p><?php esc_html_e( 'Choose when Cash on delivery is available at checkout.', 'shaban-cod-limits' ); ?></p>
				</div>
			</div>

			<label class="scl-switch">
				<input type="hidden" name="<?php echo esc_attr( $name( 'enabled' ) ); ?>" value="no">
				<input type="checkbox" id="scl-enabled" name="<?php echo esc_attr( $name( 'enabled' ) ); ?>" value="yes" <?php checked( $s['enabled'], 'yes' ); ?>>
				<span class="scl-switch-track" aria-hidden="true"></span>
				<span class="scl-switch-text" id="scl-enabled-text"><?php echo 'yes' === $s['enabled'] ? esc_html__( 'Active', 'shaban-cod-limits' ) : esc_html__( 'Paused', 'shaban-cod-limits' ); ?></span>
			</label>
		</header>

		<section class="scl-hero" aria-labelledby="scl-rule-title">
			<h3 id="scl-rule-title" class="screen-reader-text"><?php esc_html_e( 'Rule', 'shaban-cod-limits' ); ?></h3>

			<p class="scl-sentence">
				<?php esc_html_e( 'Hide', 'shaban-cod-limits' ); ?>
				<span id="scl-gw-label"><?php esc_html_e( 'cash on delivery', 'shaban-cod-limits' ); ?></span>
				<?php esc_html_e( 'when the order value is', 'shaban-cod-limits' ); ?>
				<span class="scl-op" role="radiogroup" aria-label="<?php esc_attr_e( 'Comparison', 'shaban-cod-limits' ); ?>">
					<label>
						<input type="radio" name="<?php echo esc_attr( $name( 'operator' ) ); ?>" value="above" <?php checked( $s['operator'], 'above' ); ?>>
						<span><?php esc_html_e( 'above', 'shaban-cod-limits' ); ?></span>
					</label>
					<label>
						<input type="radio" name="<?php echo esc_attr( $name( 'operator' ) ); ?>" value="at_least" <?php checked( $s['operator'], 'at_least' ); ?>>
						<span><?php esc_html_e( 'at or above', 'shaban-cod-limits' ); ?></span>
					</label>
				</span>
				<label class="screen-reader-text" for="scl-limit"><?php esc_html_e( 'Limit amount', 'shaban-cod-limits' ); ?></label>
				<span class="scl-money">
					<span class="scl-cur" aria-hidden="true"><?php echo esc_html( $symbol ); ?></span>
					<input type="number" id="scl-limit" name="<?php echo esc_attr( $name( 'limit' ) ); ?>" value="<?php echo esc_attr( $s['limit'] ); ?>" placeholder="<?php esc_attr_e( 'amount', 'shaban-cod-limits' ); ?>" min="0" step="any" inputmode="decimal">
				</span>
			</p>

			<fieldset class="scl-seg">
				<legend><?php esc_html_e( 'Count the order value as', 'shaban-cod-limits' ); ?></legend>
				<label>
					<input type="radio" name="<?php echo esc_attr( $name( 'basis' ) ); ?>" value="total" <?php checked( $s['basis'], 'total' ); ?>>
					<span><?php esc_html_e( 'Cart total', 'shaban-cod-limits' ); ?><small><?php esc_html_e( 'With shipping, tax and fees', 'shaban-cod-limits' ); ?></small></span>
				</label>
				<label>
					<input type="radio" name="<?php echo esc_attr( $name( 'basis' ) ); ?>" value="subtotal" <?php checked( $s['basis'], 'subtotal' ); ?>>
					<span><?php esc_html_e( 'Products only', 'shaban-cod-limits' ); ?><small><?php esc_html_e( 'After discounts, before shipping and tax', 'shaban-cod-limits' ); ?></small></span>
				</label>
			</fieldset>

			<p class="scl-hero-note" id="scl-limit-note" <?php echo 'all' === $s['scope'] ? 'hidden' : ''; ?>>
				<?php esc_html_e( 'Only the chosen products are counted here, so shipping and fees are left out. Set the amount to 0 to hide the payment method whenever one of them is in the cart.', 'shaban-cod-limits' ); ?>
			</p>

			<p class="scl-setup" id="scl-setup" <?php echo '' === $s['limit'] ? '' : 'hidden'; ?>>
				<strong><?php esc_html_e( 'Set your limit to get started.', 'shaban-cod-limits' ); ?></strong>
				<?php esc_html_e( 'Nothing is restricted until you enter an amount above and save.', 'shaban-cod-limits' ); ?>
			</p>
		</section>

		<div class="scl-grid">
			<div class="scl-main">
				<div class="scl-sheet">

					<section class="scl-row">
						<div class="scl-row-head">
							<h3><?php esc_html_e( 'Applies to', 'shaban-cod-limits' ); ?></h3>
							<p><?php esc_html_e( 'Limit every order, or only orders with certain products.', 'shaban-cod-limits' ); ?></p>
						</div>
						<div class="scl-row-body">
							<fieldset class="scl-tiles">
								<legend class="screen-reader-text"><?php esc_html_e( 'Applies to', 'shaban-cod-limits' ); ?></legend>
								<label class="scl-tile">
									<input type="radio" name="<?php echo esc_attr( $name( 'scope' ) ); ?>" value="all" <?php checked( $s['scope'], 'all' ); ?>>
									<span class="scl-tile-body"><strong><?php esc_html_e( 'Whole store', 'shaban-cod-limits' ); ?></strong><small><?php esc_html_e( 'Every order is checked', 'shaban-cod-limits' ); ?></small></span>
								</label>
								<label class="scl-tile">
									<input type="radio" name="<?php echo esc_attr( $name( 'scope' ) ); ?>" value="include" <?php checked( $s['scope'], 'include' ); ?>>
									<span class="scl-tile-body"><strong><?php esc_html_e( 'Selected products', 'shaban-cod-limits' ); ?></strong><small><?php esc_html_e( 'Only the ones you pick', 'shaban-cod-limits' ); ?></small></span>
								</label>
								<label class="scl-tile">
									<input type="radio" name="<?php echo esc_attr( $name( 'scope' ) ); ?>" value="exclude" <?php checked( $s['scope'], 'exclude' ); ?>>
									<span class="scl-tile-body"><strong><?php esc_html_e( 'All except selected', 'shaban-cod-limits' ); ?></strong><small><?php esc_html_e( 'Skip the ones you pick', 'shaban-cod-limits' ); ?></small></span>
								</label>
							</fieldset>

							<div class="scl-pickers" id="scl-pickers" <?php echo 'all' === $s['scope'] ? 'hidden' : ''; ?>>
								<div class="scl-field">
									<label for="scl-products"><?php esc_html_e( 'Products', 'shaban-cod-limits' ); ?></label>
									<select id="scl-products" class="wc-product-search" multiple="multiple" style="width:100%;" name="<?php echo esc_attr( $opt ); ?>[products][]" data-placeholder="<?php esc_attr_e( 'Search for a product…', 'shaban-cod-limits' ); ?>" data-action="woocommerce_json_search_products_and_variations">
										<?php
										foreach ( $s['products'] as $product_id ) {
											$product = wc_get_product( $product_id );
											if ( $product ) {
												printf(
													'<option value="%d" selected="selected">%s</option>',
													(int) $product_id,
													wp_kses_post( $product->get_formatted_name() )
												);
											}
										}
										?>
									</select>
								</div>
								<div class="scl-field">
									<label for="scl-cats"><?php esc_html_e( 'Categories', 'shaban-cod-limits' ); ?></label>
									<select id="scl-cats" class="wc-enhanced-select" multiple="multiple" style="width:100%;" name="<?php echo esc_attr( $opt ); ?>[categories][]" data-placeholder="<?php esc_attr_e( 'Choose categories…', 'shaban-cod-limits' ); ?>">
										<?php foreach ( $categories as $term_id => $label ) : ?>
											<option value="<?php echo esc_attr( $term_id ); ?>" <?php selected( in_array( (int) $term_id, $s['categories'], true ) ); ?>><?php echo esc_html( $label ); ?></option>
										<?php endforeach; ?>
									</select>
									<p class="scl-hint"><?php esc_html_e( 'Pick products, categories, or both. Subcategories are included automatically.', 'shaban-cod-limits' ); ?></p>
								</div>
							</div>
						</div>
					</section>

					<section class="scl-row">
						<div class="scl-row-head">
							<h3><?php esc_html_e( 'Payment methods to hide', 'shaban-cod-limits' ); ?></h3>
							<p><?php esc_html_e( 'Cash on delivery is ready-selected. Add others if your store uses a custom COD method.', 'shaban-cod-limits' ); ?></p>
						</div>
						<div class="scl-row-body">
							<ul class="scl-gws">
								<?php foreach ( $gateways as $gateway_id => $gateway ) : ?>
									<?php
									$gateway_title = $gateway->get_method_title() ? $gateway->get_method_title() : $gateway->get_title();
									$gateway_on    = 'yes' === $gateway->enabled;
									?>
									<li>
										<label>
											<input type="checkbox" class="scl-gw-check" name="<?php echo esc_attr( $opt ); ?>[gateways][]" value="<?php echo esc_attr( $gateway_id ); ?>" data-title="<?php echo esc_attr( wp_strip_all_tags( $gateway_title ) ); ?>" <?php checked( in_array( (string) $gateway_id, $s['gateways'], true ) ); ?>>
											<span class="scl-gw-name"><?php echo esc_html( wp_strip_all_tags( $gateway_title ) ); ?></span>
											<code><?php echo esc_html( $gateway_id ); ?></code>
											<span class="scl-pill <?php echo $gateway_on ? 'is-on' : ''; ?>"><?php echo $gateway_on ? esc_html__( 'Enabled', 'shaban-cod-limits' ) : esc_html__( 'Turned off in WooCommerce', 'shaban-cod-limits' ); ?></span>
										</label>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>
					</section>

					<section class="scl-row">
						<div class="scl-row-head">
							<h3><?php esc_html_e( 'Message to customers', 'shaban-cod-limits' ); ?></h3>
							<p><?php esc_html_e( 'Explain why the payment method is missing.', 'shaban-cod-limits' ); ?></p>
						</div>
						<div class="scl-row-body">
							<label class="scl-check">
								<input type="hidden" name="<?php echo esc_attr( $name( 'show_notice' ) ); ?>" value="no">
								<input type="checkbox" id="scl-show-notice" name="<?php echo esc_attr( $name( 'show_notice' ) ); ?>" value="yes" <?php checked( $s['show_notice'], 'yes' ); ?>>
								<span><?php esc_html_e( 'Show a message at checkout when the payment method is hidden', 'shaban-cod-limits' ); ?></span>
							</label>
							<div class="scl-field" id="scl-notice-field">
								<label for="scl-notice" class="screen-reader-text"><?php esc_html_e( 'Message', 'shaban-cod-limits' ); ?></label>
								<textarea id="scl-notice" name="<?php echo esc_attr( $name( 'notice' ) ); ?>" rows="3" maxlength="300"><?php echo esc_textarea( $s['notice'] ); ?></textarea>
								<p class="scl-hint"><?php esc_html_e( 'Type {limit} to insert the amount. Bold and italic tags work. The message appears on the classic checkout and the pay-for-order page; with the block checkout the payment method is still hidden, but no message is shown.', 'shaban-cod-limits' ); ?></p>
							</div>
						</div>
					</section>

				</div>
			</div>

			<aside class="scl-side">
				<div class="scl-panel scl-summary-panel">
					<h3><?php esc_html_e( 'What this rule does', 'shaban-cod-limits' ); ?></h3>
					<p id="scl-summary"></p>
					<p class="scl-warn" id="scl-warn" hidden></p>
				</div>

				<div class="scl-panel">
					<h3><?php esc_html_e( 'Try an order', 'shaban-cod-limits' ); ?></h3>
					<label for="scl-test" id="scl-test-label" class="scl-test-label"><?php esc_html_e( 'Order value', 'shaban-cod-limits' ); ?></label>
					<div class="scl-money scl-money-sm">
						<span class="scl-cur" aria-hidden="true"><?php echo esc_html( $symbol ); ?></span>
						<input type="number" id="scl-test" min="0" step="any" inputmode="decimal" value="">
					</div>

					<div class="scl-mock" aria-live="polite">
						<div class="scl-mock-row"><span class="scl-radio is-on"></span><span><?php esc_html_e( 'Online payment', 'shaban-cod-limits' ); ?></span></div>
						<div class="scl-mock-row" id="scl-mock-cod"><span class="scl-radio"></span><span id="scl-mock-cod-name"><?php esc_html_e( 'Cash on delivery', 'shaban-cod-limits' ); ?></span></div>
						<div class="scl-mock-note" id="scl-mock-note" hidden></div>
					</div>
					<p class="scl-verdict" id="scl-verdict"></p>
				</div>
			</aside>
		</div>

		<div class="scl-savebar">
			<span class="scl-dirty" id="scl-dirty"><?php esc_html_e( 'All changes saved', 'shaban-cod-limits' ); ?></span>
			<?php submit_button( __( 'Save changes', 'shaban-cod-limits' ), 'primary', 'submit', false ); ?>
		</div>
	</form>

	<section class="scl-support" id="scl-support" aria-labelledby="scl-support-title">
		<div class="scl-support-head">
			<h3 id="scl-support-title"><?php esc_html_e( 'Need help?', 'shaban-cod-limits' ); ?></h3>
			<p><?php esc_html_e( 'If the plugin is not working the way you expect, tell us what is happening and we will reply to your email address.', 'shaban-cod-limits' ); ?></p>
		</div>

		<?php if ( ! empty( $support['flash'] ) ) : ?>
			<div class="scl-flash <?php echo 'ok' === $support['flash']['type'] ? 'is-ok' : 'is-error'; ?>" role="status">
				<?php echo esc_html( $support['flash']['text'] ); ?>
			</div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="scl-support-form">
			<input type="hidden" name="action" value="shaban_cod_limits_support">
			<?php wp_nonce_field( 'shaban_cod_limits_support', 'shaban_cod_limits_support_nonce' ); ?>

			<div class="scl-support-grid">
				<div class="scl-field">
					<label for="scl-support-name"><?php esc_html_e( 'Your name', 'shaban-cod-limits' ); ?></label>
					<input type="text" id="scl-support-name" name="scl_name" value="<?php echo esc_attr( $support['name'] ); ?>" maxlength="100" autocomplete="name">
				</div>
				<div class="scl-field">
					<label for="scl-support-email"><?php esc_html_e( 'Your email', 'shaban-cod-limits' ); ?></label>
					<input type="email" id="scl-support-email" name="scl_email" value="<?php echo esc_attr( $support['email'] ); ?>" maxlength="100" required autocomplete="email">
				</div>
				<div class="scl-field scl-span">
					<label for="scl-support-topic"><?php esc_html_e( 'What is the problem?', 'shaban-cod-limits' ); ?></label>
					<select id="scl-support-topic" name="scl_topic">
						<?php foreach ( $support['topics'] as $topic_key => $topic_label ) : ?>
							<option value="<?php echo esc_attr( $topic_key ); ?>"><?php echo esc_html( $topic_label ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="scl-field scl-span">
					<label for="scl-support-message"><?php esc_html_e( 'Message', 'shaban-cod-limits' ); ?></label>
					<textarea id="scl-support-message" name="scl_message" rows="5" minlength="10" maxlength="5000" required placeholder="<?php esc_attr_e( 'What did you expect, and what happened instead?', 'shaban-cod-limits' ); ?>"></textarea>
				</div>
			</div>

			<label class="scl-check">
				<input type="checkbox" name="scl_diagnostics" value="yes">
				<span><?php esc_html_e( 'Include technical details to help us find the problem (optional)', 'shaban-cod-limits' ); ?></span>
			</label>
			<details class="scl-details">
				<summary><?php esc_html_e( 'What would be included?', 'shaban-cod-limits' ); ?></summary>
				<ul>
					<?php foreach ( $support['details'] as $detail ) : ?>
						<li><?php echo esc_html( $detail ); ?></li>
					<?php endforeach; ?>
				</ul>
			</details>

			<p class="scl-hint">
				<?php esc_html_e( 'Nothing is sent until you click the button. Your name, email address and message are emailed to the plugin developer from your own website.', 'shaban-cod-limits' ); ?>
			</p>

			<div class="scl-support-actions">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Send message', 'shaban-cod-limits' ); ?></button>
				<span class="scl-direct">
					<?php esc_html_e( 'Or email us directly:', 'shaban-cod-limits' ); ?>
					<a href="<?php echo esc_url( 'mailto:' . $support['contact'] ); ?>"><?php echo esc_html( $support['contact'] ); ?></a>
				</span>
			</div>
		</form>
	</section>

	<p class="scl-foot">Shaban COD Limits <?php echo esc_html( SHABAN_COD_LIMITS_VERSION ); ?></p>
</div>
	<?php
}
