<?php

declare(strict_types=1);

class MaterialController
{
    public function index(): void
    {
        Auth::requireLogin();
        $idUsaha = (int) Auth::id();

        $search   = trim((string) ($_GET['q'] ?? ''));
        $category = trim((string) ($_GET['kategori'] ?? ''));
        $status   = trim((string) ($_GET['status'] ?? ''));

        $materials = Material::allByBusiness($idUsaha, $search, $category, $status);

        view('materials/index', [
            'title'      => 'Bahan Baku',
            'active'     => 'materials',
            'materials'  => $materials,
            'search'     => $search,
            'category'   => $category,
            'status'     => $status,
            'categories' => defined('CATEGORIES') ? CATEGORIES : [],
            'action'     => [
                'label' => '+ Tambah Bahan Baku',
                'href'  => '/materials/create',
            ],
        ]);
    }

    public function create(): void
    {
        Auth::requireLogin();
        $idUsaha = (int) Auth::id();
        $suppliers = Supplier::allByBusiness($idUsaha, '', 'aktif');

        view('materials/form', [
            'title'      => 'Tambah Bahan Baku',
            'active'     => 'materials',
            'material'   => null,
            'suppliers'  => $suppliers,
            'categories' => defined('CATEGORIES') ? CATEGORIES : [],
            'mode'       => 'create',
        ]);
    }

    public function store(): void
    {
        Auth::requireLogin();
        $idUsaha = (int) Auth::id();

        [$data, $error] = $this->validatedInput($idUsaha);
        if ($error !== null) {
            flash('error', $error);
            redirect('/materials/create');
        }

        [$fotoFile, $fotoErr] = Upload::image('foto_bahan');
        if ($fotoErr !== null) {
            flash('error', $fotoErr);
            redirect('/materials/create');
        }

        [$certFile, $certErr] = Upload::certificate('dokumen_sertifikat');
        if ($certErr !== null) {
            Upload::delete('materials', $fotoFile);
            flash('error', $certErr);
            redirect('/materials/create');
        }

        $data['foto_bahan'] = $fotoFile;
        $data['dokumen_sertifikat'] = $certFile;

        $newId = Material::create($idUsaha, $data);
        flash('success', 'Bahan baku berhasil ditambahkan.');
        redirect('/materials/' . $newId);
    }

    public function foto(string $id): void
    {
        Auth::requireLogin();
        $material = Material::findForBusiness(
            $this->parsePositiveId($id) ?? 0,
            (int) Auth::id()
        );

        if (!$material || empty($material['foto_bahan'])) {
            http_response_code(404);
            echo 'Foto tidak ditemukan.';
            exit;
        }

        $path = UPLOAD_PATH . '/materials/' . basename((string) $material['foto_bahan']);
        if (!is_file($path)) {
            http_response_code(404);
            echo 'Foto tidak ditemukan.';
            exit;
        }

        header('Content-Type: ' . mime_content_type($path));
        readfile($path);
        exit;
    }

    public function show(string $id): void
    {
        Auth::requireLogin();
        $idUsaha = (int) Auth::id();
        $idBahan = $this->parsePositiveId($id);

        if ($idBahan === null) {
            flash('error', 'ID bahan baku tidak valid.');
            redirect('/materials');
        }

        $material = Material::findForBusiness($idBahan, $idUsaha);
        if (!$material) {
            flash('error', 'Data bahan baku tidak ditemukan.');
            redirect('/materials');
        }

        view('materials/show', [
            'title'     => 'Detail & Ketertelusuran Bahan Baku',
            'active'    => 'materials',
            'material'  => $material,
            'lots'      => Lot::allForMaterial($idBahan, $idUsaha),
            'suppliers' => Supplier::allByBusiness($idUsaha, '', 'aktif'),
        ]);
    }

    public function edit(string $id): void
    {
        Auth::requireLogin();
        $idUsaha = (int) Auth::id();
        $idBahan = $this->parsePositiveId($id);

        if ($idBahan === null) {
            flash('error', 'ID bahan baku tidak valid.');
            redirect('/materials');
        }

        $material = Material::findForBusiness($idBahan, $idUsaha);
        if (!$material) {
            flash('error', 'Data bahan baku tidak ditemukan.');
            redirect('/materials');
        }

        $suppliers = Supplier::allByBusiness($idUsaha);

        view('materials/form', [
            'title'      => 'Edit Bahan Baku',
            'active'     => 'materials',
            'material'   => $material,
            'suppliers'  => $suppliers,
            'categories' => defined('CATEGORIES') ? CATEGORIES : [],
            'mode'       => 'edit',
        ]);
    }

    public function update(string $id): void
    {
        Auth::requireLogin();
        $idUsaha = (int) Auth::id();
        $idBahan = $this->parsePositiveId($id);

        if ($idBahan === null) {
            flash('error', 'ID bahan baku tidak valid.');
            redirect('/materials');
        }

        $material = Material::findForBusiness($idBahan, $idUsaha);
        if (!$material) {
            flash('error', 'Data bahan baku tidak ditemukan.');
            redirect('/materials');
        }

        [$data, $error] = $this->validatedInput($idUsaha);
        if ($error !== null) {
            flash('error', $error);
            redirect('/materials/' . $idBahan . '/edit');
        }

        [$newFoto, $fotoErr] = Upload::image('foto_bahan');
        if ($fotoErr !== null) {
            flash('error', $fotoErr);
            redirect('/materials/' . $idBahan . '/edit');
        }

        [$newCert, $certErr] = Upload::certificate('dokumen_sertifikat');
        if ($certErr !== null) {
            Upload::delete('materials', $newFoto);
            flash('error', $certErr);
            redirect('/materials/' . $idBahan . '/edit');
        }

        $oldFoto = $material['foto_bahan'] ?? null;
        $oldCert = $material['dokumen_sertifikat'] ?? null;

        $data['foto_bahan'] = $newFoto ?? $oldFoto;
        $data['dokumen_sertifikat'] = $newCert ?? $oldCert;

        Material::update($idBahan, $idUsaha, $data);

        if ($newFoto !== null && $oldFoto) {
            Upload::delete('materials', (string) $oldFoto);
        }
        if ($newCert !== null && $oldCert) {
            Upload::delete('certificates', (string) $oldCert);
        }

        flash('success', 'Data bahan baku berhasil diperbarui.');
        redirect('/materials/' . $idBahan);
    }

    public function destroy(string $id): void
    {
        Auth::requireLogin();
        $idUsaha = (int) Auth::id();
        $idBahan = $this->parsePositiveId($id);

        if ($idBahan === null) {
            flash('error', 'ID bahan baku tidak valid.');
            redirect('/materials');
        }

        $material = Material::findForBusiness($idBahan, $idUsaha);
        if (!$material) {
            flash('error', 'Data bahan baku tidak ditemukan.');
            redirect('/materials');
        }

        Material::delete($idBahan, $idUsaha);

        if (!empty($material['foto_bahan'])) {
            Upload::delete('materials', (string) $material['foto_bahan']);
        }
        if (!empty($material['dokumen_sertifikat'])) {
            Upload::delete('certificates', (string) $material['dokumen_sertifikat']);
        }

        flash('success', 'Bahan baku berhasil dihapus.');
        redirect('/materials');
    }

    public function storeLot(string $id): void
    {
        Auth::requireLogin();
        $idUsaha = (int) Auth::id();
        $idBahan = $this->parsePositiveId($id);

        if ($idBahan === null) {
            flash('error', 'ID bahan baku tidak valid.');
            redirect('/materials');
        }

        $material = Material::findForBusiness($idBahan, $idUsaha);
        if (!$material) {
            flash('error', 'Data bahan baku tidak ditemukan.');
            redirect('/materials');
        }

        [$data, $error] = $this->validatedLotInput($idUsaha);
        if ($error !== null) {
            flash('error', $error);
            with_old($data);
            redirect('/materials/' . $idBahan);
        }

        $data['id_bahan'] = $idBahan;
        Lot::create($idUsaha, $data);

        flash('success', 'Lot penerimaan berhasil dicatat.');
        redirect('/materials/' . $idBahan);
    }

    public function destroyLot(string $id): void
    {
        Auth::requireLogin();
        $idUsaha = (int) Auth::id();
        $idLot = $this->parsePositiveId($id);

        if ($idLot === null) {
            flash('error', 'ID lot tidak valid.');
            redirect('/materials');
        }

        $lot = Lot::findForBusiness($idLot, $idUsaha);
        if (!$lot) {
            flash('error', 'Data lot tidak ditemukan.');
            redirect('/materials');
        }

        Lot::delete($idLot, $idUsaha);
        flash('success', 'Lot penerimaan berhasil dihapus.');
        redirect('/materials/' . (int) $lot['id_bahan']);
    }


    /**
     * @return array{0: array<string, mixed>, 1: ?string}
     */
    private function validatedInput(int $idUsaha): array
    {
        $namaBahan = trim((string) ($_POST['nama_bahan'] ?? ''));
        $kategori  = trim((string) ($_POST['kategori'] ?? ''));
        $idPemasok = $this->parsePositiveId((string) ($_POST['id_pemasok'] ?? ''));

        $asalNegara = trim((string) ($_POST['asal_negara_produsen'] ?? ''));
        $asalNegara = $asalNegara !== '' ? $asalNegara : null;

        $noSertifikat = trim((string) ($_POST['no_sertifikat_halal'] ?? ''));
        $noSertifikat = $noSertifikat !== '' ? $noSertifikat : null;

        $lembaga = trim((string) ($_POST['lembaga_penerbit'] ?? ''));
        $lembaga = $lembaga !== '' ? $lembaga : null;

        $masaBerlakuRaw = trim((string) ($_POST['masa_berlaku'] ?? ''));
        $masaBerlaku = $masaBerlakuRaw !== '' ? $masaBerlakuRaw : null;

        $catatan = trim((string) ($_POST['catatan'] ?? ''));
        $catatan = $catatan !== '' ? $catatan : null;

        if ($namaBahan === '') {
            return [[], 'Nama bahan baku wajib diisi.'];
        }

        if ($kategori === '') {
            return [[], 'Kategori bahan baku wajib dipilih.'];
        }

        if ($idPemasok === null || Supplier::findForBusiness($idPemasok, $idUsaha) === null) {
            return [[], 'Pemasok tidak valid atau bukan milik usaha Anda.'];
        }

        if ($noSertifikat !== null && $masaBerlaku === null) {
            return [[], 'Masa berlaku sertifikat halal wajib diisi jika nomor sertifikat dicantumkan.'];
        }

        if ($masaBerlaku !== null) {
            if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $masaBerlaku, $m)
                || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                return [[], 'Tanggal masa berlaku tidak valid (gunakan kalender YYYY-MM-DD yang benar).'];
            }
        }

        if ($noSertifikat === null && $masaBerlaku !== null) {
            return [[], 'Nomor sertifikat halal wajib diisi jika masa berlaku dicantumkan.'];
        }

        return [[
            'id_pemasok'           => $idPemasok,
            'nama_bahan'           => $namaBahan,
            'kategori'             => $kategori,
            'asal_negara_produsen' => $asalNegara,
            'no_sertifikat_halal'  => $noSertifikat,
            'lembaga_penerbit'     => $lembaga,
            'masa_berlaku'         => $masaBerlaku,
            'catatan'              => $catatan,
        ], null];
    }

    /**
     * @return array{0: array<string, mixed>, 1: ?string}
     */
    private function validatedLotInput(int $idUsaha): array
    {
        $noLot = trim((string) ($_POST['no_lot'] ?? ''));
        $idPemasok = $this->parsePositiveId((string) ($_POST['id_pemasok'] ?? ''));
        $tanggal = trim((string) ($_POST['tanggal_penerimaan'] ?? ''));
        $jumlahRaw = trim((string) ($_POST['jumlah'] ?? ''));
        $satuan = trim((string) ($_POST['satuan'] ?? ''));
        $noSuratJalan = trim((string) ($_POST['no_surat_jalan'] ?? ''));
        $catatan = trim((string) ($_POST['catatan'] ?? ''));

        if ($noLot === '' || mb_strlen($noLot) > 60) {
            return [[], 'Nomor lot wajib diisi (maksimal 60 karakter).'];
        }

        if ($idPemasok === null || Supplier::findForBusiness($idPemasok, $idUsaha) === null) {
            return [[], 'Pemasok tidak valid atau bukan milik usaha Anda.'];
        }

        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tanggal, $m)
            || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return [[], 'Tanggal penerimaan tidak valid (gunakan format YYYY-MM-DD).'];
        }

        if ((int) str_replace('-', '', $tanggal) > (int) date('Ymd')) {
            return [[], 'Tanggal penerimaan tidak boleh di masa depan.'];
        }

        if ($jumlahRaw === '' || !is_numeric($jumlahRaw) || (float) $jumlahRaw <= 0) {
            return [[], 'Jumlah harus berupa angka lebih besar dari nol.'];
        }

        if ($satuan === '' || mb_strlen($satuan) > 20) {
            return [[], 'Satuan wajib diisi (maksimal 20 karakter).'];
        }

        return [[
            'id_pemasok'         => $idPemasok,
            'no_lot'             => $noLot,
            'tanggal_penerimaan' => $tanggal,
            'jumlah'             => (float) $jumlahRaw,
            'satuan'             => $satuan,
            'no_surat_jalan'     => $noSuratJalan !== '' ? $noSuratJalan : null,
            'catatan'            => $catatan !== '' ? $catatan : null,
        ], null];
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
