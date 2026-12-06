// Neutron Design: Schalter und Durchsicht der automatisch ergänzten Icons
// unter Verwaltung → Design.
(function () {
	'use strict'

	// Übersetzung über Nextcloud (Texte in l10n/<sprache>.js)
	function tr(text, vars) {
		return window.t ? window.t('neutron_theme', text, vars) : text.replace(/\{(\w+)\}/g, function (m, k) { return vars && k in vars ? vars[k] : m })
	}

	function post(path, data) {
		return fetch(OC.generateUrl('/apps/neutron_theme' + path), {
			method: 'POST',
			headers: { 'Content-Type': 'application/json', requesttoken: OC.requestToken },
			body: JSON.stringify(data),
		}).then(function (r) {
			if (!r.ok) {
				return r.json().catch(function () { return {} }).then(function (j) {
					throw new Error(j.error || tr('Error {status}', { status: r.status }))
				})
			}
			return r.json()
		})
	}

	// Nach dem Speichern zur Durchsicht zurückkehren (die Liste wird neu berechnet)
	function reloadToList() {
		location.hash = 'neutron-icons'
		location.reload()
	}

	function init() {
		const root = document.getElementById('neutron-theme-settings')
		if (!root) {
			return
		}
		const status = document.getElementById('neutron-status')
		const previewBase = root.dataset.previewBase
		const names = new Set(Array.from(root.querySelectorAll('#neutron-lucide-names option')).map(function (o) { return o.value }))

		// --- Schalter ---
		root.querySelectorAll('.neutron-setting').forEach(function (box) {
			box.addEventListener('change', function () {
				status.textContent = tr('Saving …')
				post('/settings', { key: box.dataset.key, value: box.checked }).then(function () {
					// Hinweis: Farbe, Logo und Name gehören zu den Design-Einstellungen von Nextcloud
					const hint = document.getElementById('neutron-off-hint')
					if (hint && box.dataset.key === 'enabled_design') {
						hint.hidden = box.checked
					}
					if (box.dataset.reload) {
						reloadToList()
						return
					}
					status.textContent = tr('Saved. Reload the page to see the change.')
				}).catch(function () {
					box.checked = !box.checked
					status.textContent = tr('Saving failed.')
				})
			})
		})

		// --- Colour palette (instance-wide, independent of primary colour) ---
		const palette = root.querySelector('#neutron-palette')
		if (palette) {
			const previous = palette.value
			palette.addEventListener('change', function () {
				palette.disabled = true
				status.textContent = tr('Saving …')
				post('/settings/palette', { value: palette.value }).then(function () {
					location.reload()
				}).catch(function () {
					palette.value = previous
					palette.disabled = false
					status.textContent = tr('Saving failed.')
				})
			})
		}

		// --- Neutron-Violett als Primärfarbe setzen ---
		const violet = document.getElementById('neutron-violet')
		if (violet) {
			violet.addEventListener('click', function () {
				violet.disabled = true
				violet.textContent = tr('Setting …')
				post('/settings/violet', {}).then(function () { location.reload() }).catch(function (e) {
					violet.disabled = false
					violet.textContent = tr('Set Neutron violet as primary colour')
					status.textContent = tr('Failed: {error}', { error: e.message })
				})
			})
		}

		// --- Durchsicht: Passt / Original behalten / Zurücksetzen ---
		function save(row, value, button) {
			row.querySelectorAll('button').forEach(function (b) { b.disabled = true })
			if (button) {
				button.textContent = tr('Saving …')
			}
			post('/icons/override', { mdi: row.dataset.mdi, value: value }).then(reloadToList).catch(function (e) {
				row.querySelectorAll('button').forEach(function (b) { b.disabled = false })
				OC.Notification ? OC.Notification.showTemporary(tr('Could not save the choice.')) : alert(tr('Could not save the choice.'))
			})
		}
		root.querySelectorAll('.neutron-act').forEach(function (b) {
			b.addEventListener('click', function () {
				save(b.closest('.neutron-icon-row'), b.dataset.value, b)
			})
		})

		// --- Durchsicht: anderes Lucide-Icon wählen, mit Vorschau ---
		root.querySelectorAll('.neutron-choose').forEach(function (b) {
			b.addEventListener('click', function () {
				const chooser = b.closest('.neutron-icon-row').querySelector('.neutron-icon-chooser')
				chooser.hidden = !chooser.hidden
				if (!chooser.hidden) {
					chooser.querySelector('input').focus()
				}
			})
		})
		root.querySelectorAll('.neutron-icon-chooser').forEach(function (chooser) {
			const input = chooser.querySelector('input')
			const img = chooser.querySelector('img')
			const apply = chooser.querySelector('.neutron-apply')
			function update() {
				const v = input.value.trim()
				if (names.has(v)) {
					img.src = previewBase.replace('NAME', encodeURIComponent(v))
					apply.disabled = false
				} else {
					img.removeAttribute('src')
					apply.disabled = true
				}
			}
			input.addEventListener('input', update)
			input.addEventListener('keydown', function (e) {
				if (e.key === 'Enter' && !apply.disabled) {
					apply.click()
				}
			})
			apply.addEventListener('click', function () {
				save(chooser.closest('.neutron-icon-row'), input.value.trim(), apply)
			})
			update()
		})

		// --- Bestätigte Zuordnungen kopieren ---
		const copy = document.getElementById('neutron-copy')
		if (copy) {
			copy.addEventListener('click', function () {
				const text = document.getElementById('neutron-export').value
				navigator.clipboard.writeText(text).then(function () {
					copy.textContent = tr('Copied ✓')
					setTimeout(function () { copy.textContent = tr('Copy as JSON') }, 2000)
				})
			})
		}

		// Nach dem Speichern zur Liste springen – erst wenn die übrigen
		// Design-Einstellungen (Vue) fertig aufgebaut sind, sonst verrutscht es
		if (location.hash === '#neutron-icons') {
			const jump = function () { document.getElementById('neutron-icons').scrollIntoView({ block: 'start' }) }
			if (document.readyState === 'complete') {
				setTimeout(jump, 400)
			} else {
				window.addEventListener('load', function () { setTimeout(jump, 400) })
			}
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init)
	} else {
		init()
	}
})()
