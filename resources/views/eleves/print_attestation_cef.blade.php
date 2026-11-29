@include('perso.functions')
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Attestation CEF Hintel</title>
<style>
@page { size: A4 landscape; margin: 5mm; }
* { box-sizing: border-box; }
body { margin: 0; color: #171717; font-family: Arial, sans-serif; }
.actions { text-align: center; padding: 8px; }
.certificate { position: relative; width: 287mm; height: 200mm; margin: 0 auto; overflow: hidden; background: #fff; page-break-after: always; }
.certificate:last-child { page-break-after: auto; }
.flag { position: absolute; top: 0; width: 35mm; height: 25mm; background: linear-gradient(135deg, #25813a 0 25%, #ed302a 25% 40%, #ffda16 40% 54%, transparent 54%); }
.flag.left { left: 0; } .flag.right { right: 0; transform: scaleX(-1); }
.flag:after { content: '★'; position: absolute; top: 3mm; left: 8mm; color: #ffda16; font-size: 12px; }
.frame { position: absolute; inset: 4mm; border: 1px solid #d9d9d9; pointer-events: none; }
.side { position: absolute; top: 83mm; bottom: 16mm; width: 5mm; background: #37365f; clip-path: polygon(50% 0, 100% 5%, 72% 5%, 100% 46%, 70% 50%, 100% 54%, 72% 95%, 100% 95%, 50% 100%, 0 95%, 28% 95%, 0 54%, 30% 50%, 0 46%, 28% 5%, 0 5%); }
.side.left { left: 8mm; } .side.right { right: 8mm; }
.ornament { position: absolute; left: 31mm; right: 31mm; height: 7mm; background: #37365f; clip-path: polygon(0 50%, 1% 0, 2% 35%, 22% 35%, 24% 10%, 26% 35%, 48% 35%, 50% 0, 52% 35%, 74% 35%, 76% 10%, 78% 35%, 98% 35%, 99% 0, 100% 50%, 99% 100%, 98% 65%, 78% 65%, 76% 90%, 74% 65%, 52% 65%, 50% 100%, 48% 65%, 26% 65%, 24% 90%, 22% 65%, 2% 65%, 1% 100%); }
.ornament.bottom { bottom: 5mm; }
.corner { position: absolute; color: #f5a623; font-size: 25px; font-weight: bold; line-height: 1; }
.corner.tl { top: 71mm; left: 7mm; } .corner.tr { top: 71mm; right: 7mm; transform: scaleX(-1); }
.corner.bl { bottom: 3mm; left: 7mm; transform: scaleY(-1); } .corner.br { bottom: 3mm; right: 7mm; transform: scale(-1); }
.watermark { position: absolute; width: 155mm; height: 120mm; left: 50%; top: 88mm; transform: translateX(-50%); object-fit: contain; opacity: .23; }
.body { position: relative; z-index: 1; padding: 4mm 24mm 0; }
.header { display: flex; align-items: center; justify-content: space-between; text-align: center; font-weight: bold; font-size: 12px; }
.header div { width: 37%; } .header img { width: 35mm; height: 23mm; object-fit: contain; }
.sub { color: #37365f; } h1 { color: #37365f; font-size: 25px; text-align: center; margin: 4mm 0 2mm; }
.contact { text-align: center; color: #37365f; font-size: 10px; font-weight: bold; line-height: 1.8; }
.authority { color: #d23b22; } .social { display: flex; justify-content: space-around; color: #171717; margin: 3mm 0 2mm; font-size: 10px; }
.social b { color: #526ca1; font-size: 16px; margin-right: 4px; }
.title-row { display: flex; align-items: center; margin-top: 1mm; }
.title-row:before, .title-row:after { content: ''; flex: 1; height: 7mm; background: #37365f; clip-path: polygon(0 50%, 5% 0, 8% 35%, 100% 35%, 100% 65%, 8% 65%, 5% 100%); }
.title-row:after { transform: scaleX(-1); }
.title { background: #37365f; color: white; text-align: center; font-size: 21px; font-weight: bold; padding: 2mm 3mm; white-space: nowrap; }
.translation { background: #f5a623; color: #37365f; text-align: center; font-size: 17px; font-weight: bold; margin: 0 auto 3mm; width: 110mm; padding: 1mm; }
.content { font-size: 16px; line-height: 1.35; font-weight: bold; }
.line { border-bottom: 1px dotted #222; padding: 0 4px; font-size: 18px; text-align: center; flex: 1; min-width: 0; overflow-wrap: anywhere; }
.row { display: flex; align-items: baseline; gap: 2px; }
.english { display: block; font-style: italic; font-size: 13px; line-height: 1.3; }
.closing { margin-top: 4mm; font-style: italic; }
.date { text-align: right; font-size: 12px; font-style: italic; margin-top: 2mm; }
.signatures { display: flex; justify-content: space-around; text-align: center; font-weight: bold; font-size: 14px; }
@media print { .actions { display: none; } .certificate { margin: 0; } body { -webkit-print-color-adjust: exact; print-color-adjust: exact; } }
</style>
</head>
<body>
<div class="actions"><button onclick="window.print()">Imprimer / Enregistrer en PDF</button></div>
@foreach($attestations as $attestation)
<?php $eleve = $attestation['eleve']; ?>
<div class="certificate">
    <div class="frame"></div><div class="flag left"></div><div class="flag right"></div>
    <div class="side left"></div><div class="side right"></div><div class="ornament bottom"></div>
    <div class="corner tl">❧</div><div class="corner tr">❧</div><div class="corner bl">❧</div><div class="corner br">❧</div>
    <img class="watermark" src="{{ asset('img/logo_cef.jpg') }}" alt="">
    <div class="body">
        <div class="header"><div>RÉPUBLIQUE DU CAMEROUN<br><span class="sub">Paix - Travail - Patrie</span></div><img src="{{ asset('img/logo_cef.jpg') }}" alt="CEF Hintel"><div>REPUBLIC OF CAMEROON<br><span class="sub">Peace - Work - Fatherland</span></div></div>
        <h1>CENTRE DE FORMATION PROFESSIONNELLE HINTEL</h1>
        <div class="contact"><span class="authority">Autorisé par arrêté Ministériel conjoint : MINTOUR / MINEFOP / N° 0023/CAB/ DU 18 Septembre 2007</span><br>Tél (+237) 650 201 300 / situé à Yaoundé Fabrique Ngousso à 100m de l’hôpital général / BP:4615 Ydé-Cameroun</div>
        <div class="social"><span><b>●</b>@cefhintel</span><span><b>✉</b> cefehintel.cm</span><span><b>🌐</b> www.cef.hintel.cm</span></div>
        <div class="title-row"><div class="title">ATTESTATION DE {{ $data['type'] == 'fin' ? 'FIN DE FORMATION' : 'RÉUSSITE' }}</div></div>
        <div class="translation">{{ $data['type'] == 'fin' ? 'Testimonial of End of Training' : 'Certificate of Achievement' }}</div>
        <div class="content">
            Nous soussignés &nbsp; CEF-HINTEL <span class="english">We, undersigned</span>
            <div class="row">Attestons que le (la) nommé(e) <span class="line">{{ $eleve->nom }} {{ $eleve->prenom }}</span></div><span class="english">Certifies that the nominee</span>
            <div class="row">Né(e) le <span class="line">{{ $eleve->date_naiss ? date('d/m/Y', strtotime($eleve->date_naiss)) : ' ' }}</span> à <span class="line">{{ $eleve->lieu_naiss }}</span></div><span class="english">Born on &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; at</span>
            <div class="row">A suivi une formation en <span class="line">{{ $data['formation'] }}</span> Spécialité <span class="line">{{ $data['specialite'] }}</span></div><span class="english">Has undergone a course in</span>
            <div class="row">Session du <span class="line">{{ date('d/m/Y', strtotime($data['debut'])) }}</span> au <span class="line">{{ date('d/m/Y', strtotime($data['fin'])) }}</span> Matricule <span class="line">{{ $eleve->matricule }}</span> Mention <span class="line">{{ getMention($attestation['moyenne'], 100) }}</span></div>
            <div class="closing">En foi de quoi la présente attestation de formation est établie pour servir et valoir ce que de droit</div><span class="english">This attestation has been awarded to serve all legal purpose</span>
        </div>
        <div class="date">Fait à Yaoundé le, {{ date('d/m/Y', strtotime($data['date_attestation'])) }}</div>
        <div class="signatures"><span>Le Promoteur</span><span>Le Récipiendaire</span><span>La Directrice</span></div>
    </div>
</div>
@endforeach
</body>
</html>
