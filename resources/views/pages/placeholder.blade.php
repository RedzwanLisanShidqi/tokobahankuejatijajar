@extends('layouts.app')
@section('header_title', ucwords(str_replace('-', ' ', request()->path())))
@section('content')
<div class="bg-white p-8 rounded-3xl shadow-sm text-center">
    <h2 class="text-lg font-bold text-teal-900">Halaman Sedang Dalam Pengembangan</h2>
    <p class="text-sm text-gray-500 mt-2">Modul ini akan segera dibangun pada tahap berikutnya.</p>
</div>
@endsection