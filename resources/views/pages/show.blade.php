@extends('layouts.site')

@section('content')
    @include($page->templateView(), ['page' => $page])
@endsection
