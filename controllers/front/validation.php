<?php
/**
 * Crea el pedido por transferencia con la cuenta que ha elegido el cliente.
 *
 * @author  josra
 * @license https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * @property Pswirepaymentmulti $module
 */
class PswirepaymentmultiValidationModuleFrontController extends ModuleFrontController
{
    /**
     * @see FrontController::postProcess()
     */
    public function postProcess()
    {
        $cart = $this->context->cart;
        if (!Validate::isLoadedObject($cart) || $cart->id_customer == 0 || $cart->id_address_delivery == 0
            || $cart->id_address_invoice == 0 || !$this->module->active) {
            Tools::redirect('index.php?controller=order&step=1');
        }

        // El cliente puede haber cambiado la dirección justo antes de terminar
        $authorized = false;
        foreach (Module::getPaymentModules() as $module) {
            if ($module['name'] == $this->module->name) {
                $authorized = true;
                break;
            }
        }
        if (!$authorized || !$this->module->checkCurrency($cart)) {
            $this->backToCheckout($this->module->l('El pago por transferencia no está disponible para este pedido. Elige otra forma de pago.', 'validation'));
        }

        $customer = new Customer($cart->id_customer);
        if (!Validate::isLoadedObject($customer)) {
            Tools::redirect('index.php?controller=order&step=1');
        }

        $account = $this->getSelectedAccount();
        if (!$account) {
            $this->backToCheckout($this->module->l('La cuenta bancaria elegida ya no está disponible. Elige otra, por favor.', 'validation'));
        }

        // Antes de crear el pedido, para que los correos y el resto de módulos ya la encuentren
        $account->saveForCart($cart->id);
        $data = $this->module->presentAccount(PswirepaymentmultiAccount::getForCart($cart->id) ?: $account->getFields());

        $this->module->validateOrder(
            $cart->id,
            (int) Configuration::get('PS_OS_BANKWIRE'),
            (float) $cart->getOrderTotal(true, Cart::BOTH),
            $this->module->displayName,
            null,
            $this->module->getMailVars($data),
            (int) $this->context->currency->id,
            false,
            $customer->secure_key
        );

        if ($this->module->currentOrder) {
            $this->module->sendBankEmailIfNeeded(new Order((int) $this->module->currentOrder), $customer, $data);
        }

        Tools::redirect('index.php?controller=order-confirmation&id_cart=' . $cart->id . '&id_module=' . $this->module->id . '&id_order=' . $this->module->currentOrder . '&key=' . $customer->secure_key);
    }

    /**
     * Cuenta enviada por el checkout. Si no llega ninguna, la primera activa (la que sale marcada).
     *
     * @return PswirepaymentmultiAccount|null
     */
    protected function getSelectedAccount()
    {
        $id = (int) Tools::getValue('selected_bank_account');
        if (!$id) {
            $accounts = PswirepaymentmultiAccount::getAccounts(true);
            $id = $accounts ? (int) $accounts[0]['id_bank_account'] : 0;
        }
        $account = new PswirepaymentmultiAccount($id);

        return Validate::isLoadedObject($account) && $account->active ? $account : null;
    }

    protected function backToCheckout($message)
    {
        $this->errors[] = $message;
        $this->redirectWithNotifications($this->context->link->getPageLink('order', true, null, ['step' => 3]));
    }
}
