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

// ShipinkReturnsWidget, the values of the storefront return block. Plain PHP, no PrestaShop.
// No PHP on the dev machine: the plan runs this on the shop test server over SSH.
define('_PS_VERSION_', 'test');
require dirname(__DIR__) . '/classes/ShipinkReturnsWidget.php';

$failures = 0;

function check($name, $got, $want)
{
    global $failures;

    if ($got !== $want) {
        ++$failures;
        echo 'FAIL ' . $name . ': got ' . var_export($got, true) . ', want ' . var_export($want, true) . "\n";
    }
}

check('accent #rrggbb lowercased', ShipinkReturnsWidget::accent('#0F766E'), '#0f766e');
check('accent #rgb', ShipinkReturnsWidget::accent('#abc'), '#abc');
check('accent trimmed', ShipinkReturnsWidget::accent(' #123456 '), '#123456');
foreach (array('', null, '0f766e', '#12345', '#1234567', '#ggg', 'red', '#123456;color:red') as $bad) {
    check('accent default for ' . var_export($bad, true), ShipinkReturnsWidget::accent($bad), '#111827');
}

check('shop host', ShipinkReturnsWidget::shop('https://Shop.Example.com/'), 'shop.example.com');
check('shop with path', ShipinkReturnsWidget::shop('https://130.61.93.198/prestashop/'), '130.61.93.198');
check('shop drops port', ShipinkReturnsWidget::shop('https://shop.example.com:8443/'), 'shop.example.com');
check('shop drops trailing dot', ShipinkReturnsWidget::shop('https://shop.example.com./'), 'shop.example.com');
check('shop of nothing', ShipinkReturnsWidget::shop(''), '');
check('shop of null', ShipinkReturnsWidget::shop(null), '');

check('endpoint default', ShipinkReturnsWidget::endpoint(''), 'https://ship.ink/api/prestashop/return-requests');
check('endpoint of null', ShipinkReturnsWidget::endpoint(null), 'https://ship.ink/api/prestashop/return-requests');
check('endpoint dev', ShipinkReturnsWidget::endpoint(' https://dev.ship.ink/ '), 'https://dev.ship.ink/api/prestashop/return-requests');
check('endpoint with port', ShipinkReturnsWidget::endpoint('https://localhost:3000'), 'https://localhost:3000/api/prestashop/return-requests');
foreach (array('http://dev.ship.ink', 'https://dev.ship.ink/x', 'https://dev.ship.ink?x=1', 'https://dev.ship.ink#x', 'https://u:p@dev.ship.ink', 'dev.ship.ink', 'https://') as $bad) {
    check('endpoint default for ' . $bad, ShipinkReturnsWidget::endpoint($bad), 'https://ship.ink/api/prestashop/return-requests');
}

check('reference as typed', ShipinkReturnsWidget::reference('KHWLILZLL'), 'KHWLILZLL');
check('reference trimmed, # dropped, uppercased', ShipinkReturnsWidget::reference(' #khwlilzll '), 'KHWLILZLL');
check('reference with digits and dash', ShipinkReturnsWidget::reference('ab-12'), 'AB-12');
foreach (array('', null, '12345', '#', 'AB CD', "AB'CD", 'AB;CD', str_repeat('A', 65)) as $bad) {
    check('reference refused ' . var_export($bad, true), ShipinkReturnsWidget::reference($bad), '');
}

check('email matches, any case and spaces', ShipinkReturnsWidget::contactMatches(' Buyer@Example.com ', 'buyer@example.com', array()), true);
check('other email', ShipinkReturnsWidget::contactMatches('x@example.com', 'buyer@example.com', array()), false);
check('email never matches an empty one', ShipinkReturnsWidget::contactMatches('@', '', array()), false);
check('phone matches the delivery phone', ShipinkReturnsWidget::contactMatches('0555 123 45 67', 'b@e.com', array('', '+90 555 123 45 67')), true);
check('phone matches without the leading 0', ShipinkReturnsWidget::contactMatches('5551234567', 'b@e.com', array('05551234567')), true);
check('other phone', ShipinkReturnsWidget::contactMatches('0555 123 45 68', 'b@e.com', array('05551234567')), false);
check('too few digits', ShipinkReturnsWidget::contactMatches('4567', 'b@e.com', array('4567')), false);
check('no phones', ShipinkReturnsWidget::contactMatches('05551234567', 'b@e.com', array('', null)), false);

echo $failures ? $failures . " failed\n" : "ok\n";
exit($failures ? 1 : 0);
