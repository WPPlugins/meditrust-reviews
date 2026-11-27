/* global jQuery, meditrustAjax */
(function ($) {
	'use strict';

	function toast(type, text) {
		var $t = $('<div id="meditrust-toast"></div>').addClass('meditrust-toast-' + type).text(text);
		$('body').append($t);
		setTimeout(function () {
			$t.fadeOut(function () { $(this).remove(); });
		}, 3000);
	}

	$(function () {
		var $form = $('#meditrust-token-form');
		var $button = $form.find('button[type="submit"]');
		var originalText = $button.text();

		$form.on('submit', function (e) {
			e.preventDefault();
			$('#meditrust-api-response').empty();
			$button.prop('disabled', true).text(meditrustAjax.wait).append('<span class="spinner is-active"></span>');

			$.post(meditrustAjax.ajax_url, {
				action: 'meditrust_save_token',
				token: $('#meditrust_private_key').val(),
				nonce: meditrustAjax.nonce
			}).done(function (response) {
				if (response && response.success) {
					toast('success', meditrustAjax.success);
					$('#meditrust-status').text('✅ ' + meditrustAjax.connected);
					window.location.reload();
					return;
				}
				toast('error', meditrustAjax.error);
				$button.prop('disabled', false).text(originalText);
				// The message is filtered on the server with wp_kses_post().
				var message = response && response.data && response.data.message ? response.data.message : $('<p/>').text(meditrustAjax.error).prop('outerHTML');
				$('#meditrust-api-response').html('<div class="notice notice-error">' + message + '</div>');
			}).fail(function () {
				$button.prop('disabled', false).text(originalText);
				$('#meditrust-api-response').html($('<div class="notice notice-error"><p></p></div>').find('p').text(meditrustAjax.error).end());
				toast('error', meditrustAjax.error);
			});
		});

		$('#meditrust-change-key').on('click', function () {
			var $c = $('#meditrust-form-container');
			$c.prop('hidden', !$c.prop('hidden'));
		});

		if (new URLSearchParams(window.location.search).get('settings-updated') === 'true') {
			toast('success', '✅ ' + meditrustAjax.saved);
		}

		var $builder = $('#meditrust-reviews-widget-builder');
		if (!$builder.length) {
			return;
		}

		var token = $builder.attr('data-token') || '';
		var $nb = $('#meditrust_reviews_nb');
		var $lang = $('#meditrust_reviews_lang');
		var $code = $('#meditrust-reviews-code');
		var $preview = $('#meditrust-reviews-preview');

		function buildSnippet() {
			var src = meditrustAjax.widget_url + '?privateKey=' + encodeURIComponent(token);
			var nbVal = parseInt($nb.val(), 10);
			if (!isNaN(nbVal) && nbVal > 0) {
				src += '&nb=' + Math.min(nbVal, 50);
			}
			if ($lang.val()) {
				src += '&lang=' + encodeURIComponent($lang.val());
			}
			$code.text('<div id="reviewsWidgetWrapper"> <div id="reviewsWidget"></div> </div>\n<script src="' + src + '"></script>');

			if (!token) {
				return;
			}
			$preview.empty().append('<div id="reviewsWidgetWrapper"><div id="reviewsWidget"></div></div>');
			var script = document.createElement('script');
			script.src = src;
			$preview[0].appendChild(script);
		}

		$nb.on('input', buildSnippet);
		$lang.on('change', buildSnippet);
		$('#meditrust-copy-code').on('click', function () {
			if (navigator.clipboard) {
				navigator.clipboard.writeText($code.text()).then(function () {
					toast('success', '✅ ' + meditrustAjax.copied);
				});
			}
		});
		buildSnippet();
	});
})(jQuery);
