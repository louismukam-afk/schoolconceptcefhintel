@extends('skeleton')
@section('sub-content')
<div class="col-md-12">
    <h2>Sessions de formation — {{ session('year') }}</h2>
    <p>Sélectionnez d'abord l'année académique, à partir de 2017-2018, puis la session de formation dans les deux listes en haut de page. Créez librement vos sessions : nom, type et période. Aucune session n'est créée automatiquement lors du changement d'année.</p>
    <p>L'option « Toutes les sessions / historique » permet de consulter aussi les anciens dossiers sans session. Le rattachement conserve les montants et les notes ; seules les données dont le lien avec l'inscription est certain sont associées automatiquement.</p>

    @if(session('formation_session_success'))
        <div class="alert alert-success">{{ session('formation_session_success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <table class="table table-striped">
        <thead><tr><th>Session</th><th>Modifier</th></tr></thead>
        <tbody>
        @foreach($sessions as $formationSession)
            <tr>
                <td>{{ $formationSession->libelle }}<br><small>{{ $formationSession->type_session }}</small></td>
                <td>
                    <form method="POST" action="{{ url('/admin/formation-sessions/'.$formationSession->id) }}" class="form-inline">
                        <input type="hidden" name="_token" value="{{ csrf_token() }}">
                        <input name="nom" class="form-control" maxlength="150" placeholder="Nom de la session" required value="{{ $formationSession->libelle }}">
                        <input name="type_session" class="form-control" maxlength="100" placeholder="Type de session" value="{{ $formationSession->type_session }}">
                        <select name="mois_session" class="form-control" required>
                            @foreach($months as $monthNumber => $monthName)
                                <option value="{{ $monthNumber }}" {{ $formationSession->mois_session == $monthNumber ? 'selected' : '' }}>{{ $monthName }}</option>
                            @endforeach
                        </select>
                        <select name="annee_session" class="form-control" required>
                            @foreach($years as $year)
                                <option value="{{ $year }}" {{ $formationSession->annee_session == $year ? 'selected' : '' }}>{{ $year }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <h3>Creer une session</h3>
    <form method="POST" action="{{ url('/admin/formation-sessions') }}" class="form-inline">
        <input type="hidden" name="_token" value="{{ csrf_token() }}">
        <input name="nom" class="form-control" maxlength="150" placeholder="Nom de la session" required value="">
        <input name="type_session" class="form-control" maxlength="100" placeholder="Type : initiale, continue, rattrapage...">
        <select name="mois_session" class="form-control" required>
            <option value="">Choisir un mois</option>
            @foreach($months as $monthNumber => $monthName)
                <option value="{{ $monthNumber }}">{{ $monthName }}</option>
            @endforeach
        </select>
        <select name="annee_session" class="form-control" required>
            @foreach($years as $year)
                <option value="{{ $year }}">{{ $year }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-success">Creer</button>
    </form>

    <h3>Inscriptions sans session ({{ count($unassigned) }})</h3>
    @if(count($unassigned))
        <p>Choisissez la session de chaque dossier avant de l'inclure dans les listes et les effectifs.</p>
        <table class="table table-striped">
            <thead><tr><th>Etudiant</th><th>Niveau enregistre</th><th>Session</th></tr></thead>
            <tbody>
            @foreach($unassigned as $registration)
                <tr>
                    <td>{{ $registration->nom }} {{ $registration->prenom }}</td>
                    <td>{{ $registration->niveau }}</td>
                    <td>
                        <form method="POST" action="{{ url('/admin/formation-sessions/inscriptions/'.$registration->id) }}" class="form-inline">
                            <input type="hidden" name="_token" value="{{ csrf_token() }}">
                            <select name="id_formation_session" class="form-control" required>
                                <option value="">Choisir</option>
                                @foreach($sessions as $formationSession)
                                    <option value="{{ $formationSession->id }}">{{ $formationSession->libelle }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-primary">Rattacher</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
