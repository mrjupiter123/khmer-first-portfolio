@extends('layouts.app')
@section('content')
<section class="page-container reading"><h1>{{ __('ui.public_performance') }}</h1><p>{{ $report['date'] }} ICT</p><p>{{ __('ui.recap_help') }}</p><dl class="definition-list">@foreach($report['counts'] as $k=>$v)<dt>{{ __('ui.'.$k) }}</dt><dd>{{ $v }}</dd>@endforeach</dl><p>{{ __('ui.risk') }}</p><p>Signal outcomes are not money earned. Includes sample records, labelled on individual signals.</p></section>
@endsection
