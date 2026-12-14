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

/**
 * The return block's order resolver: buyers know a PrestaShop order by its
 * reference, Shipink by its id. Answers {"order":"<id>"} for the reference's
 * order whose e-mail or address phone is the buyer's, else 404.
 */
class ShipinkReturnsModuleFrontController extends ModuleFrontController
{
    public function initContent()
    {
        $reference = ShipinkReturnsWidget::reference(Tools::getValue('reference'));
        $contact = (string) Tools::getValue('email', Tools::getValue('phone', ''));
        $found = 0;

        if ($reference !== '' && trim($contact) !== '') {
            $rows = Db::getInstance()->executeS(
                'SELECT o.`id_order`, c.`email`, ad.`phone` AS delivery_phone, ad.`phone_mobile` AS delivery_mobile,
                    ai.`phone` AS invoice_phone, ai.`phone_mobile` AS invoice_mobile
                FROM `' . _DB_PREFIX_ . 'orders` o
                LEFT JOIN `' . _DB_PREFIX_ . 'customer` c ON c.`id_customer` = o.`id_customer`
                LEFT JOIN `' . _DB_PREFIX_ . 'address` ad ON ad.`id_address` = o.`id_address_delivery`
                LEFT JOIN `' . _DB_PREFIX_ . 'address` ai ON ai.`id_address` = o.`id_address_invoice`
                WHERE o.`reference` = \'' . pSQL($reference) . '\'
                ORDER BY o.`id_order`'
            );
            foreach ((array) $rows as $row) {
                $phones = [$row['delivery_phone'], $row['delivery_mobile'], $row['invoice_phone'], $row['invoice_mobile']];
                if (ShipinkReturnsWidget::contactMatches($contact, $row['email'], $phones)) {
                    $found = (int) $row['id_order'];
                    break;
                }
            }
        }

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if ($found === 0) {
            http_response_code(404);
            echo '{}';
        } else {
            echo json_encode(['order' => (string) $found]);
        }
        exit;
    }
}
