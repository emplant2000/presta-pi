<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/PiPlatformClient.php';

class PiIntegration extends PaymentModule
{
    const CONFIG_API_KEY = 'PIINTEGRATION_API_KEY';
    const CONFIG_RATE = 'PIINTEGRATION_RATE';

    public function __construct()
    {
        $this->name = 'piintegration';
        $this->tab = 'payments_gateways';
        $this->version = '1.0.0';
        $this->author = 'emplant2000';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = array('min' => '1.7.7.0', 'max' => _PS_VERSION_);

        parent::__construct();
        $this->displayName = $this->l('Pi Testnet');
        $this->description = $this->l('Pi Browser login UI and a Testnet-only Pi payment option.');
        $this->confirmUninstall = $this->l('Remove Pi Testnet settings?');
    }

    public function install()
    {
        return parent::install()
            && Configuration::updateValue(self::CONFIG_RATE, '1.000000')
            && $this->registerHook('displayCustomerAccount')
            && $this->registerHook('paymentOptions');
    }

    public function uninstall()
    {
        return Configuration::deleteByName(self::CONFIG_API_KEY)
            && Configuration::deleteByName(self::CONFIG_RATE)
            && parent::uninstall();
    }

    public function getContent()
    {
        $output = '';
        if (Tools::isSubmit('submitPiIntegrationSettings')) {
            $key = trim((string) Tools::getValue(self::CONFIG_API_KEY));
            $rate = trim((string) Tools::getValue(self::CONFIG_RATE));
            if ($rate === '' || !is_numeric($rate) || (float) $rate <= 0 || (float) $rate > 1000000) {
                $output .= $this->displayError($this->l('Enter a positive Pi-per-currency-unit rate.'));
            } else {
                if ($key !== '') {
                    Configuration::updateValue(self::CONFIG_API_KEY, $key);
                }
                Configuration::updateValue(self::CONFIG_RATE, sprintf('%.8F', (float) $rate));
                $output .= $this->displayConfirmation($this->l('Settings saved.'));
            }
        }

        $output .= '<div class="panel"><h3>' . $this->l('Pi Testnet configuration') . '</h3>'
            . '<p>' . $this->l('Payments are accepted only when the Pi Platform API confirms the Pi Testnet network. Mainnet payments are rejected.') . '</p>'
            . '<form method="post">'
            . '<div class="form-group"><label>' . $this->l('Pi Platform server API key') . '</label>'
            . '<input class="form-control" type="password" name="' . self::CONFIG_API_KEY . '" value="" autocomplete="new-password" />'
            . '<p class="help-block">' . $this->l('Leave blank to keep the current key. This secret is stored on the server and is never sent to the browser.') . '</p></div>'
            . '<div class="form-group"><label>' . $this->l('Pi per store-currency unit') . '</label>'
            . '<input class="form-control" type="number" min="0.00000001" step="0.00000001" name="' . self::CONFIG_RATE . '" value="' . htmlspecialchars((string) Configuration::get(self::CONFIG_RATE), ENT_QUOTES, 'UTF-8') . '" required /></div>'
            . '<button class="btn btn-primary" type="submit" name="submitPiIntegrationSettings">' . $this->l('Save') . '</button>'
            . '</form></div>';
        return $output;
    }

    public function hookDisplayCustomerAccount($params)
    {
        $this->context->smarty->assign(array(
            'pi_auth_url' => $this->context->link->getModuleLink($this->name, 'authenticate', array(), true),
            'pi_front_token' => Tools::getToken(false),
            'pi_module_dir' => $this->_path,
        ));
        return $this->fetch('module:' . $this->name . '/views/templates/hook/account.tpl');
    }

    public function hookPaymentOptions($params)
    {
        if (!$this->active || !$this->context->customer->isLogged() || !Validate::isLoadedObject($this->context->cart)) {
            return array();
        }

        $option = new PaymentOption();
        $option->setCallToActionText($this->l('Pay with Pi (Testnet)'))
            ->setAction($this->context->link->getModuleLink($this->name, 'payment', array(), true));
        return array($option);
    }

    public function getExpectedPiAmount(Cart $cart)
    {
        $rate = (float) Configuration::get(self::CONFIG_RATE);
        if ($rate <= 0) {
            throw new RuntimeException('The Pi conversion rate is not configured.');
        }
        return round((float) $cart->getOrderTotal(true, Cart::BOTH) * $rate, 7);
    }

    public function verifyPiAccessToken($accessToken)
    {
        return PiPlatformClient::verifyAccessToken($accessToken);
    }

    public function approvePiPayment($paymentId, Cart $cart)
    {
        $amount = $this->getExpectedPiAmount($cart);
        $payment = PiPlatformClient::getPayment($paymentId);
        PiPlatformClient::assertExpectedTestnetPayment($payment, (int) $cart->id, $amount);
        if (!empty($payment->status->developer_approved)) {
            return $payment;
        }
        return PiPlatformClient::approvePayment($paymentId);
    }

    public function completePiPayment($paymentId, $txid, Cart $cart)
    {
        $amount = $this->getExpectedPiAmount($cart);
        $payment = PiPlatformClient::getPayment($paymentId);
        PiPlatformClient::assertExpectedTestnetPayment($payment, (int) $cart->id, $amount);
        if (empty($payment->transaction) || !isset($payment->transaction->txid)
            || !hash_equals((string) $payment->transaction->txid, (string) $txid)
            || empty($payment->transaction->verified) || empty($payment->status->transaction_verified)) {
            throw new RuntimeException('The Testnet transaction could not be verified.');
        }

        if (empty($payment->status->developer_completed)) {
            $payment = PiPlatformClient::completePayment($paymentId, $txid);
        }
        if (empty($payment->status->developer_completed) || empty($payment->status->transaction_verified)) {
            throw new RuntimeException('Pi Platform did not confirm payment completion.');
        }

        $existingOrder = (int) Order::getOrderByCartId((int) $cart->id);
        if (!$existingOrder) {
            $customer = new Customer((int) $cart->id_customer);
            $currency = new Currency((int) $cart->id_currency);
            $this->validateOrder(
                (int) $cart->id,
                (int) Configuration::get('PS_OS_PAYMENT'),
                (float) $cart->getOrderTotal(true, Cart::BOTH),
                $this->displayName,
                'Pi Testnet transaction: ' . pSQL($txid),
                array(),
                (int) $currency->id,
                false,
                $customer->secure_key
            );
        }
        return array('completed' => true, 'txid' => $txid);
    }

    public function getJsonBody()
    {
        $raw = Tools::file_get_contents('php://input');
        $data = json_decode($raw, true);
        return is_array($data) ? $data : array();
    }

    public function isValidFrontToken($token)
    {
        $expected = Tools::getToken(false);
        return is_string($token) && $token !== '' && hash_equals($expected, $token);
    }

    public function jsonResponse($data, $status = 200)
    {
        http_response_code((int) $status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');
        die(json_encode($data));
    }

    public function getCurrentCustomerCart()
    {
        $cart = $this->context->cart;
        if (!Validate::isLoadedObject($cart) || !$this->context->customer->isLogged()
            || (int) $cart->id_customer !== (int) $this->context->customer->id) {
            throw new RuntimeException('A signed-in PrestaShop customer cart is required.');
        }
        return $cart;
    }
}
