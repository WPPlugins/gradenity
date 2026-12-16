/**
 * Gradenity Gradebook: Class Tabs, Hungarian ABC Kréta Dictation Mode,
 * and Teacher Manual Score Override Modal.
 * Zero external dependencies. Safe DOM construction only.
 */
(function () {
	'use strict';

	var app = document.getElementById('gradenity-gradebook-app');
	if (!app) {
		return;
	}

	var config = window.gradenityGradebookConfig || {};
	var i18n = config.i18n || {};

	var rawSubs = app.getAttribute('data-submissions') || '[]';
	var worksheetId = app.getAttribute('data-worksheet-id') || '0';
	var maxScore = parseFloat(app.getAttribute('data-max-score') || '0') || 0;
	var allSubmissions = [];

	try {
		var parsed = JSON.parse(rawSubs);
		if (Array.isArray(parsed)) {
			allSubmissions = parsed;
		}
	} catch (e) {
		allSubmissions = [];
	}

	var huCollator = (typeof Intl !== 'undefined' && Intl.Collator)
		? new Intl.Collator('hu', { sensitivity: 'base', numeric: true })
		: null;

	function compareHungarian(a, b) {
		var nameA = (a.student_name || '').trim();
		var nameB = (b.student_name || '').trim();
		if (huCollator) {
			return huCollator.compare(nameA, nameB);
		}
		return nameA.localeCompare(nameB);
	}

	var kpiCount = document.getElementById('gd-gb-kpi-count');
	var kpiPct = document.getElementById('gd-gb-kpi-pct');
	var kpiScore = document.getElementById('gd-gb-kpi-score');
	var kpiFlags = document.getElementById('gd-gb-kpi-flags');

	var tabButtons = document.querySelectorAll('.gd-gb-tab');
	var searchInput = document.getElementById('gd-gb-search');
	var btnTable = document.getElementById('gd-gb-btn-table');
	var btnKreta = document.getElementById('gd-gb-btn-kreta');

	var tableView = document.getElementById('gd-gb-table-view');
	var tableBody = document.getElementById('gd-gb-table-body');

	var kretaView = document.getElementById('gd-gb-kreta-view');
	var kretaList = document.getElementById('gd-kreta-list');
	var kretaCard = document.getElementById('gd-kreta-active-card');
	var kretaProgress = document.getElementById('gd-kreta-progress');
	var kretaPrev = document.getElementById('gd-kreta-prev');
	var kretaNext = document.getElementById('gd-kreta-next');
	var kretaMarkNext = document.getElementById('gd-kreta-mark-next');

	var modal = document.getElementById('gd-override-modal');
	var modalClose = document.getElementById('gd-override-close');
	var modalSubtitle = document.getElementById('gd-override-subtitle');
	var modalSubId = document.getElementById('gd-override-submission-id');
	var modalPointsJson = document.getElementById('gd-override-points-json');
	var modalAnswersList = document.getElementById('gd-override-answers-list');
	var modalComment = document.getElementById('gd-override-comment');
	var modalLiveTotal = document.getElementById('gd-override-live-total');
	var modalLiveMax = document.getElementById('gd-override-live-max');
	var modalForm = document.getElementById('gd-override-form');

	var state = {
		activeClass: 'all',
		searchQuery: '',
		viewMode: 'table',
		kretaIndex: 0,
		kretaEntered: {},
		overrideMap: {}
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

	function loadKretaProgress() {
		if (!window.sessionStorage) {
			return;
		}
		try {
			var raw = window.sessionStorage.getItem('gd_kreta_done_' + worksheetId);
			var parsed = JSON.parse(raw || '{}');
			if (parsed && typeof parsed === 'object') {
				state.kretaEntered = parsed;
			}
		} catch (e) {
			state.kretaEntered = {};
		}
	}

	function saveKretaProgress() {
		if (!window.sessionStorage) {
			return;
		}
		try {
			window.sessionStorage.setItem('gd_kreta_done_' + worksheetId, JSON.stringify(state.kretaEntered));
		} catch (e) {
			// Ignore sessionStorage errors.
		}
	}

	function formatDuration(sec) {
		var s = Math.max(0, Number(sec || 0));
		var m = Math.floor(s / 60);
		var r = s % 60;
		return m + 'm ' + String(r).padStart(2, '0') + 's';
	}

	function getFilteredRows() {
		var q = state.searchQuery.trim().toLowerCase();
		var rows = allSubmissions.filter(function (row) {
			if (state.activeClass !== 'all' && row.student_class !== state.activeClass) {
				return false;
			}
			if (q) {
				var hay = (row.student_name + ' ' + row.student_class).toLowerCase();
				if (hay.indexOf(q) === -1) {
					return false;
				}
			}
			return true;
		});
		rows.sort(compareHungarian);
		return rows;
	}

	function updateKpis(rows) {
		var visible = rows;
		var count = rows.length;
		var sumPct = 0;
		var sumScore = 0;
		var flags = 0;

		visible.forEach(function (r) {
			sumPct += Number(r.percentage || 0);
			sumScore += Number(r.total_score || 0);
			if (Number(r.tab_switches || 0) > 0 || r.grading_status === 'needs_review') {
				flags += 1;
			}
		});

		var avgPct = visible.length > 0 ? (sumPct / visible.length) : 0;
		var avgScore = visible.length > 0 ? (sumScore / visible.length) : 0;

		if (kpiCount) {
			kpiCount.textContent = String(count);
		}
		if (kpiPct) {
			kpiPct.textContent = avgPct.toFixed(1) + '%';
		}
		if (kpiScore) {
			kpiScore.textContent = avgScore.toFixed(1) + ' / ' + maxScore.toFixed(1);
		}
		if (kpiFlags) {
			kpiFlags.textContent = String(flags);
		}
	}

	function statusBadge(status) {
		if (status === 'approved') {
			return el('span', 'gd-badge gd-badge--correct', i18n.statusApproved || 'Approved');
		}
		if (status === 'needs_review') {
			return el('span', 'gd-badge gd-badge--partial', i18n.statusNeedsReview || 'Needs Review');
		}
		return el('span', 'gd-badge gd-badge--correct', i18n.statusAutoGraded || 'Auto-Graded');
	}

	function renderTable(rows) {
		if (!tableBody) {
			return;
		}
		tableBody.textContent = '';

		if (rows.length === 0) {
			var emptyTr = document.createElement('tr');
			var emptyTd = el('td', 'gd-text-muted', i18n.noMatchingRows || 'No submissions match this filter.');
			emptyTd.colSpan = 9;
			emptyTr.appendChild(emptyTd);
			tableBody.appendChild(emptyTr);
			return;
		}

		rows.forEach(function (row, idx) {
			var tr = document.createElement('tr');

			tr.appendChild(el('td', 'gd-text-muted', String(idx + 1)));

			var tdName = document.createElement('td');
			tdName.appendChild(el('strong', '', row.student_name));
			tr.appendChild(tdName);

			tr.appendChild(el('td', '', row.student_class));
			tr.appendChild(el('td', '', Number(row.total_score).toFixed(1) + ' / ' + Number(row.max_score).toFixed(1)));
			tr.appendChild(el('td', '', Number(row.percentage).toFixed(1) + '%'));

			var tdGrade = document.createElement('td');
			tdGrade.appendChild(el('span', 'gd-gb-grade-pill', row.final_grade || '—'));
			tr.appendChild(tdGrade);

			var tdFocus = document.createElement('td');
			var focusWrap = el('div', '');
			focusWrap.appendChild(el('span', 'gd-text-muted', formatDuration(row.duration_seconds)));
			if (Number(row.tab_switches) > 0) {
				var warn = el('span', 'gd-badge gd-badge--alert', row.tab_switches + '× ' + (i18n.tabSwitches || 'tab'));
				warn.style.marginLeft = '6px';
				focusWrap.appendChild(warn);
			}
			tdFocus.appendChild(focusWrap);
			tr.appendChild(tdFocus);

			var tdStatus = document.createElement('td');
			tdStatus.appendChild(statusBadge(row.grading_status));
			tr.appendChild(tdStatus);

			var tdActions = el('td', 'gd-gb-actions-cell');
			var inspectBtn = el('button', 'gd-btn gd-btn--secondary gd-btn-sm', i18n.inspectOverride || 'Inspect / Override');
			inspectBtn.type = 'button';
			inspectBtn.addEventListener('click', function () {
				openOverrideModal(row);
			});
			tdActions.appendChild(inspectBtn);

			if (row.review_url) {
				var reviewLink = el('a', 'gd-btn gd-btn--secondary gd-btn-sm', i18n.reviewBtn || 'Review');
				reviewLink.href = row.review_url;
				reviewLink.target = '_blank';
				reviewLink.rel = 'noopener noreferrer';
				tdActions.appendChild(reviewLink);
			}

			tr.appendChild(tdActions);
			tableBody.appendChild(tr);
		});
	}

	function renderKreta(rows) {
		if (!kretaList || !kretaCard) {
			return;
		}
		var visible = rows;
		kretaList.textContent = '';
		kretaCard.textContent = '';

		if (visible.length === 0) {
			kretaCard.appendChild(el('p', 'gd-text-muted', i18n.noMatchingRows || 'No students in this class filter.'));
			if (kretaProgress) {
				kretaProgress.textContent = '0 / 0';
			}
			return;
		}

		if (state.kretaIndex >= visible.length) {
			state.kretaIndex = visible.length - 1;
		}
		if (state.kretaIndex < 0) {
			state.kretaIndex = 0;
		}

		var doneCount = 0;
		visible.forEach(function (row, idx) {
			var isDone = Boolean(state.kretaEntered[row.id]);
			if (isDone) {
				doneCount += 1;
			}
			var isActive = idx === state.kretaIndex;
			var cls = 'gd-kreta-item' + (isActive ? ' gd-kreta-item--active' : '') + (isDone ? ' gd-kreta-item--done' : '');
			var li = el('li', cls);
			li.appendChild(el('span', '', (isDone ? '✓ ' : '') + (idx + 1) + '. ' + row.student_name));
			li.appendChild(el('strong', '', row.final_grade || '—'));
			li.addEventListener('click', function () {
				state.kretaIndex = idx;
				renderKreta(rows);
			});
			kretaList.appendChild(li);
		});

		if (kretaProgress) {
			kretaProgress.textContent = doneCount + ' / ' + visible.length + ' ' + (i18n.enteredWord || 'entered');
		}

		var active = visible[state.kretaIndex];
		var leftCol = el('div', '');
		leftCol.appendChild(el('span', 'gd-badge gd-badge--partial', active.student_class + ' · #' + (state.kretaIndex + 1) + ' / ' + visible.length));
		leftCol.appendChild(el('div', 'gd-kreta-student-name', active.student_name));
		leftCol.appendChild(
			el(
				'p',
				'gd-text-muted',
				Number(active.total_score).toFixed(1) + ' / ' + Number(active.max_score).toFixed(1) + ' pts (' + Number(active.percentage).toFixed(1) + '%)'
			)
		);
		if (Number(active.tab_switches) > 0) {
			leftCol.appendChild(
				el('span', 'gd-badge gd-badge--alert', active.tab_switches + '× ' + (i18n.tabSwitches || 'tab switches') + ' (' + active.away_seconds + 's)')
			);
		}

		var rightCol = el('div', 'gd-kreta-grade-box');
		rightCol.appendChild(el('span', 'gd-kreta-grade-big', active.final_grade || '—'));
		rightCol.appendChild(el('span', 'gd-kreta-grade-sub', active.grade_label || ''));

		kretaCard.appendChild(leftCol);
		kretaCard.appendChild(rightCol);
	}

	function openOverrideModal(row) {
		if (!modal || !modalAnswersList) {
			return;
		}
		state.overrideMap = {};
		if (modalSubtitle) {
			modalSubtitle.textContent = row.student_name + ' · ' + row.student_class;
		}
		if (modalSubId) {
			modalSubId.value = String(row.id);
		}
		var gbHooksModal = window.gradenityGradebookHooks || {};
		if (typeof gbHooksModal.onOpenModal === 'function') {
			gbHooksModal.onOpenModal(row);
		}
		if (modalComment) {
			modalComment.value = row.teacher_comment || '';
		}
		if (modalLiveMax) {
			modalLiveMax.textContent = '/ ' + Number(row.max_score || maxScore).toFixed(1) + ' pts';
		}

		modalAnswersList.textContent = '';

		var answers = Array.isArray(row.answers) ? row.answers : [];
		answers.forEach(function (ans, idx) {
			state.overrideMap[ans.answer_id] = Number(ans.points_awarded || 0);

			var card = el('div', 'gd-override-item');
			var head = el('div', 'gd-override-item-head');
			var titleWrap = el('div', 'gd-override-title-wrap');
			var qStatusCls = 'gd-badge gd-override-q-badge ';
			var qStatusTxt = '';
			if (Number(ans.is_correct) === 1) {
				qStatusCls += 'gd-badge--correct';
				qStatusTxt = i18n.statusCorrect || 'Correct';
			} else if (Number(ans.is_correct) === 2) {
				qStatusCls += 'gd-badge--partial';
				qStatusTxt = i18n.statusPartial || 'Partial credit';
			} else {
				qStatusCls += 'gd-badge--alert';
				qStatusTxt = i18n.statusIncorrect || 'Incorrect';
			}
			var qBadge = el('span', qStatusCls, qStatusTxt);
			qBadge.style.marginRight = '8px';
			titleWrap.appendChild(qBadge);
			titleWrap.appendChild(el('strong', '', '#' + (idx + 1) + ' ' + (ans.prompt || '')));
			head.appendChild(titleWrap);

			var ptsBox = el('label', 'gd-override-pts-box');
			var inp = el('input', 'gd-input gd-override-pts-input');
			inp.type = 'number';
			inp.min = '0';
			inp.max = String(ans.max_points || 100);
			inp.step = '0.5';
			inp.value = String(Number(ans.points_awarded || 0));
			inp.addEventListener('input', function () {
				var val = Math.max(0, parseFloat(inp.value) || 0);
				state.overrideMap[ans.answer_id] = val;
				syncOverrideTotals();
			});
			ptsBox.appendChild(inp);
			ptsBox.appendChild(el('span', 'gd-text-muted', '/ ' + Number(ans.max_points || 0).toFixed(1)));
			head.appendChild(ptsBox);
			card.appendChild(head);

			var ansLine = el('p', 'gd-text-muted', (i18n.studentAnswerLabel || 'Student answer:') + ' ' + (ans.student_formatted || '—'));
			ansLine.style.margin = '0 0 4px';
			card.appendChild(ansLine);

			var keyLine = el('p', '', (i18n.expectedAnswerLabel || 'Expected:') + ' ' + (ans.expected_formatted || '—'));
			keyLine.style.margin = '0';
			keyLine.style.fontSize = '13px';
			card.appendChild(keyLine);

			if (typeof gbHooksModal.onRenderAnswerCard === 'function') {
				gbHooksModal.onRenderAnswerCard(card, ans, i18n);
			}

			modalAnswersList.appendChild(card);
		});

		syncOverrideTotals();
		modal.hidden = false;
	}

	function syncOverrideTotals() {
		var sum = 0;
		Object.keys(state.overrideMap).forEach(function (key) {
			sum += Number(state.overrideMap[key] || 0);
		});
		if (modalLiveTotal) {
			modalLiveTotal.textContent = sum.toFixed(1);
		}
		if (modalPointsJson) {
			modalPointsJson.value = JSON.stringify(state.overrideMap);
		}
	}

	function renderAll() {
		var rows = getFilteredRows();
		updateKpis(rows);
		renderTable(rows);
		renderKreta(rows);
	}

	function setViewMode(mode) {
		state.viewMode = mode;
		if (tableView) {
			tableView.hidden = mode !== 'table';
		}
		if (kretaView) {
			kretaView.hidden = mode !== 'kreta';
		}
		if (btnTable) {
			btnTable.className = 'gd-btn gd-btn-sm ' + (mode === 'table' ? 'gd-btn--primary' : 'gd-btn--secondary');
		}
		if (btnKreta) {
			btnKreta.className = 'gd-btn gd-btn-sm ' + (mode === 'kreta' ? 'gd-btn--primary' : 'gd-btn--secondary');
		}
	}

	tabButtons.forEach(function (btn) {
		btn.addEventListener('click', function () {
			state.activeClass = btn.getAttribute('data-class') || 'all';
			state.kretaIndex = 0;
			tabButtons.forEach(function (b) {
				var active = b === btn;
				b.classList.toggle('gd-gb-tab--active', active);
				b.setAttribute('aria-selected', active ? 'true' : 'false');
			});
			var gbHooksTab = window.gradenityGradebookHooks || {};
			if (typeof gbHooksTab.onClassChange === 'function') {
				gbHooksTab.onClassChange(state.activeClass);
			}
			renderAll();
		});
	});

	if (searchInput) {
		searchInput.addEventListener('input', function () {
			state.searchQuery = searchInput.value || '';
			state.kretaIndex = 0;
			renderAll();
		});
	}

	if (btnTable) {
		btnTable.addEventListener('click', function () {
			setViewMode('table');
		});
	}

	if (btnKreta) {
		btnKreta.addEventListener('click', function () {
			setViewMode('kreta');
			renderAll();
		});
	}

	function stepKreta(delta, markCurrentDone) {
		var visible = getFilteredRows();
		if (visible.length === 0) {
			return;
		}
		if (markCurrentDone && visible[state.kretaIndex]) {
			state.kretaEntered[visible[state.kretaIndex].id] = true;
			saveKretaProgress();
		}
		state.kretaIndex = Math.max(0, Math.min(visible.length - 1, state.kretaIndex + delta));
		renderKreta(getFilteredRows());
	}

	if (kretaPrev) {
		kretaPrev.addEventListener('click', function () {
			stepKreta(-1, false);
		});
	}

	if (kretaNext) {
		kretaNext.addEventListener('click', function () {
			stepKreta(1, false);
		});
	}

	if (kretaMarkNext) {
		kretaMarkNext.addEventListener('click', function () {
			stepKreta(1, true);
		});
	}

	document.addEventListener('keydown', function (evt) {
		if (state.viewMode !== 'kreta' || (modal && !modal.hidden)) {
			return;
		}
		var tag = evt.target && evt.target.tagName ? evt.target.tagName.toLowerCase() : '';
		if (tag === 'input' || tag === 'textarea' || tag === 'select') {
			return;
		}
		if (evt.key === 'ArrowDown') {
			evt.preventDefault();
			stepKreta(1, false);
		} else if (evt.key === 'ArrowUp') {
			evt.preventDefault();
			stepKreta(-1, false);
		} else if (evt.key === ' ' || evt.key === 'Enter') {
			evt.preventDefault();
			stepKreta(1, true);
		}
	});

	if (modalClose && modal) {
		modalClose.addEventListener('click', function () {
			modal.hidden = true;
		});
		modal.addEventListener('click', function (evt) {
			if (evt.target === modal) {
				modal.hidden = true;
			}
		});
	}

	if (modalForm) {
		modalForm.addEventListener('submit', function () {
			syncOverrideTotals();
		});
	}

	loadKretaProgress();
	renderAll();
})();
