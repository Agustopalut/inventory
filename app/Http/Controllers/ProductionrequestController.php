<?php

namespace App\Http\Controllers;

use App\Models\Barangmaster;
use App\Models\History;
use App\Models\ProductionRequestDetail;
use App\Models\ProductionRequestHeader;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProductionrequestController extends Controller
{
    public function index()
    {
        $data = ProductionRequestHeader::with(['production_request_detail', 'user'])
            ->orderBy('tanggal_request', 'desc')
            ->get();

        return view('barang.production-request', [
            'title' => 'Permintaan Produksi',
            'data' => $data
        ]);
    }
    public function input(Request $request)
    {
        $barang = Barangmaster::all();
        return view('barang.add-production-request', [
            'title' => 'Tambah Permintaan Produksi',
            'barang' => $barang
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'id_barang' => 'required|array',
            'id_barang.*' => 'required|integer',
            'jumlah' => 'required|array|min:1',
            'jumlah.*' => 'required|numeric|min:1',
            'keterangan' => 'nullable',
            'tanggal_request' => 'required'
        ], [
            'id_barang.*.required' => "Barang wajib dipilih",
            'jumlah.*.required' => "Jumlah yang diminta wajib diisi",
            'tanggal_request.required' => 'Tanggal Permintaan wajib diisi'
        ]);

        $idBarang = $request->id_barang;
        $jumlah = $request->jumlah;

        $last = ProductionRequestHeader::orderBy('kd_production_request', 'desc')->first();
        if ($last) {
            $nomor = (int) substr($last->kd_production_request, 2) + 1;
        } else {
            $nomor = 1;
        }
        $kode = 'RP' . str_pad($nomor, 3, '0', STR_PAD_LEFT);

        try {

            DB::transaction(function () use ($request, $idBarang, $jumlah, $kode) {
                ProductionRequestHeader::create([
                    'kd_production_request' => $kode,
                    'keterangan' => $request->keterangan,
                    'tanggal_request' => $request->tanggal_request,
                    'user_id' => Auth::id()
                ]);


                foreach ($idBarang as $index => $item) {
                    $jumlahDiminta = $jumlah[$index];
                    $barang = Barangmaster::where('id_barang', $item)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if (
                        strtolower($barang->satuan) !== 'kg' &&
                        !ctype_digit((string) $jumlah[$index])
                    ) {
                        throw new Exception($barang->nama_barang . " satuannya : " . $barang->satuan  . ', wajib memasukan bilangan bulat.');
                    }

                    $minimumstok = strtolower($barang->satuan) === 'kg' ? 25 : 15;
                    $sisastok = $barang->stok - $jumlahDiminta;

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

                    if ($barang->stok < $jumlahDiminta) {
                        throw new Exception("Stok tidak mencukupi " . " Barang : "
                            . $barang->nama_barang . " Permintaan : " .
                            $jumlahDiminta .
                            " Stok yang tersedia : "
                            .  rtrim(rtrim(number_format($barang->stok, 2, '.', ''), '0'), '.'));
                    }

                    ProductionRequestDetail::create([
                        'kd_production_request' => $kode,
                        'id_barang' => $item,
                        'jumlah_yang_diminta' => $jumlah[$index]
                    ]);
                }

                History::create([
                    'user_id' => Auth::id(),
                    'keterangan' => Auth::user()->name . ' Mengirim permintaan barang dengan kode :' . $kode,
                    'tanggal' => Carbon::now()
                ]);
            });

            return redirect('/production-request')->with('success', 'Data berhasil tambah');
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function delete($id)
    {
        ProductionRequestDetail::where('kd_production_request', $id)->delete();
        $header = ProductionRequestHeader::where('kd_production_request', $id)->firstOrFail();

        History::create([
            'user_id' => Auth::id(),
            'keterangan' => Auth::user()->name . ' Menghapus permintaan barang dengan kode :' . $header->kd_production_request,
            'tanggal' => Carbon::now()
        ]);

        $header->delete();

        return redirect('/production-request')->with('success', 'Data berhasil dihapus');
    }

    public function detail($id)
    {
        $itemHeader = ProductionRequestHeader::with(['production_request_detail.barang_master', 'user'])
            ->where('kd_production_request', $id)
            ->firstOrFail();

        return view('barang.detail-production-request', [
            'title' => 'Detail Permintaan Produksi',
            'itemHeader' => $itemHeader,
            'itemDetail' => $itemHeader->production_request_detail
        ]);
    }

    public function search(Request $request)
    {
        $keyword = $request->keyword;

        $productionRequest = ProductionRequestHeader::when($keyword !== '', fn($q) => $q->where('kd_production_request', 'like', "%{$keyword}%"))
            ->latest()
            ->get();

        return response()->json([
            'html' => view('barang.table.table-production-request', [
                'data' => $productionRequest
            ])->render()
        ]);
    }
}
