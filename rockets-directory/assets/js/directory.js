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

	// Initial screen.
	showScreen('gate');
})();
