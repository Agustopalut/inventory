<?php

namespace App\Http\Controllers;

use App\Models\ApprovalRequest;
use App\Models\BarangkeluarDetail;
use App\Models\BarangkeluarDetailPending;
use App\Models\BarangkeluarHeader;
use App\Models\BarangkeluarHeaderPending;
use App\Models\Barangmaster;
use App\Models\Barangmasuk;
use App\Models\BarangMasukPending;
use App\Models\History;
use App\Models\StokOpnameDetail;
use App\Models\StokOpnameDetailPending;
use App\Models\StokOpnameHeader;
use App\Models\StokOpnameHeaderPending;
use Carbon\Carbon;
use ErrorException;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ApprovalRequestController extends Controller
{
    public function index()
    {

        $data = ApprovalRequest::latest()
            ->paginate(10);
        return view('barang.approval-request', [
            'title' => 'Permintaan Persetujuan',
            'data' => $data
        ]);
    }

    public function getModul($modul, $aksi, $id, $idrequest)
    {
        switch ($modul) {
            case 'barang-masuk':
                // dd($id);
                $barang = BarangMasukPending::with(['barang_master', 'user'])->where('kd_barang_masuk_pending', $id)->firstOrFail();
                // dd($barang->barang_master);
                $idRequest = ApprovalRequest::where('kd_transaksi_pending', $id)
                    ->where('aksi', $aksi)
                    ->where('id_request', $idrequest)
                    ->firstOrFail();
                // dd($idRequest);
                $subTotal = $barang->harga_satuan * $barang->jumlah;
                $hargaTotal = 'Rp' . number_format($subTotal, 0, ',', '.');
                return view('barang.update-approval-barang-masuk', [
                    'title' => 'Ubah status barang masuk',
                    'data' => $barang,
                    'id_referensi' => $idRequest,
                    'subTotal' => $hargaTotal,
                    'aksi' => $aksi,
                    'idRequest' => $idRequest->id_request
                ]);

            case 'barang-keluar':
                $barangHeaderPending = BarangkeluarHeaderPending::with('user')->where('kd_barang_keluar_pending', $id)->firstOrFail();
                $barangDetailPending = BarangkeluarDetailPending::with('barang_masuk.barang_master')->where('kd_barang_keluar_pending', $id)->get();

                return view('barang.update-approval-barang-keluar', [
                    'title' => 'Ubah status barang keluar',
                    'aksi' => $aksi,
                    'id_request' => $idrequest,
                    'kode' => $barangHeaderPending->kd_barang_keluar_pending,
                    'keterangan' => $barangHeaderPending->keterangan,
                    'tanggal_keluar' => $barangHeaderPending->tanggal_keluar,
                    'tujuan' => $barangHeaderPending->tujuan,
                    'barangDetail' => $barangDetailPending,
                    'user' => $barangHeaderPending->user->name,
                    'id' => $id
                ]);

            case 'stok-opname':
                $opnameHeader = StokOpnameHeaderPending::with('user')->where('kd_opname_pending', $id)->firstOrFail();
                $opnameDetail = StokOpnameDetailPending::with(['barang_master', 'barang_masuk'])->where('kd_opname_pending', $id)->get();
                // dd($opnameDetail);
                // dd($opnameDetail->barang_master);

                return view('barang.update-approval-stok-opname', [
                    'title' => 'Ubah Status stok opname',
                    'aksi' => $aksi,
                    'id_request' => $idrequest,
                    'id' => $id,
                    'opnameHeader' => $opnameHeader,
                    'opnameDetail' => $opnameDetail,
                    'kode' => $opnameHeader->kd_opname_pending
                ]);
        }
    }

    public function updateStatusBarangout(Request $request, $id, $aksi)
    {

        $validated = $request->validate([
            'status' => 'required'
        ], [
            'status.required' => 'status wajib dipilih'
        ]);
        if ($aksi === 'Menambah') {
            if ($validated['status'] === 'Disetujui') {

                DB::transaction(function () use ($id, $request, $aksi, $validated) {
                    $barangKeluarHeaderPending = BarangkeluarHeaderPending::where('kd_barang_keluar_pending', $id)->firstOrFail();

                    BarangkeluarHeader::create([
                        'kd_barang_keluar' => $barangKeluarHeaderPending->kd_barang_keluar_pending,
                        'tanggal_keluar' => $barangKeluarHeaderPending->tanggal_keluar,
                        'user_id' => $barangKeluarHeaderPending->user_id,
                        'keterangan' => $barangKeluarHeaderPending->keterangan,
                        'tujuan' => $barangKeluarHeaderPending->tujuan
                    ]);

                    foreach ($request->kd_barang_masuk as $index => $kdBarangMasuk) {
                        $barangMasuk = Barangmasuk::with('barang_master')->where('kd_barang_masuk', $kdBarangMasuk)
                            ->lockForUpdate()
                            ->firstOrFail();
                        $jumlah = $request->jumlah_yang_diambil[$index];
                        $barang = $barangMasuk->barang_master;

                        if ($barangMasuk->sisa < $jumlah) {
                            throw new ErrorException('Stok tidak mencukupi');
                        }

                        $barangMasuk->sisa -= $jumlah;
                        $barangMasuk->save();

                        BarangkeluarDetail::create([
                            'kd_barang_keluar' => $barangKeluarHeaderPending->kd_barang_keluar_pending,
                            'kd_barang_masuk' => $kdBarangMasuk,
                            'jumlah_yang_diambil' => $jumlah
                        ]);
                        $barang->decrement('stok', $jumlah);
                    }
                    $keterangan = Auth::user()->name . " Menyetujui  permintaan barang keluar dengan kode : " . $id;
                    // untuk history
                    History::create([
                        'user_id' => Auth::id(),
                        'keterangan' => $keterangan,
                        'tanggal' => Carbon::now()
                    ]);

                    $approval = ApprovalRequest::where('id_request', $request->id_request)
                        ->where('aksi', $aksi)
                        ->where('kd_transaksi_pending', $id)->firstOrFail();
                    $approval->status = 'Disetujui';
                    $approval->save();
                });


                return redirect('/approval-request')->with('success', 'Data berhasil tersimpan');
            } else if ($validated['status'] === 'Ditolak') {

                try {


                    BarangkeluarDetailPending::where('kd_barang_keluar_pending', $id)->delete();
                    BarangkeluarHeaderPending::where('kd_barang_keluar_pending', $id)->delete();

                    ApprovalRequest::where('kd_transaksi_pending', $id)
                        ->where('aksi', $aksi)
                        ->where('id_request', $request->id_request)
                        ->update([
                            'status' => $validated['status']
                        ]);

                    $keterangan = Auth::user()->name . " Menolak permintaan menambah barang keluar dengan kode : " . $id;
                    // untuk history
                    History::create([
                        'user_id' => Auth::id(),
                        'keterangan' => $keterangan,
                        'tanggal' => Carbon::now()
                    ]);

                    return redirect('/approval-request')->with('success', "Permintaan menambah barang keluar Ditolak");
                } catch (\Exception $e) {
                    //throw $th;
                    dd($e->getMessage());
                }
            }
        } else {

            if ($validated['status'] === 'Disetujui') {

                try {
                    DB::transaction(function () use ($request, $id, $aksi, $validated) {
                        $header = BarangkeluarHeader::where('kd_barang_keluar', $id)->firstOrFail();
                        // dd($header);

                        $itemDetail = BarangkeluarDetail::where('kd_barang_keluar', $id)->get();

                        foreach ($itemDetail as $item) {
                            // menangkap semua detail
                            $barangmasuk = Barangmasuk::with('barang_master')->where('kd_barang_masuk', $item->kd_barang_masuk)->firstOrFail();
                            $barang = $barangmasuk->barang_master;
                            // kembalikan semua yang diambil
                            $barangmasuk->sisa += $item->jumlah_yang_diambil;
                            $barang->stok += $item->jumlah_yang_diambil;


                            // simpan
                            $barang->save();
                            $barangmasuk->save();
                        }

                        BarangkeluarDetail::where('kd_barang_keluar', $id)->delete();
                        BarangkeluarDetailPending::where('kd_barang_keluar_pending', $id)->delete();
                        BarangkeluarHeaderPending::where('kd_barang_keluar_pending', $id)->delete();


                        $header->delete();

                        ApprovalRequest::where('id_request', $request->id_request)
                            ->where('aksi', $aksi)
                            ->where('kd_transaksi_pending', $id)->update([
                                'status' => $validated['status']
                            ]);

                        History::create([
                            'user_id' => Auth::id(),
                            'keterangan' => Auth::user()->name . "Menyetujui permintaan menghapus barang keluar dengan kode : " . $id,
                            'tanggal' => Carbon::now()
                        ]);
                    });
                    return redirect('/approval-request')->with('success', "Data berhasil dihapus");
                } catch (\Exception $e) {
                    return back()
                        ->withInput()
                        ->with('error', $e->getMessage());
                }
            } else if ($validated['status'] === 'Ditolak') {

                try {
                    ApprovalRequest::where('id_request', $request->id_request)
                        ->where('aksi', $aksi)
                        ->where('kd_transaksi_pending', $id)->update([
                            'status' => $validated['status']
                        ]);

                    History::create([
                        'user_id' => Auth::id(),
                        'keterangan' => Auth::user()->name . " Menolak permintaan menghapus barang keluar dengan kode : " . $id,
                        'tanggal' => Carbon::now()
                    ]);
                    return redirect('/approval-request')->with('success', "Data batal dihapus");
                } catch (\Exception $e) {
                    dd($e->getMessage());
                }
            }
        }
    }

    public function updateStatus(Request $request, $id_referensi, $aksi)
    {

        // barang masuk

        $validate = $request->validate(
            [
                'status' => 'required'
            ],
            [
                'status.required' => 'Status wajib dipilih'
            ]
        );


        if ($aksi === 'Menambah') {
            if ($validate['status'] === 'Disetujui') {
                // jika approved
                $idRequest = $request->id_request;

                $getApproval = ApprovalRequest::where('kd_transaksi_pending', $id_referensi)
                    ->where('aksi', $aksi)
                    ->where('id_request', $idRequest)
                    ->firstOrFail();
                // dd($request->status);
                $getApproval->status = $validate['status'];

                $getApproval->save();

                $item = BarangMasukPending::with('barang_master')->where('kd_barang_masuk_pending', $id_referensi)->firstOrFail();
                Barangmasuk::create([
                    'kd_barang_masuk' => $id_referensi,
                    'id_barang' => $item->barang_master->id_barang,
                    'jumlah' => $item->jumlah,
                    'harga_satuan' => $item->harga_satuan,
                    'sisa' => $item->sisa,
                    'tanggal_masuk' => $item->tanggal_masuk,
                    'user_id' => $item->user_id
                ]);

                $barangMaster = Barangmaster::where('id_barang', $item->id_barang)->first();
                $barangMaster->stok += $item->jumlah;
                $barangMaster->save();

                History::create([
                    'user_id' => Auth::id(),
                    'keterangan' => Auth::user()->name . ' Menyetujui permintaan menambah Barang masuk : ' . $id_referensi,
                    'tanggal' => Carbon::now()
                ]);

                return redirect('/approval-request')->with('success', 'Data barang masuk berhasil tersimpan');
            } else if ($validate['status'] === 'Ditolak') {
                //  rejected input

                try {
                    $barangPending = BarangMasukPending::where('kd_barang_masuk_pending', $id_referensi)->firstOrFail();
                    ApprovalRequest::where('kd_transaksi_pending', $id_referensi)
                        ->where('aksi', $aksi)
                        ->where('id_request', $request->id_request)
                        ->update([
                            'status' => $validate['status']
                        ]);
                    $barangPending->delete();

                    History::create([
                        'user_id' => Auth::id(),
                        'keterangan' => Auth::user()->name . ' Menolak permintaan menambah Barang Masuk dengan kode : ' . $id_referensi,
                        'tanggal' => Carbon::now()
                    ]);


                    return redirect('/approval-request')->with('success', 'Menambah barang masuk dibatalkan');
                } catch (\Exception $e) {
                    // return back()
                    //     ->withInput()
                    //     ->with('error',$e->getMessage());
                    dd($e->getMessage());
                }
            }
        } else if ($aksi === 'Mengubah') {

            if ($validate['status'] === 'Disetujui') {
                // approved update
                $itemPending = BarangMasukPending::find($id_referensi);
                $barangMasuk = Barangmasuk::find($id_referensi);
                $barangMaster = Barangmaster::where('id_barang', $barangMasuk->id_barang);
                $getApproval = ApprovalRequest::where('kd_transaksi_pending', $id_referensi);
                $validate = $request->validate(
                    [
                        'status' => 'required'
                    ],
                    [
                        'status.required' => 'Status wajib dipilih'
                    ]
                );

                // menangkap barang yang sudah dikeluar
                $totalKeluar = BarangkeluarDetail::where('kd_barang_masuk', $id_referensi)->sum('jumlah_yang_diambil');
                $jumlahBaru = (float) $itemPending->jumlah;
                $totalKeluar = (float) $totalKeluar;
                $jumlahLama = (float) $barangMasuk->jumlah;

                $sisaBaru = $jumlahBaru - $totalKeluar;
                $selisih = $jumlahBaru - $jumlahLama;
                $barangMaster->increment('stok', $selisih);

                $barangMasuk->update([
                    'jumlah' => $itemPending->jumlah,
                    'harga_satuan' => $itemPending->harga_satuan,
                    'sisa' => $sisaBaru
                ]);

                ApprovalRequest::where('kd_transaksi_pending', $id_referensi)
                    ->where('aksi', $aksi)
                    ->where('id_request', $request->id_request)
                    ->update([
                        'status' => $validate['status']
                    ]);

                History::create([
                    'user_id' => Auth::id(),
                    'keterangan' => Auth::user()->name . ' Menyetujui permintaan mengubah barang masuk dengan kode : ' . $id_referensi,
                    'tanggal' => Carbon::now()
                ]);

                return redirect('/approval-request')->with('success', 'Data berhasil di ubah');
            } else if ($validate['status'] === 'Ditolak') {
                // rejected update
                $barangMasuk = Barangmasuk::where('kd_barang_masuk', $id_referensi)->firstOrFail();
                $barangPending = BarangMasukPending::where('kd_barang_masuk_pending', $id_referensi)->firstOrFail();

                $barangPending->update([
                    'jumlah' => $barangMasuk->jumlah,
                    'harga_satuan' => $barangMasuk->harga_satuan
                ]);

                ApprovalRequest::where('kd_transaksi_pending', $id_referensi)
                    ->where('aksi', $aksi)
                    ->where('id_request', $request->id_request)
                    ->update([
                        'status' => $validate['status']
                    ]);
                History::create([
                    'user_id' => Auth::id(),
                    'keterangan' => Auth::user()->name . ' Menolak permintaan mengubah barang masuk dengan kode : ' . $id_referensi,
                    'tanggal' => Carbon::now()
                ]);

                return redirect('/approval-request')->with('success', 'Permintaan mengubah barang masuk dibatalkan');
            }
        } else {
            if ($validate['status'] === 'Disetujui') {
                try {
                    DB::transaction(function () use ($request, $id_referensi, $validate, $aksi) {

                        $barangMasuk = Barangmasuk::with('barang_master')->where('kd_barang_masuk', $id_referensi)->firstOrFail();
                        $barangMaster = Barangmaster::where('id_barang', $barangMasuk->id_barang)->firstOrFail();
                        $namaBarang = $barangMaster->nama_barang;
                        $barangMasukPending = BarangmasukPending::where('kd_barang_masuk_pending', $id_referensi)->firstOrFail();

                        $barangMaster->stok -= $barangMasuk->jumlah;

                        $barangMaster->save();

                        $barangMasuk->delete();
                        $barangMasukPending->delete();

                        ApprovalRequest::where('kd_transaksi_pending', $id_referensi)
                            ->where('aksi', $aksi)
                            ->where('id_request', $request->id_request)
                            ->update([
                                'status' => $validate['status']
                            ]);

                        History::create([
                            'user_id' => Auth::id(),
                            'keterangan' => Auth::user()->name . ' Menyetujui menghapus barang masuk ' . $namaBarang . ' dengan kode : ' . $id_referensi,
                            'tanggal' => Carbon::now()
                        ]);

                        return redirect('/approval-request')->with('success', 'Barang masuk berhasil dihapus');
                    });

                    return redirect('/approval-request')->with('success', 'Barang masuk berhasil dihapus');
                } catch (\Exception $e) {
                    return redirect('/barang-masuk')->with('error', $e->getMessage());
                }
            } else if ($validate['status'] === 'Ditolak') {
                $barangMasuk = Barangmasuk::with('barang_master')->where('kd_barang_masuk', $id_referensi)->firstOrFail();
                $namaBarang = $barangMasuk->barang_master->nama_barang;

                ApprovalRequest::where('kd_transaksi_pending', $id_referensi)
                    ->where('aksi', $aksi)
                    ->where('id_request', $request->id_request)
                    ->update([
                        'status' => $validate['status']
                    ]);

                History::create([
                    'user_id' => Auth::id(),
                    'keterangan' => Auth::user()->name . ' Menolak menghapus barang masuk ' . $namaBarang . ' dengan kode : ' . $id_referensi,
                    'tanggal' => Carbon::now()
                ]);

                return redirect('/approval-request')->with('success', 'Menghapus barang masuk dibatalkan');
            }
        }
    }


    public function updateStatusStokOpname(Request $request, $id, $aksi)
    {
        $validated = $request->validate([
            'status' => 'required'
        ], [
            'status.required' => 'Status wajib dipilih'
        ]);

        if ($aksi === 'Menambah') {

            if ($validated['status'] === 'Disetujui') {
                // stok opname approved
                try {
                    DB::transaction(function () use ($request, $id, $aksi, $validated) {
                        $getApproval = ApprovalRequest::where('id_request', $request->id_request)
                            ->where('kd_transaksi_pending', $id)
                            ->where('aksi', $aksi)
                            ->firstOrFail();
                        $getApproval->status = $validated['status'];
                        $getApproval->save();

                        $opnameHeaderPending = StokOpnameHeaderPending::where('kd_opname_pending', $id)->firstOrCreate();
                        StokOpnameHeader::create([
                            'kd_opname' => $opnameHeaderPending->kd_opname_pending,
                            'tangga_opname' => $opnameHeaderPending->tangga_opname,
                            'keterangan' => $opnameHeaderPending->keterangan,
                            'user_id' => $opnameHeaderPending->user_id
                        ]);
                        $opnameDetailPending = StokOpnameDetailPending::where('kd_opname_pending', $id)->get();

                        foreach ($opnameDetailPending as $item) {
                            StokOpnameDetail::create([
                                'id_barang' => $item->id_barang,
                                'kd_barang_masuk' => $item->kd_barang_masuk,
                                'stok_fisik' => $item->stok_fisik,
                                'stok_sistem' => $item->stok_sistem,
                                'kd_opname' => $item->kd_opname_pending
                            ]);
                            $barangmaster = Barangmaster::where(
                                'id_barang',
                                $item->id_barang
                            )
                            ->firstOrFail();
                            
                            $barangmasuk = Barangmasuk::where('kd_barang_masuk', $item->kd_barang_masuk)->firstOrFail();
                            $barangmasuk->sisa = $item->stok_fisik;
                            $barangmasuk->save();

                            $totalstok = Barangmasuk::where('id_barang', $item->id_barang)
                                ->sum('sisa');
                            $barangmaster->stok = $totalstok;
                            $barangmaster->save();
                        }


                        History::create([
                            'user_id' => Auth::id(),
                            'keterangan' => Auth::user()->name . ' Menyetujui permintaan menambah stok opname dengan kode : ' . $opnameHeaderPending->kd_opname_pending,
                            'tanggal' => Carbon::now()
                        ]);
                    });

                    return redirect('/approval-request')->with('success', 'Data berhasil disimpan');
                } catch (\Exception $e) {
                    return back()
                        ->with('error', $e->getMessage());
                }
            } else if ($validated['status'] === 'Ditolak') {

                try {

                    StokOpnameDetailPending::where('kd_opname_pending', $id)->delete();
                    StokOpnameHeaderPending::where('kd_opname_pending', $id)->delete();

                    ApprovalRequest::where('id_request', $request->id_request)
                        ->where('aksi', $aksi)
                        ->where('kd_transaksi_pending', $id)
                        ->update([
                            'status' => $validated['status']
                        ]);

                    History::create([
                        'user_id' => Auth::id(),
                        'keterangan' => Auth::user()->name . ' Menolak permintaan menambah stok opname dengan kode : ' . $id,
                        'tanggal' => Carbon::now()
                    ]);

                    return redirect('/approval-request')->with('success', "Menambah stok opname dibatalkan");
                } catch (\Exception $e) {
                    return back()
                        ->wihtInput()
                        ->with('error', $e->getMessage());
                }
            }
        } else {
            // delete stok opname
            if ($validated['status'] === 'Disetujui') {
                try {
                    DB::transaction(function () use ($request, $id, $aksi, $validated) {

                        $getApproval = ApprovalRequest::where('kd_transaksi_pending', $id)
                            ->where('id_request', $request->id_request)
                            ->where('aksi', $aksi)
                            ->firstOrFail();
                        $getApproval->status = $validated['status'];
                        $getApproval->save();

                        $headerOpname = StokOpnameHeader::where('kd_opname', $id)->firstOrFail();
                        $headerOpnamePending = StokOpnameHeaderPending::where('kd_opname_pending', $id)->firstOrFail();
                        StokOpnameDetail::where('kd_opname', $id)->delete();
                        StokOpnameDetailPending::where('kd_opname_pending', $id)->delete();

                        $headerOpname->delete();
                        $headerOpnamePending->delete();

                        History::create([
                            'user_id' => Auth::id(),
                            'keterangan' => Auth::user()->name . 'Menyetujui permintaan menghapus stok opname dengan kode : ' . $id,
                            'tanggal' => Carbon::now()
                        ]);
                    });

                    return redirect('/approval-request')->with('success', 'Data berhasil dihapus');
                } catch (\Exception $e) {
                    return back()
                        ->withInput()
                        ->with('error', $e->getMessage());
                }
            } else if ($validated['status'] === 'Ditolak') {

                ApprovalRequest::where('id_request', $request->id_request)
                    ->where('aksi', $aksi)
                    ->where('kd_transaksi_pending', $id)
                    ->update([
                        'status' => $validated['status']
                    ]);
                History::create([
                    'user_id' => Auth::id(),
                    'keterangan' => Auth::user()->name . ' Menolak permintaan menghapus stok opname dengan kode : ' . $id,
                    'tanggal' => Carbon::now()
                ]);

                return redirect('/approval-request')->with('success', 'Menghapus stok opname dibatalkan');
            }
        }
    }
}
