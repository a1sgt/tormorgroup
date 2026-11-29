<?php
$currencyImageMaps = function_exists('admin_settings_currency_image_maps')
	? admin_settings_currency_image_maps($row ?? null)
	: ['GHS' => [], 'CFA' => []];
$currencyImageDefaults = function_exists('admin_settings_currency_default_image_maps')
	? admin_settings_currency_default_image_maps()
	: ['GHS' => [], 'CFA' => []];
$currencyImageHistory = !empty($row->id)
	? admin_settings_fetch_currency_image_history((int)$row->id)
	: [];
$currencyImageHistoryByDenomination = [];
foreach (is_array($currencyImageHistory) ? $currencyImageHistory : [] as $historyEntry){
	$historyKey = (string)$historyEntry->currency . ':' . (string)$historyEntry->denomination;
	$currencyImageHistoryByDenomination[$historyKey][] = $historyEntry;
}
$currencyImageLabels = [
	'GHS' => 'Ghana cedi (GHS)',
	'CFA' => 'CFA franc (XOF)',
];
?>
<link rel="stylesheet" href="<?=htmlspecialchars(plugin_http_path('assets/css/style.css'), ENT_QUOTES, 'UTF-8')?>?v=<?=filemtime(__DIR__ . '/../../assets/css/style.css') ?: 1?>">
<?php
$selectBadgeCssVersion = filemtime(ROOTPATH . 'plugins/backoffice/assets/css/select-badges.css') ?: 1;
$selectBadgeJsVersion = filemtime(ROOTPATH . 'plugins/backoffice/assets/js/select-badges.js') ?: 1;
?>
<link rel="stylesheet" href="<?=ROOT?>/plugins/backoffice/assets/css/select-badges.css?v=<?=$selectBadgeCssVersion?>">
<script src="<?=ROOT?>/plugins/backoffice/assets/js/select-badges.js?v=<?=$selectBadgeJsVersion?>"></script>
<div class="currency-image-settings">
	<div class="currency-images-intro mb-3">
		<div>
			<strong>Shared denomination artwork</strong>
			<div class="small text-muted">Uploads are shared by matching currency calculators. Search, filter, drag images onto a denomination, or use bulk matching. Changes are saved with the main settings form.</div>
		</div>
		<span class="small text-muted">JPG, PNG, WebP or GIF · 1 MB max</span>
	</div>
	<div class="currency-image-dashboard" id="currencyImageDashboard" aria-label="Currency image completion">
		<?php foreach(admin_settings_currency_image_denominations() as $currency => $denominations):
			$setCount = count(array_filter($denominations, static fn($denomination) => !empty($currencyImageMaps[$currency][$denomination])));
		?>
		<div class="currency-image-dashboard-card" data-dashboard-currency="<?=htmlspecialchars($currency, ENT_QUOTES, 'UTF-8')?>">
			<div class="currency-image-dashboard-copy">
				<strong><?=htmlspecialchars($currency, ENT_QUOTES, 'UTF-8')?></strong>
				<span class="small text-muted"><span class="currency-image-dashboard-count"><?=$setCount?></span> of <?=count($denominations)?> images set</span>
			</div>
			<div class="progress currency-image-dashboard-progress" role="progressbar" aria-label="<?=htmlspecialchars($currency, ENT_QUOTES, 'UTF-8')?> image completion" aria-valuemin="0" aria-valuemax="<?=count($denominations)?>" aria-valuenow="<?=$setCount?>">
				<div class="progress-bar" style="width:<?=count($denominations) ? round($setCount / count($denominations) * 100) : 0?>%"></div>
			</div>
			<span class="currency-image-dashboard-missing small text-muted"><?=count($denominations) - $setCount?> missing</span>
		</div>
		<?php endforeach?>
	</div>
	<div class="currency-image-tools mb-3">
		<div class="currency-image-filter-row">
			<label class="currency-image-search">
				<span class="visually-hidden">Search denominations</span>
				<i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
				<input class="form-control" id="currencyImageSearch" type="search" placeholder="Search value or currency…" autocomplete="off">
			</label>
			<label class="visually-hidden" for="currencyImageKindFilter">Filter by type</label>
			<select class="form-select currency-image-filter bo-select-badge" id="currencyImageKindFilter">
				<option value="all">All types</option>
				<option value="coin">Coins</option>
				<option value="banknote">Banknotes</option>
			</select>
			<label class="visually-hidden" for="currencyImageStatusFilter">Filter by image status</label>
			<select class="form-select currency-image-filter bo-select-badge" id="currencyImageStatusFilter">
				<option value="all">All images</option>
				<option value="missing">Missing</option>
				<option value="set">Images set</option>
				<option value="custom">Custom images</option>
			</select>
			<button class="btn btn-outline-secondary" type="button" id="currencyImageFiltersReset">Reset filters</button>
			<button class="btn btn-outline-primary" type="button" id="currencyImageNextMissing"><i class="fa-solid fa-arrow-down" aria-hidden="true"></i> Next missing image</button>
			<span class="visually-hidden" id="currencyImageNavigationStatus" role="status" aria-live="polite"></span>
		</div>
		<div class="currency-image-bulk">
			<label for="currencyImageBulkInput"><strong>Bulk image matching</strong></label>
			<div class="small text-muted">Choose multiple files and review each match before applying. Exact currency-and-value filenames (for example <code>GHS_5.jpg</code>) are marked as automatic matches; duplicate targets must be resolved first.</div>
			<input class="form-control currency-image-bulk-input" id="currencyImageBulkInput" type="file" accept="image/jpeg,image/png,image/webp,image/gif" multiple>
			<div class="currency-image-bulk-review" id="currencyImageBulkReview" hidden>
				<div class="currency-image-bulk-items" id="currencyImageBulkItems"></div>
				<div class="currency-image-bulk-actions">
					<span class="small text-muted" id="currencyImageBulkMessage" role="status"></span>
					<button class="btn btn-primary btn-sm" type="button" id="currencyImageBulkApply">Apply matches</button>
					<button class="btn btn-outline-secondary btn-sm" type="button" id="currencyImageBulkClear">Clear list</button>
				</div>
			</div>
		</div>
		<div class="currency-image-pending-summary small text-muted" id="currencyImagePendingSummary" role="status" aria-live="polite">No pending image changes.</div>
		<?php if($currencyImageHistory === null):?>
		<div class="alert alert-warning small mt-3 mb-0" role="status">Image history is temporarily unavailable. New image changes can still be saved, but restore history is disabled until the history service is available.</div>
		<?php endif?>
	</div>
	<?php foreach(admin_settings_currency_image_denominations() as $currency => $denominations):?>
	<details class="currency-image-group mb-4" data-currency="<?=htmlspecialchars($currency, ENT_QUOTES, 'UTF-8')?>" open>
		<summary class="currency-image-heading">
			<span class="currency-image-code currency-image-code--<?=strtolower($currency)?>"><?=htmlspecialchars($currency, ENT_QUOTES, 'UTF-8')?></span>
			<span class="currency-image-heading-copy">
				<strong><?=htmlspecialchars($currencyImageLabels[$currency] ?? $currency, ENT_QUOTES, 'UTF-8')?></strong>
				<small class="text-muted"><?=count($denominations)?> denominations</small>
			</span>
			<span class="currency-image-toggle small text-muted" aria-hidden="true">
				<span class="currency-image-toggle-expand">Expand</span>
				<span class="currency-image-toggle-collapse">Collapse</span>
			</span>
		</summary>
		<div class="currency-image-list pt-3">
			<?php foreach($denominations as $denomination):
				$token = str_replace('.', 'p', $denomination);
				$fileField = 'currency_' . strtolower($currency) . '_image_' . $token;
				$removeField = 'remove_currency_' . strtolower($currency) . '_image_' . $token;
				$imagePath = (string)($currencyImageMaps[$currency][$denomination] ?? '');
				$isCustomImage = str_starts_with($imagePath, 'uploads/');
				$imageUrl = $imagePath !== ''
					? (string)(parse_url(app_http_path($imagePath), PHP_URL_PATH) ?: '/' . ltrim($imagePath, '/'))
					: '';
				$isCoin = $currency === 'GHS'
					? (float)$denomination <= 2
					: (float)$denomination < 500;
				$imageKind = $isCoin ? 'Coin' : 'Banknote';
				$isImageSet = $imageUrl !== '';
				$defaultImagePath = (string)($currencyImageDefaults[$currency][$denomination] ?? '');
				$defaultImageUrl = $defaultImagePath !== ''
					? (string)(parse_url(app_http_path($defaultImagePath), PHP_URL_PATH) ?: '/' . ltrim($defaultImagePath, '/'))
					: '';
				$peswaValue = (int)round((float)$denomination * 100);
				$isPeswa = $currency === 'GHS' && (float)$denomination < 1;
				$denominationLabel = $isPeswa
					? $peswaValue . ($peswaValue === 1 ? ' peswa' : ' peswas')
					: $denomination . ' ' . $currency;
				$placeholderValue = $isPeswa ? (string)$peswaValue : $denomination;
				$placeholderCode = $isPeswa
					? ($peswaValue === 1 ? 'PESWA' : 'PESWAS')
					: $currency;
				$restoreField = 'restore_currency_' . strtolower($currency) . '_image_' . $token;
				$cardHistory = array_slice($currencyImageHistoryByDenomination[$currency . ':' . $denomination] ?? [], 0, 5);
			?>
			<div class="currency-image-option" data-currency="<?=htmlspecialchars($currency, ENT_QUOTES, 'UTF-8')?>" data-denomination="<?=htmlspecialchars($denomination, ENT_QUOTES, 'UTF-8')?>" data-kind="<?=strtolower($imageKind)?>" data-set="<?=$isImageSet ? 'true' : 'false'?>" data-default-set="<?=$defaultImageUrl !== '' ? 'true' : 'false'?>" data-default-src="<?=htmlspecialchars($defaultImageUrl, ENT_QUOTES, 'UTF-8')?>" data-current-src="<?=htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8')?>" data-placeholder-value="<?=htmlspecialchars($placeholderValue, ENT_QUOTES, 'UTF-8')?>" data-placeholder-code="<?=htmlspecialchars($placeholderCode, ENT_QUOTES, 'UTF-8')?>" data-custom="<?=$isCustomImage ? 'true' : 'false'?>" data-search="<?=htmlspecialchars(strtolower($denominationLabel . ' ' . $denomination . ' ' . $imageKind . ' ' . $currency), ENT_QUOTES, 'UTF-8')?>" data-label="<?=htmlspecialchars($denominationLabel, ENT_QUOTES, 'UTF-8')?>">
				<div class="currency-image-preview-column">
				<div class="currency-image-preview currency-image-preview--<?=strtolower($currency)?><?=$imageUrl === '' ? ' currency-image-preview--empty' : ''?>" data-initial-set="<?=$isImageSet ? 'true' : 'false'?>" data-fit="contain">
					<?php if($imageUrl !== ''):?>
					<button class="currency-image-preview-button" type="button" data-bs-toggle="modal" data-bs-target="#currencyImagePreviewModal" data-image-src="<?=htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8')?>" data-image-title="<?=htmlspecialchars($denominationLabel, ENT_QUOTES, 'UTF-8')?>" aria-label="View <?=htmlspecialchars($denominationLabel, ENT_QUOTES, 'UTF-8')?> image larger">
						<img src="<?=htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8')?>" alt="Current <?=htmlspecialchars($denominationLabel, ENT_QUOTES, 'UTF-8')?> denomination image">
						<span class="currency-image-zoom-hint"><i class="fa-solid fa-magnifying-glass-plus" aria-hidden="true"></i> View larger</span>
					</button>
					<?php else:?>
					<div class="currency-image-placeholder currency-image-placeholder--<?=strtolower($imageKind)?>" role="img" aria-label="No <?=strtolower($imageKind)?> image set for <?=htmlspecialchars($denominationLabel, ENT_QUOTES, 'UTF-8')?>">
						<span class="currency-image-placeholder-value"><?=htmlspecialchars($placeholderValue, ENT_QUOTES, 'UTF-8')?></span>
						<span class="currency-image-placeholder-code"><?=htmlspecialchars($placeholderCode, ENT_QUOTES, 'UTF-8')?></span>
					</div>
					<span class="currency-image-placeholder-kind"><?=$imageKind?></span>
					<?php endif?>
				</div>
				<div class="currency-image-fit-controls" role="group" aria-label="Preview fit for <?=htmlspecialchars($denominationLabel, ENT_QUOTES, 'UTF-8')?>">
					<span class="currency-image-fit-label">Preview only</span>
					<button class="currency-image-fit-button is-active" type="button" data-fit-mode="contain" aria-pressed="true">Contain</button>
					<button class="currency-image-fit-button" type="button" data-fit-mode="cover" aria-pressed="false">Crop</button>
				</div>
				</div>
				<div class="currency-image-controls">
					<div class="currency-image-title">
						<strong><?=htmlspecialchars($denominationLabel, ENT_QUOTES, 'UTF-8')?></strong>
						<span class="currency-image-kind-badge"><?=$imageKind?></span>
						<small class="text-muted currency-image-saved-label"><?= $isCustomImage ? 'Custom image' : ($imageUrl !== '' ? 'Default image' : 'No image set') ?></small>
					</div>
					<label class="currency-image-dropzone" for="<?=htmlspecialchars($fileField, ENT_QUOTES, 'UTF-8')?>">
						<i class="fa-solid fa-cloud-arrow-up" aria-hidden="true"></i>
						<span>Drop image here or <u>browse</u></span>
						<input class="form-control currency-image-upload" type="file" name="<?=htmlspecialchars($fileField, ENT_QUOTES, 'UTF-8')?>" id="<?=htmlspecialchars($fileField, ENT_QUOTES, 'UTF-8')?>" aria-label="Upload image for <?=htmlspecialchars($denominationLabel, ENT_QUOTES, 'UTF-8')?>" accept="image/jpeg,image/png,image/webp,image/gif">
					</label>
					<div class="currency-image-status small" role="status" aria-live="polite">No changes</div>
					<button class="currency-image-clear btn btn-sm btn-link p-0" type="button" hidden>Clear selection</button>
					<input type="hidden" class="currency-image-restore-input" name="<?=htmlspecialchars($restoreField, ENT_QUOTES, 'UTF-8')?>" value="">
					<?php if($isCustomImage):?>
					<div class="form-check currency-image-remove">
						<input class="form-check-input currency-image-remove-input visually-hidden" type="checkbox" name="<?=htmlspecialchars($removeField, ENT_QUOTES, 'UTF-8')?>" id="<?=htmlspecialchars($removeField, ENT_QUOTES, 'UTF-8')?>" value="1" tabindex="-1" aria-hidden="true">
						<button class="btn btn-sm btn-outline-secondary currency-image-restore-default" type="button" aria-pressed="false"><?= $defaultImageUrl !== '' ? 'Restore default' : 'Remove custom image' ?></button>
					</div>
					<?php endif?>
					<?php if($cardHistory):?>
					<details class="currency-image-history">
						<summary>Recent history <span class="badge text-bg-secondary"><?=$cardHistory ? count($cardHistory) : 0?></span></summary>
						<ol class="currency-image-history-list">
							<?php foreach($cardHistory as $historyEntry):
								$historyPreviousPath = trim((string)($historyEntry->previous_path ?? ''));
								$historyPathValid = $historyPreviousPath === '';
								if($historyPreviousPath !== '' && str_starts_with($historyPreviousPath, 'uploads/') && !in_array('..', explode('/', $historyPreviousPath), true)){
									$historyUploadsRoot = realpath(ROOTPATH . 'uploads');
									$historyAbsolutePath = realpath(ROOTPATH . $historyPreviousPath);
									$historyPathValid = $historyUploadsRoot !== false && $historyAbsolutePath !== false && str_starts_with($historyAbsolutePath, $historyUploadsRoot . DIRECTORY_SEPARATOR) && is_file($historyAbsolutePath);
								}
								$historyImageUrl = $defaultImageUrl;
								if($historyPathValid && $historyPreviousPath !== ''){
									$historyImageUrl = (string)(parse_url(app_http_path($historyPreviousPath), PHP_URL_PATH) ?: '/' . ltrim($historyPreviousPath, '/'));
								}
								$historyDate = strtotime((string)($historyEntry->date_created ?? ''));
							?>
							<li class="currency-image-history-entry">
								<div class="currency-image-history-thumb">
									<?php if($historyImageUrl !== ''):?>
									<img src="<?=htmlspecialchars($historyImageUrl, ENT_QUOTES, 'UTF-8')?>" alt="Previous <?=htmlspecialchars($denominationLabel, ENT_QUOTES, 'UTF-8')?> image">
									<?php else:?>
									<span>No image</span>
									<?php endif?>
								</div>
								<div class="currency-image-history-copy">
									<strong><?=htmlspecialchars(ucfirst((string)$historyEntry->action), ENT_QUOTES, 'UTF-8')?></strong>
									<small><?=htmlspecialchars((string)($historyEntry->changed_by_name ?? 'Unknown user'), ENT_QUOTES, 'UTF-8')?> · <?=htmlspecialchars($historyDate ? date('M j, Y · g:i a', $historyDate) : (string)$historyEntry->date_created, ENT_QUOTES, 'UTF-8')?></small>
								</div>
								<?php if($historyPathValid):?>
								<button class="btn btn-sm btn-outline-primary currency-image-history-restore" type="button" data-history-id="<?= (int)$historyEntry->id?>" data-restore-src="<?=htmlspecialchars($historyImageUrl, ENT_QUOTES, 'UTF-8')?>" data-restore-custom="<?=$historyPreviousPath !== '' ? 'true' : 'false'?>" aria-label="Restore the image state before this change for <?=htmlspecialchars($denominationLabel, ENT_QUOTES, 'UTF-8')?>">Restore</button>
								<?php else:?>
								<span class="small text-danger">Image unavailable</span>
								<?php endif?>
							</li>
							<?php endforeach?>
						</ol>
					</details>
					<?php endif?>
				</div>
			</div>
			<?php endforeach?>
		</div>
	</details>
	<?php endforeach?>
	<div class="modal fade currency-image-modal" id="currencyImagePreviewModal" tabindex="-1" aria-labelledby="currencyImagePreviewTitle" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered modal-xl">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title" id="currencyImagePreviewTitle">Currency denomination</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
				</div>
				<div class="modal-body">
					<div class="currency-image-modal-fit" role="group" aria-label="Preview fit">
						<span>Preview fit</span>
						<button class="currency-image-fit-button is-active" type="button" data-modal-fit-mode="contain" aria-pressed="true">Contain</button>
						<button class="currency-image-fit-button" type="button" data-modal-fit-mode="cover" aria-pressed="false">Crop</button>
					</div>
					<img class="currency-image-modal-preview" src="" alt="">
				</div>
			</div>
		</div>
	</div>
	<div class="currency-image-save-bar" id="currencyImageSaveBar" hidden>
		<div class="currency-image-save-copy">
			<strong id="currencyImageSaveCount">No pending image changes</strong>
			<span>Saving here submits all Admin Settings changes.</span>
		</div>
		<div class="currency-image-save-actions">
			<button class="btn btn-outline-secondary" type="button" id="currencyImageDiscard">Discard image changes</button>
			<button class="btn btn-primary" type="button" id="currencyImageSave"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Save all settings</button>
		</div>
	</div>
</div>
<script>
	(function(){
		const root = document.querySelector('.currency-image-settings');
		if (!root) return;
		const cards = Array.from(root.querySelectorAll('.currency-image-option'));
		const groups = Array.from(root.querySelectorAll('.currency-image-group'));
		const pending = new Map();
		const objectUrls = new WeakMap();
		const search = root.querySelector('#currencyImageSearch');
		const kindFilter = root.querySelector('#currencyImageKindFilter');
		const statusFilter = root.querySelector('#currencyImageStatusFilter');
		const pendingSummary = root.querySelector('#currencyImagePendingSummary');
		const bulkInput = root.querySelector('#currencyImageBulkInput');
		const bulkReview = root.querySelector('#currencyImageBulkReview');
		const bulkItems = root.querySelector('#currencyImageBulkItems');
		const bulkMessage = root.querySelector('#currencyImageBulkMessage');
		const bulkRows = [];
		const bulkObjectUrls = [];
		const initialPreviews = new WeakMap();
		const saveBar = root.querySelector('#currencyImageSaveBar');
		const saveCount = root.querySelector('#currencyImageSaveCount');
		const saveButton = root.querySelector('#currencyImageSave');
		const discardButton = root.querySelector('#currencyImageDiscard');
		const nextMissingButton = root.querySelector('#currencyImageNextMissing');
		const navigationStatus = root.querySelector('#currencyImageNavigationStatus');
		const settingsForm = root.closest('form');
		let savingControls = [];
		let nextMissingIndex = -1;
		let activeModalCard = null;
		const allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
		const allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
		cards.forEach(function(card){
			initialPreviews.set(card, card.querySelector('.currency-image-preview').innerHTML);
		});

		function setStatus(card, message, state){
			const status = card.querySelector('.currency-image-status');
			status.textContent = message;
			status.dataset.state = state || '';
		}
		function validateFile(file){
			const extension = (file.name.split('.').pop() || '').toLowerCase();
			return allowedTypes.includes(file.type) && allowedExtensions.includes(extension) && file.size <= 1024 * 1024;
		}
		function cardWillHaveImage(card){
			const action = pending.get(card);
			if(action === 'upload') return true;
			if(action === 'remove') return card.dataset.defaultSet === 'true';
			if(action === 'restore') return card.dataset.pendingRestoreSet === 'true';
			return card.dataset.set === 'true';
		}
		function cardWillHaveCustomImage(card){
			const action = pending.get(card);
			if(action === 'upload') return true;
			if(action === 'remove') return false;
			if(action === 'restore') return card.dataset.pendingRestoreCustom === 'true';
			return card.dataset.custom === 'true';
		}
		function updateDashboard(){
			groups.forEach(function(group){
				const currency = group.dataset.currency;
				const currencyCards = cards.filter(card => card.dataset.currency === currency);
				const setCount = currencyCards.filter(cardWillHaveImage).length;
				const dashboard = root.querySelector('[data-dashboard-currency="' + currency + '"]');
				if(!dashboard) return;
				const total = currencyCards.length;
				dashboard.querySelector('.currency-image-dashboard-count').textContent = String(setCount);
				dashboard.querySelector('.currency-image-dashboard-missing').textContent = (total - setCount) + ' missing';
				dashboard.querySelector('.progress').setAttribute('aria-valuenow', String(setCount));
				dashboard.querySelector('.progress-bar').style.width = (total ? Math.round(setCount / total * 100) : 0) + '%';
			});
		}
		function updatePendingSummary(){
			const count = pending.size;
			pendingSummary.textContent = count ? count + ' image change' + (count === 1 ? '' : 's') + ' ready to save.' : 'No pending image changes.';
			saveBar.hidden = count === 0;
			saveCount.textContent = count ? count + ' image change' + (count === 1 ? '' : 's') + ' pending' : 'No pending image changes';
			cards.forEach(card => card.classList.toggle('currency-image-option--pending', pending.has(card)));
		}
		function updateFilters(){
			const query = (search.value || '').trim().toLowerCase();
			cards.forEach(function(card){
				const matchesSearch = !query || card.dataset.search.includes(query);
				const matchesKind = kindFilter.value === 'all' || card.dataset.kind === kindFilter.value;
				const matchesStatus = statusFilter.value === 'all'
					|| statusFilter.value === 'missing' && !cardWillHaveImage(card)
					|| statusFilter.value === 'set' && cardWillHaveImage(card)
					|| statusFilter.value === 'custom' && cardWillHaveCustomImage(card);
				card.hidden = !(matchesSearch && matchesKind && matchesStatus);
			});
			groups.forEach(group => group.hidden = !group.querySelector('.currency-image-option:not([hidden])'));
		}
		function renderPlaceholder(card){
			const preview = card.querySelector('.currency-image-preview');
			preview.classList.add('currency-image-preview--empty');
			preview.replaceChildren();
			const placeholder = document.createElement('div');
			placeholder.className = 'currency-image-placeholder currency-image-placeholder--' + card.dataset.kind;
			placeholder.setAttribute('role', 'img');
			placeholder.setAttribute('aria-label', 'No ' + card.dataset.kind + ' image set for ' + card.dataset.label);
			const value = document.createElement('span');
			value.className = 'currency-image-placeholder-value';
			value.textContent = card.dataset.placeholderValue || card.dataset.denomination;
			const code = document.createElement('span');
			code.className = 'currency-image-placeholder-code';
			code.textContent = card.dataset.placeholderCode || card.dataset.currency;
			placeholder.append(value, code);
			const kindLabel = document.createElement('span');
			kindLabel.className = 'currency-image-placeholder-kind';
			kindLabel.textContent = card.dataset.kind === 'coin' ? 'Coin' : 'Banknote';
			preview.append(placeholder, kindLabel);
		}
		function renderImagePreview(card, src, title, alt){
			const preview = card.querySelector('.currency-image-preview');
			if(!src){
				renderPlaceholder(card);
				return;
			}
			const previousUrl = objectUrls.get(card);
			if(previousUrl && previousUrl !== src) URL.revokeObjectURL(previousUrl);
			if(src.startsWith('blob:')) objectUrls.set(card, src);
			else objectUrls.delete(card);
			preview.classList.remove('currency-image-preview--empty');
			const button = document.createElement('button');
			button.className = 'currency-image-preview-button';
			button.type = 'button';
			button.dataset.bsToggle = 'modal';
			button.dataset.bsTarget = '#currencyImagePreviewModal';
			button.dataset.imageSrc = src;
			button.dataset.imageTitle = title || card.dataset.label;
			button.setAttribute('aria-label', 'Preview image for ' + card.dataset.label);
			const image = document.createElement('img');
			image.src = src;
			image.alt = alt || 'Preview for ' + card.dataset.label;
			const hint = document.createElement('span');
			hint.className = 'currency-image-zoom-hint';
			hint.textContent = 'View larger';
			button.append(image, hint);
			preview.replaceChildren(button);
		}
		function restoreInitialPreview(card){
			const preview = card.querySelector('.currency-image-preview');
			preview.innerHTML = initialPreviews.get(card);
			preview.classList.toggle('currency-image-preview--empty', card.dataset.set !== 'true');
		}
		function setFit(card, mode){
			const fit = mode === 'cover' ? 'cover' : 'contain';
			card.querySelector('.currency-image-preview').dataset.fit = fit;
			card.querySelectorAll('.currency-image-fit-button').forEach(function(button){
				const active = button.dataset.fitMode === fit;
				button.classList.toggle('is-active', active);
				button.setAttribute('aria-pressed', String(active));
			});
			if(activeModalCard === card){
				const modalImage = modal.querySelector('.currency-image-modal-preview');
				modalImage.dataset.fit = fit;
				modal.querySelectorAll('[data-modal-fit-mode]').forEach(function(button){
					const active = button.dataset.modalFitMode === fit;
					button.classList.toggle('is-active', active);
					button.setAttribute('aria-pressed', String(active));
				});
			}
		}
		function setRestoreDefaultButton(card, selected){
			const button = card.querySelector('.currency-image-restore-default');
			if(!button) return;
			const defaultText = card.dataset.defaultSet === 'true' ? 'Restore default' : 'Remove custom image';
			button.setAttribute('aria-pressed', String(selected));
			button.textContent = selected ? 'Undo' : defaultText;
		}
		function setSaving(isSaving){
			if(!settingsForm) return;
			if(isSaving){
				settingsForm.setAttribute('aria-busy', 'true');
				const controls = new Set(settingsForm.querySelectorAll('input,select,textarea,button'));
				controls.add(saveButton);
				controls.add(discardButton);
				savingControls = Array.from(controls).map(function(control){
					return {control:control, disabled:control.disabled};
				});
				savingControls.forEach(item => item.control.disabled = true);
				return;
			}
			savingControls.forEach(item => item.control.disabled = item.disabled);
			savingControls = [];
			settingsForm.removeAttribute('aria-busy');
		}
		function clearPendingFile(card){
			const input = card.querySelector('.currency-image-upload');
			input.value = '';
			const url = objectUrls.get(card);
			if(url) URL.revokeObjectURL(url);
			objectUrls.delete(card);
		}
		function setCardFile(card, file){
			if(!validateFile(file)){
				const message = pending.get(card) === 'upload'
					? 'Invalid image rejected; previous selection retained.'
					: 'Invalid image: use JPG, PNG, WebP or GIF up to 1 MB.';
				setStatus(card, message, 'error');
				return false;
			}
			const input = card.querySelector('.currency-image-upload');
			if(typeof DataTransfer === 'undefined'){
				setStatus(card, 'Your browser cannot assign dropped files. Please use Browse.', 'error');
				return false;
			}
			try{
				const transfer = new DataTransfer();
				transfer.items.add(file);
				input.files = transfer.files;
			}catch(error){
				setStatus(card, 'Could not attach the image. Please use Browse instead.', 'error');
				return false;
			}
			input.dispatchEvent(new Event('change', {bubbles:true}));
			return input.files.length > 0;
		}
		function clearSelection(card){
			clearPendingFile(card);
			card.querySelector('.currency-image-restore-input').value = '';
			card.dataset.pendingRestoreSrc = '';
			card.dataset.pendingRestoreSet = '';
			card.dataset.pendingRestoreCustom = '';
			const removeInput = card.querySelector('.currency-image-remove input');
			if(removeInput && removeInput.checked){
				pending.set(card, 'remove');
				renderImagePreview(card, card.dataset.defaultSrc, card.dataset.label + ' · default image');
				setStatus(card, card.dataset.defaultSet === 'true' ? 'Restore queued · save settings to apply' : 'Removal queued · save settings to apply', 'pending');
			}else{
				pending.delete(card);
				restoreInitialPreview(card);
				setStatus(card, 'No changes', '');
			}
			setRestoreDefaultButton(card, Boolean(removeInput && removeInput.checked));
			card.querySelector('.currency-image-clear').hidden = true;
			updateDashboard();
			updateFilters();
			updatePendingSummary();
		}
		function autoMatch(file){
			const base = file.name.replace(/\.[^.]+$/, '').toLowerCase();
			const currency = /(^|[^a-z])(ghs|cedi|cedis)([^a-z]|$)/.test(base) ? 'GHS' : (/(^|[^a-z])(cfa|xof)([^a-z]|$)/.test(base) ? 'CFA' : '');
			if(!currency) return {id:'', confidence:'none', reason:'No currency code found in filename'};
			const matches = cards.filter(function(card){
				if(card.dataset.currency !== currency) return false;
				const value = card.dataset.denomination.toLowerCase();
				const pattern = value.includes('.') ? value.replace('.', '[.p-]?') : value;
				const valueMatch = new RegExp('(^|[^0-9])' + pattern + '([^0-9]|$)').test(base);
				const labelTokens = card.dataset.label.toLowerCase().replace(/\b(ghs|cfa|xof)\b/g, '').match(/[a-z0-9]+/g) || [];
				const labelPattern = labelTokens.join('[^a-z0-9]+');
				const labelMatch = labelPattern !== '' && new RegExp('(^|[^a-z0-9])' + labelPattern + '([^a-z0-9]|$)').test(base);
				return valueMatch || labelMatch;
			});
			if(matches.length === 1){
				return {
					id:matches[0].querySelector('.currency-image-upload').id,
					confidence:'high',
					reason:'Exact currency and denomination filename match'
				};
			}
			return {
				id:'',
				confidence:'none',
				reason:matches.length ? 'Filename matches more than one denomination' : 'No exact denomination found in filename'
			};
		}
		function setBulkRowState(row, message, state){
			row.baseMessage = message;
			row.baseState = state || '';
			updateBulkConflicts();
		}
		function updateBulkConflicts(){
			const counts = new Map();
			bulkRows.forEach(function(row){
				if(row.targetId) counts.set(row.targetId, (counts.get(row.targetId) || 0) + 1);
			});
			let conflicts = 0;
			bulkRows.forEach(function(row){
				const duplicate = Boolean(row.targetId && counts.get(row.targetId) > 1);
				row.duplicate = duplicate;
				row.element.classList.toggle('currency-image-bulk-item--conflict', duplicate);
				if(duplicate){
					conflicts++;
					row.state.textContent = 'Duplicate denomination assignment · choose a unique target';
					row.state.dataset.state = 'error';
				}else{
					row.state.textContent = row.baseMessage || '';
					if(row.baseState){
						row.state.dataset.state = row.baseState;
					}else{
						delete row.state.dataset.state;
					}
				}
			});
			return conflicts;
		}
		function clearBulkReview(){
			bulkInput.value = '';
			bulkObjectUrls.forEach(url => URL.revokeObjectURL(url));
			bulkObjectUrls.length = 0;
			bulkRows.length = 0;
			bulkItems.replaceChildren();
			bulkReview.hidden = true;
			bulkMessage.textContent = '';
		}
		function renderBulkTargetPicker(panel, selectedId, fileName){
			panel.replaceChildren();
			['GHS', 'CFA'].forEach(function(currency){
				const currencyCards = cards.filter(card => card.dataset.currency === currency);
				if(!currencyCards.length) return;
				const section = document.createElement('section');
				section.className = 'currency-image-bulk-badge-group';
				const heading = document.createElement('strong');
				heading.textContent = currency;
				const badges = document.createElement('div');
				badges.className = 'currency-image-bulk-badges';
				currencyCards.forEach(function(card){
					const input = card.querySelector('.currency-image-upload');
					const badge = document.createElement('button');
					badge.type = 'button';
					badge.className = 'currency-image-denomination-badge';
					badge.dataset.targetId = input.id;
					badge.setAttribute('aria-label', 'Match ' + fileName + ' to ' + card.dataset.label);
					badge.setAttribute('aria-pressed', input.id === selectedId ? 'true' : 'false');
					badge.textContent = card.dataset.label;
					badge.addEventListener('click', function(){
						const rowData = bulkRows.find(row => row.panel === panel);
						if(!rowData) return;
						rowData.targetId = input.id;
						rowData.matchConfidence = 'manual';
						rowData.matchSource.textContent = 'Manually matched';
						rowData.matchSource.dataset.confidence = 'manual';
						rowData.targetSummary.textContent = card.dataset.label + ' · ' + card.dataset.kind;
						rowData.targetButton.textContent = 'Change match';
						rowData.targetButton.setAttribute('aria-expanded', 'false');
						panel.hidden = true;
						panel.querySelectorAll('.currency-image-denomination-badge').forEach(function(option){
							option.setAttribute('aria-pressed', option === badge ? 'true' : 'false');
						});
						setBulkRowState(rowData, 'Ready to apply', '');
						rowData.targetButton.focus();
					});
					badges.append(badge);
				});
				section.append(heading, badges);
				panel.append(section);
			});
		}

		cards.forEach(function(card){
			const input = card.querySelector('.currency-image-upload');
			const dropzone = card.querySelector('.currency-image-dropzone');
			input.addEventListener('change', function(){
				if(!input.files || !input.files[0]) return;
				const file = input.files[0];
				if(!validateFile(file)){
					card.querySelector('.currency-image-restore-input').value = '';
					const removeInput = card.querySelector('.currency-image-remove input');
					if(removeInput) removeInput.checked = false;
					setRestoreDefaultButton(card, false);
					clearSelection(card);
					setStatus(card, 'Invalid image: use JPG, PNG, WebP or GIF up to 1 MB.', 'error');
					return;
				}
				card.querySelector('.currency-image-restore-input').value = '';
				card.dataset.pendingRestoreSrc = '';
				card.dataset.pendingRestoreSet = '';
				card.dataset.pendingRestoreCustom = '';
				const removeInput = card.querySelector('.currency-image-remove input');
				if(removeInput) removeInput.checked = false;
				setRestoreDefaultButton(card, false);
				pending.set(card, 'upload');
				const url = URL.createObjectURL(file);
				renderImagePreview(card, url, card.dataset.label + ' · selected preview', 'Selected preview for ' + card.dataset.label);
				setStatus(card, 'Ready to save · ' + file.name, 'pending');
				card.querySelector('.currency-image-clear').hidden = false;
				updateDashboard();
				updateFilters();
				updatePendingSummary();
			});
			card.querySelector('.currency-image-clear').addEventListener('click', function(){ clearSelection(card); });
			const removeInput = card.querySelector('.currency-image-remove input');
			if(removeInput){
				removeInput.addEventListener('change', function(){
					if(removeInput.checked){
						clearPendingFile(card);
						card.querySelector('.currency-image-restore-input').value = '';
						card.dataset.pendingRestoreSrc = '';
						card.dataset.pendingRestoreSet = '';
						card.dataset.pendingRestoreCustom = '';
						pending.set(card, 'remove');
						renderImagePreview(card, card.dataset.defaultSrc, card.dataset.label + ' · default image');
						setStatus(card, card.dataset.defaultSet === 'true' ? 'Restore queued · save settings to apply' : 'Removal queued · save settings to apply', 'pending');
					}else{
						pending.delete(card);
						restoreInitialPreview(card);
						setStatus(card, 'No changes', '');
					}
					setRestoreDefaultButton(card, removeInput.checked);
					card.querySelector('.currency-image-clear').hidden = true;
					updateDashboard();
					updateFilters();
					updatePendingSummary();
				});
			}
			const restoreDefaultButton = card.querySelector('.currency-image-restore-default');
			if(restoreDefaultButton){
				restoreDefaultButton.addEventListener('click', function(){
					removeInput.checked = !removeInput.checked;
					removeInput.dispatchEvent(new Event('change', {bubbles:true}));
				});
			}
			card.querySelectorAll('.currency-image-fit-button').forEach(function(button){
				button.addEventListener('click', function(){
					setFit(card, button.dataset.fitMode);
				});
			});
			card.querySelectorAll('.currency-image-history-restore').forEach(function(button){
				button.addEventListener('click', function(){
					clearPendingFile(card);
					if(removeInput) removeInput.checked = false;
					setRestoreDefaultButton(card, false);
					const restoreInput = card.querySelector('.currency-image-restore-input');
					restoreInput.value = button.dataset.historyId;
					card.dataset.pendingRestoreSrc = button.dataset.restoreSrc || '';
					card.dataset.pendingRestoreSet = button.dataset.restoreSrc ? 'true' : 'false';
					card.dataset.pendingRestoreCustom = button.dataset.restoreCustom || 'false';
					renderImagePreview(card, card.dataset.pendingRestoreSrc, card.dataset.label + ' · historical preview');
					pending.set(card, 'restore');
					setStatus(card, 'Previous image selected · save settings to restore', 'pending');
					card.querySelector('.currency-image-clear').hidden = false;
					updateDashboard();
					updateFilters();
					updatePendingSummary();
				});
			});
			dropzone.addEventListener('dragover', function(event){
				event.preventDefault();
				dropzone.classList.add('currency-image-dropzone--active');
			});
			dropzone.addEventListener('dragleave', function(event){
				if(!dropzone.contains(event.relatedTarget)) dropzone.classList.remove('currency-image-dropzone--active');
			});
			dropzone.addEventListener('drop', function(event){
				event.preventDefault();
				dropzone.classList.remove('currency-image-dropzone--active');
				const file = event.dataTransfer && event.dataTransfer.files[0];
				if(file) setCardFile(card, file);
			});
		});

		search.addEventListener('input', updateFilters);
		kindFilter.addEventListener('change', updateFilters);
		statusFilter.addEventListener('change', updateFilters);
		root.querySelector('#currencyImageFiltersReset').addEventListener('click', function(){
			search.value = '';
			kindFilter.value = 'all';
			statusFilter.value = 'all';
			kindFilter.dispatchEvent(new Event('change', {bubbles:true}));
			statusFilter.dispatchEvent(new Event('change', {bubbles:true}));
			search.focus();
		});
		nextMissingButton.addEventListener('click', function(){
			search.value = '';
			kindFilter.value = 'all';
			statusFilter.value = 'missing';
			kindFilter.dispatchEvent(new Event('change', {bubbles:true}));
			statusFilter.dispatchEvent(new Event('change', {bubbles:true}));
			const missingCards = cards.filter(card => !cardWillHaveImage(card));
			if(!missingCards.length){
				navigationStatus.textContent = 'All denomination images are set.';
				return;
			}
			const nextCard = missingCards.find(card => cards.indexOf(card) > nextMissingIndex) || missingCards[0];
			nextMissingIndex = cards.indexOf(nextCard);
			const group = nextCard.closest('.currency-image-group');
			if(group) group.open = true;
			nextCard.scrollIntoView({behavior:window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block:'center'});
			nextCard.querySelector('.currency-image-upload').focus({preventScroll:true});
			navigationStatus.textContent = 'Showing missing image for ' + nextCard.dataset.label + '.';
		});
		function discardPendingChanges(){
			cards.forEach(function(card){
				clearPendingFile(card);
				const removeInput = card.querySelector('.currency-image-remove input');
				if(removeInput) removeInput.checked = false;
				card.querySelector('.currency-image-restore-input').value = '';
				card.dataset.pendingRestoreSrc = '';
				card.dataset.pendingRestoreSet = '';
				card.dataset.pendingRestoreCustom = '';
				card.querySelector('.currency-image-clear').hidden = true;
				setRestoreDefaultButton(card, false);
				restoreInitialPreview(card);
				setStatus(card, 'No changes', '');
			});
			pending.clear();
			clearBulkReview();
			updateDashboard();
			updateFilters();
			updatePendingSummary();
		}
		discardButton.addEventListener('click', function(){
			if(!pending.size) return;
			if(window.Swal && typeof window.Swal.fire === 'function'){
				window.Swal.fire({
					icon: 'warning',
					title: 'Discard image changes?',
					text: 'Pending uploads, removals, and restores will be cleared.',
					showCancelButton: true,
					confirmButtonText: 'Discard changes',
					cancelButtonText: 'Keep editing',
					buttonsStyling: false,
					customClass: {
						confirmButton: 'btn btn-danger me-2',
						cancelButton: 'btn btn-outline-secondary',
					},
					reverseButtons: true,
					focusCancel: true,
				}).then(function(result){
					if(result.isConfirmed) discardPendingChanges();
				});
				return;
			}
			if(window.confirm('Discard all pending currency image uploads, removals, and restores?')){
				discardPendingChanges();
			}
		});
		saveButton.addEventListener('click', function(){
			if(!settingsForm){
				pendingSummary.textContent = 'Could not find the Admin Settings form. Reload the page before saving.';
				return;
			}
			if(typeof settingsForm.requestSubmit === 'function'){
				settingsForm.requestSubmit();
				return;
			}
			const settingsSubmitButton = document.getElementById('settingsSaveButton');
			if(settingsSubmitButton){
				settingsSubmitButton.click();
				return;
			}
			settingsForm.dispatchEvent(new Event('submit', {bubbles:true, cancelable:true}));
		});
		window.addEventListener('beforeunload', function(event){
			if(!pending.size) return;
			event.preventDefault();
			event.returnValue = '';
		});

		bulkInput.addEventListener('change', function(){
			bulkObjectUrls.forEach(url => URL.revokeObjectURL(url));
			bulkObjectUrls.length = 0;
			bulkRows.length = 0;
			bulkItems.replaceChildren();
			Array.from(bulkInput.files || []).forEach(function(file){
				const row = document.createElement('div');
				row.className = 'currency-image-bulk-item';
				const preview = document.createElement('div');
				preview.className = 'currency-image-bulk-preview';
				if(validateFile(file)){
					const image = document.createElement('img');
					image.src = URL.createObjectURL(file);
					image.alt = 'Preview of ' + file.name;
					bulkObjectUrls.push(image.src);
					preview.append(image);
				}else{
					preview.setAttribute('aria-label', 'No preview available for invalid image');
					preview.textContent = 'No preview';
				}
				const name = document.createElement('span');
				name.className = 'currency-image-bulk-name';
				name.textContent = file.name;
				const target = document.createElement('div');
				target.className = 'currency-image-bulk-target';
				const targetButton = document.createElement('button');
				targetButton.type = 'button';
				targetButton.className = 'currency-image-target-toggle';
				targetButton.setAttribute('aria-expanded', 'false');
				const targetSummary = document.createElement('span');
				targetSummary.className = 'currency-image-target-summary';
				const match = autoMatch(file);
				const selectedId = match.id;
				if(selectedId){
					const selectedCard = document.getElementById(selectedId).closest('.currency-image-option');
					targetSummary.textContent = selectedCard.dataset.label + ' · ' + selectedCard.dataset.kind;
					targetButton.textContent = 'Change match';
				}else{
					targetButton.textContent = 'Choose denomination';
					targetSummary.textContent = 'No denomination selected';
				}
				const matchSource = document.createElement('span');
				matchSource.className = 'currency-image-bulk-match-source';
				matchSource.textContent = match.reason;
				matchSource.dataset.confidence = match.confidence;
				const panel = document.createElement('div');
				panel.className = 'currency-image-target-picker';
				panel.hidden = true;
				renderBulkTargetPicker(panel, selectedId, file.name);
				targetButton.addEventListener('click', function(){
					panel.hidden = !panel.hidden;
					targetButton.setAttribute('aria-expanded', panel.hidden ? 'false' : 'true');
					if(!panel.hidden){
						const selectedBadge = panel.querySelector('[aria-pressed="true"]');
						const firstBadge = panel.querySelector('.currency-image-denomination-badge');
						if(selectedBadge || firstBadge) (selectedBadge || firstBadge).focus();
					}
				});
				panel.addEventListener('keydown', function(event){
					if(event.key === 'Escape'){
						panel.hidden = true;
						targetButton.setAttribute('aria-expanded', 'false');
						targetButton.focus();
					}
				});
				const state = document.createElement('span');
				state.className = 'currency-image-bulk-file-state';
				const validFile = validateFile(file);
				const baseMessage = validFile ? (selectedId ? 'Ready to apply' : 'Choose a denomination') : 'Invalid type or over 1 MB';
				const baseState = validFile ? '' : 'error';
				state.textContent = baseMessage;
				if(baseState) state.dataset.state = baseState;
				const bulkRow = {
					file:file,
					targetId:selectedId,
					targetButton:targetButton,
					targetSummary:targetSummary,
					matchSource:matchSource,
					matchConfidence:match.confidence,
					panel:panel,
					state:state,
					element:row,
					baseMessage:baseMessage,
					baseState:baseState
				};
				bulkRows.push(bulkRow);
				target.append(targetButton, targetSummary, matchSource, panel);
				row.append(preview, name, target, state);
				bulkItems.append(row);
			});
			bulkReview.hidden = bulkRows.length === 0;
			const conflicts = updateBulkConflicts();
			bulkMessage.textContent = bulkRows.length + ' file' + (bulkRows.length === 1 ? '' : 's') + ' to review.';
			if(conflicts){
				bulkMessage.textContent += ' Resolve ' + conflicts + ' duplicate assignment' + (conflicts === 1 ? '' : 's') + ' before applying.';
			}
		});
		root.querySelector('#currencyImageBulkApply').addEventListener('click', function(){
			const conflicts = updateBulkConflicts();
			let applied = 0;
			bulkRows.forEach(function(row){
				if(row.duplicate) return;
				if(!validateFile(row.file)){
					setBulkRowState(row, 'Invalid type or over 1 MB', 'error');
					return;
				}
				if(!row.targetId){
					setBulkRowState(row, 'Choose a denomination before applying', 'error');
					return;
				}
				const card = document.getElementById(row.targetId).closest('.currency-image-option');
				if(setCardFile(card, row.file)){
					setBulkRowState(row, 'Applied to ' + card.dataset.label, 'success');
					applied++;
				}
			});
			bulkMessage.textContent = applied + ' match' + (applied === 1 ? '' : 'es') + ' applied. Review previews, then save settings.';
			if(conflicts){
				bulkMessage.textContent += ' ' + conflicts + ' duplicate assignment' + (conflicts === 1 ? ' remains' : 's remain') + '; none of those files were applied.';
			}
		});
		root.querySelector('#currencyImageBulkClear').addEventListener('click', clearBulkReview);

		const modal = root.querySelector('#currencyImagePreviewModal');
		if(modal) document.body.appendChild(modal);
		if(saveBar) document.body.appendChild(saveBar);
		modal.addEventListener('show.bs.modal', function(event){
			const trigger = event.relatedTarget;
			if (!trigger || !trigger.matches('.currency-image-preview-button')) return;
			activeModalCard = trigger.closest('.currency-image-option');
			const image = modal.querySelector('.currency-image-modal-preview');
			const title = modal.querySelector('.modal-title');
			image.src = trigger.getAttribute('data-image-src') || '';
			image.alt = trigger.getAttribute('data-image-title') || 'Currency denomination';
			image.dataset.fit = activeModalCard ? activeModalCard.querySelector('.currency-image-preview').dataset.fit || 'contain' : 'contain';
			const fit = image.dataset.fit;
			modal.querySelectorAll('[data-modal-fit-mode]').forEach(function(button){
				const active = button.dataset.modalFitMode === fit;
				button.classList.toggle('is-active', active);
				button.setAttribute('aria-pressed', String(active));
			});
			title.textContent = image.alt;
		});
		modal.querySelectorAll('[data-modal-fit-mode]').forEach(function(button){
			button.addEventListener('click', function(){
				if(activeModalCard) setFit(activeModalCard, button.dataset.modalFitMode);
			});
		});
		modal.addEventListener('hidden.bs.modal', function(){
			const image = modal.querySelector('.currency-image-modal-preview');
			image.removeAttribute('src');
			image.alt = '';
			image.dataset.fit = 'contain';
			activeModalCard = null;
		});
		window.CurrencyImagesSettings = {
			beginSave: function(){
				saveBar.dataset.saving = 'true';
				setSaving(true);
				pending.forEach(function(action, card){
					const message = action === 'remove' ? 'Restoring default…' : (action === 'restore' ? 'Restoring history…' : 'Uploading…');
					setStatus(card, message, 'uploading');
				});
			},
			updateProgress: function(percent){
				pending.forEach(function(action, card){
					const message = action === 'remove' ? 'Saving default restore… ' : (action === 'restore' ? 'Restoring image… ' : 'Uploading… ');
					setStatus(card, message + percent + '%', 'uploading');
				});
			},
			finishSave: function(result){
				delete saveBar.dataset.saving;
				setSaving(false);
				if(result && result.success){
					pending.forEach(function(action, card){
						const removeInput = card.querySelector('.currency-image-remove input');
						if(action === 'remove'){
							card.dataset.set = card.dataset.defaultSet;
							card.dataset.custom = 'false';
							card.dataset.currentSrc = card.dataset.defaultSrc;
							renderImagePreview(card, card.dataset.defaultSrc, card.dataset.label + ' · default image');
							card.querySelector('.currency-image-saved-label').textContent = card.dataset.defaultSet === 'true' ? 'Default image' : 'No image set';
							setStatus(card, card.dataset.defaultSet === 'true' ? 'Default image restored' : 'Image removed', 'success');
						}else if(action === 'restore'){
							card.dataset.set = card.dataset.pendingRestoreSet || 'false';
							card.dataset.custom = card.dataset.pendingRestoreCustom || 'false';
							card.dataset.currentSrc = card.dataset.pendingRestoreSrc || '';
							renderImagePreview(card, card.dataset.currentSrc, card.dataset.label + ' · restored image');
							card.querySelector('.currency-image-saved-label').textContent = card.dataset.custom === 'true'
								? 'Custom image'
								: (card.dataset.set === 'true' ? 'Default image' : 'No image set');
							setStatus(card, 'Previous image restored', 'success');
						}else{
							card.dataset.set = 'true';
							card.dataset.custom = 'true';
							card.dataset.currentSrc = objectUrls.get(card) || '';
							card.querySelector('.currency-image-saved-label').textContent = 'Custom image';
							setStatus(card, 'Saved successfully', 'success');
						}
						if(removeInput) removeInput.checked = false;
						card.querySelector('.currency-image-restore-input').value = '';
						card.dataset.pendingRestoreSrc = '';
						card.dataset.pendingRestoreSet = '';
						card.dataset.pendingRestoreCustom = '';
						card.querySelector('.currency-image-clear').hidden = true;
						setRestoreDefaultButton(card, false);
						initialPreviews.set(card, card.querySelector('.currency-image-preview').innerHTML);
					});
					pending.clear();
					updateDashboard();
					updateFilters();
					updatePendingSummary();
					return;
				}
				const errors = result && result.errors && typeof result.errors === 'object' ? result.errors : {};
				pending.forEach(function(action, card){
					const input = card.querySelector('.currency-image-upload');
					const removeInput = card.querySelector('.currency-image-remove input');
					const restoreInput = card.querySelector('.currency-image-restore-input');
					const fieldName = action === 'restore'
						? restoreInput.name
						: (action === 'remove' && removeInput ? removeInput.name : input.name);
					const message = errors[fieldName];
					setStatus(card, message ? String(message) : 'Not saved · review errors and try again', 'error');
				});
			}
		};
		updateDashboard();
		updateFilters();
	})();
</script>
