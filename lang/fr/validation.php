<?php

return [
    'required' => 'Le champ « :attribute » est obligatoire.',
    'required_if' => 'Le champ « :attribute » est obligatoire.',
    'email' => 'Saisissez un e-mail valide.',
    'accepted' => 'Vous devez accepter « :attribute ».',
    'integer' => '« :attribute » doit être un nombre.',
    'min' => ['numeric' => '« :attribute » doit être au moins :min.', 'string' => '« :attribute » doit être au moins :min.'],
    'max' => ['numeric' => '« :attribute » ne peut dépasser :max.', 'string' => '« :attribute » est trop long.'],
    'in' => 'Choisissez une valeur valide pour « :attribute ».',
    'date_format' => 'Date ou heure invalide.',
    'exists' => 'Choisissez une valeur valide pour « :attribute ».',
    'after' => 'La date doit être dans le futur.',
    'attributes' => ['name' => 'nom', 'phone' => 'téléphone', 'email' => 'e-mail', 'address' => 'adresse', 'terms' => 'les conditions générales', 'guests' => 'nombre d\'invités', 'date' => 'jour', 'slot' => 'heure', 'zone' => 'zone', 'payment' => 'paiement'],
];
