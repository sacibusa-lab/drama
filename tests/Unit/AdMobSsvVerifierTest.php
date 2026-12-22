<?php

namespace Tests\Unit;

use App\Services\AdMobSsvVerifier;
use Illuminate\Http\Request;
use Tests\TestCase;

class AdMobSsvVerifierTest extends TestCase
{
    private function keyPairAndSignature(string $message): array
    {
        $resource = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        openssl_pkey_export($resource, $privateKey);
        $details = openssl_pkey_get_details($resource);
        openssl_sign($message, $signature, $privateKey, OPENSSL_ALGO_SHA256);

        return [$details['key'], rtrim(strtr(base64_encode($signature), '+/', '-_'), '=')];
    }

    private function verifierWithPublicKey(string $publicKey): AdMobSsvVerifier
    {
        return new class($publicKey) extends AdMobSsvVerifier {
            public function __construct(private string $pem) {}

            protected function fetchKeys(): array
            {
                return ['1234' => $this->pem];
            }
        };
    }

    private function makeRequest(string $query): Request
    {
        $request = Request::create('/api/v1/ads/admob/ssv?' . $query, 'GET');
        $request->server->set('QUERY_STRING', $query);

        return $request;
    }

    public function test_it_accepts_a_valid_admob_signature(): void
    {
        $message = 'ad_network=5450213213286189855&ad_unit=ca-app-pub-1%2F2&custom_data=%7B%22episode_id%22%3A5%7D&reward_amount=1&user_id=54';
        [$publicKey, $signature] = $this->keyPairAndSignature($message);
        $query = $message . '&signature=' . $signature . '&key_id=1234';

        $this->assertTrue($this->verifierWithPublicKey($publicKey)->verify($this->makeRequest($query)));
    }

    public function test_it_rejects_a_tampered_query_string(): void
    {
        $message = 'ad_network=5450213213286189855&custom_data=%7B%22episode_id%22%3A5%7D&user_id=54';
        [$publicKey, $signature] = $this->keyPairAndSignature($message);
        $query = str_replace('episode_id%22%3A5', 'episode_id%22%3A6', $message) . '&signature=' . $signature . '&key_id=1234';

        $this->assertFalse($this->verifierWithPublicKey($publicKey)->verify($this->makeRequest($query)));
    }

    public function test_it_rejects_missing_or_unknown_keys(): void
    {
        $message = 'ad_network=1&user_id=54';
        $request = $this->makeRequest($message . '&signature=abcd&key_id=9999');

        $this->assertFalse($this->verifierWithPublicKey('not-a-key')->verify($request));
        $this->assertFalse($this->verifierWithPublicKey('not-a-key')->verify($this->makeRequest($message)));
    }
}
