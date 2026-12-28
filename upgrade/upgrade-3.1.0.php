<?php
/**
 * 3.1.0: IBAN y BIC en campos propios, cuenta elegida guardada con cada pedido,
 * gestión de cuentas dentro de la configuración y servidor de actualizaciones.
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_3_1_0($module)
{
    return $module->ensureSchema()
        && $module->cleanOldVersion()
        && $module->registerOwnHooks()
        && $module->getUpdater()->registerHooks();
}
