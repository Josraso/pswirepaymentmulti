<?php
/**
 * Tablas del módulo. Se puede ejecutar tantas veces como haga falta: crea lo que
 * falte (instalación, actualización y autorreparación tras subir por FTP).
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

$db = Db::getInstance();
$accounts = _DB_PREFIX_ . 'wirepayment_multi_accounts';
$orders = _DB_PREFIX_ . 'wirepayment_multi_orders';

if (!$db->execute('CREATE TABLE IF NOT EXISTS `' . $accounts . '` (
    `id_bank_account` int(11) NOT NULL AUTO_INCREMENT,
    `bank_name` varchar(255) NOT NULL,
    `bank_logo` varchar(255) DEFAULT NULL,
    `owner` varchar(255) NOT NULL,
    `iban` varchar(34) DEFAULT NULL,
    `bic` varchar(11) DEFAULT NULL,
    `details` text NOT NULL,
    `address` text NOT NULL,
    `active` tinyint(1) NOT NULL DEFAULT 1,
    `position` int(11) NOT NULL DEFAULT 0,
    `date_add` datetime NOT NULL,
    `date_upd` datetime NOT NULL,
    PRIMARY KEY (`id_bank_account`),
    KEY `active` (`active`),
    KEY `position` (`position`)
) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8')) {
    return false;
}

// Columnas nuevas en la 3.1.0
foreach (['iban' => 'varchar(34) DEFAULT NULL AFTER `owner`', 'bic' => 'varchar(11) DEFAULT NULL AFTER `iban`'] as $column => $type) {
    if (!$db->executeS('SHOW COLUMNS FROM `' . $accounts . '` LIKE \'' . $column . '\'')
        && !$db->execute('ALTER TABLE `' . $accounts . '` ADD COLUMN `' . $column . '` ' . $type)) {
        return false;
    }
}

if (!$db->execute('CREATE TABLE IF NOT EXISTS `' . $orders . '` (
    `id_cart` int(11) unsigned NOT NULL,
    `id_bank_account` int(11) NOT NULL,
    `bank_name` varchar(255) NOT NULL,
    `bank_logo` varchar(255) DEFAULT NULL,
    `owner` varchar(255) NOT NULL,
    `iban` varchar(34) DEFAULT NULL,
    `bic` varchar(11) DEFAULT NULL,
    `details` text NOT NULL,
    `address` text NOT NULL,
    `date_add` datetime NOT NULL,
    PRIMARY KEY (`id_cart`),
    KEY `id_bank_account` (`id_bank_account`)
) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8')) {
    return false;
}

// Pedidos anteriores a la 3.1.0: la cuenta estaba en un mensaje privado «BANK_ID:n»
return (bool) $db->execute('INSERT IGNORE INTO `' . $orders . '`
    (`id_cart`, `id_bank_account`, `bank_name`, `bank_logo`, `owner`, `iban`, `bic`, `details`, `address`, `date_add`)
    SELECT o.`id_cart`, a.`id_bank_account`, a.`bank_name`, a.`bank_logo`, a.`owner`, a.`iban`, a.`bic`, a.`details`, a.`address`, m.`date_add`
    FROM `' . _DB_PREFIX_ . 'message` m
    INNER JOIN `' . _DB_PREFIX_ . 'orders` o ON o.`id_order` = m.`id_order`
    INNER JOIN `' . $accounts . '` a ON a.`id_bank_account` = CAST(SUBSTRING(m.`message`, 9) AS UNSIGNED)
    WHERE m.`message` LIKE \'BANK_ID:%\'');
