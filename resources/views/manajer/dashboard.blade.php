@extends('layouts.app')

@section('title', 'Dashboard Manajer')
@section('page_title', 'Dashboard Manajer')
@section('page_subtitle', 'Tarif dan laporan akan tersedia di Fase 3')

@section('content')
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-8 text-gray-600">
    Selamat datang, {{ auth()->user()->name }}. Menu Tarif &amp; Zona dan Laporan akan ditambahkan pada Fase 3.
</div>
@endsection
