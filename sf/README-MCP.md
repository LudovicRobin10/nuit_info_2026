# Serveur MCP — Musée de l'Humanité 2046

**Challenge Cyberg « IA qu'à demander »** — Équipe ClaudeAvecUneMoustache

## Architecture

Le serveur MCP est intégré directement dans l'application Symfony, pas un démo à part.
Il expose un endpoint JSON-RPC 2.0 conforme au protocole MCP (Model Context Protocol).

- **Endpoint** : `POST /api/mcp`
- **Auth** : Header `X-MCP-Key` (valeur configurable via `MCP_API_KEY` dans `.env`)
- **Protocole** : JSON-RPC 2.0, version MCP `2024-11-05`

## Outils (4 tools)

### 1. `rechercher_inventions` (lecture)
Recherche dans la chronologie du musée avec filtres.
- `mot_cle` : texte libre dans titre/résumé
- `annee_min` / `annee_max` : plage d'années
- `categorie` : nom de la catégorie

### 2. `consulter_fiche` (lecture)
Retourne la fiche complète d'une invention : description, sources, statut de vérification, rareté, valeur en jetons.
- `id` (requis) : ID de la carte

### 3. `controler_sources` (action ⚡)
Enregistre un verdict de contrôle sur les sources d'une carte. **Modifie réellement** le statut de vérification en base et crée une trace `DecisionControle`.
- `carte_id` (requis) : ID de la carte
- `decision` : `fiable` ou `douteux`
- `justification` (requis) : raison du verdict

### 4. `tourner_la_roue` (action ⚡)
Casino du musée. Coûte 5 jetons, gains aléatoires de 0 à 50. **Impact réel** sur le solde de jetons.

## Sécurité

- Authentification par clé API (header `X-MCP-Key`)
- Validation stricte des paramètres
- Rate limiting recommandé via reverse proxy
- Les outils d'action sont clairement séparés des outils de lecture
- Toutes les décisions de contrôle sont tracées en base avec source `mcp`

## Playground

Page interactive intégrée au site : `/api/mcp/playground`

Permet de tester les 4 méthodes MCP directement dans le navigateur, avec preview JSON-RPC et historique des requêtes.

## Fichiers

| Fichier | Rôle |
|---------|------|
| `src/Controller/McpController.php` | Endpoint JSON-RPC + playground |
| `src/Service/McpService.php` | Logique des 4 outils |
| `templates/mcp/playground.html.twig` | Interface de test |
| `public/css/mcp.css` | Styles playground |
| `public/js/mcp.js` | Client JS playground |

## Exemple de requête

```json
{
  "jsonrpc": "2.0",
  "id": 1,
  "method": "tools/call",
  "params": {
    "name": "rechercher_inventions",
    "arguments": {"mot_cle": "quantique", "annee_min": 2030}
  }
}
```

```bash
curl -X POST http://localhost:8000/api/mcp \
  -H "Content-Type: application/json" \
  -H "X-MCP-Key: musee2046-mcp-secret" \
  -d '{"jsonrpc":"2.0","id":1,"method":"tools/list","params":{}}'
```
