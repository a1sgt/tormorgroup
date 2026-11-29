<?php
$serviceBaseUrl = ROOT . '/' . rawurlencode((string)$admin_route) . '/' . rawurlencode((string)$plugin_route) . '/other-services';
?>
<div class="container-fluid py-3">
	<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
		<div>
			<h1 class="h3 mb-1">SIM &amp; Related Services</h1>
			<p class="text-muted mb-0">Track customer requests, service fees, proof, and completion status.</p>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<a class="btn btn-outline-secondary" href="<?=htmlspecialchars(ROOT . '/' . $admin_route . '/' . $plugin_route, ENT_QUOTES, 'UTF-8')?>">Back to SIMs</a>
			<?php if(user_can('add_sim')):?>
			<a class="btn btn-primary" href="<?=htmlspecialchars($serviceBaseUrl . '/add', ENT_QUOTES, 'UTF-8')?>"><i class="fa-solid fa-plus me-1" aria-hidden="true"></i> New Other Service</a>
			<?php endif?>
		</div>
	</div>

	<?php if(!empty($serviceSchemaError)):?>
		<div class="alert alert-danger" role="alert">Other-service requests are unavailable because their database table could not be prepared. Check the application error log or run the SIMs migrations.</div>
	<?php elseif(!user_can('view_sim') && !user_can('add_sim') && !user_can('edit_sim')):?>
		<div class="alert alert-danger text-center" role="alert">You do not have permission to view SIM service requests.</div>
	<?php elseif(!empty($serviceLoadError)):?>
		<div class="alert alert-danger" role="alert">Unable to load service requests right now. Please try again or contact an administrator.</div>
	<?php else:?>
		<div class="card border-0 shadow-sm">
			<div class="card-header bg-body d-flex justify-content-between align-items-center gap-2">
				<h2 class="h5 mb-0">Service Requests</h2>
				<span class="badge text-bg-secondary"><?=number_format(count($otherServices ?? []))?> requests</span>
			</div>
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0">
					<thead>
						<tr>
							<th>Created</th>
							<th>Customer number</th>
							<th>Service</th>
							<th>Type / network</th>
							<th class="text-end">Service fee</th>
							<th>Status</th>
							<th>Created by</th>
							<th class="text-end">Action</th>
						</tr>
					</thead>
					<tbody>
						<?php if(!empty($otherServices)):?>
							<?php foreach($otherServices as $service):?>
								<?php
									$status = (string)($service->status ?? 'pending');
									$statusClass = match($status){
										'complete' => 'text-bg-success',
										'not_complete' => 'text-bg-danger',
										default => 'text-bg-warning',
									};
									$typeOrNetwork = trim(implode(' · ', array_filter([
										(string)($service->sim_type ?? ''),
										(string)($service->network ?? ''),
									])));
								?>
								<tr>
									<td class="text-nowrap"><?=htmlspecialchars((string)($service->date_created ?? ''), ENT_QUOTES, 'UTF-8')?></td>
									<td class="font-monospace"><?=htmlspecialchars((string)$service->customer_number, ENT_QUOTES, 'UTF-8')?></td>
									<td class="fw-semibold"><?=htmlspecialchars((string)$service->service_type, ENT_QUOTES, 'UTF-8')?></td>
									<td><?=htmlspecialchars($typeOrNetwork !== '' ? $typeOrNetwork : '—', ENT_QUOTES, 'UTF-8')?></td>
									<td class="text-end text-nowrap">GHS <?=number_format((float)$service->service_fee, 2)?></td>
									<td><span class="badge <?=$statusClass?>"><?=htmlspecialchars(ucwords(str_replace('_', ' ', $status)), ENT_QUOTES, 'UTF-8')?></span></td>
									<td><?=htmlspecialchars(trim((string)($service->creator_first_name ?? '') . ' ' . (string)($service->creator_last_name ?? '')) ?: 'Unknown', ENT_QUOTES, 'UTF-8')?></td>
									<td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?=htmlspecialchars($serviceBaseUrl . '/view/' . (int)$service->id, ENT_QUOTES, 'UTF-8')?>">View</a></td>
								</tr>
							<?php endforeach?>
						<?php else:?>
							<tr><td colspan="8" class="text-center text-muted py-5">No other-service requests have been created yet.</td></tr>
						<?php endif?>
					</tbody>
				</table>
			</div>
		</div>
	<?php endif?>
</div>
