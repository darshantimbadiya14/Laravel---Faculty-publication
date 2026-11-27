@extends('layouts.app')

@section('title', 'Edit Faculty')

@section('content')
<h1 class="h3 mb-3">Edit Faculty Member</h1>
<div class="card"><div class="card-body">
    <form action="{{ route('faculties.update', $faculty) }}" method="POST" novalidate>
        @csrf
        @method('PUT')
        @include('faculties._form')
    </form>
</div></div>
@endsection
