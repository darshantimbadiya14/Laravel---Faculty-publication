@extends('layouts.app')

@section('title', 'Add Faculty')

@section('content')
<h1 class="h3 mb-3">Add Faculty Member</h1>
<div class="card"><div class="card-body">
    <form action="{{ route('faculties.store') }}" method="POST" novalidate>
        @csrf
        @include('faculties._form')
    </form>
</div></div>
@endsection
