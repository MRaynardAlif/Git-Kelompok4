<?php

declare(strict_types=1);

class SupplierController
{
    public function index(): void
    {
        Auth::requireLogin();
        $idUsaha = (int) Auth::id();
        $search = trim((string) ($_GET['q'] ?? ''));
        $status = (string) ($_GET['status'] ?? '');
        if (!in_array($status, ['', 'aktif', 'nonaktif'], true)) {
            $status = '';
        }

        $suppliers = Supplier::allByBusiness($idUsaha, $search, $status);
        $selectedSupplier = null;
        $linkedMaterials  = [];
        $selectedId = $this->parsePositiveId((string) ($_GET['selected'] ?? ''));
        if ($selectedId !== null) {
            $selectedSupplier = Supplier::findForBusiness($selectedId, $idUsaha);
            if ($selectedSupplier !== null) {
                $linkedMaterials = Supplier::linkedMaterials($selectedId, $idUsaha);
            }
        }

        view('suppliers/index', [
            'title'     => 'Pemasok',
            'active'    => 'suppliers',
            'suppliers'        => $suppliers,
            'selectedSupplier' => $selectedSupplier,
            'linkedMaterials'  => $linkedMaterials,
            'search'    => $search,
            'status'    => $status,
            'action' => [
                'label' => '+ Tambah Pemasok',
                'href'  => '/suppliers#detail-pemasok',
            ],
        ]);
    }

    public function store(): void
    {
        Auth::requireLogin();
        $idUsaha = (int) Auth::id();

        $data  = $this->validatedInput();
        $error = $this->validationError($data);
        if ($error !== null) {
            flash('error', $error);
            with_old($data);
            redirect('/suppliers#detail-pemasok');
        }

        Supplier::create($idUsaha, $data);
        flash('success', 'Pemasok berhasil ditambahkan.');
        redirect('/suppliers');
    }

    public function update(string $id): void
    {
        Auth::requireLogin();
        $idUsaha = (int) Auth::id();
        $idPemasok = $this->parsePositiveId($id);

        if ($idPemasok === null) {
            flash('error', 'ID pemasok tidak valid.');
            redirect('/suppliers');
        }

        $supplier = Supplier::findForBusiness($idPemasok, $idUsaha);
        if (!$supplier) {
            flash('error', 'Data pemasok tidak ditemukan.');
            redirect('/suppliers');
        }

        $data  = $this->validatedInput();
        $error = $this->validationError($data);
        if ($error !== null) {
            flash('error', $error);
            with_old($data);
            redirect('/suppliers?selected=' . $idPemasok . '#detail-pemasok');
        }

        if (!Supplier::update($idPemasok, $idUsaha, $data)) {
            flash('error', 'Data pemasok tidak ditemukan.');
            redirect('/suppliers');
        }
        flash('success', 'Data pemasok berhasil diperbarui.');
        redirect('/suppliers');
    }

    public function destroy(string $id): void
    {
        Auth::requireLogin();
        $idUsaha = (int) Auth::id();
        $idPemasok = $this->parsePositiveId($id);

        if ($idPemasok === null) {
            flash('error', 'ID pemasok tidak valid.');
            redirect('/suppliers');
        }

        $supplier = Supplier::findForBusiness($idPemasok, $idUsaha);
        if (!$supplier) {
            flash('error', 'Data pemasok tidak ditemukan.');
            redirect('/suppliers');
        }

        $materialCount = Supplier::materialCount($idPemasok, $idUsaha);
        if ($materialCount > 0) {
            flash(
                'error',
                "Pemasok \"{$supplier['nama_pemasok']}\" tidak dapat dihapus karena masih digunakan oleh {$materialCount} bahan baku."
            );
            redirect('/suppliers');
        }

        $lotCount = Lot::countForSupplier($idPemasok, $idUsaha);
        if ($lotCount > 0) {
            flash(
                'error',
                "Pemasok \"{$supplier['nama_pemasok']}\" tidak dapat dihapus karena masih memiliki {$lotCount} riwayat lot penerimaan."
            );
            redirect('/suppliers');
        }


        try {
            if (Supplier::delete($idPemasok, $idUsaha)) {
                flash('success', 'Pemasok berhasil dihapus.');
            } else {
                flash('error', 'Data pemasok tidak ditemukan.');
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                flash('error', 'Pemasok tidak dapat dihapus karena masih terhubung dengan data bahan baku.');
            } else {
                throw $e;
            }
        }

        redirect('/suppliers');
    }

    private function validationError(array $d): ?string
    {
        if ($d['nama_pemasok'] === '') {
            return 'Nama pemasok wajib diisi.';
        }

        if (!in_array($d['status'], ['aktif', 'nonaktif'], true)) {
            return 'Status pemasok tidak valid.';
        }

        $limits = [
            'nama_pemasok' => ['Nama pemasok', 150],
            'alamat'       => ['Alamat', 255],
            'kota'         => ['Kota', 80],
            'telepon'      => ['Telepon', 20],
            'email'        => ['Email', 120],
        ];
        foreach ($limits as $field => [$label, $max]) {
            if (mb_strlen($d[$field]) > $max) {
                return "{$label} maksimal {$max} karakter.";
            }
        }

        if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            return 'Format email tidak valid.';
        }
        if ($d['telepon'] !== '' && !preg_match('/^[0-9+\-\s()]+$/', $d['telepon'])) {
            return 'Format telepon tidak valid.';
        }

        return null;
    }

    private function validatedInput(): array
    {
        $status = (string) ($_POST['status'] ?? 'aktif');

        return [
            'nama_pemasok'              => trim((string) ($_POST['nama_pemasok'] ?? '')),
            'alamat'                    => trim((string) ($_POST['alamat'] ?? '')),
            'kota'                      => trim((string) ($_POST['kota'] ?? '')),
            'telepon'                   => trim((string) ($_POST['telepon'] ?? '')),
            'email'                     => trim((string) ($_POST['email'] ?? '')),
            'catatan_sertifikasi_halal' => trim((string) ($_POST['catatan_sertifikasi_halal'] ?? '')),
            'status'                    => $status,
        ];
    }

    private function parsePositiveId(string $raw): ?int
    {
        if (!ctype_digit($raw)) {
            return null;
        }
        $val = (int) $raw;
        return $val > 0 ? $val : null;
    }
}
