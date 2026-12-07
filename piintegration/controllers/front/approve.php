<?php
class PiIntegrationApproveModuleFrontController extends ModuleFrontController
{
    public function postProcess()
    {
        if (strtoupper($_SERVER['REQUEST_METHOD']) !== 'POST') {
            $this->module->jsonResponse(array('error' => 'POST required.'), 405);
        }
        $body = $this->module->getJsonBody();
        if (!$this->module->isValidFrontToken(isset($body['token']) ? $body['token'] : null)) {
            $this->module->jsonResponse(array('error' => 'Invalid request token.'), 403);
        }
        try {
            $cart = $this->module->getCurrentCustomerCart();
            $payment = $this->module->approvePiPayment(isset($body['paymentId']) ? $body['paymentId'] : null, $cart);
            $this->module->jsonResponse(array('approved' => !empty($payment->status->developer_approved)));
        } catch (Exception $exception) {
            PrestaShopLogger::addLog('Pi payment approval failed: ' . $exception->getMessage(), 2);
            $this->module->jsonResponse(array('error' => 'Pi Testnet payment could not be approved.'), 400);
        }
    }
}
