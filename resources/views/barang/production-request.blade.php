@extends('layout.home')

@section('content')
    <h1 class="mt-4">Permintaan Produksi</h1>

    <div class="row mt-4">
        @can('input-production-request')
            <div class="col-md-9">
                <a href="/input/production-request" class="btn btn-primary">Tambah permintaan</a>
            </div>
        @endcan

        <div class="col-md-3">
            <input type="text" id="searchRequest" name="keyword" class="form-control-md w-70 form-control left cari-user" placeholder="Cari...">
        </div>
    </div>
    <table class="table mt-4">
        <thead>
            <tr>
                <td class="text-center" scope="col-md-2">No</td>
                <td class="text-center" scope="col-md-4">Kode Permintaan</td>
                <td class="text-center" scope="col-md-2">Tanggal Permintaan</td>
                <td class="text-center" scope="col-md-2">Total Barang</td>
                <td class="text-center" scope="col-md-2">Diajukan Oleh</td>
                <td class="text-center" scope="col-md-2">Aksi</td>
            </tr>
        </thead>
        <tbody id="tableProduction">
            @include('barang.table.table-production-request')
        </tbody>
    </table>
@endsection

@push('scripts')
<script>
        document.addEventListener('DOMContentLoaded', function() {

            const searchInput = document.getElementById('searchRequest');
            const tableBody = document.getElementById('tableProduction');

            let timeout = null;

            searchInput.addEventListener('input', function() {

                clearTimeout(timeout);

                timeout = setTimeout(() => {

                    const keyword = searchInput.value;

                    fetch(
                            `{{ route('production.search') }}?keyword=${encodeURIComponent(keyword)}`)
                        .then(response => {
                            if (!response.ok) {
                                throw new Error('Terjadi kesalahan saat mencari data.');
                            }

                            return response.json();
                        })
                        .then(data => {
                            tableBody.innerHTML = data.html;
                        })
                        .catch(error => {
                            console.error("terjadi kesalahan : ",error);
                        });

                }, 300);

            });

        });
    </script>
    @if (session('success'))
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                text: "{{ session('success') }}",
                confirmButtonColor: '#3085d6'
            });
        </script>
    @endif

    @if (session('error'))
        <script>
            Swal.fire({
                icon: 'danger',
                title: 'Gagal',
                text: "{{ session('error') }}",
                confirmButtonColor: '#3085d6'
            });
        </script>
    @endif

    @if (session('pending'))
        <script>
            Swal.fire({
                icon: 'warning',
                title: 'Berhasil',
                text: "{{ session('pending') }}",
                confirmButtonColor: '#3085d6'
            });
        </script>
    @endif
@endpush
