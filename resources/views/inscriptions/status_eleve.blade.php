@extends('skeleton')
@section('sub-content')
    <style>
        .big-title{
            display: none;
        }
        .financial-print-identity { display: none; }
        .access-print-identity { display:none; }
        @media print {
            @page { margin: 10mm; }
            body.access-print * { visibility:hidden; }
            body.access-print #access-print, body.access-print #access-print * { visibility:visible; }
            body.access-print #access-print { position:absolute; left:0; top:0; width:100%; }
            body.access-print .access-print-identity { display:block; }
            body.access-print .no-access-print { display:none; }
            body.access-print .table-responsive { overflow:visible; }
            body.access-print tr { page-break-inside:avoid; }
            body.financial-print * { visibility: hidden; }
            body.financial-print #financial-print, body.financial-print #financial-print * { visibility: visible; }
            body.financial-print #financial-print { position: absolute; left: 0; top: 0; width: 100%; }
            body.financial-print #financial-print .financial-print-identity { display: block; }
            body.financial-print #financial-print .financial-print-button { display: none; }
            body.financial-print #financial-print .table-responsive { overflow: visible; }
            body.financial-print #financial-print table { width: 100%; }
            body.financial-print #financial-print tr { page-break-inside: avoid; }
        }
    </style>
    <input style="opacity: 0" type="text" id="qrcode-input" name="qrcode" autofocus>
    <div id="scan-error-message" class="hidden text-center" >
        <h3 style="color: red; max-width: 600px; margin-left: auto; margin-right: auto" class="">@lang('admin.bad_code')</h3>
    </div>
    <div id="status-container">
        @if(isset($eleve))

            @if($access_decision == \gesecole\Vars::DECISION_ALLOW)
                <div class="alert alert-success"  style="display: flex;justify-content: center;align-items: center">
                    <span class="fa fa-check-circle" style="color: green; font-size: 9em"></span>
                    <h4  style="color: green; font-size: 3em; max-width: 300px; margin-left: 10px"> @lang('admin.allow_access')</h4>
                </div>
            @elseif($access_decision == \gesecole\Vars::DECISION_DENY)
                <div class="alert alert-danger"  style="display: flex;justify-content: center;align-items: center">
                    <span class="fa fa-ban" style="color: red; font-size: 9em"></span>
                    <h4  style="color: red; font-size: 3em; max-width: 300px; margin-left: 10px"> @lang('admin.deny_access')</h4>

                </div>

            @else
                <div class="alert alert-warning"  style="display: flex;justify-content: center;align-items: center">
                    <span class="fa fa-question-circle" style="color: gray; font-size: 9em"></span>
                    <h4  style="color: gray; font-size: 3em; max-width: 300px; margin-left: 10px"> @lang('admin.no_access_status')</h4>
                </div>
            @endif

            @include('inscriptions.access_status')

        @endif

        <div class="row">
            <div class="col-md-4">
                @if(isset($eleve))
                    <div class="alert alert-info">
                        <a href="{{url('/inscriptions/enregistrement/edit',$eleve->id)}}"><h3 class="text-uppercase"><span class="glyphicon glyphicon-user"></span> <strong>{{$eleve->nom . ' ' . $eleve->prenom}}</strong></h3></a>
                    </div>
                    <hr>
                @endif

                @if(isset($inscription))
                    <h4><strong>@lang('admin.filiere'): </strong> {{App::getLocale() == 'en' ? $inscription->classe->niveau->nom_anglais : $inscription->classe->niveau->nom}}</h4>
                    <h4><strong>@lang('admin.classe'):</strong> {{App::getLocale() == 'en' ? $inscription->classe->nom_anglais : $inscription->classe->nom}}</h4>
                    <h4><strong>@lang('admin.nniveau'):</strong> {{$inscription->nniveau->nom}}</h4>
                @elseif(!isset($inscriptions_a_choisir))
                    <h3 style="color: red">@lang('inscription.pas_inscrit')</h3>
                @endif
                @if(isset($inscriptions_a_choisir))
                    <h4>Choisir une inscription</h4>
                    <div class="list-group">
                        @foreach($inscriptions_a_choisir as $choix)
                            <a class="list-group-item{{ isset($inscription) && $inscription->id == $choix->id ? ' active' : '' }}" href="{{ url('/inscriptions/eleve/status').'?id='.$eleve->id.'&id_inscription='.$choix->id }}">
                                {{ $choix->classe ? $choix->classe->nom : 'Inscription #'.$choix->id }}
                                @if($choix->date_inscription) - {{ $choix->date_inscription }} @endif
                                @if($choix->id_formation_session) (session {{ $choix->id_formation_session }}) @endif
                            </a>
                        @endforeach
                    </div>
                @endif

            </div>

            <div class="col-md-8">
                @if(isset($inscription) && isset($financialStatus))
                    <div id="financial-print">
                        <div class="financial-print-identity">
                            <h3>{{ $eleve->nom }} {{ $eleve->prenom }}</h3>
                            <p><strong>@lang('admin.filiere') :</strong> {{ App::getLocale() == 'en' ? $inscription->classe->niveau->nom_anglais : $inscription->classe->niveau->nom }}<br>
                                <strong>@lang('admin.classe') :</strong> {{ App::getLocale() == 'en' ? $inscription->classe->nom_anglais : $inscription->classe->nom }}<br>
                                <strong>@lang('admin.nniveau') :</strong> {{ $inscription->nniveau->nom }}</p>
                        </div>
                        <button type="button" class="btn btn-default financial-print-button" onclick="printFinancial()" style="margin-bottom: 10px">
                            <span class="glyphicon glyphicon-print"></span> Imprimer la situation financière
                        </button>
                        @include('inscriptions.status_financial')
                    </div>
                @endif

            </div>
        </div>


    </div>

    <script>
        function printAccess() { document.body.classList.add('access-print'); window.print(); document.body.classList.remove('access-print'); }
        function printFinancial() { document.body.classList.add('financial-print'); window.print(); document.body.classList.remove('financial-print'); }
        function updateAccessPeriodFields() {
            var requiresPeriod = $('#access-decision').val() === '1' && $('.access-service-choice:checked[data-period="1"]').length > 0;
            $('#access-period-fields').toggle(requiresPeriod);
            $('#access-valid-from, #access-valid-until').prop('required', requiresPeriod);
            var moratorium = requiresPeriod && $('#access-moratorium').is(':checked');
            $('#access-moratorium-fields').toggle(moratorium);
            $('#access-moratorium-amount, #access-moratorium-due').prop('required', moratorium);
        }
        function openAccessDecision() {
            if (typeof disableScan === 'function') { disableScan(); }
            updateAccessPeriodFields();
            $('#access-decision-modal').modal('show');
        }
        $(function () {
            $('.access-service-choice, #access-decision, #access-moratorium').on('change', updateAccessPeriodFields);
            $('#access-decision-modal').on('hidden.bs.modal', function () {
                if (typeof enableScan === 'function' && !scanActivated) { enableScan(); }
            });
            $('#access-decision-form').on('submit', function (event) {
                if (!$('.access-service-choice:checked').length) { event.preventDefault(); alert('Veuillez choisir au moins un service.'); }
            });
            @if(count($errors) && old('id_eleve')) openAccessDecision(); @endif
        });
        function toggleScanStatus() {
            if (scanActivated) {
                disableScan()
            } else {
                enableScan()
            }
        }

    </script>
@endsection

@section('breadcrumb')
    <li><strong><a href="{{url('inscriptions')}}">@lang('menu.gestion_inscriptions')</a></strong></li>
    <li class="active"><strong>{{$titre}}</strong></li>
@endsection
