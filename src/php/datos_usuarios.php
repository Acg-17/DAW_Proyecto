<?php
/**
 * Almacén de usuarios registrados - HabitaQ
 * Cada usuario tiene asignado su estilo CSS preferido para la persistencia en sesión (Práctica 8)
 */

return [
    [
        'usuario'    => 'Pau',
        'password'   => 'Pau',
        'nombre'     => 'Pau Cremades García',
        'email'      => 'pau@habitaq.com',
        'sexo'       => 'Hombre',
        'nacimiento' => '2004-06-20',
        'ciudad'     => 'Alicante',
        'pais'       => 'España',
        'estilo'     => 'variables-oscuro.css'          // Tema oscuro / Modo noche
    ],
    [
        'usuario'    => 'Antonio',
        'password'   => 'Antonio',
        'nombre'     => 'Antonio Carbonell Gómez',
        'email'      => 'antonio@habitaq.com',
        'sexo'       => 'Hombre',
        'nacimiento' => '2004-09-15',
        'ciudad'     => 'Alicante',
        'pais'       => 'España',
        'estilo'     => 'variables.css'                 // Estilo principal
    ],
    [
        'usuario'    => 'DonPepito',
        'password'   => 'Pasoustedpormicasa',
        'nombre'     => 'Jose Perez Gil',
        'email'      => 'donpepito@habitaq.com',
        'sexo'       => 'Hombre',
        'nacimiento' => '2002-08-21',
        'ciudad'     => 'Alicante',
        'pais'       => 'España',
        'estilo'     => 'variables-letra-grande.css'    // Letras grandes
    ],
    [
        'usuario'    => 'DonJosé',
        'password'   => 'Porsucasayopase',
        'nombre'     => 'Jose García Perez',
        'email'      => 'donjose@habitaq.com',
        'sexo'       => 'Hombre',
        'nacimiento' => '2008-02-10',
        'ciudad'     => 'Alicante',
        'pais'       => 'España',
        'estilo'     => 'variables-contraste.css'       // Alto contraste
    ]
];
