<?php
    $formationSessions = \Illuminate\Support\Facades\Schema::hasTable('formation_sessions')
        ? \gesecole\FormationSession::forYear(session('year'))->orderBy('annee_session')->orderBy('mois_session')->get() : array();
    $selectedFormationSession = \gesecole\Services\FormationSessionContext::selectedId();
?>
<div class="formation-session-controls">
    @if(\Auth::user() && \Auth::user()->canDoAction(\gesecole\Action::ACTION_ADMIN_SCHOOL_YEAR_CU))
        <form method="POST" action="{{ url('/update-school-year/') }}" class="formation-session-form">
            <input type="hidden" name="_token" value="{{ csrf_token() }}">
            <input type="hidden" name="second_year" value="{{ (int) substr(session('year'), 0, 4) + 1 }}">
            <label for="formation-academic-year">Année académique :</label>
            <select id="formation-academic-year" name="first_year" onchange="this.form.elements.second_year.value = parseInt(this.value, 10) + 1; this.form.submit()">
                @for($academicStart = 2017; $academicStart <= max((int) date('Y') + 1, (int) substr(session('year'), 0, 4)); $academicStart++)
                    <option value="{{ $academicStart }}" @if($academicStart == (int) substr(session('year'), 0, 4)) selected @endif>{{ $academicStart }}-{{ $academicStart + 1 }}</option>
                @endfor
            </select>
        </form>
        <a href="#change-year" data-toggle="modal" data-backdrop="false" class="btn btn-default btn-xs">Modifier l'année académique</a>
    @else
        <span>Année académique : <strong>{{ session('year') }}</strong></span>
    @endif
    <form method="POST" action="{{ url('/select-formation-session') }}" class="formation-session-form">
        <input type="hidden" name="_token" value="{{ csrf_token() }}">
        <label for="formation-session">Session de formation :</label>
        <select id="formation-session" name="id_formation_session" onchange="this.form.submit()">
            <option value="">Toutes les sessions / historique</option>
            @foreach($formationSessions as $formationSession)
                <option value="{{ $formationSession->id }}" @if($selectedFormationSession == $formationSession->id) selected @endif>{{ $formationSession->libelle }}</option>
            @endforeach
        </select>
        <noscript><button type="submit">Sélectionner</button></noscript>
    </form>
    @if(\Auth::user() && \Auth::user()->canDoAction(\gesecole\Action::ACTION_ADMIN_SCHOOL_YEAR_CU))
        <a href="{{ url('/admin/formation-sessions') }}">Gérer les sessions</a>
    @endif
</div>
