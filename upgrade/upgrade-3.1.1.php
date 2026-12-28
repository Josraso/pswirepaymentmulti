<?php
/**
 * 3.1.1: cambia el CSS del checkout; se vacía la caché de CSS y plantillas para que se vea ya.
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_3_1_1($module)
{
    Media::clearCache();
    Tools::clearSmartyCache();

    return true;
}
