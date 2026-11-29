<?php

if(!function_exists('sims_other_service_types')){
	function sims_other_service_types(): array
	{
		return [
			'Limit Expansion or Enhancement',
			'MTN MoMo Registration',
			'MTN PIN change',
			'MTN PIN reset (Subscriber & Agent)',
			'MTN SIM swap',
			'MTN dormant activation (Subscriber & Agent)',
			'Telecel MoMo Registration',
			'MTN statement',
		];
	}
}

if(!function_exists('sims_other_service_requires_account_amount')){
	function sims_other_service_requires_account_amount(string $serviceType): bool
	{
		return in_array($serviceType, [
			'MTN PIN reset (Subscriber & Agent)',
			'MTN dormant activation (Subscriber & Agent)',
		], true);
	}
}

if(!function_exists('sims_other_service_calculated_fee')){
	function sims_other_service_calculated_fee(string $serviceType, ?float $accountAmount, ?float $targetLimit): ?float
	{
		if(sims_other_service_requires_account_amount($serviceType)){
			if($accountAmount === null || $accountAmount < 0){
				return null;
			}
			return round($accountAmount <= 500 ? 50 : $accountAmount * 0.1, 2);
		}

		if($serviceType === 'Limit Expansion or Enhancement'){
			if($targetLimit === null || $targetLimit <= 0 || $targetLimit > 25000){
				return null;
			}
			if($targetLimit <= 10000) return 50.0;
			if($targetLimit <= 15000) return 70.0;
			return 100.0;
		}

		return null;
	}
}

if(!function_exists('sims_other_service_proof_available')){
	function sims_other_service_proof_available(string $path): bool
	{
		if(!str_starts_with($path, 'uploads/') || in_array('..', explode('/', $path), true)){
			return false;
		}
		$uploadsRoot = realpath(ROOTPATH . 'uploads');
		$absolutePath = realpath(ROOTPATH . $path);
		return $uploadsRoot !== false
			&& $absolutePath !== false
			&& str_starts_with($absolutePath, $uploadsRoot . DIRECTORY_SEPARATOR)
			&& is_file($absolutePath);
	}
}

if(!function_exists('sims_ensure_other_services_schema')){
	function sims_ensure_other_services_schema(): bool
	{
		static $ready = null;
		if($ready !== null) return $ready;

		try{
			$db = new \Core\Database;
			$db->query("
				CREATE TABLE IF NOT EXISTS sims_other_services (
					id INT UNSIGNED NOT NULL AUTO_INCREMENT,
					customer_number VARCHAR(32) NOT NULL,
					service_type VARCHAR(80) NOT NULL,
					network VARCHAR(20) DEFAULT NULL,
					sim_type VARCHAR(20) DEFAULT NULL,
					account_amount DECIMAL(12,2) DEFAULT NULL,
					current_limit DECIMAL(12,2) DEFAULT NULL,
					target_limit DECIMAL(12,2) DEFAULT NULL,
					service_fee DECIMAL(12,2) NOT NULL DEFAULT 0.00,
					status VARCHAR(20) NOT NULL DEFAULT 'pending',
					proof_image VARCHAR(1024) DEFAULT NULL,
					created_by INT UNSIGNED DEFAULT NULL,
					updated_by INT UNSIGNED DEFAULT NULL,
					completed_at DATETIME DEFAULT NULL,
					date_created DATETIME NOT NULL,
					date_updated DATETIME DEFAULT NULL,
					PRIMARY KEY (id),
					KEY customer_number (customer_number),
					KEY service_type (service_type),
					KEY status (status),
					KEY created_by (created_by)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
			");
			if($db->has_error){
				throw new \RuntimeException($db->error ?: 'Unable to create the SIM other-services table.');
			}
			$ready = true;
		}catch(\Throwable $e){
			error_log('[sims] Other-services schema setup failed: ' . $e->getMessage());
			$ready = false;
		}

		return $ready;
	}
}
