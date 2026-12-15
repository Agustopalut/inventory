@extends('layout.home')

@section('content')
    <div class="row align-middle">
        <div class="col-md-6">
            <h1 class="mt-4">Detail Data barang keluar</h1>
        </div>
        <div class="col-md-6 text-end mt-4">
            <a href="/barang-keluar" class="btn btn-primary">Kembali</a>
        </div>
    </div>
    <div class="row mt-2">
        <div class="col-md-2">
            <span>Kode Barang Keluar</span>
        </div>
        <div class="col-sm-1">
            <span>:</span>
        </div>
        <div class="col-md-4">
            <input type="text" class="form form-control border-top-0 border-start-0 border-end-0 border border-dark"
                readonly value="{{ $itemHeader->kd_barang_keluar }}">
        </div>
        <div class="col-md-5"></div>
    </div>
    <div class="row mt-2">
        <div class="col-md-2">
            <span>Tanggal keluar</span>
        </div>
        <div class="col-sm-1">
            <span>:</span>
        </div>
        <div class="col-md-4">
            <input type="text" class="form form-control border-top-0 border-start-0 border-end-0 border border-dark"
                readonly value="{{ \Carbon\Carbon::parse($itemHeader->tanggal_keluar)->translatedFormat('d F Y')  }}">
        </div>
        <div class="col-md-5"></div>
    </div>
    <div class="row mt-2">
        <div class="col-md-2">
            <span>Tujuan</span>
        </div>
        <div class="col-sm-1">
            <span>:</span>
        </div>
        <div class="col-md-4">
            <input type="text" class="form form-control border-top-0 border-start-0 border-end-0 border border-dark"
                readonly value="{{ $itemHeader->tujuan }}">
        </div>
        <div class="col-md-5"></div>
    </div>
    <div class="row mt-2">
        <div class="col-md-2">
            <span>Dicatat oleh</span>
        </div>
        <div class="col-sm-1">
            <span>:</span>
        </div>
        <div class="col-md-4">
            <input type="text" class="form form-control border-top-0 border-start-0 border-end-0 border border-dark"
                readonly value="{{ ucfirst($itemHeader->users->name) }}">
        </div>
        <div class="col-md-5"></div>
    </div>
    <div class="row mt-2">
        <div class="col-md-2">
            <span>Keterangan</span>
        </div>
        <div class="col-sm-1">
            <span>:</span>
        </div>
        <div class="col-md-4">
        </div>
        <div class="col-md-5"></div>
    </div>
    <div class="row mt-2">
        <div class="col-md-12">
            <textarea name="" id="" class="textarea-no-resize" style="resize:none;" cols="120" rows="5" draggable="off" readonly>{{ $itemHeader->keterangan }}</textarea>
        </div>
    </div>

    <div class="card mt-4">

        <table class="table">
            <thead>
                <tr>
                    <th class="text-center">No</th>
                    <th class="text-center">Kode Barang masuk</th>
                    <th class="text-center">Nama barang</th>
                    <th class="text-center">Jumlah yang diambil</th>
                    <th class="text-center">Satuan</th>
                    <th class="text-center">Harga satuan</th>
                    <th class="text-center">Subtotal</th>
                </tr>
            </thead>
            <tbody>

                @foreach ($itemDetail as $item)
                    <tr>
                        <th class="text-center">{{ $loop->iteration }}</th>
                        <td class="text-center"><input type="text" value="{{ $item->barang_masuk->kd_barang_masuk }}"
                                class="form-control-sm border-0 text-center" readonly></td>
                        <td class="text-center"><input type="text" class="form-control-sm text-center border-0"
                                value="{{ $item->barang_masuk->barang_master->nama_barang }}" readonly></td>

                        <td class="text-center">
                            @if (strtolower($item->barang_masuk->barang_master->satuan) == 'kg')
                                {{ rtrim(rtrim(number_format($item->jumlah_yang_diambil, 2, '.', ''), '0'), '.') }}
                            @else
                                {{ number_format($item->jumlah_yang_diambil, 0, ',', '.') }}
                            @endif
                        </td>


                        <td class="text-center">{{ $item->barang_masuk->barang_master->satuan }}</td>
                        <td class="text-center">Rp{{ number_format($item->barang_masuk->harga_satuan, 0, ',', '.') }}</td>
                        <td class="text-center">
                            Rp{{ number_format($item->barang_masuk->harga_satuan * $item->jumlah_yang_diambil, 0, ',', '.') }}
                        </td>
                    </tr>
                @endforeach

            </tbody>
        </table>
    </div>
@endsection
