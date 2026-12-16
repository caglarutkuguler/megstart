<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture & Consulting Ltd.
 * @license   https://opensource.org/licenses/MIT MIT License
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * HTTPS POST to megventure.com with certificate verification always on.
 * cURL when available, PHP streams otherwise. Called only after the merchant
 * connected the shop.
 */
class MtsHttp
{
    /**
     * @param string $url
     * @param array $fields form fields
     * @param int $timeout seconds
     *
     * @return array|null decoded JSON reply, null on a network error or a non-JSON body
     */
    public static function postJson($url, array $fields, $timeout)
    {
        $payload = http_build_query($fields, '', '&');
        $agent = 'megthemesettings/' . Megthemesettings::VERSION . ' PrestaShop/' . _PS_VERSION_;
        $body = false;

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => min(5, (int) $timeout),
                CURLOPT_TIMEOUT => (int) $timeout,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_USERAGENT => $agent,
                CURLOPT_HTTPHEADER => ['Accept: application/json'],
            ]);
            $body = curl_exec($ch);
            curl_close($ch);
        } else {
            $context = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => "Content-Type: application/x-www-form-urlencoded\r\nAccept: application/json\r\n",
                    'content' => $payload,
                    'timeout' => (int) $timeout,
                    'ignore_errors' => true,
                    'follow_location' => 0,
                    'user_agent' => $agent,
                ],
                'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
            ]);
            $body = @file_get_contents($url, false, $context);
        }
        if ($body === false || $body === '') {
            return null;
        }
        $data = json_decode((string) $body, true);

        return is_array($data) ? $data : null;
    }
}
