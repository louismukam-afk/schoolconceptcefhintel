@extends('index')

@section('content')
    <div class="row text-center pad-top">
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
            <div class="div-square">
                <a href="{{URL::to('/eleves/discipline/')}}" >
                    <i class="fa fa-bell-o fa-5x"></i>
                    <h4>{{trans('eleve.titre_discipline')}}</h4>
                </a>
            </div>


        </div>
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
            <div class="div-square">
                <a href="{{URL::to('/eleves/notes/')}}" >
                    <i class="fa fa-pencil-square-o fa-5x"></i>
                    <h4>Notes</h4>
                </a>
            </div>


        </div>
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6" style="display: none;">
            <div class="div-square">
                <a   href="{{URL::to('/eleves/bulletins/')}}" >
                    <i class="fa fa-mortar-board fa-5x"></i>
                    <h4>{{trans('eleve.bulletins')}}</h4>
                </a>
            </div>


        </div>


        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6" >
            <div class="div-square">
                <a   href="{{url('/eleves/releves/')}}" >
                    <i class="fa fa-mortar-board fa-5x"></i>
                    <h4>{{trans('admin.releve_notes')}}</h4>
                </a>
            </div>


        </div>

        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
            <div class="div-square">
                <a href="{{URL::to('/eleves/soa/')}}" >
                    <i class="fa fa-pencil-square-o fa-5x"></i>
                    <h4>Notes de Soa</h4>
                </a>
            </div>


        </div>
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
            <div class="div-square">
                <a href="{{URL::to('/eleves/ndere/')}}" >
                    <i class="fa fa-pencil-square-o fa-5x"></i>
                    <h4>Notes de Ngaoundéré</h4>
                </a>
            </div>


        </div>

        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6" >
            <div class="div-square">
                <a   href="{{url('/eleves/releves_soa/')}}" >
                    <i class="fa fa-barcode fa-5x"></i>
                    <h4>Relevé de notes Soa</h4>
                </a>
            </div>


        </div>


        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6" >
            <div class="div-square">
                <a   href="{{url('/eleves/releves_ndere/')}}" >
                    <i class="fa fa-share fa-5x"></i>
                    <h4>Relevé de notes Ngaoundéré</h4>
                </a>
            </div>


        </div>

        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6" >
            <div class="div-square">
                <a   href="{{url('/eleves/releves_bts/')}}" >
                    <i class="fa fa-share fa-5x"></i>
                    <h4>Relevé de notes BTS I et II sans modules</h4>
                </a>
            </div>


        </div>
        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6" >
            <div class="div-square">
                <a   href="{{url('eleves/diplome_soa/')}}" >
                    <i class="fa fa-share fa-5x"></i>
                    <h4>Diplômes des Etudiants de l'université de Yaoundé II</h4>
                </a>
            </div>


        </div>

        <div class="col-lg-3 col-md-3 col-sm-3 col-xs-6" >
            <div class="div-square">
                <a   href="{{url('/eleves/releve_estic/')}}" >
                    <i class="fa fa-share fa-5x"></i>
                    <h4>Releve de note ESSTIC</h4>
                </a>
            </div>


        </div>



    </div>


@endsection

@section('breadcrumb')
    <li class="active"><strong>@lang('menu.gestion_notes')</strong></li>
@endsection