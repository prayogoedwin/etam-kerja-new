<?php

namespace App\Http\Controllers\BLK;

use App\Http\Controllers\Controller;
use App\Models\BLK\EtamBlkForm;
use App\Models\BLK\EtamBlkPelatihan;
use App\Models\BLK\EtamBlkPelatihanPeserta;
use App\Models\BLK\EtamBlkPelatihanPesertaPerusahaan;
use App\Models\BLK\EtamBlkPelatihanPetugasEksternal;
use App\Services\Blk\BlkFormAnswerService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WawancaraPetugasController extends Controller
{
    public function __construct(private BlkFormAnswerService $answers) {}

    public function pertanyaan(string $id)
    {
        $pelatihan = $this->resolvePelatihan($id);
        $form = $this->answers->formFor($pelatihan, EtamBlkForm::JENIS_WAWANCARA);

        if (! $form) {
            abort(404, 'Template wawancara belum dipilih untuk pelatihan ini.');
        }

        $form->loadMissing('pertanyaan');
        $hasilOptions = EtamBlkPelatihanPeserta::hasilWawancaraLabels();

        return view('backend.blk.wawancara-petugas.pertanyaan', compact('pelatihan', 'form', 'hasilOptions'));
    }

    public function loginForm(string $id)
    {
        $pelatihan = $this->resolvePelatihan($id);

        if ($this->petugasFromSession($pelatihan)) {
            return redirect()->route('blk.wawancara.petugas.form', ['id' => encode_url($pelatihan->id)]);
        }

        return view('backend.blk.wawancara-petugas.login', compact('pelatihan'));
    }

    public function login(Request $request, string $id)
    {
        $pelatihan = $this->resolvePelatihan($id);

        $validated = $request->validate([
            'username' => 'required|string|max:100',
            'kode_akses' => 'required|digits:6',
        ], [
            'username.required' => 'Username wajib diisi.',
            'kode_akses.required' => 'Kode akses wajib diisi.',
            'kode_akses.digits' => 'Kode akses harus 6 digit.',
        ]);

        $petugas = EtamBlkPelatihanPetugasEksternal::query()
            ->where('blk_pelatihan_id', $pelatihan->id)
            ->where('username', $validated['username'])
            ->where('kode_akses', $validated['kode_akses'])
            ->first();

        if (! $petugas) {
            return redirect()->back()
                ->withErrors(['username' => 'Username atau kode akses tidak sesuai.'])
                ->withInput();
        }

        session()->put($this->sessionKey($pelatihan->id), [
            'petugas_id' => $petugas->id,
            'nama' => $petugas->nama,
            'username' => $petugas->username,
        ]);

        return redirect()->route('blk.wawancara.petugas.form', ['id' => encode_url($pelatihan->id)]);
    }

    public function logout(string $id)
    {
        $pelatihan = $this->resolvePelatihan($id);
        session()->forget($this->sessionKey($pelatihan->id));

        return redirect()->route('blk.wawancara.petugas.login', ['id' => encode_url($pelatihan->id)]);
    }

    public function form(Request $request, string $id)
    {
        $pelatihan = $this->resolvePelatihan($id);
        $petugas = $this->requirePetugas($pelatihan);
        $form = $this->answers->formFor($pelatihan, EtamBlkForm::JENIS_WAWANCARA);

        if (! $form) {
            abort(404, 'Template wawancara belum dipilih untuk pelatihan ini.');
        }

        $eligible = $this->eligiblePeserta($pelatihan);
        $selesai = $this->selesaiPeserta($pelatihan);

        $selectedId = (int) $request->query('peserta_id', old('peserta_id', 0));
        $peserta = null;
        $rows = collect();

        if ($selectedId > 0) {
            $peserta = $eligible->firstWhere('id', $selectedId);
            if (! $peserta) {
                return redirect()
                    ->route('blk.wawancara.petugas.form', ['id' => encode_url($pelatihan->id)])
                    ->withErrors(['peserta_id' => 'Peserta tidak valid atau sudah dinilai.']);
            }

            $keys = $this->answers->participantKeys($pelatihan, (int) $peserta->id);
            if ($this->answers->isSubmitted($pelatihan, EtamBlkForm::JENIS_WAWANCARA, $keys)) {
                return redirect()
                    ->route('blk.wawancara.petugas.form', ['id' => encode_url($pelatihan->id)])
                    ->withErrors(['peserta_id' => 'Peserta sudah memiliki nilai wawancara.']);
            }

            $rows = $this->answers->ensureSnapshot($pelatihan, EtamBlkForm::JENIS_WAWANCARA, $keys);
        }

        $hasilOptions = EtamBlkPelatihanPeserta::hasilWawancaraLabels();

        return view('backend.blk.wawancara-petugas.form', compact(
            'pelatihan',
            'petugas',
            'form',
            'eligible',
            'selesai',
            'peserta',
            'rows',
            'hasilOptions'
        ));
    }

    public function store(Request $request, string $id)
    {
        $pelatihan = $this->resolvePelatihan($id);
        $petugas = $this->requirePetugas($pelatihan);
        $form = $this->answers->formFor($pelatihan, EtamBlkForm::JENIS_WAWANCARA);

        if (! $form) {
            abort(404, 'Template wawancara belum dipilih untuk pelatihan ini.');
        }

        $eligibleIds = $this->eligiblePeserta($pelatihan)->pluck('id')->all();

        try {
            $validated = $request->validate([
                'peserta_id' => ['required', 'integer', Rule::in($eligibleIds)],
                'hasil_wawancara' => [
                    'required',
                    Rule::in(array_keys(EtamBlkPelatihanPeserta::hasilWawancaraLabels())),
                ],
            ], [
                'peserta_id.required' => 'Pilih peserta terlebih dahulu.',
                'peserta_id.in' => 'Peserta tidak valid atau sudah dinilai.',
                'hasil_wawancara.required' => 'Hasil wawancara wajib dipilih.',
            ]);

            $pesertaId = (int) $validated['peserta_id'];
            $keys = $this->answers->participantKeys($pelatihan, $pesertaId);

            if ($this->answers->isSubmitted($pelatihan, EtamBlkForm::JENIS_WAWANCARA, $keys)) {
                throw ValidationException::withMessages([
                    'peserta_id' => 'Peserta sudah memiliki nilai wawancara.',
                ]);
            }

            $this->answers->saveAnswers(
                $pelatihan,
                EtamBlkForm::JENIS_WAWANCARA,
                $keys,
                (array) $request->input('jawaban', []),
                true
            );

            $peserta = $this->findPeserta($pelatihan, $pesertaId);
            $peserta->hasil_wawancara = $validated['hasil_wawancara'];
            $peserta->wawancara_petugas_id = $petugas->id;
            $peserta->save();
        } catch (ValidationException $e) {
            return redirect()
                ->route('blk.wawancara.petugas.form', [
                    'id' => encode_url($pelatihan->id),
                    'peserta_id' => $request->input('peserta_id'),
                ])
                ->withErrors($e->errors())
                ->withInput();
        }

        return redirect()
            ->route('blk.wawancara.petugas.form', ['id' => encode_url($pelatihan->id)])
            ->with('success', 'Nilai wawancara berhasil disimpan.');
    }

    private function resolvePelatihan(string $id): EtamBlkPelatihan
    {
        $decoded = decode_url($id);
        $pelatihanId = is_numeric($decoded) ? (int) $decoded : (int) $id;

        return EtamBlkPelatihan::query()
            ->whereNull('deleted_at')
            ->findOrFail($pelatihanId);
    }

    private function requirePetugas(EtamBlkPelatihan $pelatihan): EtamBlkPelatihanPetugasEksternal
    {
        $petugas = $this->petugasFromSession($pelatihan);
        if (! $petugas) {
            throw new HttpResponseException(
                redirect()->route('blk.wawancara.petugas.login', ['id' => encode_url($pelatihan->id)])
            );
        }

        return $petugas;
    }

    private function petugasFromSession(EtamBlkPelatihan $pelatihan): ?EtamBlkPelatihanPetugasEksternal
    {
        $payload = session()->get($this->sessionKey($pelatihan->id));
        if (! is_array($payload) || empty($payload['petugas_id'])) {
            return null;
        }

        return EtamBlkPelatihanPetugasEksternal::query()
            ->where('blk_pelatihan_id', $pelatihan->id)
            ->whereKey((int) $payload['petugas_id'])
            ->first();
    }

    private function sessionKey(int $pelatihanId): string
    {
        return 'blk_wawancara_petugas_'.$pelatihanId;
    }

    /**
     * @return Collection<int, EtamBlkPelatihanPeserta|EtamBlkPelatihanPesertaPerusahaan>
     */
    private function eligiblePeserta(EtamBlkPelatihan $pelatihan): Collection
    {
        return $this->pesertaQuery($pelatihan)
            ->whereIn('status_pendaftaran', [
                EtamBlkPelatihanPeserta::STATUS_SELEKSI,
                EtamBlkPelatihanPeserta::STATUS_DITERIMA,
            ])
            ->where(function ($q) {
                $q->whereNull('hasil_wawancara')->orWhere('hasil_wawancara', '');
            })
            ->orderBy('name')
            ->get()
            ->filter(function ($peserta) use ($pelatihan) {
                $keys = $this->answers->participantKeys($pelatihan, (int) $peserta->id);

                return ! $this->answers->isSubmitted($pelatihan, EtamBlkForm::JENIS_WAWANCARA, $keys);
            })
            ->values();
    }

    /**
     * @return Collection<int, EtamBlkPelatihanPeserta|EtamBlkPelatihanPesertaPerusahaan>
     */
    private function selesaiPeserta(EtamBlkPelatihan $pelatihan): Collection
    {
        return $this->pesertaQuery($pelatihan)
            ->whereNotNull('hasil_wawancara')
            ->where('hasil_wawancara', '!=', '')
            ->orderByDesc('updated_at')
            ->get();
    }

    private function pesertaQuery(EtamBlkPelatihan $pelatihan)
    {
        if ((int) $pelatihan->pelatihan_untuk === EtamBlkPelatihan::UNTUK_PENYEDIA) {
            return EtamBlkPelatihanPesertaPerusahaan::query()->where('blk_pelatihan_id', $pelatihan->id);
        }

        return EtamBlkPelatihanPeserta::query()->where('blk_pelatihan_id', $pelatihan->id);
    }

    private function findPeserta(EtamBlkPelatihan $pelatihan, int $pesertaId): EtamBlkPelatihanPeserta|EtamBlkPelatihanPesertaPerusahaan
    {
        if ((int) $pelatihan->pelatihan_untuk === EtamBlkPelatihan::UNTUK_PENYEDIA) {
            return EtamBlkPelatihanPesertaPerusahaan::query()
                ->where('blk_pelatihan_id', $pelatihan->id)
                ->findOrFail($pesertaId);
        }

        return EtamBlkPelatihanPeserta::query()
            ->where('blk_pelatihan_id', $pelatihan->id)
            ->findOrFail($pesertaId);
    }
}
