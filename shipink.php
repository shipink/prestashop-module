<?php
/**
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
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class Shipink extends Module
{
    public function __construct()
    {
        require_once __DIR__ . '/classes/WebserviceSpecificManagementOrdersExtended.php';
        require_once __DIR__ . '/classes/ShipinkReturnsWidget.php';

        $this->name = 'shipink';
        $this->tab = 'shipping_logistics';
        $this->version = '1.0.8';
        $this->author = 'Shipink';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = [
            'min' => '1.7.0.0',
            'max' => '9.9.9',
        ];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = 'Shipink';
        $this->description = $this->l('Shipink centralizes your shipping process with multiple carriers and discounted deals.');
        $this->logo = 'logo.png';
    }

    public function install()
    {
        Configuration::updateValue('PS_WEBSERVICE', 1);

        return parent::install()
            && $this->registerHook('addWebserviceResources')
            && $this->registerHook('actionGetAdminOrderButtons')
            && $this->registerHook('displayAdminOrder')
            && $this->registerHook('filterCmsContent')
            && $this->createWebserviceKey();
    }

    public function uninstall()
    {
        $this->deleteWebserviceKey();
        Configuration::deleteByName('SHIPINK_RETURNS_HEADING');
        Configuration::deleteByName('SHIPINK_RETURNS_ACCENT');

        return parent::uninstall();
    }

    public function hookAddWebserviceResources($params)
    {
        return [
            'orders_extended' => [
                'description' => 'Extended orders data with detailed information',
                'specific_management' => true,
                'class' => 'WebserviceSpecificManagementOrdersExtended',
                'forbidden_method' => ['PUT', 'POST', 'DELETE'],
            ],
        ];
    }

    /**
     * "Open in Shipink" in the order page's top action bar (PrestaShop 1.7.7+).
     */
    public function hookActionGetAdminOrderButtons(array $params)
    {
        // The Bundle class was deprecated in 8.0 and removed in 9.0; the Core
        // one exists since 8.0. 1.7.7-1.7.8 only have the Bundle class.
        $buttonClass = class_exists('\PrestaShop\PrestaShop\Core\Action\ActionsBarButton')
            ? '\PrestaShop\PrestaShop\Core\Action\ActionsBarButton'
            : '\PrestaShopBundle\Controller\Admin\Sell\Order\ActionsBarButton';

        $params['actions_bar_buttons_collection']->add(
            new $buttonClass(
                'btn-secondary',
                ['href' => $this->getShipinkOrderUrl((int) $params['id_order']), 'target' => '_blank', 'rel' => 'noopener noreferrer'],
                $this->l('Open in Shipink')
            )
        );
    }

    /**
     * Same button for order pages older than 1.7.7, which have no action bar hook.
     */
    public function hookDisplayAdminOrder(array $params)
    {
        if (version_compare(_PS_VERSION_, '1.7.7.0', '>=')) {
            return '';
        }

        return '<a class="btn btn-default" href="' . htmlspecialchars($this->getShipinkOrderUrl((int) $params['id_order'])) . '" target="_blank" rel="noopener noreferrer">'
            . htmlspecialchars($this->l('Open in Shipink')) . '</a>';
    }

    /**
     * [shipink_returns] in a CMS page becomes the storefront return block
     * (the Shopify theme block / WooCommerce short code of Shipink's other plugins).
     */
    public function hookFilterCmsContent(array $params)
    {
        $cms = $params['object'];
        if (!isset($cms['content']) || strpos($cms['content'], '[shipink_returns]') === false) {
            return $params;
        }

        $block = $this->renderReturnsBlock();
        $cms['content'] = preg_replace_callback(
            '#<p[^>]*>(?:\s|&nbsp;)*\[shipink_returns\](?:\s|&nbsp;)*</p>|\[shipink_returns\]#',
            function () use ($block) {
                return $block;
            },
            $cms['content']
        );
        $params['object'] = $cms;

        return $params;
    }

    private function renderReturnsBlock()
    {
        $defaultShop = new Shop((int) Configuration::get('PS_SHOP_DEFAULT'));
        $base = defined('SHIPINK_RETURNS_BASE') ? SHIPINK_RETURNS_BASE : '';

        $this->context->smarty->assign('shipink_returns', [
            'css' => $this->_path . 'views/css/shipink-returns.css?v=' . $this->version,
            'js' => $this->_path . 'views/js/shipink-returns.js?v=' . $this->version,
            'accent' => ShipinkReturnsWidget::accent(Configuration::get('SHIPINK_RETURNS_ACCENT')),
            'endpoint' => ShipinkReturnsWidget::endpoint($base),
            // The default shop's domain: the one the Shipink account was connected with.
            'shop' => ShipinkReturnsWidget::shop('https://' . $defaultShop->domain_ssl . '/'),
            'locale' => (string) $this->context->language->iso_code,
            'heading' => (string) Configuration::get('SHIPINK_RETURNS_HEADING'),
            'resolver' => $this->context->link->getModuleLink($this->name, 'returns', [], null),
        ]);

        return $this->context->smarty->fetch($this->local_path . 'views/templates/hook/returns.tpl');
    }

    /**
     * Shipink stores the PrestaShop order id as the channel order id; with
     * action=open its orders page opens the single matching order.
     */
    private function getShipinkOrderUrl($idOrder)
    {
        return 'https://app.shipink.io/orders?' . http_build_query([
            'sales_channel_id' => 'prestashop',
            'sales_channel_order_id' => $idOrder,
            'action' => 'open',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    private function createWebserviceKey()
    {
        $existingKeyId = (int) Configuration::get('SHIPINK_WEBSERVICE_KEY_ID');
        if ($existingKeyId > 0) {
            $existingKey = new WebserviceKey($existingKeyId);
            if (Validate::isLoadedObject($existingKey)) {
                return $existingKey->key;
            }
        }

        $key = new WebserviceKey();
        $key->key = Tools::passwdGen(32, 'RANDOM');
        $key->description = 'Shipink Integration';
        $key->save();

        $resources = ['addresses', 'customers', 'orders', 'order_details', 'orders_extended', 'order_carriers', 'order_histories'];
        $methods = ['GET', 'POST', 'PUT', 'DELETE'];

        foreach ($resources as $resource) {
            foreach ($methods as $method) {
                Db::getInstance()->insert('webservice_permission', [
                    'id_webservice_account' => (int) $key->id,
                    'resource' => pSQL($resource),
                    'method' => $method,
                ]);
            }
        }

        // Credit slips are read-only: Shipink reads refunds, it never creates them.
        Db::getInstance()->insert('webservice_permission', [
            'id_webservice_account' => (int) $key->id,
            'resource' => 'order_slip',
            'method' => 'GET',
        ]);

        // Vouchers: Shipink creates one when the merchant refunds a return as a
        // coupon, and reads it back by its code. It never changes or deletes one.
        // A voucher is named in every language of the shop, so it reads those too.
        foreach ([['cart_rules', 'GET'], ['cart_rules', 'POST'], ['languages', 'GET']] as $grant) {
            Db::getInstance()->insert('webservice_permission', [
                'id_webservice_account' => (int) $key->id,
                'resource' => $grant[0],
                'method' => $grant[1],
            ]);
        }

        Configuration::updateValue('SHIPINK_WEBSERVICE_KEY_ID', (int) $key->id);

        return $key->key;
    }

    private function deleteWebserviceKey()
    {
        $id = Configuration::get('SHIPINK_WEBSERVICE_KEY_ID');
        if ($id) {
            $key = new WebserviceKey((int) $id);
            if (Validate::isLoadedObject($key)) {
                $key->delete();
            }
            Configuration::deleteByName('SHIPINK_WEBSERVICE_KEY_ID');
        }
    }

    public function getContent()
    {
        $html = '';

        if (Tools::isSubmit('connect_shipink')) {
            $token = $this->createWebserviceKey();
            if ($token) {
                $shop_url = Tools::getHttpHost(true) . __PS_BASE_URI__;
                Tools::redirect('https://app.shipink.io/callback/prestashop?token=' . $token . '&prestashop_url=' . urlencode($shop_url));
            } else {
                $html .= $this->displayError($this->l('Could not create webservice key.'));
            }
        }

        if (Tools::isSubmit('save_shipink_returns')) {
            Configuration::updateValue('SHIPINK_RETURNS_HEADING', trim((string) Tools::getValue('SHIPINK_RETURNS_HEADING')));
            Configuration::updateValue('SHIPINK_RETURNS_ACCENT', trim((string) Tools::getValue('SHIPINK_RETURNS_ACCENT')));
            $html .= $this->displayConfirmation($this->l('Return form settings saved.'));
        }

        $html .= $this->renderForm();

        return $html;
    }

    private function renderForm()
    {
        $existingKeyId = (int) Configuration::get('SHIPINK_WEBSERVICE_KEY_ID');
        $webserviceKey = '';
        if ($existingKeyId > 0) {
            $keyObj = new WebserviceKey($existingKeyId);
            if (Validate::isLoadedObject($keyObj)) {
                $webserviceKey = $keyObj->key;
            }
        }

        $this->context->smarty->assign([
            'module_name' => $this->displayName,
            'webservice_key' => $webserviceKey,
            'action_url' => Tools::safeOutput($_SERVER['REQUEST_URI']),
            'returns_heading' => (string) Configuration::get('SHIPINK_RETURNS_HEADING'),
            'returns_accent' => (string) Configuration::get('SHIPINK_RETURNS_ACCENT'),
        ]);

        return $this->context->smarty->fetch($this->local_path . 'views/templates/admin/configure.tpl');
    }
}
