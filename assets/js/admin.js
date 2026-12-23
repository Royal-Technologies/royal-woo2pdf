(function ($) {
	'use strict';

	var cfg = window.rw2pAdmin || {};
	var i18n = cfg.i18n || {};

	function escapeHtml(str) {
		return String(str == null ? '' : str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#39;');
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
				.html('<span>No logo selected</span>');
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

		// Delete dated file AJAX.
		$(document).on('click', '.rw2p-delete-file', function () {
			var $btn = $(this);
			var filename = $btn.attr('data-file');
			if (!filename) {
				return;
			}
			if (!window.confirm(i18n.confirmDelete || 'Delete this file?')) {
				return;
			}

			$btn.prop('disabled', true).text(i18n.deleting || 'Deleting...');

			$.post(cfg.ajaxUrl, {
				action: 'rw2p_delete_file',
				nonce: cfg.nonce,
				filename: filename
			})
				.done(function (resp) {
					if (resp && resp.success) {
						$btn.closest('tr').fadeOut(220, function () {
							$(this).remove();
						});
					} else {
						var msg = (resp && resp.data && resp.data.message) ? resp.data.message : (i18n.deleteFailed || 'Could not delete.');
						window.alert(msg);
						$btn.prop('disabled', false).text('Delete');
					}
				})
				.fail(function (xhr) {
					var msg = i18n.deleteFailed || 'Could not delete.';
					if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
						msg = xhr.responseJSON.data.message;
					}
					window.alert(msg);
					$btn.prop('disabled', false).text('Delete');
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
