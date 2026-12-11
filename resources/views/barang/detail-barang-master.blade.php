@extends('layout.home')

@section('content')
    <h1 class="mt-4">Detail Barang Utama</h1>

    <div class="card mt-4">
        <form action="/barang-master" method="post">
            @csrf
            <div class="card-header text-end">
                <a href="/barang-master" class="btn btn-primary btn-sm" type="submit" name="submit">Kembali</a>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class=" col-md-6 mb-3">
                        <label for="exampleInputEmail1" class="form-label text-capitalize">Nama barang</label>
                        <input type="text" class="form-control text-capitalize
                        name="nama_barang"
                            id="exampleInputEmail1" value="{{ $data->nama_barang }}" readonly disabled>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="exampleInputPassword1" class="form-label">Satuan</label>
                        <input type="text" class="form-control text-capitalize" value="{{ $data->satuan }}" readonly disabled>
                    </div>
                </div>

                <div class="row">
                    <div class=" col-md-6 mb-3">
                        <label for="exampleInputEmail1" class="form-label text-capitalize">Stok</label>
                        <input type="text" class="form-control text-capitalize
                        name="nama_barang"
                            id="exampleInputEmail1" value="{{ strtolower($data->satuan) === 'kg' ? rtrim(rtrim(number_format($data->stok, 2, '.', ''), '0'), '.') : number_format($data->stok, 0, ',', '.') }}" readonly disabled>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="exampleInputPassword1" class="form-label">Dicatat Oleh :</label>
                        <input type="text" class="form-control text-capitalize" value="{{ ucfirst($data->user->name) }}" readonly disabled>
                    </div>
                </div>

            </div>
        </form>
    </div>
@endsection
