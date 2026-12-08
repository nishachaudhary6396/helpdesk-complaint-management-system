@extends('layouts.app')

@section('title', 'New User')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h1 class="h3 mb-3">New user</h1>
            <div class="card"><div class="card-body">
                @include('users._form', ['action' => route('users.store'), 'method' => 'POST'])
            </div></div>
        </div>
    </div>
@endsection
