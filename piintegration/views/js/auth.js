(function () {
  'use strict';
  var box = document.querySelector('.pi-integration-account');
  if (!box) return;
  var button = box.querySelector('.pi-login-button');
  var status = box.querySelector('.pi-account-status');
  var busy = false;

  function loadSdk() {
    if (window.Pi) return Promise.resolve(window.Pi);
    return new Promise(function (resolve, reject) {
      var script = document.createElement('script');
      script.src = 'https://sdk.minepi.com/pi-sdk.js';
      script.async = true;
      script.onload = function () { window.Pi ? resolve(window.Pi) : reject(new Error('Pi SDK unavailable.')); };
      script.onerror = function () { reject(new Error('Could not load Pi SDK.')); };
      document.head.appendChild(script);
    });
  }

  button.addEventListener('click', async function () {
    if (busy) return;
    busy = true;
    button.disabled = true;
    status.textContent = 'Connecting to Pi…';
    try {
      var pi = await loadSdk();
      // API-side network verification is mandatory; the server rejects every non-Testnet payment.
      pi.init({ version: '2.0', sandbox: false });
      var auth = await pi.authenticate(['username', 'payments'], function () {});
      var response = await fetch(box.dataset.authUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ accessToken: auth.accessToken, token: box.dataset.token })
      });
      var result = await response.json();
      if (!response.ok) throw new Error(result.error || 'Pi account verification failed.');
      status.textContent = 'Connected as @' + (result.username || auth.user.username || 'Pi user') + '. This verifies your Pi account; it does not replace PrestaShop customer authentication.';
    } catch (error) {
      status.textContent = error && error.message ? error.message : 'Pi sign-in failed.';
    } finally {
      busy = false;
      button.disabled = false;
    }
  });
}());
