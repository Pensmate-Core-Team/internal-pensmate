@extends('layouts.app')
@section('title', $module['title'])
@section('section', $module['title'])
@section('content')
<a class="back-link" href="{{ route('dashboard.index') }}"><x-icon name="back"/>Dashboard</a>
<div class="page-heading">
    <div><h1>{{ $module['title'] }}</h1><p>Pratinjau fitur yang masih disiapkan.</p></div>
</div>
<section class="panel max-w-2xl" aria-labelledby="module-heading">
    <h2 id="module-heading">Yang direncanakan</h2>
    <ul class="mt-3">
        @foreach($module['features'] as $feature)
            <li class="dashboard-row justify-start"><x-icon :name="$module['icon']"/>{{ $feature }}</li>
        @endforeach
    </ul>
</section>
@endsection
