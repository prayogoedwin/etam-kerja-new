<?php

namespace App\Http\Controllers;

use App\Models\LowonganAdmin;
use App\Models\Progress;
use App\Models\UserAdmin;
use App\Models\UserIntegrasi;
use Carbon\Carbon;
use Illuminate\Http\Request;  // Mengimpor DataTables
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Yajra\DataTables\Facades\DataTables;

class LowonganAdminController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {

        if ($request->ajax()) {

            $id = Auth::user()->id; // Mendapatkan ID pengguna yang sedang login
            $userAdmin = UserAdmin::where('user_id', $id)->first(); // Mencari data UserAdmin berdasarkan user_id

            // $lokers = LowonganAdmin::select('id', 'judul_lowongan', 'tanggal_start', 'tanggal_end', 'deskripsi');

            $hasLowonganIntegration = Schema::hasColumn('etam_lowongan', 'id_integration');

            $with = [
                'user:id,name,email,whatsapp',
                'user.penyedia:id,user_id,name,id_kota,id_integration',
                'progress',
                'penyedia:id,user_id,name,id_kota,id_integration',
                'penyedia.integrasi:id,username,kode_integrasi,nama_instansi,keterangan',
            ];
            if ($hasLowonganIntegration) {
                $with[] = 'integrasi:id,username,kode_integrasi,nama_instansi,keterangan';
            }

            $lokers = LowonganAdmin::with($with)
            // ->where('tipe_lowongan', 0) // lowongan umum, bukan bkk, bukan job fair
                ->whereIn('tipe_lowongan', [0, 3]) // lowongan umu, lowongan magang mandiri
                ->whereHas('progress', function ($query) {
                    // Memastikan 'progress' dengan 'modul' = 'lowongan' dan 'status_id' yang valid
                    $query->where('modul', 'lowongan')
                        ->whereIn('kode', function ($query) {
                            // Menambahkan check untuk nilai status_id yang valid
                            $query->select('status_id')->from('etam_lowongan');
                        });
                })
                ->orderBy('status_id')
                ->orderBy('id', 'desc');

            // Filter untuk admin-kabkota dan admin-kabkota-officer
            $roles = Auth::user()->roles;
            if (! empty($roles) && in_array($roles[0]['name'], ['admin-kabkota', 'admin-kabkota-officer'])) {
                $lokers->whereHas('user.penyedia', function ($query) use ($userAdmin) {
                    $query->where('id_kota', $userAdmin->kabkota_id);
                });
            }

            if ($request->filled('id_integration')) {
                if ($request->id_integration === 'none') {
                    $lokers->where(function ($q) use ($hasLowonganIntegration) {
                        if ($hasLowonganIntegration) {
                            $q->whereNull('etam_lowongan.id_integration');
                        }
                        $q->where(function ($inner) {
                            $inner->whereDoesntHave('penyedia')
                                ->orWhereHas('penyedia', function ($pq) {
                                    $pq->whereNull('id_integration');
                                });
                        });
                    });
                } else {
                    $idIntegration = $request->id_integration;
                    $lokers->where(function ($q) use ($idIntegration, $hasLowonganIntegration) {
                        $q->whereHas('penyedia', function ($pq) use ($idIntegration) {
                            $pq->where('id_integration', $idIntegration);
                        });
                        if ($hasLowonganIntegration) {
                            $q->orWhere('etam_lowongan.id_integration', $idIntegration);
                        }
                    });
                }
            }

            return DataTables::of($lokers)
                ->addIndexColumn()
                ->addColumn('integrasi_label', function ($loker) {
                    $id = $loker->id_integration
                        ?: ($loker->penyedia->id_integration ?? null);
                    $model = $loker->integrasi
                        ?: ($loker->penyedia->integrasi ?? null);

                    return UserIntegrasi::labelFor(
                        $id ? (int) $id : null,
                        $model
                    );
                })
                ->addColumn('options', function ($loker) {

                    return '
                        <a href="'.route('lowongan.pelamar', encode_url($loker->id)).'" class="btn btn-info btn-sm">Lihat Pelamar</a>
                        <button class="btn btn-warning btn-sm" onclick="showEditModal('.$loker->id.')">Lihat</button>
                    ';
                })
                ->rawColumns(['options'])  // Pastikan menambahkan ini untuk kolom options
                ->make(true);
        }

        $data['jabatans'] = getJabatan();
        $data['sektors'] = getSektor();
        $data['kabkotas'] = getKabkota();
        $data['pendidikans'] = getPendidikan();
        $data['maritals'] = getMarital();
        $data['integrasiOptions'] = UserIntegrasi::optionsForFilter();
        $data['lingkup_low'] = [
            [
                'kode' => 0,
                'name' => 'Kabupaten/Kota',
            ],
            [
                'kode' => 1,
                'name' => 'Provinsi',
            ],
            [
                'kode' => 2,
                'name' => 'Nasional',
            ],
        ];

        return view('backend.lowonganadmin.index', $data);
    }

    public function indexbkk(Request $request)
    {
        if ($request->ajax()) {
            $userId = Auth::id();
            $userAdmin = UserAdmin::where('user_id', $userId)->first();

            $lokers = LowonganAdmin::select(
                'etam_lowongan.id',
                'etam_lowongan.judul_lowongan',
                'etam_lowongan.tanggal_start',
                'etam_lowongan.tanggal_end',
                'etam_lowongan.deskripsi',
                'etam_lowongan.created_at',
                'users.name as nama_penyedia',
                'users.email as email_penyedia',
                'users.whatsapp as whatsapp_penyedia',
                'users_penyedia.name as nama_perusahaan',
                'users_penyedia.id_kota',
                'etam_progres.name as progress_name',
                'etam_progres.kode as kode_progress'
            )
                ->join('users', 'etam_lowongan.posted_by', '=', 'users.id')
                ->join('users_penyedia', 'users.id', '=', 'users_penyedia.user_id')
                ->join('etam_progres', 'etam_lowongan.status_id', '=', 'etam_progres.kode')
                // ->join('users_bkk', 'users_bkk.user_id', '=', 'users.id')
                ->where('etam_lowongan.tipe_lowongan', 2)
                ->where('etam_progres.modul', 'lowongan');

            // Filter untuk admin-kabkota dan admin-kabkota-officer
            $userRole = Auth::user()->roles->first()?->name ?? null;
            if (in_array($userRole, ['admin-kabkota', 'admin-kabkota-officer'])) {
                $lokers->where('users_penyedia.id_kota', $userAdmin->kabkota_id);
            }

            // $lokers->toSql();
            // echo json_encode($lokers->toSql());
            // die();

            return DataTables::of($lokers)
                ->addIndexColumn()
                ->addColumn('options', function ($loker) {
                    return '
                        <a href="'.route('lowongan.pelamar', encode_url($loker->id)).'"
                        class="btn btn-info btn-sm">
                        Lihat Pelamar
                        </a>
                        <button class="btn btn-warning btn-sm"
                                onclick="showEditModal('.$loker->id.')">
                                Lihat
                        </button>
                    ';
                })
                ->addColumn('tanggal_periode', function ($loker) {
                    $start = Carbon::parse($loker->tanggal_start)->format('d M Y');
                    $end = Carbon::parse($loker->tanggal_end)->format('d M Y');

                    return $start.' - '.$end;
                })
                ->editColumn('created_at', function ($loker) {
                    return Carbon::parse($loker->created_at)->format('Y M d H:i:s');
                })
                ->rawColumns(['options'])
                ->make(true);
        }

        $data = [
            'jabatans' => getJabatan(),
            'sektors' => getSektor(),
            'kabkotas' => getKabkota(),
            'pendidikans' => getPendidikan(),
            'maritals' => getMarital(),
        ];

        return view('backend.lowonganadminbkk.index', $data);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $data = LowonganAdmin::all()->findOrFail($id);

            return response()->json(['success' => true, 'data' => $data]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error: '.$e->getMessage()]);
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        try {
            // Validasi input
            // $validatedData = $request->validate([
            //     'name' => 'required|string',
            //     'description' => 'required|string',
            // ]);

            $userId = auth()->user()->id;
            $acc_by_role = Auth::user()->roles[0]['name'];

            // Cari admin berdasarkan ID
            $data = LowonganAdmin::findOrFail($id);

            $data->update([
                'status_id' => $request->status_id,
                'acc_by' => $userId,
                'acc_by_role' => $acc_by_role,
                'acc_at' => date('Y-m-d H:i:s'),
            ]);

            return response()->json(['success' => true, 'message' => 'update data berhasil']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error: '.$e->getMessage()]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
