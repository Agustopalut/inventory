<?php

namespace App\Http\Controllers;

use App\Models\ApprovalRequest;
use App\Models\BarangkeluarDetail;
use App\Models\BarangkeluarDetailPending;
use App\Models\BarangkeluarHeader;
use App\Models\BarangkeluarHeaderPending;
use App\Models\Barangmaster;
use App\Models\Barangmasuk;
use App\Models\History;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BarangkeluarController extends Controller
{
    public function index()
    {
        $data = BarangkeluarHeader::with('users')
            ->latest()
            ->paginate(10);
        return view('barang.barang-keluar', [
            'title' => 'Barang keluar',
            'barangkeluar' => $data,
        ]);
    }

    public function input()
    {
        $master = Barangmaster::all();

        return view('barang.add-barang-keluar', [
            'title' => 'Tambah barang keluar',
            'barang' => $master
        ]);
    }

    public function store(Request $request)
    {
        $validate = $request->validate([
            'tujuan' => 'required|string|regex:/^[\pL\pN\s.-]+$/u',
            'keterangan' => 'nullable',
            'tanggal_keluar' => 'required|date',

            'id_barang' => 'required|array|min:1',
            'id_barang.*' => 'required|integer',

            'jumlah' => 'required|array|min:1',
            'jumlah.*' => 'required|numeric|min:1|regex:/^[a-zA-Z\s]+$/',
        ], [
            'tujuan.required' => "Kolom tujuan wajib diisi",
            'id_barang.required' => "Barang wajib dipilih",
            'id_barang.*.required' => "Barang wajib dipilih",
            'jumlah.required' => 'Jumlah wajib diisi',
            'jumlah.*.required' => 'Jumlah wajib diisi',
            'tanggal_keluar.required' => 'Tanggal keluar wajib diisi'
        ]);
        try {
            $idBarang = $validate['id_barang'];
            $jumlah = $validate['jumlah'];
            // dd($idBarang,$jumlah);
            $last = BarangkeluarHeaderPending::orderBy('kd_barang_keluar_pending', 'desc')->first();
            if ($last) {
                $nomor = (int) substr($last->kd_barang_keluar_pending, 2) + 1;
            } else {
                $nomor = 1;
            }
            $kode = 'BK' . str_pad($nomor, 3, '0', STR_PAD_LEFT);
            DB::transaction(function () use ($request, $kode, $jumlah) {

                BarangkeluarHeaderPending::create([
                    'kd_barang_keluar_pending' => $kode,
                    'tanggal_keluar' => $request->tanggal_keluar,
                    'user_id' => Auth::id(),
                    'keterangan' => $request->keterangan,
                    'tujuan' => $request->tujuan
                ]);


                foreach ($request->id_barang as $index => $id_barang) {

                    $jumlahDiminta = $request->jumlah[$index];

                    $sisaPermintaan = $jumlahDiminta;

                    // mencari batch FIFO

                    $batches = Barangmasuk::where('id_barang', $id_barang)
                        ->where('sisa', '>', 0)
                        ->orderBy('tanggal_masuk', 'asc')
                        ->lockForUpdate()
                        ->get();

                    $totalStok = $batches->sum('sisa');
                    // validasi stok
                    $barang = Barangmaster::where('id_barang', $id_barang)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if (
                        strtolower($barang->satuan) !== 'kg' &&
                        !ctype_digit((string) $jumlah[$index])
                    ) {
                        throw new Exception( $barang->nama_barang . " satuannya : " . $barang->satuan  . ', wajib memasukan bilangan bulat.');
                    }
                    
                    $minimumstok = strtolower($barang->satuan) === 'kg' ? 25 : 15;

                    $sisastok = $totalStok - $jumlahDiminta;

                    if ($sisastok < $minimumstok) {
                        throw new Exception(
                            "Barang tidak dapat dikeluarkan. Barang "
                                . $barang->nama_barang
                                . " sudah mencapai batas minimum stok. "
                                . "Minimum stok: "
                                . $minimumstok
                                . " "
                                . $barang->satuan
                                . ", sisa stok setelah pengeluaran: "
                                . $sisastok
                                . " "
                                . $barang->satuan
                        );
                    }


                    if ($totalStok < $jumlahDiminta) {
                        // jika stok nya tidak cukup
                        throw new Exception(
                            "Stok tidak mencukupi" . " Barang : "
                                . $barang->nama_barang . " Permintaan : " .
                                $jumlahDiminta .
                                " Stok yang tersedia : "
                                .  $totalStok,

                        );
                    }

                    foreach ($batches as $batch) {

                        $lastDetail = BarangkeluarDetailPending::orderBy('id_detail_pending', 'desc')->first();
                        if ($lastDetail) {
                            $nomor = (int) substr($lastDetail->kd_barang_masuk_pending, 2) + 1;
                        } else {
                            $nomor = 1;
                        }
                        $kodeDetail = 'BD' . str_pad($nomor, 3, '0', STR_PAD_LEFT);
                        if ($sisaPermintaan <= 0) {
                            break;
                        }

                        $jumlahDiambil = min($sisaPermintaan, $batch->sisa);
                        BarangkeluarDetailPending::create([
                            'id_detail_pending' => $kodeDetail,
                            'kd_barang_keluar_pending' => $kode,
                            'kd_barang_masuk' => $batch->kd_barang_masuk,
                            'jumlah_yang_diambil' => $jumlahDiambil
                        ]);

                        $sisaPermintaan -= $jumlahDiambil;
                    }
                }

                ApprovalRequest::create([
                    'kd_transaksi_pending' => $kode,
                    'user_id' => Auth::id(),
                    'modul' => 'Barang keluar',
                    'aksi' => 'Menambah',
                    'tanggal_request' => Carbon::now()
                ]);

                History::create([
                    'user_id' => Auth::id(),
                    'id_referesni' => $kode,
                    'keterangan' => Auth::user()->name . ' Mengirim permintaan persetujuan menambah barang keluar dengan kode : ' . $kode,
                    'tanggal' => Carbon::now()
                ]);
            });
            return redirect('/barang-keluar')->with('pending', 'Permintaan menambah barang keluar berhasil dikirim, sedang menunggu persetujuan manager');
        } catch (\Exception $e) {
            // dd($e);
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function detail($id)
    {
        $item = BarangkeluarHeader::with('users')->where('kd_barang_keluar', $id)->firstOrFail();
        $itemDetail = BarangkeluarDetail::with('barang_masuk.barang_master')->where('kd_barang_keluar', $id)->get();


        return view('barang.detail-barang-keluar', [
            'itemHeader' => $item,
            'itemDetail' => $itemDetail,
            'title' => 'Detail barang keluar'
        ]);
    }
    public function getBarangForDelete($id)
    {
        $item = BarangkeluarHeader::where('kd_barang_keluar', $id)->firstOrFail();
        $user = User::where('id', $item->user_id)->firstOrFail();
        try {
            DB::transaction(function () use ($item, $user) {
                ApprovalRequest::create([
                    'kd_transaksi_pending' => $item->kd_barang_keluar,
                    'user_id' => $item->user_id,
                    'modul' => 'Barang keluar',
                    'tanggal_request' => Carbon::now(),
                    'aksi' => 'Menghapus',
                ]);

                History::create([
                    'user_id' => $item->user_id,
                    'keterangan' => $user->name . " Mengirim permintaan persetujuan menghapus barang keluar dengan kode : " . $item->kd_barang_keluar,
                    'tanggal' => Carbon::now()
                ]);
            });

            return redirect('/barang-keluar')->with('pending', ' Permintaan delete barang berhasil dikirim, sedang menunggu persetujuan manager');
        } catch (\Exception $e) {

            return back()
                ->withInput()
                ->with('error', $e->getMessage());
            //throw $th;
        }
    }

    public function cetak()
    {
        return view('barang.cetak-barang-keluar', [
            'title' => 'cetak barang keluar',
            'data' => collect(),
            'jenisLaporan' => ''
        ]);
    }

    public function filterBarangKeluar(Request $request)
    {
        // dd([$request->bulan,$request->tahun]);
        $query = BarangkeluarHeader::with(['detail.barang_masuk', 'users']);
        $request->validate([
            'laporan' => 'required'
        ]);
        if ($request->laporan === 'harian') {
            $request->validate([
                'tanggal_awal' => 'required|date',
                'tanggal_akhir' => 'required|date|after_or_equal:tanggal_awal'
            ]);

            $query
                ->whereDate('tanggal_keluar', '>=', $request->tanggal_awal)
                ->whereDate('tanggal_keluar', '<=', $request->tanggal_akhir);

            $filterFirst = $request->tanggal_awal;
            $filterSecond = $request->tanggal_akhir;
        } else if ($request->laporan === 'bulan') {
            $request->validate([
                'bulan' => 'required|integer|between:1,12',
                'tahun' => 'required|integer'
            ]);

            $query
                ->whereMonth('tanggal_keluar', $request->bulan)
                ->whereYear('tanggal_keluar', $request->tahun);

            $filterFirst = $request->bulan;
            $filterSecond = $request->tahun;
        }

        $data = $query
            ->orderBy('tanggal_keluar', 'asc')
            ->get();

        if ($data->isEmpty()) {
            return back()
                ->withInput()
                ->with('error', "Data tidak ditemukan");
        }

        return view('barang.cetak-barang-keluar', [
            'data' => $data,
            'title' => 'cetak barang keluar',
            'filterFirst' => $filterFirst,
            'filterSecond' => $filterSecond,
            'jenisLaporan' => $request->laporan
        ]);
    }

    public function search(Request $request)
    {
        $keyword = $request->keyword;

        $barangkeluar = BarangkeluarHeader::when($keyword !== '', fn($q) => $q->where('kd_barang_keluar', 'like', "%{$keyword}%"))
            ->latest()
            ->get();

        return response()->json([
            'html' => view('barang.table.table-barang-keluar', [
                'barangkeluar' => $barangkeluar
            ])->render()
        ]);
    }
}
