<?php
declare(strict_types=1);

namespace App\Services;

use Closure;
use RuntimeException;
use SimpleXMLElement;
use Throwable;

final class TraVfd
{
    private const SANDBOX = 'https://virtual.tra.go.tz/efdmsRctApi';
    private const OPERATIONS = [
        'register' => ['REGDATA', '/api/vfdRegReq', 'EFDMSRESP', null, null],
        'receipt' => ['RCT', '/api/efdmsRctInfo', 'RCTACK', 'RCTNUM', 'vfdrct'],
        'z-report' => ['ZREPORT', '/api/efdmszreport', 'ZACK', 'ZNUMBER', 'vfdzreport'],
    ];

    private string $token = '';
    private float $expires = 0;

    public function __construct(private array $config, private ?Closure $transport = null)
    {
    }

    public function submitFile(string $operation, string $input, string $output): void
    {
        $payload = @file_get_contents($input);
        if ($payload === false) {
            throw new RuntimeException('Cannot read the payload file.');
        }

        // Exclusive creation protects existing acknowledgments from being overwritten.
        $mask = umask(0077);
        try {
            $target = @fopen($output, 'xb');
        } finally {
            umask($mask);
        }
        if ($target === false) {
            throw new RuntimeException('Cannot create a new acknowledgment file.');
        }
        try {
            $ack = $this->exchange($operation, $payload);
            if (fwrite($target, $ack) !== strlen($ack) || !fflush($target)) {
                throw new RuntimeException('Acknowledgment could not be saved. Reconcile before retrying.');
            }
        } finally {
            fclose($target);
        }
    }

    public function exchange(string $operation, string $payload): string
    {
        if (!isset(self::OPERATIONS[$operation])) {
            throw new RuntimeException('Choose register, receipt, or z-report.');
        }
        [$tag, $path, $ackTag, $reference, $route] = self::OPERATIONS[$operation];
        $payload = trim($payload, " \t\r\n");
        if (str_contains($payload, '{{')) {
            throw new RuntimeException('Replace every XML template placeholder before submitting.');
        }
        if (!preg_match('//u', $payload) || !str_starts_with($payload, "<$tag>")
            || !str_ends_with($payload, "</$tag>")) {
            throw new RuntimeException("Supply a UTF-8 <$tag> block without an XML declaration.");
        }
        $node = $this->xml($payload);
        $expected = $reference === null ? '' : trim((string) $node->{$reference});
        if ($reference !== null && !preg_match('/^[0-9]+$/D', $expected)) {
            throw new RuntimeException("Supply a numeric $reference.");
        }

        $headers = [
            'Content-Type' => 'application/xml',
            'Cert-Serial' => base64_encode($this->need('CERT_SERIAL')),
        ];
        $message = $this->signedMessage($payload);
        if ($route === null) {
            $headers['Client'] = 'webapi';
        } else {
            $key = $operation === 'receipt' ? 'TRA_RECEIPT_ROUTING_KEY' : 'TRA_Z_ROUTING_KEY';
            $headers['Routing-Key'] = ($this->config[$key] ?? null) ?: $route;
            $headers['Authorization'] = 'bearer ' . $this->accessToken();
        }
        $body = $this->post($path, $headers, $message);
        $root = $this->xml($body);
        if ($root->getName() === $ackTag) {
            $ack = $root;
        } elseif ($root->getName() === 'EFDMS' && count($root->{$ackTag}) === 1) {
            $ack = $root->{$ackTag}[0];
        } else {
            throw new RuntimeException("Missing or ambiguous $ackTag acknowledgment.");
        }
        $code = count($ack->ACKCODE) === 1 ? trim((string) $ack->ACKCODE) : '';
        if ($code !== '0') {
            $label = preg_match('/^[0-9]{1,12}$/D', $code) ? $code : 'invalid';
            throw new RuntimeException("TRA did not acknowledge success (ACKCODE $label).");
        }
        if ($reference !== null) {
            $echoed = count($ack->{$reference}) === 1 ? trim((string) $ack->{$reference}) : '';
            if (!preg_match('/^[0-9]+$/D', $echoed) || ltrim($echoed, '0') !== ltrim($expected, '0')) {
                throw new RuntimeException("TRA acknowledgment does not match the submitted $reference.");
            }
        }
        return $body;
    }

    private function xml(string $body): SimpleXMLElement
    {
        if (str_starts_with($body, "\xEF\xBB\xBF")) {
            $body = substr($body, 3);
        }
        if (!preg_match('//u', $body) || str_contains($body, "\0") || stripos($body, '<!DOCTYPE') !== false) {
            throw new RuntimeException('Invalid or unsafe XML.');
        }
        $xml = @simplexml_load_string($body, SimpleXMLElement::class, LIBXML_NONET);
        if ($xml === false) {
            throw new RuntimeException('Invalid or unsafe XML.');
        }
        return $xml;
    }

    private function signedMessage(string $payload): string
    {
        $bundle = @file_get_contents($this->need('PFX_PATH'));
        if ($bundle === false || !@openssl_pkcs12_read($bundle, $cert, $this->need('PFX_PASSWORD'))) {
            throw new RuntimeException('Cannot open the certificate bundle.');
        }
        $key = openssl_pkey_get_private($cert['pkey']);
        if ($key === false || (openssl_pkey_get_details($key)['type'] ?? null) !== OPENSSL_KEYTYPE_RSA
            || !@openssl_sign($payload, $signature, $key, OPENSSL_ALGO_SHA1)) {
            throw new RuntimeException('Cannot sign the XML with the certificate RSA private key.');
        }
        return '<EFDMS>' . $payload . '<EFDMSSIGNATURE>' . base64_encode($signature)
            . '</EFDMSSIGNATURE></EFDMS>';
    }

    private function accessToken(): string
    {
        if (hrtime(true) / 1e9 < $this->expires) {
            return $this->token;
        }
        $started = hrtime(true) / 1e9;
        $body = $this->post('/vfdtoken', ['Content-Type' => 'application/x-www-form-urlencoded'], http_build_query([
            'username' => $this->need('USERNAME'),
            'password' => $this->need('PASSWORD'),
            'grant_type' => 'password',
        ]));
        $response = json_decode($body, true);
        $token = $response['access_token'] ?? null;
        $type = $response['token_type'] ?? 'bearer';
        $lifetime = filter_var($response['expires_in'] ?? null, FILTER_VALIDATE_INT);
        if (!is_string($token) || $token === '' || preg_match('/\s/', $token)
            || !is_string($type) || strtolower($type) !== 'bearer' || $lifetime <= 0) {
            throw new RuntimeException('TRA returned an invalid token response.');
        }
        $this->token = $token;
        $this->expires = $started + $lifetime;
        if (hrtime(true) / 1e9 >= $this->expires) {
            throw new RuntimeException('TRA token expired before it could be used.');
        }
        return $token;
    }

    private function need(string $name): string
    {
        $name = 'TRA_' . $name;
        $value = $this->config[$name] ?? null;
        if (!is_string($value) || $value === '') {
            throw new RuntimeException("Set $name");
        }
        return $value;
    }

    private function post(string $path, array $headers, string $body): string
    {
        $base = ($this->config['TRA_BASE_URL'] ?? null) ?: self::SANDBOX;
        $url = parse_url($base);
        if (($url['scheme'] ?? null) !== 'https' || empty($url['host'])
            || isset($url['user']) || isset($url['query']) || isset($url['fragment'])) {
            throw new RuntimeException('TRA_BASE_URL must be an approved HTTPS base URL.');
        }

        try {
            [$status, $response] = ($this->transport ?? $this->curlPost(...))(
                rtrim($base, '/') . $path, $headers, $body
            );
        } catch (Throwable) {
            throw new RuntimeException('TRA request failed. Check connectivity and delivery status.');
        }
        if ($status < 200 || $status >= 300) {
            throw new RuntimeException("TRA returned HTTP $status.");
        }
        return $response;
    }

    private function curlPost(string $url, array $headers, string $body): array
    {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => array_map(
                fn ($name, $value) => "$name: $value", array_keys($headers), array_values($headers)
            ),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        $answer = curl_exec($curl);
        if ($answer === false) {
            throw new RuntimeException('HTTPS request failed.');
        }
        return [curl_getinfo($curl, CURLINFO_RESPONSE_CODE), $answer];
    }
}
