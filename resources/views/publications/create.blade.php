@extends('layouts.app')

@section('title', 'Add Publication')

@section('content')
<h1 class="h3 mb-3">Add Publication</h1>
<div class="card"><div class="card-body">
    <form action="{{ route('publications.store') }}" method="POST" enctype="multipart/form-data" novalidate>
        @csrf
        @include('publications._form')
    </form>
</div></div>
@endsection
