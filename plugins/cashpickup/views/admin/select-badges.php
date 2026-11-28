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
		background:var(--bs-primary-bg-subtle,rgba(13,110,253,.12));
		border-color:var(--bs-primary-border-subtle,var(--bs-primary,#0d6efd));
		color:var(--bs-primary-text-emphasis,var(--bs-primary,#0d6efd));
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
	.cashpickup-submit-pending{
		cursor:wait!important;
		opacity:.75;
		pointer-events:none;
	}
	.cashpickup-submit-pending::after{
		content:"";
		display:inline-block;
		width:.85em;
		height:.85em;
		margin-inline-start:.45em;
		border:2px solid currentColor;
		border-right-color:transparent;
		border-radius:50%;
		vertical-align:-.1em;
		animation:cashpickup-submit-spin .7s linear infinite;
	}
	@keyframes cashpickup-submit-spin{to{transform:rotate(360deg)}}
	@media (prefers-reduced-motion:reduce){.cashpickup-submit-pending::after{animation:none}}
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
<script>
	(function(){
		const returnStorageKey = 'cashpickup:return-url';
		const cashpickupBase = new URL(<?=json_encode(ROOT . '/' . $admin_route . '/' . $plugin_route)?>, window.location.href);
		const cashpickupBasePath = cashpickupBase.pathname.replace(/\/+$/, '');
		const isCashpickupPath = function(pathname){
			return pathname === cashpickupBasePath || pathname.startsWith(cashpickupBasePath + '/');
		};
		const isCashpickupDetail = function(url){
			const detailPrefix = cashpickupBasePath + '/view/';
			return url.pathname.startsWith(detailPrefix)
				&& /^[^/]+\/?$/.test(url.pathname.slice(detailPrefix.length));
		};

		function applyReturnUrl(){
			const link = document.querySelector('[data-cashpickup-return-link]');
			if(!link) return;
			try{
				const saved = sessionStorage.getItem(returnStorageKey);
				if(!saved) return;
				const url = new URL(saved, window.location.href);
				if(url.origin === window.location.origin && isCashpickupPath(url.pathname)){
					link.href = url.href;
				}
			}catch(error){
				console.warn('Unable to restore Cashpickup history filters.', error);
			}
		}

		if(document.readyState === 'loading'){
			document.addEventListener('DOMContentLoaded', applyReturnUrl, {once:true});
		}else{
			applyReturnUrl();
		}

		document.addEventListener('click', function(event){
			const target = event.target instanceof Element ? event.target : null;
			if(!target) return;
			const returnLink = target.closest('[data-cashpickup-return-link]');
			if(returnLink){
				try{ sessionStorage.removeItem(returnStorageKey); }catch(error){ console.warn('Unable to clear the Cashpickup return location.', error); }
				return;
			}
			const anchor = target.closest('a[href]');
			if(!anchor || anchor.target && anchor.target !== '_self' || event.defaultPrevented) return;
			try{
				const targetUrl = new URL(anchor.href, window.location.href);
				if(targetUrl.origin === window.location.origin && isCashpickupDetail(targetUrl) && isCashpickupPath(window.location.pathname)){
					const returnUrl = new URL(window.location.href);
					const filterForm = document.getElementById('cashpickupListFilterForm');
					if(filterForm){
						const query = new URLSearchParams();
						for(const [name, value] of new FormData(filterForm).entries()){
							if(typeof value === 'string' && value.trim() !== ''){
								query.set(name, value);
							}
						}
						returnUrl.search = query.toString();
					}
					sessionStorage.setItem(returnStorageKey, returnUrl.href);
				}
			}catch(error){
				console.warn('Unable to preserve Cashpickup history filters.', error);
			}
		});

		let liveRegion = null;
		const getLiveRegion = function(){
			if(!liveRegion && document.body){
				liveRegion = document.createElement('span');
				liveRegion.className = 'visually-hidden';
				liveRegion.setAttribute('role', 'status');
				liveRegion.setAttribute('aria-live', 'polite');
				document.body.appendChild(liveRegion);
			}
			return liveRegion;
		};
		document.addEventListener('submit', function(event){
			const form = event.target;
			if(!(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post' || event.defaultPrevented) return;
			if(form.dataset.cashpickupSubmitting === 'true'){
				event.preventDefault();
				return;
			}
			form.dataset.cashpickupSubmitting = 'true';
			form.setAttribute('aria-busy', 'true');
			const submitter = event.submitter;
			if(submitter instanceof HTMLElement){
				submitter.classList.add('cashpickup-submit-pending');
				submitter.setAttribute('aria-disabled', 'true');
			}
			const statusRegion = getLiveRegion();
			if(statusRegion) statusRegion.textContent = 'Submitting Cashpickup action.';
		});
	})();
</script>
