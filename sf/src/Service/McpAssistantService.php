<?php

namespace App\Service;

class McpAssistantService
{
    public function __construct(
        private readonly McpService $mcp,
    ) {
    }

    public function answer(string $question): array
    {
        $q = mb_strtolower(trim($question));
        $steps = [];

        if ($this->matches($q, ['roue', 'casino', 'jouer', 'tenter', 'chance', 'gamble', 'spin'])) {
            return $this->handleRoue($steps);
        }

        if ($this->matches($q, ['contrôle', 'controle', 'vérifi', 'verifi', 'fiable', 'douteux', 'source'])) {
            return $this->handleControle($q, $steps);
        }

        if ($this->matches($q, ['fiche', 'détail', 'detail', 'décri', 'decri', 'raconte', 'parle-moi', 'parle moi', 'c\'est quoi', 'explique'])) {
            return $this->handleFiche($q, $steps);
        }

        return $this->handleRecherche($q, $steps);
    }

    private function handleRoue(array &$steps): array
    {
        $steps[] = ['tool' => 'tourner_la_roue', 'args' => []];
        $result = $this->mcp->callTool('tourner_la_roue', []);
        $data = json_decode($result['text'], true);

        if (isset($data['erreur'])) {
            return [
                'message' => "Impossible de jouer : {$data['erreur']}",
                'steps' => $steps,
                'cards' => [],
            ];
        }

        $emoji = $data['gain'] > $data['mise'] ? '🎉' : ($data['gain'] > 0 ? '🎲' : '😤');
        return [
            'message' => "$emoji {$data['message']} Nouveau solde : **{$data['nouveau_solde']} jetons**.",
            'steps' => $steps,
            'cards' => [],
        ];
    }

    private function handleControle(string $q, array &$steps): array
    {
        $id = $this->extractId($q);
        if (!$id) {
            return [
                'message' => "Pour contrôler les sources, précisez l'ID de la carte. Ex: *« Vérifie les sources de la carte 5 »*",
                'steps' => [],
                'cards' => [],
            ];
        }

        $decision = $this->matches($q, ['douteux', 'faux', 'fausse', 'pas fiable', 'incorrect']) ? 'douteux' : 'fiable';
        $justification = $decision === 'fiable'
            ? 'Vérification via assistant MCP : sources jugées cohérentes.'
            : 'Vérification via assistant MCP : sources jugées douteuses.';

        $args = ['carte_id' => $id, 'decision' => $decision, 'justification' => $justification];
        $steps[] = ['tool' => 'controler_sources', 'args' => $args];
        $result = $this->mcp->callTool('controler_sources', $args);
        $data = json_decode($result['text'], true);

        if (isset($data['erreur'])) {
            return ['message' => "Erreur : {$data['erreur']}", 'steps' => $steps, 'cards' => []];
        }

        return [
            'message' => "✅ {$data['message']} Nouveau statut : **{$data['nouveau_statut']}**.",
            'steps' => $steps,
            'cards' => [],
        ];
    }

    private function handleFiche(string $q, array &$steps): array
    {
        $id = $this->extractId($q);
        if (!$id) {
            $searchResult = $this->doSearch($q, $steps);
            if (!empty($searchResult['inventions'])) {
                $id = $searchResult['inventions'][0]['id'];
            } else {
                return [
                    'message' => "Je n'ai pas trouvé d'invention correspondante. Essayez avec un mot-clé ou un ID.",
                    'steps' => $steps,
                    'cards' => [],
                ];
            }
        }

        $args = ['id' => $id];
        $steps[] = ['tool' => 'consulter_fiche', 'args' => $args];
        $result = $this->mcp->callTool('consulter_fiche', $args);
        $data = json_decode($result['text'], true);

        if (isset($data['erreur'])) {
            return ['message' => "Erreur : {$data['erreur']}", 'steps' => $steps, 'cards' => []];
        }

        $sourcesText = '';
        if (!empty($data['sources'])) {
            $sourcesText = "\n\n**Sources :**\n";
            foreach ($data['sources'] as $s) {
                $fiab = $s['fiabilite'] ? " (fiabilité {$s['fiabilite']}/5)" : '';
                $sourcesText .= "- [{$s['titre']}]({$s['url']}){$fiab}\n";
            }
        }

        $statut = $data['statut_verification'] === 'verifie' ? '✅ Vérifié' : '⚠️ À vérifier';

        return [
            'message' => "### {$data['titre']} ({$data['annee']})\n\n{$data['description']}\n\n**Catégorie :** {$data['categorie']} · **Rareté :** {$data['rarete']} · **Statut :** {$statut} · **Valeur :** {$data['valeur_jetons']} jetons{$sourcesText}",
            'steps' => $steps,
            'cards' => [],
        ];
    }

    private function handleRecherche(string $q, array &$steps): array
    {
        $args = [];

        if (preg_match('/après\s+(\d{4})|from\s+(\d{4})|depuis\s+(\d{4})|>=?\s*(\d{4})/u', $q, $m)) {
            $args['annee_min'] = (int) array_values(array_filter($m, fn($v) => $v !== '' && $v !== $m[0]))[0];
        }
        if (preg_match('/avant\s+(\d{4})|jusqu.{0,3}\s+(\d{4})|<=?\s*(\d{4})/u', $q, $m)) {
            $args['annee_max'] = (int) array_values(array_filter($m, fn($v) => $v !== '' && $v !== $m[0]))[0];
        }
        if (preg_match('/en\s+(\d{4})/', $q, $m)) {
            $args['annee_min'] = (int) $m[1];
            $args['annee_max'] = (int) $m[1];
        }

        $categories = ['numérique', 'numerique', 'espace', 'spatial', 'santé', 'sante', 'énergie', 'energie', 'habitat', 'intelligence artificielle', 'ia'];
        $catMap = [
            'numérique' => 'Numérique', 'numerique' => 'Numérique',
            'espace' => 'Espace', 'spatial' => 'Espace',
            'santé' => 'Santé', 'sante' => 'Santé',
            'énergie' => 'Énergie', 'energie' => 'Énergie',
            'habitat' => 'Habitat',
            'intelligence artificielle' => 'Intelligence artificielle', 'ia' => 'Intelligence artificielle',
        ];
        foreach ($categories as $cat) {
            if (str_contains($q, $cat)) {
                $args['categorie'] = $catMap[$cat];
                break;
            }
        }

        $stopwords = ['quel', 'quelle', 'quelles', 'quels', 'les', 'des', 'une', 'dans', 'sur', 'est', 'sont', 'qui', 'que', 'quoi', 'comment', 'inventions', 'invention', 'carte', 'cartes', 'trouve', 'trouver', 'cherche', 'chercher', 'montre', 'après', 'avant', 'entre', 'depuis', 'jusqu', 'catégorie', 'categorie', 'musée', 'musee'];
        $words = preg_split('/[\s,;.!?]+/u', $q);
        $keywords = array_filter($words, fn($w) =>
            mb_strlen($w) > 2
            && !in_array($w, $stopwords, true)
            && !is_numeric($w)
            && !isset($catMap[$w])
        );
        if (!empty($keywords)) {
            $args['mot_cle'] = implode(' ', array_slice(array_values($keywords), 0, 2));
        }

        $data = $this->doSearch(null, $steps, $args);

        if (empty($data['inventions'])) {
            if (!empty($args['mot_cle'])) {
                unset($args['mot_cle']);
                $steps = [];
                $data = $this->doSearch(null, $steps, $args);
            }
        }

        if (empty($data['inventions'])) {
            return [
                'message' => "Aucune invention trouvée pour cette recherche. Essayez d'autres mots-clés ou élargissez la période.",
                'steps' => $steps,
                'cards' => [],
            ];
        }

        $cards = [];
        foreach ($data['inventions'] as $inv) {
            $cards[] = [
                'id' => $inv['id'],
                'titre' => $inv['titre'],
                'annee' => $inv['annee'],
                'categorie' => $inv['categorie'],
                'resume' => $inv['resume'],
                'rarete' => $inv['rarete'],
                'statut' => $inv['statut'],
            ];
        }

        $count = $data['count'];
        $message = "J'ai trouvé **$count invention" . ($count > 1 ? 's' : '') . "** dans le musée.";

        return ['message' => $message, 'steps' => $steps, 'cards' => $cards];
    }

    private function doSearch(?string $q, array &$steps, array $args = []): array
    {
        if ($q !== null && empty($args)) {
            $args['mot_cle'] = preg_replace('/[^a-zà-ÿ0-9\s]/u', '', $q);
        }
        $steps[] = ['tool' => 'rechercher_inventions', 'args' => $args];
        $result = $this->mcp->callTool('rechercher_inventions', $args);
        return json_decode($result['text'], true);
    }

    private function extractId(string $q): ?int
    {
        if (preg_match('/\b(?:carte|fiche|id|n°|#)\s*(\d+)\b/u', $q, $m)) {
            return (int) $m[1];
        }
        if (preg_match('/\b(\d+)\b/', $q, $m)) {
            return (int) $m[1];
        }
        return null;
    }

    private function matches(string $q, array $keywords): bool
    {
        foreach ($keywords as $kw) {
            if (str_contains($q, $kw)) {
                return true;
            }
        }
        return false;
    }
}
