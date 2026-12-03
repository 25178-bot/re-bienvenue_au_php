<?php
declare(strict_types=1);

/**
 * Le guide du musée : une petite « IA » écrite à la main, en PHP pur.
 *
 * Il lit la question du visiteur, la découpe en mots, reconnaît les thèmes
 * (santé, espace…), les époques (passé / futur) et les années, puis note
 * chaque œuvre avec un score de pertinence pondéré (TF-IDF simplifié).
 * Aucune bibliothèque, aucun service externe : ça marche hors ligne.
 */
final class Guide
{
    public const MAX = 5;

    /** Mots qui ne portent pas de sens pour la recherche. */
    private const STOP = ['le','la','les','un','une','des','du','de','d','l','et','ou','a','au','aux','en','dans','sur','sous',
        'pour','par','avec','sans','ce','cet','cette','ces','qui','que','quoi','quel','quelle','quels','quelles','dont','est',
        'sont','etait','il','elle','ils','elles','on','je','j','tu','nous','vous','me','m','moi','te','se','s','qu','y','ne','pas',
        'plus','tres','tout','tous','toute','toutes','mon','ma','mes','son','sa','ses','leur','leurs','notre','votre','veux',
        'voudrais','voir','montre','montrez','montrer','parle','parlez','parler','chose','choses','quelque','aime','aimerais',
        'peux','pouvez','comment','pourquoi','quand','fait','faire','bonjour','merci','svp','oeuvre',
        'oeuvres','musee','salle','salles','sujet','theme','entre','annee','annees','avoir','etre','ete','apres','avant',
        'decouvrir','visiter','visite','envie','interesse','interessent','sais'];

    /** Thèmes reconnus → salle correspondante. */
    private const THEMES = [
        'sante'     => ['sante','medecine','medical','maladie','soigner','soin','guerir','vaccin','hopital','virus','genetique','adn','corps','paralysie','handicap'],
        'climat'    => ['climat','ecologie','environnement','energie','nature','ocean','mer','foret','arbre','pollution','recyclage','dechet','eau','planete','rechauffement','fusion','solaire','carbone'],
        'espace'    => ['espace','etoile','cosmos','astronomie','fusee','univers','mars','lune','comete','telescope','galaxie','astronaute','trou','noir','spatial','planete'],
        'esprit'    => ['ia','intelligence','artificielle','ordinateur','machine','numerique','langue','langage','traduction','savoir','science','informatique','bibliotheque','algorithme','robot','proteine'],
        'societe'   => ['societe','ensemble','partage','partager','droit','solidarite','economie','argent','citoyen','pauvrete','reparation','loi','democratie'],
        'quotidien' => ['quotidien','objet','insolite','bricoler','bricolage','ville','maison','velo','chaussure','telephone','beton','nuit','info'],
    ];
    private const LABELS = ['sante' => 'santé', 'climat' => 'climat et énergie', 'espace' => 'espace',
        'esprit' => 'intelligence et savoir', 'societe' => 'vivre ensemble', 'quotidien' => 'objets du quotidien'];
    private const FUTURE =['futur','avenir','demain','prochain','prochaines','bientot','2030','imaginaire','souvenir','2046'];
    private const PAST   = ['passe','histoire','historique','hier','reel','reelle','reels','vrai','vraie','autrefois'];

    /** Poids des champs d'une œuvre. */
    private const FIELDS = ['title' => 3.0, 'summary' => 2.0, 'inventor' => 1.5, 'story' => 1.0, 'room' => 1.0];

    /** Mots normalisés (minuscules, sans accents, sans pluriel, sans mots vides). */
    public static function tokens(string $text): array
    {
        return array_values(array_unique(array_keys(self::words($text))));
    }

    /**
     * Recommande au plus MAX œuvres, rangées par année.
     * @return list<array{work: array, score: float, why: string}>
     */
    public static function recommend(string $question, array $works): array
    {
        $question = mb_substr(trim($question), 0, 200);
        $words = self::words($question);
        preg_match_all('/\b(20[0-4]\d)\b/', $question, $m);
        $years = array_map('intval', $m[1]);
        if ($words === [] && $years === []) return [];

        // Thèmes et époque demandés
        $rooms = [];
        foreach ($words as $norm => $orig) foreach (self::THEMES as $room => $keys) if (in_array($norm, $keys, true)) $rooms[$room] = $orig;
        $era = null;
        foreach ($words as $norm => $_) {
            if (in_array($norm, self::FUTURE, true)) $era = 'futur';
            if (in_array($norm, self::PAST, true)) $era = $era === 'futur' ? null : 'passe';
        }

        // Index des mots de chaque œuvre
        $index = [];
        foreach ($works as $i => $w) {
            $room = ($w['room_name'] ?? '') . ' ' . ($w['room_verb'] ?? '') . ' ' . ($w['room_tagline'] ?? '');
            foreach (['title' => $w['title'], 'summary' => $w['summary'], 'inventor' => $w['inventor'], 'story' => $w['story'], 'room' => $room] as $f => $txt)
                $index[$i][$f] = array_keys(self::words((string) $txt));
        }
        $n = max(1, count($works));
        $themeWords = array_merge(self::FUTURE, self::PAST);

        $scored = [];
        foreach ($works as $i => $w) {
            $y = (int) $w['year'];
            if ($era === 'futur' && $y <= 2026) continue;
            if ($era === 'passe' && $y > 2026) continue;
            if ($rooms !== [] && !isset($rooms[$w['room_slug']])) continue;

            $score = 0.0; $hits = [];
            foreach ($words as $q => $orig) {
                if (in_array($q, $themeWords, true)) continue;
                $df = 0;
                foreach ($index as $fields) if (self::inAny($q, $fields)) $df++;
                if ($df === 0) continue;
                $idf = log(1 + $n / $df);
                foreach (self::FIELDS as $f => $weight) {
                    if (self::has($q, $index[$i][$f])) { $score += $weight * $idf; if ($f !== 'room') $hits[$orig] = true; }
                }
            }
            $why = [];
            if ($hits !== []) $why[] = 'parle de « ' . implode(' », « ', array_slice(array_keys($hits), 0, 2)) . ' »';
            if (isset($rooms[$w['room_slug']])) {
                $score += 2.0;
                if ($hits === []) $why[] = 'fait partie du thème ' . self::LABELS[$w['room_slug']] . ' (' . $w['room_name'] . ')';
            }
            foreach ($years as $yr) {
                if ($y === $yr) { $score += 6.0; $why[] = 'date précisément de ' . $yr; }
                elseif (abs($y - $yr) <= 2) { $score += 2.0; $why[] = 'proche de ' . $yr . ' (' . $y . ')'; }
            }
            if ($score <= 0) continue;
            if ($era === 'futur') $why[] = 'souvenir du futur';
            $scored[] = ['work' => $w, 'score' => round($score, 2), 'why' => ucfirst(implode(', ', array_unique($why)))];
        }

        usort($scored, fn($a, $b) => $b['score'] <=> $a['score'] ?: $a['work']['year'] <=> $b['work']['year']);
        $picks = array_slice($scored, 0, self::MAX);
        usort($picks, fn($a, $b) => $a['work']['year'] <=> $b['work']['year']);
        return $picks;
    }

    /** Phrase d'introduction du guide local. */
    public static function intro(string $question, array $picks): string
    {
        if ($picks === []) {
            return 'Je n\'ai rien trouvé pour « ' . $question . ' ». Essayez un thème (santé, climat, espace, intelligence artificielle, '
                 . 'vivre ensemble, objets du quotidien), une année entre 2006 et 2046, ou le mot « futur ».';
        }
        $n = count($picks);
        $first = $picks[0]['work']['year']; $last = $picks[$n - 1]['work']['year'];
        $span = $first === $last ? 'en ' . $first : 'de ' . $first . ' à ' . $last;
        return $n === 1
            ? 'Pour « ' . $question . ' », une œuvre vous attend, ' . $span . '.'
            : 'Pour « ' . $question . ' », voici un parcours de ' . $n . ' œuvres, ' . $span
              . '. Suivez-les dans l\'ordre : elles racontent l\'histoire de la plus ancienne à la plus récente.';
    }

    /** @return array<string,string> mot normalisé => mot d'origine */
    private static function words(string $text): array
    {
        $out = [];
        foreach (preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) as $orig) {
            $norm = fold_accents($orig);
            if (preg_match('/^\d+$/', $norm)) continue;
            if (mb_strlen($norm) > 4 && preg_match('/[sx]$/', $norm)) $norm = substr($norm, 0, -1);
            if (in_array($norm, self::STOP, true) || strlen($norm) < 2) continue;
            $out[$norm] ??= mb_strtolower($orig);
        }
        return $out;
    }

    private static function has(string $q, array $words): bool
    {
        foreach ($words as $w) {
            if ($w === $q) return true;
            if (strlen($q) >= 5 && strlen($w) >= 5 && (str_starts_with($w, $q) || str_starts_with($q, $w))) return true;
        }
        return false;
    }

    private static function inAny(string $q, array $fields): bool
    {
        foreach ($fields as $words) if (self::has($q, $words)) return true;
        return false;
    }
}
