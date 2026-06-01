@extends('skeleton')

@section('sub-content')
    <div class="col-md-12">
        <form class="form-inline hide-in-print" method="GET" action="{{url('/admin/journal-operations')}}">
            <div class="form-group">
                <label>Date de debut</label>
                <input type="date" name="date_debut" class="form-control" value="{{$date_debut}}">
            </div>
            <div class="form-group">
                <label>Date de fin</label>
                <input type="date" name="date_fin" class="form-control" value="{{$date_fin}}">
            </div>
            <div class="form-group">
                <label>Utilisateur</label>
                <select name="id_user" class="form-control autocomplete">
                    <option value="">Tous</option>
                    @foreach($users as $u)
                        <option value="{{$u->id}}" @if($id_user == $u->id) selected @endif>{{$u->fullname}}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary">
                <span class="fa fa-search"></span> Filtrer
            </button>
            <a href="#" class="btn btn-warning" onclick="window.print()">
                <span class="glyphicon glyphicon-print"></span> Imprimer
            </a>
        </form>

        <div class="list-cont" style="margin-top: 15px">
            <h2 style="font-size: 22px;text-align: center">Journal des operations</h2>
            <table class="table table-bordered table-striped table-condensed" id="idTableListe">
                <thead>
                <tr>
                    <th>#</th>
                    <th>Date</th>
                    <th>Utilisateur</th>
                    <th>Operation</th>
                    <th>Methode</th>
                    <th>Route</th>
                    <th>Controleur</th>
                    <th>Action permission</th>
                    <th>Statut</th>
                    <th>Adresse IP</th>
                </tr>
                </thead>
                <tbody>
                <?php $i = 1; ?>
                @foreach($logs as $log)
                    <tr>
                        <td>{{$i++}}</td>
                        <td>{{$log->created_at}}</td>
                        <td>{{$log->user_name}}</td>
                        <td>{{$log->operation_type}}</td>
                        <td>{{$log->method}}</td>
                        <td>{{$log->route_uri}}</td>
                        <td>{{$log->controller_action}}</td>
                        <td>{{$log->permission_action}}</td>
                        <td>{{$log->status_code}}</td>
                        <td>{{$log->ip_address}}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>

            {!! $logs->appends(['date_debut' => $date_debut, 'date_fin' => $date_fin, 'id_user' => $id_user])->render() !!}
        </div>
    </div>

    <script>
        $('#idTableListe').dataTable({
            pageLength: 100,
            order: [[1, 'desc']]
        });
        $('.autocomplete').chosen({width: '220px'});
    </script>
@endsection

@section('breadcrumb')
    <li><strong><a href="{{url('admin')}}">@lang('admin.dashboard')</a></strong></li>
    <li class="active"><strong>Journal des operations</strong></li>
@endsection
