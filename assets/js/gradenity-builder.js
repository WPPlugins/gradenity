/**
 * Gradenity Interactive Worksheet Builder & Dashboard Helpers
 * Zero external dependencies. Safe DOM construction (no untrusted innerHTML).
 */
(function () {
	'use strict';

	var config = window.gradenityBuilderConfig || {};
	var i18n = config.i18n || {};
	var typeLabels = i18n.typeLabels || {};
	var presets = config.gradingPresets || {};

	/**
	 * Helper to create a DOM element with optional class name and text content.
	 */
	function el(tag, className, text) {
		var node = document.createElement(tag);
		if (className) {
			node.className = className;
		}
		if (typeof text === 'string') {
			node.textContent = text;
		}
		return node;
	}

	/**
	 * Safely parses a JSON string with a fallback default.
	 */
	function safeParse(str, fallback) {
		try {
			var parsed = JSON.parse(str);
			return parsed !== null && typeof parsed === 'object' ? parsed : fallback;
		} catch (e) {
			return fallback;
		}
	}

	/**
	 * Binds delete confirmation dialogs on the Dashboard view.
	 */
	function initDeleteConfirmations() {
		var buttons = document.querySelectorAll('.gd-btn-delete-ws');
		buttons.forEach(function (btn) {
			btn.addEventListener('click', function (evt) {
				var msg = btn.getAttribute('data-confirm') || 'Delete this worksheet?';
				if (!window.confirm(msg)) {
					evt.preventDefault();
				}
			});
		});
	}

	/**
	 * Binds 1-click Copy buttons for Student PIN and Link fields.
	 */
	function initCopyButtons() {
		var buttons = document.querySelectorAll('.gd-copy-btn');
		buttons.forEach(function (btn) {
			btn.addEventListener('click', function () {
				var text = btn.getAttribute('data-copy-text') || '';
				if (!text) {
					return;
				}
				var originalLabel = btn.textContent;
				var onDone = function () {
					btn.textContent = i18n.copied || 'Copied!';
					window.setTimeout(function () {
						btn.textContent = originalLabel;
					}, 1600);
				};

				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(text).then(onDone);
				} else {
					var temp = document.createElement('textarea');
					temp.value = text;
					temp.style.position = 'fixed';
					temp.style.opacity = '0';
					document.body.appendChild(temp);
					temp.select();
					document.execCommand('copy');
					document.body.removeChild(temp);
					onDone();
				}
			});
		});
	}

	/**
	 * Creates a clean default question model for one of the 6 core types.
	 */
	function createDefaultQuestion(type) {
		var exts = window.gradenityQuestionExtensions || {};
		if (exts[type] && typeof exts[type].createDefault === 'function') {
			return exts[type].createDefault();
		}

		var base = {
			question_type: type,
			points: 1,
			question_data: { prompt: '' },
			answer_key: {},
			explanation: ''
		};

		if (type === 'single_choice') {
			base.question_data.options = ['', '', ''];
			base.answer_key.correct_index = 0;
		} else if (type === 'multiple_choice') {
			base.question_data.options = ['', '', ''];
			base.answer_key.correct_indices = [0];
		} else if (type === 'true_false') {
			base.answer_key.correct_bool = true;
		} else if (type === 'short_text') {
			base.answer_key.accepted = [''];
			base.answer_key.case_sensitive = false;
		} else if (type === 'pairing') {
			base.question_data.pairs = [
				{ left: '', right: '' },
				{ left: '', right: '' }
			];
			base.answer_key.pairs = base.question_data.pairs;
		} else if (type === 'fill_blank') {
			base.question_data.template = '';
			base.answer_key.blanks = [];
			base.answer_key.case_sensitive = false;
		}

		return base;
	}

	/**
	 * Extracts [[blank]] matches from a fill-in-the-blank template.
	 */
	function extractBlanks(template) {
		var matches = [];
		var regex = /\[\[(.*?)\]\]/g;
		var m;
		while ((m = regex.exec(template || '')) !== null) {
			matches.push(m[1]);
		}
		return matches;
	}

	/**
	 * Initializes the interactive question and grading-scale builder.
	 */
	function initBuilder() {
		var form = document.getElementById('gradenity-builder-form');
		var qInput = document.getElementById('gradenity-questions-json');
		var qListEl = document.getElementById('gradenity-question-list');
		var maxScoreEl = document.getElementById('gradenity-live-max-score');
		var scaleInput = document.getElementById('gradenity-grading-scale-json');
		var scaleTbody = document.getElementById('gradenity-scale-tbody');
		var presetSelect = document.getElementById('gd-scale-preset');

		if (!form || !qInput || !qListEl) {
			return;
		}

		var questions = safeParse(qInput.value, []);
		if (!Array.isArray(questions)) {
			questions = [];
		}

		var scaleBands = safeParse(scaleInput ? scaleInput.value : '[]', []);
		if (!Array.isArray(scaleBands)) {
			scaleBands = [];
		}

		function syncQuestionsInput() {
			var total = 0;
			questions.forEach(function (q) {
				var pts = parseFloat(q.points);
				if (!isNaN(pts) && pts >= 0) {
					total += pts;
				}
				if (q.question_type === 'pairing') {
					q.answer_key = { pairs: q.question_data.pairs || [] };
				}
				if (q.question_type === 'fill_blank') {
					q.answer_key.blanks = extractBlanks(q.question_data.template || '');
				}
			});
			qInput.value = JSON.stringify(questions);
			if (maxScoreEl) {
				maxScoreEl.textContent = total.toFixed(1);
			}
		}

		function syncScaleInput() {
			if (scaleInput) {
				scaleInput.value = JSON.stringify(scaleBands);
			}
		}

		function renderScaleTable() {
			if (!scaleTbody) {
				return;
			}
			scaleTbody.textContent = '';

			scaleBands.forEach(function (band, idx) {
				var tr = document.createElement('tr');

				var tdMin = document.createElement('td');
				var inpMin = el('input', 'gd-input');
				inpMin.type = 'number';
				inpMin.min = '0';
				inpMin.max = '100';
				inpMin.value = typeof band.min !== 'undefined' ? band.min : 0;
				inpMin.addEventListener('input', function () {
					scaleBands[idx].min = parseFloat(inpMin.value) || 0;
					syncScaleInput();
				});
				tdMin.appendChild(inpMin);

				var tdGrade = document.createElement('td');
				var inpGrade = el('input', 'gd-input');
				inpGrade.type = 'text';
				inpGrade.value = band.grade || '';
				inpGrade.addEventListener('input', function () {
					scaleBands[idx].grade = inpGrade.value;
					syncScaleInput();
				});
				tdGrade.appendChild(inpGrade);

				var tdLabel = document.createElement('td');
				var inpLabel = el('input', 'gd-input');
				inpLabel.type = 'text';
				inpLabel.value = band.label || '';
				inpLabel.addEventListener('input', function () {
					scaleBands[idx].label = inpLabel.value;
					syncScaleInput();
				});
				tdLabel.appendChild(inpLabel);

				tr.appendChild(tdMin);
				tr.appendChild(tdGrade);
				tr.appendChild(tdLabel);
				scaleTbody.appendChild(tr);
			});

			syncScaleInput();
		}

		if (presetSelect) {
			presetSelect.addEventListener('change', function () {
				var key = presetSelect.value;
				if (key && presets[key] && Array.isArray(presets[key].bands)) {
					scaleBands = presets[key].bands.map(function (b) {
						return { min: b.min, grade: b.grade, label: b.label };
					});
					renderScaleTable();
				}
			});
		}

		function renderQuestions() {
			qListEl.textContent = '';

			if (questions.length === 0) {
				var emptyBox = el('div', 'gd-empty-q-box', i18n.emptyQuestions || 'Add your first question below.');
				qListEl.appendChild(emptyBox);
				syncQuestionsInput();
				return;
			}

			questions.forEach(function (q, qIndex) {
				q.question_data = q.question_data || {};
				q.answer_key = q.answer_key || {};

				var card = el('article', 'gd-q-card');

				// Card Header
				var head = el('div', 'gd-q-card-head');
				var titleGroup = el('div', 'gd-q-title-group');
				titleGroup.appendChild(el('span', 'gd-q-num', (i18n.question || 'Question') + ' #' + (qIndex + 1)));
				var exts = window.gradenityQuestionExtensions || {};
				var extDef = exts[q.question_type] || null;
				var badgeLabel = typeLabels[q.question_type] || (extDef && extDef.label) || q.question_type;
				titleGroup.appendChild(el('span', 'gd-badge gd-badge--partial', badgeLabel));

				var controls = el('div', 'gd-q-controls');

				var ptsWrap = el('label', 'gd-points-wrap');
				ptsWrap.appendChild(el('span', '', i18n.points || 'Points'));
				var ptsInput = el('input', 'gd-input gd-points-input');
				ptsInput.type = 'number';
				ptsInput.min = '0';
				ptsInput.step = '0.5';
				ptsInput.value = typeof q.points !== 'undefined' ? q.points : 1;
				ptsInput.addEventListener('input', function () {
					q.points = Math.max(0, parseFloat(ptsInput.value) || 0);
					syncQuestionsInput();
				});
				ptsWrap.appendChild(ptsInput);
				controls.appendChild(ptsWrap);

				if (qIndex > 0) {
					var upBtn = el('button', 'gd-btn gd-btn--secondary gd-btn-sm', '↑');
					upBtn.type = 'button';
					upBtn.title = i18n.moveUp || 'Move up';
					upBtn.addEventListener('click', function () {
						var tmp = questions[qIndex - 1];
						questions[qIndex - 1] = questions[qIndex];
						questions[qIndex] = tmp;
						renderQuestions();
					});
					controls.appendChild(upBtn);
				}

				if (qIndex < questions.length - 1) {
					var downBtn = el('button', 'gd-btn gd-btn--secondary gd-btn-sm', '↓');
					downBtn.type = 'button';
					downBtn.title = i18n.moveDown || 'Move down';
					downBtn.addEventListener('click', function () {
						var tmp = questions[qIndex + 1];
						questions[qIndex + 1] = questions[qIndex];
						questions[qIndex] = tmp;
						renderQuestions();
					});
					controls.appendChild(downBtn);
				}

				var rmBtn = el('button', 'gd-btn gd-btn--secondary gd-btn-sm', i18n.remove || 'Remove');
				rmBtn.type = 'button';
				rmBtn.addEventListener('click', function () {
					if (window.confirm(i18n.confirmRemove || 'Remove this question?')) {
						questions.splice(qIndex, 1);
						renderQuestions();
					}
				});
				controls.appendChild(rmBtn);

				head.appendChild(titleGroup);
				head.appendChild(controls);
				card.appendChild(head);

				// Prompt field
				var promptField = el('div', 'gd-field');
				promptField.appendChild(el('label', 'gd-label', i18n.promptLabel || 'Question prompt'));
				var promptArea = el('textarea', 'gd-textarea');
				promptArea.rows = 2;
				promptArea.value = q.question_data.prompt || '';
				promptArea.addEventListener('input', function () {
					q.question_data.prompt = promptArea.value;
					syncQuestionsInput();
				});
				promptField.appendChild(promptArea);
				card.appendChild(promptField);

				// Type-specific fields
				if (q.question_type === 'single_choice' || q.question_type === 'multiple_choice') {
					var isSingle = q.question_type === 'single_choice';
					var options = Array.isArray(q.question_data.options) ? q.question_data.options : ['', ''];
					q.question_data.options = options;

					if (isSingle && typeof q.answer_key.correct_index !== 'number') {
						q.answer_key.correct_index = 0;
					}
					if (!isSingle && !Array.isArray(q.answer_key.correct_indices)) {
						q.answer_key.correct_indices = [0];
					}

					var optBox = el('div', 'gd-field');
					options.forEach(function (optText, oIdx) {
						var row = el('div', 'gd-option-row');

						var toggleLabel = el('label', 'gd-correct-toggle');
						var selector = document.createElement('input');
						selector.type = isSingle ? 'radio' : 'checkbox';
						if (isSingle) {
							selector.name = 'gd_q_correct_' + qIndex;
							selector.checked = q.answer_key.correct_index === oIdx;
							selector.addEventListener('change', function () {
								q.answer_key.correct_index = oIdx;
								syncQuestionsInput();
							});
						} else {
							selector.checked = q.answer_key.correct_indices.indexOf(oIdx) !== -1;
							selector.addEventListener('change', function () {
								var pos = q.answer_key.correct_indices.indexOf(oIdx);
								if (selector.checked && pos === -1) {
									q.answer_key.correct_indices.push(oIdx);
								} else if (!selector.checked && pos !== -1) {
									q.answer_key.correct_indices.splice(pos, 1);
								}
								syncQuestionsInput();
							});
						}
						toggleLabel.appendChild(selector);
						toggleLabel.appendChild(el('span', '', i18n.correctAnswer || 'Correct'));
						row.appendChild(toggleLabel);

						var optInput = el('input', 'gd-input');
						optInput.type = 'text';
						optInput.value = optText || '';
						optInput.addEventListener('input', function () {
							q.question_data.options[oIdx] = optInput.value;
							syncQuestionsInput();
						});
						row.appendChild(optInput);

						if (options.length > 2) {
							var rmOpt = el('button', 'gd-btn gd-btn--secondary gd-btn-sm', '×');
							rmOpt.type = 'button';
							rmOpt.addEventListener('click', function () {
								options.splice(oIdx, 1);
								if (isSingle && q.answer_key.correct_index >= options.length) {
									q.answer_key.correct_index = 0;
								}
								if (!isSingle) {
									q.answer_key.correct_indices = q.answer_key.correct_indices
										.filter(function (i) { return i !== oIdx; })
										.map(function (i) { return i > oIdx ? i - 1 : i; });
								}
								renderQuestions();
							});
							row.appendChild(rmOpt);
						}

						optBox.appendChild(row);
					});

					var addOptBtn = el('button', 'gd-btn gd-btn--secondary gd-btn-sm', '+ ' + (i18n.addOption || 'Add option'));
					addOptBtn.type = 'button';
					addOptBtn.addEventListener('click', function () {
						options.push('');
						renderQuestions();
					});
					optBox.appendChild(addOptBtn);
					card.appendChild(optBox);
				} else if (q.question_type === 'true_false') {
					var tfField = el('div', 'gd-field');
					var tfGroup = el('div', 'gd-tf-group');

					[true, false].forEach(function (val) {
						var lbl = el('label', 'gd-tf-option');
						var rad = document.createElement('input');
						rad.type = 'radio';
						rad.name = 'gd_tf_' + qIndex;
						rad.checked = Boolean(q.answer_key.correct_bool) === val;
						rad.addEventListener('change', function () {
							q.answer_key.correct_bool = val;
							syncQuestionsInput();
						});
						lbl.appendChild(rad);
						lbl.appendChild(el('span', '', val ? (i18n.trueLabel || 'True') : (i18n.falseLabel || 'False')));
						tfGroup.appendChild(lbl);
					});

					tfField.appendChild(tfGroup);
					card.appendChild(tfField);
				} else if (q.question_type === 'short_text') {
					var stField = el('div', 'gd-field');
					stField.appendChild(el('label', 'gd-label', i18n.acceptedHint || 'Accepted answers (one per line)'));
					var stArea = el('textarea', 'gd-textarea');
					stArea.rows = 3;
					stArea.value = Array.isArray(q.answer_key.accepted) ? q.answer_key.accepted.join('\n') : '';
					stArea.addEventListener('input', function () {
						q.answer_key.accepted = stArea.value
							.split(/\r?\n/)
							.map(function (line) { return line.trim(); })
							.filter(function (line) { return line.length > 0; });
						syncQuestionsInput();
					});
					stField.appendChild(stArea);

					var csLabel = el('label', 'gd-checkbox-row');
					var csInput = document.createElement('input');
					csInput.type = 'checkbox';
					csInput.checked = Boolean(q.answer_key.case_sensitive);
					csInput.addEventListener('change', function () {
						q.answer_key.case_sensitive = csInput.checked;
						syncQuestionsInput();
					});
					csLabel.appendChild(csInput);
					csLabel.appendChild(el('span', '', i18n.caseSensitive || 'Case-sensitive matching'));
					stField.appendChild(csLabel);
					card.appendChild(stField);
				} else if (q.question_type === 'pairing') {
					var pairs = Array.isArray(q.question_data.pairs) ? q.question_data.pairs : [{ left: '', right: '' }];
					q.question_data.pairs = pairs;

					var pairBox = el('div', 'gd-field');
					pairs.forEach(function (pair, pIdx) {
						var pRow = el('div', 'gd-pair-row');

						var leftInp = el('input', 'gd-input');
						leftInp.type = 'text';
						leftInp.placeholder = i18n.pairLeft || 'Left item';
						leftInp.value = pair.left || '';
						leftInp.addEventListener('input', function () {
							pairs[pIdx].left = leftInp.value;
							syncQuestionsInput();
						});

						var arrow = el('span', 'gd-text-muted', '↔');

						var rightInp = el('input', 'gd-input');
						rightInp.type = 'text';
						rightInp.placeholder = i18n.pairRight || 'Matching right item';
						rightInp.value = pair.right || '';
						rightInp.addEventListener('input', function () {
							pairs[pIdx].right = rightInp.value;
							syncQuestionsInput();
						});

						pRow.appendChild(leftInp);
						pRow.appendChild(arrow);
						pRow.appendChild(rightInp);

						if (pairs.length > 2) {
							var rmPair = el('button', 'gd-btn gd-btn--secondary gd-btn-sm', '×');
							rmPair.type = 'button';
							rmPair.addEventListener('click', function () {
								pairs.splice(pIdx, 1);
								renderQuestions();
							});
							pRow.appendChild(rmPair);
						}

						pairBox.appendChild(pRow);
					});

					var addPairBtn = el('button', 'gd-btn gd-btn--secondary gd-btn-sm', '+ ' + (i18n.addPair || 'Add pair'));
					addPairBtn.type = 'button';
					addPairBtn.addEventListener('click', function () {
						pairs.push({ left: '', right: '' });
						renderQuestions();
					});
					pairBox.appendChild(addPairBtn);
					card.appendChild(pairBox);
				} else if (q.question_type === 'fill_blank') {
					var fbField = el('div', 'gd-field');
					fbField.appendChild(el('label', 'gd-label', i18n.blankLabel || 'Text with blanks'));
					fbField.appendChild(el('p', 'gd-text-muted gd-section-sub', i18n.blankHint || 'Use [[answer]] to mark blanks.'));

					var fbArea = el('textarea', 'gd-textarea');
					fbArea.rows = 3;
					fbArea.value = q.question_data.template || '';

					var preview = el('div', 'gd-blanks-preview');
					var renderPreview = function () {
						preview.textContent = '';
						var found = extractBlanks(fbArea.value);
						if (found.length === 0) {
							preview.appendChild(el('span', '', i18n.noBlanksYet || 'No [[blanks]] marked yet.'));
						} else {
							preview.appendChild(el('span', '', i18n.detectedBlanks || 'Detected blanks:'));
							found.forEach(function (item) {
								preview.appendChild(el('span', 'gd-badge gd-badge--correct', item));
							});
						}
					};

					fbArea.addEventListener('input', function () {
						q.question_data.template = fbArea.value;
						renderPreview();
						syncQuestionsInput();
					});
					renderPreview();

					fbField.appendChild(fbArea);
					fbField.appendChild(preview);

					var fbCsLabel = el('label', 'gd-checkbox-row');
					var fbCsInput = document.createElement('input');
					fbCsInput.type = 'checkbox';
					fbCsInput.checked = Boolean(q.answer_key.case_sensitive);
					fbCsInput.addEventListener('change', function () {
						q.answer_key.case_sensitive = fbCsInput.checked;
						syncQuestionsInput();
					});
					fbCsLabel.appendChild(fbCsInput);
					fbCsLabel.appendChild(el('span', '', i18n.caseSensitive || 'Case-sensitive matching'));
					fbField.appendChild(fbCsLabel);

					card.appendChild(fbField);
				} else if (extDef && typeof extDef.render === 'function') {
					extDef.render(card, q, qIndex, syncQuestionsInput, renderQuestions);
				}

				// Optional review explanation
				var explField = el('div', 'gd-field');
				explField.appendChild(el('label', 'gd-label', i18n.explanation || 'Explanation (optional)'));
				var explInput = el('input', 'gd-input');
				explInput.type = 'text';
				explInput.value = q.explanation || '';
				explInput.addEventListener('input', function () {
					q.explanation = explInput.value;
					syncQuestionsInput();
				});
				explField.appendChild(explInput);
				card.appendChild(explField);

				qListEl.appendChild(card);
			});

			syncQuestionsInput();
		}

		var addButtons = document.querySelectorAll('.gd-add-q-btn');
		addButtons.forEach(function (btn) {
			btn.addEventListener('click', function () {
				var qtype = btn.getAttribute('data-qtype');
				if (qtype) {
					questions.push(createDefaultQuestion(qtype));
					renderQuestions();
				}
			});
		});

		form.addEventListener('submit', function () {
			syncQuestionsInput();
			syncScaleInput();
		});

		renderQuestions();
		renderScaleTable();
	}

	function initProModal() {
		var modal = document.getElementById('gd-pro-modal');
		if (!modal) {
			return;
		}

		var openButtons = document.querySelectorAll('[data-open-pro-modal]');
		openButtons.forEach(function (btn) {
			btn.addEventListener('click', function () {
				modal.hidden = false;
			});
		});

		var closeButtons = modal.querySelectorAll('[data-close-pro-modal]');
		closeButtons.forEach(function (btn) {
			btn.addEventListener('click', function () {
				modal.hidden = true;
			});
		});

		modal.addEventListener('click', function (evt) {
			if (evt.target === modal) {
				modal.hidden = true;
			}
		});

		document.addEventListener('keydown', function (evt) {
			if (evt.key === 'Escape' && !modal.hidden) {
				modal.hidden = true;
			}
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		initDeleteConfirmations();
		initCopyButtons();
		initBuilder();
		initProModal();
	});
})();
