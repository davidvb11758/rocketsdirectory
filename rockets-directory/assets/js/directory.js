(function () {
	'use strict';

	var cfg = window.rocketsDirectory || {};
	var app = document.getElementById('rd-app');
	if (!app) {
		return;
	}

	var screens = app.querySelectorAll('[data-rd-screen]');
	var createGateForm = document.getElementById('rd-create-gate-form');
	var editGateForm = document.getElementById('rd-edit-gate-form');
	var playerForm = document.getElementById('rd-player-form');
	var formTitle = document.getElementById('rd-form-title');
	var formLead = document.getElementById('rd-form-lead');
	var modeInput = document.getElementById('rd_mode');
	var saveBtn = document.getElementById('rd-save-btn');

	function showScreen(name) {
		screens.forEach(function (el) {
			if (el.getAttribute('data-rd-screen') === name) {
				el.hidden = false;
			} else {
				el.hidden = true;
			}
		});
		app.setAttribute('data-screen', name);
		window.scrollTo({ top: app.offsetTop - 16, behavior: 'smooth' });
	}

	function setMessage(el, text, show) {
		if (!el) {
			return;
		}
		if (show && text) {
			el.textContent = text;
			el.hidden = false;
		} else {
			el.textContent = '';
			el.hidden = true;
		}
	}

	function i18n(key, fallback) {
		return (cfg.i18n && cfg.i18n[key]) || fallback || '';
	}

	function post(action, data) {
		var body = new FormData();
		body.append('action', action);
		body.append('nonce', cfg.nonce || '');
		Object.keys(data || {}).forEach(function (key) {
			var val = data[key];
			if (val === null || typeof val === 'undefined') {
				val = '';
			}
			body.append(key, val);
		});

		return fetch(cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: body
		}).then(function (res) {
			return res.json().then(function (json) {
				return { ok: res.ok, status: res.status, json: json };
			});
		});
	}

	function formToObject(form) {
		var fd = new FormData(form);
		var out = {};
		fd.forEach(function (value, key) {
			out[key] = typeof value === 'string' ? value.trim() : value;
		});
		return out;
	}

	function syncTeamage() {
		if (!playerForm) {
			return;
		}
		var teamInput = playerForm.elements.namedItem('team');
		var ageInput = playerForm.elements.namedItem('teamage');
		if (!teamInput || !ageInput) {
			return;
		}
		var team = String(teamInput.value || '').trim();
		ageInput.value = team.substring(0, 2);
	}

	function fillPlayerForm(player) {
		if (!playerForm || !player) {
			return;
		}
		Array.prototype.forEach.call(playerForm.elements, function (el) {
			if (!el.name || el.name === 'mode') {
				return;
			}
			if (Object.prototype.hasOwnProperty.call(player, el.name)) {
				var v = player[el.name];
				v = v === null || typeof v === 'undefined' ? '' : String(v);
				if (el.tagName === 'SELECT' && v) {
					var exists = false;
					Array.prototype.forEach.call(el.options, function (opt) {
						if (opt.value === v) {
							exists = true;
						}
					});
					if (!exists) {
						var opt = document.createElement('option');
						opt.value = v;
						opt.textContent = v;
						el.appendChild(opt);
					}
				}
				el.value = v;
			}
		});
		syncTeamage();
		var statusInput = playerForm.elements.namedItem('status');
		if (statusInput && !statusInput.value) {
			statusInput.value = 'a';
		}
	}

	function clearPlayerForm() {
		if (!playerForm) {
			return;
		}
		playerForm.reset();
		setMessage(document.getElementById('rd-form-error'), '', false);
		setMessage(document.getElementById('rd-form-success'), '', false);
	}

	var REQUIRED_FIELDS = ['team', 'p_fname', 'p_lname', 'p_dob', 'par1_email', 'role', 'status', 'pract_w_t'];

	function validateRequired(data) {
		var missing = [];
		REQUIRED_FIELDS.forEach(function (name) {
			var val = data[name];
			if (val === null || typeof val === 'undefined' || String(val).trim() === '') {
				missing.push(name);
			}
		});
		if (!data.p_id || String(data.p_id).trim() === '') {
			missing.push('p_id');
		}
		return missing;
	}

	function openCreateForm(payload) {
		clearPlayerForm();
		modeInput.value = 'create';
		formTitle.textContent = 'New Player/Coach';
		formLead.textContent = 'Complete the details and save. Required fields are marked with *.';
		fillPlayerForm({
			p_id: payload.p_id,
			p_fname: payload.p_fname,
			p_lname: payload.p_lname,
			p_dob: payload.p_dob,
			status: 'a',
			teamage: ''
		});
		['p_id', 'p_fname', 'p_lname', 'p_dob'].forEach(function (name) {
			var input = playerForm.elements.namedItem(name);
			if (input && input.type !== 'hidden') {
				input.readOnly = true;
			}
		});
		showScreen('form');
	}

	function openEditForm(player) {
		clearPlayerForm();
		modeInput.value = 'edit';
		formTitle.textContent = 'Edit Player/Coach';
		formLead.textContent = 'Update the record and save. Required fields are marked with *.';
		fillPlayerForm(player);
		['p_fname', 'p_lname', 'p_dob'].forEach(function (name) {
			var input = playerForm.elements.namedItem(name);
			if (input) {
				input.readOnly = false;
			}
		});
		showScreen('form');
	}

	app.addEventListener('click', function (e) {
		var btn = e.target.closest('[data-rd-goto]');
		if (!btn || !app.contains(btn)) {
			return;
		}
		e.preventDefault();
		var target = btn.getAttribute('data-rd-goto');
		if (target === 'gate') {
			setMessage(document.getElementById('rd-create-gate-error'), '', false);
			setMessage(document.getElementById('rd-edit-gate-error'), '', false);
		}
		showScreen(target);
	});

	if (createGateForm) {
		createGateForm.addEventListener('submit', function (e) {
			e.preventDefault();
			var err = document.getElementById('rd-create-gate-error');
			setMessage(err, '', false);
			var data = formToObject(createGateForm);
			var submit = createGateForm.querySelector('[type="submit"]');
			submit.disabled = true;
			submit.textContent = i18n('loading', 'Loading…');

			post('rockets_dir_check_id', data)
				.then(function (res) {
					if (!res.json || !res.json.success) {
						var msg =
							(res.json && res.json.data && res.json.data.message) ||
							i18n('errorGeneric', 'Something went wrong.');
						setMessage(err, msg, true);
						return;
					}
					openCreateForm(res.json.data);
				})
				.catch(function () {
					setMessage(err, i18n('errorGeneric', 'Something went wrong.'), true);
				})
				.finally(function () {
					submit.disabled = false;
					submit.textContent = 'Continue';
				});
		});
	}

	if (editGateForm) {
		editGateForm.addEventListener('submit', function (e) {
			e.preventDefault();
			var err = document.getElementById('rd-edit-gate-error');
			setMessage(err, '', false);
			var data = formToObject(editGateForm);
			var submit = editGateForm.querySelector('[type="submit"]');
			submit.disabled = true;
			submit.textContent = i18n('loading', 'Loading…');

			post('rockets_dir_lookup', data)
				.then(function (res) {
					if (!res.json || !res.json.success) {
						var msg =
							(res.json && res.json.data && res.json.data.message) ||
							i18n('notFound', 'No player found with that Player ID.');
						setMessage(err, msg, true);
						return;
					}
					openEditForm(res.json.data.player);
				})
				.catch(function () {
					setMessage(err, i18n('errorGeneric', 'Something went wrong.'), true);
				})
				.finally(function () {
					submit.disabled = false;
					submit.textContent = 'Load Player';
				});
		});
	}

	if (playerForm) {
		var teamField = playerForm.elements.namedItem('team');
		if (teamField) {
			teamField.addEventListener('input', syncTeamage);
			teamField.addEventListener('change', syncTeamage);
		}

		playerForm.addEventListener('submit', function (e) {
			e.preventDefault();
			var err = document.getElementById('rd-form-error');
			var ok = document.getElementById('rd-form-success');
			setMessage(err, '', false);
			setMessage(ok, '', false);

			syncTeamage();

			var data = formToObject(playerForm);
			var mode = data.mode === 'edit' ? 'edit' : 'create';
			var action = mode === 'edit' ? 'rockets_dir_update' : 'rockets_dir_create';
			delete data.mode;

			if (!data.status || String(data.status).trim() === '') {
				data.status = 'a';
			}
			if (data.role) {
				data.role = String(data.role).trim().toUpperCase();
			}

			var missing = validateRequired(data);
			if (missing.length) {
				setMessage(err, 'Please fill required fields: ' + missing.join(', '), true);
				return;
			}

			saveBtn.disabled = true;
			saveBtn.textContent = i18n('saving', 'Saving…');

			post(action, data)
				.then(function (res) {
					if (!res.json || !res.json.success) {
						var msg =
							(res.json && res.json.data && res.json.data.message) ||
							i18n('errorGeneric', 'Something went wrong.');
						setMessage(err, msg, true);
						return;
					}
					var player = res.json.data.player;
					if (player) {
						fillPlayerForm(player);
						modeInput.value = 'edit';
						formTitle.textContent = 'Edit Player/Coach';
						formLead.textContent =
							'Update the record and save. Required fields are marked with *.';
					}
					setMessage(
						ok,
						(res.json.data && res.json.data.message) || i18n('saved', 'Player saved successfully.'),
						true
					);
				})
				.catch(function () {
					setMessage(err, i18n('errorGeneric', 'Something went wrong.'), true);
				})
				.finally(function () {
					saveBtn.disabled = false;
					saveBtn.textContent = 'Save Player';
				});
		});
	}

	/* —— Search / list / detail —— */
	var searchForm = document.getElementById('rd-search-form');
	var resultList = document.getElementById('rd-result-list');
	var resultsTableWrap = document.getElementById('rd-results-table-wrap');
	var lastSearchResults = [];
	var resultsSort = { key: 'name', dir: 'asc' };

	function formatPhone(raw) {
		var digits = String(raw || '').replace(/\D+/g, '');
		if (digits.length === 10) {
			return '(' + digits.slice(0, 3) + ')' + digits.slice(3, 6) + '-' + digits.slice(6);
		}
		return digits || i18n('noPhone', '—');
	}

	function formatDob(raw) {
		var s = String(raw || '').trim();
		if (!s) {
			return '—';
		}
		var m = s.match(/^(\d{4})-(\d{2})-(\d{2})/);
		if (m) {
			return m[2] + '/' + m[3] + '/' + m[1];
		}
		var ts = Date.parse(s);
		if (!isNaN(ts)) {
			var d = new Date(ts);
			var mm = String(d.getMonth() + 1).padStart(2, '0');
			var dd = String(d.getDate()).padStart(2, '0');
			var yyyy = d.getFullYear();
			return mm + '/' + dd + '/' + yyyy;
		}
		return s;
	}

	function fullName(player) {
		return [player.p_fname, player.p_lname]
			.map(function (p) {
				return String(p || '').trim();
			})
			.filter(Boolean)
			.join(' ');
	}

	function displayOrDash(value) {
		var s = value === null || typeof value === 'undefined' ? '' : String(value).trim();
		return s || '—';
	}

	function syncSearchInputs() {
		if (!searchForm) {
			return;
		}
		var field = 'p_fname';
		var checked = searchForm.querySelector('input[name="field"]:checked');
		if (checked) {
			field = checked.value;
		}
		var textWrap = document.getElementById('rd-search-text-wrap');
		var teamWrap = document.getElementById('rd-search-team-wrap');
		var areaWrap = document.getElementById('rd-search-area-wrap');
		if (textWrap) {
			textWrap.hidden = !(field === 'p_fname' || field === 'p_lname');
		}
		if (teamWrap) {
			teamWrap.hidden = field !== 'team';
		}
		if (areaWrap) {
			areaWrap.hidden = field !== 'area_of_state';
		}
		Array.prototype.forEach.call(searchForm.querySelectorAll('.rd-filter-option'), function (label) {
			var input = label.querySelector('input[name="field"]');
			if (input && input.checked) {
				label.classList.add('is-selected');
			} else {
				label.classList.remove('is-selected');
			}
		});
	}

	function getSearchValue() {
		if (!searchForm) {
			return { field: '', value: '' };
		}
		var fieldEl = searchForm.querySelector('input[name="field"]:checked');
		var field = fieldEl ? fieldEl.value : 'p_fname';
		var value = '';
		if (field === 'team') {
			value = (document.getElementById('rd_search_team') || {}).value || '';
		} else if (field === 'area_of_state') {
			value = (document.getElementById('rd_search_area') || {}).value || '';
		} else {
			value = (document.getElementById('rd_search_text') || {}).value || '';
		}
		return { field: field, value: String(value).trim() };
	}

	function sortValue(player, key) {
		if (key === 'team') {
			return String(player.team || '').trim().toLowerCase();
		}
		if (key === 'name') {
			return fullName(player).toLowerCase();
		}
		if (key === 'phone') {
			return String(player.p_phone || '').replace(/\D+/g, '');
		}
		if (key === 'area') {
			return String(player.area_of_state || '').trim().toLowerCase();
		}
		return '';
	}

	function sortPlayers(players, key, dir) {
		var sorted = players.slice();
		sorted.sort(function (a, b) {
			var av = sortValue(a, key);
			var bv = sortValue(b, key);
			if (av < bv) {
				return dir === 'asc' ? -1 : 1;
			}
			if (av > bv) {
				return dir === 'asc' ? 1 : -1;
			}
			// Stable-ish tie-breaker by name then team.
			var an = fullName(a).toLowerCase();
			var bn = fullName(b).toLowerCase();
			if (an < bn) {
				return -1;
			}
			if (an > bn) {
				return 1;
			}
			return String(a.team || '').localeCompare(String(b.team || ''));
		});
		return sorted;
	}

	function updateSortHeaders() {
		Array.prototype.forEach.call(document.querySelectorAll('.rd-th-sort'), function (btn) {
			var key = btn.getAttribute('data-rd-sort');
			btn.classList.remove('is-asc', 'is-desc');
			btn.removeAttribute('aria-sort');
			if (key === resultsSort.key) {
				btn.classList.add(resultsSort.dir === 'asc' ? 'is-asc' : 'is-desc');
				btn.setAttribute('aria-sort', resultsSort.dir === 'asc' ? 'ascending' : 'descending');
			}
		});
	}

	function renderResults(players) {
		if (!resultList) {
			return;
		}
		resultList.innerHTML = '';
		var empty = document.getElementById('rd-results-empty');
		var lead = document.getElementById('rd-results-lead');
		setMessage(document.getElementById('rd-results-error'), '', false);

		if (!players || !players.length) {
			if (empty) {
				empty.hidden = false;
			}
			if (resultsTableWrap) {
				resultsTableWrap.hidden = true;
			}
			if (lead) {
				lead.textContent = '';
			}
			return;
		}

		if (empty) {
			empty.hidden = true;
		}
		if (resultsTableWrap) {
			resultsTableWrap.hidden = false;
		}
		if (lead) {
			lead.textContent = i18n(
				'resultsCount',
				'%d active record(s) found. Select a row to view details.'
			).replace('%d', String(players.length));
		}

		var sorted = sortPlayers(players, resultsSort.key, resultsSort.dir);
		updateSortHeaders();

		sorted.forEach(function (player) {
			var tr = document.createElement('tr');
			tr.setAttribute('data-rd-rec-id', String(player.p_rec_id || ''));
			tr.tabIndex = 0;
			tr.setAttribute('role', 'button');
			tr.setAttribute('aria-label', 'View details for ' + (fullName(player) || 'player'));

			tr.innerHTML =
				'<td>' +
				escapeHtml(displayOrDash(player.team)) +
				'</td>' +
				'<td class="rd-table__name">' +
				escapeHtml(fullName(player) || '—') +
				'</td>' +
				'<td class="rd-table__phone">' +
				escapeHtml(formatPhone(player.p_phone)) +
				'</td>' +
				'<td>' +
				escapeHtml(displayOrDash(player.area_of_state)) +
				'</td>';

			resultList.appendChild(tr);
		});
	}

	function escapeHtml(str) {
		return String(str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	function setDetailText(key, value) {
		var el = document.querySelector('[data-rd-detail="' + key + '"]');
		if (el) {
			el.textContent = value;
		}
	}

	function fillDetail(player) {
		var detail = document.getElementById('rd-detail');
		var title = document.getElementById('rd-detail-title');
		var lead = document.getElementById('rd-detail-lead');
		setMessage(document.getElementById('rd-detail-error'), '', false);

		var name = fullName(player) || 'Player details';
		if (title) {
			title.textContent = name;
		}
		if (lead) {
			lead.textContent = player.team ? 'Team ' + player.team : '';
		}

		setDetailText('team', displayOrDash(player.team));
		setDetailText('name', displayOrDash(name));
		setDetailText('p_phone', formatPhone(player.p_phone));
		setDetailText('p_email', displayOrDash(player.p_email));
		setDetailText('p_dob', formatDob(player.p_dob));
		setDetailText('p_jersey', displayOrDash(player.p_jersey));
		setDetailText('address', String(player.address || '').trim());

		var city = String(player.city || '').trim();
		var state = String(player.state || '').trim();
		var zip = String(player.zip || '').trim();
		var cityLine = [city, [state, zip].filter(Boolean).join(' ')].filter(Boolean).join(', ');
		setDetailText('city_state_zip', cityLine);
		setDetailText('area_of_state', String(player.area_of_state || '').trim());

		setDetailText('par1_name', displayOrDash(player.par1_name));
		setDetailText('par1_phone', formatPhone(player.par1_phone));
		setDetailText('par1_email', displayOrDash(player.par1_email));
		setDetailText('par2_name', displayOrDash(player.par2_name));
		setDetailText('par2_phone', formatPhone(player.par2_phone));
		setDetailText('par2_email', displayOrDash(player.par2_email));
		setDetailText('add4_email', displayOrDash(player.add4_email));
		setDetailText('add5_email', displayOrDash(player.add5_email));

		if (detail) {
			detail.hidden = false;
		}
	}

	function openDetail(pRecId) {
		var err = document.getElementById('rd-detail-error');
		var detail = document.getElementById('rd-detail');
		setMessage(err, '', false);
		if (detail) {
			detail.hidden = true;
		}
		showScreen('search-detail');

		post('rockets_dir_get', { p_rec_id: pRecId })
			.then(function (res) {
				if (!res.json || !res.json.success) {
					var msg =
						(res.json && res.json.data && res.json.data.message) ||
						i18n('errorGeneric', 'Something went wrong.');
					setMessage(err, msg, true);
					return;
				}
				fillDetail(res.json.data.player);
			})
			.catch(function () {
				setMessage(err, i18n('errorGeneric', 'Something went wrong.'), true);
			});
	}

	if (searchForm) {
		searchForm.addEventListener('change', function (e) {
			if (e.target && e.target.name === 'field') {
				syncSearchInputs();
			}
		});
		syncSearchInputs();

		searchForm.addEventListener('submit', function (e) {
			e.preventDefault();
			var err = document.getElementById('rd-search-error');
			setMessage(err, '', false);
			var picked = getSearchValue();
			if (!picked.value) {
				setMessage(err, i18n('searchValue', 'Enter or select a filter value.'), true);
				return;
			}

			var submit = document.getElementById('rd-search-btn');
			submit.disabled = true;
			submit.textContent = i18n('loading', 'Loading…');

			post('rockets_dir_search', { field: picked.field, value: picked.value })
				.then(function (res) {
					if (!res.json || !res.json.success) {
						var msg =
							(res.json && res.json.data && res.json.data.message) ||
							i18n('errorGeneric', 'Something went wrong.');
						setMessage(err, msg, true);
						return;
					}
					lastSearchResults = res.json.data.players || [];
					resultsSort = { key: 'name', dir: 'asc' };
					renderResults(lastSearchResults);
					showScreen('search-results');
				})
				.catch(function () {
					setMessage(err, i18n('errorGeneric', 'Something went wrong.'), true);
				})
				.finally(function () {
					submit.disabled = false;
					submit.textContent = 'Search';
				});
		});
	}

	var resultsTable = document.getElementById('rd-results-table');
	if (resultsTable) {
		resultsTable.addEventListener('click', function (e) {
			var sortBtn = e.target.closest('.rd-th-sort');
			if (sortBtn && resultsTable.contains(sortBtn)) {
				e.preventDefault();
				var key = sortBtn.getAttribute('data-rd-sort');
				if (!key) {
					return;
				}
				if (resultsSort.key === key) {
					resultsSort.dir = resultsSort.dir === 'asc' ? 'desc' : 'asc';
				} else {
					resultsSort.key = key;
					resultsSort.dir = 'asc';
				}
				renderResults(lastSearchResults);
				return;
			}
		});
	}

	if (resultList) {
		resultList.addEventListener('click', function (e) {
			var row = e.target.closest('tr[data-rd-rec-id]');
			if (!row || !resultList.contains(row)) {
				return;
			}
			var id = row.getAttribute('data-rd-rec-id');
			if (id) {
				openDetail(id);
			}
		});

		resultList.addEventListener('keydown', function (e) {
			if (e.key !== 'Enter' && e.key !== ' ') {
				return;
			}
			var row = e.target.closest('tr[data-rd-rec-id]');
			if (!row || !resultList.contains(row)) {
				return;
			}
			e.preventDefault();
			var id = row.getAttribute('data-rd-rec-id');
			if (id) {
				openDetail(id);
			}
		});
	}

	// Initial screen.
	showScreen('gate');
})();
