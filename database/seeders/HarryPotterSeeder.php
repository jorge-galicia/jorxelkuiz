<?php

namespace Database\Seeders;

/**
 * Pack precargado de Harry Potter (20 preguntas), con el tema "Mundo mágico".
 */
class HarryPotterSeeder extends PackSeeder
{
    public const TITULO = 'Hogwarts: ¿eres un mago de verdad?';

    public const TEMA = 'magia';

    public const PREGUNTAS = [
        ['¿Cómo se llama la lechuza de Harry?', ['Errol', 'Hedwig', 'Fawkes', 'Pigwidgeon'], 1],
        ['¿En qué andén se toma el Expreso de Hogwarts?', ['7 ½', '10 ¼', '9 ¾', '11'], 2],
        ['¿Qué posición juega Harry en el equipo de Quidditch?', ['Guardián', 'Golpeador', 'Cazador', 'Buscador'], 3],
        ['¿Qué hechizo le quita la varita al oponente?', ['Expelliarmus', 'Lumos', 'Wingardium Leviosa', 'Alohomora'], 0],
        ['Hagrid fue expulsado de Hogwarts cuando estaba en tercer año.', null, 0],
        ['¿A qué casa pertenece Luna Lovegood?', ['Hufflepuff', 'Ravenclaw', 'Gryffindor', 'Slytherin'], 1],
        ['¿Qué forma tiene el patronus de Harry?', ['Una nutria', 'Un lobo', 'Un ciervo', 'Un fénix'], 2],
        ['¿Cómo se llama el elfo doméstico que se hace amigo de Harry?', ['Kreacher', 'Winky', 'Hokey', 'Dobby'], 3],
        ['¿Cómo se llama el perro de tres cabezas que cuida la Piedra Filosofal?', ['Fluffy', 'Norberto', 'Buckbeak', 'Aragog'], 0],
        ['Hermione Granger es hija de dos magos.', null, 1],
        ['¿Qué dulce mágico puede saber a cera de oídos?', ['Ranas de chocolate', 'Grageas de todos los sabores de Bertie Bott', 'Varitas de regaliz', 'Plumas de azúcar'], 1],
        ['¿Quién es el Príncipe Mestizo?', ['Tom Riddle', 'Sirius Black', 'Severus Snape', 'Remus Lupin'], 2],
        ['¿Cuál de estos objetos NO fue un Horrocrux de Voldemort?', ['El diario de Tom Riddle', 'La copa de Hufflepuff', 'La diadema de Ravenclaw', 'La espada de Gryffindor'], 3],
        ['¿Qué forma tiene la cicatriz de Harry?', ['Un rayo', 'Una estrella', 'Una luna', 'Una serpiente'], 0],
        ['El nombre completo de Dumbledore es Albus Percival Wulfric Brian Dumbledore.', null, 0],
        ['¿Cómo se llama la tienda de bromas de Fred y George?', ['Honeydukes', 'Sortilegios Weasley', 'Zonko', 'Ollivander'], 1],
        ['¿Qué pelota atrapa el Buscador para terminar el partido?', ['La quaffle', 'La bludger', 'La snitch dorada', 'La pelota de cuero'], 2],
        ['¿Cómo se llama el banco de los magos?', ['Azkaban', 'Grimmauld Place', 'Hogsmeade', 'Gringotts'], 3],
        ['¿Quién mató a Dobby?', ['Bellatrix Lestrange', 'Lucius Malfoy', 'Peter Pettigrew', 'Draco Malfoy'], 0],
        ['El Sombrero Seleccionador pensó en mandar a Harry a Slytherin.', null, 0],
    ];
}
