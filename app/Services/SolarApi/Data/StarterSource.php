<?php

declare(strict_types=1);

namespace App\Services\SolarApi\Data;

use App\Services\SolarApi\Exceptions\SolarApiException;

final readonly class StarterSource
{
    /** @param array<string,mixed> $data */
    public function __construct(public array $data) {}

    public static function fromArray(mixed $data, string $source): self
    {
        throw_if(! is_array($data) || ($data['source'] ?? null) !== $source, SolarApiException::class, 'Missing starter catalogue provenance.');
        foreach (['license', 'attribution', 'selection', 'retrieved_at', 'snapshot_sha256'] as $field) {
            throw_if(! is_string($data[$field] ?? null) || trim($data[$field]) === '', SolarApiException::class, 'Malformed starter catalogue provenance.');
        }
        foreach (['source_url', 'license_url'] as $field) {
            $value = $data[$field] ?? null;
            throw_if(! is_string($value) || ! filter_var($value, FILTER_VALIDATE_URL)
                || parse_url($value, PHP_URL_SCHEME) !== 'https' || parse_url($value, PHP_URL_USER) !== null
                || parse_url($value, PHP_URL_PASS) !== null, SolarApiException::class, 'Malformed starter catalogue source link.');
        }
        throw_if(! preg_match('/^[a-f0-9]{64}$/D', $data['snapshot_sha256'])
            || ! is_array($data['upstream_sha256'] ?? null) || $data['upstream_sha256'] === [], SolarApiException::class, 'Missing starter catalogue snapshot identity.');
        foreach ($data['upstream_sha256'] as $name => $hash) {
            throw_if(! is_string($name) || ! is_string($hash) || ! preg_match('/^[a-f0-9]{64}$/D', $hash), SolarApiException::class, 'Malformed upstream snapshot identity.');
        }

        if (array_key_exists('astrometry_evidence', $data)) {
            self::validateEvidence($data['astrometry_evidence'], $source);
        }

        return new self($data);
    }

    private static function validateEvidence(mixed $evidence, string $source): void
    {
        throw_unless(is_array($evidence), SolarApiException::class, 'Malformed coordinate-frame evidence.');
        foreach (['authority', 'dataset', 'file', 'retrieved_at'] as $field) {
            throw_if(! is_string($evidence[$field] ?? null) || trim($evidence[$field]) === '', SolarApiException::class, 'Missing coordinate-frame evidence.');
        }
        $url = $evidence['query_url'] ?? null;
        throw_if(! is_string($url) || ! filter_var($url, FILTER_VALIDATE_URL)
            || parse_url($url, PHP_URL_SCHEME) !== 'https' || parse_url($url, PHP_URL_USER) !== null
            || parse_url($url, PHP_URL_PASS) !== null
            || ! is_string($evidence['response_sha256'] ?? null) || ! preg_match('/^[a-f0-9]{64}$/D', $evidence['response_sha256'])
            || ! is_int($evidence['matched_records'] ?? null) || $evidence['matched_records'] !== ($source === 'bsc5p' ? 50 : 107)
            || ! is_array($evidence['unsupported_identifiers'] ?? null) || ! array_is_list($evidence['unsupported_identifiers']), SolarApiException::class, 'Invalid coordinate-frame evidence identity.');
        throw_if($evidence['dataset'] !== ($source === 'bsc5p' ? 'V/50/catalog' : 'openngc.data')
            || $evidence['unsupported_identifiers'] !== ($source === 'bsc5p' ? [] : ['Mel022']), SolarApiException::class, 'Unsupported coordinate-frame evidence coverage.');
    }
}
