<?php

declare(strict_types=1);

namespace App\Services\SolarApi\Data;

use App\Services\SolarApi\Exceptions\SolarApiException;
use App\Support\Format;

final readonly class StarterTarget
{
    public const array FAMILIES = ['bright_star' => 'Bright stars', 'double_star' => 'Double stars', 'deep_sky' => 'Deep sky'];

    /**
     * @param  list<string>  $aliases
     * @param  list<string>  $families
     * @param  array<string,mixed>  $data
     */
    private function __construct(public string $id, public string $name, public array $aliases, public array $families,
        public string $source, public array $data, public StarterSource $provenance, public ?StarterAstrometry $astrometry) {}

    public static function fromArray(mixed $row, StarterSource $provenance): self
    {
        throw_unless(is_array($row), new SolarApiException('Malformed starter target.'));
        foreach (['id', 'name', 'source', 'object_type', 'magnitude_band'] as $field) {
            throw_if(! is_string($row[$field] ?? null) || trim($row[$field]) === '', new SolarApiException('Missing starter target identity.'));
        }
        throw_if(! preg_match('/^(bsc5p:hr[1-9][0-9]*|openngc:[A-Za-z0-9-]+)$/D', $row['id'])
            || ! str_starts_with($row['id'], $row['source'].':') || $row['source'] !== $provenance->data['source'], new SolarApiException('Inconsistent starter target identity.'));
        foreach (['families', 'aliases'] as $field) {
            throw_if(! is_array($row[$field] ?? null) || ! array_is_list($row[$field]), new SolarApiException('Malformed starter target labels.'));
            foreach ($row[$field] as $label) {
                throw_if(! is_string($label) || trim($label) === '', new SolarApiException('Malformed starter target label.'));
            }
        }
        throw_if($row['families'] === [] || array_diff($row['families'], array_keys(self::FAMILIES)) !== [], new SolarApiException('Unsupported starter target family.'));
        foreach (['ra_deg', 'dec_deg', 'magnitude', 'major_axis_arcmin', 'minor_axis_arcmin', 'separation_arcsec', 'position_angle_deg'] as $field) {
            throw_unless(array_key_exists($field, $row), new SolarApiException('Missing starter measurement field.'));
            $value = $row[$field];
            throw_if($value !== null && ((! is_int($value) && ! is_float($value)) || ! is_finite($value)), new SolarApiException('Malformed starter measurement.'));
        }
        throw_if($row['ra_deg'] === null || $row['ra_deg'] < 0 || $row['ra_deg'] >= 360
            || $row['dec_deg'] === null || abs($row['dec_deg']) > 90, new SolarApiException('Invalid starter catalogue coordinates.'));
        foreach (['major_axis_arcmin', 'minor_axis_arcmin', 'separation_arcsec', 'position_angle_deg'] as $field) {
            throw_if($row[$field] !== null && $row[$field] < 0, new SolarApiException('Invalid starter measurement range.'));
        }
        throw_if($row['position_angle_deg'] !== null && $row['position_angle_deg'] >= 360, new SolarApiException('Invalid starter position angle.'));
        foreach (['coordinate_equinox', 'coordinate_epoch', 'magnitude_flag', 'magnitude_code', 'components', 'separation_epoch'] as $field) {
            throw_if(! array_key_exists($field, $row) || ($row[$field] !== null && ! is_string($row[$field])), new SolarApiException('Malformed starter measurement context.'));
        }
        throw_if(in_array('double_star', $row['families'], true)
            && (empty($row['components']) || $row['separation_arcsec'] === null || $row['separation_arcsec'] <= 0), new SolarApiException('Missing double-star component measurement.'));
        throw_if(! is_array($row['source_data'] ?? null) || $row['source_data'] === [] || array_is_list($row['source_data']), new SolarApiException('Missing original starter catalogue row.'));
        foreach ($row['source_data'] as $key => $value) {
            throw_if(! is_string($key) || ! is_string($value), new SolarApiException('Malformed original starter catalogue value.'));
        }

        return new self($row['id'], $row['name'], $row['aliases'], $row['families'], $row['source'], $row, $provenance, StarterAstrometry::fromTarget($row, $provenance));
    }

    public function measurement(string $field, string $unit = ''): string
    {
        $value = $this->data[$field] ?? null;

        return $value === null ? __('Not reported') : trim(Format::scientific((float) $value, 6).' '.$unit);
    }
}
