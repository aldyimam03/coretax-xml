<?php

declare(strict_types=1);

namespace CoretaxXml;

/**
 * Kode negara dari sheet REF-KodeNegara, Sample Faktur PK Template v1.6.1 (DJP), apa adanya.
 * Indonesia = IDN (IND adalah India). Beberapa kode di referensi DJP berhuruf 2 (mis. MM, WS); tetap dianggap sah.
 */
final class CountryCodes
{
    private const LIST = [
        'ABW', 'AFG', 'AGO', 'AIA', 'ALA', 'ALB', 'AND', 'ARE', 'ARG', 'ARM', 'ASM', 'ATA', 'ATF',
        'ATG', 'AUS', 'AUT', 'AZE', 'BDI', 'BEL', 'BEN', 'BES', 'BFA', 'BGD', 'BGR', 'BHR', 'BHS',
        'BIH', 'BLM', 'BLR', 'BLZ', 'BMU', 'BOL', 'BRA', 'BRB', 'BRN', 'BTN', 'BVT', 'BWA', 'CAF',
        'CAN', 'CCK', 'CHE', 'CHL', 'CHN', 'CIV', 'CMR', 'COD', 'COG', 'COK', 'COL', 'COM', 'CPV',
        'CRI', 'CUB', 'CUW', 'CXR', 'CY', 'CYM', 'CZE', 'DEU', 'DJI', 'DMA', 'DNK', 'DOM', 'DZA',
        'ECU', 'EGY', 'ERI', 'ESH', 'ESP', 'EST', 'ETH', 'FIN', 'FJ', 'FLK', 'FRA', 'FRO', 'FSM',
        'GAB', 'GBR', 'GEO', 'GGY', 'GHA', 'GIB', 'GIN', 'GLP', 'GMB', 'GNB', 'GQ', 'GRC', 'GRD',
        'GRL', 'GS', 'GTM', 'GUF', 'GUM', 'GUY', 'HKG', 'HMD', 'HND', 'HRV', 'HTI', 'HUN', 'IDN',
        'IM', 'IND', 'IOT', 'IRL', 'IRN', 'IRQ', 'ISL', 'ISR', 'ITA', 'JAM', 'JE', 'JOR', 'JPN',
        'KAZ', 'KEN', 'KGZ', 'KHM', 'KI', 'KNA', 'KOR', 'KR', 'KWT', 'LAO', 'LBN', 'LBR', 'LBY',
        'LCA', 'LIE', 'LK', 'LKA', 'LSO', 'LTU', 'LUX', 'LVA', 'MAC', 'MAF', 'MAR', 'MCO', 'MDA',
        'MDG', 'MDV', 'MEX', 'MHL', 'MK', 'MLI', 'MLT', 'MM', 'MNE', 'MNG', 'MNP', 'MOZ', 'MRT',
        'MSR', 'MTQ', 'MUS', 'MWI', 'MYS', 'NAM', 'NCL', 'NER', 'NFK', 'NGA', 'NIC', 'NIU', 'NLD',
        'NOR', 'NPL', 'NRU', 'NZL', 'OMN', 'PAK', 'PAN', 'PCN', 'PER', 'PHL', 'PLW', 'PNG', 'POL',
        'PRA', 'PRI', 'PRK', 'PRT', 'PRY', 'PS', 'PYF', 'QAT', 'REU', 'RIL', 'ROM', 'ROU', 'RUS',
        'RWA', 'SAU', 'SB', 'SDN', 'SEN', 'SGP', 'SHN', 'SJM', 'SLE', 'SLV', 'SMR', 'SOM', 'SPM',
        'SRB', 'SSD', 'STP', 'SUR', 'SVK', 'SVN', 'SWE', 'SWZ', 'SXM', 'SYC', 'SYR', 'TCA', 'TCD',
        'TGO', 'THA', 'TJK', 'TKL', 'TKM', 'TLS', 'TON', 'TTO', 'TUN', 'TUR', 'TUV', 'TWN', 'TZ',
        'UGA', 'UKR', 'UMI', 'URY', 'USA', 'UZB', 'VAT', 'VCT', 'VEN', 'VGB', 'VIR', 'VNM', 'VUT',
        'WLF', 'WS', 'YEM', 'YT', 'ZAF', 'ZMB', 'ZWE',
    ];

    public static function isValid(string $code): bool
    {
        return in_array($code, self::LIST, true);
    }
}
