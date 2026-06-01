@extends('skeleton')

@section('sub-content')
    <style>
        .operation-journal {
            padding: 18px 10px;
        }

        .operation-journal h2 {
            margin-top: 0;
            margin-bottom: 6px;
            font-size: 22px;
            color: #333;
        }

        .operation-journal .subtitle {
            margin-bottom: 14px;
            color: #777;
        }

        .operation-filters label {
            display: block;
            font-size: 12px;
            color: #333;
        }

        .operation-filters .form-control {
            height: 28px;
            padding: 3px 8px;
            font-size: 12px;
        }

        .operation-filters .btn {
            height: 28px;
            padding: 4px 13px;
            font-size: 12px;
        }

        .operation-table {
            margin-top: 10px;
            table-layout: fixed;
            background: white;
        }

        .operation-table thead th {
            background: #80051f;
            color: white;
            font-size: 12px;
            vertical-align: middle;
            border-color: #5c0316 !important;
        }

        .operation-table tbody td {
            font-size: 12px;
            vertical-align: middle !important;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .operation-date {
            white-space: pre-line;
        }

        .operation-table tbody tr:nth-child(even) {
            background: #fbf6f2;
        }

        .method-badge {
            display: inline-block;
            min-width: 42px;
            padding: 2px 6px;
            border-radius: 8px;
            background: #777;
            color: white;
            font-size: 11px;
            font-weight: bold;
            text-align: center;
        }

        .operation-data {
            max-height: 62px;
            overflow: auto;
            margin: 0;
            padding: 0;
            border: 0;
            background: transparent;
            white-space: pre-wrap;
            font-size: 11px;
            line-height: 1.35;
        }

        @media print {
            .hide-in-print {
                display: none !important;
            }
        }
    </style>

    <div class="col-md-12 operation-journal">
        <h2>Journal des operations</h2>
        <div class="subtitle">Audit des actions effectuees par les utilisateurs.</div>

        <form class="operation-filters hide-in-print" method="GET" action="{{url('/admin/journal-operations')}}">
            <div class="row">
                <div class="col-md-2">
                    <label>Date debut</label>
                    <input type="date" name="date_debut" class="form-control" value="{{$date_debut}}">
                </div>
                <div class="col-md-2">
                    <label>Date fin</label>
                    <input type="date" name="date_fin" class="form-control" value="{{$date_fin}}">
                </div>
                <div class="col-md-3">
                    <label>Utilisateur</label>
                    <select name="id_user" class="form-control">
                        <option value="">Tous</option>
                        @foreach($users as $u)
                            <option value="{{$u->id}}" @if($id_user == $u->id) selected @endif>{{$u->fullname}}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label>Methode</label>
                    <select name="method" class="form-control">
                        <option value="">Toutes</option>
                        @foreach(['GET', 'POST', 'PUT', 'PATCH', 'DELETE'] as $m)
                            <option value="{{$m}}" @if($method == $m) selected @endif>{{$m}}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label>Route</label>
                    <input type="text" name="route" class="form-control" value="{{$route}}" placeholder="Ex: retour_caisses.store">
                </div>
            </div>
            <div class="row" style="margin-top: 8px">
                <div class="col-md-12 text-center">
                    <button type="submit" class="btn btn-primary" style="background:#80051f;border-color:#80051f">
                        Filtrer
                    </button>
                    <a href="{{url('/admin/journal-operations')}}" class="btn btn-link" style="color:#80051f">Reset</a>
                    <button type="button" class="btn btn-success" onclick="exportOperationLogsExcel()">
                        <span class="fa fa-file-excel-o"></span> Excel
                    </button>
                    <button type="button" class="btn btn-warning" onclick="window.print()">
                        <span class="glyphicon glyphicon-print"></span> Imprimer
                    </button>
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-condensed operation-table" id="operation_logs_table">
                <thead>
                <tr>
                    <th style="width: 8%">Date</th>
                    <th style="width: 9%">Utilisateur</th>
                    <th style="width: 10%">Operation</th>
                    <th style="width: 8%">Methode</th>
                    <th style="width: 18%">Route</th>
                    <th style="width: 22%">URL</th>
                    <th style="width: 6%">Statut</th>
                    <th style="width: 27%">Donnees</th>
                </tr>
                </thead>
                <tbody>
                @foreach($logs as $log)
                    <?php
                        $routeLabel = $log->route_name ?: ($log->permission_action ?: $log->route_uri);
                        $urlLabel = $log->request_url ?: $log->route_uri;
                    ?>
                    <tr>
                        <td class="operation-date">{{str_replace(' ', "\n", $log->created_at)}}</td>
                        <td>{{$log->user_name}}</td>
                        <td>{{ucfirst($log->operation_type)}}</td>
                        <td><span class="method-badge">{{$log->method}}</span></td>
                        <td>{{$routeLabel}}</td>
                        <td>{{$urlLabel}}</td>
                        <td>{{$log->status_code}}</td>
                        <td><pre class="operation-data">{{$log->details}}</pre></td>
                    </tr>
                @endforeach
                @if(count($logs) <= 0)
                    <tr>
                        <td colspan="8" class="text-center">Aucune operation trouvee pour cette periode.</td>
                    </tr>
                @endif
                </tbody>
            </table>
        </div>

        <div class="hide-in-print">
            {!! $logs->appends(['date_debut' => $date_debut, 'date_fin' => $date_fin, 'id_user' => $id_user, 'method' => $method, 'route' => $route])->render() !!}
        </div>
    </div>

    <script>
        function exportOperationLogsExcel()
        {
            var table = document.getElementById('operation_logs_table');
            if (!table) {
                return;
            }

            var html = table.outerHTML.replace(/ /g, '%20');
            var filename = 'journal_operations_' + new Date().toISOString().slice(0, 10) + '.xls';
            var link = document.createElement('a');

            link.href = 'data:application/vnd.ms-excel;charset=utf-8,' + html;
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    </script>
@endsection

@section('breadcrumb')
    <li><strong><a href="{{url('admin')}}">Accueil</a></strong></li>
    <li class="active"><strong>Journal des operations</strong></li>
@endsection
