@extends('main')
@section('title', 'Result Member Page')
@section('breadcrumb', 'Penjualan')
@section('page-title', 'Invoice')

@section('content')
<div class="container">
    <div class="card p-4 shadow-sm">
        <!-- Header Invoice -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <!-- <div>
                <h6 class="fw-bold">{{ $member->phone_number ?? '-' }}</h6>
                <p class="mb-0">MEMBER SEJAK: {{ now()->format('d M Y') }}</p>
                <p class="mb-0">MEMBER POIN: {{ $poinUsed }}</p>
            </div> -->
            <div>
                <h5 class="fw-bold">Invoice - #{{ $invoiceNumber }}</h5>
                <span class="text-muted">{{ now()->format('d M Y') }}</span>
            </div>
        </div>

        <!-- Tabel Produk -->
        <table class="table">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Harga</th>
                    <th>Qty</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sellingData as $sell)
                <tr>
                    <td>{{ $sell['product_name'] }}</td>
                    <td>Rp {{ number_format($sell['price'], 0, ',', '.') }}</td>
                    <td>{{ $sell['qty'] }}</td>
                    <td>Rp {{ number_format($sell['sub_total'], 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

       <!-- Informasi Tambahan -->
        <div class="row mt-4 align-items-stretch">
            <div class="col-md-8 bg-light p-4 rounded-start">
                <div class="row">
                    <div class="col-md-4 mb-2">
                        <small class="text-muted text-uppercase">Poin Digunakan</small>
                        <div class="fw-bold">{{ number_format($poinUsed, 0, ',', '.') }}</div>
                    </div>
                    <div class="col-md-4 mb-2">
                        <small class="text-muted text-uppercase">Kasir</small>
                        <div class="fw-bold">{{ $userName }}</div>
                    </div>
                    <div class="col-md-4 mb-2">
                        <small class="text-muted text-uppercase">Kembalian</small>
                        <div class="fw-bold {{ $kembalian < 0 ? 'text-danger' : 'text-success' }}">Rp {{ number_format($kembalian, 0, ',', '.') }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 bg-dark text-white text-center d-flex flex-column justify-content-center rounded-end p-3">
                <small class="text-uppercase">Total</small>
                <h3 class="fw-bold text-white m-0">Rp {{ number_format($totalPrice, 0, ',', '.') }}</h3>
            </div>
        </div>


        <!-- Tombol Navigasi -->
        <div class="d-flex justify-content-end mt-4">
            <button class="btn btn-secondary me-2">
                <a href="{{ route('pembelians.index') }}" class="text-white text-decoration-none">Kembali</a>
            </button>
            <a href="{{ route('formatpdf', $transaction->id) }}" class="btn btn-primary">Unduh</a>
        </div>
    </div>
</div>
@endsection
