@extends('index')
@section('content')

    <a href="" onclick="window.print()"  class="btn btn-lg btn-warning">@lang('inscription.imprimer')</a>
        <link href="{{ URL::asset('css/print.css')  }}" rel="stylesheet" media="print"/>
    <style>
        .recu .panel-body .details p { line-height: 1.35; margin: 0 0 5px; }
        .recu .details h4 { font-size: 14px; }
        .recu .details { clear: both; }
        @media print { .recu .panel-body .details { padding-top: 2mm; } }
    </style>
    <style media="screen">

        #dupli
        {
            display: none;
        }
        .recu  .panel  .panel-body .row .numero
        {
            -webkit-print-color-adjust:exact;
            color-adjust: exact;
            color:firebrick !important;
            font-size: 17px;
            margin: 5px;
            margin-right: 10px;
        }
    </style>
    <div class="recu col-md-12">
        <div class="back">
            <a href="{{URL::to('/inscriptions')}}" style="font-size: 17px"><< {{trans('inscription.retour_ins')}}</a>
        </div>
        <div class="panel panel-info duplicata">
            <div class="background-container">
            </div>
            <div class="panel-heading">
                @if($payement->type == 0)
                    <h3 class="panel-title">RECU DE VERSEMENT DES FRAIS DE SCOLARITE</h3>
                    <div class="traduction">SCHOOL FEES PAYMENT RECEIPT</div>
                @elseif($payement->type == -1)
                    <h3 class="panel-title">RECU DES FRAIS D'INSCRIPTION</h3>
                    <div class="traduction">REGISTRATION FEES PAYMENT RECEIPT</div>
                @else
                    <h3 class="panel-title">RECU DE PAIEMENT</h3>
                    <div class="traduction">PAYMENT RECEIPT</div>
                @endif
            </div>
            <div class="panel-body">
                <div class="row page-header print-head">
                    <div class="etablissement pull-left">
                        <strong>{{ $nom_etablissement  }}</strong>
                    </div>
                    <div class="numero pull-right">
                        <strong>N°{{ $payement->numero }}</strong>
                    </div>
                </div>
                <div class="row" style="display: flex; flex-wrap: nowrap">
                    <div class="col-md-6" style="width: 50%">
                        <div class="row mat-ann">
                            <p class="col-md-6 mat"><strong >Matricule : </strong>{{$inscription->eleve->matricule}}</p>
                        </div>
                        <div class="row nom">
                            <p class="col-md-12" ><strong>Nom :</strong> {{strtoupper($inscription->eleve->nom.' '.$inscription->eleve->prenom)}}</p>
                            <div class="col-md-12 traduction">Name</div>
                        </div>
                        <div class="row specialite">
                            <p class="col-md-12"><strong>Cycle : </strong>{{strtoupper($cycle)}} - Niveau : {{$nniveau->nom}}</p>
                        </div>
                        <div class="row specialite">
                            <p class="col-md-12"><strong>Filière : </strong>{{strtoupper($niveau->nom)}}</p>
                            <p class="col-md-12 traduction">Branch : {{strtoupper($niveau->nom_anglais)}}</p>
                        </div>

                        <div class="row">
                            <p class="col-md-12"><strong>Spécialité :</strong>{{strtoupper($inscription->classe->nom)}}</p>
                            <div class="col-md-12 traduction">Speciality</div>

                        </div>
                        <div class="row last">
                            <p class="col-md-6 montant"><strong>Montant : <span style="font-size: 19px"> {{$payement->montant}}</span></strong> {{trans('inscription.devise')}}</p>
                            <div class="col-md-12 traduction">Amount</div>

                        </div>

                        <div class="row">
                            <div class="col-md-6"><strong>Motif :</strong>@if(isset($frais)) {{$frais->nom}} @else {{$payement->motif}} @endif</div>
                            <div class="col-md-12 traduction">Reason for payment</div>
                        </div>
                    </div>

                    <div class="col-md-6" style="text-align: right; width: 50%">
                        <div class="col-md-12 mat-ann"><p ><strong>Année scolaire </strong> {{session('year')}}</div>
                        <div class="traduction col-md-12">School year :</div>
                       <div class="details">
                            <h4>Situation actuelle des paiements</h4>
@if($bourse_a_verifier)<p class="text-warning">Bourse annuelle a repartir : plusieurs inscriptions existent pour cette annee. Bourse non deduite de ce solde.</p>@endif
                            <p><strong>Total des frais :</strong> {{ $total === null ? 'Tarif non defini' : $total.' '.trans('inscription.devise') }}</p>
                            <p><strong>Versements cumules :</strong> {{ $solde.' '.trans('inscription.devise') }}</p>
                            @if($montant_bourse > 0)<p><strong>Bourse :</strong> {{ $montant_bourse.' '.trans('inscription.devise') }}</p>@endif
                            <p><strong>Reste a payer :</strong> {{ $reste === null ? 'Tarif non defini' : $reste.' '.trans('inscription.devise') }}</p>
                            @if($avance > 0)<p><strong>Trop-percu / avance :</strong> {{ $avance.' '.trans('inscription.devise') }}</p>@endif
                       </div><br>
                        <div class="col-md-6">
                            <p> Montant en Lettre: <strong>{{$payement->lettre}}</strong></p>
                            <p>Mode de paiement: <strong>{{$payement->mode_paye}}</strong></p>
                        </div>

                    </div>

                </div>
              <div class="row"  style="padding-top:5mm">
                    <p class="col-md-6"><strong>DATE :</strong> {{$payement->date_payement}}</p>
                </div>
                <div class="row" style="padding-left:20mm">
                    <p class="col-md-4" style="padding-top:5mm"><strong>SIGNATURE</strong></p>
                    <p class="col-md-4 visa"><strong>Caissier <span class="traduction"> Cashier</span></strong></p>
                    <p class="col-md-4 visa"><strong>Nom de la caissier(e)  <span class="traduction"> {{$user}}</strong></p>
                </div>


            </div>

        </div>

        <div style="border-top: dashed 2px; margin-bottom: 10px"></div>


        <div id="dupli" class="panel panel-info duplicata">
            <div class="background-container">
            </div>
            <div class="panel-heading">
                @if($payement->type == 0)
                    <h3 class="panel-title">RECU DE VERSEMENT DES FRAIS DE SCOLARITE</h3>
                    <div class="traduction">SCHOOL FEES PAYMENT RECEIPT</div>
                @elseif($payement->type == -1)
                    <h3 class="panel-title">RECU DES FRAIS D'INSCRIPTION</h3>
                    <div class="traduction">REGISTRATION FEES PAYMENT RECEIPT</div>
                @else
                    <h3 class="panel-title">RECU DE PAIEMENT</h3>
                    <div class="traduction">PAYMENT RECEIPT</div>
                @endif
            </div>
            <div class="panel-body">
                <div class="row page-header print-head">
                    <div class="etablissement pull-left">
                        <strong>{{ $nom_etablissement  }}</strong>
                    </div>
                    <div class="numero pull-right">
                        <strong>N°{{ $payement->numero }}</strong>
                    </div>
                </div>
                <div class="row" style="display: flex; flex-wrap: nowrap">
                    <div class="col-md-6" style="width: 50%">
                        <div class="row mat-ann">
                            <p class="col-md-6 mat"><strong >Matricule : </strong>{{$inscription->eleve->matricule}}</p>
                        </div>
                        <div class="row nom">
                            <p class="col-md-12" ><strong>Nom :</strong> {{strtoupper($inscription->eleve->nom.' '.$inscription->eleve->prenom)}}</p>
                            <div class="col-md-12 traduction">Name</div>
                        </div>
                        <div class="row specialite">
                            <p class="col-md-12"><strong>Cycle : </strong>{{strtoupper($cycle)}} - Niveau : {{$nniveau->nom}}</p>
                        </div>
                        <div class="row specialite">
                            <p class="col-md-12"><strong>Filière : </strong>{{strtoupper($niveau->nom)}}</p>
                            <p class="col-md-12 traduction">Branch : {{strtoupper($niveau->nom_anglais)}}</p>
                        </div>

                        <div class="row">
                            <p class="col-md-12"><strong>Spécialité :</strong>{{strtoupper($inscription->classe->nom)}}</p>
                            <div class="col-md-12 traduction">Speciality</div>

                        </div>
                        <div class="row last">
                            <p class="col-md-6 montant"><strong>Montant : <span style="font-size: 19px"> {{$payement->montant}}</span></strong> {{trans('inscription.devise')}}
                               </p>
                            <div class="col-md-12 traduction">Amount</div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><strong>Motif :</strong>@if(isset($frais)) {{$frais->nom}} @else {{$payement->motif}} @endif</div>
                            <div class="col-md-12 traduction">Reason for payment</div>
                        </div>
                    </div>

                    <div class="col-md-6" style="text-align: right; width: 50%">
                        <div class="col-md-12 mat-ann"><p ><strong>Année scolaire </strong> {{session('year')}}</div>
                        <div class="traduction col-md-12">School year :</div>
                        <div class="details">
                            <h4>Situation actuelle des paiements</h4>
@if($bourse_a_verifier)<p class="text-warning">Bourse annuelle a repartir : plusieurs inscriptions existent pour cette annee. Bourse non deduite de ce solde.</p>@endif
                            <p><strong>Total des frais :</strong> {{ $total === null ? 'Tarif non defini' : $total.' '.trans('inscription.devise') }}</p>
                            <p><strong>Versements cumules :</strong> {{ $solde.' '.trans('inscription.devise') }}</p>
                            @if($montant_bourse > 0)<p><strong>Bourse :</strong> {{ $montant_bourse.' '.trans('inscription.devise') }}</p>@endif
                            <p><strong>Reste a payer :</strong> {{ $reste === null ? 'Tarif non defini' : $reste.' '.trans('inscription.devise') }}</p>
                            @if($avance > 0)<p><strong>Trop-percu / avance :</strong> {{ $avance.' '.trans('inscription.devise') }}</p>@endif
                       </div><br>
                        <div class="col-md-6">
                            <p> Montant en Lettre: <strong>{{$payement->lettre}}</strong></p>
                            <p>Mode de paiement: <strong>{{$payement->mode_paye}}</strong></p>
                        </div>
                    </div>


                </div>
                <div class="row" style="padding-top:5mm">
                    <p class="col-md-6"><strong>DATE :</strong> {{$payement->date_payement}}</p>
                </div>
                <div class="row" style="padding-left:20mm">
                    <p class="col-md-6" style="padding-top:5mm"><strong>SIGNATURE</strong></p>
                    <p class="col-md-6 visa"><strong>Caissier <span class="traduction"> Cashier</span></strong></p>
                </div>


            </div>

        </div>
    </div>
@endsection