@extends('main')
@section('title', 'Produk')
@section('breadcrumb', 'Produk')
@section('breadcrumb', 'Tambah Produk')
@section('page-title', 'Tambah Produk')

@section('content')
<div class="container">
    <div class="card shadow-sm p-4 rounded-2">
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('products.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="name" class="form-label">Nama Produk <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="name" name="name" placeholder="Masukkan Nama Produk">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="image" class="form-label">Gambar Produk <span class="text-danger">*</span></label>
                    <input type="file" class="form-control" id="image" name="image" onchange="previewImage(event)">
                    <div class="mt-3">
                        <img id="imagePreview" src="#" alt="Preview Gambar" class="img-fluid rounded" style="display: none; max-width: 200px; height: 200px; object-fit: cover;">
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="price" class="form-label">Harga <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="price" name="price" placeholder="Masukkan Harga">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="stock" class="form-label">Stok <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="stock" name="stock" placeholder="Masukkan Stok">
                </div>
            </div>
            <div class="d-flex justify-content-end">
                <button type="submit" class="btn btn-primary mt-3 w-25 rounded-2">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
    const priceInput = document.getElementById('price');
    priceInput.addEventListener('keyup', function(e) {
        let value = this.value.replace(/[^,\d]/g, '');
        if (value) {
            this.value = formatRupiah(value, 'Rp. ');
        }
    });

    function formatRupiah(angka, prefix) {
        let numberString = angka.replace(/[^,\d]/g, '').toString(),
            split = numberString.split(','),
            sisa = split[0].length % 3,
            rupiah = split[0].substr(0, sisa),
            ribuan = split[0].substr(sisa).match(/\d{3}/gi);

        if (ribuan) {
            let separator = sisa ? '.' : '';
            rupiah += separator + ribuan.join('.');
        }

        rupiah = split[1] !== undefined ? rupiah + ',' + split[1] : rupiah;
        return prefix === undefined ? rupiah : (rupiah ? prefix + rupiah : '');
    }

    function previewImage(event) {
        const imagePreview = document.getElementById('imagePreview');
        const file = event.target.files[0];

        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                imagePreview.src = e.target.result;
                imagePreview.style.display = 'block';
            };
            reader.readAsDataURL(file);
        } else {
            imagePreview.src = '#';
            imagePreview.style.display = 'none';
        }
    }
</script>
@endsection