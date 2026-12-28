{**
 * Cuenta elegida por el cliente, en la ficha de pedido.
 *
 * @author josra
 *}
<div class="{if $pwm_new_page}card mt-2{else}panel{/if}">
  {if $pwm_new_page}
    <div class="card-header"><h3 class="card-header-title">{l s='Transferencia bancaria' mod='pswirepaymentmulti'}</h3></div>
  {else}
    <div class="panel-heading"><i class="icon-bank"></i> {l s='Transferencia bancaria' mod='pswirepaymentmulti'}</div>
  {/if}
  <div class="{if $pwm_new_page}card-body{else}panel-body{/if}">
    {if $pwm_account}
      {if $pwm_account.bank_logo}
        <p><img src="{$pwm_account.bank_logo|escape:'html':'UTF-8' nofilter}" alt="" style="max-width:120px;max-height:60px"></p>
      {/if}
      <p><strong>{$pwm_account.bank_name|escape:'html':'UTF-8' nofilter}</strong><br>
        {l s='Titular' mod='pswirepaymentmulti'}: {$pwm_account.owner|escape:'html':'UTF-8' nofilter}
        {if $pwm_account.iban}<br>IBAN: {$pwm_account.iban|escape:'html':'UTF-8' nofilter}{/if}
        {if $pwm_account.bic}<br>BIC: {$pwm_account.bic|escape:'html':'UTF-8' nofilter}{/if}
      </p>
      {if $pwm_account.details}<div>{$pwm_account.details nofilter}</div>{/if}
    {else}
      <p class="mb-0">{l s='No consta en qué cuenta eligió pagar el cliente. Pasa si el pedido se creó desde el back-office o si la cuenta se borró antes de la versión 3.1.0.' mod='pswirepaymentmulti'}</p>
    {/if}
  </div>
</div>
