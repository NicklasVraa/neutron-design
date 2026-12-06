<?php
/** @var array $_ */
/** @var \OCP\IL10N $l */
$states = [
	'ansehen' => [$l->t('Please review'), 'neutron-badge--warn'],
	'keine' => [$l->t('No match – original kept'), 'neutron-badge--muted'],
	'sicher' => [$l->t('Automatic, certain'), 'neutron-badge--ok'],
	'bestaetigt' => [$l->t('Confirmed'), 'neutron-badge--ok'],
	'original' => [$l->t('Original kept'), 'neutron-badge--muted'],
];
$preview = static fn (string $name): string => str_replace('NAME', rawurlencode($name), $_['previewBase']);
?>
<div id="neutron-theme-settings" class="section" data-preview-base="<?php p($_['previewBase']); ?>">
	<h2><?php p($l->t('Neutron Design')); ?></h2>
	<p class="settings-hint">
		<?php p($l->t('A calm, modern look for all users. Light or dark is each user\'s choice under Personal settings → Appearance and accessibility. Logo and name come from the settings above. The default palette follows the primary colour.')); ?>
	</p>
	<p>
		<label for="neutron-palette"><?php p($l->t('Colour palette')); ?></label>
		<select id="neutron-palette">
			<?php foreach ($_['palettes'] as $value => $label) { ?>
				<option value="<?php p($value); ?>" <?php if ($_['palette'] === $value) { print_unescaped('selected'); } ?>><?php p($l->t($label)); ?></option>
			<?php } ?>
		</select>
	</p>
	<p class="settings-hint"><?php p($l->t('An optional palette changes interface colours without changing your instance branding. High-contrast modes keep the base palette.')); ?></p>
	<?php if ($_['palette'] === 'default' && !$_['isViolet']) { ?>
		<p class="neutron-violet-row">
			<span class="neutron-swatch" style="background: #6D4AFF" aria-hidden="true"></span>
			<span><?php p($l->t('Neutron violet comes with finely tuned shades.')); ?></span>
			<button type="button" class="button" id="neutron-violet"><?php p($l->t('Set Neutron violet as primary colour')); ?></button>
		</p>
	<?php } ?>
	<p>
		<input type="checkbox" class="checkbox neutron-setting" id="neutron-enabled"
			data-key="enabled_design" <?php if ($_['enabled']) { print_unescaped('checked'); } ?>>
		<label for="neutron-enabled"><?php p($l->t('Use Neutron Design')); ?></label>
	</p>
	<p>
		<input type="checkbox" class="checkbox neutron-setting" id="neutron-guest"
			data-key="guest_pages" <?php if ($_['guest']) { print_unescaped('checked'); } ?>>
		<label for="neutron-guest"><?php p($l->t('Also on the login page and public shares')); ?></label>
	</p>
	<p>
		<input type="checkbox" class="checkbox neutron-setting" id="neutron-heal"
			data-key="self_heal" data-reload="1" <?php if ($_['heal']) { print_unescaped('checked'); } ?>>
		<label for="neutron-heal"><?php p($l->t('Automatically add missing icons of new apps')); ?></label>
	</p>
	<p class="neutron-off-hint" id="neutron-off-hint" <?php if ($_['enabled']) { print_unescaped('hidden'); } ?>>
		<?php p($l->t('Neutron Design is off. Colour, logo and name belong to the theming settings above – reset them with ↺ for the standard Nextcloud look.')); ?>
	</p>
	<p class="settings-hint" id="neutron-status" aria-live="polite"></p>

	<h3 id="neutron-icons"><?php p($l->t('Automatically added icons')); ?></h3>
	<p class="settings-hint">
		<?php if ($_['checked'] !== '') { ?>
			<?php p($l->t('Last checked: %s.', [$_['checked']])); ?>
		<?php } ?>
		<?php p($l->t('Neutron Design checks by itself whenever an app is installed or updated.')); ?>
	</p>

	<?php if ($_['rows'] === []) { ?>
		<p class="neutron-empty"><?php p($l->t('✔ Every interface icon has a Neutron counterpart – nothing to do.')); ?></p>
	<?php } else { ?>
		<ul class="neutron-icon-list">
			<?php foreach ($_['rows'] as $row) {
				[$label, $badge] = $states[$row['state']]; ?>
				<li class="neutron-icon-row" data-mdi="<?php p($row['mdi']); ?>">
					<span class="neutron-icon-preview">
						<?php if ($row['icon'] !== null) { ?>
							<img src="<?php p($preview($row['icon'])); ?>" alt="">
						<?php } else { ?>
							<span class="neutron-icon-none" aria-hidden="true">–</span>
						<?php } ?>
					</span>
					<span class="neutron-icon-names">
						<code><?php p($row['mdi']); ?></code>
						<?php if ($row['icon'] !== null) { ?>
							<span class="neutron-arrow">→</span> <code><?php p($row['icon']); ?></code>
						<?php } ?>
					</span>
					<span class="neutron-badge <?php p($badge); ?>"><?php p($label); ?></span>
					<span class="neutron-icon-actions">
						<?php if ($row['state'] === 'ansehen') { ?>
							<button type="button" class="button primary neutron-act" data-value="<?php p($row['icon']); ?>"><?php p($l->t('Looks good')); ?></button>
						<?php } ?>
						<?php if (in_array($row['state'], ['ansehen', 'sicher'], true)) { ?>
							<button type="button" class="button neutron-act" data-value="original"><?php p($l->t('Keep original')); ?></button>
						<?php } ?>
						<?php if (in_array($row['state'], ['bestaetigt', 'original'], true)) { ?>
							<button type="button" class="button neutron-act" data-value=""><?php p($l->t('Reset')); ?></button>
						<?php } ?>
						<button type="button" class="button neutron-choose"><?php p($row['state'] === 'keine' ? $l->t('Choose icon …') : $l->t('Other …')); ?></button>
					</span>
					<span class="neutron-icon-chooser" hidden>
						<input type="text" list="neutron-lucide-names" placeholder="<?php p($l->t('Lucide icon, e.g. trash-2')); ?>"
							aria-label="<?php p($l->t('Lucide icon for %s', [$row['mdi']])); ?>">
						<img class="neutron-chooser-preview" alt="">
						<button type="button" class="button primary neutron-apply"><?php p($l->t('Apply')); ?></button>
					</span>
				</li>
			<?php } ?>
		</ul>
	<?php } ?>

	<?php if ($_['apps'] !== [] || $_['settingsIcons'] !== []) { ?>
		<p class="settings-hint">
			<?php p($l->t('Without a Neutron icon (they show their own single-colour icon):')); ?>
			<?php p(implode(', ', array_merge($_['apps'], $_['settingsIcons']))); ?>
		</p>
	<?php } ?>

	<?php if ($_['export'] !== '') { ?>
		<h3><?php p($l->t('Confirmed mappings')); ?></h3>
		<p class="settings-hint"><?php p($l->t('In the format of %s – to be added to the design\'s built-in list.', ['mdi-map.json'])); ?></p>
		<textarea id="neutron-export" class="neutron-export" readonly rows="4"><?php p($_['export']); ?></textarea>
		<button type="button" class="button" id="neutron-copy"><?php p($l->t('Copy as JSON')); ?></button>
	<?php } ?>

	<datalist id="neutron-lucide-names">
		<?php foreach ($_['lucideNames'] as $name) { ?><option value="<?php p($name); ?>"><?php } ?>
	</datalist>
</div>
