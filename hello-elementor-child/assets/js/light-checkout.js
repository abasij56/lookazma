/**
 * Move WooCommerce checkout notices under .lk-checkout-page__title.
 */
(function ($) {
	'use strict';

	var SELECTOR_TARGET = '.lk-checkout-page > .lk-checkout-notices';
	var SELECTOR_TITLE = '.lk-checkout-page__title';
	var SELECTOR_NOTICE =
		'.woocommerce-NoticeGroup, .woocommerce-NoticeGroup-checkout, .woocommerce-NoticeGroup-updateOrderReview, form.checkout > .woocommerce-error, form.checkout > .woocommerce-message, form.checkout > .woocommerce-info, .lk-checkout-panel .woocommerce-error, .lk-checkout-panel .woocommerce-message, .lk-checkout-panel .woocommerce-info';

	function ensureTarget() {
		var $target = $(SELECTOR_TARGET);
		if ($target.length) {
			return $target.first();
		}
		var $title = $(SELECTOR_TITLE).first();
		if (!$title.length) {
			return $();
		}
		$target = $('<div class="woocommerce-notices-wrapper lk-checkout-notices"></div>');
		$title.after($target);
		return $target;
	}

	function moveNotices() {
		var $target = ensureTarget();
		if (!$target.length) {
			return;
		}

		var $notices = $(SELECTOR_NOTICE).filter(function () {
			return !$(this).closest(SELECTOR_TARGET).length;
		});

		if (!$notices.length) {
			return;
		}

		$target.empty();
		$notices.each(function () {
			$target.append($(this));
		});
	}

	function scheduleMove() {
		window.requestAnimationFrame(function () {
			moveNotices();
			window.setTimeout(moveNotices, 0);
			window.setTimeout(moveNotices, 50);
		});
	}

	$(function () {
		moveNotices();

		$(document.body).on(
			'checkout_error updated_checkout applied_coupon_in_checkout removed_coupon_in_checkout',
			scheduleMove
		);

		var panel = document.querySelector('.lk-checkout-panel');
		if (panel && typeof MutationObserver === 'function') {
			var observer = new MutationObserver(scheduleMove);
			observer.observe(panel, { childList: true, subtree: true });
		}
	});
})(jQuery);
