<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

/** Server-side Pi Platform API client. Never expose the server API key to the browser. */
class PiPlatformClient
{
    const API_BASE = 'https://api.minepi.com/v2';
    const MEMO_PREFIX = 'PrestaShop cart #';

    private static function request($path, $method = 'GET', $body = null, $authorization = null)
    {
        $headers = array('Accept: application/json');
        if ($authorization !== null) {
            $headers[] = 'Authorization: ' . $authorization;
        } else {
            $key = (string) Configuration::get(PiIntegration::CONFIG_API_KEY);
            if ($key === '') {
                throw new RuntimeException('The Pi Platform server API key is not configured.');
            }
            $headers[] = 'Authorization: Key ' . $key;
        }

        $curl = curl_init(self::API_BASE . $path);
        if (!$curl) {
            throw new RuntimeException('Could not initialize the Pi Platform request.');
        }
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($curl, CURLOPT_TIMEOUT, 15);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 2);
        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
            curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($body));
        }

        $responseBody = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_error($curl);
        curl_close($curl);
        if ($responseBody === false || $curlError !== '') {
            throw new RuntimeException('Pi Platform API is temporarily unavailable.');
        }
        $data = json_decode($responseBody);
        if ($status < 200 || $status >= 300 || !is_object($data)) {
            throw new RuntimeException('Pi Platform API rejected the request.');
        }
        return $data;
    }

    public static function verifyAccessToken($accessToken)
    {
        if (!is_string($accessToken) || strlen($accessToken) < 1 || strlen($accessToken) > 4096) {
            throw new RuntimeException('Invalid Pi access token.');
        }
        $user = self::request('/me', 'GET', null, 'Bearer ' . $accessToken);
        return array('username' => isset($user->username) && is_string($user->username) ? $user->username : 'Pi user');
    }

    public static function getPayment($paymentId)
    {
        self::assertPaymentId($paymentId);
        return self::request('/payments/' . rawurlencode($paymentId));
    }

    public static function assertExpectedTestnetPayment($payment, $cartId, $amount)
    {
        $expectedMemo = self::MEMO_PREFIX . (int) $cartId;
        if (!is_object($payment)
            || !isset($payment->network) || $payment->network !== 'Pi Testnet'
            || !isset($payment->direction) || $payment->direction !== 'user_to_app'
            || !isset($payment->amount) || abs((float) $payment->amount - (float) $amount) > 0.0000001
            || !isset($payment->memo) || $payment->memo !== $expectedMemo
            || !isset($payment->metadata) || !isset($payment->metadata->module) || $payment->metadata->module !== 'prestashop'
            || !isset($payment->metadata->cartId) || (int) $payment->metadata->cartId !== (int) $cartId
            || !isset($payment->status) || !empty($payment->status->cancelled) || !empty($payment->status->user_cancelled)) {
            throw new RuntimeException('Payment is not a valid Pi Testnet payment for this cart.');
        }
    }

    public static function approvePayment($paymentId)
    {
        self::assertPaymentId($paymentId);
        return self::request('/payments/' . rawurlencode($paymentId) . '/approve', 'POST');
    }

    public static function completePayment($paymentId, $txid)
    {
        self::assertPaymentId($paymentId);
        if (!is_string($txid) || !preg_match('/^[a-fA-F0-9]{64}$/', $txid)) {
            throw new RuntimeException('Invalid transaction identifier.');
        }
        $completed = self::request('/payments/' . rawurlencode($paymentId) . '/complete', 'POST', array('txid' => $txid));
        if (!isset($completed->status) || empty($completed->status->developer_completed)
            || empty($completed->status->transaction_verified) || !isset($completed->transaction->txid)
            || !hash_equals((string) $completed->transaction->txid, $txid)) {
            throw new RuntimeException('Pi Platform did not verify payment completion.');
        }
        return $completed;
    }

    private static function assertPaymentId($paymentId)
    {
        if (!is_string($paymentId) || $paymentId === '' || strlen($paymentId) > 200
            || !preg_match('/^[A-Za-z0-9_-]+$/', $paymentId)) {
            throw new RuntimeException('Invalid Pi payment identifier.');
        }
    }
}
