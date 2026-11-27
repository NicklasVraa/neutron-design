// Neutron-Design: zwei Dinge, die CSS allein nicht kann.
// Aus js/neutron.src.js erzeugt (build-app.py setzt die Dateityp-Liste ein).
(function () {
	'use strict'

	if (!window.OC || typeof OC.linkTo !== 'function') {
		return
	}
	const app = function (path) { return OC.linkTo('neutron_theme', path) }

	// 1) Manifest der installierbaren App: Geltungsbereich "/" statt nur der
	//    jeweiligen App, damit Chrome beim App-Wechsel keine Leiste einblendet.
	document.querySelectorAll('link[rel="manifest"]').forEach(function (link) {
		link.setAttribute('href', OC.generateUrl('/apps/neutron_theme/manifest'))
	})

	// Name der Instanz neben dem Logo in der Kopfzeile (CSS: #nextcloud::after).
	// Als JSON-Zeichenkette, damit Anführungszeichen im Namen das CSS nicht brechen.
	if (OC.theme && OC.theme.name) {
		document.documentElement.style.setProperty('--pn-instance-name', JSON.stringify(String(OC.theme.name)))
	}

	// 2) Dateityp-Icons in der Dateiliste. Hat eine Datei keine Vorschau, leitet
	//    Nextcloud das Vorschaubild auf ein Kern-Icon um (/core/img/filetypes/…).
	//    Diese Kern-Icons sind 24×24 groß, echte Vorschaubilder nie. Nur dann
	//    wird nachgesehen, welches Icon es war, und das Neutron-Icon gesetzt.
	const FILETYPES = new Set(__FILETYPES__)
	const done = new WeakSet()

	function check(img) {
		if (done.has(img) || img.naturalWidth !== 24 || img.naturalHeight !== 24) {
			return
		}
		done.add(img)
		fetch(img.currentSrc || img.src, { credentials: 'same-origin' }).then(function (res) {
			const m = new URL(res.url).pathname.match(/\/core\/img\/filetypes\/([a-z0-9-]+)\.svg$/)
			if (m && FILETYPES.has(m[1])) {
				img.src = app('img/core/filetypes/' + m[1] + '.svg')
			}
		}).catch(function () {})
	}

	// 3) Profilseite (/u/<name>): Nextcloud zeigt Telefon, Webseite usw. nur als
	//    Symbol, der Wert steht erst im Tooltip. Hier wird er als Text daneben
	//    geschrieben. Vue kann die Knöpfe neu zeichnen, daher per Beobachter.
	function label(a) {
		const text = a.querySelector('.button-vue__text')
		if (!text || text.textContent.trim()) {
			return
		}
		const href = a.getAttribute('href') || ''
		let value = ''
		if (href.indexOf('tel:') === 0) {
			value = decodeURIComponent(href.slice(4))
		} else if (/^https?:\/\//.test(href)) {
			value = href.replace(/^https?:\/\//, '').replace(/\/$/, '')
		}
		if (value) {
			text.textContent = value
			a.classList.add('neutron-labeled')
		}
	}
	if (/\/u\/[^/]+\/?$/.test(location.pathname)) {
		const run = function () {
			document.querySelectorAll('.user-actions a[href]').forEach(label)
		}
		new MutationObserver(run).observe(document.documentElement, { childList: true, subtree: true })
		run()
	}

	document.addEventListener('load', function (e) {
		const img = e.target
		if (img instanceof HTMLImageElement && img.classList.contains('files-list__row-icon-preview')) {
			check(img)
		}
	}, true)
})()
