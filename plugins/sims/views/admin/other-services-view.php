<?php
$serviceErrors = is_array($errors ?? null) ? $errors : [];
$serviceBaseUrl = ROOT . '/' . $admin_route . '/' . $plugin_route . '/other-services';
$serviceStatus = (string)($serviceRow->status ?? 'pending');
$proofAvailable = !empty($serviceRow->proof_image) && sims_other_service_proof_available((string)$serviceRow->proof_image);
$proofUrl = $proofAvailable ? get_image($serviceRow->proof_image) : '';
$updatedByName = trim((string)($serviceRow->updater_first_name ?? '') . ' ' . (string)($serviceRow->updater_last_name ?? ''));
?>
<div class="container py-4">
	<div class="mx-auto" style="max-width:900px;">
		<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
			<div>
				<h1 class="h3 mb-1">Other Service Request #<?= (int)$serviceRow->id?></h1>
				<p class="text-muted mb-0">Review customer details and record the service outcome.</p>
			</div>
			<a class="btn btn-outline-secondary" href="<?=htmlspecialchars($serviceBaseUrl, ENT_QUOTES, 'UTF-8')?>">Back to requests</a>
		</div>

		<?php if($serviceErrors):?>
			<div class="alert alert-danger" role="alert">
				<strong>Could not update this request:</strong>
				<ul class="mb-0 mt-2"><?php foreach($serviceErrors as $error):?><li><?=htmlspecialchars((string)$error, ENT_QUOTES, 'UTF-8')?></li><?php endforeach?></ul>
			</div>
		<?php endif?>

		<div class="card border-0 shadow-sm mb-4">
			<div class="card-header bg-body d-flex justify-content-between align-items-center gap-2">
				<h2 class="h5 mb-0">Request details</h2>
				<?php
					$statusClass = match($serviceStatus){
						'complete' => 'text-bg-success',
						'not_complete' => 'text-bg-danger',
						default => 'text-bg-warning',
					};
				?>
				<span class="badge <?=$statusClass?>"><?=htmlspecialchars(ucwords(str_replace('_', ' ', $serviceStatus)), ENT_QUOTES, 'UTF-8')?></span>
			</div>
			<div class="table-responsive">
				<table class="table table-striped align-middle mb-0">
					<tbody>
						<tr><th scope="row" class="w-25">Customer number</th><td class="font-monospace"><?=htmlspecialchars((string)$serviceRow->customer_number, ENT_QUOTES, 'UTF-8')?></td></tr>
						<tr><th scope="row">Service type</th><td><?=htmlspecialchars((string)$serviceRow->service_type, ENT_QUOTES, 'UTF-8')?></td></tr>
						<?php if(!empty($serviceRow->network)):?><tr><th scope="row">Network</th><td><?=htmlspecialchars((string)$serviceRow->network, ENT_QUOTES, 'UTF-8')?></td></tr><?php endif?>
						<?php if(!empty($serviceRow->sim_type)):?><tr><th scope="row">SIM type</th><td><?=htmlspecialchars((string)$serviceRow->sim_type, ENT_QUOTES, 'UTF-8')?></td></tr><?php endif?>
						<?php if($serviceRow->account_amount !== null):?><tr><th scope="row">Amount in account</th><td>GHS <?=number_format((float)$serviceRow->account_amount, 2)?></td></tr><?php endif?>
						<?php if($serviceRow->current_limit !== null):?><tr><th scope="row">Current limit</th><td>GHS <?=number_format((float)$serviceRow->current_limit, 2)?></td></tr><?php endif?>
						<?php if($serviceRow->target_limit !== null):?><tr><th scope="row">Requested new limit</th><td>GHS <?=number_format((float)$serviceRow->target_limit, 2)?></td></tr><?php endif?>
						<tr><th scope="row">Service fee</th><td class="fw-bold">GHS <?=number_format((float)$serviceRow->service_fee, 2)?></td></tr>
						<tr><th scope="row">Created by</th><td><?=htmlspecialchars(trim((string)($serviceRow->creator_first_name ?? '') . ' ' . (string)($serviceRow->creator_last_name ?? '')) ?: 'Unknown', ENT_QUOTES, 'UTF-8')?> · <?=htmlspecialchars((string)$serviceRow->date_created, ENT_QUOTES, 'UTF-8')?></td></tr>
						<?php if(!empty($serviceRow->date_updated)):?><tr><th scope="row">Last updated</th><td><?=htmlspecialchars($updatedByName ?: 'Unknown', ENT_QUOTES, 'UTF-8')?> · <?=htmlspecialchars((string)$serviceRow->date_updated, ENT_QUOTES, 'UTF-8')?></td></tr><?php endif?>
						<?php if($proofUrl !== ''):?>
							<tr>
								<th scope="row">Customer proof</th>
								<td><a href="<?=htmlspecialchars((string)$proofUrl, ENT_QUOTES, 'UTF-8')?>" target="_blank" rel="noopener"><img src="<?=htmlspecialchars((string)$proofUrl, ENT_QUOTES, 'UTF-8')?>" alt="Customer proof for service request" class="img-thumbnail" style="max-width:280px;max-height:240px;object-fit:contain;"></a></td>
							</tr>
						<?php endif?>
					</tbody>
				</table>
			</div>
		</div>

		<?php if(user_can('edit_sim')):?>
		<form method="post" action="<?=htmlspecialchars($serviceBaseUrl . '/view/' . (int)$serviceRow->id, ENT_QUOTES, 'UTF-8')?>" enctype="multipart/form-data" class="card border-0 shadow-sm" id="otherServiceCompletionForm">
			<div class="card-header bg-body">
				<h2 class="h5 mb-0">Record outcome</h2>
			</div>
			<div class="card-body p-4">
				<?=csrf()?>
				<div class="row g-3">
					<div class="col-md-6">
						<label class="form-label fw-semibold" for="otherServiceStatus">Status</label>
						<select class="form-select" id="otherServiceStatus" name="status" required>
							<option value="">Choose outcome</option>
							<option value="complete">Complete</option>
							<option value="not_complete">Not Complete</option>
						</select>
						<?php if(!empty($serviceErrors['status'])):?><div class="text-danger small mt-1"><?=htmlspecialchars($serviceErrors['status'], ENT_QUOTES, 'UTF-8')?></div><?php endif?>
					</div>
					<div class="col-md-6">
						<label class="form-label fw-semibold" for="otherServiceProof">Proof picture from customer</label>
						<input class="form-control" type="file" id="otherServiceProof" name="proof_image" accept="image/*" aria-describedby="otherServiceProofHelp">
						<div class="form-text" id="otherServiceProofHelp"><?= $proofUrl !== '' ? 'A proof image is already on file. Upload another image to replace it.' : 'Required when marking the request Complete. Maximum file size: 1 MB.' ?></div>
						<?php if(!empty($serviceErrors['proof_image'])):?><div class="text-danger small mt-1"><?=htmlspecialchars($serviceErrors['proof_image'], ENT_QUOTES, 'UTF-8')?></div><?php endif?>
					</div>
				</div>
			</div>
			<div class="card-footer bg-body d-flex justify-content-end px-4 py-3">
				<button class="btn btn-primary" type="submit"><i class="fa-solid fa-check me-1" aria-hidden="true"></i> Save outcome</button>
			</div>
		</form>
		<?php endif?>
	</div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function(){
	const status = document.getElementById('otherServiceStatus');
	const proof = document.getElementById('otherServiceProof');
	if(!status || !proof) return;
	function updateProofRequirement(){
		proof.required = status.value === 'complete' && <?= $proofAvailable ? 'false' : 'true' ?>;
	}
	status.addEventListener('change', updateProofRequirement);
	updateProofRequirement();
});
</script>
