<?php

/**
 * Filtro de apodos y nombres de equipo (app/Support/FiltroApodos.php).
 *
 * Política: se bloquean solo las groserías fuertes. Los modismos suaves de uso diario ("chingón", "cabrón",
 * "pinche", "a toda madre", "un chingo") NO se bloquean: "El más chingón" es un apodo válido.
 *
 * Cómo se compara: el texto se pasa a minúsculas, sin acentos (la ñ se conserva) y se revisa dos veces: con
 * números y símbolos leídos como letras ("p3nd3j0") y como separadores ("puto123"). Se parte en palabras y solo
 * cuentan las palabras COMPLETAS, así que "computadora", "disputa" o el apellido "Vergara" no se bloquean. Las
 * letras sueltas se juntan ("p u t o") y las letras repetidas se reducen a una ("puuuto" -> "puto"). Por eso
 * las listas de abajo se escriben YA reducidas: una sola letra donde la palabra tendría dos seguidas.
 *
 * Para bloquear otra palabra: agrégala a 'bloqueadas' (o a 'compuestas' si va pegada a otras) y despliega.
 * Para dejar pasar una palabra que no debe bloquearse: agrégala a 'permitidas'.
 */
return [
    // Expresiones regulares de palabras completas, ya reducidas y sin acentos.
    'bloqueadas' => [
        'put(o|a|os|as|ito|ita|itos|itas|azo|ada|adas)',
        'pendej(o|a|os|as|ada|adas|ete)',
        'verg(a|as|on|ona|ones|azo)',
        'cul(o|os|ero|era|eros|eras)',
        'ching(a|as|ar|ada|ado|adas|ados|adera|aderas|ue|uen|atumadre)',
        'mierda(s)?',
        'mari(con|cones)',
        'joto(s)?',
        'mayate(s)?',
        'coño(s)?',
        'hdp|hdsp|ptm',
        // Inglés
        'fuck(s|ing|er|ers|ed)?|fck',
        'shit(s|y)?', // shitty, ya reducida
        'bitch(es)?',
        'cunt(s)?',
        'ashole(s)?', // asshole, ya reducida
        'whore(s)?',
    ],

    // Frases que se escriben pegadas ("hijodeputa", "chingatumadre"). Se buscan dentro del texto sin espacios.
    'compuestas' => [
        'putamadre',
        'hijodeputa',
        'hijoputa',
        'hijueputa',
        'chingatumadre',
        'chingadamadre',
        'tuchingadamadre',
        'vetealverga',
        'vetealachingada',
    ],

    // Palabras que nunca se bloquean, aunque alguna regla de arriba pudiera tocarlas.
    'permitidas' => [
        'chingon', 'chingona', 'chingones', 'chingonas', 'chingonsisimo', 'chingonsisima',
        'cabron', 'cabrona', 'cabrones', 'pinche', 'pinches',
    ],
];
