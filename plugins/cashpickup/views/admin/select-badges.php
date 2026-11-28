<?php
$selectBadgeCssVersion = filemtime(ROOTPATH . 'plugins/backoffice/assets/css/select-badges.css') ?: 1;
$selectBadgeJsVersion = filemtime(ROOTPATH . 'plugins/backoffice/assets/js/select-badges.js') ?: 1;
?>
<link rel="stylesheet" href="<?=ROOT?>/plugins/backoffice/assets/css/select-badges.css?v=<?=$selectBadgeCssVersion?>">
<style>
	.cashpickup-select-badge + .bo-select-pill-group .bo-select-pill{
		min-height:2rem;
		padding:.3rem .6rem;
		font-size:.74rem;
	}
	.cashpickup-select-badge + .bo-select-pill-group .bo-select-pill[aria-checked="true"]{
		background:rgba(13,110,253,.12);
		border-color:var(--bs-primary,#0d6efd);
		color:var(--bs-primary,#0d6efd);
		font-weight:700;
	}
	.cashpickup-select-many + .bo-select-pill-group{
		max-height:10rem;
		overflow:auto;
		align-content:flex-start;
		padding:.35rem;
		border:1px solid var(--bs-border-color,#dee2e6);
		border-radius:.75rem;
		background:var(--bs-body-bg,#fff);
	}
</style>
<script>
	(function(){
		function markSelect(select){
			if(!(select instanceof HTMLSelectElement) || select.multiple) return;
			select.classList.add('bo-select-badge', 'cashpickup-select-badge');
			select.classList.toggle('cashpickup-select-many', select.options.length > 12);
			Array.from(select.options).forEach(function(option){
				if(option.value === '' && /^\s*-*\s*select\b/i.test(option.textContent.trim())){
					option.textContent = '---Select---';
				}
			});
		}

		function markWithin(root){
			if(root instanceof HTMLSelectElement) markSelect(root);
			if(root.querySelectorAll) root.querySelectorAll('select').forEach(markSelect);
			if(root instanceof HTMLOptionElement && root.closest('select')) markSelect(root.closest('select'));
		}

		function start(){
			markWithin(document);
			const observer = new MutationObserver(function(mutations){
				mutations.forEach(function(mutation){
					mutation.addedNodes.forEach(function(node){
						if(node.nodeType === Node.ELEMENT_NODE) markWithin(node);
					});
				});
			});
			observer.observe(document.documentElement, {childList:true, subtree:true});
		}

		if(document.readyState === 'loading'){
			document.addEventListener('DOMContentLoaded', start, {once:true});
		}else{
			start();
		}
	})();
</script>
<script src="<?=ROOT?>/plugins/backoffice/assets/js/select-badges.js?v=<?=$selectBadgeJsVersion?>"></script>
