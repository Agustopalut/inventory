@extends('layout.home')

@section('content')
    <h1 class="mt-4">Detail Data Barang masuk : {{ $barang->kd_barang_masuk }}</h1>

    <div class="card mt-4">
        <div class="card-header text-end">
            <a href="/barang-masuk" class="btn btn-primary btn-sm">Kembali</a>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6 w-50">
                    <label for="namaBarang" class="form-label"> Nama Baarang </label>
                    <input type="text" class="form-control form-satuan" id="namaBarang"
                        value="{{ $barang->barang_master->nama_barang }}" disabled readonly>
                </div>
                <div class="col-md-6 w-50">
                    <label for="satuanBarang" class="form-label">Satuan </label>
                    <input type="text" class="form-control form-satuan" id="satuanBarang"
                        value="{{ $barang->barang_master->satuan }}" disabled readonly>
                </div>
            </div>
            <div class="row mt-5">
                <div class="col-md-6">
                    <label for="hargaSatuan" class="form-label">Harga satuan </label>
                    <input type="text" class="form-control" name="harga_satuan"
                        value="Rp{{ number_format($barang->harga_satuan, 0, ',', '.') }}" id="hargaSatuan" disabled
                        readonly>
                </div>
                <div class="col-md-6">
                    <label for="jumlahBarang" class="form-label">Jumlah Masuk </label>
                    <input type="text" class="form-control" name="jumlah" value="{{ $barang->jumlah }}"
                        id="jumlahBarang" disabled readonly>
                </div>
            </div>
            <div class="row mt-5">
                <div class="col-md-6">
                    <label for="subTotal" class="form-label">Subtotal </label>
                    <input type="text" class="form-control" id="subTotal" value="{{ $subtotal }}" disabled readonly>
                </div>
                <div class="col-md-6">
                    <label for="tanggalMasuk">Tanggal masuk</label>
                    <input type="text" class="form-control" name="tanggal_masuk" id="tanggalMasuk"
                        value="{{ \Carbon\Carbon::parse($barang->tanggal_masuk)->translatedFormat('d F Y')  }}" disabled readonly>
                </div>
            </div>
            <div class="row mt-5">
                <div class="col-md-6">
                    <label for="user" class="form-label">Dicatat oleh: </label>
                    <input type="text" class="form-control" id="user" value="{{ ucfirst($barang->user->name) }}" disabled
                        readonly>
                </div>
                <div class="col-md-6">
                    <label for="user" class="form-label">Sisa </label>
                    <input type="text" class="form-control" id="user"
                        value="{{ $barang->barang_master->satuan === 'Kg' ? rtrim(rtrim(number_format($barang->sisa, 2, '.', ''), '0'), '.') : number_format($barang->sisa , 0, '.', '') }}"
                        disabled readonly>
                </div>
            </div>

        </div>
    </div>
@endsection
