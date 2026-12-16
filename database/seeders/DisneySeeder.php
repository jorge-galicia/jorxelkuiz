<?php

namespace Database\Seeders;

/**
 * Pack precargado de Disney y Pixar (20 preguntas), con el tema "Cuento de hadas".
 */
class DisneySeeder extends PackSeeder
{
    public const TITULO = 'Disney: la magia de los clásicos';

    public const TEMA = 'fantasia';

    public const PREGUNTAS = [
        ['¿Cómo se llama el muñeco de nieve de Frozen?', ['Sven', 'Olaf', 'Kristoff', 'Hans'], 1],
        ['¿Cuál fue el primer largometraje animado de Disney, estrenado en 1937?', ['Pinocho', 'Bambi', 'Blancanieves y los siete enanos', 'Fantasía'], 2],
        ['¿En qué país se desarrolla Coco?', ['España', 'Colombia', 'Argentina', 'México'], 3],
        ['¿Cómo se llama el papá de Nemo?', ['Marlin', 'Gill', 'Bruce', 'Crush'], 0],
        ['Steamboat Willie (1928) fue el primer corto de Mickey Mouse con sonido que llegó a los cines.', null, 0],
        ['¿Qué quiere decir "Hakuna Matata"?', ['Hasta la vista', 'No te preocupes', 'Larga vida al rey', 'Buenas noches'], 1],
        ['¿Cómo se llama el tigre de la princesa Jasmín?', ['Shere Khan', 'Abu', 'Rajah', 'Iago'], 2],
        ['¿Cómo se llama el perro de Miguel en Coco?', ['Pepita', 'Pancho', 'Chucho', 'Dante'], 3],
        ['¿De qué color es el vestido de Bella en el baile con la Bestia?', ['Amarillo', 'Azul', 'Rosa', 'Blanco'], 0],
        ['Sebastián, el amigo de Ariel, es una langosta.', null, 1],
        ['¿Qué pierde Cenicienta al salir corriendo del baile?', ['Su corona', 'Una zapatilla de cristal', 'Su collar', 'Un guante'], 1],
        ['¿Cómo se llama la hermana de Elsa?', ['Mérida', 'Aurora', 'Anna', 'Mulán'], 2],
        ['¿Qué princesa tiene un cabello mágico muy largo?', ['Bella', 'Ariel', 'Tiana', 'Rapunzel'], 3],
        ['¿Cómo se llama el semidiós que acompaña a Moana en su viaje?', ['Maui', 'Tamatoa', 'Te Kā', 'Tui'], 0],
        ['En Encanto, la familia protagonista se apellida Madrigal.', null, 0],
        ['¿Cómo se llama el vaquero de Toy Story?', ['Buzz', 'Woody', 'Rex', 'Slinky'], 1],
        ['¿En qué película se canta "Bajo el mar"?', ['Moana', 'Frozen', 'La Sirenita', 'Aladdín'], 2],
        ['¿Qué personaje dice "¡Al infinito y más allá!"?', ['Woody', 'Jessie', 'Mr. Potato', 'Buzz Lightyear'], 3],
        ['¿Cómo se llama la rata que sueña con ser chef en París?', ['Remy', 'Emile', 'Django', 'Linguini'], 0],
        ['Dumbo puede volar gracias a sus enormes orejas.', null, 0],
    ];
}
