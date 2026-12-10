<?php
require_once __DIR__ . '/../Models/Etablissement.php';
require_once __DIR__ . '/../Models/MembrePersonnel.php';

/** Validation côté serveur des formulaires du module Établissements. */
class EtablissementValidator
{
    // Nettoie les valeurs envoyées par le formulaire d'établissement.
    public static function cleanEtablissement($post)
    {
        $data = array();
        foreach (array('nom', 'type', 'numero_agrement', 'adresse', 'ville', 'telephone', 'email') as $key) {
            $data[$key] = isset($post[$key]) && is_string($post[$key]) ? trim($post[$key]) : '';
        }
        $data['numero_agrement'] = strtoupper($data['numero_agrement']);
        $data['telephone'] = preg_replace('/\s+/', '', $data['telephone']);

        // Position sur la carte (choisie en cliquant sur la carte).
        foreach (array('latitude', 'longitude') as $key) {
            $data[$key] = isset($post[$key]) && is_string($post[$key]) ? str_replace(',', '.', trim($post[$key])) : '';
        }
        return $data;
    }

    public static function etablissement($d)
    {
        $errors = array();

        foreach (array('nom', 'type', 'numero_agrement', 'adresse', 'ville', 'telephone', 'email') as $key) {
            if ($d[$key] === '') {
                return array('Tous les champs sont obligatoires.');
            }
        }

        if (!preg_match('/^[\p{L}\p{N}][\p{L}\p{N}\' .,\\-]{2,149}$/u', $d['nom'])) {
            $errors[] = "Le nom de l'établissement doit contenir 3 à 150 caractères (lettres, chiffres, espaces, . , ' -).";
        }
        if (!isset(Etablissement::TYPES[$d['type']])) {
            $errors[] = "Type d'établissement invalide.";
        }
        if (!preg_match('/^[A-Z]{2,3}-[0-9]{4,6}$/', $d['numero_agrement'])) {
            $errors[] = "Numéro d'agrément invalide : 2 ou 3 lettres, un tiret, puis 4 à 6 chiffres (ex : HO-12345).";
        }
        $length = function_exists('mb_strlen') ? mb_strlen($d['adresse'], 'UTF-8') : strlen($d['adresse']);
        if ($length < 5 || $length > 255) {
            $errors[] = "L'adresse doit contenir entre 5 et 255 caractères.";
        }
        if (!in_array($d['ville'], Etablissement::VILLES, true)) {
            $errors[] = 'Ville invalide.';
        }
        if (!preg_match('/^[0-9]{8}$/', $d['telephone'])) {
            $errors[] = 'Le téléphone doit contenir exactement 8 chiffres.';
        }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || strlen($d['email']) > 150) {
            $errors[] = 'Adresse e-mail invalide.';
        }

        // Règle métier : la position sur la carte est obligatoire et doit se trouver en Tunisie.
        if ($d['latitude'] === '' || $d['longitude'] === '') {
            $errors[] = "Choisissez la position de l'établissement sur la carte.";
        } elseif (!is_numeric($d['latitude']) || !is_numeric($d['longitude'])
            || (float) $d['latitude'] < Etablissement::LAT_MIN || (float) $d['latitude'] > Etablissement::LAT_MAX
            || (float) $d['longitude'] < Etablissement::LNG_MIN || (float) $d['longitude'] > Etablissement::LNG_MAX) {
            $errors[] = 'La position choisie doit se trouver en Tunisie.';
        }
        return $errors;
    }

    // Nettoie les valeurs envoyées par le formulaire d'un membre du personnel.
    public static function cleanMembre($post)
    {
        $data = array();
        foreach (array('nom', 'prenom', 'fonction', 'email', 'telephone') as $key) {
            $data[$key] = isset($post[$key]) && is_string($post[$key]) ? trim($post[$key]) : '';
        }
        $data['telephone'] = preg_replace('/\s+/', '', $data['telephone']);
        return $data;
    }

    public static function membre($d)
    {
        $errors = array();

        if ($d['nom'] === '' || $d['prenom'] === '' || $d['fonction'] === '' || $d['email'] === '') {
            return array('Le nom, le prénom, la fonction et l\'e-mail sont obligatoires.');
        }
        if (!preg_match('/^[\p{L}][\p{L}\' \\-]{1,99}$/u', $d['nom'])) {
            $errors[] = "Nom invalide : 2 à 100 caractères (lettres, espaces, apostrophe ou tiret).";
        }
        if (!preg_match('/^[\p{L}][\p{L}\' \\-]{1,99}$/u', $d['prenom'])) {
            $errors[] = "Prénom invalide : 2 à 100 caractères (lettres, espaces, apostrophe ou tiret).";
        }
        if (!isset(MembrePersonnel::FONCTIONS[$d['fonction']])) {
            $errors[] = 'Fonction invalide.';
        }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || strlen($d['email']) > 150) {
            $errors[] = 'Adresse e-mail invalide.';
        }
        if ($d['telephone'] !== '' && !preg_match('/^[0-9]{8}$/', $d['telephone'])) {
            $errors[] = 'Le téléphone, s\'il est renseigné, doit contenir exactement 8 chiffres.';
        }
        return $errors;
    }

    // Règle métier : une suspension doit toujours être justifiée.
    public static function motif($motif)
    {
        $length = function_exists('mb_strlen') ? mb_strlen($motif, 'UTF-8') : strlen($motif);
        if ($length < 10 || $length > 255) {
            return array('Le motif de suspension doit contenir entre 10 et 255 caractères.');
        }
        return array();
    }
}
