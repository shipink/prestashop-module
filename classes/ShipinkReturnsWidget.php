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
 * The values of the storefront return block ([shipink_returns]); plain PHP, no PrestaShop calls.
 */
class ShipinkReturnsWidget
{
    const DEFAULT_ACCENT = '#111827';
    const DEFAULT_BASE = 'https://ship.ink';
    const ENDPOINT_PATH = '/api/prestashop/return-requests';

    /**
     * The accent color as a lowercase #rgb or #rrggbb; anything else is the default.
     */
    public static function accent($value)
    {
        $value = trim((string) $value);
        if (!preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $value)) {
            return self::DEFAULT_ACCENT;
        }

        return strtolower($value);
    }

    /**
     * The shop's host as tracking-ui matches it against the Shipink account:
     * lowercase, no port, no trailing dot; empty when there is none.
     */
    public static function shop($baseUrl)
    {
        $host = parse_url((string) $baseUrl, PHP_URL_HOST);
        if (!is_string($host)) {
            return '';
        }

        return rtrim(strtolower($host), '.');
    }

    /**
     * The block's lookup endpoint on the given Shipink base; ship.ink when the base
     * is not a bare https origin.
     */
    public static function endpoint($base)
    {
        $base = rtrim(trim((string) $base), '/');

        return (self::isOrigin($base) ? $base : self::DEFAULT_BASE) . self::ENDPOINT_PATH;
    }

    /**
     * An order reference as PrestaShop stores it (uppercase, no #); empty when the
     * value cannot be one.
     */
    public static function reference($value)
    {
        $value = strtoupper(ltrim(trim((string) $value), '#'));
        if (!preg_match('/^[A-Z0-9-]{1,64}$/', $value) || !preg_match('/[A-Z]/', $value)) {
            return '';
        }

        return $value;
    }

    /**
     * True when the buyer's e-mail or phone belongs to the order: the customer's
     * e-mail, or the last ten digits of one of the order's address phones.
     */
    public static function contactMatches($contact, $email, array $phones)
    {
        $contact = trim((string) $contact);
        if (strpos($contact, '@') !== false) {
            $email = strtolower(trim((string) $email));

            return $email !== '' && strtolower($contact) === $email;
        }

        $digits = preg_replace('/\D/', '', $contact);
        if (strlen($digits) < 7) {
            return false;
        }
        foreach ($phones as $phone) {
            $phoneDigits = preg_replace('/\D/', '', (string) $phone);
            if (strlen($phoneDigits) >= 7 && substr($phoneDigits, -10) === substr($digits, -10)) {
                return true;
            }
        }

        return false;
    }

    /**
     * True for https://host or https://host:port with nothing else.
     */
    private static function isOrigin($url)
    {
        $parts = parse_url($url);
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host']) || $parts['scheme'] !== 'https' || $parts['host'] === '') {
            return false;
        }

        return array_diff(array_keys($parts), array('scheme', 'host', 'port')) === array();
    }
}
