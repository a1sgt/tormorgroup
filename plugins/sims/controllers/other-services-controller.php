<?php

$vars = get_value();
$adminRoute = (string)($vars['admin_route'] ?? 'admin');
$pluginRoute = (string)($vars['plugin_route'] ?? 'sims');
$action = (string)(URL(3) ?? '');
$requestData = $req->post();
$db = new \Core\Database;

if(!sims_ensure_other_services_schema()){
	message_fail('Other services are temporarily unavailable because their database table could not be prepared.');
	redirect("{$adminRoute}/{$pluginRoute}");
	return;
}

if($action === 'add'){
	if(!user_can('add_sim')){
		message_fail('You do not have permission to create other-service requests.');
		redirect("{$adminRoute}/{$pluginRoute}/other-services");
		return;
	}
	if(!csrf_verify($requestData)){
		$serviceErrors = ['csrf' => 'Form expired. Refresh the page and try again.'];
		set_value('errors', $serviceErrors);
		return;
	}

	$customerNumber = trim((string)($requestData['customer_number'] ?? ''));
	$serviceType = trim((string)($requestData['service_type'] ?? ''));
	$network = trim((string)($requestData['network'] ?? ''));
	$simType = trim((string)($requestData['sim_type'] ?? ''));
	$errors = [];

	if(!preg_match('/^(0\d{9}|\+233\d{9})$/', $customerNumber)){
		$errors['customer_number'] = 'Enter a valid Ghanaian customer number.';
	}
	if(!in_array($serviceType, sims_other_service_types(), true)){
		$errors['service_type'] = 'Select a valid service type.';
	}

	$accountAmount = null;
	$currentLimit = null;
	$targetLimit = null;
	$fee = null;
	if(sims_other_service_requires_account_amount($serviceType)){
		$rawAmount = trim((string)($requestData['account_amount'] ?? ''));
		if($rawAmount === '' || !is_numeric($rawAmount) || !is_finite((float)$rawAmount) || (float)$rawAmount < 0 || (float)$rawAmount > 9999999999.99){
			$errors['account_amount'] = 'Enter a valid non-negative amount in the account.';
		}else{
			$accountAmount = round((float)$rawAmount, 2);
		}
		if(!in_array($simType, ['Subscriber', 'Agent', 'Merchant'], true)){
			$errors['sim_type'] = 'Select Subscriber, Agent, or Merchant.';
		}
	}else{
		$simType = '';
	}

	if($serviceType === 'Limit Expansion or Enhancement'){
		$rawCurrentLimit = trim((string)($requestData['current_limit'] ?? ''));
		$rawTargetLimit = trim((string)($requestData['target_limit'] ?? ''));
		if($rawCurrentLimit === '' || !is_numeric($rawCurrentLimit) || !is_finite((float)$rawCurrentLimit) || (float)$rawCurrentLimit < 0 || (float)$rawCurrentLimit > 9999999999.99){
			$errors['current_limit'] = 'Enter the current limit.';
		}else{
			$currentLimit = round((float)$rawCurrentLimit, 2);
		}
		if($rawTargetLimit === '' || !is_numeric($rawTargetLimit) || !is_finite((float)$rawTargetLimit) || (float)$rawTargetLimit <= 0 || (float)$rawTargetLimit > 25000){
			$errors['target_limit'] = 'Enter a requested limit greater than zero and no more than GHS 25,000.';
		}else{
			$targetLimit = round((float)$rawTargetLimit, 2);
			if($currentLimit !== null && $targetLimit <= $currentLimit){
				$errors['target_limit'] = 'The requested limit must be greater than the current limit.';
			}
		}
	}

	if(in_array($serviceType, ['MTN MoMo Registration', 'Telecel MoMo Registration'], true)){
		$expectedNetwork = $serviceType === 'MTN MoMo Registration' ? 'MTN' : 'Telecel';
		if($network !== $expectedNetwork){
			$errors['network'] = 'Select the network that matches the selected registration service.';
		}
	}else{
		$network = '';
	}

	$fee = sims_other_service_calculated_fee($serviceType, $accountAmount, $targetLimit);
	if($fee === null){
		$rawFee = trim((string)($requestData['service_fee'] ?? ''));
		if($rawFee === '' || !is_numeric($rawFee) || !is_finite((float)$rawFee) || (float)$rawFee < 0 || (float)$rawFee > 9999999999.99){
			$errors['service_fee'] = 'Enter a valid service fee.';
		}else{
			$fee = round((float)$rawFee, 2);
		}
	}

	if(!empty($errors)){
		set_value('errors', $errors);
		return;
	}

	$session = get_session();
	$db->query(
		"INSERT INTO sims_other_services
		 (customer_number, service_type, network, sim_type, account_amount, current_limit, target_limit, service_fee, status, created_by, date_created)
		 VALUES
		 (:customer_number, :service_type, :network, :sim_type, :account_amount, :current_limit, :target_limit, :service_fee, 'pending', :created_by, :date_created)",
		[
			'customer_number' => $customerNumber,
			'service_type' => $serviceType,
			'network' => $network !== '' ? $network : null,
			'sim_type' => $simType !== '' ? $simType : null,
			'account_amount' => $accountAmount,
			'current_limit' => $currentLimit,
			'target_limit' => $targetLimit,
			'service_fee' => $fee,
			'created_by' => (int)($session->id ?? 0),
			'date_created' => date('Y-m-d H:i:s'),
		]
	);
	if($db->has_error || empty($db->insert_id)){
		error_log('[sims] Other-service request insert failed: ' . ($db->error ?: 'insert id was not returned'));
		set_value('errors', ['database' => 'Could not save this request. Please try again.']);
		return;
	}

	message_success('Other service request saved as Pending.');
	redirect("{$adminRoute}/{$pluginRoute}/other-services/view/" . (int)$db->insert_id);
	return;
}

if($action === 'view'){
	$serviceId = filter_var(URL(4) ?? '', FILTER_VALIDATE_INT);
	if(!$serviceId || !user_can('edit_sim')){
		message_fail('You do not have permission to update this service request.');
		redirect("{$adminRoute}/{$pluginRoute}/other-services");
		return;
	}
	if(!csrf_verify($requestData)){
		set_value('errors', ['csrf' => 'Form expired. Refresh the page and try again.']);
		return;
	}

	$rows = $db->query('SELECT * FROM sims_other_services WHERE id = :id LIMIT 1', ['id' => (int)$serviceId]) ?: [];
	if($db->has_error){
		error_log('[sims] Other-service update lookup failed: ' . ($db->error ?: 'database query failed'));
		set_value('errors', ['database' => 'Unable to load this request. Please try again.']);
		return;
	}
	$serviceRow = $rows[0] ?? null;
	if(!$serviceRow){
		message_fail('Other service request not found.');
		redirect("{$adminRoute}/{$pluginRoute}/other-services");
		return;
	}

	$status = (string)($requestData['status'] ?? '');
	$errors = [];
	if(!in_array($status, ['complete', 'not_complete'], true)){
		$errors['status'] = 'Choose Complete or Not Complete.';
	}

	$proofImage = (string)($serviceRow->proof_image ?? '');
	$uploadedProof = '';
	$file = $req->files('proof_image');
	if(is_array($file) && !empty($file['name'])){
		$tmpPath = (string)($file['tmp_name'] ?? '');
		$fileType = '';
		if($tmpPath !== '' && is_uploaded_file($tmpPath) && class_exists('finfo')){
			$finfo = new \finfo(FILEINFO_MIME_TYPE);
			$fileType = (string)$finfo->file($tmpPath);
		}
		$allowedImageTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/heic', 'image/heif'];
		if(!in_array($fileType, $allowedImageTypes, true)){
			$errors['proof_image'] = 'Choose a valid image from the customer.';
		}else{
			$uploaded = $req->upload_files('proof_image');
			if(!empty($req->upload_errors) || !is_string($uploaded) || $uploaded === ''){
				$errors['proof_image'] = implode(' ', array_values((array)$req->upload_errors)) ?: 'The proof image could not be uploaded.';
			}else{
				$uploadedProof = $uploaded;
				$proofImage = $uploaded;
			}
		}
	}
	if($status === 'complete' && !sims_other_service_proof_available($proofImage)){
		$errors['proof_image'] = 'Upload proof of completion before marking this request Complete.';
	}

	if(!empty($errors)){
		if($uploadedProof !== ''){
			$absolutePath = realpath(ROOTPATH . $uploadedProof);
			$uploadsRoot = realpath(ROOTPATH . 'uploads');
			if($absolutePath && $uploadsRoot && str_starts_with($absolutePath, $uploadsRoot . DIRECTORY_SEPARATOR)){
				@unlink($absolutePath);
			}
		}
		set_value('errors', $errors);
		return;
	}

	$session = get_session();
	$updatedAt = date('Y-m-d H:i:s');
	$db->query(
		"UPDATE sims_other_services
		 SET status = :status, proof_image = :proof_image, updated_by = :updated_by,
		     completed_at = :completed_at, date_updated = :date_updated
		 WHERE id = :id",
		[
			'status' => $status,
			'proof_image' => $proofImage !== '' ? $proofImage : null,
			'updated_by' => (int)($session->id ?? 0),
			'completed_at' => $updatedAt,
			'date_updated' => $updatedAt,
			'id' => (int)$serviceId,
		]
	);
	if($db->has_error){
		if($uploadedProof !== ''){
			$absolutePath = realpath(ROOTPATH . $uploadedProof);
			$uploadsRoot = realpath(ROOTPATH . 'uploads');
			if($absolutePath && $uploadsRoot && str_starts_with($absolutePath, $uploadsRoot . DIRECTORY_SEPARATOR)){
				@unlink($absolutePath);
			}
		}
		error_log('[sims] Other-service request update failed: ' . ($db->error ?: 'database update failed'));
		set_value('errors', ['database' => 'Could not update this request. Please try again.']);
		return;
	}

	if($uploadedProof !== '' && !empty($serviceRow->proof_image)){
		$oldPath = (string)$serviceRow->proof_image;
		$absolutePath = realpath(ROOTPATH . $oldPath);
		$uploadsRoot = realpath(ROOTPATH . 'uploads');
		if($absolutePath && $uploadsRoot && str_starts_with($absolutePath, $uploadsRoot . DIRECTORY_SEPARATOR) && is_file($absolutePath)){
			@unlink($absolutePath);
		}
	}

	message_success($status === 'complete' ? 'Request marked Complete.' : 'Request marked Not Complete.');
	redirect("{$adminRoute}/{$pluginRoute}/other-services/view/" . (int)$serviceId);
	return;
}

message_fail('Invalid other-services action.');
redirect("{$adminRoute}/{$pluginRoute}/other-services");
