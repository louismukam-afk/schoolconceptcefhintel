@extends('skeleton')
@section('sub-content')
<a class="btn btn-default" href="{{ url('/eleves/releves_bts') }}">Retour aux relevés CEF</a>
<h3>Générer les attestations CEF Hintel</h3>
<p>Année : {{ session('year') }}@if($formationSession) — Session de formation : {{ $formationSession->libelle }}@endif</p>
<p>Choisissez un relevé sauvegardé. Les attestations sont établies pour les apprenants ayant au moins 10/20 ; la mention est calculée automatiquement à partir de la moyenne générale enregistrée.</p>
@if(count($errors))<div class="alert alert-danger"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@if($selectedGeneration && !$generations->contains('id', (int) $selectedGeneration))
<div class="alert alert-warning">Ce relevé n'est pas disponible dans l'année ou la session actuellement sélectionnée. Sélectionnez l'année et la session correspondantes.</div>
@endif
@if(!count($generations))
<div class="alert alert-info">Aucun relevé sauvegardé pour cette sélection. Générez et sauvegardez d'abord les relevés.</div>
@else
<form method="post" action="{{ url('/eleves/attestations_cef/print') }}">
<input type="hidden" name="_token" value="{{ csrf_token() }}">
<div class="form-group"><label for="generation_id">Relevé sauvegardé</label>
<select class="form-control" id="generation_id" name="generation_id" required>
<option value="">Sélectionner un relevé</option>
@foreach($generations as $generation)
<option value="{{ $generation->id }}" data-classe="{{ $generation->id_classe }}" data-debut="{{ $generation->periode_debut }}" data-fin="{{ $generation->periode_fin }}" @if(old('generation_id', $selectedGeneration) == $generation->id) selected @endif>{{ $generation->classe ? $generation->classe->nom : 'Spécialité indisponible' }} — {{ $generation->cycle ? $generation->cycle->nom : '-' }} / {{ $generation->nniveau ? $generation->nniveau->nom : '-' }} — {{ $generation->formationSession ? $generation->formationSession->libelle : 'Sans session' }} — {{ $generation->created_at }} ({{ $generation->nb_releves }} relevés)</option>
@endforeach
</select></div>
<div class="form-group"><label>Type d’attestation</label><select class="form-control" name="type"><option value="fin" @if(old('type') == 'fin') selected @endif>Fin de formation</option><option value="reussite" @if(old('type') == 'reussite') selected @endif>Réussite</option></select></div>
<div class="form-group"><label>Début de session</label><input class="form-control" type="date" id="debut" name="debut" value="{{ old('debut') }}" required></div>
<div class="form-group"><label>Fin de session</label><input class="form-control" type="date" id="fin" name="fin" value="{{ old('fin') }}" required></div>
<div class="form-group"><label>Date de délivrance</label><input class="form-control" type="date" name="date_attestation" value="{{ old('date_attestation', date('Y-m-d')) }}" required></div>
<button class="btn btn-primary" type="submit">Générer et imprimer</button></form>
<script>
(function () {
    var select = document.getElementById('generation_id');
    var classe = '{{ (int) $selectedClasse }}';
    if (classe !== '0') {
        for (var i = 1; i < select.options.length; i++) {
            var option = select.options[i];
            option.hidden = option.disabled = option.getAttribute('data-classe') !== classe;
        }
    }
    function dates() {
        var option = select.options[select.selectedIndex];
        if (!option || !option.value) return;
        document.getElementById('debut').value = option.getAttribute('data-debut') || '';
        document.getElementById('fin').value = option.getAttribute('data-fin') || '';
    }
    select.addEventListener('change', dates);
    if (select.value && !document.getElementById('debut').value && !document.getElementById('fin').value) dates();
})();
</script>
@endif
@endsection
