<?php
defined('_JEXEC') or die;

use Joomla\CMS\Factory;

class ModCtcInvoiceninjaInvoicesHelper
{
    protected static function httpRequest($method, $url, array $headers = [], array $query = [], $timeout = 15)
    {
        if (!empty($query)) {
            $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($query);
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => $timeout,
        ]);
        $body   = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err    = curl_error($ch);
        curl_close($ch);

        if ($err) {
            throw new \RuntimeException('HTTP error: ' . $err);
        }
        if ($status < 200 || $status >= 300) {
            throw new \RuntimeException('HTTP ' . $status . ' -> ' . $body);
        }

        $json = json_decode($body, true);
        if (!is_array($json)) {
            throw new \RuntimeException('Invalid JSON');
        }
        return $json;
    }

    protected static function resolveClientId($params, $user, $headers, $apiBase)
    {
        $email = trim((string)$user->email);
        if ($email === '') {
            return '';
        }

        $clients = self::httpRequest('GET', $apiBase . '/api/v1/clients', $headers, [
            'filter[email]' => $email
        ]);
        if (empty($clients['data'])) {
            return '';
        }

        $client = $clients['data'][0];

        foreach (($client['contacts'] ?? []) as $c) {
            if (strcasecmp((string)($c['email'] ?? ''), $email) === 0 && empty($c['is_deleted'])) {
                return (string)($client['id'] ?? '');
            }
        }

        return '';
    }

    public static function getInvoices($params, $user)
    {
        $apiBase  = rtrim((string)$params->get('api_base'), '/');
        $apiToken = (string)$params->get('api_token');
        $perPage  = max(1, (int)$params->get('per_page', 50));
        $hideZero = (int)$params->get('hide_zero_balance', 1) === 1;
        $cacheTtl = (int)$params->get('cache_ttl', 60);

        if (empty($apiBase) || empty($apiToken)) {
            throw new \RuntimeException('Missing API settings.');
        }

        $headers = [
            'X-Requested-With: XMLHttpRequest',
            'Accept: application/json',
            'X-API-TOKEN: ' . $apiToken,
        ];

        $clientId = self::resolveClientId($params, $user, $headers, $apiBase);
        if ($clientId === '') {
            return [];
        }

        $query = [
            'client_id' => $clientId,
            'per_page'  => $perPage,
            'sort'      => 'date|desc'
        ];

        $cache = Factory::getCache('mod_ctc_invoiceninja_invoices', '');
        $cache->setCaching($cacheTtl > 0);
        $cache->setLifeTime($cacheTtl);

        $cacheKey = 'inv_' . md5(json_encode([
            'u' => (int)$user->id,
            'c' => $clientId,
            'q' => $query,
            'z' => $hideZero,
            'b' => $apiBase,
        ]));

        $fetch = function () use ($apiBase, $headers, $query, $hideZero) {
            $invoices = self::httpRequest('GET', $apiBase . '/api/v1/invoices', $headers, $query);
            $rows = $invoices['data'] ?? [];

            if ($hideZero) {
                $rows = array_values(array_filter($rows, function ($inv) {
                    $bal = (float)($inv['balance'] ?? 0);
                    return $bal > 0.0001;
                }));
            }
            return $rows;
        };

        $rows = $cacheTtl > 0 ? $cache->get($cacheKey) : null;
        if (!is_array($rows)) {
            $rows = $fetch();
            if ($cacheTtl > 0) {
                $cache->store($rows, $cacheKey);
            }
        }

        return $rows;
    }
}
