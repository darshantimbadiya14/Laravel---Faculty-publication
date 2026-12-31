@extends('layouts.app')

@section('title', 'Edit Publication')

@section('content')
<h1 class="h3 mb-3">Edit Publication</h1>
<div class="card"><div class="card-body">
    <form action="{{ route('publications.update', $publication) }}" method="POST" enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')
        @include('publications._form')
    </form>
</div></div>
@endsection
