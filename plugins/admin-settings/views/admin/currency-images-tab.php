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
<div class="currency-image-settings">
	<div class="currency-images-intro mb-3">
		<div>
			<strong>Shared denomination artwork</strong>
			<div class="small text-muted">Uploads are used by all matching currency calculators. Click an image to view it larger. Add or replace images by denomination; changes can be saved in batches.</div>
		</div>
		<span class="small text-muted">JPG, PNG, WebP or GIF · 1 MB max</span>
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
				$denominationLabel = $currency === 'GHS' && $denomination === '0.05'
					? '5 peswas (GHS 0.05)'
					: ($currency === 'GHS' && $denomination === '0.01' ? '1 peswa (GHS 0.01)' : $denomination . ' ' . $currency);
			?>
			<div class="currency-image-option">
				<div class="currency-image-preview currency-image-preview--<?=strtolower($currency)?><?=$imageUrl === '' ? ' currency-image-preview--empty' : ''?>">
					<?php if($imageUrl !== ''):?>
					<button class="currency-image-preview-button" type="button" data-bs-toggle="modal" data-bs-target="#currencyImagePreviewModal" data-image-src="<?=htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8')?>" data-image-title="<?=htmlspecialchars($denominationLabel, ENT_QUOTES, 'UTF-8')?>" aria-label="View <?=htmlspecialchars($denominationLabel, ENT_QUOTES, 'UTF-8')?> image larger">
						<img src="<?=htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8')?>" alt="Current <?=htmlspecialchars($denominationLabel, ENT_QUOTES, 'UTF-8')?> denomination image">
						<span class="currency-image-zoom-hint"><i class="fa-solid fa-magnifying-glass-plus" aria-hidden="true"></i> View larger</span>
					</button>
					<?php else:?>
					<div class="currency-image-placeholder currency-image-placeholder--<?=strtolower($imageKind)?>" role="img" aria-label="No <?=strtolower($imageKind)?> image set for <?=htmlspecialchars($denominationLabel, ENT_QUOTES, 'UTF-8')?>">
						<span class="currency-image-placeholder-value"><?=htmlspecialchars($denomination, ENT_QUOTES, 'UTF-8')?></span>
						<span class="currency-image-placeholder-code"><?=htmlspecialchars($currency, ENT_QUOTES, 'UTF-8')?></span>
					</div>
					<span class="currency-image-placeholder-kind"><?=$imageKind?></span>
					<?php endif?>
				</div>
				<div class="currency-image-controls">
					<div class="currency-image-title">
						<strong><?=htmlspecialchars($denominationLabel, ENT_QUOTES, 'UTF-8')?></strong>
						<small class="text-muted"><?= $isCustomImage ? 'Custom image' : ($imageUrl !== '' ? 'Default image' : 'No image set') ?></small>
					</div>
					<input class="form-control currency-image-upload" type="file" name="<?=htmlspecialchars($fileField, ENT_QUOTES, 'UTF-8')?>" id="<?=htmlspecialchars($fileField, ENT_QUOTES, 'UTF-8')?>" aria-label="Upload image for <?=htmlspecialchars($denominationLabel, ENT_QUOTES, 'UTF-8')?>" accept="image/jpeg,image/png,image/webp,image/gif">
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
		const modal = document.getElementById('currencyImagePreviewModal');
		if (!modal) return;
		modal.addEventListener('show.bs.modal', function(event){
			const trigger = event.relatedTarget;
			if (!trigger) return;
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
	})();
</script>
