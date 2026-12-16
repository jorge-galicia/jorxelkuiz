<?php

namespace Database\Seeders;

/**
 * Pack precargado de Star Wars (20 preguntas), con el tema "Galaxia".
 */
class StarWarsSeeder extends PackSeeder
{
    public const TITULO = 'Star Wars: que la Fuerza te acompañe';

    public const TEMA = 'galaxia';

    public const PREGUNTAS = [
        ['¿Quién es el padre de Luke Skywalker?', ['Obi-Wan Kenobi', 'Darth Vader', 'Han Solo', 'El Emperador'], 1],
        ['¿En qué planeta desértico creció Luke?', ['Hoth', 'Endor', 'Tatooine', 'Naboo'], 2],
        ['¿Cómo se llama la nave de Han Solo?', ['X-Wing', 'Destructor Estelar', 'Ala-A', 'Halcón Milenario'], 3],
        ['¿Cómo se llama el wookiee compañero de Han Solo?', ['Chewbacca', 'Greedo', 'Jabba', 'Wicket'], 0],
        ['Leia y Luke son hermanos gemelos.', null, 0],
        ['¿De qué color es el sable de luz de Mace Windu?', ['Verde', 'Morado', 'Azul', 'Rojo'], 1],
        ['¿Qué droide domina más de seis millones de formas de comunicación?', ['R2-D2', 'BB-8', 'C-3PO', 'K-2SO'], 2],
        ['¿Cómo se llaman los pequeños seres peludos de la luna de Endor?', ['Jawas', 'Gungans', 'Tusken', 'Ewoks'], 3],
        ['¿Qué arma del Imperio puede destruir planetas enteros?', ['La Estrella de la Muerte', 'El Halcón Milenario', 'Un caza TIE', 'El Slave I'], 0],
        ['Chewbacca recibe una medalla en la ceremonia final de Una nueva esperanza.', null, 1],
        ['¿Cómo se llama "el Niño" de The Mandalorian?', ['Yoda', 'Grogu', 'Babu Frik', 'Nubs'], 1],
        ['¿En qué planeta congelan a Han Solo en carbonita?', ['Hoth', 'Dagobah', 'Bespin', 'Jakku'], 2],
        ['¿Qué cazarrecompensas le lleva a Jabba a Han Solo congelado?', ['Greedo', 'Bossk', 'Din Djarin', 'Boba Fett'], 3],
        ['¿Qué maestro Jedi entrena a Luke en el pantano de Dagobah?', ['Yoda', 'Qui-Gon Jinn', 'Mace Windu', 'Ahsoka Tano'], 0],
        ['Obi-Wan Kenobi fue el maestro de Anakin Skywalker.', null, 0],
        ['¿Quién mata a Han Solo en El despertar de la Fuerza?', ['Snoke', 'Kylo Ren', 'Darth Vader', 'Boba Fett'], 1],
        ['¿Cuántas películas tiene la saga Skywalker?', ['6', '8', '9', '12'], 2],
        ['¿Con qué frase se desean suerte en Star Wars?', ['Larga vida y prosperidad', 'Hasta el infinito', 'Que la suerte te sonría', 'Que la Fuerza te acompañe'], 3],
        ['¿Cómo se llama el Sith con cuernos y la cara pintada de rojo y negro?', ['Darth Maul', 'Darth Sidious', 'Conde Dooku', 'General Grievous'], 0],
        ['El sable de luz de Darth Maul tiene dos hojas.', null, 0],
    ];
}
