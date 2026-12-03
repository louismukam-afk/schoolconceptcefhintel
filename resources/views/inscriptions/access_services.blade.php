@extends('skeleton')
@section('sub-content')
<div class="container-fluid"><h3>Services de controle des acces - {{ session('campus_nom') }}</h3>
<a href="{{ url('/inscriptions/acces/rapport') }}">Rapport des acces</a>
@if(session('access_message')) <div class="alert alert-success">{{ session('access_message') }}</div> @endif
@if(count($errors)) <div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div> @endif
<form method="post" action="{{ url('/inscriptions/acces/services') }}">
<input type="hidden" name="_token" value="{{ csrf_token() }}">
<div class="form-group"><label>Nom du service</label><input class="form-control" name="nom" maxlength="255" value="{{ old('nom') }}" required></div>
<div class="form-group"><label>Description</label><textarea class="form-control" name="description">{{ old('description') }}</textarea></div>
<div class="checkbox"><label><input type="checkbox" name="requires_period" value="1" {{ old('requires_period') ? 'checked' : '' }}> Service de scolarit&eacute; : toute autorisation exige une p&eacute;riode</label></div>
<button type="submit" class="btn btn-primary">Creer le service</button></form>
<h4>Services du campus</h4><table class="table table-bordered"><thead><tr><th>Nom</th><th>Description</th><th>Autorisations de scolarit&eacute;</th></tr></thead><tbody>
@forelse($services as $service)<tr><td>{{ $service->nom }}</td><td>{{ $service->description }}</td><td><form method="post" action="{{ url('/inscriptions/acces/services/'.$service->id.'/periode') }}" class="form-inline"><input type="hidden" name="_token" value="{{ csrf_token() }}"><label><input type="checkbox" name="requires_period" value="1" {{ $service->requires_period ? 'checked' : '' }}> P&eacute;riode obligatoire</label> <button class="btn btn-default btn-sm">Enregistrer</button></form></td></tr>@empty<tr><td colspan="3">Aucun service.</td></tr>@endforelse
</tbody></table></div>
@endsection
@section('breadcrumb')<li class="active">Services de controle des acces</li>@endsection
