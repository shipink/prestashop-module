{**

 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 * that is bundled with this package in the file docs/licenses/LICENSE.txt.
 * It is also available through the world-wide-web at this URL:
 * https://opensource.org/licenses/afl-3.0.php
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to admin@shipink.io so we can send you a copy immediately.
 *
 * @author    Shipink <admin@shipink.io>
 * @copyright Since 2021 Shipink
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 *}

<div class="card">
  <h2 class="card-header">{$module_name|escape:'html':'UTF-8'}</h2>

  <div class="card-body">
    <form method="post" action="{$action_url|escape:'html':'UTF-8'}">
      <button type="submit" name="connect_shipink" class="btn btn-primary">
        {l s='Connect to Shipink' mod='shipink'}
      </button>
    </form>
  </div>
</div>

<div class="card mt-3">
  <h2 class="card-header">{l s='Return form' mod='shipink'}</h2>

  <div class="card-body">
    <p>{l s='Write [shipink_returns] in a CMS page (Design > Pages) to show Shipink\'s return form there: the buyer enters the order reference or number and the e-mail or phone used for the order, picks the items and opens a return request. Only orders Shipink shipped for this shop are found. The buyer\'s browser sends these details and any photos to Shipink (ship.ink).' mod='shipink'}</p>
    <form method="post" action="{$action_url|escape:'html':'UTF-8'}">
      <div class="form-group">
        <label for="shipink-returns-heading">{l s='Heading' mod='shipink'}</label>
        <input type="text" class="form-control" id="shipink-returns-heading" name="SHIPINK_RETURNS_HEADING" value="{$returns_heading|escape:'html':'UTF-8'}">
        <small class="form-text text-muted">{l s='Empty: "Return request" in the shop\'s language.' mod='shipink'}</small>
      </div>
      <div class="form-group">
        <label for="shipink-returns-accent">{l s='Accent color' mod='shipink'}</label>
        <input type="text" class="form-control" id="shipink-returns-accent" name="SHIPINK_RETURNS_ACCENT" value="{$returns_accent|escape:'html':'UTF-8'}" placeholder="#111827">
        <small class="form-text text-muted">{l s='#rgb or #rrggbb. Empty or invalid: #111827.' mod='shipink'}</small>
      </div>
      <button type="submit" name="save_shipink_returns" class="btn btn-primary">{l s='Save' mod='shipink'}</button>
    </form>
  </div>
</div>
