<?php
/**
 * Cuenta bancaria del módulo de transferencia con varias cuentas.
 *
 * @author  josra
 * @license https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class PswirepaymentmultiAccount extends ObjectModel
{
    const TABLE = 'wirepayment_multi_accounts';

    /** Copia de los datos de la cuenta elegida en cada compra (por carrito, vale para pedidos divididos) */
    const TABLE_ORDERS = 'wirepayment_multi_orders';

    const LOGO_DIR = 'pswirepaymentmulti/views/img/banks/';

    /** @var int */
    public $id_bank_account;

    /** @var string */
    public $bank_name;

    /** @var string */
    public $bank_logo;

    /** @var string */
    public $owner;

    /** @var string */
    public $iban;

    /** @var string */
    public $bic;

    /** @var string */
    public $details;

    /** @var string */
    public $address;

    /** @var bool */
    public $active;

    /** @var int */
    public $position;

    /** @var string */
    public $date_add;

    /** @var string */
    public $date_upd;

    /**
     * @see ObjectModel::$definition
     */
    public static $definition = [
        'table' => self::TABLE,
        'primary' => 'id_bank_account',
        'fields' => [
            'bank_name' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 255],
            'bank_logo' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 255],
            'owner' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 255],
            'iban' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 34],
            'bic' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 11],
            'details' => ['type' => self::TYPE_HTML, 'validate' => 'isCleanHtml'],
            'address' => ['type' => self::TYPE_HTML, 'validate' => 'isCleanHtml'],
            'active' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'position' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'date_add' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
            'date_upd' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
        ],
    ];

    /**
     * Cuentas ordenadas por posición.
     *
     * @return array
     */
    public static function getAccounts($onlyActive = false)
    {
        $rows = Db::getInstance()->executeS(
            'SELECT * FROM `' . _DB_PREFIX_ . self::TABLE . '`'
            . ($onlyActive ? ' WHERE `active` = 1' : '')
            . ' ORDER BY `position` ASC, `id_bank_account` ASC'
        );

        return is_array($rows) ? $rows : [];
    }

    public function add($autodate = true, $nullValues = false)
    {
        if (!$this->position) {
            $this->position = 1 + (int) Db::getInstance()->getValue(
                'SELECT MAX(`position`) FROM `' . _DB_PREFIX_ . self::TABLE . '`'
            );
        }

        return parent::add($autodate, $nullValues);
    }

    public function delete()
    {
        $logo = $this->bank_logo;
        if (!parent::delete()) {
            return false;
        }
        self::deleteLogoFile($logo);

        return true;
    }

    /**
     * Sube o baja una cuenta un puesto y deja las posiciones seguidas (1, 2, 3...).
     *
     * @param int $id
     * @param int $step -1 sube, 1 baja
     */
    public static function move($id, $step)
    {
        $ids = array_map('intval', array_column(self::getAccounts(), 'id_bank_account'));
        $from = array_search((int) $id, $ids, true);
        if ($from === false) {
            return false;
        }
        $to = $from + ($step < 0 ? -1 : 1);
        if (isset($ids[$to])) {
            $ids[$from] = $ids[$to];
            $ids[$to] = (int) $id;
        }
        $ok = true;
        foreach ($ids as $index => $idAccount) {
            $ok = Db::getInstance()->update(self::TABLE, ['position' => $index + 1], '`id_bank_account` = ' . $idAccount) && $ok;
        }

        return $ok;
    }

    /* ------------------------------------------------------------------ */
    /* Cuenta elegida en cada compra                                       */
    /* ------------------------------------------------------------------ */

    /**
     * Guarda una copia de los datos de la cuenta con la compra: si después se
     * edita o se borra la cuenta, el pedido conserva los datos que vio el cliente.
     */
    public function saveForCart($idCart)
    {
        return Db::getInstance()->insert(self::TABLE_ORDERS, [
            'id_cart' => (int) $idCart,
            'id_bank_account' => (int) $this->id,
            'bank_name' => pSQL((string) $this->bank_name),
            'bank_logo' => pSQL((string) $this->bank_logo),
            'owner' => pSQL((string) $this->owner),
            'iban' => pSQL((string) $this->iban),
            'bic' => pSQL((string) $this->bic),
            'details' => pSQL((string) $this->details, true),
            'address' => pSQL((string) $this->address, true),
            'date_add' => date('Y-m-d H:i:s'),
        ], false, true, Db::REPLACE);
    }

    /**
     * @return array fila con los datos de la cuenta, o vacío si no consta
     */
    public static function getForCart($idCart)
    {
        $row = Db::getInstance()->getRow(
            'SELECT * FROM `' . _DB_PREFIX_ . self::TABLE_ORDERS . '` WHERE `id_cart` = ' . (int) $idCart
        );

        return is_array($row) ? $row : [];
    }

    /* ------------------------------------------------------------------ */
    /* IBAN, BIC y logo                                                    */
    /* ------------------------------------------------------------------ */

    /** Quita espacios y signos y pasa a mayúsculas */
    public static function normalizeCode($value)
    {
        return Tools::strtoupper(preg_replace('/[^0-9A-Za-z]/', '', (string) $value));
    }

    /** Comprueba formato y dígitos de control (módulo 97) */
    public static function isValidIban($iban)
    {
        if (!preg_match('/^[A-Z]{2}[0-9]{2}[A-Z0-9]{11,30}$/', $iban)) {
            return false;
        }
        if (strpos($iban, 'ES') === 0 && strlen($iban) !== 24) {
            return false;
        }
        $rest = 0;
        foreach (str_split(substr($iban, 4) . substr($iban, 0, 4)) as $char) {
            $number = ctype_digit($char) ? $char : (string) (ord($char) - 55);
            foreach (str_split($number) as $digit) {
                $rest = ($rest * 10 + (int) $digit) % 97;
            }
        }

        return $rest === 1;
    }

    public static function isValidBic($bic)
    {
        return (bool) preg_match('/^[A-Z]{4}[A-Z]{2}[A-Z0-9]{2}([A-Z0-9]{3})?$/', $bic);
    }

    public static function logoExists($logo)
    {
        return $logo && basename($logo) === $logo && file_exists(_PS_MODULE_DIR_ . self::LOGO_DIR . $logo);
    }

    public static function deleteLogoFile($logo)
    {
        if (self::logoExists($logo)) {
            @unlink(_PS_MODULE_DIR_ . self::LOGO_DIR . $logo);
        }
    }
}
