/**
 * Gradenity Client-Side Student Worksheet Runner (localStorage + Timer + Anti-Cheat)
 * Runs in browser memory/localStorage to minimize server load during classroom exams.
 * Safe DOM construction only (zero untrusted innerHTML).
 */
(function () {
	'use strict';

	function bootRunner() {
	var config = window.gradenityRunnerConfig || {};
	var i18n = config.i18n || {};
	var restBase = (config.restBase || '').replace(/\/+$/, '');

	var appEl = document.getElementById('gradenity-runner-app');
	if (!appEl || !restBase) {
		return;
	}

	var alertEl = document.getElementById('gd-runner-alert');
	var statusBar = document.getElementById('gd-runner-status-bar');
	var progressEl = document.getElementById('gd-runner-progress');
	var timerEl = document.getElementById('gd-runner-timer');

	var entrySection = document.getElementById('gd-runner-entry');
	var entryForm = document.getElementById('gd-runner-entry-form');
	var pinInput = document.getElementById('gd-entry-pin');
	var lookupBtn = document.getElementById('gd-lookup-pin-btn');
	var nameInput = document.getElementById('gd-entry-name');
	var classInput = document.getElementById('gd-entry-class');
	var startBtn = document.getElementById('gd-start-btn');

	var previewBox = document.getElementById('gd-runner-preview-box');
	var previewMode = document.getElementById('gd-preview-mode');
	var previewMeta = document.getElementById('gd-preview-meta');
	var previewTitle = document.getElementById('gd-preview-title');
	var previewDesc = document.getElementById('gd-preview-desc');

	var recentBox = document.getElementById('gd-recent-reviews-box');
	var recentList = document.getElementById('gd-recent-reviews-list');

	var activeSection = document.getElementById('gd-runner-active');
	var activeModeBadge = document.getElementById('gd-active-mode-badge');
	var activeStudentMeta = document.getElementById('gd-active-student-meta');
	var activeTitle = document.getElementById('gd-active-title');
	var activeDesc = document.getElementById('gd-active-desc');
	var antiCheatBanner = document.getElementById('gd-anticheat-banner');
	var autosaveNote = document.getElementById('gd-autosave-note');
	var questionsForm = document.getElementById('gd-runner-questions-form');
	var questionsList = document.getElementById('gd-runner-questions-list');
	var submitBtn = document.getElementById('gd-submit-btn');

	var resultSection = document.getElementById('gd-runner-result');

	var state = {
		worksheet: null,
		questions: [],
		answers: {},
		studentName: '',
		studentClass: '',
		startedAtMs: 0,
		tabSwitches: 0,
		awaySeconds: 0,
		awayStartMs: 0,
		timerHandle: null,
		isSubmitting: false,
		isFinished: false
	};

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

	function showAlert(msg) {
		if (!alertEl) {
			return;
		}
		if (!msg) {
			alertEl.hidden = true;
			alertEl.textContent = '';
			return;
		}
		alertEl.textContent = msg;
		alertEl.hidden = false;
	}

	function getStorageKey(pin) {
		return 'gradenity_attempt_' + String(pin || '').toUpperCase();
	}

	function saveAttemptLocally() {
		if (!state.worksheet || !window.localStorage) {
			return;
		}
		try {
			var payload = {
				answers: state.answers,
				studentName: state.studentName,
				studentClass: state.studentClass,
				startedAtMs: state.startedAtMs,
				tabSwitches: state.tabSwitches,
				awaySeconds: state.awaySeconds
			};
			window.localStorage.setItem(getStorageKey(state.worksheet.access_pin), JSON.stringify(payload));
			if (autosaveNote) {
				autosaveNote.textContent = i18n.savedLocally || 'Progress saved locally.';
			}
		} catch (e) {
			// Ignore storage quota errors in restricted browsing modes.
		}
	}

	function loadAttemptLocally(pin) {
		if (!window.localStorage) {
			return null;
		}
		try {
			var raw = window.localStorage.getItem(getStorageKey(pin));
			if (!raw) {
				return null;
			}
			var parsed = JSON.parse(raw);
			return parsed && typeof parsed === 'object' ? parsed : null;
		} catch (e) {
			return null;
		}
	}

	function clearAttemptLocally(pin) {
		if (!window.localStorage) {
			return;
		}
		try {
			window.localStorage.removeItem(getStorageKey(pin));
		} catch (e) {
			// Ignore storage errors.
		}
	}

	function storeRecentReview(title, reviewUrl, gradeLabel) {
		if (!window.localStorage) {
			return;
		}
		try {
			var list = JSON.parse(window.localStorage.getItem('gradenity_recent_reviews') || '[]');
			if (!Array.isArray(list)) {
				list = [];
			}
			list.unshift({
				title: title || 'Worksheet',
				url: reviewUrl || '',
				grade: gradeLabel || '',
				savedAt: new Date().toLocaleDateString()
			});
			list = list.slice(0, 6);
			window.localStorage.setItem('gradenity_recent_reviews', JSON.stringify(list));
		} catch (e) {
			// Ignore storage errors.
		}
	}

	function renderRecentReviews() {
		if (!recentBox || !recentList || !window.localStorage) {
			return;
		}
		try {
			var list = JSON.parse(window.localStorage.getItem('gradenity_recent_reviews') || '[]');
			if (!Array.isArray(list) || list.length === 0) {
				recentBox.hidden = true;
				return;
			}
			recentList.textContent = '';
			list.forEach(function (item) {
				if (!item || !item.url) {
					return;
				}
				var li = document.createElement('li');
				var meta = el('span', '', (item.title || '') + (item.savedAt ? ' (' + item.savedAt + ')' : ''));
				var link = el('a', '', i18n.openReviewBtn || 'Open Graded Review');
				link.href = item.url;
				li.appendChild(meta);
				li.appendChild(link);
				recentList.appendChild(li);
			});
			recentBox.hidden = false;
		} catch (e) {
			recentBox.hidden = true;
		}
	}

	function fetchWorksheetByPin(pin) {
		var cleanPin = String(pin || '').trim().toUpperCase();
		if (!cleanPin) {
			showAlert(i18n.enterPinError || 'Please enter the worksheet PIN.');
			return Promise.resolve(null);
		}

		showAlert('');
		if (lookupBtn) {
			lookupBtn.disabled = true;
		}

		return window.fetch(restBase + '/worksheet/' + encodeURIComponent(cleanPin), {
			method: 'GET',
			headers: { Accept: 'application/json' }
		})
			.then(function (resp) {
				return resp.json().then(function (data) {
					if (!resp.ok) {
						throw new Error((data && data.message) || i18n.networkError || 'Error loading worksheet.');
					}
					return data;
				});
			})
			.then(function (data) {
				state.worksheet = data.worksheet;
				state.questions = Array.isArray(data.questions) ? data.questions : [];
				renderPreview(state.worksheet);
				return data;
			})
			.catch(function (err) {
				state.worksheet = null;
				state.questions = [];
				if (previewBox) {
					previewBox.hidden = true;
				}
				showAlert(err.message || i18n.networkError || 'Could not load worksheet.');
				return null;
			})
			.finally(function () {
				if (lookupBtn) {
					lookupBtn.disabled = false;
				}
			});
	}

	function renderPreview(ws) {
		if (!previewBox || !ws) {
			return;
		}
		var isExam = ws.mode === 'exam';
		previewMode.textContent = isExam ? (i18n.examModeBadge || 'Exam Mode') : (i18n.practiceModeBadge || 'Practice Mode');
		var timeText = ws.time_limit_minutes > 0
			? ws.time_limit_minutes + ' ' + (i18n.minutesShort || 'min')
			: (i18n.unlimitedTime || 'No time limit');
		previewMeta.textContent = ws.question_count + ' ' + (i18n.questionsWord || 'questions') + ' · ' + timeText;
		previewTitle.textContent = ws.title || '';
		previewDesc.textContent = ws.description || '';
		previewBox.hidden = false;
	}

	function countAnswered() {
		var count = 0;
		state.questions.forEach(function (q) {
			var ans = state.answers[q.id];
			if (ans === null || typeof ans === 'undefined') {
				return;
			}
			var runnerExts = window.gradenityRunnerExtensions || {};
			if (runnerExts[q.question_type] && typeof runnerExts[q.question_type].isAnswered === 'function') {
				if (runnerExts[q.question_type].isAnswered(ans)) {
					count += 1;
				}
				return;
			}
			if (typeof ans === 'boolean' || typeof ans === 'number') {
				count += 1;
			} else if (typeof ans === 'string' && ans.trim().length > 0) {
				count += 1;
			} else if (Array.isArray(ans)) {
				var hasVal = ans.some(function (v) {
					return v !== null && typeof v !== 'undefined' && String(v).trim().length > 0;
				});
				if (hasVal) {
					count += 1;
				}
			}
		});
		return count;
	}

	function updateProgress() {
		if (!progressEl) {
			return;
		}
		var answered = countAnswered();
		var total = state.questions.length;
		progressEl.textContent = (i18n.answeredProgress || 'Answered:') + ' ' + answered + ' / ' + total;
	}

	function formatSeconds(sec) {
		var s = Math.max(0, Math.floor(sec));
		var mins = Math.floor(s / 60);
		var rem = s % 60;
		return String(mins).padStart(2, '0') + ':' + String(rem).padStart(2, '0');
	}

	function startTimer() {
		if (!state.worksheet || !state.worksheet.time_limit_minutes || state.worksheet.time_limit_minutes <= 0) {
			return;
		}
		var limitSeconds = state.worksheet.time_limit_minutes * 60;
		if (timerEl) {
			timerEl.hidden = false;
		}

		var tick = function () {
			if (state.isFinished) {
				window.clearInterval(state.timerHandle);
				return;
			}
			var elapsed = (Date.now() - state.startedAtMs) / 1000;
			var left = Math.max(0, limitSeconds - elapsed);
			if (timerEl) {
				timerEl.textContent = (i18n.timeRemaining || 'Time left:') + ' ' + formatSeconds(left);
				if (left <= 60) {
					timerEl.className = 'gd-badge gd-badge--alert';
				}
			}
			if (left <= 0) {
				window.clearInterval(state.timerHandle);
				showAlert(i18n.timeUpSubmitting || 'Time is up. Submitting automatically...');
				submitWorksheet(true);
			}
		};

		tick();
		state.timerHandle = window.setInterval(tick, 1000);
	}

	function initAntiCheat() {
		if (!state.worksheet || !state.worksheet.anti_cheat_enabled) {
			return;
		}

		if (antiCheatBanner) {
			antiCheatBanner.textContent = i18n.antiCheatNotice || 'Exam mode active.';
			antiCheatBanner.hidden = false;
		}

		var markLeave = function () {
			if (state.isFinished || state.awayStartMs > 0) {
				return;
			}
			state.awayStartMs = Date.now();
			state.tabSwitches += 1;
			saveAttemptLocally();
		};

		var markReturn = function () {
			if (state.isFinished || state.awayStartMs === 0) {
				return;
			}
			var deltaSec = Math.max(1, Math.round((Date.now() - state.awayStartMs) / 1000));
			state.awaySeconds += deltaSec;
			state.awayStartMs = 0;
			saveAttemptLocally();
			if (antiCheatBanner) {
				antiCheatBanner.textContent = i18n.tabSwitchRecorded || 'Window focus change noted.';
			}
		};

		document.addEventListener('visibilitychange', function () {
			if (document.hidden) {
				markLeave();
			} else {
				markReturn();
			}
		});

		window.addEventListener('blur', markLeave);
		window.addEventListener('focus', markReturn);

		if (questionsList) {
			['copy', 'cut', 'contextmenu'].forEach(function (evtName) {
				questionsList.addEventListener(evtName, function (evt) {
					evt.preventDefault();
				});
			});
		}
	}

	function renderQuestions() {
		if (!questionsList) {
			return;
		}
		questionsList.textContent = '';

		var isProtected = Boolean(state.worksheet && state.worksheet.anti_cheat_enabled);

		state.questions.forEach(function (q, idx) {
			var qId = q.id;
			var qData = q.question_data || {};
			var card = el('article', 'gd-sq-card' + (isProtected ? ' gd-sq-card--protected' : ''));

			var head = el('div', 'gd-sq-head');
			head.appendChild(el('span', 'gd-sq-num', (i18n.question || 'Question') + ' #' + (idx + 1)));
			head.appendChild(el('span', 'gd-text-muted', Number(q.points || 0).toFixed(1) + ' ' + (i18n.points || 'pts')));
			card.appendChild(head);

			if (qData.prompt) {
				card.appendChild(el('p', 'gd-sq-prompt', qData.prompt));
			}

			if (q.question_type === 'single_choice' || q.question_type === 'multiple_choice') {
				var isSingle = q.question_type === 'single_choice';
				var list = el('div', 'gd-choice-list');
				var options = Array.isArray(qData.options) ? qData.options : [];
				var currentVal = state.answers[qId];

				options.forEach(function (optText, oIdx) {
					var isSelected = isSingle
						? (typeof currentVal === 'number' && currentVal === oIdx)
						: (Array.isArray(currentVal) && currentVal.indexOf(oIdx) !== -1);

					var label = el('label', 'gd-choice-item' + (isSelected ? ' gd-choice-item--selected' : ''));
					var inp = document.createElement('input');
					inp.type = isSingle ? 'radio' : 'checkbox';
					if (isSingle) {
						inp.name = 'gd_sq_' + qId;
					}
					inp.checked = isSelected;

					inp.addEventListener('change', function () {
						if (isSingle) {
							state.answers[qId] = oIdx;
							var siblings = list.querySelectorAll('.gd-choice-item');
							siblings.forEach(function (node) { node.classList.remove('gd-choice-item--selected'); });
							label.classList.add('gd-choice-item--selected');
						} else {
							var arr = Array.isArray(state.answers[qId]) ? state.answers[qId].slice() : [];
							var pos = arr.indexOf(oIdx);
							if (inp.checked && pos === -1) {
								arr.push(oIdx);
							} else if (!inp.checked && pos !== -1) {
								arr.splice(pos, 1);
							}
							state.answers[qId] = arr;
							label.classList.toggle('gd-choice-item--selected', inp.checked);
						}
						saveAttemptLocally();
						updateProgress();
					});

					label.appendChild(inp);
					label.appendChild(el('span', '', optText));
					list.appendChild(label);
				});

				card.appendChild(list);
			} else if (q.question_type === 'true_false') {
				var tfList = el('div', 'gd-choice-list');
				[true, false].forEach(function (boolVal) {
					var selected = typeof state.answers[qId] === 'boolean' && state.answers[qId] === boolVal;
					var lbl = el('label', 'gd-choice-item' + (selected ? ' gd-choice-item--selected' : ''));
					var radio = document.createElement('input');
					radio.type = 'radio';
					radio.name = 'gd_tf_' + qId;
					radio.checked = selected;

					radio.addEventListener('change', function () {
						state.answers[qId] = boolVal;
						var siblings = tfList.querySelectorAll('.gd-choice-item');
						siblings.forEach(function (node) { node.classList.remove('gd-choice-item--selected'); });
						lbl.classList.add('gd-choice-item--selected');
						saveAttemptLocally();
						updateProgress();
					});

					lbl.appendChild(radio);
					lbl.appendChild(el('span', '', boolVal ? (i18n.trueLabel || 'True') : (i18n.falseLabel || 'False')));
					tfList.appendChild(lbl);
				});
				card.appendChild(tfList);
			} else if (q.question_type === 'short_text') {
				var txtInp = el('input', 'gd-input');
				txtInp.type = 'text';
				txtInp.placeholder = i18n.shortPlaceholder || 'Type your answer...';
				txtInp.value = typeof state.answers[qId] === 'string' ? state.answers[qId] : '';
				txtInp.addEventListener('input', function () {
					state.answers[qId] = txtInp.value;
					saveAttemptLocally();
					updateProgress();
				});
				card.appendChild(txtInp);
			} else if (q.question_type === 'pairing') {
				var leftItems = Array.isArray(qData.left_items) ? qData.left_items : [];
				var rightOptions = Array.isArray(qData.right_options) ? qData.right_options : [];
				var currentPairs = Array.isArray(state.answers[qId]) ? state.answers[qId].slice() : [];
				var pairWrap = el('div', 'gd-pair-list');

				leftItems.forEach(function (leftText, pIdx) {
					var row = el('div', 'gd-pair-item');
					row.appendChild(el('span', '', leftText));

					var sel = el('select', 'gd-select');
					var emptyOpt = document.createElement('option');
					emptyOpt.value = '';
					emptyOpt.textContent = i18n.chooseMatch || '— Select match —';
					sel.appendChild(emptyOpt);

					rightOptions.forEach(function (rText) {
						var opt = document.createElement('option');
						opt.value = rText;
						opt.textContent = rText;
						if (currentPairs[pIdx] === rText) {
							opt.selected = true;
						}
						sel.appendChild(opt);
					});

					sel.addEventListener('change', function () {
						if (!Array.isArray(state.answers[qId])) {
							state.answers[qId] = new Array(leftItems.length).fill('');
						}
						state.answers[qId][pIdx] = sel.value;
						saveAttemptLocally();
						updateProgress();
					});

					row.appendChild(sel);
					pairWrap.appendChild(row);
				});

				card.appendChild(pairWrap);
			} else if (q.question_type === 'fill_blank') {
				var segments = Array.isArray(qData.segments) ? qData.segments : [];
				var blanksCount = Number(qData.blanks || 0);
				var savedBlanks = Array.isArray(state.answers[qId]) ? state.answers[qId].slice() : [];
				var para = el('div', 'gd-blank-paragraph');

				segments.forEach(function (segText, sIdx) {
					if (segText) {
						para.appendChild(document.createTextNode(segText));
					}
					if (sIdx < blanksCount) {
						var bInp = el('input', 'gd-input gd-blank-input');
						bInp.type = 'text';
						bInp.placeholder = i18n.blankPlaceholder || 'Fill in...';
						bInp.value = typeof savedBlanks[sIdx] === 'string' ? savedBlanks[sIdx] : '';
						bInp.addEventListener('input', function () {
							if (!Array.isArray(state.answers[qId])) {
								state.answers[qId] = new Array(blanksCount).fill('');
							}
							state.answers[qId][sIdx] = bInp.value;
							saveAttemptLocally();
							updateProgress();
						});
						para.appendChild(bInp);
					}
				});

				card.appendChild(para);
			} else {
				var runnerExts = window.gradenityRunnerExtensions || {};
				var rExt = runnerExts[q.question_type];
				if (rExt && typeof rExt.render === 'function') {
					rExt.render(card, q, state.answers[qId], function (nextVal) {
						state.answers[qId] = nextVal;
						saveAttemptLocally();
						updateProgress();
					});
				}
			}

			questionsList.appendChild(card);
		});

		updateProgress();
	}

	function beginWorksheet() {
		var saved = loadAttemptLocally(state.worksheet.access_pin);
		if (saved && saved.answers) {
			state.answers = saved.answers;
			state.startedAtMs = saved.startedAtMs || Date.now();
			state.tabSwitches = Number(saved.tabSwitches || 0);
			state.awaySeconds = Number(saved.awaySeconds || 0);
			if (autosaveNote) {
				autosaveNote.textContent = i18n.restoredLocally || 'Previous answers restored.';
			}
		} else {
			state.answers = {};
			state.startedAtMs = Date.now();
			state.tabSwitches = 0;
			state.awaySeconds = 0;
		}

		entrySection.hidden = true;
		activeSection.hidden = false;
		if (statusBar) {
			statusBar.hidden = false;
		}

		activeModeBadge.textContent = state.worksheet.mode === 'exam'
			? (i18n.examModeBadge || 'Exam Mode')
			: (i18n.practiceModeBadge || 'Practice Mode');
		activeStudentMeta.textContent = state.studentName + (state.studentClass ? ' · ' + state.studentClass : '');
		activeTitle.textContent = state.worksheet.title || '';
		activeDesc.textContent = state.worksheet.description || '';

		saveAttemptLocally();
		renderQuestions();
		startTimer();
		initAntiCheat();
	}

	function renderResult(data) {
		state.isFinished = true;
		if (state.timerHandle) {
			window.clearInterval(state.timerHandle);
		}
		clearAttemptLocally(state.worksheet.access_pin);
		storeRecentReview(data.worksheet_title, data.review_url, data.grade_label || data.final_grade);

		activeSection.hidden = true;
		if (statusBar) {
			statusBar.hidden = true;
		}
		showAlert('');

		resultSection.textContent = '';
		resultSection.appendChild(el('h2', 'gd-runner-title', i18n.submittedHeading || 'Worksheet submitted calmly.'));

		if (data.show_immediate) {
			var kpiGrid = el('div', 'gd-review-kpi-grid');

			var kpiScore = el('div', 'gd-review-kpi');
			kpiScore.appendChild(el('span', 'gd-text-muted', i18n.practiceScoreLabel || 'Your Score'));
			kpiScore.appendChild(el('strong', '', Number(data.total_score || 0).toFixed(1) + ' / ' + Number(data.max_score || 0).toFixed(1)));
			kpiGrid.appendChild(kpiScore);

			var kpiPct = el('div', 'gd-review-kpi');
			kpiPct.appendChild(el('span', 'gd-text-muted', '%'));
			kpiPct.appendChild(el('strong', '', Number(data.percentage || 0).toFixed(1) + '%'));
			kpiGrid.appendChild(kpiPct);

			var kpiGrade = el('div', 'gd-review-kpi gd-review-kpi--grade');
			kpiGrade.appendChild(el('span', 'gd-text-muted', i18n.gradeLabel || 'Grade'));
			kpiGrade.appendChild(el('strong', '', data.grade_label || data.final_grade || '—'));
			kpiGrid.appendChild(kpiGrade);

			resultSection.appendChild(kpiGrid);
		} else {
			resultSection.appendChild(el('p', 'gd-text-muted', i18n.examPendingNote || 'Your answers have been saved.'));
		}

		var tokenBox = el('div', 'gd-token-box');
		tokenBox.appendChild(el('span', 'gd-label', i18n.reviewLinkLabel || 'Your Personal Review Link'));

		var row = el('div', 'gd-token-row');
		var urlInput = el('input', 'gd-input');
		urlInput.type = 'text';
		urlInput.readOnly = true;
		urlInput.value = data.review_url || '';

		var copyBtn = el('button', 'gd-btn gd-btn--secondary', i18n.copyBtn || 'Copy Link');
		copyBtn.type = 'button';
		copyBtn.addEventListener('click', function () {
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(urlInput.value).then(function () {
					copyBtn.textContent = i18n.copiedBtn || 'Copied!';
				});
			} else {
				urlInput.select();
				document.execCommand('copy');
				copyBtn.textContent = i18n.copiedBtn || 'Copied!';
			}
		});

		row.appendChild(urlInput);
		row.appendChild(copyBtn);
		tokenBox.appendChild(row);

		var openBtn = el('a', 'gd-btn gd-btn--primary', i18n.openReviewBtn || 'Open Graded Review');
		openBtn.href = data.review_url || '#';
		tokenBox.appendChild(openBtn);

		resultSection.appendChild(tokenBox);
		resultSection.hidden = false;
	}

	function submitWorksheet(isAutoSubmit) {
		if (state.isSubmitting || state.isFinished || !state.worksheet) {
			return;
		}
		if (!isAutoSubmit && !window.confirm(i18n.confirmSubmit || 'Submit your answers?')) {
			return;
		}

		state.isSubmitting = true;
		if (submitBtn) {
			submitBtn.disabled = true;
			submitBtn.textContent = i18n.submitting || 'Submitting...';
		}

		var durationSeconds = Math.max(1, Math.round((Date.now() - state.startedAtMs) / 1000));
		var currentUrl = window.location.href;

		window.fetch(restBase + '/submit', {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
				Accept: 'application/json'
			},
			body: JSON.stringify({
				access_pin: state.worksheet.access_pin,
				student_name: state.studentName,
				student_class: state.studentClass,
				answers: state.answers,
				tab_switches: state.tabSwitches,
				away_seconds: state.awaySeconds,
				duration_seconds: durationSeconds,
				return_url: currentUrl
			})
		})
			.then(function (resp) {
				return resp.json().then(function (data) {
					if (!resp.ok) {
						throw new Error((data && data.message) || i18n.networkError || 'Submission failed.');
					}
					return data;
				});
			})
			.then(function (data) {
				renderResult(data);
			})
			.catch(function (err) {
				showAlert(err.message || i18n.networkError || 'Submission failed.');
				state.isSubmitting = false;
				if (submitBtn) {
					submitBtn.disabled = false;
					submitBtn.textContent = i18n.submitLabel || 'Submit Worksheet';
				}
			});
	}

	if (lookupBtn) {
		lookupBtn.addEventListener('click', function () {
			fetchWorksheetByPin(pinInput ? pinInput.value : '');
		});
	}

	if (entryForm) {
		entryForm.addEventListener('submit', function (evt) {
			evt.preventDefault();
			var pin = pinInput ? pinInput.value.trim().toUpperCase() : '';
			var name = nameInput ? nameInput.value.trim() : '';
			var cls = classInput ? classInput.value.trim() : '';

			if (!pin) {
				showAlert(i18n.enterPinError || 'Please enter the worksheet PIN.');
				return;
			}
			if (!name) {
				showAlert(i18n.enterNameError || 'Please enter your name.');
				return;
			}

			state.studentName = name;
			state.studentClass = cls;

			if (state.worksheet && state.worksheet.access_pin === pin) {
				beginWorksheet();
			} else {
				if (startBtn) {
					startBtn.disabled = true;
				}
				fetchWorksheetByPin(pin).then(function (data) {
					if (startBtn) {
						startBtn.disabled = false;
					}
					if (data && data.worksheet) {
						beginWorksheet();
					}
				});
			}
		});
	}

	if (questionsForm) {
		questionsForm.addEventListener('submit', function (evt) {
			evt.preventDefault();
			submitWorksheet(false);
		});
	}

	renderRecentReviews();

	var urlParams = (typeof URLSearchParams !== 'undefined') ? new URLSearchParams(window.location.search) : null;
	var urlPin = urlParams ? (urlParams.get('gd_pin') || '') : '';
	var initialPin = (config.initialPin || appEl.getAttribute('data-initial-pin') || urlPin || '').trim().toUpperCase();
	if (initialPin) {
		if (pinInput && !pinInput.value) {
			pinInput.value = initialPin;
		}
		fetchWorksheetByPin(initialPin);
	}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', bootRunner);
	} else {
		bootRunner();
	}
})();
