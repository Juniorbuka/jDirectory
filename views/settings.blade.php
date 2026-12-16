@extends('directory::layout')

@section('buttons')
<div id="actions">
<div class="btn-group">

<a href="{{ route('directory::index') }}" class="btn btn-secondary">
{!! \Jevo\JDirectory\JDirectory::icon('arrow-left', 'fa-arrow-left') !!}
<span>До каталогу</span>
</a>

<a href="javascript:;" class="btn btn-success" onclick="location.reload();">
{!! \Jevo\JDirectory\JDirectory::icon('refresh', 'fa-refresh') !!}
<span>@lang('directory::messages.refresh')</span>
</a>

</div>
</div>
@endsection

@section('body')

<div class="tab-page" id="tab_settings">

<h2 class="tab">
{!! \Jevo\JDirectory\JDirectory::icon('settings', 'fa-cog') !!}
Налаштування каталогів
</h2>

<script>
tpModule.addTabPage(document.getElementById('tab_settings'));
</script>

<div class="sectionBody">

<p>
Тут будуть налаштування каталогів JDirectory.
</p>

<table class="table data nowrap">
<thead>
<tr>
<th width="80">ID</th>
<th>Каталог</th>
<th width="220">Батьківський ресурс</th>
<th width="160">Дії</th>
</tr>
</thead>

<tbody>

@foreach($configs as $config)
<tr>
<td>{{ $config['resource'] }}</td>

<td>
<strong>{{ $config['name'] }}</strong>
</td>

<td>
#{{ $config['resource'] }}
</td>

<td>
<button class="btn btn-sm btn-secondary" disabled>
{!! \Jevo\JDirectory\JDirectory::icon('pencil', 'fa-pencil') !!}
Редагувати
</button>
</td>
</tr>
@endforeach

</tbody>
</table>

<hr>

<button class="btn btn-success" disabled>
{!! \Jevo\JDirectory\JDirectory::icon('plus', 'fa-plus') !!}
Додати каталог
</button>

</div>

</div>

@endsection
