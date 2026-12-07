<?php
class PiIntegrationPaymentModuleFrontController extends ModuleFrontController
{
    public function initContent()
    {
        parent::initContent();
        try {
            $cart = $this->module->getCurrentCustomerCart();
            if ((int) Order::getOrderByCartId((int) $cart->id)) {
                Tools::redirect($this->context->link->getPageLink('order-confirmation'));
            }
            $this->context->smarty->assign(array(
                'pi_amount' => number_format($this->module->getExpectedPiAmount($cart), 7, '.', ''),
                'pi_memo' => PiPlatformClient::MEMO_PREFIX . (int) $cart->id,
                'pi_cart_id' => (int) $cart->id,
                'pi_metadata' => json_encode(array('module' => 'prestashop', 'cartId' => (int) $cart->id)),
                'pi_front_token' => Tools::getToken(false),
                'pi_auth_url' => $this->context->link->getModuleLink($this->module->name, 'authenticate', array(), true),
                'pi_approve_url' => $this->context->link->getModuleLink($this->module->name, 'approve', array(), true),
                'pi_complete_url' => $this->context->link->getModuleLink($this->module->name, 'complete', array(), true),
                'pi_module_dir' => $this->module->getPathUri(),
                'pi_cart_total' => Tools::displayPrice($cart->getOrderTotal(true, Cart::BOTH), new Currency((int) $cart->id_currency)),
            ));
            $this->setTemplate('module:piintegration/views/templates/front/payment.tpl');
        } catch (Exception $exception) {
            PrestaShopLogger::addLog('Pi payment page unavailable: ' . $exception->getMessage(), 2);
            Tools::redirect($this->context->link->getPageLink('order', true, null, array('step' => 3)));
        }
    }
}
