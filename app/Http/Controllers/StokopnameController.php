<?php

namespace App\Http\Controllers;

use App\Models\ApprovalRequest;
use App\Models\Barangmaster;
use App\Models\Barangmasuk;
use App\Models\History;
use App\Models\StokOpnameDetail;
use App\Models\StokOpnameDetailPending;
use App\Models\StokOpnameHeader;
use App\Models\StokOpnameHeaderPending;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StokopnameController extends Controller
{
    public function index()
    {
        $data = StokOpnameHeader::with('user')
            ->withCount('stok_opname_detail')
            ->latest()
            ->paginate(10);

        return view('barang.stok-opname', [
            'title' => 'Stok opname',
            'stokopname' => $data
        ]);
    }
    public function input()
    {

        $item = Barangmasuk::with('barang_master')
            ->where('sisa', '>', 0)
            ->orderBy('id_barang')
            ->orderBy('tanggal_masuk', 'asc')
            ->get()
            ->groupBy('id_barang');

        return view('barang.add-stok-opname', [
            'title' => 'Tambah stok opname',
            'item' => $item
        ]);
    }

    public function store(Request $request)
    {
        
        $validate = $request->validate([
            'stok_fisik' => 'required|array',
            'stok_fisik.*' => 'required',
            'tanggal_opname' => 'required',
            'keterangan' => 'nullable',
            'kd_barang_masuk' => 'required|array|min:1',
            'kd_barang_masuk.*' => 'required|',
        ], [
            'stok_fisik.required' => 'stok fisik wajib diisi',
            'stok_fisik.*.required' => 'setiap stok fisik wajib diisi',
            'tanggal_opname.required' => 'Tanggal opname wajib diisi',
            'kd_barang_masuk.required' => 'Data batch barang wajib tersedia.',
            'kd_barang_masuk.*.required' => 'Identitas batch tidak boleh kosong.',
        ]);
        try {
            $last = StokOpnameHeaderPending::orderBy('kd_opname_pending', 'desc')->first();
            if ($last) {
                $nomor = (int) substr($last->kd_opname_pending, 2) + 1;
            } else {
                $nomor = 1;
            }
            $kode = 'SO' . str_pad($nomor, 3, '0', STR_PAD_LEFT);
            StokOpnameHeaderPending::create([
                'kd_opname_pending' => $kode,
                'tangga_opname' => $validate['tanggal_opname'],
                'keterangan' => $validate['keterangan'],
                'user_id' => Auth::id()
            ]);
            DB::transaction(function () use ($kode, $validate) {

                foreach ($validate['kd_barang_masuk'] as $index => $idbatch) {
                    $batch = Barangmasuk::with('barang_master')->where('kd_barang_masuk', $idbatch)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $stoksistem = $batch->sisa;
                    $stokfisik = $validate['stok_fisik'][$index];
                    StokOpnameDetailPending::create([
                        'id_barang' => $batch->barang_master->id_barang,
                        'kd_barang_masuk' => $batch->kd_barang_masuk,
                        'stok_sistem' => $stoksistem,
                        'stok_fisik' => $stokfisik,
                        'kd_opname_pending' => $kode
                    ]);
                }

                ApprovalRequest::create([
                    'kd_transaksi_pending' => $kode,
                    'user_id' => Auth::id(),
                    'modul' => 'Stok opname',
                    'tanggal_request' => Carbon::now(),
                    'aksi' => 'Menambah'
                ]);


                History::create([
                    'user_id' => Auth::id(),
                    'keterangan' => Auth::user()->name . ' Mengirim permintaan persetujuan menambah stok opname dengan kode : ' . $kode,
                    'tanggal' => Carbon::now()
                ]);
            });

            return redirect('/stok-opname')->with('pending', 'Permintaan menambah data stok opname berhasil dikirim, sedang menunggu persetujuan manager');
        } catch (\Exception $e) {
            dd($e->getMessage(), $e->getFile(), $e->getLine());
            \Illuminate\Support\Facades\Log::error('Gagal menyimpan stok opname: ' . $e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]);
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function detail($id)
    {
        $itemHeader = StokOpnameHeader::with('user')->where('kd_opname', $id)->firstOrFail();
        $itemDetail = StokOpnameDetail::with('barang_master')->where('kd_opname', $id)->get();

        return view('barang.detail-stok-opname', [
            'title' => 'Detail stok opname',
            'header' => $itemHeader,
            'detail' => $itemDetail
        ]);
    }

    public function delete($id)
    {
        $opnameHeader = StokOpnameHeader::where('kd_opname', $id)->firstOrFail();

        try {

            DB::transaction(function () use ($opnameHeader, $id) {
                ApprovalRequest::create([
                    'kd_transaksi_pending' => $id,
                    'user_id' => $opnameHeader->user_id,
                    'modul' => 'Stok opname',
                    'tanggal_request' => Carbon::now(),
                    'aksi' => 'Menghapus'
                ]);

                History::create([
                    'user_id' => Auth::id(),
                    'keterangan' => Auth::user()->name . ' Mengirim permintaan menghapus data stok opname dengan kode : ' .  $id,
                    'tanggal' => Carbon::now()
                ]);
            });

            return redirect('/stok-opname')->with('pending', 'Permintaan menghapus data stok opname berhasil dikirim, sedang menunggu persetujuan manager');
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function cetak()
    {
        return view('barang.cetak-stok-opname', [
            'title' => 'cetak stok opname',
            'data' => collect(),
            'jenisLaporan' => ''
        ]);
    }


    public function filter(Request $request)
    {
        $query = StokOpnameHeader::with(['stok_opname_detail.barang_master', 'user']);
        $request->validate([
            'laporan' => 'required'
        ]);

        if ($request->laporan === 'harian') {

            $request->validate([
                'tanggal_awal' => 'required|date',
                'tanggal_akhir' => 'required|date|after_or_equal:tanggal_awal'
            ]);

            $query
                ->whereDate('tangga_opname', '>=', $request->tanggal_awal)
                ->whereDate('tangga_opname', '<=', $request->tanggal_akhir);

            $filterFirst = $request->tanggal_awal;
            $filterSecond = $request->tanggal_akhir;
        } else if ($request->laporan === 'bulan') {

            $request->validate([
                'bulan' => 'required|integer|between:1,12',
                'tahun' => 'required|integer'
            ]);

            $query
                ->whereMonth('tangga_opname', $request->bulan)
                ->whereYear('tangga_opname', $request->tahun);

            $filterFirst = $request->bulan;
            $filterSecond = $request->tahun;
        }


        $data = $query
            ->orderBy('tangga_opname', 'asc')
            ->get();

        if ($data->isEmpty()) {
            return back()
                ->withInput()
                ->with('error', 'Data tidak ditemukan');
        }

        return view('barang.cetak-stok-opname', [
            'title' => 'cetak stok opname',
            'data' => $data,
            'jenisLaporan' => $request->laporan,
            'filterFirst' => $filterFirst,
            'filterSecond' => $filterSecond
        ]);
    }

    public function search(Request $request)
    {
        $keyword = $request->keyword;

        $stokopname = StokOpnameHeader::when($keyword !== '', fn($q) => $q->where('kd_opname', 'like', "%{$keyword}%"))
            ->withCount('stok_opname_detail')
            ->latest()
            ->get();

        return response()->json([
            'html' => view('barang.table.table-stok-opname', [
                'stokopname' => $stokopname
            ])->render()
        ]);
    }
}
