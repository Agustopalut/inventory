@extends('layout.home')

@section('content')
    <div class="container-fluid">

        <h1 class="mb-4">Tambah Stok Opname</h1>

        <form action="{{ url('/input/stok-opname') }}" method="POST">
            @csrf

            {{-- Tanggal dan Keterangan Opname --}}
            <div class="row mb-4">

                <div class="col-md-4">
                    <label for="tanggal_opname" class="form-label">
                        Tanggal Opname
                    </label>

                    <input type="date" name="tanggal_opname" id="tanggal_opname" class="form-control"
                        value="{{ old('tanggal_opname') }}" required>

                    @error('tanggal_opname')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="col-md-8">
                    <label for="keterangan" class="form-label">
                        Keterangan
                    </label>

                    <textarea name="keterangan" id="keterangan" class="form-control" rows="2"
                        placeholder="Masukkan keterangan stok opname...">{{ old('keterangan') }}</textarea>

                    @error('keterangan')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

            </div>

            @php
                $rowIndex = 0;
            @endphp

            {{-- Pengelompokan Barang dan Batch --}}
            @forelse ($item as $batches)
                @php
                    $barang = $batches->first()->barang_master;
                @endphp

                <div class="card shadow-sm mb-4">

                    {{-- Nama Barang --}}
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            {{ $loop->iteration }}.
                            {{ $barang->nama_barang }}
                        </h5>
                    </div>

                    <div class="card-body p-0">

                        <div class="table-responsive">
                            <table class="table table-bordered table-hover mb-0">

                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center" width="6%">No</th>
                                        <th width="18%">Kode Batch</th>
                                        <th width="22%">Tanggal Masuk</th>
                                        <th width="42%">Stok Fisik</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    @foreach ($batches as $batch)
                                        <tr>

                                            <td class="text-center">
                                                {{ $loop->iteration }}
                                            </td>

                                            <td>
                                                {{ $batch->kd_barang_masuk }}
                                            </td>

                                            <td>
                                                {{ \Carbon\Carbon::parse($batch->tanggal_masuk)->translatedFormat('d F Y') }}
                                            </td>
                                            <td>

                                                {{-- Identitas Batch --}}
                                                <input type="hidden" name="kd_barang_masuk[]"
                                                    value="{{ $batch->kd_barang_masuk }}">

                                                {{-- Input Stok Fisik --}}
                                                <div class="input-group">

                                                    <input type="number" name="stok_fisik[]"
                                                        class="form-control @error('stok_fisik.' . $rowIndex) is-invalid @enderror"
                                                        placeholder="Masukkan jumlah..." min="0"
                                                        step="{{ strtolower($barang->satuan) == 'kg' ? '0.01' : '1' }}"
                                                        value="{{ old('stok_fisik.' . $rowIndex) }}" required>

                                                    <span class="input-group-text">
                                                        {{ $barang->satuan }}
                                                    </span>

                                                    @error('stok_fisik.' . $rowIndex)
                                                        <div class="invalid-feedback">
                                                            {{ $message }}
                                                        </div>
                                                    @enderror

                                                </div>

                                            </td>

                                        </tr>

                                        @php
                                            $rowIndex++;
                                        @endphp
                                    @endforeach

                                </tbody>

                            </table>
                        </div>

                    </div>
                </div>

            @empty

                <div class="alert alert-warning">
                    Belum terdapat batch barang yang memiliki sisa stok.
                </div>
            @endforelse

            {{-- Tombol --}}
            @if ($rowIndex > 0)
                <div class="d-flex justify-content-between mb-4">

                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i>
                        Kirim Pengajuan
                    </button>

                </div>
            @endif

        </form>

    </div>
@endsection
@push('scripts')
    @if (session('error'))
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Gagal',
                text: "{{ session('error') }}",
                confirmButtonColor: '#3085d6'
            });
        </script>
    @endif
@endpush
