/* Shaban COD Limits – admin dashboard */
(function ($) {
	'use strict';

	var d = window.shabanCodLimitsData || {};
	var $form = $('#scl-form');

	if (!$form.length) {
		return;
	}

	var nf;
	try {
		nf = new Intl.NumberFormat(d.locale || undefined, { maximumFractionDigits: 2 });
	} catch (e) {
		nf = new Intl.NumberFormat(undefined, { maximumFractionDigits: 2 });
	}

	// Translated string with {placeholder} substitution.
	function t(key, vars) {
		var str = (d.i18n && d.i18n[key]) || key;
		$.each(vars || {}, function (name, value) {
			str = str.split('{' + name + '}').join(value);
		});
		return str;
	}

	function money(n) {
		return (d.symbol || '') + nf.format(n);
	}

	function esc(str) {
		return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
	}

	// Escape everything except plain <b>, <strong> and <em>.
	function safe(str) {
		return esc(str).replace(/&lt;(\/?)(b|strong|em)&gt;/gi, '<$1$2>');
	}

	function cap(str) {
		return str.charAt(0).toUpperCase() + str.slice(1);
	}

	function selectedGateways() {
		return $form.find('.scl-gw-check:checked').map(function () {
			return { id: this.value, title: $(this).data('title') };
		}).get();
	}

	function read() {
		return {
			enabled: $('#scl-enabled').is(':checked'),
			op: $form.find('input[name$="[operator]"]:checked').val(),
			limit: isNaN(parseFloat($('#scl-limit').val())) ? null : Math.max(0, parseFloat($('#scl-limit').val())),
			basis: $form.find('input[name$="[basis]"]:checked').val(),
			scope: $form.find('input[name$="[scope]"]:checked').val(),
			products: ($('#scl-products').val() || []).length,
			cats: ($('#scl-cats').val() || []).length,
			showNotice: $('#scl-show-notice').is(':checked'),
			notice: $('#scl-notice').val() || ''
		};
	}

	function gatewayLabel(gws) {
		if (gws.length === 1) {
			return gws[0].id === 'cod' ? t('cod') : gws[0].title;
		}
		return gws.length > 1 ? t('selectedMethods') : t('nothing');
	}

	function summary(s, gws) {
		var gw = gatewayLabel(gws);

		if (!gws.length) {
			return t('chooseMethod');
		}
		if (s.limit === null) {
			return t('setLimit');
		}
		if (!s.enabled) {
			return t('pausedSummary', { gw: gw });
		}

		var cmp = s.op === 'above' ? t('above') : t('atLeast');

		if (s.scope === 'all') {
			return t('sumAll', {
				gw: gw,
				basis: s.basis === 'total' ? t('basisTotal') : t('basisSub'),
				cmp: cmp,
				amount: money(s.limit)
			});
		}

		if (s.limit <= 0) {
			return t(s.scope === 'include' ? 'sumAnyInclude' : 'sumAnyExclude', { gw: gw });
		}

		return t('sumWho', {
			gw: gw,
			who: s.scope === 'include' ? t('whoInclude') : t('whoExclude'),
			cmp: cmp,
			amount: money(s.limit)
		});
	}

	function isBlocked(s, value) {
		if (!s.enabled || s.limit === null) {
			return false;
		}
		if (s.scope !== 'all' && !s.products && !s.cats) {
			return false;
		}
		if (s.scope !== 'all' && s.limit <= 0) {
			return value > 0;
		}
		return s.op === 'above' ? value > s.limit : value >= s.limit;
	}

	function update() {
		var s = read();
		var gws = selectedGateways();
		var gw = gatewayLabel(gws);

		// Header switch + hero sentence.
		$('#scl-enabled-text').text(s.enabled ? t('active') : t('paused'));
		$('#scl-gw-label').text(gw);
		var limitText = String($('#scl-limit').val() || '');
		$('#scl-limit').css('width', Math.max(limitText ? 3 : 7, limitText.length + 1) + 'ch');
		$('#scl-setup').prop('hidden', s.limit !== null);

		// Scope-dependent bits.
		$('#scl-pickers').prop('hidden', s.scope === 'all');
		$('#scl-limit-note').prop('hidden', s.scope === 'all');

		// Summary + warnings.
		$('#scl-summary').text(summary(s, gws));

		var warn = '';
		if (s.scope !== 'all' && !s.products && !s.cats) {
			warn = t('warnEmpty');
		}
		$('#scl-warn').text(warn).prop('hidden', !warn);

		// Message field dims when the message is switched off.
		$('#scl-notice-field').toggleClass('is-dim', !s.showNotice);

		// Order tester.
		var val = parseFloat($('#scl-test').val());
		if (isNaN(val)) {
			val = 0;
		}

		var testLabel = t('lblOrder');
		if (s.scope === 'include') {
			testLabel = t('lblInclude');
		} else if (s.scope === 'exclude') {
			testLabel = t('lblExclude');
		}
		$('#scl-test-label').text(testLabel);
		$('#scl-mock-cod-name').text(gws.length === 1 ? gws[0].title : t('codName'));

		var blocked = gws.length > 0 && isBlocked(s, val);
		$('#scl-mock-cod').prop('hidden', blocked);

		var note = s.notice.split('{limit}').join(money(s.limit));
		$('#scl-mock-note').html(safe(note)).prop('hidden', !(blocked && s.showNotice));

		var $verdict = $('#scl-verdict');
		if (!gws.length) {
			$verdict.attr('class', 'scl-verdict').text('');
		} else if (blocked) {
			$verdict.attr('class', 'scl-verdict is-hidden').text(cap(t('hiddenFor', { gw: gw })));
		} else {
			$verdict.attr('class', 'scl-verdict is-shown').text(cap(t('availFor', { gw: gw })));
		}
	}

	// Start the tester just above the limit so the effect is visible straight away.
	var initial = read();
	$('#scl-test').val(initial.limit > 0 ? Math.round(initial.limit * 1.2) : 1000);

	$form.on('input change', 'input, select, textarea', update);
	update();

	// Unsaved-changes indicator (attached after select widgets finish initialising).
	setTimeout(function () {
		$form.on('input change', 'input, select, textarea', function () {
			if (this.id === 'scl-test') {
				return;
			}
			$('#scl-dirty').addClass('is-dirty').text(t('unsaved'));
		});
	}, 600);

	// Support form: stop double submits.
	$('#scl-support-form').on('submit', function () {
		$(this).find('button[type="submit"]').prop('disabled', true).text(t('sending'));
	});

	// "Settings saved" toast.
	var $toast = $('.scl-toast');
	if ($toast.length) {
		setTimeout(function () { $toast.addClass('is-in'); }, 100);
		setTimeout(function () { $toast.removeClass('is-in'); }, 3800);
		try {
			var url = new URL(window.location.href);
			url.searchParams.delete('settings-updated');
			window.history.replaceState({}, '', url.toString());
		} catch (e) { /* older browsers: ignore */ }
	}
})(jQuery);
