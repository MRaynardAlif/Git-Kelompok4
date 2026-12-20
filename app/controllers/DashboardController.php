<?php

declare(strict_types=1);

class DashboardController
{
    private const EXPIRING_SOON_DAYS = 90;

    public function index(): void
    {
        Auth::requireLogin();
        $idUsaha = (int) Auth::id();

        $businessProfile = User::findById($idUsaha) ?? (Auth::user() ?? []);
        $businessName    = trim((string) ($businessProfile['nama_usaha'] ?? ''));
        if ($businessName === '') {
            $businessName = 'Usaha #' . $idUsaha;
        }

        $supplierSummary = Dashboard::supplierSummary($idUsaha);
        $readiness       = Checklist::readinessByBusiness($idUsaha);
        $criterionScores = Checklist::criterionScoresByBusiness($idUsaha);
        $percentage      = Checklist::extractPercentage($readiness, $criterionScores);
        $coverage        = Dashboard::checklistCoverage($idUsaha);
        $answeredByCrit  = Checklist::answeredCountByCriterion($idUsaha);

        $expiringSoon = Dashboard::expiringSoon($idUsaha, self::EXPIRING_SOON_DAYS);

        $allMaterials   = Material::allByBusiness($idUsaha);

        $materialSummary = [
            'total'       => count($allMaterials),
            'halal'       => 0,
            'kedaluwarsa' => 0,
            'belum'       => 0,
        ];
        foreach ($allMaterials as $row) {
            $status = (string) ($row['status_halal'] ?? '');
            if (strcasecmp($status, 'Halal') === 0) {
                $materialSummary['halal']++;
            } elseif ($status === 'Kedaluwarsa') {
                $materialSummary['kedaluwarsa']++;
            } elseif ($status !== '') {
                $materialSummary['belum']++;
            }
        }

        $attentionItems = array_values(array_filter(
            $allMaterials,
            static function (array $row): bool {
                $status = (string) ($row['status_halal'] ?? '');
                return $status !== '' && strcasecmp($status, 'Halal') !== 0;
            }
        ));

        $attentionItems = $this->mergeAttentionItems($attentionItems, $expiringSoon);


        // Ringkasan bermasalah per kategori untuk baris di atas tabel.
        $problemByCategory = [];
        foreach ($attentionItems as $item) {
            $kategori = (string) ($item['kategori'] ?? '-');
            $problemByCategory[$kategori] = ($problemByCategory[$kategori] ?? 0) + 1;
        }
        arsort($problemByCategory);

        $chartPayload = [
            'readinessPercentage' => $percentage,
            'criteria' => array_map(static function (array $cs) use ($answeredByCrit): array {
                $skorPersen = isset($cs['skor_persen']) && is_numeric($cs['skor_persen'])
                    ? (float) $cs['skor_persen']
                    : 0.0;
                $idKriteria = (int) ($cs['id_kriteria'] ?? 0);
                $name = $cs['nama_kriteria'] ?? ('Kriteria ' . $idKriteria);

                return [
                    'id'         => $idKriteria,
                    'name'       => (string) $name,
                    'skorPersen' => $skorPersen,
                    'answered'   => (int) ($answeredByCrit[$idKriteria]['terjawab'] ?? 0),
                    'total'      => (int) ($answeredByCrit[$idKriteria]['total'] ?? 0),
                ];
            }, $criterionScores),
        ];

        view('dashboard/index', [
            'title'             => 'Dashboard',
            'active'            => 'dashboard',
            'businessName'      => $businessName,
            'materialSummary'   => $materialSummary,
            'supplierSummary'   => $supplierSummary,
            'percentage'        => $percentage,
            'coverage'          => $coverage,
            'expiringCount'     => count($expiringSoon),
            'expiringDays'      => self::EXPIRING_SOON_DAYS,
            'attentionItems'    => $attentionItems,
            'problemByCategory' => $problemByCategory,
            'chartPayload'      => $chartPayload,
            'scripts'           => [url('/assets/js/dashboard.js')],
        ]);

    }

    /**
     * Gabungkan bahan bermasalah (bukan Halal) dengan yang segera kedaluwarsa,
     * urutkan: Kedaluwarsa -> Belum Ada Sertifikat -> Segera Kedaluwarsa.
     *
     * @param array<int, array<string, mixed>> $attention
     * @param array<int, array<string, mixed>> $expiring
     * @return array<int, array<string, mixed>>
     */
    private function mergeAttentionItems(array $attention, array $expiring): array
    {
        foreach ($expiring as $row) {
            $attention[] = [
                'id_bahan'      => $row['id_bahan'] ?? null,
                'nama_bahan'    => $row['nama_bahan'] ?? null,
                'kategori'      => $row['kategori'] ?? null,
                'nama_pemasok'  => $row['nama_pemasok'] ?? null,
                'masa_berlaku'  => $row['masa_berlaku'] ?? null,
                'status_halal'  => 'Segera Kedaluwarsa',
                'masalah'       => 'Sertifikat berakhir dalam ' . self::EXPIRING_SOON_DAYS . ' hari',
            ];
        }

        $priority = [
            'Kedaluwarsa'          => 0,
            'Belum Ada Sertifikat' => 1,
            'Segera Kedaluwarsa'   => 2,
        ];

        usort($attention, static function (array $a, array $b) use ($priority): int {
            $pa = $priority[(string) ($a['status_halal'] ?? '')] ?? 3;
            $pb = $priority[(string) ($b['status_halal'] ?? '')] ?? 3;
            if ($pa !== $pb) {
                return $pa - $pb;
            }

            return strcmp((string) ($a['masa_berlaku'] ?? '9999'), (string) ($b['masa_berlaku'] ?? '9999'));
        });

        return $attention;
    }
}
