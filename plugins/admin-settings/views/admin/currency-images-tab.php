<?php
$currencyImageMaps = function_exists('admin_settings_currency_image_maps')
	? admin_settings_currency_image_maps($row ?? null)
	: ['GHS' => [], 'CFA' => []];
$currencyImageLabels = [
	'GHS' => 'Ghana cedi (GHS)',
	'CFA' => 'CFA franc (XOF)',
];
?>
<div class="currency-image-settings">
	<div class="currency-images-intro mb-3">
		<div>
			<strong>Shared denomination artwork</strong>
			<div class="small text-muted">Uploads are used by all matching currency calculators. Add or replace images by denomination; changes can be saved in batches.</div>
		</div>
		<span class="small text-muted">JPG, PNG or WebP · 1 MB max</span>
	</div>
	<?php foreach(admin_settings_currency_image_denominations() as $currency => $denominations):?>
	<section class="currency-image-group mb-4" data-currency="<?=htmlspecialchars($currency, ENT_QUOTES, 'UTF-8')?>">
		<div class="currency-image-heading">
			<span class="currency-image-code currency-image-code--<?=strtolower($currency)?>"><?=htmlspecialchars($currency, ENT_QUOTES, 'UTF-8')?></span>
			<div>
				<h6 class="mb-0"><?=htmlspecialchars($currencyImageLabels[$currency] ?? $currency, ENT_QUOTES, 'UTF-8')?></h6>
				<small class="text-muted"><?=count($denominations)?> denominations</small>
			</div>
		</div>
		<div class="currency-image-list">
			<?php foreach($denominations as $denomination):
				$token = str_replace('.', 'p', $denomination);
				$fileField = 'currency_' . strtolower($currency) . '_image_' . $token;
				$removeField = 'remove_currency_' . strtolower($currency) . '_image_' . $token;
				$imagePath = (string)($currencyImageMaps[$currency][$denomination] ?? '');
				$isCustomImage = str_starts_with($imagePath, 'uploads/');
				$imageUrl = $imagePath !== ''
					? (string)(parse_url(app_http_path($imagePath), PHP_URL_PATH) ?: '/' . ltrim($imagePath, '/'))
					: '';
			?>
			<div class="currency-image-option">
				<div class="currency-image-preview currency-image-preview--<?=strtolower($currency)?>">
					<?php if($imageUrl !== ''):?>
					<img src="<?=htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8')?>" alt="Current <?=htmlspecialchars($currency . ' ' . $denomination, ENT_QUOTES, 'UTF-8')?> denomination image">
					<?php else:?>
					<span><?=htmlspecialchars($currency, ENT_QUOTES, 'UTF-8')?></span>
					<strong><?=htmlspecialchars($denomination, ENT_QUOTES, 'UTF-8')?></strong>
					<?php endif?>
				</div>
				<div class="currency-image-controls">
					<div class="currency-image-title">
						<strong><?=htmlspecialchars($denomination, ENT_QUOTES, 'UTF-8')?> <?=htmlspecialchars($currency, ENT_QUOTES, 'UTF-8')?></strong>
						<small class="text-muted"><?= $isCustomImage ? 'Custom image' : ($imageUrl !== '' ? 'Default image' : 'No image set') ?></small>
					</div>
					<input class="form-control currency-image-upload" type="file" name="<?=htmlspecialchars($fileField, ENT_QUOTES, 'UTF-8')?>" id="<?=htmlspecialchars($fileField, ENT_QUOTES, 'UTF-8')?>" aria-label="Upload image for <?=htmlspecialchars($currency . ' ' . $denomination, ENT_QUOTES, 'UTF-8')?>" accept="image/jpeg,image/png,image/webp,image/gif">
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
	</section>
	<?php endforeach?>
</div>
