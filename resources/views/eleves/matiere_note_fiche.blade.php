@extends('skeleton')
@section('sub-content')
    <div class="col-md-12">
        @if(isset($success))
            <div class="alert alert-success">
                {{  trans('admin.succes')  }}
            </div>
        @endif

        @if(isset($erreur))
            <div class="alert alert-danger">
                {{  $erreur  }}
            </div>
        @endif

        <?php
            $hasCc1 = $hasCc2 = $hasSn1 = $hasSn2 = $hasRat1 = $hasRat2 = false;
            foreach($matieres as $sessionMatiere) {
                $hasCc1 = $hasCc1 || (!empty($sessionMatiere->id_session_exam) && $sessionMatiere->cc1 > 0);
                $hasCc2 = $hasCc2 || (!empty($sessionMatiere->id_session_exam) && $sessionMatiere->cc2 > 0);
                $hasSn1 = $hasSn1 || (!empty($sessionMatiere->id_session_exam) && $sessionMatiere->sn1 > 0);
                $hasSn2 = $hasSn2 || (!empty($sessionMatiere->id_session_exam) && $sessionMatiere->sn2 > 0);
                $hasRat1 = $hasRat1 || (!empty($sessionMatiere->id_session_exam) && $sessionMatiere->ratrappage1 > 0);
                $hasRat2 = $hasRat2 || (!empty($sessionMatiere->id_session_exam) && $sessionMatiere->ratrappage2 > 0);
            }
        ?>

        <ul>
            @if($hasCc1)<li><a href="{{ url('/eleves/notes/fiche_note_cc/'.$id.'?sequence=7&cycle='.$id_cycle.'&nniveau='.$id_nniveau) }}"><h4>fiche individualisee CC1</h4></a> <button class="btn btn-xs btn-success" data-toggle="modal" data-target="#generate_fiche_individualisee" onclick="choose_fiche_generation(7, 'fiche individualisee CC1')">Generer et sauvegarder</button></li>@endif
            @if($hasCc2)<li><a href="{{ url('/eleves/notes/fiche_note_cc/'.$id.'?sequence=8&cycle='.$id_cycle.'&nniveau='.$id_nniveau) }}"><h4>fiche individualisee CC2</h4></a> <button class="btn btn-xs btn-success" data-toggle="modal" data-target="#generate_fiche_individualisee" onclick="choose_fiche_generation(8, 'fiche individualisee CC2')">Generer et sauvegarder</button></li>@endif
            @if($hasSn1)<li><a href="{{ url('/eleves/notes/fiche_note_cc/'.$id.'?sequence=9&cycle='.$id_cycle.'&nniveau='.$id_nniveau) }}"><h4>fiche individualisee SN1</h4></a> <button class="btn btn-xs btn-success" data-toggle="modal" data-target="#generate_fiche_individualisee" onclick="choose_fiche_generation(9, 'fiche individualisee SN1')">Generer et sauvegarder</button></li>@endif
            @if($hasSn2)<li><a href="{{ url('/eleves/notes/fiche_note_cc/'.$id.'?sequence=10&cycle='.$id_cycle.'&nniveau='.$id_nniveau) }}"><h4>fiche individualisee SN2</h4></a> <button class="btn btn-xs btn-success" data-toggle="modal" data-target="#generate_fiche_individualisee" onclick="choose_fiche_generation(10, 'fiche individualisee SN2')">Generer et sauvegarder</button></li>@endif
            @if($hasRat1)<li><a href="{{ url('/eleves/notes/fiche_note_cc/'.$id.'?sequence=5&cycle='.$id_cycle.'&nniveau='.$id_nniveau) }}"><h4>Listes des matieres a rattrapper par etudiants pour SN1</h4></a> <button class="btn btn-xs btn-success" data-toggle="modal" data-target="#generate_fiche_individualisee" onclick="choose_fiche_generation(5, 'liste des matieres a rattrapper SN1')">Generer et sauvegarder</button></li>@endif
            @if($hasRat2)<li><a href="{{ url('/eleves/notes/fiche_note_cc/'.$id.'?sequence=6&cycle='.$id_cycle.'&nniveau='.$id_nniveau) }}"><h4>Listes des matieres a rattrapper par etudiants pour SN2</h4></a> <button class="btn btn-xs btn-success" data-toggle="modal" data-target="#generate_fiche_individualisee" onclick="choose_fiche_generation(6, 'liste des matieres a rattrapper SN2')">Generer et sauvegarder</button></li>@endif
            @if(!$hasCc1 && !$hasCc2 && !$hasSn1 && !$hasSn2 && !$hasRat1 && !$hasRat2)
                <li><h4>Aucune session configuree pour generer les fiches individualisees.</h4></li>
            @endif
        </ul>

        <h4>{{trans('eleve.choix_mat')}}</h4>
        <hr>
        <div class="liste-classe col-md-9">
            <ul>
                @foreach($matieres as $m)
                    <li>
                        @if(!empty($m->id_session_exam))
                            <a data-toggle="modal" data-backdrop="false" href="#choose_seq2" onclick="choix_seq({{$m->id}})">
                                {{(App::getLocale()=='en')?$m->nom_anglais:$m->nom}}
                            </a>
                        @else
                            <span style="color: #999;">{{(App::getLocale()=='en')?$m->nom_anglais:$m->nom}} (aucune session configuree)</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="modal fade" id="choose_seq2">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">x</button>
                        <h4 class="modal-title">{{  trans('admin.remplir_champs')  }}</h4>
                    </div>
                    <div class="modal-body">
                        <form accept-charset="UTF-8" role="form" method="POST" id="choix_seq_form2" action="{{ url('/eleves/notes/print_note/'.$id) }}">
                            <input type="hidden" name="_token" value="{{ csrf_token() }}"/>
                            <input type="hidden" name="id" id="id" value=""/>
                            <input type="hidden" name="cycle" id="id_cycle" value="{{$id_cycle}}"/>
                            <input type="hidden" name="nniveau" id="id_nniveau" value="{{$id_nniveau}}"/>

                            <fieldset>
                                <div class="form-group">
                                    <label for="niveau">{{  trans('eleve.choix_seq')  }} : </label>
                                    <select name="sequence" form="choix_seq_form2" class="form-control">
                                        <optgroup label="@lang('admin.semestre') 1">
                                            <option value="1">CC 1</option>
                                            <option value="3">@lang('admin.session_normale') 1</option>
                                            <option value="5">@lang('admin.rattrapage') 1</option>
                                            <option value="7">TP / TPE 1</option>
                                        </optgroup>
                                        <optgroup label="@lang('admin.semestre') 2">
                                            <option value="2">CC 2</option>
                                            <option value="4">@lang('admin.session_normale') 2</option>
                                            <option value="6">@lang('admin.rattrapage') 2</option>
                                            <option value="8">TP / TPE 2</option>
                                        </optgroup>
                                    </select>
                                </div>

                                <input class="btn btn-success" type="submit" value="{{  trans('admin.confirmer')  }}" autofocus>
                            </fieldset>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="generate_fiche_individualisee">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">x</button>
                        <h4 class="modal-title">Generation sauvegardee des fiches individualisees</h4>
                    </div>
                    <div class="modal-body">
                        <form accept-charset="UTF-8" role="form" method="POST" id="generate_fiche_form" action="{{ url('/eleves/notes/fiche_note_cc/'.$id.'/generate') }}">
                            <input type="hidden" name="_token" value="{{ csrf_token() }}">
                            <input type="hidden" name="cycle" value="{{$id_cycle}}">
                            <input type="hidden" name="nniveau" value="{{$id_nniveau}}">
                            <input type="hidden" name="sequence" id="generate_fiche_sequence" value="">
                            <input type="hidden" name="ajax" value="1">

                            <p>
                                <strong>Type :</strong> <span id="generate_fiche_label"></span><br>
                                <strong>Annee academique :</strong> {{ isset($annee) ? $annee : session('year') }}
                            </p>

                            <div class="form-group">
                                <label>Date de debut</label>
                                <input type="date" class="form-control" name="periode_debut">
                            </div>

                            <div class="form-group">
                                <label>Date de fin</label>
                                <input type="date" class="form-control" name="periode_fin">
                            </div>

                            <button class="btn btn-success" type="submit" id="generate_fiche_btn">Generer</button>
                            <span id="generate_fiche_status" class="text-muted" style="margin-left: 10px"></span>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
        function choix_seq(id)
        {
            document.getElementById("id").value = id;
        }

        function choose_fiche_generation(sequence, label)
        {
            document.getElementById('generate_fiche_sequence').value = sequence;
            document.getElementById('generate_fiche_label').innerHTML = label;
            document.getElementById('generate_fiche_status').innerHTML = '';
        }

        (function () {
            var form = document.getElementById('generate_fiche_form');
            if (!form) {
                return;
            }

            form.onsubmit = function (event) {
                event.preventDefault();

                var button = document.getElementById('generate_fiche_btn');
                var status = document.getElementById('generate_fiche_status');

                button.disabled = true;
                status.innerHTML = 'Generation en cours...';

                var xhr = new XMLHttpRequest();
                xhr.open('POST', form.action, true);
                xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                xhr.setRequestHeader('Accept', 'application/json');

                xhr.onreadystatechange = function () {
                    if (xhr.readyState !== 4) {
                        return;
                    }

                    button.disabled = false;

                    if (xhr.status >= 200 && xhr.status < 300) {
                        try {
                            var data = JSON.parse(xhr.responseText);
                            if (data.success) {
                                status.innerHTML = data.nb_fiches + ' fiche(s) generee(s). Ouverture...';
                                window.location.href = data.url;
                            } else {
                                status.innerHTML = data.message || 'Generation terminee, mais reponse invalide.';
                                alert(data.message || 'Reponse invalide.');
                            }
                        } catch (e) {
                            status.innerHTML = 'Reponse non JSON.';
                            alert(xhr.responseText);
                        }
                    } else {
                        status.innerHTML = 'Erreur ' + xhr.status;
                        alert(xhr.responseText);
                    }
                };

                xhr.send(new FormData(form));
            };
        })();
    </script>
@endsection

@section('breadcrumb')
    <li><strong><a href="{{url('eleves')}}">@lang('menu.gestion_notes')</a></strong></li>
    <li><strong><a href="{{url('eleves/notes')}}">Notes</a></strong></li>
    <li><a href="{{url('eleves/notes/show')}}"><strong>@lang('admin.choix_classe')</strong></a></li>
    <li class="active"><strong>@lang('admin.matiere')</strong></li>
@endsection
