@extends('layout.home')

@section('content')
    <form action="/update/approval/stok-opname/{{ $id }}/{{ $aksi }}" method="post">
        @csrf
        @method('PATCH')
        <div class="row align-middle">
            <div class="col-md-6">
                <h1 class="mt-4"> Persetujuan {{ $aksi }} Stok Opname </h1>
            </div>
            <div class="col-md-6 text-end mt-4">
                <button type="submit" class="btn btn-primary" name="submit">Simpan</button>
            </div>
        </div>
        <input type="hidden" name="id_request" value="{{ $id_request }}">
        <div class="row mt-1">
            <div class="col-md-2">
                <span>Kode Transaksi</span>
            </div>
            <div class="col-sm-1">
                <span>:</span>
            </div>
            <div class="col-md-4">
                <input type="text" class="form form-control border-top-0 border-start-0 border-end-0 border border-dark"
                    readonly value="{{ $kode }}">
            </div>
            <div class="col-md-5"></div>
        </div>
        <div class="row mt-1">
            <div class="col-md-2">
                <span>Tanggal Opname</span>
            </div>
            <div class="col-sm-1">
                <span>:</span>
            </div>
            <div class="col-md-4">
                <input type="text" class="form form-control border-top-0 border-start-0 border-end-0 border border-dark"
                    readonly value="{{ \Carbon\Carbon::parse($opnameHeader->tangga_opname)->translatedFormat('d F Y') }}">
            </div>
            <div class="col-md-5"></div>
        </div>
        <div class="row mt-1">
            <div class="col-md-2">
                <span>Diajukan oleh : </span>
            </div>
            <div class="col-sm-1">
                <span>:</span>
            </div>
            <div class="col-md-4">
                <input type="text" class="form form-control border-top-0 border-start-0 border-end-0 border border-dark"
                    readonly value="{{ ucfirst($opnameHeader->user->name) }}">
            </div>
            <div class="col-md-5"></div>
        </div>
        <div class="row align-middle">
            <div class="col-md-2 mt-2">
                <span>Status</span>
            </div>
            <div class="col-sm-1 mt-2">
                <span>:</span>
            </div>
            <div class="col-md-4">
                <select name="status" id=""
                    class="form-select mt-1 @error('status')
                            is-invalid
                        @enderror"
                    id="approval"">
                    <option value="" selected>Menunggu Persetujuan</option>
                    <option value="Disetujui">Disetujui</option>
                    <option value="Ditolak">Ditolak</option>
                </select>
                @error('status')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-md-5"></div>
        </div>
        <div class="row mt-1">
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
                <textarea name="" style="resize: none" class="form-control" id="" cols="120" rows="5"
                    draggable="off" readonly>{{ $opnameHeader->keterangan }}</textarea>
            </div>
        </div>

        @php
            $rowIndex = 0;
        @endphp

        {{-- Pengelompokan Barang dan Batch --}}
        @forelse ($opnameDetail->groupBy('id_barang') as $batches)
            @php
                $barang = $batches->first()->barang_master;
            @endphp

            <div class="card shadow-sm mb-4 mt-3">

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
                                    <th width="22%">Stok Sistem</th>
                                    <th width="22%">Stok Fisik</th>
                                    <th width="22%">Selisih</th>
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
                                            <div class="input-group">
                                                <input type="text" class="form-control"
                                                    value="{{ strtolower($batch->barang_master->satuan) === 'kg' ? rtrim(rtrim(number_format($batch->stok_sistem, 2, '.', ''), '0'), '.') : number_format($batch->stok_sistem, 0, ',', '.') }}"
                                                    readonly disabled>
                                                <span class="input-group-text">
                                                    {{ $barang->satuan }}
                                                </span>

                                            </div>

                                        </td>
                                        <td>

                                            {{-- Identitas Batch --}}
                                            <input type="hidden" value="{{ $batch->kd_barang_masuk }}">

                                            {{-- Input Stok Fisik --}}
                                            <div class="input-group">

                                                <input type="number"
                                                    class="form-control @error('stok_fisik.' . $rowIndex) is-invalid @enderror"
                                                    placeholder="Masukkan jumlah..." min="0"
                                                    value="{{ strtolower($batch->barang_master->satuan) === 'kg' ? rtrim(rtrim(number_format($batch->stok_fisik, 2, '.', ''), '0'), '.') : number_format($batch->stok_fisik, 0, ',', '.') }}" disabled readonly>

                                                <span class="input-group-text">
                                                    {{ $barang->satuan }}
                                                </span>

                                            </div>

                                        </td>
                                        @if ($batch->stok_fisik > $batch->stok_sistem)
                                            <td class="text-center">+{{ $batch->stok_fisik - $batch->stok_sistem }}</td>
                                        @elseif ($batch->stok_fisik < $batch->stok_sistem)
                                            <td class="text-center">{{ $batch->stok_fisik - $batch->stok_sistem }}</td>
                                        @else
                                            <td class="text-center">{{ $batch->stok_fisik - $batch->stok_sistem }}</td>
                                        @endif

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
            <div class="alert alert-warning mt-3">
                Tidak ada data detail opname.
            </div>
        @endforelse
    </form>
@endsection
@push('scripts')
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
