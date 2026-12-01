<?php

namespace App\Http\Controllers\Api\Integrasi;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserPenyedia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

class PerusahaanController extends Controller
{
    public function register(Request $request)
    {
        $idIntegration = $request->attributes->get('id_integration');

        $validator = Validator::make($request->all(), [
            'nama_perusahaan' => 'required|string|max:200',
            'nib' => 'required|string|max:50',
            'sektor_id' => 'required|integer',
            'kabkota_id' => 'required|integer',
            'kecamatan_id' => 'required|integer',
            'alamat' => 'required|string|max:255',
            'kodepos' => 'required|string|max:5',
            'telpon' => 'required|string|max:20',
            'jabatan_pic' => 'required|string|max:100',
            'email' => 'required|email|max:255',
            'password' => 'required|string|min:6',
            'whatsapp' => 'required|string|max:15',
            'website' => 'nullable|string|max:200',
            'deskripsi' => 'nullable|string|max:2000',
            'jenis_perusahaan' => 'nullable|integer|in:0,1',
            'nomor_sip3mi' => 'nullable|string|max:100',
            'luar_negri' => 'nullable|integer|in:0,1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
                'data' => null,
            ], 422);
        }

        if (User::where('email', $request->email)->whereNull('deleted_at')->exists()) {
            return response()->json([
                'status' => false,
                'message' => 'Email sudah terdaftar',
                'data' => null,
            ], 409);
        }

        if (User::where('whatsapp', $request->whatsapp)->exists()) {
            return response()->json([
                'status' => false,
                'message' => 'WhatsApp sudah terdaftar',
                'data' => null,
            ], 409);
        }

        if (UserPenyedia::where('nib', $request->nib)->whereNull('deleted_at')->exists()) {
            return response()->json([
                'status' => false,
                'message' => 'NIB sudah terdaftar',
                'data' => null,
            ], 409);
        }

        DB::beginTransaction();
        try {
            $user = User::create([
                'name' => $request->nama_perusahaan,
                'email' => $request->email,
                'whatsapp' => $request->whatsapp,
                'password' => $request->password,
                'is_finished' => 1,
            ]);

            $role = Role::where('name', 'penyedia-kerja')->first();
            if ($role) {
                $user->assignRole($role);
            }

            $penyedia = UserPenyedia::create([
                'user_id' => $user->id,
                'name' => $request->nama_perusahaan,
                'luar_negri' => (int) ($request->input('luar_negri', 0)),
                'deskripsi' => $request->deskripsi,
                'jenis_perusahaan' => (int) ($request->input('jenis_perusahaan', 0)),
                'nomor_sip3mi' => $request->nomor_sip3mi,
                'nib' => $request->nib,
                'id_sektor' => $request->sektor_id,
                'id_provinsi' => 64,
                'id_kota' => $request->kabkota_id,
                'id_kecamatan' => $request->kecamatan_id,
                'alamat' => $request->alamat,
                'kodepos' => $request->kodepos,
                'telpon' => $request->telpon,
                'jabatan' => $request->jabatan_pic,
                'website' => $request->website,
                'status_id' => 1,
                'foto' => null,
                'shared_by_id' => null,
                'posted_by' => $user->id,
                'id_integration' => $idIntegration,
            ]);

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Berhasil register perusahaan',
                'data' => [
                    'id' => $penyedia->id,
                    'user_id' => $user->id,
                    'nama_perusahaan' => $penyedia->name,
                    'nib' => $penyedia->nib,
                    'email' => $user->email,
                    'whatsapp' => $user->whatsapp,
                    'id_integration' => $idIntegration,
                ],
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('API register perusahaan: '.$e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Gagal register perusahaan',
                'data' => null,
            ], 500);
        }
    }
}
