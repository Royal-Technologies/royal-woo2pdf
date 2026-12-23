(function ($) {
	'use strict';

	var cfg = window.rw2pAdmin || {};
	var i18n = cfg.i18n || {};
	var tabThemes = cfg.tabThemes || {
		generate: 'rw2p-theme-emerald',
		settings: 'rw2p-theme-royal',
		files: 'rw2p-theme-ocean',
		help: 'rw2p-theme-violet',
		changelog: 'rw2p-theme-dark',
		about: 'rw2p-theme-teal'
	};
	var allThemeClasses = 'rw2p-theme-emerald rw2p-theme-royal rw2p-theme-ocean rw2p-theme-violet rw2p-theme-dark rw2p-theme-teal';

	function escapeHtml(str) {
		return String(str == null ? '' : str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#39;');
	}

	/**
	 * Lightweight self-contained SweetAlert-style popup modal.
	 * Zero external CDN dependencies.
	 */
	function showSwal(opts) {
		opts = opts || {};
		var icon = opts.icon || 'success';
		var title = opts.title || '';
		var text = opts.text || '';
		var timer = opts.timer ? parseInt(opts.timer, 10) : 0;
		var showConfirm = opts.showConfirmButton !== false;
		var showCancel = !!opts.showCancelButton;
		var confirmText = opts.confirmText || i18n.ok || 'OK';
		var cancelText = opts.cancelText || i18n.cancel || 'Cancel';
		var isDanger = !!opts.isDanger;

		// Remove any existing modal first.
		$('.rw2p-swal-backdrop').remove();

		var iconSvg = '';
		if (icon === 'success') {
			iconSvg = '<svg viewBox="0 0 72 72" aria-hidden="true">' +
				'<circle class="rw2p-swal-circle" cx="36" cy="36" r="33"></circle>' +
				'<path class="rw2p-swal-check" d="M21 37l10 10 20-21"></path>' +
				'</svg>';
		} else if (icon === 'error') {
			iconSvg = '<svg viewBox="0 0 72 72" aria-hidden="true">' +
				'<circle class="rw2p-swal-circle" cx="36" cy="36" r="33"></circle>' +
				'<path class="rw2p-swal-cross" d="M25 25l22 22"></path>' +
				'<path class="rw2p-swal-cross" d="M47 25L25 47"></path>' +
				'</svg>';
		} else if (icon === 'warning') {
			iconSvg = '<svg viewBox="0 0 72 72" aria-hidden="true">' +
				'<circle class="rw2p-swal-circle" cx="36" cy="36" r="33"></circle>' +
				'<line class="rw2p-swal-bang" x1="36" y1="21" x2="36" y2="41"></line>' +
				'<circle cx="36" cy="51" r="2.8" fill="#d97706"></circle>' +
				'</svg>';
		}

		var html = '<div class="rw2p-swal-backdrop" role="dialog" aria-modal="true" aria-labelledby="rw2p-swal-title">';
		html += '<div class="rw2p-swal-modal">';
		if (iconSvg) {
			html += '<div class="rw2p-swal-icon rw2p-swal-icon-' + escapeHtml(icon) + '">' + iconSvg + '</div>';
		}
		if (title) {
			html += '<h3 class="rw2p-swal-title" id="rw2p-swal-title">' + escapeHtml(title) + '</h3>';
		}
		if (text) {
			html += '<p class="rw2p-swal-text">' + escapeHtml(text) + '</p>';
		}
		if (showConfirm || showCancel) {
			html += '<div class="rw2p-swal-actions">';
			if (showConfirm) {
				html += '<button type="button" class="rw2p-swal-btn ' + (isDanger ? 'rw2p-swal-btn-danger' : 'rw2p-swal-btn-confirm') + '" data-swal-action="confirm">' + escapeHtml(confirmText) + '</button>';
			}
			if (showCancel) {
				html += '<button type="button" class="rw2p-swal-btn rw2p-swal-btn-cancel" data-swal-action="cancel">' + escapeHtml(cancelText) + '</button>';
			}
			html += '</div>';
		}
		if (timer > 0) {
			html += '<div class="rw2p-swal-timer-wrap"><span class="rw2p-swal-timer-bar ' + (icon === 'error' ? 'is-error' : '') + '" style="animation-duration:' + timer + 'ms"></span></div>';
		}
		html += '</div></div>';

		var $backdrop = $(html).appendTo('body');
		var timerId = null;
		var closed = false;

		return new Promise(function (resolve) {
			function close(result) {
				if (closed) {
					return;
				}
				closed = true;
				if (timerId) {
					clearTimeout(timerId);
				}
				$(document).off('keydown.rw2pSwal');
				$backdrop.removeClass('is-open');
				setTimeout(function () {
					$backdrop.remove();
					resolve(result);
				}, 180);
			}

			requestAnimationFrame(function () {
				$backdrop.addClass('is-open');
				var $focusBtn = $backdrop.find('[data-swal-action="confirm"]');
				if ($focusBtn.length) {
					$focusBtn.trigger('focus');
				}
			});

			$backdrop.on('click', '[data-swal-action="confirm"]', function () {
				close({ isConfirmed: true, isDismissed: false });
			});
			$backdrop.on('click', '[data-swal-action="cancel"]', function () {
				close({ isConfirmed: false, isDismissed: true });
			});
			$backdrop.on('click', function (e) {
				if (e.target === $backdrop[0] && opts.allowOutsideClick !== false) {
					close({ isConfirmed: false, isDismissed: true });
				}
			});

			$(document).on('keydown.rw2pSwal', function (e) {
				if (e.key === 'Escape') {
					close({ isConfirmed: false, isDismissed: true });
				}
			});

			if (timer > 0) {
				timerId = setTimeout(function () {
					close({ isConfirmed: false, isDismissed: true, dismiss: 'timer' });
				}, timer);
			}
		});
	}

	/**
	 * Switch admin tab instantly on click without full page reload.
	 */
	function switchTab(slug, updateUrl) {
		var $panel = $('#rw2p-panel-' + slug);
		if (!$panel.length) {
			slug = 'generate';
			$panel = $('#rw2p-panel-generate');
		}

		$('.rw2p-tab').removeClass('rw2p-tab-active').attr('aria-selected', 'false');
		$('#rw2p-tab-btn-' + slug).addClass('rw2p-tab-active').attr('aria-selected', 'true');

		$('.rw2p-tab-panel').prop('hidden', true);
		$panel.prop('hidden', false);

		var theme = tabThemes[slug] || 'rw2p-theme-emerald';
		$('.rw2p-page-header').removeClass(allThemeClasses).addClass(theme);

		if (updateUrl && window.history && window.history.replaceState) {
			var baseUrl = cfg.pageUrl || window.location.href.split('?')[0] + '?page=royal-woo2pdf';
			var nextUrl = slug === 'generate' ? baseUrl : baseUrl + '&tab=' + encodeURIComponent(slug);
			window.history.replaceState({ rw2pTab: slug }, '', nextUrl);
		}
	}

	function updateFilesTabCount(count) {
		var label = (i18n.filesTabLabel || 'Files') + ' (' + count + ')';
		$('#rw2p-tab-btn-files .rw2p-tab-label').text(label);
	}

	function updateSummaryUI(summary) {
		if (!summary) {
			return;
		}
		if (typeof summary.product_count_h !== 'undefined') {
			$('#rw2p-kpi-products').text(summary.product_count_h);
		}
		if (summary.cat_mode_text) {
			$('#rw2p-kpi-cat-mode').text(summary.cat_mode_text);
		}
		if (summary.tpl_layout_text) {
			$('#rw2p-kpi-tpl-layout').text(summary.tpl_layout_text);
		}
		if (summary.paper_label) {
			$('#rw2p-kpi-paper').text(summary.paper_label);
		}
		if (summary.primary_color) {
			$('#rw2p-kpi-primary-dot').css('background', summary.primary_color);
		}
		if (summary.accent_color) {
			$('#rw2p-kpi-accent-dot').css('background', summary.accent_color);
		}

		var $sched = $('#rw2p-cron-scheduled');
		if (summary.next_scheduled) {
			$sched.find('.rw2p-cron-hint-text').text(summary.next_scheduled);
			$sched.prop('hidden', false);
		} else {
			$sched.prop('hidden', true);
		}

		var $deb = $('#rw2p-cron-debounced');
		if (summary.next_debounced) {
			$deb.find('.rw2p-cron-hint-text').text(summary.next_debounced);
			$deb.prop('hidden', false);
		} else {
			$deb.prop('hidden', true);
		}
	}

	function copyText(text, $btn) {
		var original = $btn ? $btn.find('span').last().text() : '';

		function done() {
			if (!$btn) {
				return;
			}
			var $label = $btn.find('span').last();
			if ($label.length) {
				$label.text(i18n.copied || 'Copied!');
			} else {
				original = $btn.text();
				$btn.text(i18n.copied || 'Copied!');
			}
			setTimeout(function () {
				if ($label.length) {
					$label.text(original);
				} else {
					$btn.text(original);
				}
			}, 1600);
		}

		if (navigator.clipboard && window.isSecureContext) {
			navigator.clipboard.writeText(text).then(done).catch(function () {
				fallbackCopy(text, done);
			});
		} else {
			fallbackCopy(text, done);
		}
	}

	function fallbackCopy(text, onDone) {
		var $temp = $('<textarea>').val(text).css({
			position: 'fixed',
			top: '-1000px',
			left: '-1000px'
		}).appendTo('body');
		$temp[0].select();
		try {
			document.execCommand('copy');
			onDone();
		} catch (e) {
			window.alert(i18n.copyFail || 'Please copy manually.');
		}
		$temp.remove();
	}

	$(function () {
		// Instant client-side tab switching (no page reload).
		$(document).on('click', '.rw2p-tab[data-tab-target], .rw2p-js-tab-link[data-tab-target]', function (e) {
			var target = $(this).attr('data-tab-target');
			if (!target) {
				return;
			}
			e.preventDefault();
			switchTab(target, true);
		});

		window.addEventListener('popstate', function () {
			var match = window.location.search.match(/[?&]tab=([a-z0-9_-]+)/i);
			var tab = match ? match[1] : 'generate';
			switchTab(tab, false);
		});

		// Fallback SweetAlert popup if redirected after non-AJAX options.php save.
		if (cfg.settingsUpdated) {
			showSwal({
				icon: 'success',
				title: i18n.settingsSaved || 'Settings Saved!',
				text: i18n.settingsSavedDesc || 'Your catalog settings have been updated.',
				timer: 1500,
				showConfirmButton: false
			});
			if (window.history && window.history.replaceState) {
				var cleaned = window.location.href.replace(/([?&])settings-updated=true(&|$)/, function (_, p1, p2) {
					return p2 ? p1 : '';
				});
				window.history.replaceState({}, '', cleaned);
			}
		}

		// AJAX Save Settings with readonly/disabled button + 1.5s SweetAlert success popup.
		$(document).on('submit', '.rw2p-settings-form', function (e) {
			e.preventDefault();
			var $form = $(this);
			var $btn = $('#rw2p-save-btn');
			if ($btn.prop('disabled')) {
				return;
			}

			var $icon = $btn.find('.dashicons');
			var $label = $btn.find('.rw2p-btn-label');
			var originalText = $label.length ? $label.text() : (i18n.saveSettings || 'Save Settings');

			// Make save button readonly & disabled while saving.
			$btn.prop('disabled', true)
				.attr('readonly', 'readonly')
				.attr('aria-disabled', 'true')
				.addClass('is-saving');
			$icon.hide();
			if (!$btn.find('.rw2p-btn-spinner').length) {
				$btn.prepend('<span class="rw2p-btn-spinner" aria-hidden="true"></span>');
			}
			if ($label.length) {
				$label.text(i18n.saving || 'Saving...');
			}

			var payload = $form.serializeArray().filter(function (item) {
				return item.name !== 'action' && item.name !== 'option_page' && item.name !== '_wpnonce' && item.name !== '_wp_http_referer';
			});
			payload.push({ name: 'action', value: 'rw2p_save_settings' });
			payload.push({ name: 'nonce', value: cfg.nonce });

			$.post(cfg.ajaxUrl, $.param(payload))
				.done(function (resp) {
					if (resp && resp.success) {
						if (resp.data && resp.data.summary) {
							updateSummaryUI(resp.data.summary);
						}
						if (resp.data && resp.data.keep_text) {
							$('#rw2p-files-keep-note').text(resp.data.keep_text);
						}
						showSwal({
							icon: 'success',
							title: i18n.settingsSaved || 'Settings Saved!',
							text: (resp.data && resp.data.message) ? resp.data.message : (i18n.settingsSavedDesc || 'Your catalog settings have been updated.'),
							timer: 1500,
							showConfirmButton: false
						});
					} else {
						var errMsg = (resp && resp.data && resp.data.message) ? resp.data.message : (i18n.saveFailed || 'Could not save settings. Please try again.');
						showSwal({
							icon: 'error',
							title: i18n.errorTitle || 'Error',
							text: errMsg,
							showConfirmButton: true
						});
					}
				})
				.fail(function (xhr) {
					var msg = i18n.saveFailed || 'Could not save settings. Please try again.';
					if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
						msg = xhr.responseJSON.data.message;
					}
					showSwal({
						icon: 'error',
						title: i18n.errorTitle || 'Error',
						text: msg,
						showConfirmButton: true
					});
				})
				.always(function () {
					$btn.find('.rw2p-btn-spinner').remove();
					$icon.show();
					if ($label.length) {
						$label.text(originalText);
					}
					$btn.prop('disabled', false)
						.removeAttr('readonly')
						.removeAttr('aria-disabled')
						.removeClass('is-saving');
				});
		});

		// Initialize WordPress color pickers.
		if ($.fn.wpColorPicker) {
			$('.rw2p-color-picker').wpColorPicker();
		}

		// Quick color palette presets.
		$(document).on('click', '.rw2p-preset-chip', function () {
			var primary = $(this).data('primary');
			var accent = $(this).data('accent');
			if (primary) {
				$('#rw2p_primary_color').val(primary).trigger('change');
				if ($.fn.wpColorPicker) {
					$('#rw2p_primary_color').wpColorPicker('color', primary);
				}
			}
			if (accent) {
				$('#rw2p_accent_color').val(accent).trigger('change');
				if ($.fn.wpColorPicker) {
					$('#rw2p_accent_color').wpColorPicker('color', accent);
				}
			}
		});

		// Visual template card selection.
		$(document).on('change', '.rw2p-tpl-option input[type="radio"]', function () {
			$('.rw2p-tpl-option').removeClass('is-selected');
			$(this).closest('.rw2p-tpl-option').addClass('is-selected');
		});

		// Category select all / clear all.
		$('#rw2p-cat-all').on('click', function () {
			$('.rw2p-cat-cb').prop('checked', true);
		});
		$('#rw2p-cat-none').on('click', function () {
			$('.rw2p-cat-cb').prop('checked', false);
		});

		// Category ordering (drag-and-drop + Up/Down buttons + Reset Order).
		function updateCategoryMoveButtons() {
			$('.rw2p-cat-list').each(function () {
				var $items = $(this).children('li.rw2p-cat-item');
				var lastIdx = $items.length - 1;
				$items.each(function (idx) {
					var $row = $(this).children('.rw2p-cat-row');
					$row.find('.rw2p-cat-move-up').prop('disabled', idx === 0);
					$row.find('.rw2p-cat-move-down').prop('disabled', idx === lastIdx);
					$row.find('.rw2p-cat-drag').toggleClass('is-disabled', $items.length <= 1);
				});
			});
		}

		function syncCategoryOrder(isCustom) {
			var $input = $('#rw2p_category_order');
			var $badge = $('#rw2p-cat-order-badge');
			var $reset = $('#rw2p-cat-reset-order');

			if (isCustom) {
				var ids = [];
				$('.rw2p-cat-box li.rw2p-cat-item').each(function () {
					var id = $(this).attr('data-term-id');
					if (id) {
						ids.push(id);
					}
				});
				$input.val(ids.join(','));
				$badge.addClass('is-custom').text(i18n.customOrder || 'Custom order');
				$reset.prop('disabled', false);
			} else {
				$input.val('');
				$badge.removeClass('is-custom').text(i18n.defaultOrder || 'Default order');
				$reset.prop('disabled', true);
			}

			updateCategoryMoveButtons();
		}

		if ($.fn.sortable) {
			$('.rw2p-cat-list').each(function () {
				var $list = $(this);
				if ($list.children('li.rw2p-cat-item').length <= 1) {
					return;
				}
				$list.sortable({
					handle: '.rw2p-cat-drag',
					items: '> li.rw2p-cat-item',
					axis: 'y',
					placeholder: 'rw2p-cat-placeholder',
					forcePlaceholderSize: true,
					tolerance: 'pointer',
					opacity: 0.9,
					update: function () {
						syncCategoryOrder(true);
					}
				});
			});
		}

		$(document).on('click', '.rw2p-cat-move-up', function () {
			var $item = $(this).closest('li.rw2p-cat-item');
			var $prev = $item.prev('li.rw2p-cat-item');
			if ($prev.length) {
				$item.insertBefore($prev);
				syncCategoryOrder(true);
			}
		});

		$(document).on('click', '.rw2p-cat-move-down', function () {
			var $item = $(this).closest('li.rw2p-cat-item');
			var $next = $item.next('li.rw2p-cat-item');
			if ($next.length) {
				$item.insertAfter($next);
				syncCategoryOrder(true);
			}
		});

		$('#rw2p-cat-reset-order').on('click', function () {
			$('.rw2p-cat-list').each(function () {
				var $list = $(this);
				var items = $list.children('li.rw2p-cat-item').get();
				items.sort(function (a, b) {
					var posA = parseInt($(a).attr('data-default-pos'), 10) || 0;
					var posB = parseInt($(b).attr('data-default-pos'), 10) || 0;
					return posA - posB;
				});
				$.each(items, function (_, el) {
					$list.append(el);
				});
			});
			syncCategoryOrder(false);
		});

		updateCategoryMoveButtons();

		// Media Library Logo Picker.
		var logoFrame = null;
		$('#rw2p-logo-select').on('click', function (e) {
			e.preventDefault();
			if (logoFrame) {
				logoFrame.open();
				return;
			}
			logoFrame = wp.media({
				title: i18n.chooseLogo || 'Select Shop Logo',
				button: { text: i18n.useLogo || 'Use This Logo' },
				multiple: false,
				library: { type: 'image' }
			});
			logoFrame.on('select', function () {
				var att = logoFrame.state().get('selection').first().toJSON();
				var url = (att.sizes && att.sizes.medium) ? att.sizes.medium.url : att.url;
				$('#rw2p_logo_id').val(att.id);
				$('#rw2p-logo-preview')
					.removeClass('is-empty')
					.html('<img src="' + escapeHtml(url) + '" alt="" />');
				$('#rw2p-logo-remove').prop('hidden', false);
			});
			logoFrame.open();
		});

		$('#rw2p-logo-remove').on('click', function (e) {
			e.preventDefault();
			$('#rw2p_logo_id').val('0');
			$('#rw2p-logo-preview')
				.addClass('is-empty')
				.html('<span>' + escapeHtml(i18n.noLogo || 'No logo selected') + '</span>');
			$(this).prop('hidden', true);
		});

		// Copy link buttons.
		$(document).on('click', '.rw2p-copy-btn', function (e) {
			e.preventDefault();
			var text = $(this).attr('data-copy') || '';
			if (text) {
				copyText(text, $(this));
			}
		});

		// Generate Catalog AJAX.
		$('#rw2p-generate-btn').on('click', function () {
			var $btn = $(this);
			var $progress = $('#rw2p-progress-box');
			var $result = $('#rw2p-result-box');

			$btn.prop('disabled', true);
			$result.prop('hidden', true).removeClass('is-success is-error').empty();
			$('#rw2p-progress-text').text(i18n.generating || 'Generating PDF...');
			$progress.prop('hidden', false);

			$.post(cfg.ajaxUrl, {
				action: 'rw2p_generate_catalog',
				nonce: cfg.nonce
			})
				.done(function (resp) {
					if (resp && resp.success && resp.data) {
						var d = resp.data;
						var html = '';
						html += '<strong>' + escapeHtml(i18n.generateDone || 'Catalog generated successfully!') + '</strong>';
						html += '<div class="rw2p-result-stats">';
						html += '<div class="rw2p-result-stat"><span>' + escapeHtml(i18n.productsLabel || 'Products') + '</span><strong>' + escapeHtml(d.product_count) + '</strong></div>';
						html += '<div class="rw2p-result-stat"><span>' + escapeHtml(i18n.pagesLabel || 'Pages') + '</span><strong>' + escapeHtml(d.page_count) + '</strong></div>';
						html += '<div class="rw2p-result-stat"><span>' + escapeHtml(i18n.sizeLabel || 'File Size') + '</span><strong>' + escapeHtml(d.file_size_h) + '</strong></div>';
						html += '<div class="rw2p-result-stat"><span>' + escapeHtml(i18n.timeLabel || 'Time') + '</span><strong>' + escapeHtml(d.elapsed + (i18n.seconds || 's')) + '</strong></div>';
						html += '</div>';
						html += '<div class="rw2p-result-links">';
						html += '<a class="rw2p-btn rw2p-btn-primary" href="' + escapeHtml(d.latest_url) + '?v=' + Date.now() + '" target="_blank" rel="noopener noreferrer" download="latest.pdf"><span class="dashicons dashicons-download"></span><span>' + escapeHtml(i18n.download || 'Download') + ' latest.pdf</span></a>';
						html += '<button type="button" class="rw2p-btn rw2p-btn-ghost rw2p-copy-btn" data-copy="' + escapeHtml(d.latest_url) + '"><span class="dashicons dashicons-admin-links"></span><span>' + escapeHtml(i18n.copyLink || 'Copy Link') + ' (latest.pdf)</span></button>';
						html += '<a class="rw2p-btn rw2p-btn-ghost" href="' + escapeHtml(d.dated_url) + '" target="_blank" rel="noopener noreferrer" download="' + escapeHtml(d.dated_filename) + '"><span class="dashicons dashicons-pdf"></span><span>' + escapeHtml(d.dated_filename) + '</span></a>';
						html += '<button type="button" class="rw2p-btn rw2p-btn-ghost rw2p-copy-btn" data-copy="' + escapeHtml(d.dated_url) + '"><span class="dashicons dashicons-admin-links"></span><span>' + escapeHtml(i18n.copyLink || 'Copy Link') + '</span></button>';
						html += '</div>';
						$result.addClass('is-success').html(html).prop('hidden', false);

						if (typeof d.files_count !== 'undefined') {
							updateFilesTabCount(d.files_count);
						}
						if (d.files_html) {
							$('#rw2p-files-list-wrap').html(d.files_html);
						}
						if (d.keep_text) {
							$('#rw2p-files-keep-note').text(d.keep_text);
						}
					} else {
						var errMsg = (resp && resp.data && resp.data.message) ? resp.data.message : (i18n.generateFailed || 'Generation failed.');
						$result.addClass('is-error').text(errMsg).prop('hidden', false);
					}
				})
				.fail(function (xhr) {
					var msg = i18n.generateFailed || 'Generation failed.';
					if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
						msg = xhr.responseJSON.data.message;
					}
					$result.addClass('is-error').text(msg).prop('hidden', false);
				})
				.always(function () {
					$progress.prop('hidden', true);
					$btn.prop('disabled', false);
				});
		});

		// Delete dated file AJAX with SweetAlert confirm & feedback.
		$(document).on('click', '.rw2p-delete-file', function () {
			var $btn = $(this);
			var filename = $btn.attr('data-file');
			if (!filename) {
				return;
			}

			showSwal({
				icon: 'warning',
				title: i18n.deleteTitle || 'Delete Catalog File?',
				text: i18n.confirmDelete || 'Delete this file?',
				showConfirmButton: true,
				showCancelButton: true,
				confirmText: i18n.deleteBtn || 'Delete',
				cancelText: i18n.cancel || 'Cancel',
				isDanger: true
			}).then(function (confirmResult) {
				if (!confirmResult || !confirmResult.isConfirmed) {
					return;
				}

				var originalBtnText = $btn.text();
				$btn.prop('disabled', true).text(i18n.deleting || 'Deleting...');

				$.post(cfg.ajaxUrl, {
					action: 'rw2p_delete_file',
					nonce: cfg.nonce,
					filename: filename
				})
					.done(function (resp) {
						if (resp && resp.success) {
							if (resp.data && typeof resp.data.files_count !== 'undefined') {
								updateFilesTabCount(resp.data.files_count);
							}
							if (resp.data && resp.data.keep_text) {
								$('#rw2p-files-keep-note').text(resp.data.keep_text);
							}
							$btn.closest('tr').fadeOut(220, function () {
								$(this).remove();
								if (resp.data && resp.data.files_html) {
									$('#rw2p-files-list-wrap').html(resp.data.files_html);
								}
							});
							showSwal({
								icon: 'success',
								title: i18n.deletedTitle || 'Deleted!',
								text: i18n.deletedDesc || 'The dated catalog PDF has been removed.',
								timer: 1500,
								showConfirmButton: false
							});
						} else {
							var msg = (resp && resp.data && resp.data.message) ? resp.data.message : (i18n.deleteFailed || 'Could not delete.');
							showSwal({
								icon: 'error',
								title: i18n.errorTitle || 'Error',
								text: msg,
								showConfirmButton: true
							});
							$btn.prop('disabled', false).text(originalBtnText);
						}
					})
					.fail(function (xhr) {
						var msg = i18n.deleteFailed || 'Could not delete.';
						if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
							msg = xhr.responseJSON.data.message;
						}
						showSwal({
							icon: 'error',
							title: i18n.errorTitle || 'Error',
							text: msg,
							showConfirmButton: true
						});
						$btn.prop('disabled', false).text(originalBtnText);
					});
			});
		});

		// Manual GitHub update check.
		$('#rw2p-check-update-btn').on('click', function () {
			var $btn = $(this);
			var $status = $('#rw2p-update-status');

			$btn.prop('disabled', true);
			$status.prop('hidden', false).text(i18n.checkingUpdate || 'Checking GitHub Releases...');

			$.post(cfg.ajaxUrl, {
				action: 'rw2p_check_update',
				nonce: cfg.nonce
			})
				.done(function (resp) {
					if (resp && resp.success && resp.data) {
						if (resp.data.status === 'update') {
							$status.html(
								escapeHtml((i18n.updateAvailable || 'New version available:') + ' v' + resp.data.version + ' ') +
								'<a href="' + escapeHtml(resp.data.html_url) + '" target="_blank" rel="noopener noreferrer">' + escapeHtml(i18n.viewRelease || 'View Release') + '</a>'
							);
						} else if (resp.data.status === 'latest') {
							$status.text((i18n.upToDate || 'You are running the latest version.') + ' (v' + resp.data.version + ')');
						} else {
							$status.text(i18n.checkFailed || 'Could not reach GitHub right now.');
						}
					} else {
						$status.text(i18n.checkFailed || 'Could not reach GitHub right now.');
					}
				})
				.fail(function () {
					$status.text(i18n.checkFailed || 'Could not reach GitHub right now.');
				})
				.always(function () {
					$btn.prop('disabled', false);
				});
		});
	});
})(jQuery);
