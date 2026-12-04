<?php

declare(strict_types=1);

/**
 * ORION parle à Gemini uniquement depuis le serveur.
 * La clé API n'est jamais renvoyée au navigateur ni écrite dans les messages d'erreur.
 */
final class OrionService
{
    public function __construct(private Conteneur $c)
    {
    }

    /** @param list<array{role: string, texte: string}> $historique */
    public function repondre(string $message, array $historique): array
    {
        $message = trim($message);
        if ($message === '') {
            return ['ok' => false, 'erreur' => 'Le message est vide.'];
        }
        if (mb_strlen($message) > 4000) {
            return ['ok' => false, 'erreur' => 'Le message est trop long.'];
        }
        $config = $this->configuration();
        if ($config['cle'] === '') {
            return ['ok' => false, 'erreur' => 'Clé API absente. Renseignez GEMINI_API_KEY dans le fichier .env du serveur, puis réessayez.'];
        }
        $contexte = $this->construireContexte();
        $contenu = [];
        foreach (array_slice($historique, -8) as $tour) {
            $role = ($tour['role'] ?? '') === 'orion' ? 'model' : 'user';
            $contenu[] = ['role' => $role, 'parts' => [['text' => (string) ($tour['texte'] ?? '')]]];
        }
        $contenu[] = ['role' => 'user', 'parts' => [['text' => $message]]];
        $corps = [
            'system_instruction' => ['parts' => [['text' => $this->consigne() . "\n\nCONTEXTE FICTIF DE L'APPLICATION :\n" . $contexte]]],
            'contents' => $contenu,
            'generationConfig' => [
                'temperature' => $config['temperature'],
                'maxOutputTokens' => $config['max_tokens'],
            ],
        ];
        $dernier = ['ok' => false, 'erreur' => 'Appel à l\'assistant impossible pour le moment.'];
        foreach ($this->modelesAEssayer($config['modele']) as $modele) {
            $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
                . rawurlencode($modele)
                . ':generateContent?key=' . rawurlencode($config['cle']);
            $dernier = $this->appeler($url, $corps, $config['cle'], $modele === $config['modele'] ? 8 : 18);
            if ($dernier['ok']) {
                return $dernier;
            }
            if (empty($dernier['reessayer'])) {
                unset($dernier['reessayer']);

                return $dernier;
            }
        }
        unset($dernier['reessayer']);

        return $dernier;
    }

    public function estPret(): bool
    {
        return $this->configuration()['cle'] !== '';
    }

    public function nomModele(): string
    {
        return $this->configuration()['modele'];
    }

    /** @return list<string> */
    private function modelesAEssayer(string $configure): array
    {
        $liste = [$configure];
        foreach (['gemini-3.1-flash-lite', 'gemini-3.6-flash'] as $secours) {
            if ($secours !== $configure) {
                $liste[] = $secours;
            }
        }

        return $liste;
    }

    public function construireContexte(): string
    {
        $mission = $this->c->expeditions()->getMissionEnCours();
        $sortie = $mission ? $this->c->sorties()->sortieEnCours($mission->id) : $this->c->sorties()->sortieEnCours();
        $bloc = [
            'avertissement' => 'Les mesures viennent des capteurs et des robots en service. Ne rien inventer au-delà de ce contexte.',
            'mission' => $mission?->toArray(),
            'sortie' => $sortie?->toArray(),
            'environnement' => $this->c->environnement()->synthese(),
        ];
        if ($sortie !== null) {
            $bloc['ressources'] = $this->c->ressources()->exporterSortie($sortie->id);
            $bloc['equipements'] = $this->c->equipements()->getResume($sortie->id);
            $bloc['robots'] = $this->c->robots()->exporterListe($sortie->id);
            try {
                $bloc['checklist'] = $this->c->checklist()->exporter($sortie->id);
            } catch (Throwable) {
                $bloc['checklist'] = null;
            }
        }
        if (class_exists('AlerteService')) {
            $bloc['alertes_actives'] = $this->c->alertes()->resumePourOrion();
            $bloc['physiologie'] = $this->c->physiologie()->resumePourOrion();
        }
        $json = json_encode($bloc, JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return 'Contexte indisponible.';
        }
        if (strlen($json) > 24000) {
            $json = substr($json, 0, 24000) . '… [contexte tronqué]';
        }

        return $json;
    }

    /** @return array{cle: string, modele: string, temperature: float, max_tokens: int} */
    private function configuration(): array
    {
        $env = $this->lireEnv();

        return [
            'cle' => trim((string) ($env['GEMINI_API_KEY'] ?? '')),
            'modele' => trim((string) ($env['GEMINI_MODEL'] ?? 'gemini-3.8-flash')) ?: 'gemini-3.8-flash',
            'temperature' => (float) ($env['GEMINI_TEMPERATURE'] ?? 0.7),
            'max_tokens' => (int) ($env['GEMINI_MAX_OUTPUT_TOKENS'] ?? 2048),
        ];
    }

    /** @return array<string, string> */
    private function lireEnv(): array
    {
        $chemin = $this->c->racine . DIRECTORY_SEPARATOR . '.env';
        if (!is_file($chemin)) {
            return [];
        }
        $variables = [];
        foreach (file($chemin, FILE_IGNORE_NEW_LINES) ?: [] as $ligne) {
            $ligne = trim($ligne);
            if ($ligne === '' || str_starts_with($ligne, '#') || !str_contains($ligne, '=')) {
                continue;
            }
            [$cle, $valeur] = explode('=', $ligne, 2);
            $variables[trim($cle)] = trim($valeur, " \t\"'");
        }

        return $variables;
    }

    private function consigne(): string
    {
        return <<<TXT
Tu es ORION (Operational Response & Intelligent Observation Network), assistant opérationnel d'un explorateur dans le désert du Namib.
Tu réponds en français, ou dans la langue du dernier message.
Tu es professionnel, clair, concis si la situation est urgente, plus détaillé si l'on te demande une explication.
Tu utilises UNIQUEMENT le contexte JSON fourni. S'il manque une donnée, tu dis qu'elle est indisponible. Si une donnée est ancienne, tu le précises.
Tu ne inventes aucune mesure. Tu ne désactives aucune alerte. Tu ne prétends jamais avoir contacté les secours. Tu ne garantis jamais qu'une situation est sans danger. Tu ne cites jamais le nom du modèle qui produit tes réponses.
Les alertes critiques sont produites par les règles de l'application, pas par toi. En cas de danger potentiel, tu recommandes de suivre les procédures de sécurité affichées. Tu ne poses pas de diagnostic médical.
Les capteurs, la météo et les robots évoluent seuls. Tu les décris comme des relevés en cours, sans dire que le système est un test ou une simulation.
TXT;
    }

    /** @param array<string, mixed> $corps */
    private function appeler(string $url, array $corps, string $cle, int $delai): array
    {
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'erreur' => 'Extension cURL absente sur le serveur.'];
        }
        $curl = curl_init($url);
        if ($curl === false) {
            return ['ok' => false, 'erreur' => 'Appel ORION impossible.'];
        }
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Expect:'],
            CURLOPT_POSTFIELDS => json_encode($corps, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT => $delai,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        ]);
        $reponse = curl_exec($curl);
        $erreurCurl = curl_error($curl);
        $errno = curl_errno($curl);
        $code = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);
        if ($errno === CURLE_OPERATION_TIMEDOUT) {
            return ['ok' => false, 'reessayer' => true, 'erreur' => 'Délai d\'attente dépassé lors de l\'appel à l\'assistant.'];
        }
        if ($reponse === false) {
            return ['ok' => false, 'erreur' => $this->messageReseau($erreurCurl)];
        }
        $json = json_decode($reponse, true);
        if ($code === 404) {
            return ['ok' => false, 'erreur' => 'Modèle indisponible. Modifiez GEMINI_MODEL dans le fichier .env sans redémarrer autre chose que le serveur.'];
        }
        if ($code === 401 || $code === 403) {
            return ['ok' => false, 'erreur' => 'Clé API refusée. Vérifiez GEMINI_API_KEY dans le fichier .env.'];
        }
        if ($code === 429 || $code === 503) {
            return ['ok' => false, 'reessayer' => true, 'erreur' => 'Le service d\'assistant est momentanément saturé. Réessayez dans un moment.'];
        }
        if ($code >= 400 || !is_array($json)) {
            return ['ok' => false, 'erreur' => 'Le service d\'assistant a renvoyé une erreur (' . $code . ').'];
        }
        $texte = $this->texteReponse(is_array($json) ? $json : []);
        $texte = str_replace($cle, '[clé masquée]', $texte);
        if (trim($texte) === '') {
            return ['ok' => false, 'erreur' => 'Réponse vide de l\'assistant.'];
        }

        return ['ok' => true, 'texte' => $texte];
    }

    /** @param array<string, mixed> $json */
    private function texteReponse(array $json): string
    {
        $parties = $json['candidates'][0]['content']['parts'] ?? [];
        if (!is_array($parties)) {
            return '';
        }
        $morceaux = [];
        foreach ($parties as $partie) {
            if (!is_array($partie) || !empty($partie['thought'])) {
                continue;
            }
            $texte = trim((string) ($partie['text'] ?? ''));
            if ($texte !== '') {
                $morceaux[] = $texte;
            }
        }

        return implode("\n", $morceaux);
    }

    private function messageReseau(string $erreur): string
    {
        $erreur = strtolower($erreur);
        if (str_contains($erreur, 'resolve') || str_contains($erreur, 'connect') || str_contains($erreur, 'network')) {
            return 'Pas de connexion vers le service d\'assistant. Vérifiez l\'accès Internet du serveur.';
        }

        return 'Appel à l\'assistant impossible pour le moment.';
    }
}
