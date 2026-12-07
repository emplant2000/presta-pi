<section class="pi-checkout" data-auth-url="{$pi_auth_url|escape:'htmlall':'UTF-8'}" data-approve-url="{$pi_approve_url|escape:'htmlall':'UTF-8'}" data-complete-url="{$pi_complete_url|escape:'htmlall':'UTF-8'}" data-token="{$pi_front_token|escape:'htmlall':'UTF-8'}" data-amount="{$pi_amount|escape:'htmlall':'UTF-8'}" data-memo="{$pi_memo|escape:'htmlall':'UTF-8'}" data-metadata="{$pi_metadata|escape:'htmlall':'UTF-8'}">
  <h1>{l s='Pay with Pi' mod='piintegration'}</h1>
  <p>{l s='Your PrestaShop cart total:' mod='piintegration'} <strong>{$pi_cart_total|escape:'htmlall':'UTF-8'}</strong></p>
  <p>{l s='Pi Testnet amount:' mod='piintegration'} <strong>{$pi_amount|escape:'htmlall':'UTF-8'} π</strong></p>
  <p class="pi-payment-status" role="status" aria-live="polite">{l s='Open this checkout in Pi Browser to authenticate and pay.' mod='piintegration'}</p>
  <button type="button" class="btn btn-primary pi-pay-button">{l s='Continue with Pi Testnet' mod='piintegration'}</button>
  <p class="pi-testnet-note">{l s='Testnet only. The server rejects payments unless Pi Platform confirms the Pi Testnet network.' mod='piintegration'}</p>
  <a href="{$link->getPageLink('order', true)|escape:'htmlall':'UTF-8'}">{l s='Return to checkout' mod='piintegration'}</a>
</section>
<link rel="stylesheet" href="{$pi_module_dir|escape:'htmlall':'UTF-8'}views/css/front.css">
<script src="{$pi_module_dir|escape:'htmlall':'UTF-8'}views/js/payment.js" defer></script>
