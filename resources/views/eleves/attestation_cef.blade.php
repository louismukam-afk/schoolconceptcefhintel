@extends('skeleton')
@section('sub-content')
<a class="btn btn-default" href="{{ url('/eleves') }}">Accueil gestion des notes</a>
<h3>Générer une attestation CEF Hintel</h3>
<p>Année : {{ session('year') }}@if($formationSession) — Session de formation : {{ $formationSession->libelle }}@endif</p>
<p>Les apprenants ayant une moyenne d’au moins 10/20 sont retenus selon le calcul des relevés CEF. Vérifiez les résultats avant la délivrance.</p>
@if(count($errors))<div class="alert alert-danger"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form method="post" action="{{ url('/eleves/attestations_cef/print') }}">
<input type="hidden" name="_token" value="{{ csrf_token() }}">
<div class="form-group"><label>Cycle</label><select class="form-control" id="cycle" name="cycle" required><option value="">Sélectionner</option>@foreach($cycles as $cycle)<option value="{{ $cycle->id }}">{{ $cycle->nom }}</option>@endforeach</select></div>
<div class="form-group"><label>Niveau</label><select class="form-control" id="nniveau" name="nniveau" required><option value="">Sélectionner</option>@foreach($nniveaux as $nn)<option data-cycle="{{ $nn->id_cycle }}" value="{{ $nn->id }}">{{ $nn->nom }}</option>@endforeach</select></div>
<div class="form-group"><label>Filière</label><select class="form-control" id="filiere" required><option value="">Sélectionner</option>@foreach($niveaux as $niveau)<option value="{{ $niveau->id }}">{{ $niveau->nom }}</option>@endforeach</select></div>
<div class="form-group"><label>Spécialité</label><select class="form-control" id="specialite" name="id" required><option value="">Sélectionner</option>@foreach($classes as $classe)<option data-filiere="{{ $classe->id_niveau }}" value="{{ $classe->id }}">{{ $classe->nom }}</option>@endforeach</select></div>
<div class="form-group"><label>Type d’attestation</label><select class="form-control" name="type"><option value="fin">Fin de formation</option><option value="reussite">Réussite</option></select></div>
<div class="form-group"><label>Début de session</label><input class="form-control" type="date" name="debut" required></div>
<div class="form-group"><label>Fin de session</label><input class="form-control" type="date" name="fin" required></div>
<div class="form-group"><label>Date de délivrance</label><input class="form-control" type="date" name="date_attestation" value="{{ date('Y-m-d') }}" required></div>
<button class="btn btn-primary" type="submit">Générer et imprimer</button></form>
<script>
(function(){
 function filter(parent, child, attribute) {
   var p=document.getElementById(parent), c=document.getElementById(child);
   function update(){ c.value=''; for(var i=1;i<c.options.length;i++){var o=c.options[i]; var show=!!p.value && o.getAttribute(attribute)===p.value; o.hidden=!show; o.disabled=!show;} c.disabled=!p.value; }
   p.addEventListener('change',update); update();
 }
 filter('cycle','nniveau','data-cycle'); filter('filiere','specialite','data-filiere');
})();
</script>
@endsection
