{**
 * Datos para hacer la transferencia, en la confirmación del pedido.
 *
 * @author josra
 *}
{capture name=pwm_copy}{l s='Copiar' mod='pswirepaymentmulti'}{/capture}
{capture name=pwm_copied}{l s='Copiado' mod='pswirepaymentmulti'}{/capture}
<div class="pwm-return">
  <p>{l s='Para terminar, haz la transferencia con estos datos:' mod='pswirepaymentmulti'}</p>

  <div class="pwm-box">
    {if $pwm_account.bank_logo}<img class="pwm-logo" src="{$pwm_account.bank_logo|escape:'html':'UTF-8' nofilter}" alt="">{/if}
    <p class="pwm-bank">{$pwm_account.bank_name|escape:'html':'UTF-8' nofilter}</p>

    <dl class="pwm-data">
      <dt>{l s='Importe' mod='pswirepaymentmulti'}</dt>
      <dd>{$pwm_total|escape:'html':'UTF-8' nofilter}
        <button type="button" class="pwm-copy" data-pwm-copy="{$pwm_amount_raw|escape:'html':'UTF-8' nofilter}" data-pwm-copied="{$smarty.capture.pwm_copied|strip_tags nofilter}" aria-label="{$smarty.capture.pwm_copy nofilter}: {l s='Importe' mod='pswirepaymentmulti'}">{$smarty.capture.pwm_copy nofilter}</button>
      </dd>
      <dt>{l s='Concepto' mod='pswirepaymentmulti'}</dt>
      <dd>{$pwm_reference|escape:'html':'UTF-8' nofilter}
        <button type="button" class="pwm-copy" data-pwm-copy="{$pwm_reference|escape:'html':'UTF-8' nofilter}" data-pwm-copied="{$smarty.capture.pwm_copied|strip_tags nofilter}" aria-label="{$smarty.capture.pwm_copy nofilter}: {l s='Concepto' mod='pswirepaymentmulti'}">{$smarty.capture.pwm_copy nofilter}</button>
      </dd>
      <dt>{l s='Titular' mod='pswirepaymentmulti'}</dt>
      <dd>{$pwm_account.owner|escape:'html':'UTF-8' nofilter}</dd>
      {if $pwm_account.iban}
        <dt>IBAN</dt>
        <dd><span class="pwm-iban">{$pwm_account.iban|escape:'html':'UTF-8' nofilter}</span>
          <button type="button" class="pwm-copy" data-pwm-copy="{$pwm_account.iban_raw|escape:'html':'UTF-8' nofilter}" data-pwm-copied="{$smarty.capture.pwm_copied|strip_tags nofilter}" aria-label="{$smarty.capture.pwm_copy nofilter}: IBAN">{$smarty.capture.pwm_copy nofilter}</button>
        </dd>
      {/if}
      {if $pwm_account.bic}
        <dt>BIC</dt>
        <dd>{$pwm_account.bic|escape:'html':'UTF-8' nofilter}</dd>
      {/if}
      {if $pwm_account.details}
        <dt>{l s='Datos de la cuenta' mod='pswirepaymentmulti'}</dt>
        <dd>{$pwm_account.details nofilter}</dd>
      {/if}
      {if $pwm_account.address}
        <dt>{l s='Dirección del banco' mod='pswirepaymentmulti'}</dt>
        <dd>{$pwm_account.address nofilter}</dd>
      {/if}
    </dl>
  </div>

  <p><strong>{l s='Pon la referencia del pedido en el concepto para que podamos localizar tu pago.' mod='pswirepaymentmulti'}</strong></p>
  <p>{l s='También te hemos enviado estos datos por correo. Prepararemos el pedido en cuanto recibamos la transferencia.' mod='pswirepaymentmulti'}</p>
  {if $pwm_custom_text}<p>{$pwm_custom_text|escape:'html':'UTF-8'|nl2br nofilter}</p>{/if}
  <p><a href="{$pwm_contact_url|escape:'html':'UTF-8' nofilter}">{l s='Si tienes cualquier duda, escríbenos.' mod='pswirepaymentmulti'}</a></p>
</div>
