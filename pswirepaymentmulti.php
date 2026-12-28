<?php
/**
 * Pago por transferencia con varias cuentas bancarias a elegir por el cliente.
 * Basado en ps_wirepayment, de PrestaShop SA.
 *
 * @author  josra
 * @license https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 */

use PrestaShop\PrestaShop\Core\Payment\PaymentOption;

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/classes/PswirepaymentmultiUpdater.php';
require_once dirname(__FILE__) . '/classes/PswirepaymentmultiAccount.php';

class Pswirepaymentmulti extends PaymentModule
{
    const FLAG_DISPLAY_PAYMENT_INVITE = 'BANK_WIRE_MULTI_PAYMENT_INVITE';
    const RESERVATION_DAYS = 'BANK_WIRE_MULTI_RESERVATION_DAYS';
    const CUSTOM_TEXT = 'BANK_WIRE_MULTI_CUSTOM_TEXT';

    /** Versión de las tablas ya preparadas en esta tienda */
    const SCHEMA_KEY = 'BANK_WIRE_MULTI_SCHEMA';
    const SCHEMA_VERSION = '3.1.0';

    const MAX_LOGO_SIZE = 2097152;

    public $is_eu_compatible;

    public function __construct()
    {
        $this->name = 'pswirepaymentmulti';
        $this->tab = 'payments_gateways';
        $this->version = '3.1.1';
        $this->author = 'josra';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '1.7.6.0', 'max' => _PS_VERSION_];
        $this->controllers = ['validation'];
        $this->is_eu_compatible = 1;

        $this->currencies = true;
        $this->currencies_mode = 'checkbox';

        $this->bootstrap = true;
        parent::__construct();

        $this->displayName = 'Wire Payment Multi';
        $this->description = $this->l('Pago por transferencia con varias cuentas bancarias: el cliente elige en cuál paga.');
        $this->confirmUninstall = $this->l('¿Desinstalar el módulo? Se borran las cuentas bancarias y la cuenta que eligió cada cliente en sus pedidos.');

        // Solo en el back-office: en la tienda no hace falta y serían consultas en cada página
        if (defined('_PS_ADMIN_DIR_') && $this->id && $this->active
            && Configuration::getGlobalValue(self::SCHEMA_KEY)) {
            if (!PswirepaymentmultiAccount::getAccounts(true)) {
                $this->warning = $this->l('No hay ninguna cuenta bancaria activa: la transferencia no sale en el checkout.');
            } elseif (!Currency::checkPaymentCurrencies($this->id)) {
                $this->warning = $this->l('El módulo no tiene ninguna moneda asignada en Pago > Preferencias.');
            }
        }
    }

    /* ------------------------------------------------------------------ */
    /* Instalación, actualización y autorreparación                        */
    /* ------------------------------------------------------------------ */

    public function install()
    {
        Configuration::deleteByName(self::SCHEMA_KEY);
        if (!$this->ensureSchema()) {
            $this->_errors[] = sprintf($this->l('No se han podido crear las tablas del módulo: %s'), Db::getInstance()->getMsgError());

            return false;
        }

        Configuration::updateValue(self::FLAG_DISPLAY_PAYMENT_INVITE, 1);
        Configuration::updateValue(self::RESERVATION_DAYS, 7);

        return parent::install()
            && $this->registerOwnHooks()
            && $this->getUpdater()->registerHooks();
    }

    public function uninstall()
    {
        $this->getUpdater()->notifyUninstall();

        if (!parent::uninstall()) {
            return false;
        }

        foreach (glob(_PS_MODULE_DIR_ . PswirepaymentmultiAccount::LOGO_DIR . 'bank_*') ?: [] as $file) {
            @unlink($file);
        }
        foreach ([
            self::CUSTOM_TEXT,
            self::RESERVATION_DAYS,
            self::FLAG_DISPLAY_PAYMENT_INVITE,
            self::SCHEMA_KEY,
            'PSWIREPAYMENTMULTI_UPD_TS',
            'PSWIREPAYMENTMULTI_UPD_INFO',
            'PSWIREPAYMENTMULTI_UPD_SU',
            'PSWIREPAYMENTMULTI_UPD_LT',
        ] as $key) {
            Configuration::deleteByName($key);
        }

        return Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . PswirepaymentmultiAccount::TABLE . '`')
            && Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . PswirepaymentmultiAccount::TABLE_ORDERS . '`');
    }

    public function getUpdater()
    {
        return new PswirepaymentmultiUpdater($this);
    }

    /**
     * Prepara las tablas la primera vez que se usa esta versión, aunque los archivos
     * se hayan subido por FTP sin pasar por el gestor de módulos.
     */
    public function ensureSchema()
    {
        if (Configuration::getGlobalValue(self::SCHEMA_KEY) === self::SCHEMA_VERSION) {
            return true;
        }
        if (!include dirname(__FILE__) . '/sql/install.php') {
            return false;
        }

        return Configuration::updateGlobalValue(self::SCHEMA_KEY, self::SCHEMA_VERSION);
    }

    protected function getOwnHooks()
    {
        return [
            'paymentOptions',
            'displayPaymentReturn',
            'displayHeader',
            'actionGetExtraMailTemplateVars',
            // La ficha de pedido cambió en 1.7.7
            version_compare(_PS_VERSION_, '1.7.7.0', '>=') ? 'displayAdminOrderSide' : 'displayAdminOrder',
        ];
    }

    public function registerOwnHooks()
    {
        $ok = true;
        foreach ($this->getOwnHooks() as $hook) {
            if (!$this->isRegisteredInHook($hook)) {
                $ok = $this->registerHook($hook) && $ok;
            }
        }

        return $ok;
    }

    /**
     * Quita lo que ya no usa el módulo desde la 3.1.0: la entrada del menú, un hook
     * que no hacía nada y los archivos antiguos (al actualizar no se borran solos).
     */
    public function cleanOldVersion()
    {
        $idTab = (int) Tab::getIdFromClassName('AdminBankAccounts');
        if ($idTab) {
            $tab = new Tab($idTab);
            if ($tab->module === $this->name) {
                $tab->delete();
            }
        }
        if ($this->isRegisteredInHook('actionEmailAddAfterContent')) {
            $this->unregisterHook('actionEmailAddAfterContent');
        }
        foreach ([
            'classes/BankAccount.php',
            'controllers/admin/AdminBankAccountsController.php',
            'controllers/front/payment.php',
            'sql/uninstall.php',
            'views/css/admin.css',
            'views/templates/admin/info.tpl',
            'views/templates/hook/_partials/payment_infos.tpl',
            'views/templates/hook/admin_order_top.tpl',
            'views/templates/hook/payment_complete.tpl',
            'views/templates/hook/ps_wirepayment_intro.tpl',
        ] as $file) {
            if (file_exists(dirname(__FILE__) . '/' . $file)) {
                @unlink(dirname(__FILE__) . '/' . $file);
            }
        }

        return true;
    }

    /* ------------------------------------------------------------------ */
    /* Hooks del actualizador                                              */
    /* ------------------------------------------------------------------ */

    /** Aviso periódico al servidor de actualizaciones (solo en el back-office) */
    public function hookActionAdminControllerSetMedia($params)
    {
        $this->getUpdater()->maybePing();
    }

    /** PS 8.1+: la versión nueva aparece en Gestor de módulos > Actualizaciones */
    public function hookActionListModules($params)
    {
        return $this->getUpdater()->getNativeModuleList();
    }

    /* ------------------------------------------------------------------ */
    /* Tienda                                                              */
    /* ------------------------------------------------------------------ */

    public function hookDisplayHeader()
    {
        $this->context->controller->registerStylesheet(
            'module-pswirepaymentmulti',
            'modules/' . $this->name . '/views/css/front.css',
            ['media' => 'all', 'priority' => 150, 'version' => $this->version]
        );
        if (isset($this->context->controller->php_self) && $this->context->controller->php_self === 'order-confirmation') {
            $this->context->controller->registerJavascript(
                'module-pswirepaymentmulti',
                'modules/' . $this->name . '/views/js/front.js',
                ['position' => 'bottom', 'priority' => 150, 'version' => $this->version]
            );
        }
    }

    public function hookPaymentOptions($params)
    {
        if (!$this->active || !$this->ensureSchema() || !$this->checkCurrency($params['cart'])) {
            return [];
        }

        $accounts = array_map([$this, 'presentAccount'], PswirepaymentmultiAccount::getAccounts(true));
        if (!$accounts) {
            return [];
        }

        $action = $this->context->link->getModuleLink($this->name, 'validation', [], true);
        $days = (int) Configuration::get(self::RESERVATION_DAYS);

        // La elección va dentro del propio formulario de pago: no depende de JavaScript ni del tema
        $this->context->smarty->assign([
            'pwm_action' => $action,
            'pwm_accounts' => $accounts,
            'pwm_total' => $this->formatCartTotal($params['cart']),
            'pwm_reservation' => $days > 0 ? sprintf($this->l('Reservamos los productos durante %d días a la espera de tu transferencia.'), $days) : '',
            'pwm_custom_text' => $this->getCustomText(),
        ]);

        $option = new PaymentOption();
        $option->setModuleName($this->name)
            ->setCallToActionText(count($accounts) > 1
                ? sprintf($this->l('Pagar por transferencia bancaria (elige entre %d bancos)'), count($accounts))
                : $this->l('Pagar por transferencia bancaria'))
            ->setAction($action)
            ->setForm($this->fetch('module:pswirepaymentmulti/views/templates/hook/payment_form.tpl'));

        return [$option];
    }

    public function hookDisplayPaymentReturn($params)
    {
        if (!$this->active || empty($params['order']) || !Configuration::get(self::FLAG_DISPLAY_PAYMENT_INVITE)
            || !$this->ensureSchema()) {
            return '';
        }

        $order = $params['order'];
        $account = $this->getOrderAccount($order);
        if (!$account) {
            return '';
        }

        $amount = $order->getOrdersTotalPaid() - $order->getTotalPaid();
        $this->context->smarty->assign([
            'pwm_account' => $account,
            'pwm_total' => $this->context->getCurrentLocale()->formatPrice($amount, (new Currency((int) $order->id_currency))->iso_code),
            'pwm_amount_raw' => number_format($amount, 2, ',', ''),
            'pwm_reference' => $order->reference,
            'pwm_custom_text' => $this->getCustomText(),
            'pwm_contact_url' => $this->context->link->getPageLink('contact', true),
        ]);

        return $this->fetch('module:pswirepaymentmulti/views/templates/hook/payment_return.tpl');
    }

    public function checkCurrency($cart)
    {
        $currencies = $this->getCurrency((int) $cart->id_currency);
        if (is_array($currencies)) {
            foreach ($currencies as $currency) {
                if ((int) $currency['id_currency'] === (int) $cart->id_currency) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Total del carrito; solo dice «impuestos incluidos» si de verdad lleva impuestos */
    protected function formatCartTotal($cart)
    {
        $total = (float) $cart->getOrderTotal(true, Cart::BOTH);
        $text = $this->context->getCurrentLocale()->formatPrice($total, $this->context->currency->iso_code);
        if ($total - (float) $cart->getOrderTotal(false, Cart::BOTH) > 0.001) {
            $text .= ' ' . $this->l('(impuestos incluidos)');
        }

        return $text;
    }

    protected function getCustomText()
    {
        return trim((string) Configuration::get(self::CUSTOM_TEXT, (int) $this->context->language->id));
    }

    /* ------------------------------------------------------------------ */
    /* Datos de la cuenta                                                  */
    /* ------------------------------------------------------------------ */

    /**
     * Prepara una cuenta (o la copia guardada con el pedido) para plantillas y correos.
     * «details» y «address» pueden llevar HTML escrito por el administrador.
     */
    public function presentAccount(array $row)
    {
        $iban = isset($row['iban']) ? (string) $row['iban'] : '';
        $logo = isset($row['bank_logo']) ? (string) $row['bank_logo'] : '';

        return [
            'id' => isset($row['id_bank_account']) ? (int) $row['id_bank_account'] : 0,
            'bank_name' => (string) $row['bank_name'],
            'bank_logo' => PswirepaymentmultiAccount::logoExists($logo)
                ? $this->context->link->getBaseLink() . 'modules/' . PswirepaymentmultiAccount::LOGO_DIR . $logo
                : '',
            'owner' => (string) $row['owner'],
            'iban' => trim(chunk_split($iban, 4, ' ')),
            'iban_raw' => $iban,
            'bic' => isset($row['bic']) ? (string) $row['bic'] : '',
            'details' => nl2br(trim((string) $row['details'])),
            'address' => nl2br(trim((string) $row['address'])),
        ];
    }

    /**
     * Cuenta elegida en un pedido, o vacío si no consta.
     */
    protected function getOrderAccount($order)
    {
        $row = PswirepaymentmultiAccount::getForCart((int) $order->id_cart);

        return $row ? $this->presentAccount($row) : [];
    }

    /* ------------------------------------------------------------------ */
    /* Correos                                                             */
    /* ------------------------------------------------------------------ */

    /**
     * Variables del correo «bankwire» de PrestaShop y del propio del módulo.
     */
    public function getMailVars(array $account)
    {
        $details = [];
        if ($account['iban'] !== '') {
            $details[] = 'IBAN: ' . $account['iban'];
        }
        if ($account['bic'] !== '') {
            $details[] = 'BIC: ' . $account['bic'];
        }
        if ($account['details'] !== '') {
            $details[] = $account['details'];
        }
        $owner = Tools::safeOutput($account['owner']);
        $details = implode('<br>', $details);
        $bank = Tools::safeOutput($account['bank_name']) . ($account['address'] !== '' ? '<br>' . $account['address'] : '');

        return [
            '{bankwire_owner}' => $owner,
            '{bankwire_details}' => $details,
            '{bankwire_address}' => $bank,
            '{bankwire_accounts}' => '<strong>' . $bank . '</strong><br>' . $owner . '<br>' . $details,
        ];
    }

    /**
     * Rellena los datos de la cuenta siempre que PrestaShop mande el correo de transferencia
     * de un pedido de este módulo: al comprar, al reenviarlo o al crear el pedido desde el back-office.
     */
    public function hookActionGetExtraMailTemplateVars($params)
    {
        if (!isset($params['template'], $params['template_vars']['{id_order}']) || $params['template'] !== 'bankwire') {
            return;
        }
        $order = new Order((int) $params['template_vars']['{id_order}']);
        if (!Validate::isLoadedObject($order) || $order->module !== $this->name || !$this->ensureSchema()) {
            return;
        }

        $account = $this->getOrderAccount($order);
        if (!$account) {
            // Pedido creado desde el back-office: nadie ha elegido cuenta, va la primera
            $accounts = PswirepaymentmultiAccount::getAccounts(true);
            if (!$accounts) {
                return;
            }
            $account = $this->presentAccount($accounts[0]);
        }
        foreach ($this->getMailVars($account) as $key => $value) {
            $params['extra_template_vars'][$key] = $value;
        }
    }

    /**
     * El cliente recibe un solo correo con los datos del banco: el del estado «En espera de pago
     * por transferencia». Si la tienda lo tiene desactivado o con otra plantilla, lo manda el módulo.
     */
    public function sendBankEmailIfNeeded($order, $customer, array $account)
    {
        $idLang = (int) $order->id_lang;
        $state = new OrderState((int) Configuration::get('PS_OS_BANKWIRE'), $idLang);
        if (Validate::isLoadedObject($state) && $state->send_email && $state->template === 'bankwire') {
            return;
        }

        $currency = new Currency((int) $order->id_currency);
        Mail::Send(
            $idLang,
            'bankwire',
            $this->l('Datos para tu transferencia bancaria'),
            array_merge($this->getMailVars($account), [
                '{firstname}' => $customer->firstname,
                '{lastname}' => $customer->lastname,
                '{order_name}' => $order->reference,
                '{total_paid}' => $this->context->getCurrentLocale()->formatPrice($order->getOrdersTotalPaid(), $currency->iso_code),
                '{contact_url}' => $this->context->link->getPageLink('contact', true, $idLang),
            ]),
            $customer->email,
            $customer->firstname . ' ' . $customer->lastname,
            null,
            null,
            null,
            null,
            dirname(__FILE__) . '/mails/',
            false,
            (int) $order->id_shop
        );
    }

    /* ------------------------------------------------------------------ */
    /* Ficha de pedido del back-office                                     */
    /* ------------------------------------------------------------------ */

    public function hookDisplayAdminOrderSide($params)
    {
        return $this->renderAdminOrder((int) $params['id_order'], true);
    }

    public function hookDisplayAdminOrder($params)
    {
        // Desde 1.7.7 se usa displayAdminOrderSide
        return version_compare(_PS_VERSION_, '1.7.7.0', '>=') ? '' : $this->renderAdminOrder((int) $params['id_order'], false);
    }

    protected function renderAdminOrder($idOrder, $newPage)
    {
        $order = new Order($idOrder);
        if (!Validate::isLoadedObject($order) || $order->module !== $this->name || !$this->ensureSchema()) {
            return '';
        }
        $this->context->smarty->assign([
            'pwm_account' => $this->getOrderAccount($order),
            'pwm_new_page' => $newPage,
        ]);

        return $this->display(__FILE__, 'views/templates/hook/admin_order.tpl');
    }

    /* ------------------------------------------------------------------ */
    /* Configuración                                                       */
    /* ------------------------------------------------------------------ */

    /**
     * URL completa de la configuración. En PS 9 solo la ruta Symfony acepta POST; en 1.7 y 8
     * esa ruta no conserva el POST y hay que usar la clásica.
     */
    protected function getModuleUrl(array $extra = [])
    {
        if (version_compare(_PS_VERSION_, '9.0.0', '>=')) {
            return $this->context->link->getAdminLink('AdminModules', true, [
                'route' => 'admin_module_configure_action',
                'module_name' => $this->name,
            ] + $extra);
        }

        return Tools::getShopDomainSsl(true) . __PS_BASE_URI__ . basename(_PS_ADMIN_DIR_) . '/index.php?'
            . http_build_query([
                'controller' => 'AdminModules',
                'configure' => $this->name,
                'token' => Tools::getAdminTokenLite('AdminModules'),
            ] + $extra);
    }

    public function getContent()
    {
        $updater = $this->getUpdater();
        $output = $updater->processRequest();

        if (!$this->ensureSchema()) {
            return $output . $this->displayError(sprintf($this->l('No se han podido preparar las tablas del módulo: %s'), Tools::safeOutput(Db::getInstance()->getMsgError())));
        }
        $this->registerOwnHooks();
        $this->cleanOldVersion();

        // Alta y edición de cuentas
        if (Tools::isSubmit('pwmSaveAccount')) {
            $account = new PswirepaymentmultiAccount((int) Tools::getValue('pwm_id'));
            $errors = $this->saveAccount($account);
            if ($errors) {
                return $output . $this->displayError(implode('<br>', $errors)) . $this->renderAccountForm($account);
            }
            $output .= $this->displayConfirmation($this->l('Cuenta guardada.'));
        } elseif (Tools::isSubmit('pwmAccountAction')) {
            $output .= $this->processAccountAction((string) Tools::getValue('pwmAccountAction'));
        } elseif (Tools::isSubmit('pwmSaveSettings')) {
            $output .= $this->saveSettings();
        } elseif (Tools::getIsset('pwm_edit')) {
            return $output . $this->renderAccountForm(new PswirepaymentmultiAccount((int) Tools::getValue('pwm_edit')));
        }

        $info = $updater->getInfo();
        $panel = $updater->renderPanel();
        $forms = $this->renderAccounts() . $this->renderSettingsForm();

        return !empty($info['update_available']) ? $output . $panel . $forms : $output . $forms . $panel;
    }

    protected function renderAccounts()
    {
        $accounts = [];
        foreach (PswirepaymentmultiAccount::getAccounts() as $row) {
            $accounts[] = $this->presentAccount($row) + [
                'active' => (bool) $row['active'],
                'edit_url' => $this->getModuleUrl(['pwm_edit' => (int) $row['id_bank_account']]),
            ];
        }
        $this->context->smarty->assign([
            'pwm_accounts' => $accounts,
            'pwm_url' => $this->getModuleUrl(),
            'pwm_add_url' => $this->getModuleUrl(['pwm_edit' => 0]),
            'pwm_wirepayment_active' => Module::isEnabled('ps_wirepayment'),
        ]);

        return $this->display(__FILE__, 'views/templates/admin/accounts.tpl');
    }

    protected function processAccountAction($value)
    {
        list($action, $id) = array_pad(explode(':', $value, 2), 2, 0);
        $account = new PswirepaymentmultiAccount((int) $id);
        if (!Validate::isLoadedObject($account)) {
            return $this->displayError($this->l('Esa cuenta ya no existe: puede que se haya borrado desde otra ventana.'));
        }

        switch ($action) {
            case 'up':
            case 'down':
                $ok = PswirepaymentmultiAccount::move($account->id, $action === 'up' ? -1 : 1);
                $message = $this->l('Orden actualizado.');
                break;
            case 'toggle':
                $account->active = !$account->active;
                $ok = $account->update();
                $message = $account->active ? $this->l('Cuenta activada.') : $this->l('Cuenta desactivada: ya no sale en el checkout.');
                break;
            case 'delete':
                $ok = $account->delete();
                $message = $this->l('Cuenta borrada. Los pedidos que la usaron conservan sus datos.');
                break;
            default:
                return '';
        }

        return $ok
            ? $this->displayConfirmation($message)
            : $this->displayError(sprintf($this->l('No se ha podido guardar el cambio en la base de datos: %s'), Tools::safeOutput(Db::getInstance()->getMsgError())));
    }

    /**
     * Rellena la cuenta con el formulario y la guarda.
     *
     * @return array errores
     */
    protected function saveAccount(PswirepaymentmultiAccount $account)
    {
        $errors = [];
        foreach (['bank_name', 'owner', 'details', 'address'] as $field) {
            $account->$field = trim((string) Tools::getValue($field));
        }
        $account->iban = PswirepaymentmultiAccount::normalizeCode(Tools::getValue('iban'));
        $account->bic = PswirepaymentmultiAccount::normalizeCode(Tools::getValue('bic'));
        $account->active = (bool) Tools::getValue('active');

        if ((int) Tools::getValue('pwm_id') && !$account->id) {
            $errors[] = $this->l('Esa cuenta ya no existe: puede que se haya borrado desde otra ventana.');
        }
        if ($account->bank_name === '') {
            $errors[] = $this->l('Falta el nombre del banco.');
        }
        if ($account->owner === '') {
            $errors[] = $this->l('Falta el titular de la cuenta.');
        }
        if ($account->iban === '' && $account->details === '') {
            $errors[] = $this->l('Pon el IBAN o, si la cuenta no tiene, sus datos en «Otros datos».');
        }
        if ($account->iban !== '' && !PswirepaymentmultiAccount::isValidIban($account->iban)) {
            $errors[] = $this->l('El IBAN no es correcto: no cuadran los dígitos de control o la longitud. Revísalo.');
        }
        if ($account->bic !== '' && !PswirepaymentmultiAccount::isValidBic($account->bic)) {
            $errors[] = $this->l('El BIC no es correcto: tiene que tener 8 u 11 caracteres, por ejemplo BSABESBB.');
        }
        if (!$errors) {
            $valid = $account->validateFields(false, true);
            if ($valid !== true) {
                $errors[] = Tools::safeOutput($valid);
            }
        }
        if ($errors) {
            return $errors;
        }

        // Un campo de archivo vacío no toca el logo guardado
        $oldLogo = (string) $account->bank_logo;
        if (!empty($_FILES['bank_logo']['name'])) {
            $logo = $this->uploadLogo($_FILES['bank_logo'], $errors);
            if ($errors) {
                return $errors;
            }
            $account->bank_logo = $logo;
        } elseif (Tools::getValue('remove_logo')) {
            $account->bank_logo = '';
        }

        if (!$account->save()) {
            if ($account->bank_logo !== $oldLogo) {
                PswirepaymentmultiAccount::deleteLogoFile($account->bank_logo);
                $account->bank_logo = $oldLogo;
            }

            return [sprintf($this->l('No se ha podido guardar la cuenta en la base de datos: %s'), Tools::safeOutput(Db::getInstance()->getMsgError()))];
        }
        if ($oldLogo !== '' && $account->bank_logo !== $oldLogo) {
            PswirepaymentmultiAccount::deleteLogoFile($oldLogo);
        }

        return [];
    }

    protected function uploadLogo(array $file, array &$errors)
    {
        if (!empty($file['error']) || !is_uploaded_file($file['tmp_name'])) {
            $errors[] = in_array((int) $file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? $this->l('El logo pesa más de lo que permite este servidor.')
                : sprintf($this->l('El logo no ha llegado al servidor (código %d). Vuelve a intentarlo.'), (int) $file['error']);

            return '';
        }
        if ($file['size'] > self::MAX_LOGO_SIZE) {
            $errors[] = $this->l('El logo pesa más de 2 MB.');

            return '';
        }

        // El tipo se mira en el contenido, no en el nombre del archivo
        $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
        $image = @getimagesize($file['tmp_name']);
        if (!$image || !isset($types[$image[2]])) {
            $errors[] = $this->l('El logo no es una imagen válida. Formatos admitidos: JPG, PNG, GIF y WebP.');

            return '';
        }

        $dir = _PS_MODULE_DIR_ . PswirepaymentmultiAccount::LOGO_DIR;
        $name = uniqid('bank_') . '.' . $types[$image[2]];
        if ((!is_dir($dir) && !@mkdir($dir, 0755, true)) || !@move_uploaded_file($file['tmp_name'], $dir . $name)) {
            $errors[] = sprintf($this->l('No se puede guardar el logo en %s: revisa los permisos de la carpeta.'), $dir);

            return '';
        }
        @chmod($dir . $name, 0644);

        return $name;
    }

    protected function saveSettings()
    {
        $days = trim((string) Tools::getValue(self::RESERVATION_DAYS));
        if ($days !== '' && !Validate::isUnsignedInt($days)) {
            return $this->displayError($this->l('El periodo de reserva tiene que ser un número entero de días, o 0 para no mostrarlo.'));
        }

        $texts = [];
        foreach (Language::getLanguages(false) as $lang) {
            $texts[$lang['id_lang']] = (string) Tools::getValue(self::CUSTOM_TEXT . '_' . $lang['id_lang']);
        }
        Configuration::updateValue(self::RESERVATION_DAYS, (int) $days);
        Configuration::updateValue(self::CUSTOM_TEXT, $texts);
        Configuration::updateValue(self::FLAG_DISPLAY_PAYMENT_INVITE, (int) Tools::getValue(self::FLAG_DISPLAY_PAYMENT_INVITE));

        return $this->displayConfirmation($this->l('Configuración guardada.'));
    }

    protected function renderSettingsForm()
    {
        $values = [
            self::RESERVATION_DAYS => Tools::getValue(self::RESERVATION_DAYS, (int) Configuration::get(self::RESERVATION_DAYS)),
            self::FLAG_DISPLAY_PAYMENT_INVITE => (int) Configuration::get(self::FLAG_DISPLAY_PAYMENT_INVITE),
            self::CUSTOM_TEXT => [],
        ];
        foreach (Language::getLanguages(false) as $lang) {
            $values[self::CUSTOM_TEXT][$lang['id_lang']] = Tools::getValue(
                self::CUSTOM_TEXT . '_' . $lang['id_lang'],
                (string) Configuration::get(self::CUSTOM_TEXT, $lang['id_lang'])
            );
        }

        return $this->renderHelperForm('pwmSaveSettings', $values, [
            'legend' => ['title' => $this->l('Ajustes'), 'icon' => 'icon-cogs'],
            'input' => [
                [
                    'type' => 'text',
                    'label' => $this->l('Periodo de reserva'),
                    'desc' => $this->l('Se le dice al cliente en el checkout. Pon 0 para no mostrarlo.'),
                    'name' => self::RESERVATION_DAYS,
                    'suffix' => $this->l('días'),
                    'class' => 'fixed-width-sm',
                ],
                [
                    'type' => 'textarea',
                    'label' => $this->l('Información para el cliente'),
                    'name' => self::CUSTOM_TEXT,
                    'desc' => $this->l('Sale en el checkout y en la confirmación del pedido. Por ejemplo, cuánto tarda la transferencia o cuándo sale el envío. Déjalo vacío para no mostrar nada.'),
                    'lang' => true,
                    'rows' => 4,
                    'col' => 6,
                ],
                $this->switchField(
                    self::FLAG_DISPLAY_PAYMENT_INVITE,
                    $this->l('Datos del banco en la confirmación del pedido'),
                    $this->l('Si lo desactivas, el cliente solo recibe los datos por correo.')
                ),
            ],
            'submit' => ['title' => $this->l('Guardar')],
        ]);
    }

    protected function renderAccountForm(PswirepaymentmultiAccount $account)
    {
        $isNew = !$account->id;
        $values = [
            'pwm_id' => (int) $account->id,
            'bank_name' => (string) $account->bank_name,
            'bank_logo' => '',
            'remove_logo' => 0,
            'owner' => (string) $account->owner,
            'iban' => trim(chunk_split((string) $account->iban, 4, ' ')),
            'bic' => (string) $account->bic,
            'details' => (string) $account->details,
            'address' => (string) $account->address,
            'active' => $isNew && !Tools::isSubmit('pwmSaveAccount') ? 1 : (int) $account->active,
        ];

        $logo = PswirepaymentmultiAccount::logoExists($account->bank_logo)
            ? '<img src="' . Tools::safeOutput($this->context->link->getBaseLink() . 'modules/' . PswirepaymentmultiAccount::LOGO_DIR . $account->bank_logo) . '" alt="" style="max-width:200px;max-height:100px">'
            : false;

        $inputs = [
            ['type' => 'hidden', 'name' => 'pwm_id'],
            [
                'type' => 'text',
                'label' => $this->l('Nombre del banco'),
                'name' => 'bank_name',
                'required' => true,
                'col' => 4,
            ],
            [
                'type' => 'text',
                'label' => $this->l('Titular de la cuenta'),
                'name' => 'owner',
                'required' => true,
                'col' => 4,
            ],
            [
                'type' => 'text',
                'label' => 'IBAN',
                'name' => 'iban',
                'desc' => $this->l('Con o sin espacios. Se comprueban los dígitos de control.'),
                'col' => 4,
            ],
            [
                'type' => 'text',
                'label' => 'BIC / SWIFT',
                'name' => 'bic',
                'desc' => $this->l('Opcional. Útil para clientes de otros países.'),
                'col' => 2,
            ],
            [
                'type' => 'textarea',
                'label' => $this->l('Otros datos'),
                'name' => 'details',
                'desc' => $this->l('Opcional. No repitas aquí el IBAN: si estaba en este campo, pásalo al suyo para que el cliente pueda copiarlo con un botón.'),
                'rows' => 4,
                'col' => 6,
            ],
            [
                'type' => 'textarea',
                'label' => $this->l('Dirección del banco'),
                'name' => 'address',
                'desc' => $this->l('Opcional.'),
                'rows' => 3,
                'col' => 6,
            ],
            [
                'type' => 'file',
                'label' => $this->l('Logo del banco'),
                'name' => 'bank_logo',
                'display_image' => true,
                'image' => $logo,
                'desc' => $this->l('Opcional. JPG, PNG, GIF o WebP de hasta 2 MB. Tamaño recomendado: 200 x 100 px.'),
            ],
        ];
        if ($logo) {
            $inputs[] = $this->switchField('remove_logo', $this->l('Quitar el logo actual'));
        }
        $inputs[] = $this->switchField('active', $this->l('Activa'), $this->l('Solo las cuentas activas salen en el checkout.'));

        return $this->renderHelperForm('pwmSaveAccount', $values, [
            'legend' => [
                'title' => $isNew ? $this->l('Nueva cuenta bancaria') : $this->l('Editar cuenta bancaria'),
                'icon' => 'icon-bank',
            ],
            'input' => $inputs,
            'submit' => ['title' => $this->l('Guardar')],
        ], true);
    }

    protected function switchField($name, $label, $desc = '')
    {
        return [
            'type' => 'switch',
            'label' => $label,
            'desc' => $desc,
            'name' => $name,
            'is_bool' => true,
            'values' => [
                ['id' => $name . '_on', 'value' => 1, 'label' => $this->l('Sí')],
                ['id' => $name . '_off', 'value' => 0, 'label' => $this->l('No')],
            ],
        ];
    }

    protected function renderHelperForm($submit, array $values, array $form, $cancel = false)
    {
        $helper = new HelperForm();
        $helper->module = $this;
        $helper->table = $this->name;
        $helper->identifier = 'pwm_form';
        $helper->show_toolbar = false;
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->submit_action = $submit;
        // La URL ya lleva su token
        $helper->currentIndex = $this->getModuleUrl();
        $helper->show_cancel_button = $cancel;
        $helper->back_url = $this->getModuleUrl();
        $helper->tpl_vars = [
            'fields_value' => $values,
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => (int) $this->context->language->id,
        ];

        return $helper->generateForm([['form' => $form]]);
    }
}
