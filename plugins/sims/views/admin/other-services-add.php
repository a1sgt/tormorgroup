<?php
$serviceErrors = is_array($errors ?? null) ? $errors : [];
$serviceBaseUrl = ROOT . '/' . $admin_route . '/' . $plugin_route . '/other-services';
$oldServiceType = (string)old_value('service_type', '');
?>
<div class="container py-4">
	<div class="mx-auto" style="max-width:900px;">
		<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
			<div>
				<h1 class="h3 mb-1">New Other Service</h1>
				<p class="text-muted mb-0">Create a SIM or related service request. New requests are saved as Pending.</p>
			</div>
			<a class="btn btn-outline-secondary" href="<?=htmlspecialchars($serviceBaseUrl, ENT_QUOTES, 'UTF-8')?>">Back to requests</a>
		</div>

		<?php if($serviceErrors):?>
			<div class="alert alert-danger" role="alert">
				<strong>Please check the form:</strong>
				<ul class="mb-0 mt-2"><?php foreach($serviceErrors as $error):?><li><?=htmlspecialchars((string)$error, ENT_QUOTES, 'UTF-8')?></li><?php endforeach?></ul>
			</div>
		<?php endif?>

		<form method="post" action="<?=htmlspecialchars($serviceBaseUrl . '/add', ENT_QUOTES, 'UTF-8')?>" class="card border-0 shadow-sm">
			<div class="card-header bg-body px-4 py-3">
				<h2 class="h5 mb-0">Customer and service details</h2>
			</div>
			<div class="card-body p-4">
				<?=csrf()?>
				<div class="row g-3">
					<div class="col-md-6">
						<label class="form-label fw-semibold" for="otherServiceCustomerNumber">Customer number</label>
						<input class="form-control" type="tel" inputmode="tel" autocomplete="tel" id="otherServiceCustomerNumber" name="customer_number" value="<?=htmlspecialchars((string)old_value('customer_number', ''), ENT_QUOTES, 'UTF-8')?>" placeholder="e.g. 0241234567" required>
						<?php if(!empty($serviceErrors['customer_number'])):?><div class="text-danger small mt-1"><?=htmlspecialchars($serviceErrors['customer_number'], ENT_QUOTES, 'UTF-8')?></div><?php endif?>
					</div>
					<div class="col-md-6">
						<label class="form-label fw-semibold" for="otherServiceType">Service type</label>
						<select class="form-select" id="otherServiceType" name="service_type" required>
							<option value="">Choose a service</option>
							<?php foreach(sims_other_service_types() as $serviceType):?>
								<option value="<?=htmlspecialchars($serviceType, ENT_QUOTES, 'UTF-8')?>" <?=$oldServiceType === $serviceType ? 'selected' : ''?>><?=htmlspecialchars($serviceType, ENT_QUOTES, 'UTF-8')?></option>
							<?php endforeach?>
						</select>
						<?php if(!empty($serviceErrors['service_type'])):?><div class="text-danger small mt-1"><?=htmlspecialchars($serviceErrors['service_type'], ENT_QUOTES, 'UTF-8')?></div><?php endif?>
					</div>

					<div class="col-md-6" id="otherServiceSimTypeGroup" hidden>
						<label class="form-label fw-semibold" for="otherServiceSimType">SIM type</label>
						<select class="form-select" id="otherServiceSimType" name="sim_type">
							<option value="">Choose SIM type</option>
							<?php foreach(['Subscriber', 'Agent', 'Merchant'] as $simType):?>
								<option value="<?=$simType?>" <?=old_value('sim_type', '') === $simType ? 'selected' : ''?>><?=$simType?></option>
							<?php endforeach?>
						</select>
						<?php if(!empty($serviceErrors['sim_type'])):?><div class="text-danger small mt-1"><?=htmlspecialchars($serviceErrors['sim_type'], ENT_QUOTES, 'UTF-8')?></div><?php endif?>
					</div>

					<div class="col-md-6" id="otherServiceAccountAmountGroup" hidden>
						<label class="form-label fw-semibold" for="otherServiceAccountAmount">Amount in account (GHS)</label>
						<input class="form-control" type="number" min="0" step="0.01" id="otherServiceAccountAmount" name="account_amount" value="<?=htmlspecialchars((string)old_value('account_amount', ''), ENT_QUOTES, 'UTF-8')?>" placeholder="0.00">
						<div class="form-text">GHS 500 or less: GHS 50 fee. Above GHS 500: 10% of account balance.</div>
						<?php if(!empty($serviceErrors['account_amount'])):?><div class="text-danger small mt-1"><?=htmlspecialchars($serviceErrors['account_amount'], ENT_QUOTES, 'UTF-8')?></div><?php endif?>
					</div>

					<div class="col-md-6" id="otherServiceCurrentLimitGroup" hidden>
						<label class="form-label fw-semibold" for="otherServiceCurrentLimit">Current limit (GHS)</label>
						<input class="form-control" type="number" min="0" step="0.01" id="otherServiceCurrentLimit" name="current_limit" value="<?=htmlspecialchars((string)old_value('current_limit', ''), ENT_QUOTES, 'UTF-8')?>" placeholder="e.g. 5000">
						<?php if(!empty($serviceErrors['current_limit'])):?><div class="text-danger small mt-1"><?=htmlspecialchars($serviceErrors['current_limit'], ENT_QUOTES, 'UTF-8')?></div><?php endif?>
					</div>
					<div class="col-md-6" id="otherServiceTargetLimitGroup" hidden>
						<label class="form-label fw-semibold" for="otherServiceTargetLimit">Requested new limit (GHS)</label>
						<input class="form-control" type="number" min="0.01" max="25000" step="0.01" id="otherServiceTargetLimit" name="target_limit" value="<?=htmlspecialchars((string)old_value('target_limit', ''), ENT_QUOTES, 'UTF-8')?>" placeholder="Up to 25000">
						<div class="form-text">Up to GHS 10,000: GHS 50 · above GHS 10,000 to 15,000: GHS 70 · above GHS 15,000 to 25,000: GHS 100.</div>
						<?php if(!empty($serviceErrors['target_limit'])):?><div class="text-danger small mt-1"><?=htmlspecialchars($serviceErrors['target_limit'], ENT_QUOTES, 'UTF-8')?></div><?php endif?>
					</div>

					<div class="col-md-6" id="otherServiceNetworkGroup" hidden>
						<label class="form-label fw-semibold" for="otherServiceNetwork">Network</label>
						<select class="form-select" id="otherServiceNetwork" name="network">
							<option value="">Choose network</option>
							<option value="MTN" <?=old_value('network', '') === 'MTN' ? 'selected' : ''?>>MTN</option>
							<option value="Telecel" <?=old_value('network', '') === 'Telecel' ? 'selected' : ''?>>Telecel</option>
						</select>
						<?php if(!empty($serviceErrors['network'])):?><div class="text-danger small mt-1"><?=htmlspecialchars($serviceErrors['network'], ENT_QUOTES, 'UTF-8')?></div><?php endif?>
					</div>

					<div class="col-md-6">
						<label class="form-label fw-semibold" for="otherServiceFee">Service fee (GHS)</label>
						<div class="input-group">
							<span class="input-group-text">GHS</span>
							<input class="form-control" type="number" min="0" step="0.01" id="otherServiceFee" name="service_fee" value="<?=htmlspecialchars((string)old_value('service_fee', ''), ENT_QUOTES, 'UTF-8')?>" placeholder="Enter fee" required>
						</div>
						<div class="form-text" id="otherServiceFeeHelp">Enter the agreed service fee.</div>
						<?php if(!empty($serviceErrors['service_fee'])):?><div class="text-danger small mt-1"><?=htmlspecialchars($serviceErrors['service_fee'], ENT_QUOTES, 'UTF-8')?></div><?php endif?>
					</div>
				</div>
			</div>
			<div class="card-footer bg-body d-flex justify-content-between align-items-center gap-2 px-4 py-3">
				<span class="small text-muted"><i class="fa-regular fa-clock me-1" aria-hidden="true"></i>Status after save: Pending</span>
				<button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i> Save request</button>
			</div>
		</form>
	</div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function(){
	const serviceType = document.getElementById('otherServiceType');
	const fee = document.getElementById('otherServiceFee');
	const feeHelp = document.getElementById('otherServiceFeeHelp');
	const accountAmount = document.getElementById('otherServiceAccountAmount');
	const currentLimit = document.getElementById('otherServiceCurrentLimit');
	const targetLimit = document.getElementById('otherServiceTargetLimit');
	const simType = document.getElementById('otherServiceSimType');
	const network = document.getElementById('otherServiceNetwork');
	const groups = {
		simType: document.getElementById('otherServiceSimTypeGroup'),
		accountAmount: document.getElementById('otherServiceAccountAmountGroup'),
		currentLimit: document.getElementById('otherServiceCurrentLimitGroup'),
		targetLimit: document.getElementById('otherServiceTargetLimitGroup'),
		network: document.getElementById('otherServiceNetworkGroup')
	};
	function syncFields(){
		const selected = serviceType.value;
		const accountService = selected === 'MTN PIN reset (Subscriber & Agent)' || selected === 'MTN dormant activation (Subscriber & Agent)';
		const limitService = selected === 'Limit Expansion or Enhancement';
		const registrationService = selected === 'MTN MoMo Registration' || selected === 'Telecel MoMo Registration';
		groups.simType.hidden = !accountService;
		groups.accountAmount.hidden = !accountService;
		groups.currentLimit.hidden = !limitService;
		groups.targetLimit.hidden = !limitService;
		groups.network.hidden = !registrationService;
		simType.required = accountService;
		accountAmount.required = accountService;
		currentLimit.required = limitService;
		targetLimit.required = limitService;
		network.required = registrationService;

		const automaticFee = accountService || limitService;
		fee.readOnly = automaticFee;
		fee.required = !automaticFee;
		feeHelp.textContent = automaticFee ? 'Calculated automatically from the entered balance or requested limit.' : 'Enter the agreed service fee.';
		if(selected === 'MTN MoMo Registration') network.value = 'MTN';
		else if(selected === 'Telecel MoMo Registration') network.value = 'Telecel';
		else if(!registrationService) network.value = '';
		updateFee();
	}
	function updateFee(){
		const selected = serviceType.value;
		let result = null;
		if(selected === 'MTN PIN reset (Subscriber & Agent)' || selected === 'MTN dormant activation (Subscriber & Agent)'){
			const amount = Number(accountAmount.value);
			if(accountAmount.value !== '' && Number.isFinite(amount) && amount >= 0) result = amount <= 500 ? 50 : Math.round(amount * 10) / 100;
		}else if(selected === 'Limit Expansion or Enhancement'){
			const limit = Number(targetLimit.value);
			if(targetLimit.value !== '' && Number.isFinite(limit) && limit > 0 && limit <= 25000){
				result = limit <= 10000 ? 50 : (limit <= 15000 ? 70 : 100);
			}
		}
		if(result !== null) fee.value = result.toFixed(2);
		else if(fee.readOnly) fee.value = '';
	}
	serviceType.addEventListener('change', syncFields);
	[accountAmount, currentLimit, targetLimit].forEach(input => input.addEventListener('input', updateFee));
	syncFields();
});
</script>
