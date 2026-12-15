<?php

namespace App\Http\Controllers;

use App\Models\Barangmaster;
use App\Models\History;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class BarangmasterController extends Controller
{
    public function index()
    {

        $barang = Barangmaster::paginate(10);
        return view('barang.barang-master', [
            'title' => 'Barang Utama',
            'barangmaster' => $barang
        ]);
    }

    public function input()
    {
        return view('barang.add-barang-master', [
            'title' => 'Menambah Barang Utama'
        ]);
    }

    public function store(Request $request)
    {

        $validated = $request->validate([
            'nama_barang' => 'required|regex:/^[\pL\pN\s.-]+$/u|string|max:100|min:3|unique:barang_master,nama_barang',
            'satuan' => 'required|string|regex:/^[a-zA-Z\s]+$/',
        ], [
            'nama_barang.required' => 'nama barang wajib diisi',
            'nama_barang.unique' => 'Barang sudah terdaftar',
            'nama_barang.regex' => "Masukan nama barang dengan benar, tidak boleh menggunakan simbol atau angka",
            'satuan.required' => 'satuan wajib diisi',
            'satuan.regex' => "Satuan tidak boleh mengandung angka atau karakter khusus"
        ]);

        $namaBarang = ucwords(strtolower($validated['nama_barang']));
        $satuanBarang = ucwords(strtolower($validated['satuan']));

        $proses =  Barangmaster::create([
            'nama_barang' => $namaBarang,
            'satuan' => $satuanBarang,
            'user_id' => Auth::id()
        ]);

        // dd($proses);

        History::create([
            'user_id' => Auth::id(),
            'id_referensi' => $proses->id_barang,
            'keterangan' => Auth::user()->name . ' menambahkan barang ' . $validated['nama_barang'],
            'tanggal' => Carbon::now()
        ]);


        return redirect('/barang-master')->with('success', 'data berhasil disimpan');
    }

    public function update($id)
    {
        // dd($id);
        $barang = Barangmaster::findOrFail($id);

        return view('barang.update-barang-master', [
            'title' => 'Ubah Barang Utama',
            'barang' => $barang
        ]);
    }

    public function edit(Request $request, $id)
    {
        $validated = $request->validate([
            'nama_barang' => 'required',
            'satuan' => 'required',
        ], [
            'nama_barang.required' => 'nama barang wajib diisi',
            'satuan.required' => 'satuan wajib diisi'
        ]);


        $barang = Barangmaster::findOrFail($id);

        $barang->update([
            'nama_barang' => $validated['nama_barang'],
            'satuan' => $validated['satuan']
        ]);

        // dd($barang);
        History::create([
            'user_id' => Auth::id(),
            'id_referensi' => $barang->id_barang,
            'keterangan' => Auth::user()->name . ' melakukan update barang ' . $validated['nama_barang'],
            'tanggal' => Carbon::now()
        ]);

        return redirect('/barang-master')->with('success', 'Data berhasil di perbaharui');
    }

    public function destroy($id)
    {
        $barang = Barangmaster::findOrFail($id);

        $sudahDigunakan = $barang->barang_masuk()->exists() || $barang->stok_opname_detail()->exists();

        if($sudahDigunakan) {
             return redirect('/barang-master')
            ->with('error', 'Barang tidak dapat dihapus karena sudah memiliki transaksi barang masuk atau barang keluar atau stok opname.');
        }
        $namaBarang = $barang->nama_barang;
        $barang->delete();

        History::create([
            'user_id' => Auth::id(),
            'keterangan' => Auth::user()->name . ' menghapus barang ' . $namaBarang,
            'tanggal' => Carbon::now()
        ]);

        return redirect('/barang-master')->with('success', 'Data berhasil di hapus');
    }

    public function cetak()
    {
        $data = Barangmaster::with('user')->get();

        return view('barang.cetak-barang-master', [
            'title' => 'Cetak pdf barang utama',
            'data' => $data
        ]);
    }

    public function search(Request $request)
    {
        
        $keyword = $request->keyword;

        $barangmaster = Barangmaster::when($keyword !== '', fn ($q) => $q->where('nama_barang','like',"%{$keyword}%"))
        ->oldest()
        ->get();

        return response()->json([
            'html' => view('barang.table.table-barang-master',[
                'barangmaster' => $barangmaster
            ])->render()
        ]);
    }

    public function detail($id) {
        $data = Barangmaster::with('user')->where('id_barang',$id)->firstOrFail();

        return view('barang.detail-barang-master',[
            'title' => 'Detail Barang Utama',
            'data' => $data
        ]);
    }
}
