@extends('layouts.app')

@section('title', 'Edit Category')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <h1 class="h3 mb-3">Edit category</h1>
            <div class="card"><div class="card-body">
                @include('categories._form', ['action' => route('categories.update', $category), 'method' => 'PUT'])
            </div></div>
        </div>
    </div>
@endsection
