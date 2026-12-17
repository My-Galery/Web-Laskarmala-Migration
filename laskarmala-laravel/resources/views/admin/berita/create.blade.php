@extends('layouts.berita-admin')
@section('title', 'Berita baru')
@section('content')<div class="mb-6 flex flex-wrap items-end justify-between gap-4"><h1 class="text-2xl font-extrabold tracking-tight">Tulis berita</h1></div>@include('admin.berita.form', ['item' => null, 'body' => old('body', '')])@endsection
