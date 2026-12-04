@extends('layouts.app')
@section('content')
<section>
<h1>{{ __('ui.settings') }}</h1>
<h2>{{ __('ui.production_publishing') }}</h2>
<p>{{ __('ui.production_help') }}</p>
<p>{{ __('ui.production_server') }}: <strong>{{ config('market.production_enabled') === true ? __('ui.enabled') : __('ui.disabled') }}</strong></p>
@if($productionDestination)
<p><strong>{{ $productionDestination->name }}</strong> · {{ $productionDestination->chat_id }} · production / public</p>
<p>{{ __('ui.production_owner') }}: <strong>{{ $productionDestination->enabled ? __('ui.enabled') : __('ui.disabled') }}</strong></p>
<form method="post" action="/dashboard/settings/production" class="form-stack form-panel">
@csrf
<x-select name="enabled" :label="__('ui.production_owner')" :options="[0=>__('ui.disabled'),1=>__('ui.enabled')]" :value="(int)$productionDestination->enabled" />
<x-field name="approval_note" :label="__('ui.production_note')" :required="false" />
<button class="button secondary">{{ __('ui.save_production') }}</button>
</form>
@else
<p>{{ __('ui.production_missing') }}</p>
@endif
</section>
<h2>{{ __('ui.feature_gates') }}</h2><p>{{ __('ui.gate_help') }}</p>@foreach($settings as $s)<form method="post" action="/dashboard/settings" class="gate-form">@csrf<input type="hidden" name="key" value="{{ $s->key }}"><h3>{{ __('ui.'.$s->key) }}</h3><x-select name="enabled" :options="[0=>__('ui.disabled'),1=>__('ui.enabled')]" :value="(int)$s->enabled" /><x-field name="approval_note" :required="false" :value="$s->approval_note" /><button class="button secondary">{{ __('ui.save') }}</button></form>@endforeach
<h2>{{ __('ui.destination') }}</h2>@foreach($destinations as $d)<p>{{ $d->name }} · {{ $d->chat_id }} · {{ $d->mode }} / {{ $d->scope }} · {{ $d->enabled?__('ui.enabled'):__('ui.disabled') }}</p>@endforeach
<h2>{{ __('ui.audit') }}</h2><div class="table-wrap"><table><thead><tr><th>{{ __('ui.date') }}</th><th>Staff ID</th><th>Action</th><th>Subject</th></tr></thead><tbody>@foreach($events as $e)<tr><td>{{ \App\Services\MarketClock::display($e->created_at) }}</td><td>{{ $e->user_id }}</td><td>{{ $e->action }}</td><td>{{ $e->subject }}</td></tr>@endforeach</tbody></table></div>{{ $events->links() }}
@endsection
