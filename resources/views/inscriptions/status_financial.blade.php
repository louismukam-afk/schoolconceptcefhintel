<div class="panel panel-primary">
    <div class="panel-heading">
        <h4 class="panel-title"><strong>Situation financière - {{ $inscription->annee_scolaire }}</strong></h4>
    </div>
    <div class="panel-body">
        @if(!$financialStatus['profile'])
            <div class="alert alert-warning">Tarif de scolarité introuvable pour cette inscription. Les montants prévus restent à vérifier.</div>
        @endif
        @if($financialStatus['bourse_a_verifier'])
            <div class="alert alert-warning">La bourse doit être rattachée à une inscription avant d'être comptabilisée ici.</div>
        @endif
        <div class="table-responsive">
            <table class="table table-bordered table-condensed">
                <thead>
                <tr>
                    <th>Rubrique</th>
                    <th class="text-right">Prévu</th>
                    <th class="text-right">Payé</th>
                    <th class="text-right">Bourse</th>
                    <th class="text-right">Reste</th>
                    <th class="text-right">Avance</th>
                </tr>
                </thead>
                <tbody>
                @foreach($financialStatus['rows'] as $row)
                    <tr>
                        <td>{{ $row['libelle'] }}</td>
                        <td class="text-right">{{ $row['prevu'] === null ? 'À vérifier' : number_format($row['prevu'], 0, ',', ' ') }}</td>
                        <td class="text-right">{{ number_format($row['paye'], 0, ',', ' ') }}</td>
                        <td class="text-right">{{ number_format($row['bourse'], 0, ',', ' ') }}</td>
                        <td class="text-right">{{ $row['reste'] === null ? 'À vérifier' : number_format($row['reste'], 0, ',', ' ') }}</td>
                        <td class="text-right">{{ number_format($row['avance'], 0, ',', ' ') }}</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot>
                <tr>
                    <th>Total</th>
                    <th class="text-right">{{ $financialStatus['total_prevu'] === null ? 'À vérifier' : number_format($financialStatus['total_prevu'], 0, ',', ' ') }}</th>
                    <th class="text-right">{{ number_format($financialStatus['total_paye'], 0, ',', ' ') }}</th>
                    <th class="text-right">{{ number_format($financialStatus['total_bourse'], 0, ',', ' ') }}</th>
                    <th class="text-right">{{ $financialStatus['total_reste'] === null ? 'À vérifier' : number_format($financialStatus['total_reste'], 0, ',', ' ') }}</th>
                    <th class="text-right">{{ number_format($financialStatus['total_avance'], 0, ',', ' ') }}</th>
                </tr>
                </tfoot>
            </table>
        </div>
        <p class="help-block">Les frais annexes sont inclus lorsqu'un paiement a été enregistré pour cette rubrique.</p>
        @if(count($financialStatus['tranches']))
            <h4>Tranches de scolarité</h4>
            <div class="table-responsive">
                <table class="table table-bordered table-condensed">
                    <thead><tr><th>Tranche</th><th class="text-right">Montant</th><th class="text-right">Couvert (paiements + bourse)</th><th class="text-right">Reste</th></tr></thead>
                    <tbody>
                    @foreach($financialStatus['tranches'] as $tranche)
                        <tr>
                            <td>{{ $tranche['numero'] }}</td>
                            <td class="text-right">{{ number_format($tranche['montant'], 0, ',', ' ') }}</td>
                            <td class="text-right">{{ number_format($tranche['couvert'], 0, ',', ' ') }}</td>
                            <td class="text-right">{{ number_format($tranche['reste'], 0, ',', ' ') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
