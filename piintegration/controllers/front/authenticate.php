<?php
class PiIntegrationAuthenticateModuleFrontController extends ModuleFrontController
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
            $user = $this->module->verifyPiAccessToken(isset($body['accessToken']) ? $body['accessToken'] : null);
            $this->module->jsonResponse($user);
        } catch (Exception $exception) {
            PrestaShopLogger::addLog('Pi login verification failed: ' . $exception->getMessage(), 2);
            $this->module->jsonResponse(array('error' => 'Pi account verification failed.'), 400);
        }
    }
}
