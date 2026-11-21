<?php
declare(strict_types=1);

namespace OCA\OpsSuite\Service;

use OCA\OpsSuite\Db\DocumentMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * Generates and validates S1000D Data Module Codes (DMC).
 *
 * DMC structure used in MOS:
 *   DMC-[ModelCode]-[SysDiffCode]-[SNS]-[DisassyCode]-[InfoCode][Variant]-[ItemLoc]
 *
 * Example:
 *   DMC-ALTO-A-HW-C1-001-00-913A-A
 *
 * Field mapping:
 *   ModelCode    — platform short name (default: ALTO)
 *   SysDiffCode  — always 'A' (standard configuration)
 *   SNS          — asset_code from ops_assets (e.g., HW-C1-001); falls back to ASSET-NNNN
 *   DisassyCode  — always '00' (assembly level, not disassembled)
 *   InfoCode     — S1000D Issue 7 information code (040, 410, 420, 520, 720, 913, 941...)
 *   Variant      — info_code_variant (A, B, C...) differentiates multiple DMs of same type on same asset
 *   ItemLoc      — always 'A'
 */
class DmcService {

    // S1000D Information Codes supported in MOS — per S1000D Issue 7, Chap 8.4.1.
    // 1xx (Operation) and 730 (Connect) are intentionally not used by MOS.
    public const INFO_CODES = [
        '040' => 'Description',
        '300' => 'Examinations, Tests and Checks',
        '410' => 'General Fault Description',
        '420' => 'General Fault Isolation Procedure',
        '520' => 'Remove Procedure',
        '720' => 'Install Procedure',
        '913' => 'General Maintenance Procedure',
        '941' => 'Illustrated Parts Data',
    ];

    // Maps MOS document category to the most appropriate S1000D info code
    public const CATEGORY_TO_INFO_CODE = [
        'tech_manual'    => '040',
        'sop'            => '913',
        'test_plan'      => '300',
        'drawing'        => '040',
        'spec'           => '040',
        'training'       => '040',
        'mil_std_drawing'=> '040',
        'fmea'           => '410',
        'other'          => '040',
    ];

    public function __construct(private IDBConnection $db) {}

    /**
     * Generate a DMC for a Data Module given its asset and info code.
     * If a DMC already exists for this combination, auto-increments the variant (A→B→C...).
     */
    public function generate(int $assetId, string $infoCode, string $variant = 'A', string $modelCode = 'ALTO'): string {
        $sns = $this->getAssetSns($assetId);
        $candidate = $this->buildDmc($modelCode, $sns, $infoCode, $variant);

        // Ensure uniqueness — increment variant if already taken
        $usedVariants = $this->getUsedVariants($assetId, $infoCode);
        while (in_array($variant, $usedVariants, true) && $variant !== 'Z') {
            $variant = $this->nextVariant($variant);
            $candidate = $this->buildDmc($modelCode, $sns, $infoCode, $variant);
        }

        return $candidate;
    }

    /**
     * Parse a DMC string back into its components.
     * Returns null if the string doesn't match expected format.
     */
    public function parse(string $dmc): ?array {
        // DMC-ALTO-A-HW-C1-001-00-913A-A
        if (!str_starts_with($dmc, 'DMC-')) return null;
        $parts = explode('-', substr($dmc, 4));
        if (count($parts) < 6) return null;

        $itemLoc   = array_pop($parts);
        $infoBlock = array_pop($parts);  // e.g., '913A'
        $dissCode  = array_pop($parts);  // '00'
        $modelCode = array_shift($parts);
        $sysDiff   = array_shift($parts);
        $sns       = implode('-', $parts);

        $infoCode = substr($infoBlock, 0, 3);
        $variant  = substr($infoBlock, 3) ?: 'A';

        return [
            'model_code'  => $modelCode,
            'sys_diff'    => $sysDiff,
            'sns'         => $sns,
            'diss_code'   => $dissCode,
            'info_code'   => $infoCode,
            'variant'     => $variant,
            'item_loc'    => $itemLoc,
        ];
    }

    public function infoCodeLabel(string $infoCode): string {
        return self::INFO_CODES[$infoCode] ?? $infoCode;
    }

    // ── Private ──────────────────────────────────────────────────────────────

    private function buildDmc(string $modelCode, string $sns, string $infoCode, string $variant): string {
        $modelCode = strtoupper(preg_replace('/[^A-Z0-9]/', '', $modelCode) ?: 'ALTO');
        return sprintf('DMC-%s-A-%s-00-%s%s-A', $modelCode, strtoupper($sns), $infoCode, $variant);
    }

    /**
     * SNS segment for the DMC. Uses the persisted, nullable ops_assets.asset_code column.
     * (asset_id_label is NOT a DB column — it is computed in Asset::jsonSerialize() as
     * ASSET-%04d — so we reproduce that same label as the fallback.)
     */
    private function getAssetSns(int $assetId): string {
        $qb = $this->db->getQueryBuilder();
        $qb->select('asset_code')->from('ops_assets')
           ->where($qb->expr()->eq('id', $qb->createNamedParameter($assetId, IQueryBuilder::PARAM_INT)));
        $result = $qb->executeQuery();
        $row = $result->fetch();
        $result->closeCursor();

        // Sanitize: uppercase, keep only alphanumeric and hyphens
        $sns = $row ? (string)preg_replace('/[^A-Z0-9\-]/', '', strtoupper(trim((string)($row['asset_code'] ?? '')))) : '';
        if ($sns === '') {
            return sprintf('ASSET-%04d', $assetId);
        }
        return $sns;
    }

    private function getUsedVariants(int $assetId, string $infoCode): array {
        $qb = $this->db->getQueryBuilder();
        $qb->select('info_code_variant')->from('ops_documents')
           ->where($qb->expr()->eq('asset_id',   $qb->createNamedParameter($assetId)))
           ->andWhere($qb->expr()->eq('info_code', $qb->createNamedParameter($infoCode)))
           ->andWhere($qb->expr()->eq('doc_type',  $qb->createNamedParameter('data_module')));
        $result = $qb->executeQuery();
        $rows = $result->fetchAll();
        $result->closeCursor();
        return array_column($rows, 'info_code_variant');
    }

    private function nextVariant(string $v): string {
        return chr(ord($v) + 1);
    }
}
