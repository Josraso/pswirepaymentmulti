{**
 * Elección de cuenta en el checkout. Un solo formulario, sin JavaScript y sin etiquetas HTML5
 * (PrestaShop lo procesa con DOMDocument para añadirle el botón de envío).
 *
 * @author josra
 *}
<form class="pwm-form" method="post" action="{$pwm_action|escape:'html':'UTF-8' nofilter}">
  {if $pwm_accounts|count > 1}
    <p>{l s='Elige la cuenta en la que vas a hacer la transferencia:' mod='pswirepaymentmulti'}</p>
  {/if}

  <div class="pwm-accounts">
    {foreach from=$pwm_accounts item=account name=pwm}
      <div class="pwm-account">
        {if $pwm_accounts|count > 1}
          <input type="radio" class="pwm-radio" name="selected_bank_account" id="pwm_bank_{$account.id}" value="{$account.id}"{if $smarty.foreach.pwm.first} checked="checked"{/if}>
          <span class="pwm-frame"></span>
        {else}
          <input type="hidden" name="selected_bank_account" value="{$account.id}">
        {/if}
        <label class="pwm-head" for="pwm_bank_{$account.id}">
          {if $account.bank_logo}<img class="pwm-logo" src="{$account.bank_logo|escape:'html':'UTF-8' nofilter}" alt="">{/if}
          <strong>{$account.bank_name|escape:'html':'UTF-8' nofilter}</strong>
          {if $pwm_accounts|count > 1}<span class="pwm-chosen">{l s='Elegida' mod='pswirepaymentmulti'}</span>{/if}
        </label>
        <div class="{if $pwm_accounts|count > 1}pwm-details{else}pwm-details pwm-details-single{/if}">
          <p>{l s='Titular' mod='pswirepaymentmulti'}: {$account.owner|escape:'html':'UTF-8' nofilter}</p>
          {if $account.iban}<p>IBAN: <span class="pwm-iban">{$account.iban|escape:'html':'UTF-8' nofilter}</span></p>{/if}
          {if $account.bic}<p>BIC: {$account.bic|escape:'html':'UTF-8' nofilter}</p>{/if}
          {if $account.details}<div>{$account.details nofilter}</div>{/if}
          {if $account.address}<div>{$account.address nofilter}</div>{/if}
        </div>
      </div>
    {/foreach}
  </div>

  <p>{l s='Importe de la transferencia' mod='pswirepaymentmulti'}: <strong>{$pwm_total|escape:'html':'UTF-8' nofilter}</strong></p>
  <p>{l s='Al confirmar el pedido te daremos la referencia que tienes que poner en el concepto. También te la enviaremos por correo.' mod='pswirepaymentmulti'}</p>
  {if $pwm_reservation}<p>{$pwm_reservation nofilter}</p>{/if}
  {if $pwm_custom_text}<p>{$pwm_custom_text|escape:'html':'UTF-8'|nl2br nofilter}</p>{/if}
</form>
