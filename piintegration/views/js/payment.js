(function () {
  'use strict';
  var box = document.querySelector('.pi-checkout');
  if (!box) return;
  var button = box.querySelector('.pi-pay-button');
  var status = box.querySelector('.pi-payment-status');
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

  async function post(url, data) {
    var response = await fetch(url, {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(Object.assign({ token: box.dataset.token }, data))
    });
    var result = await response.json();
    if (!response.ok) throw new Error(result.error || 'Payment request failed.');
    return result;
  }

  button.addEventListener('click', async function () {
    if (busy) return;
    busy = true;
    button.disabled = true;
    status.textContent = 'Connecting to Pi…';
    try {
      var pi = await loadSdk();
      // The server verifies the payment network with Pi Platform before approval and completion.
      pi.init({ version: '2.0', sandbox: false });
      var auth = await pi.authenticate(['username', 'payments'], function (payment) {
        var txid = payment && payment.transaction && payment.transaction.txid;
        if (!txid) return;
        post(box.dataset.completeUrl, { paymentId: payment.identifier, txid: txid }).then(function (result) {
          status.textContent = 'Verified Pi Testnet payment. Redirecting to your order…';
          window.location.assign(result.confirmationUrl);
        }).catch(function (error) {
          status.textContent = error.message || 'Could not complete the payment.';
          busy = false;
          button.disabled = false;
        });
      });
      var verified = await post(box.dataset.authUrl, { accessToken: auth.accessToken });
      status.textContent = 'Pi account verified as @' + (verified.username || auth.user.username || 'Pi user') + '. Opening wallet…';
      var metadata = JSON.parse(box.dataset.metadata);
      pi.createPayment({
        amount: Number(box.dataset.amount),
        memo: box.dataset.memo,
        metadata: metadata
      }, {
        onReadyForServerApproval: async function (paymentId) {
          try {
            await post(box.dataset.approveUrl, { paymentId: paymentId });
            status.textContent = 'Testnet payment approved by the server. Confirm it in Pi Wallet.';
          } catch (error) {
            status.textContent = error.message || 'Could not approve the payment.';
            busy = false;
            button.disabled = false;
          }
        },
        onReadyForServerCompletion: async function (paymentId, txid) {
          try {
            var result = await post(box.dataset.completeUrl, { paymentId: paymentId, txid: txid });
            status.textContent = 'Verified Pi Testnet payment. Redirecting to your order…';
            window.location.assign(result.confirmationUrl);
          } catch (error) {
            status.textContent = error.message || 'Could not complete the payment.';
            busy = false;
            button.disabled = false;
          }
        },
        onCancel: function () {
          status.textContent = 'Payment cancelled.';
          busy = false;
          button.disabled = false;
        },
        onError: function (error) {
          status.textContent = error && error.message ? error.message : 'Payment failed.';
          busy = false;
          button.disabled = false;
        }
      });
    } catch (error) {
      status.textContent = error && error.message ? error.message : 'Pi sign-in failed.';
      busy = false;
      button.disabled = false;
    }
  });
}());
