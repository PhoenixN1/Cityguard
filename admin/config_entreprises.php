<?php

function normaliser_texte(string $texte): string
{
    $texte = mb_strtolower(trim($texte), 'UTF-8');
    $recherche  = ['à','â','ä','á','ã','é','è','ê','ë','î','ï','ô','ö','ù','û','ü','ç'];
    $remplace   = ['a','a','a','a','a','e','e','e','e','i','i','o','o','u','u','u','c'];
    return str_replace($recherche, $remplace, $texte);
}

function get_correspondance_entreprises(): array
{
    return [
        'eau' => [
            'eau', "fuite d'eau", 'fuite deau', 'canalisation', 'egout',
        ],
        'electricite' => [
            'electricite', 'panne electrique', 'compteur electrique',
        ],
        'routes' => [
            'voirie', 'route', 'nid-de-poule', 'nid de poule', 'chaussee',
        ],
        'dechets' => [
            'dechets', 'ordures', 'decharge sauvage', 'poubelle', 'poubelles',
        ],
        'police' => [
            'accident', 'vol', 'agression', 'vandalisme',
        ],
        'pompiers' => [
            'incendie', 'explosion', 'gaz',
        ],
        'sante' => [
            'hopital', 'ambulance', 'sante',
        ],
        'transport' => [
            'bus', 'taxi', 'transport',
        ],
        'telecommunication' => [
            'internet', 'telephone', 'fibre',
        ],
        'eclairage_public' => [
            'eclairage', 'lampadaire',
        ],
        'environnement' => [
            'pollution', 'arbres', 'espaces verts',
        ],
    ];
}

function get_categories_pour_entreprise(string $typeEntreprise): array
{
    $table = get_correspondance_entreprises();
    $typeEntreprise = normaliser_texte($typeEntreprise);
    return $table[$typeEntreprise] ?? [];
}

function construire_filtre_categorie(string $typeEntreprise, string $alias = 'r'): array
{
    $categories = get_categories_pour_entreprise($typeEntreprise);

    if (empty($categories)) {
        return ['sql' => '1 = 0', 'params' => []];
    }

    $placeholders = implode(', ', array_fill(0, count($categories), '?'));
    $sql = "LOWER({$alias}.categorie_id) IN ({$placeholders})";

    return ['sql' => $sql, 'params' => $categories];
}