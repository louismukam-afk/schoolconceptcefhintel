<div class="cef-receipt-actions">
    <button type="button" onclick="window.print()" class="btn btn-warning">@lang('inscription.imprimer')</button>
    <a href="{{ url('/inscriptions') }}" class="btn btn-default">Retour aux inscriptions</a>
</div>
<style>
 .cef-receipt-actions { margin-bottom:16px; }
 .cef-receipts { max-width:1000px; margin:auto; color:#222; font-family:Arial,sans-serif; }
 .cef-receipt { border:1px solid #9bb4c5; padding:20px; background:white; }
 .cef-receipt h2 { font-size:17px; text-align:center; margin:0 0 4px; }
 .cef-receipt-subtitle { text-align:center; font-size:10px; color:#555; margin-bottom:16px; }
 .cef-receipt-meta { display:flex; justify-content:space-between; gap:15px; border-bottom:1px solid #ccc; padding-bottom:12px; margin-bottom:12px; }
 .cef-receipt-number { color:#a22; white-space:nowrap; }
 .cef-receipt-columns { display:flex; gap:24px; }
 .cef-receipt-person { width:58%; }
 .cef-receipt-balance { width:42%; padding:12px; background:#f4f7fa; align-self:flex-start; }
 .cef-receipt p { font-size:12px; line-height:1.45; margin:0 0 7px; overflow-wrap:break-word; }
 .cef-receipt h3 { font-size:14px; margin:0 0 12px; }
 .cef-receipt-amount { font-size:16px; }
 .cef-receipt-signatures { display:flex; justify-content:space-between; margin-top:20px; gap:20px; }
 .cef-receipt-duplicate { display:none; }
 @media print {
   @page { size:A4 portrait; margin:8mm; }
   body,html { margin:0!important; padding:0!important; background:white!important; height:auto!important; }
   .navbar,.navbar-default,.formation-session-controls,.footer,.breadcrumb,.action,.big-title,.cef-receipt-actions,.loading_icon,.back-button { display:none!important; }
   #wrapper,#page-wrapper,#page-inner { margin:0!important; padding:0!important; width:100%!important; min-height:0!important; border:0!important; background:white!important; }
   .cef-receipts { width:100%; max-width:none; }
   .cef-receipt { box-sizing:border-box; min-height:128mm; padding:5mm; break-inside:avoid; page-break-inside:avoid; }
   .cef-receipt-duplicate { display:block; margin-top:5mm; padding-top:5mm; border-top:1px dashed #555; }
   .cef-receipt p { font-size:10px; line-height:1.4; margin-bottom:5px; }
   .cef-receipt h2 { font-size:14px; }
   .cef-receipt-balance { padding:3mm; }
 }
</style>
<div class="cef-receipts">
@foreach(array('Original', 'Duplicata') as $copy)
<div class="{{ $copy === 'Duplicata' ? 'cef-receipt-duplicate' : '' }}">
<article class="cef-receipt">
    <h2>@if($payement->type == -1) REÇU DES FRAIS D'INSCRIPTION @elseif($payement->type == 0) REÇU DES FRAIS DE SCOLARITÉ @else REÇU DE PAIEMENT @endif</h2>
    <div class="cef-receipt-subtitle">{{ $copy }} — PAYMENT RECEIPT</div>
    <div class="cef-receipt-meta"><strong>{{ $nom_etablissement }}</strong><strong class="cef-receipt-number">N° {{ $payement->numero }}</strong></div>
    <div class="cef-receipt-columns">
        <div class="cef-receipt-person">
            <p><strong>Matricule :</strong> {{ $inscription->eleve->matricule }}</p>
            <p><strong>Nom :</strong> {{ strtoupper($inscription->eleve->nom.' '.$inscription->eleve->prenom) }}</p>
            <p><strong>Cycle :</strong> {{ $cycle }} — <strong>Niveau :</strong> {{ $nniveau ? $nniveau->nom : '' }}</p>
            <p><strong>Filière :</strong> {{ $niveau ? $niveau->nom : '' }}</p>
            <p><strong>Spécialité :</strong> {{ $classe ? $classe->nom : '' }}</p>
            <p><strong>Montant du versement :</strong> <b class="cef-receipt-amount">{{ $payement->montant }} {{ trans('inscription.devise') }}</b></p>
            <p><strong>Motif :</strong> {{ isset($frais) ? $frais->nom : $payement->motif }}</p>
            <p><strong>Montant en lettres :</strong> {{ $payement->lettre }}</p>
            <p><strong>Mode de paiement :</strong> {{ $payement->mode_paye }}</p>
            <p><strong>Date :</strong> {{ $payement->date_payement }}</p>
        </div>
        <div class="cef-receipt-balance">
            <p><strong>Année académique :</strong> {{ $inscription->annee_scolaire }}</p>
            @if($inscription->formationSession)<p><strong>Session :</strong> {{ $inscription->formationSession->libelle }}</p>@endif
            <h3>Situation actuelle des paiements</h3>
            <p><strong>Total des frais :</strong> {{ $total === null ? 'Tarif non défini' : $total.' '.trans('inscription.devise') }}</p>
            <p><strong>Versements cumulés :</strong> {{ $solde.' '.trans('inscription.devise') }}</p>
            @if($montant_bourse > 0)<p><strong>Bourse :</strong> {{ $montant_bourse.' '.trans('inscription.devise') }}</p>@endif
            @if($bourse_a_verifier)<p>Bourse annuelle à répartir : plusieurs inscriptions existent. Bourse non déduite de ce solde.</p>@endif
            <p><strong>Reste à payer :</strong> {{ $reste === null ? 'Tarif non défini' : $reste.' '.trans('inscription.devise') }}</p>
            @if($avance > 0)<p><strong>Trop-perçu / avance :</strong> {{ $avance.' '.trans('inscription.devise') }}</p>@endif
        </div>
    </div>
    <div class="cef-receipt-signatures"><p><strong>Signature de l'étudiant</strong></p><p><strong>Caissier(e) :</strong> {{ $user }}<br>Signature et cachet</p></div>
</article>
</div>
@endforeach
</div>
