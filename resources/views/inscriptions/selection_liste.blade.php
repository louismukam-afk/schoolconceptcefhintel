@extends('skeleton')
@section('sub-content')

    <style>
        .panel-success>.panel-heading {
            background-color: #3c763d;
            color:white;
            border:solid 1px #3c763d;
        }
        .panel-success {

            border:solid 1px #3c763d;
        }
    </style>
    <div id="monaccordeon" class="panel-group col-md-12">
        <h3>{{trans('inscription.choix_liste')}}</h3>
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <a class="accordion-toggle" href="#item1" dataparent="#monaccordeon"
                       data-toggle="collapse">
                        {{trans('inscription.eleves_inscrits')}}
                    </a>
                </h3>
            </div>

          


            <div id="item1"
                 class="panel-collapse collapsing">
                <div
                        class="panel-body">
                    <li class="col-md-12"><a  href={{URL::to('/inscriptions/listes/show?id=0')}}>{{trans('inscription.all_eleves')}}</a></li>
                    <form class="form-inline col-md-12 ajax-list-form global-cycle-nniveau-form" method="GET" action="{{URL::to('/inscriptions/listes/show')}}" style="margin: 10px 0 15px">
                        <input type="hidden" name="id" value="0">
                        <div class="form-group">
                            <label>@lang('admin.cycle')</label>
                            <select name="cycle" class="form-control global-cycle-select" required>
                                @foreach($cycles as $cy)
                                    <option value="{{$cy->id}}">{{$cy->nom}}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>@lang('admin.nniveau')</label>
                            <select name="nniveau" class="form-control global-nniveau-select" required>
                                @foreach($nniveaux as $nn)
                                    <option value="{{$nn->id}}" data-cycle="{{$nn->id_cycle}}">{{$nn->nom}}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">Afficher le niveau</button>
                    </form>


                    @foreach($niveaux as $n)
                        <div class="col-md-6">
                            <h4 class="page-header"> {{$n->getNom()}}</h4>

                            @foreach($classes as $c)
                                <div class="col-md-12">
                                    @if($c->id_niveau==$n->id)
                                        <li class="col-md-12"><a data-toggle="modal" data-backdrop="false" href="#choose_level" onclick="choose_level({{$c->id}}, '{{URL::to('/inscriptions/listes/show')}}', '')">{{$c->getNom()}}</a></li>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endforeach


                </div>

            </div>
        </div>
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <a class="accordion-toggle" href="#item12" dataparent="#monaccordeon"
                       data-toggle="collapse">
                        Listes des étudiants avec contacts parents
                    </a>
                </h3>
            </div>

            <div id="item12"
                 class="panel-collapse collapsing">
                <div
                        class="panel-body">
                    <li class="col-md-12"><a  href={{URL::to('/inscriptions/listes/showParents?id=0')}}>{{trans('inscription.all_eleves')}}</a></li>
                    <form class="form-inline col-md-12 ajax-list-form global-cycle-nniveau-form" method="GET" action="{{URL::to('/inscriptions/listes/showParents')}}" style="margin: 10px 0 15px">
                        <input type="hidden" name="id" value="0">
                        <div class="form-group">
                            <label>@lang('admin.cycle')</label>
                            <select name="cycle" class="form-control global-cycle-select" required>
                                @foreach($cycles as $cy)
                                    <option value="{{$cy->id}}">{{$cy->nom}}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>@lang('admin.nniveau')</label>
                            <select name="nniveau" class="form-control global-nniveau-select" required>
                                @foreach($nniveaux as $nn)
                                    <option value="{{$nn->id}}" data-cycle="{{$nn->id_cycle}}">{{$nn->nom}}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">Afficher le niveau</button>
                    </form>


                    @foreach($niveaux as $n)
                        <div class="col-md-6">
                            <h4 class="page-header"> {{$n->getNom()}}</h4>

                            @foreach($classes as $c)
                                <div class="col-md-12">
                                    @if($c->id_niveau==$n->id)
                                        <li class="col-md-12"><a data-toggle="modal" data-backdrop="false" href="#choose_level" onclick="choose_level({{$c->id}}, '{{URL::to('/inscriptions/listes/showParents')}}', '')">{{$c->getNom()}}</a></li>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endforeach


                </div>

            </div>
        </div>

        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <a class="accordion-toggle" href="#itemRemise" dataparent="#monaccordeon"
                       data-toggle="collapse">
                        Listes des remises accordees
                    </a>
                </h3>
            </div>

            <div id="itemRemise"
                 class="panel-collapse collapsing">
                <div
                        class="panel-body">
                    <li class="col-md-12"><a href="{{URL::to('/inscriptions/remise/liste?id=0')}}">Liste des remises</a></li>
                    <form class="form-inline col-md-12 ajax-list-form global-cycle-nniveau-form" method="GET" action="{{URL::to('/inscriptions/remise/liste')}}" style="margin: 10px 0 15px">
                        <input type="hidden" name="id" value="0">
                        <div class="form-group">
                            <label>@lang('admin.cycle')</label>
                            <select name="cycle" class="form-control global-cycle-select" required>
                                @foreach($cycles as $cy)
                                    <option value="{{$cy->id}}">{{$cy->nom}}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>@lang('admin.nniveau')</label>
                            <select name="nniveau" class="form-control global-nniveau-select" required>
                                @foreach($nniveaux as $nn)
                                    <option value="{{$nn->id}}" data-cycle="{{$nn->id_cycle}}">{{$nn->nom}}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">Afficher le niveau</button>
                    </form>
                </div>

            </div>
        </div>

        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <a class="accordion-toggle" href="#item2" dataparent="#monaccordeon"
                       data-toggle="collapse">
                        {{trans('admin.scolarite_pi')}}
                    </a>
                </h3>
            </div>

            <div id="item2"
                 class="panel-collapse collapsing">
                <div class="panel-body">
                    <form class="form-horizontal" id="check_list_pay_form" method="get" action="{{route('show_sco_liste')}}">
                        <div class="">

                            <div class="row">
                                <div class="col-md-5" >
                                    <div class="form-group" style="padding: 5px 10px">
                                        <label>@lang('admin.tranche'): </label>
                                        <select form="check_list_pay_form" id="option" name="option" class="form-control" required="required">
                                            <option value="" disabled>-- @lang('admin.selectionner') --</option>
                                            <option value="1"> @lang('admin.tranche1') </option>
                                            <option value="2"> @lang('admin.tranche2') </option>
                                            <option value="3"> @lang('admin.tranche3') </option>
                                            <option value="4"> @lang('admin.tranche4') </option>
                                            <option value="5"> @lang('admin.tranche5') </option>
                                            <option value="6"> @lang('admin.schoolfees') </option>
                                        </select>

                                    </div>
                                </div>

                                <div class="col-md-5" >
                                    <div class="form-group" style="padding: 5px 10px">
                                        <label>Type: </label>
                                        <select form="check_list_pay_form" id="type_pay" name="type" class="form-control" required>
                                            <option value="0">@lang('admin.impaye')</option>
                                            <option value="1">@lang('admin.paye')</option>
                                        </select>

                                    </div>
                                </div>
                            </div>

                            <div class="row">


                                <div class="col-md-5">
                                    <div class="form-group" style="padding: 5px 10px">
                                        <label>@lang('admin.specialites')  : </label>

                                        <select form="check_list_pay_form" id="select_classe_for_pay" name="id" class="form-control autocomplete" onchange="classForPayChange()" required>
                                            <?php $n=0;$i=0; ?>
                                            <option value="" disabled> -- @lang('admin.choix_classe') --</option>
                                            <option value="0"> @lang('admin.tous') </option>
                                            @foreach($classes_list as $c)
                                                @if($i=0)
                                                    <optgroup label="<{{$c->niveau->getNom()}}">
                                                        <?php  $i++; ?>
                                                        @endif
                                                        @if($c->id_niveau!=$n)
                                                            <?php $n = $c->id_niveau ?>
                                                    </optgroup>
                                                    <optgroup label="{{$c->niveau->getNom()}}">
                                                        @endif
                                                        <option id="{{$c->niveau->id}}" value="{{$c->id}}" @if(old('classe')==$c->id) selected @endif>{{$c->getNom()}}</option>
                                                        @endforeach
                                                    </optgroup>
                                        </select>

                                    </div>
                                </div>



                            </div>
                            <div class="row">
                                <div class="col-md-5">
                                    <div class="form-group" style="padding: 5px 10px">
                                        <label>  @lang('admin.nniveau') </label>
                                        <select form="check_list_pay_form"  name="nniveau" class="form-control" id="select_nniveau_for_pay">
                                            @foreach($nniveaux as $nn)
                                                <option value="{{$nn->id}}"  @if(old('nniveau')==$nn->id) selected @endif>{{$nn->nom}}</option>
                                            @endforeach
                                        </select>

                                    </div>
                                </div>
                            </div>






                        </div>

                        <div class="row">
                            <div class="col-md-6 col-md-offset-3">
                                <input type="submit" class="btn btn-success form-control" value="{{trans('admin.confirmer')}}" >

                            </div>
                        </div>
                    </form>
                </div>

            </div>
        </div>




        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <a class="accordion-toggle" href="#item3" dataparent="#monaccordeon"
                       data-toggle="collapse">
                        {{trans('admin.fiche_scolarite')}}
                    </a>
                </h3>
            </div>

            <div id="item3"
                 class="panel-collapse collapsing">
                <div class="panel-body">
                    @foreach($niveaux as $n)
                        <div class="col-md-6">
                            <h4 class="page-header"> {{$n->getNom()}}</h4>

                            @foreach($classes as $c)
                                <div class="col-md-12">
                                    @if($c->id_niveau==$n->id)
                                        <li class="col-md-12"><a data-toggle="modal" data-backdrop="false" href="#choose_level" onclick="choose_level({{$c->id}}, '{{URL::to('/inscriptions/fiche-scolarite')}}', '')">{{$c->getNom()}}</a></li>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endforeach


                </div>

            </div>
        </div>






        <div class="panel panel-success">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <a class="accordion-toggle" href="#item8" dataparent="#monaccordeon"
                       data-toggle="collapse">
                        {{trans('admin.frais_pi')}}
                    </a>
                </h3>
            </div>



            <div id="item8"
                 class="panel-collapse collapsing">
                <div class="panel-body">
                    <form class="form-horizontal" id="check_list_form" method="get" action="{{route('show_frais_liste')}}">
                        <div class="">

                           <div class="row">
                                   <div class="col-md-5" >
                                       <div class="form-group" style="padding: 5px 10px">
                                           <label>@lang('admin.frais'): </label>
                                           <select form="check_list_form" id="frais" name="frais" class="form-control" required="required">
                                               <option value="">-- @lang('admin.selectionner') --</option>
                                               @foreach($frais as $f)
                                                   <option value="{{$f->id}}"> {{$f->nom}} </option>
                                               @endforeach
                                           </select>

                                       </div>
                                   </div>

                               <div class="col-md-5" >
                                   <div class="form-group" style="padding: 5px 10px">
                                       <label>Type: </label>
                                       <select form="check_list_form" id="type" name="type" class="form-control" required>
                                           <option value="0">@lang('admin.impaye')</option>
                                           <option value="1">@lang('admin.paye')</option>
                                       </select>

                                   </div>
                               </div>
                           </div>

                            <div class="row">


                                <div class="col-md-5">
                                    <div class="form-group" style="padding: 5px 10px">
                                        <label>@lang('admin.specialites')  : </label>

                                        <select form="check_list_form" id="select_classe_for_frais" name="classe" class="form-control autocomplete" onchange="classForFraisChange()" required>
                                            <?php $n=0;$i=0; ?>
                                            <option value="" disabled> -- @lang('admin.choix_classe') --</option>
                                                <option value="0"> @lang('admin.tous') </option>
                                            @foreach($classes_list as $c)
                                                @if($i=0)
                                                    <optgroup label="<{{$c->niveau->getNom()}}">
                                                        <?php  $i++; ?>
                                                        @endif
                                                        @if($c->id_niveau!=$n)
                                                            <?php $n=$c->id_niveau ?>
                                                    </optgroup>
                                                    <optgroup label="{{$c->niveau->getNom()}}">
                                                        @endif
                                                        <option id="{{$c->niveau->id}}" value="{{$c->id}}" @if(old('classe')==$c->id) selected @endif>{{$c->getNom()}}</option>
                                                        @endforeach
                                                    </optgroup>
                                        </select>

                                    </div>
                                </div>



                            </div>
                            <div class="row">
                                  <div class="col-md-5">
                                      <div class="form-group" style="padding: 5px 10px">
                                          <label>  @lang('admin.nniveau') </label>
                                          <select form="check_list_form"  name="nniveau" class="form-control" id="select_nniveau_for_frais">
                                              @foreach($nniveaux as $nn)
                                                  <option value="{{$nn->id}}"  @if(old('nniveau')==$nn->id) selected @endif>{{$nn->nom}}</option>
                                              @endforeach
                                          </select>

                                      </div>
                                  </div>
                            </div>






                        </div>

                        <div class="row">
                            <div class="col-md-6 col-md-offset-3">
                                <input type="submit" class="btn btn-success form-control" value="{{trans('admin.confirmer')}}" >

                            </div>
                        </div>
                    </form>
                </div>

            </div>
        </div>

        <div class="panel panel-danger">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <a class="accordion-toggle" href="#item9" dataparent="#monaccordeon"
                       data-toggle="collapse">
                        {{trans('admin.bourse')}}
                    </a>
                </h3>
            </div>



            <div id="item9"
                 class="panel-collapse collapsing">
                <div class="panel-body">
                    <form class="form-horizontal" id="check_list_form_bourse" method="get" action="{{route('show_bourses_liste')}}">
                        <div class="">

                            <div class="row">
                                <div class="col-md-5">
                                    <div class="form-group" style="padding: 5px 10px">
                                        <label>@lang('admin.specialites')  : </label>

                                        <select form="check_list_form_bourse" id="select_classe_for_bourses" name="classe" class="form-control autocomplete" onchange="classForBoursesChange()" required>
                                            <?php $n=0;$i=0; ?>
                                            <option value="" disabled> -- @lang('admin.choix_classe') --</option>
                                                <option value="0"> @lang('admin.tous') </option>
                                            @foreach($classes_list as $c)
                                                @if($i=0)
                                                    <optgroup label="<{{$c->niveau->getNom()}}">
                                                        <?php  $i++; ?>
                                                        @endif
                                                        @if($c->id_niveau!=$n)
                                                            <?php $n=$c->id_niveau ?>
                                                    </optgroup>
                                                    <optgroup label="{{$c->niveau->getNom()}}">
                                                        @endif
                                                        <option id="{{$c->niveau->id}}" value="{{$c->id}}" @if(old('classe')==$c->id) selected @endif>{{$c->getNom()}}</option>
                                                        @endforeach
                                                    </optgroup>
                                        </select>

                                    </div>
                                </div>

                                <div class="col-md-5">
                                    <div class="form-group" style="padding: 5px 10px">
                                        <label>  @lang('admin.nniveau') </label>
                                        <select form="check_list_form_bourse"  name="nniveau" class="form-control" id="select_nniveau_for_bourses">
                                            @foreach($nniveaux as $nn)
                                                <option value="{{$nn->id}}"  @if(old('nniveau')==$nn->id) selected @endif>{{$nn->nom}}</option>
                                            @endforeach
                                        </select>

                                    </div>
                                </div>

                            </div>







                        </div>

                        <div class="row">
                            <div class="col-md-6 col-md-offset-3">
                                <input type="submit" class="btn btn-success form-control" value="{{trans('admin.confirmer')}}" >

                            </div>
                        </div>
                    </form>
                </div>

            </div>
        </div>


             <div class="panel panel-danger">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <a class="accordion-toggle" href="#item10" dataparent="#monaccordeon"
                       data-toggle="collapse">
                        {{trans('admin.acces')}}
                    </a>
                </h3>
            </div>



            <div id="item10"
                 class="panel-collapse collapsing">
                <div class="panel-body">
                    <form class="form-horizontal" id="check_list_form_acces" method="get" action="{{route('show_acces_liste')}}">
                        <div class="">

                            <div class="row">
                                <div class="col-md-5">
                                    <div class="form-group" style="padding: 5px 10px">
                                        <label>@lang('admin.specialites')  : </label>

                                        <select form="check_list_form_acces" id="select_classe_for_acces" name="classe" class="form-control autocomplete" onchange="classForaccesChange()" required>
                                            <?php $n=0;$i=0; ?>
                                            <option value="" disabled> -- @lang('admin.choix_classe') --</option>
                                            <option value="0"> @lang('admin.tous') </option>
                                            @foreach($classes_list as $c)
                                                @if($i=0)
                                                    <optgroup label="<{{$c->niveau->getNom()}}">
                                                        <?php  $i++; ?>
                                                        @endif
                                                        @if($c->id_niveau!=$n)
                                                            <?php $n=$c->id_niveau ?>
                                                    </optgroup>
                                                    <optgroup label="{{$c->niveau->getNom()}}">
                                                        @endif
                                                        <option id="{{$c->niveau->id}}" value="{{$c->id}}" @if(old('classe')==$c->id) selected @endif>{{$c->getNom()}}</option>
                                                        @endforeach
                                                    </optgroup>
                                        </select>

                                    </div>
                                </div>

                                <div class="col-md-5">
                                    <div class="form-group" style="padding: 5px 10px">
                                        <label>  @lang('admin.nniveau') </label>
                                        <select form="check_list_form_acces"  name="nniveau" class="form-control" id="select_nniveau_for_acces">
                                            @foreach($nniveaux as $nn)
                                                <option value="{{$nn->id}}"  @if(old('nniveau')==$nn->id) selected @endif>{{$nn->nom}}</option>
                                            @endforeach
                                        </select>

                                    </div>
                                </div>

                            </div>







                        </div>

        



                        <div class="row">
                            <div class="col-md-6 col-md-offset-3">
                                <input type="submit" class="btn btn-success form-control" value="{{trans('admin.confirmer')}}" >

                            </div>
                        </div>
                    </form>
                </div>

            </div>
        </div>



        <div class="panel panel-success">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <a class="accordion-toggle" href="#item11" dataparent="#monaccordeon"
                       data-toggle="collapse">
                        Liste des accès autorisés
                    </a>
                </h3>
            </div>



            <div id="item11"
                 class="panel-collapse collapsing">
                <div class="panel-body">
                    <form class="form-horizontal" id="check_list_form_accesok" method="get" action="{{route('show_accesok_liste')}}">
                        <div class="">

                            <div class="row">
                                <div class="col-md-5">
                                    <div class="form-group" style="padding: 5px 10px">
                                        <label>@lang('admin.specialites')  : </label>

                                        <select form="check_list_form_accesok" id="select_classe_for_accesok" name="classe" class="form-control autocomplete" onchange="classForaccesokChange()" required>
                                            <?php $n=0;$i=0; ?>
                                            <option value="" disabled> -- @lang('admin.choix_classe') --</option>
                                            <option value="0"> @lang('admin.tous') </option>
                                            @foreach($classes_list as $c)
                                                @if($i=0)
                                                    <optgroup label="<{{$c->niveau->getNom()}}">
                                                        <?php  $i++; ?>
                                                        @endif
                                                        @if($c->id_niveau!=$n)
                                                            <?php $n=$c->id_niveau ?>
                                                    </optgroup>
                                                    <optgroup label="{{$c->niveau->getNom()}}">
                                                        @endif
                                                        <option id="{{$c->niveau->id}}" value="{{$c->id}}" @if(old('classe')==$c->id) selected @endif>{{$c->getNom()}}</option>
                                                        @endforeach
                                                    </optgroup>
                                        </select>

                                    </div>
                                </div>

                                <div class="col-md-5">
                                    <div class="form-group" style="padding: 5px 10px">
                                        <label>  @lang('admin.nniveau') </label>
                                        <select form="check_list_form_accesok"  name="nniveau" class="form-control" id="select_nniveau_for_accesok">
                                            @foreach($nniveaux as $nn)
                                                <option value="{{$nn->id}}"  @if(old('nniveau')==$nn->id) selected @endif>{{$nn->nom}}</option>
                                            @endforeach
                                        </select>

                                    </div>
                                </div>

                            </div>







                        </div>

                        <div class="row">
                            <div class="col-md-6 col-md-offset-3">
                                <input type="submit" class="btn btn-success form-control" value="{{trans('admin.confirmer')}}" >

                            </div>
                        </div>
                    </form>
                </div>

            </div>
        </div>



    </div>

    <div id="ajax-list-result" class="col-md-12" style="margin-top: 15px"></div>





    <script>

        $(function (){
            classForFraisChange()
            classForPayChange()
            classForBoursesChange()
            classForaccesChange()
            classForaccesokChange()
        })

        function classForFraisChange()
        {
            selectClass = $('#select_classe_for_frais');
            selectNNiveau = $('#select_nniveau_for_frais');

            selectNNiveau.removeAttr('disabled');
        }
        function classForaccesChange()
        {
            selectClass = $('#select_classe_for_acces');
            selectNNiveau = $('#select_nniveau_for_acces');

            selectNNiveau.removeAttr('disabled');
        }


        function classForaccesokChange()
        {
            selectClass = $('#select_classe_for_accesok');
            selectNNiveau = $('#select_nniveau_for_accesok');

            selectNNiveau.removeAttr('disabled');
        }
        function classForBoursesChange()
        {
            selectClass = $('#select_classe_for_bourses');
            selectNNiveau = $('#select_nniveau_for_bourses');

            selectNNiveau.removeAttr('disabled');
        }

        function classForPayChange()
        {
            selectClass = $('#select_classe_for_pay');
            selectNNiveau = $('#select_nniveau_for_pay');

            selectNNiveau.removeAttr('disabled');
        }

        function filterGlobalNNiveauOptions(form) {
            var selectedCycle = form.find('.global-cycle-select').val();
            var niveauSelect = form.find('.global-nniveau-select');
            var firstVisible = null;

            niveauSelect.find('option').each(function () {
                var option = $(this);
                var show = (option.data('cycle') || '').toString() === selectedCycle;
                option.prop('disabled', !show).toggle(show);
                if (show && firstVisible === null) {
                    firstVisible = option.val();
                }
            });

            if (firstVisible !== null && !niveauSelect.find('option:selected').is(':visible')) {
                niveauSelect.val(firstVisible);
            }
        }

        function loadGlobalNNiveaux(form) {
            var selectedCycle = form.find('.global-cycle-select').val();
            var niveauSelect = form.find('.global-nniveau-select');

            if (!selectedCycle) {
                niveauSelect.html('<option value="">-- Choisir le cycle --</option>');
                return;
            }

            niveauSelect.prop('disabled', true).html('<option value="">Chargement...</option>');

            $.ajax({
                url: '{{url('/admin/nniveaux/get')}}/' + selectedCycle,
                type: 'GET',
                success: function (data) {
                    var options = '';

                    $.each(data, function (index, niveau) {
                        options += '<option value="' + niveau.id + '">' + niveau.nom + '</option>';
                    });

                    if (!options) {
                        options = '<option value="">Aucun niveau pour ce cycle</option>';
                    }

                    niveauSelect.html(options);
                },
                error: function () {
                    filterGlobalNNiveauOptions(form);
                },
                complete: function () {
                    niveauSelect.prop('disabled', false);
                }
            });
        }

        function isAjaxListUrl(url) {
            return url && (
                url.indexOf('/inscriptions/listes/') !== -1 ||
                url.indexOf('/inscriptions/fiche-scolarite') !== -1 ||
                url.indexOf('/inscriptions/payement/list/') !== -1 ||
                url.indexOf('/inscriptions/remise/liste') !== -1
            );
        }

        function initAjaxListTable() {
            var table = $('#ajax-list-result #idTableListe');
            if (!table.length || !$.fn.dataTable) {
                return;
            }
            var exportTitle = $.trim($('#ajax-list-result .list-cont h2').text());
            if (!exportTitle) {
                exportTitle = $.trim($('#ajax-list-result #idTableListe caption').text());
            }

            if ($.fn.dataTable.isDataTable && $.fn.dataTable.isDataTable(table)) {
                if ($.fn.DataTable) {
                    table.DataTable().destroy();
                } else {
                    table.dataTable().fnDestroy();
                }
            }

            var tableOptions = {
                dom: 'Bfrtip',
                pageLength: 50,
                deferRender: true,
                buttons: [
                    {
                        extend: 'excelHtml5',
                        text: '<i class="fa fa-file-excel-o"></i> Excel',
                        titleAttr: 'Export to Excel',
                        title: exportTitle,
                        exportOptions: {
                            columns: ':not(:last-child)'
                        }
                    },
                    {
                        extend: 'pdfHtml5',
                        text: '<i class="fa fa-file-pdf-o"></i> PDF',
                        titleAttr: 'PDF',
                        title: exportTitle,
                        exportOptions: {
                            columns: ':not(:last-child)'
                        }
                    }
                ]
            };

            if ($.fn.DataTable) {
                table.DataTable(tableOptions);
            } else {
                table.dataTable(tableOptions);
            }
        }

        function runAjaxListScripts(html) {
            var scripts = html.find('script');
            scripts.each(function () {
                var code = this.text || this.textContent || this.innerHTML || '';
                if (code.indexOf('idTableListe') !== -1 || code.indexOf('editStudentAccess') !== -1 || code.indexOf('editer_payement') !== -1) {
                    code = code.replace(/jQuery\.noConflict\(\);\s*/g, '');
                    $.globalEval(code);
                }
            });
        }

        function loadListAjax(url) {
            if (!isAjaxListUrl(url)) {
                window.location.href = url;
                return;
            }

            $.ajax({
                url: url,
                type: 'GET',
                beforeSend: function () {
                    showLoader();
                    $('#ajax-list-result').html('<div class="alert alert-info">Chargement...</div>');
                },
                success: function (response) {
                    var html = $('<div>').append($.parseHTML(response, document, true));
                    var content = html.find('.ajax-list-content').first();
                    var modals = html.find('.modal');

                    if (!content.length) {
                        content = html.find('.list-cont').first();
                    }

                    if (!content.length) {
                        content = html.find('.col-md-8').first();
                    }

                    if (!content.length) {
                        window.location.href = url;
                        return;
                    }

                    $('#ajax-list-result').html(content);
                    if (modals.length) {
                        $('#ajax-list-result').append(modals);
                    }
                    runAjaxListScripts(html);
                    initAjaxListTable();
                    $('html, body').animate({scrollTop: $('#ajax-list-result').offset().top - 80}, 250);
                },
                error: function () {
                    $('#ajax-list-result').html('<div class="alert alert-danger">Erreur pendant le chargement de la liste.</div>');
                },
                complete: function () {
                    hideLoader();
                    $('.modal').modal('hide');
                }
            });
        }

        $(function () {
            $('.global-cycle-nniveau-form').each(function () {
                loadGlobalNNiveaux($(this));
            });

            $('.global-cycle-select').on('change', function () {
                loadGlobalNNiveaux($(this).closest('.global-cycle-nniveau-form'));
            });

            $('#monaccordeon').on('click', 'a[href]', function (e) {
                var url = $(this).attr('href');
                if (url && url.charAt(0) !== '#' && isAjaxListUrl(url)) {
                    e.preventDefault();
                    loadListAjax(url);
                }
            });

            $('#choix_level_form').on('submit', function (e) {
                var url = $(this).attr('action') + '?' + $(this).serialize();
                if (isAjaxListUrl(url)) {
                    e.preventDefault();
                    loadListAjax(url);
                }
            });

            $('#check_list_pay_form, #check_list_form, #check_list_form_bourse, #check_list_form_acces, #check_list_form_accesok').on('submit', function (e) {
                var url = $(this).attr('action') + '?' + $(this).serialize();
                if (isAjaxListUrl(url)) {
                    e.preventDefault();
                    loadListAjax(url);
                }
            });

            $('.ajax-list-form').on('submit', function (e) {
                var url = $(this).attr('action') + '?' + $(this).serialize();
                if (isAjaxListUrl(url)) {
                    e.preventDefault();
                    loadListAjax(url);
                }
            });
        });
    </script>
@endsection

@section('breadcrumb')
    <li><strong><a href="{{url('inscriptions')}}">@lang('menu.gestion_inscriptions')</a></strong></li>
    <li class="active"><strong>{{$titre}}</strong></li>
@endsection
