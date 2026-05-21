@extends('skeleton')
@section('sub-content')
 <style media="screen">
        .table-note
        {
            display: none;
        }
        div.table
        {
            overflow-x: scroll;
        }
    </style>
    <style media="print">
        #note-excel,.dt-buttons,#note-excel_filter,#note-excel_info,#note-excel_paginate
        {
            display: none;
        }
        .tabletoprint
        {
            page-break-after: always;
        }

    </style>
    @include('perso.functions')
    <a href="#" class="btn btn-lg btn-warning" onclick="window.print()"><span class="glyphicon glyphicon-print"></span> @lang('inscription.imprimer')</a>
    @include('perso.header')
    <link rel="stylesheet"  href="{{URL::asset('css/note_matiere.css')}}">
    <div class="titre">
        <p style="font-size: 19px"><strong>Examen de fin de semestre {{$semestre}} en {{$matiere->nom}}</strong></p>
        <strong class="traduction">Semester {{$semestre}} end exam of {{$matiere->nom_anglais}}</strong>
    </div>
    <div class="classe">
        <div class="specialite">
            <p><strong>Spécialité : {{$classe->nom}} - Niveau  {{$nniveau->nom}}</strong></p>
            <strong class="traduction">Speciality : {{$classe->nom_anglais}} - Level  {{$nniveau->nom}}</strong>
        </div>

        <div class="filiere">
            <p ><strong>Filière: {{\gesecole\niveau::find($classe->id_niveau)->nom}}</strong></p>
            <strong class="traduction">Path : {{\gesecole\niveau::find($classe->id_niveau)->nom_anglais}}</strong>
        </div>c

    </div>
    <?php $totalNotes=0;
        $notesQuant=0;
        $notesCap=0;
        $echecs=0;
    ?>
<div class="table">
    <table  id="note-excel"  class="table table-bordered table-striped table-condensed table-inverse" style="margin-top: 5px;">
        <thead>
        <th class="number-column">#</th>
        <th class="mat-column">Matricule/Matricle</th>
        <th>Nom/Name</th>
        <th class="note-column">CC /20</th>
        <th class="note-column">Note SN /20</th>
        <th class="note-column">Note /20</th>
        <th class="note-column">GP</th>
        <th class="note-column">Grade</th>
        </thead>
        <tbody>
        <?php $i=1; ?>
        @foreach($eleves as $e)
            <?php $total=0; ?>
             <?php $totalNotes++; ?>
            <tr>
                <td class="number-column">{{$i++}}</td>
                <td class="mat-column">{{$e->matricule}}</td>
                <td>{{$e->nom.' '.$e->prenom}}</td>
                <td class="note-column">
                    @foreach($notes_cc as $n)
                        @if($n->id_eleve==$e->id)
                           
                            {{round($n->note/2.5,2)}}

                            <?php $total+=$n->note; ?>
                        @endif
                    @endforeach
                </td>
                <td class="note-column">
                    @foreach($notes as $n)
                        @if($n->id_eleve==$e->id)
                            {{round($n->note/2.5,2)}}
                            <?php $total+=$n->note; ?>
                        @endif
                    @endforeach
                </td>
                <td class="note-column">
                    {{round($total/5,2)}}
                    @if($total>=50)
                        <?php $notesCap++; ?>
                    @elseif(($total>=35))
                        <?php $notesQuant++; ?>
                    @else
                        <?php $echecs++; ?>
                    @endif
                </td>
                <td class="note-column">{{getGrade($total)[1]}}</td>
                <td class="note-column">{{getGrade($total)[0]}}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
    <div>
        <p><b>Capitalisation :</b> {{round(($notesCap/$totalNotes)*100,2)}} %</p>
        <p><b>Quantification :</b> {{round(($notesQuant/$totalNotes)*100,2)}} %</p>
        <p><b>Echec :</b> {{round(($echecs/$totalNotes)*100,2)}} %</p>
    </div>
   <script>

        $('#note-excel').dataTable( {
            dom: 'Bfrtip',
            pageLength:2000,
            buttons: [
                //'copy', 'csv', 'excel', 'pdf', 'print'
                {
                    extend: 'excelHtml5',
                    text: '<i class="fa fa-file-excel-o"></i> Excel',
                    titleAttr: 'Export to Excel',
                    title: 'Résultats des Examens de fin du  semestre  {{$semestre}} de {{$matiere->nom}} - {{$classe->nom}} - {{$nniveau->nom}}'

                }

            ]
        } );
    </script>

@endsection
        
      
@section('breadcrumb')
    <li><strong><a href="{{url('eleves')}}">@lang('menu.gestion_notes')</a></strong></li>
    <li><strong><a href="{{url('eleves/notes')}}">Notes</a></strong></li>

    <li><a href="{{url('eleves/notes/show')}}"><strong>@lang('admin.choix_classe')</strong></a></li>
    <li><a href="{{url('eleves/notes/matieres/show').'?id='.$classe->id.'&cycle='.$id_cycle.'&nniveau='.$nniveau->id}}"><strong>@lang('admin.titre_matiere')</strong></a></li>

    <li class="active"><strong>{{$titre}}</strong></li>
@endsection