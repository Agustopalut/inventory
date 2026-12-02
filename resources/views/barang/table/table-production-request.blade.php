@forelse ($data as $item)
    <tr>
        <td class="text-center" scope="row">{{ $loop->iteration }}</td>
        <td class="text-center" scope="row">{{ $item->kd_production_request }}</td>
        <td class="text-center">
            {{ \Carbon\Carbon::parse($item->tanggal_request)->locale('id')->translatedFormat('d F Y, h:i : ' . strtoupper('a')) }}
        </td>
        <td class="text-center">{{ $item->production_request_detail->count() }}</td>
        <td class="text-center">{{ $item->user->name }}</td>
        <td class="text-center">
            <a href="{{ route('detail.production-request', ['id' => $item->kd_production_request]) }}"
                class="btn btn-success btn-sm">Lihat</a>
            @can('delete-production-request')
                <form action="{{ route('delete.production-request', ['id' => $item->kd_production_request]) }}"
                    class="d-inline" method="post">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm btn-delete">Hapus</button>
                </form>
            @endcan
        </td>
    </tr>
@empty
    <tr>
        <td colspan="8" class="text-center">
            Data Permintaan tidak ditemukan.
        </td>
    </tr>
@endforelse
