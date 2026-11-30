@extends('skeleton')
@section('sub-content')
    <style>
        a:visited {
            color: #d58512;
        }
        a:hover {
            color: #d58512;
        }
    </style>

    <div class="col-md-12">
        @include('perso.functions')

        @if(isset($success))
            <div class="alert alert-success">
                {{ trans('admin.succes') }}
            </div>
        @endif

        @if(isset($erreur))
            <div class="alert alert-danger">
                {{ $erreur }}
            </div>
        @endif

        <h4>{{ trans('eleve.choix_mat') }}</h4>
        <hr>

        <div class="liste-classe col-md-9">
            <ul>
                    @foreach($matieres as $m)
                        <li>
                            <a data-toggle="modal"
                               data-backdrop="false"
                               href="#choose_seq"
                               onclick="choix_seq({{ $m->id }}, {{ isset($m->id_classe_matiere) ? $m->id_classe_matiere : 0 }})">
                                {{ (App::getLocale()=='en') ? $m->nom_anglais : $m->nom }}
                            </a>
                        </li>
                    @endforeach

            </ul>
        </div>

        {{-- MODAL CHOIX TYPE DE NOTE (séquence) --}}
        <div class="modal fade" id="choose_seq">
            <div class="modal-dialog">
                <div class="modal-content">

                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">x</button>
                        <h4 class="modal-title">{{ trans('admin.remplir_champs') }}</h4>
                    </div>

                    <div class="modal-body">
                        <form accept-charset="UTF-8"
                              role="form"
                              method="POST"
                              id="choix_seq_form"
                              action="{{ url('/eleves/notes/create/'.$id) }}">
                            <input type="hidden" name="_token" value="{{ csrf_token() }}"/>

                            {{-- id de la matière --}}
                            <input type="hidden" name="id" id="id" value=""/>

                            {{-- id de classe_matiere (pour les sessions / notes) --}}
                            <input type="hidden" name="id_classe_matiere" id="id_classe_matiere" value=""/>

                            {{-- contexte classe --}}
                            <input type="hidden" name="cycle"   id="id_cycle"   value="{{ $id_cycle }}"/>
                            <input type="hidden" name="nniveau" id="id_nniveau" value="{{ $id_nniveau }}"/>

                            <fieldset>
                                <div class="form-group">
                                    <label for="sequence">{{ trans('eleve.choix_seq') }} : </label>
                                    <select name="sequence"
                                            id="sequence"
                                            form="choix_seq_form"
                                            class="form-control">

                                        <optgroup label="@lang('admin.semestre') 1">
                                            <option value="1">CC 1</option>
                                            <option value="3">@lang('admin.session_normale') 1</option>
                                            <option value="5">@lang('admin.rattrapage') 1</option>
                                            <option value="7">TP 1</option>
                                        </optgroup>

                                        <optgroup label="@lang('admin.semestre') 2">
                                            <option value="2">CC 2</option>
                                            <option value="4">@lang('admin.session_normale') 2</option>
                                            <option value="6">@lang('admin.rattrapage') 2</option>
                                            <option value="8">TP 2</option>
                                        </optgroup>

                                    </select>
                                    <small id="sequence_help" class="text-muted"></small>
                                </div>

                                <div class="form-group">
                                    <label for="legacy_percentage">Pondération historique (%) si aucune session d'examen n'est configurée</label>
                                    <input type="number" id="legacy_percentage" name="legacy_percentage" class="form-control" min="0.01" max="100" step="0.01" value="50" required>
                                    <small>Vérifiez ce pourcentage pour les anciennes notes ; il sert à afficher et enregistrer les notes sur 20.</small>
                                </div>

                                <input class="btn btn-success" type="submit" value="{{ trans('admin.confirmer') }}" autofocus>
                            </fieldset>
                        </form>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <script>
        var gradeExams = {!! json_encode(isset($epreuves) ? $epreuves : array()) !!};
        function choix_seq(idMatiere, idClasseMatiere) {
            document.getElementById("id").value                = idMatiere;
            document.getElementById("id_classe_matiere").value = idClasseMatiere;
            var available = gradeExams[idMatiere];
            var select = document.getElementById('sequence');
            var first = null;
            for (var i = 0; i < select.options.length; i++) {
                var option = select.options[i];
                option.disabled = !!available && !(Number(available[option.value]) > 0);
                if (!option.disabled && first === null) first = option.value;
            }
            select.value = first === null ? '' : first;
            document.querySelector('#choix_seq_form input[type="submit"]').disabled = first === null;
            document.getElementById('sequence_help').textContent = available
                ? (first === null ? 'Aucune épreuve ne possède de pondération pour cette matière.' : 'Les épreuves sans pondération sont indisponibles pour cette matière.')
                : 'Aucune session d’examen configurée : vérifiez la pondération historique ci-dessous.';
        }
    </script>
@endsection

@section('breadcrumb')
    <li><strong><a href="{{ url('eleves') }}">@lang('menu.gestion_notes')</a></strong></li>
    <li><strong><a href="{{ url('eleves/notes') }}">Notes</a></strong></li>
    <li><a href="{{ url('eleves/notes/edit') }}"><strong>@lang('admin.choix_classe')</strong></a></li>
    <li class="active"><strong>@lang('admin.matiere')</strong></li>
@endsection
