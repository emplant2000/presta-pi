<div class="pi-integration-account" data-auth-url="{$pi_auth_url|escape:'htmlall':'UTF-8'}" data-token="{$pi_front_token|escape:'htmlall':'UTF-8'}" data-module-dir="{$pi_module_dir|escape:'htmlall':'UTF-8'}">
  <h3>{l s='Pi account' mod='piintegration'}</h3>
  <p class="pi-account-status" role="status" aria-live="polite">{l s='Connect a Pi account in Pi Browser.' mod='piintegration'}</p>
  <button type="button" class="btn btn-primary pi-login-button">{l s='Sign in with Pi' mod='piintegration'}</button>
</div>
<link rel="stylesheet" href="{$pi_module_dir|escape:'htmlall':'UTF-8'}views/css/front.css">
<script src="{$pi_module_dir|escape:'htmlall':'UTF-8'}views/js/auth.js" defer></script>
