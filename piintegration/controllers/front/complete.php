<?php
class PiIntegrationCompleteModuleFrontController extends ModuleFrontController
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
            $result = $this->module->completePiPayment(
                isset($body['paymentId']) ? $body['paymentId'] : null,
                isset($body['txid']) ? $body['txid'] : null,
                $cart
            );
            $result['confirmationUrl'] = $this->context->link->getPageLink('order-confirmation', true, null, array('id_cart' => (int) $cart->id));
            $this->module->jsonResponse($result);
        } catch (Exception $exception) {
            PrestaShopLogger::addLog('Pi payment completion failed: ' . $exception->getMessage(), 2);
            $this->module->jsonResponse(array('error' => 'Pi Testnet payment could not be completed.'), 400);
        }
    }
}
