@include('perso.functions')
<?php
    $printFormat = strtolower(\Input::get('format', 'a4'));
    if (!in_array($printFormat, array('a4', 'a3'))) {
        $printFormat = 'a4';
    }
    $currentUrl = \Request::url();
    $query = \Input::all();
    $printUrlA4 = $currentUrl.'?'.http_build_query(array_merge($query, array('format' => 'a4')));
    $printUrlA3 = $currentUrl.'?'.http_build_query(array_merge($query, array('format' => 'a3')));
    $academicYear = isset($generation) ? $generation->annee_academique : session('year');
    $courseGroups = array(
        0 => "Unités d'enseignement Fondamentales/Common courses",
        1 => "Unités d'enseignement Transversales/Common courses",
        2 => "Unités d'enseignement Professionnelles/Professional courses",
    );
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Relevés de notes annuels — CEF Hintel</title>
    <link rel="stylesheet" href="{{ URL::asset('css/releve-cef.css') }}">
    <style>@page { size: {{ strtoupper($printFormat) }} portrait; margin: 8mm 4mm; }</style>
</head>
<body class="cef-transcripts cef-format-{{ $printFormat }}">
    <nav class="cef-toolbar" aria-label="Options d'impression">
        <a href="{{ $printUrlA4 }}" class="cef-button @if($printFormat == 'a4') is-active @endif" @if($printFormat == 'a4') aria-current="page" @endif>A4 portrait</a>
        <a href="{{ $printUrlA3 }}" class="cef-button @if($printFormat == 'a3') is-active @endif" @if($printFormat == 'a3') aria-current="page" @endif>A3 portrait</a>
        <button type="button" class="cef-button cef-print" onclick="window.print()">Imprimer les relevés</button>
    </nav>

    <main>
    @foreach($PV as $releve)
        <?php
            $sNote = 0;
            $sCoef = 0;
            $TMP = 0;
            $TMV = 0;
            $birthDate = '';
            if (!empty($releve->eleve->date_naiss)) {
                try {
                    $birthDate = (new \DateTime($releve->eleve->date_naiss))->format('d/m/Y');
                } catch (\Exception $e) {
                    $birthDate = $releve->eleve->date_naiss;
                }
            }
        ?>
        <article class="cef-sheet">
            @include('eleves.partials.releve_cef_header')
            <h1 class="cef-transcript-title">RELEVE DE NOTES ANNUEL/ANNUAL TRANSCRIPT</h1>

            <div class="cef-student">
                <div class="cef-student-line cef-identity">
                    <span><strong>Nom et Prénoms / Surname and name :</strong> {{ trim($releve->eleve->nom.' '.$releve->eleve->prenom) }}</span>
                    <span><strong>Matricule :</strong> {{ $releve->eleve->matricule }}</span>
                </div>
                <p><strong>Né(e) le / Born on:</strong> {{ $birthDate }} <strong>A / At :</strong> {{ $releve->eleve->lieu_naiss }}</p>
                <div class="cef-student-line cef-programme">
                    <span><strong>Cycle :</strong> {{ isset($cycle->nom) ? $cycle->nom : '' }}</span>
                    <span><strong>Filière/ Field :</strong> {{ isset($niveau->nom) ? $niveau->nom : '' }}</span>
                </div>
                <div class="cef-student-line cef-speciality">
                    <span><strong>Spécialité/ Speciality :</strong> {{ isset($classe->nom) ? $classe->nom : '' }}</span>
                    <span><strong>Année académique/ Academic Year :</strong> {{ $academicYear }}</span>
                </div>
                <p><strong>- Niveau/ level :</strong> {{ isset($nniveau->nom) ? $nniveau->nom : '' }}</p>
            </div>

            <table class="cef-table cef-courses" aria-label="Notes par unité d'enseignement">
                <colgroup><col class="cef-code"><col class="cef-course-title"><col class="cef-semester"><col class="cef-credit"><col class="cef-mark"><col class="cef-quality"><col class="cef-grade"><col class="cef-observation"></colgroup>
                <thead>
                    <tr><th scope="col">Codes</th><th scope="col" class="cef-left">Intitulé de l'UE/ Course title</th><th scope="col">Semestre<br>Semester</th><th scope="col">Crédits /4</th><th scope="col">Note /20</th><th scope="col">Qualité /4</th><th scope="col">Notation<br>Grade</th><th scope="col">Observations</th></tr>
                </thead>
                @foreach($courseGroups as $courseType => $courseLabel)
                    <?php $subSnote = 0; $subScoef = 0; ?>
                    <tbody>
                        <tr class="cef-group"><th scope="rowgroup" colspan="8">{{ $courseLabel }}</th></tr>
                        @foreach($releve->matieres as $matiere)
                            @if($matiere->type == $courseType)
                                <?php
                                    $sNote += $matiere->note * $matiere->credit;
                                    $subSnote += $matiere->note * $matiere->credit;
                                    $sCoef += $matiere->credit;
                                    $subScoef += $matiere->credit;
                                    $TMP++;
                                    if ($matiere->note >= 50) { $TMV++; }
                                ?>
                                <tr>
                                    <td>{{ $matiere->id_code }}</td>
                                    <td class="cef-left">{{ $matiere->altName }}</td>
                                    <td>{{ getSemestre($matiere->semestre) }}</td>
                                    <td>{{ $matiere->credit }}</td>
                                    <td>{{ round($matiere->note / 5, 3) }}</td>
                                    <td>{{ getGrade($matiere->note)[1] }}</td>
                                    <td>{{ getGrade($matiere->note)[0] }}</td>
                                    <td>{{ getMention($matiere->note, 100) }}</td>
                                </tr>
                            @endif
                        @endforeach
                        <?php $groupAverage = $subScoef > 0 ? $subSnote / $subScoef : 0; ?>
                        <tr class="cef-average">
                            <td colspan="2"></td><th scope="row">Moy/Av</th><td>{{ $subScoef }}</td>
                            <td>{{ round($groupAverage / 5, 3) }}</td><td>{{ getGrade($groupAverage)[1] }}</td>
                            <td>{{ getGrade($groupAverage)[0] }}</td><td>{{ getMention($groupAverage, 100) }}</td>
                        </tr>
                    </tbody>
                @endforeach
                <tfoot><tr><th colspan="4" scope="row">Total des crédits</th><td colspan="4">{{ $sCoef }}</td></tr></tfoot>
            </table>

            <?php $moy = \gesecole\Services\CefTranscriptAverage::calculate($releve->matieres); $moy = $moy === null ? 0 : $moy; ?>
            <table class="cef-table cef-results" aria-label="Bilan annuel">
                <colgroup><col style="width:24%"><col style="width:7%"><col style="width:8%"><col style="width:8%"><col style="width:13%"><col style="width:10%"><col style="width:7%"><col style="width:8%"><col style="width:15%"></colgroup>
                <thead><tr><th colspan="2" class="cef-left">Travail annuel</th><th>T.M.P</th><th>T.M.V</th><th>Moyenne</th><th>MGP</th><th>Cote</th><th colspan="2">Mention</th></tr></thead>
                <tbody>
                    <tr>
                        <th rowspan="2" scope="row">Moy.Annuelle/Annual Av.</th><td>/ 100</td>
                        <td rowspan="2">{{ $TMP }}</td><td rowspan="2">{{ $TMV }}</td>
                        <td>{{ round($moy, 2) }}</td><td rowspan="2">{{ round($moy / 25, 2) }}</td>
                        <td rowspan="2">{{ getGrade($moy)[0] }}</td><td colspan="2">{{ getMention($moy, 100) }}</td>
                    </tr>
                    <tr><td>/ 20</td><td>{{ round($moy / 5, 2) }}</td><td>Décision :</td><td><strong>{{ getDecision(round($moy / 25, 2)) }}</strong></td></tr>
                    <tr><td colspan="9" class="cef-key"><strong>T.M.P:</strong> Total des modules prévus &emsp; <strong>T.M.V:</strong> Total des modules validés</td></tr>
                    <tr><td colspan="9" class="cef-key">Note : A(80–100) ; A-(75–79) ; B+(70–74) ; B(65–69) ; B-(60–64) ; C+(55–59) ; C(50–54) ; C-(45–49) ; D+(40–44) ; D(35–39) ; E(30–34) ; F(0–29).</td></tr>
                </tbody>
            </table>

            <footer class="cef-signature">
                <p><strong>YAOUNDE Le ..........................</strong></p>
                <p><strong><u>Le Directeur CEF HINTEL</u></strong></p>
            </footer>
        </article>
    @endforeach
    @if(count($PV) == 0)
        <p class="cef-empty">Aucun relevé à imprimer pour cette génération.</p>
    @endif
    </main>
</body>
</html>
