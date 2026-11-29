<?php
$currencyImageMaps = function_exists('admin_settings_currency_image_maps')
	? admin_settings_currency_image_maps($row ?? null)
	: ['GHS' => [], 'CFA' => []];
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
		</div>
		<div class="currency-image-bulk">
			<label for="currencyImageBulkInput"><strong>Bulk image matching</strong></label>
			<div class="small text-muted">Choose multiple files, review or change each denomination match, then apply them before saving. Names containing a currency and value (for example <code>GHS_5.jpg</code>) are matched automatically.</div>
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
				$peswaValue = (int)round((float)$denomination * 100);
				$isPeswa = $currency === 'GHS' && (float)$denomination < 1;
				$denominationLabel = $isPeswa
					? $peswaValue . ($peswaValue === 1 ? ' peswa' : ' peswas')
					: $denomination . ' ' . $currency;
				$placeholderValue = $isPeswa ? (string)$peswaValue : $denomination;
				$placeholderCode = $isPeswa
					? ($peswaValue === 1 ? 'PESWA' : 'PESWAS')
					: $currency;
			?>
			<div class="currency-image-option" data-currency="<?=htmlspecialchars($currency, ENT_QUOTES, 'UTF-8')?>" data-denomination="<?=htmlspecialchars($denomination, ENT_QUOTES, 'UTF-8')?>" data-kind="<?=strtolower($imageKind)?>" data-set="<?=$isImageSet ? 'true' : 'false'?>" data-custom="<?=$isCustomImage ? 'true' : 'false'?>" data-search="<?=htmlspecialchars(strtolower($denominationLabel . ' ' . $denomination . ' ' . $imageKind . ' ' . $currency), ENT_QUOTES, 'UTF-8')?>" data-label="<?=htmlspecialchars($denominationLabel, ENT_QUOTES, 'UTF-8')?>">
				<div class="currency-image-preview currency-image-preview--<?=strtolower($currency)?><?=$imageUrl === '' ? ' currency-image-preview--empty' : ''?>" data-initial-set="<?=$isImageSet ? 'true' : 'false'?>">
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
					<?php if($isCustomImage):?>
					<div class="form-check currency-image-remove">
						<input class="form-check-input" type="checkbox" name="<?=htmlspecialchars($removeField, ENT_QUOTES, 'UTF-8')?>" id="<?=htmlspecialchars($removeField, ENT_QUOTES, 'UTF-8')?>" value="1">
						<label class="form-check-label small" for="<?=htmlspecialchars($removeField, ENT_QUOTES, 'UTF-8')?>">Remove current image</label>
					</div>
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
					<img class="currency-image-modal-preview" src="" alt="">
				</div>
			</div>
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
		const savedPreviews = new WeakMap();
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
		const allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
		const allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

		function escapeHtml(value){
			return String(value).replace(/[&<>"']/g, function(char){
				return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char];
			});
		}
		function setStatus(card, message, state){
			const status = card.querySelector('.currency-image-status');
			status.textContent = message;
			status.dataset.state = state || '';
		}
		function validateFile(file){
			const extension = (file.name.split('.').pop() || '').toLowerCase();
			return allowedTypes.includes(file.type) && allowedExtensions.includes(extension) && file.size <= 1024 * 1024;
		}
		function updateDashboard(){
			groups.forEach(function(group){
				const currency = group.dataset.currency;
				const currencyCards = cards.filter(card => card.dataset.currency === currency);
				const setCount = currencyCards.filter(card => card.dataset.set === 'true').length;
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
			cards.forEach(card => card.classList.toggle('currency-image-option--pending', pending.has(card)));
		}
		function updateFilters(){
			const query = (search.value || '').trim().toLowerCase();
			cards.forEach(function(card){
				const matchesSearch = !query || card.dataset.search.includes(query);
				const matchesKind = kindFilter.value === 'all' || card.dataset.kind === kindFilter.value;
				const matchesStatus = statusFilter.value === 'all'
					|| statusFilter.value === 'missing' && card.dataset.set !== 'true'
					|| statusFilter.value === 'set' && card.dataset.set === 'true'
					|| statusFilter.value === 'custom' && card.dataset.custom === 'true';
				card.hidden = !(matchesSearch && matchesKind && matchesStatus);
			});
			groups.forEach(group => group.hidden = !group.querySelector('.currency-image-option:not([hidden])'));
		}
		function renderSelectedPreview(card, file){
			const preview = card.querySelector('.currency-image-preview');
			if(!savedPreviews.has(card)) savedPreviews.set(card, preview.innerHTML);
			const previousUrl = objectUrls.get(card);
			if(previousUrl) URL.revokeObjectURL(previousUrl);
			const url = URL.createObjectURL(file);
			objectUrls.set(card, url);
			preview.classList.remove('currency-image-preview--empty');
			preview.innerHTML = '<button class="currency-image-preview-button" type="button" data-bs-toggle="modal" data-bs-target="#currencyImagePreviewModal" aria-label="Preview selected image"><img alt=""><span class="currency-image-zoom-hint"><i class="fa-solid fa-magnifying-glass-plus" aria-hidden="true"></i> View larger</span></button>';
			const button = preview.querySelector('button');
			button.dataset.imageSrc = url;
			button.dataset.imageTitle = card.dataset.label + ' · selected preview';
			button.setAttribute('aria-label', 'Preview selected image for ' + card.dataset.label);
			const image = button.querySelector('img');
			image.src = url;
			image.alt = 'Selected preview for ' + card.dataset.label;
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
			card.querySelector('.currency-image-upload').value = '';
			const url = objectUrls.get(card);
			if(url) URL.revokeObjectURL(url);
			objectUrls.delete(card);
			if(savedPreviews.has(card)){
				const preview = card.querySelector('.currency-image-preview');
				preview.innerHTML = savedPreviews.get(card);
				preview.classList.toggle('currency-image-preview--empty', card.dataset.set !== 'true');
				savedPreviews.delete(card);
			}
			const removeInput = card.querySelector('.currency-image-remove input');
			if(removeInput && removeInput.checked){
				pending.set(card, 'remove');
				setStatus(card, 'Removal queued · save settings to apply', 'pending');
			}else{
				pending.delete(card);
				setStatus(card, 'No changes', '');
			}
			card.querySelector('.currency-image-clear').hidden = true;
			updatePendingSummary();
		}
		function autoMatch(file){
			const base = file.name.replace(/\.[^.]+$/, '').toLowerCase();
			const currency = /(^|[^a-z])(ghs|cedi|cedis)([^a-z]|$)/.test(base) ? 'GHS' : (/(^|[^a-z])(cfa|xof)([^a-z]|$)/.test(base) ? 'CFA' : '');
			if(!currency) return '';
			const matches = cards.filter(function(card){
				if(card.dataset.currency !== currency) return false;
				const value = card.dataset.denomination.toLowerCase();
				const pattern = value.includes('.') ? value.replace('.', '[.p-]?') : value;
				return new RegExp('(^|[^0-9])' + pattern + '([^0-9]|$)').test(base);
			});
			return matches.length === 1 ? matches[0].querySelector('.currency-image-upload').id : '';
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
					badge.textContent = card.dataset.denomination;
					badge.addEventListener('click', function(){
						const rowData = bulkRows.find(row => row.panel === panel);
						if(!rowData) return;
						rowData.targetId = input.id;
						rowData.targetSummary.textContent = card.dataset.label + ' · ' + card.dataset.kind;
						rowData.targetButton.textContent = 'Change match';
						rowData.targetButton.setAttribute('aria-expanded', 'false');
						panel.hidden = true;
						panel.querySelectorAll('.currency-image-denomination-badge').forEach(function(option){
							option.setAttribute('aria-pressed', option === badge ? 'true' : 'false');
						});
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
					clearSelection(card);
					setStatus(card, 'Invalid image: use JPG, PNG, WebP or GIF up to 1 MB.', 'error');
					return;
				}
				pending.set(card, 'upload');
				renderSelectedPreview(card, file);
				setStatus(card, 'Ready to save · ' + file.name, 'pending');
				card.querySelector('.currency-image-clear').hidden = false;
				updatePendingSummary();
			});
			card.querySelector('.currency-image-clear').addEventListener('click', function(){ clearSelection(card); });
			const removeInput = card.querySelector('.currency-image-remove input');
			if(removeInput){
				removeInput.addEventListener('change', function(){
					if(removeInput.checked){
						pending.set(card, 'remove');
						setStatus(card, 'Removal queued · save settings to apply', 'pending');
					}else if(input.files && input.files[0]){
						pending.set(card, 'upload');
						setStatus(card, 'Ready to save · ' + input.files[0].name, 'pending');
					}else{
						pending.delete(card);
						setStatus(card, 'No changes', '');
					}
					updatePendingSummary();
				});
			}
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
				const selectedId = autoMatch(file);
				if(selectedId){
					const selectedCard = document.getElementById(selectedId).closest('.currency-image-option');
					targetSummary.textContent = selectedCard.dataset.label + ' · ' + selectedCard.dataset.kind;
					targetButton.textContent = 'Change match';
				}else{
					targetButton.textContent = 'Choose denomination';
					targetSummary.textContent = 'No denomination selected';
				}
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
				target.append(targetButton, targetSummary, panel);
				const state = document.createElement('span');
				state.className = 'currency-image-bulk-file-state';
				state.textContent = validateFile(file) ? '' : 'Invalid type or over 1 MB';
				if(!validateFile(file)) state.dataset.state = 'error';
				bulkRows.push({file:file, targetId:selectedId, targetButton:targetButton, targetSummary:targetSummary, panel:panel, state:state});
				row.append(preview, name, target, state);
				bulkItems.append(row);
			});
			bulkReview.hidden = bulkRows.length === 0;
			bulkMessage.textContent = bulkRows.length + ' file' + (bulkRows.length === 1 ? '' : 's') + ' to review.';
		});
		root.querySelector('#currencyImageBulkApply').addEventListener('click', function(){
			const assigned = new Set();
			let applied = 0;
			bulkRows.forEach(function(row){
				row.state.textContent = '';
				delete row.state.dataset.state;
				if(!row.targetId) return;
				if(!validateFile(row.file)){
					row.state.textContent = 'Invalid type or over 1 MB';
					row.state.dataset.state = 'error';
					return;
				}
				if(assigned.has(row.targetId)){
					row.state.textContent = 'Duplicate denomination';
					row.state.dataset.state = 'error';
					return;
				}
				assigned.add(row.targetId);
				const card = document.getElementById(row.targetId).closest('.currency-image-option');
				if(setCardFile(card, row.file)){
					row.state.textContent = 'Matched';
					row.state.dataset.state = 'success';
					applied++;
				}
			});
			bulkMessage.textContent = applied + ' match' + (applied === 1 ? '' : 'es') + ' applied. Review previews, then save settings.';
		});
		root.querySelector('#currencyImageBulkClear').addEventListener('click', clearBulkReview);

		const modal = root.querySelector('#currencyImagePreviewModal');
		modal.addEventListener('show.bs.modal', function(event){
			const trigger = event.relatedTarget;
			if (!trigger || !trigger.matches('.currency-image-preview-button')) return;
			const image = modal.querySelector('.currency-image-modal-preview');
			const title = modal.querySelector('.modal-title');
			image.src = trigger.getAttribute('data-image-src') || '';
			image.alt = trigger.getAttribute('data-image-title') || 'Currency denomination';
			title.textContent = image.alt;
		});
		modal.addEventListener('hidden.bs.modal', function(){
			const image = modal.querySelector('.currency-image-modal-preview');
			image.removeAttribute('src');
			image.alt = '';
		});
		window.CurrencyImagesSettings = {
			beginSave: function(){
				pending.forEach(function(action, card){
					setStatus(card, action === 'remove' ? 'Removing…' : 'Uploading…', 'uploading');
				});
			},
			updateProgress: function(percent){
				pending.forEach(function(action, card){
					setStatus(card, (action === 'remove' ? 'Saving removal… ' : 'Uploading… ') + percent + '%', 'uploading');
				});
			},
			finishSave: function(result){
				if(result && result.success){
					pending.forEach(function(action, card){
						card.dataset.set = action === 'remove' ? 'false' : 'true';
						card.dataset.custom = action === 'remove' ? 'false' : 'true';
						card.querySelector('.currency-image-saved-label').textContent = action === 'remove' ? 'No image set' : 'Custom image';
						setStatus(card, action === 'remove' ? 'Image removed' : 'Saved successfully', 'success');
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
					const message = errors[action === 'remove' && removeInput ? removeInput.name : input.name];
					setStatus(card, message ? String(message) : 'Not saved · review errors and try again', 'error');
				});
			}
		};
		updateDashboard();
		updateFilters();
	})();
</script>
