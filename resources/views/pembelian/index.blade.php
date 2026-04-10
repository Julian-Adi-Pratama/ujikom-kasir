@extends('main')
@section('title', 'Penjualan')
@section('breadcrumb', 'Penjualan')
@section('page-title', 'Daftar Penjualan')

@section('content')
<div class="container my-4">
    <div class="card shadow-sm rounded-3">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="d-flex align-items-center gap-2">
                    <!-- Search Input -->
                    <form method="GET" action="{{ route('pembelians.index') }}" class="d-flex align-items-center">
                        <input type="hidden" name="limit" value="{{ request('limit', 10) }}">
                        <input type="text" name="search" class="form-control form-control-sm rounded-5" placeholder="Search Product" value="{{ request('search') }}">
                    </form>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <!-- Dropdown for Tampilkan -->
                    <form method="GET" action="{{ route('pembelian.search') }}" class="d-flex align-items-center">
                        <select name="limit" class="form-select form-select-sm" onchange="this.form.submit()">
                            @foreach([10, 25, 50, 100] as $val)
                                <option value="{{ $val }}" {{ request('limit') == $val ? 'selected' : '' }}>{{ $val }}</option>
                            @endforeach
                        </select>
                    </form>

                    <!-- Export Button -->
                    @if (Auth::user()->role == 'kasir')
                    <div class="dropdown">
                        <button class="btn btn-secondary btn-sm dropdown-toggle" type="button" id="exportDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            Export
                        </button>
                        <ul class="dropdown-menu" aria-labelledby="exportDropdown">
                            <li><a class="dropdown-item" href="{{ route('formatexcel') }}">
                                <i class="mdi mdi-file-excel-box-outline"></i>
                                Export to Excel
                            </a></li>
                            {{-- <li><a class="dropdown-item" href="{{ route('formatpdf', ['id' => 'all']) }}">Export to PDF</a></li> --}}
                        </ul>
                    </div>

                    <!-- Add Product Button -->
                        <a class="btn btn-primary btn-sm d-flex align-items-center gap-1" href="{{ route('pembelians.create') }}">
                            Tambah Penjualan
                        </a>
                    @endif
                </div>
            </div>

            <table class="table">
                <thead>
                    <tr>
                        <th scope="col" class="text-center">#</th>
                        <th scope="col" class="text-center">Invoice Number</th>
                        <th scope="col" class="text-center">Nama Pelanggan</th>
                        <th scope="col" class="text-center">Tanggal Penjualan</th>
                        <th scope="col" class="text-center">Total Harga</th>
                        <th scope="col" class="text-center">Dibuat Oleh</th>
                        <th scope="col" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $id = ($transaction->currentPage() - 1) * $transaction->perPage();
                    @endphp
                    @foreach ($transaction as $key => $item)
                    <tr>
                        <th scope="row" class="text-center">{{ $id + $key + 1 }}</th>
                        <th scope="row" class="text-center">{{ $item->invoice_number }}</th>
                        <td class="text-center">
                            {{ $item->member ? $item->member->name : 'Non Member' }}
                        </td>
                        <td class="text-center">{{ $item->created_at->format('Y M d') }}</td>
                        <td class="text-center">Rp {{ number_format($item->total_price, 0, ',', '.') }}</td>
                        <td class="text-center">{{ $item->user->name }}</td>
                        <td class="text-center">
                            <div class="dropdown">
                                <button class="btn btn-light border-0" type="button" id="dropdownMenuButton{{ $item->id }}" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="mdi mdi-dots-vertical"></i>
                                </button>
                                <ul class="dropdown-menu" aria-labelledby="dropdownMenuButton{{ $item->id }}">
                                    <li>
                                        <button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#modalDetail{{ $item->id }}">
                                            <i class="mdi mdi-eye-outline me-2"></i> Lihat
                                        </button>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="{{ route('formatpdf', $item->id) }}">
                                            <i class="mdi mdi-download-outline me-2"></i> Unduh Bukti
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="d-flex justify-content-center">
                {{ $transaction->withQueryString()->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
</div>

@foreach ($transaction as $item)
<!-- Modal Detail Penjualan -->
<div class="modal fade" id="modalDetail{{ $item->id }}" tabindex="-1" aria-labelledby="modalDetailLabel{{ $item->id }}"
    aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalDetailLabel{{ $item->id }}">Detail Penjualan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <p>Member Status : <strong>{{ $item->member ? 'Member' : 'Non Member' }}</strong></p>
                    <p>No. HP : {{ $item->member->phone_number ?? '-' }}</p>
                    <p>Poin Yang Digunakan : {{ $item->poin ?? '-' }}</p>
                    <p>Bergabung Sejak : {{ $item->member ? \Carbon\Carbon::parse($item->member->created_at)->format('d F Y') : '-' }}</p>
                </div>

                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Nama Produk</th>
                            <th>Qty</th>
                            <th>Harga</th>
                            <th>Sub Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($item->details as $detail)
                        <tr>
                            <td>{{ $detail->product->name }}</td>
                            <td>{{ $detail->qty }}</td>
                            <td>Rp {{ number_format($detail->product->price, 0, ',', '.') }}</td>
                            <td>Rp {{ number_format($detail->qty * $detail->product->price, 0, ',', '.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="text-end"><strong>Total</strong></td>
                            <td><strong>Rp {{ number_format($item->total_price, 0, ',', '.') }}</strong></td>
                        </tr>
                    </tfoot>
                </table>

                <p class="mt-3 text-muted"><small>Dibuat pada : {{ $item->created_at }}<br>Oleh : {{ $item->user->name }}</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endforeach

@endsection
