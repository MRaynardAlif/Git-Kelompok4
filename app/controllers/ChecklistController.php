<?php

declare(strict_types=1);

class ChecklistController
{
    public function index(): void
    {
        Auth::requireLogin();
        $idUsaha = (int) Auth::id();

        $criteria        = Checklist::formDataByBusiness($idUsaha);
        $criterionScores = Checklist::criterionScoresByBusiness($idUsaha);
        $readiness       = Checklist::readinessByBusiness($idUsaha);
        $percentage      = Checklist::extractPercentage($readiness, $criterionScores);

        view('checklist/index', [
            'title'           => 'Checklist SJH',
            'active'          => 'checklist',
            'criteria'        => $criteria,
            'criterionScores' => $criterionScores,
            'readiness'       => $readiness,
            'percentage'      => $percentage,
        ]);
    }

    public function store(): void
    {
        Auth::requireLogin();
        $idUsaha = (int) Auth::id();

        $activeKriteriaRaw = (string) ($_POST['active_kriteria'] ?? '');
        $activeKriteria    = ctype_digit($activeKriteriaRaw) ? (int) $activeKriteriaRaw : 0;
        $redirectTarget    = $activeKriteria > 0
            ? '/checklist?kriteria=' . $activeKriteria
            : '/checklist';

        $modeSimpan = strtolower(trim((string) ($_POST['mode_simpan'] ?? 'hitung')));
        if (!in_array($modeSimpan, ['draf', 'hitung'], true)) {
            $modeSimpan = 'hitung';
        }

        $rawAnswers = $_POST['jawaban'] ?? [];
        $rawNotes   = $_POST['catatan_bukti'] ?? [];

        if (!is_array($rawAnswers) || empty($rawAnswers)) {
            flash('error', 'Tidak ada jawaban checklist yang dikirim.');
            redirect($redirectTarget);
        }

        $allowedMap = [
            'ya'       => 'Ya',
            'sebagian' => 'Sebagian',
            'tidak'    => 'Tidak',
        ];
        $prepared = [];

        foreach ($rawAnswers as $qId => $ans) {
            if (!ctype_digit((string) $qId)) {
                continue;
            }
            $questionId = (int) $qId;
            $key = strtolower(trim((string) $ans));
            if ($questionId <= 0 || !isset($allowedMap[$key])) {
                continue;
            }

            $note = isset($rawNotes[$qId]) ? trim((string) $rawNotes[$qId]) : '';
            $prepared[$questionId] = [
                'jawaban'       => $allowedMap[$key],
                'catatan_bukti' => $note !== '' ? $note : null,
            ];
        }

        if (empty($prepared)) {
            flash('error', 'Pilih minimal satu jawaban valid (Ya, Sebagian, atau Tidak) sebelum menyimpan.');
            redirect($redirectTarget);
        }

        Checklist::saveAnswers($idUsaha, $prepared);

        if ($modeSimpan === 'draf') {
            flash('success', 'Draf jawaban Checklist SJH berhasil disimpan.');
        } else {
            flash('success', 'Jawaban Checklist SJH berhasil disimpan dan skor kesiapan telah dihitung.');
        }

        redirect($redirectTarget);
    }
}
