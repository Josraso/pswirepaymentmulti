{**
 * Listado de cuentas en la configuración del módulo.
 *
 * @author josra
 *}
<form method="post" action="{$pwm_url|escape:'html':'UTF-8' nofilter}">
  <div class="panel">
    <div class="panel-heading">
      <i class="icon-bank"></i> {l s='Cuentas bancarias' mod='pswirepaymentmulti'}
      <span class="badge">{$pwm_accounts|count}</span>
    </div>

    {if $pwm_wirepayment_active}
      <div class="alert alert-warning">{l s='El módulo de transferencia de PrestaShop (ps_wirepayment) también está activo: el cliente verá dos formas de pago por transferencia. Desactívalo si solo quieres esta.' mod='pswirepaymentmulti'}</div>
    {/if}

    {if $pwm_accounts}
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>{l s='Orden' mod='pswirepaymentmulti'}</th>
              <th>{l s='Logo' mod='pswirepaymentmulti'}</th>
              <th>{l s='Banco' mod='pswirepaymentmulti'}</th>
              <th>{l s='Titular' mod='pswirepaymentmulti'}</th>
              <th>IBAN</th>
              <th class="text-center">{l s='Activa' mod='pswirepaymentmulti'}</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            {foreach from=$pwm_accounts item=account name=pwm}
              <tr>
                <td>
                  <div class="btn-group">
                    <button type="submit" class="btn btn-default btn-xs" name="pwmAccountAction" value="up:{$account.id}" title="{l s='Subir' mod='pswirepaymentmulti'}"{if $smarty.foreach.pwm.first} disabled="disabled"{/if}><i class="icon-chevron-up"></i></button>
                    <button type="submit" class="btn btn-default btn-xs" name="pwmAccountAction" value="down:{$account.id}" title="{l s='Bajar' mod='pswirepaymentmulti'}"{if $smarty.foreach.pwm.last} disabled="disabled"{/if}><i class="icon-chevron-down"></i></button>
                  </div>
                </td>
                <td>{if $account.bank_logo}<img src="{$account.bank_logo|escape:'html':'UTF-8' nofilter}" alt="" style="max-width:100px;max-height:50px">{else}-{/if}</td>
                <td>{$account.bank_name|escape:'html':'UTF-8' nofilter}</td>
                <td>{$account.owner|escape:'html':'UTF-8' nofilter}</td>
                <td>{if $account.iban}{$account.iban|escape:'html':'UTF-8' nofilter}{else}<span class="text-muted">{l s='Sin rellenar: edita la cuenta y pasa el IBAN a su campo' mod='pswirepaymentmulti'}</span>{/if}</td>
                <td class="text-center">
                  <button type="submit" class="list-action-enable {if $account.active}action-enabled{else}action-disabled{/if}" style="border:0;background:none" name="pwmAccountAction" value="toggle:{$account.id}" title="{if $account.active}{l s='Desactivar' mod='pswirepaymentmulti'}{else}{l s='Activar' mod='pswirepaymentmulti'}{/if}"><i class="{if $account.active}icon-check{else}icon-remove{/if}"></i></button>
                </td>
                <td class="text-right">
                  <div class="btn-group">
                    <a class="btn btn-default" href="{$account.edit_url|escape:'html':'UTF-8' nofilter}"><i class="icon-pencil"></i> {l s='Editar' mod='pswirepaymentmulti'}</a>
                    <button type="submit" class="btn btn-default" name="pwmAccountAction" value="delete:{$account.id}" onclick="return confirm('{l s='¿Borrar esta cuenta? Los pedidos que la usaron conservan sus datos.' mod='pswirepaymentmulti' js=1}');"><i class="icon-trash"></i> {l s='Borrar' mod='pswirepaymentmulti'}</button>
                  </div>
                </td>
              </tr>
            {/foreach}
          </tbody>
        </table>
      </div>
    {else}
      <div class="alert alert-info">{l s='Todavía no hay cuentas. Mientras no haya una activa, la transferencia no sale en el checkout.' mod='pswirepaymentmulti'}</div>
    {/if}

    <div class="panel-footer">
      <a class="btn btn-default pull-right" href="{$pwm_add_url|escape:'html':'UTF-8' nofilter}"><i class="process-icon-new"></i> {l s='Añadir cuenta' mod='pswirepaymentmulti'}</a>
    </div>
  </div>
</form>
