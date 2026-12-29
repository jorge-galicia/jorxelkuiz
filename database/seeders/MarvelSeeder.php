<?php

namespace Database\Seeders;

/**
 * Pack precargado de Marvel (24 preguntas), de Iron Man (2008) a Avengers: Doomsday (2026), con el tema "Superhéroes".
 *
 * Datos revisados en Wikipedia (diciembre de 2026): Iron Man (2008) y su escena final con Nick Fury, Los 4 Fantásticos:
 * Primeros pasos (2025) y Avengers: Doomsday (2026, hermanos Russo, Robert Downey Jr. como Doctor Doom), Infinity War,
 * Endgame, Civil War, Doctor Strange, Thunderbolts* y Doctor Doom (Fantastic Four #5, 1962).
 */
class MarvelSeeder extends PackSeeder
{
    public const TITULO = 'Marvel: de Iron Man a Doctor Doom';

    public const TEMA = 'heroes';

    public const PREGUNTAS = [
        ['¿Qué película inició el Universo Cinematográfico de Marvel en 2008?', ['Thor', 'Iron Man', 'El increíble Hulk', 'Capitán América: el primer vengador'], 1],
        ['En Iron Man, ¿qué grupo captura a Tony Stark en Afganistán?', ['Hydra', 'A.I.M.', 'Los Skrulls', 'Los Diez Anillos'], 3],
        ['¿Quién es el socio de Tony Stark que construye una armadura gigante para enfrentarlo?', ['Ivan Vanko', 'Aldrich Killian', 'Obadiah Stane', 'Justin Hammer'], 2],
        ['En la escena final de Iron Man (2008), Nick Fury le habla a Tony Stark de la Iniciativa Vengadores.', null, 0],
        ['¿Cómo se llama el martillo de Thor?', ['Mjolnir', 'Stormbreaker', 'Gungnir', 'Excalibur'], 0],
        ['Loki es hermano de sangre de Thor.', null, 1],
        ['En Los Vengadores (2012), ¿en qué ciudad pelean contra los Chitauri?', ['Los Ángeles', 'Londres', 'Chicago', 'Nueva York'], 3],
        ['¿Quiénes crean a Ultron en Avengers: Era de Ultrón?', ['Hank Pym y Scott Lang', 'Tony Stark y Bruce Banner', 'Loki y Thanos', 'Nick Fury y Steve Rogers'], 1],
        ['¿Cómo se llaman los acuerdos que dividen a los Vengadores en Capitán América: Civil War?', ['Los Acuerdos de Sokovia', 'Los Acuerdos de Wakanda', 'Los Acuerdos de Asgard', 'Los Acuerdos de Nueva York'], 0],
        ['¿En qué película aparece por primera vez Spider-Man (Tom Holland) en el UCM?', ['Spider-Man: De regreso a casa', 'Los Vengadores', 'Capitán América: Civil War', 'Avengers: Infinity War'], 2],
        ['¿Cómo se llama el metal que hace tan avanzada a la nación de Wakanda?', ['Adamantium', 'Uru', 'Carbonadio', 'Vibranio'], 3],
        ['¿A qué se dedicaba Stephen Strange antes de convertirse en hechicero?', ['Arquitecto', 'Neurocirujano', 'Piloto de pruebas', 'Arqueólogo'], 1],
        ['¿Qué Piedra del Infinito guarda Doctor Strange?', ['La Piedra del Poder', 'La Piedra de la Mente', 'La Piedra del Tiempo', 'La Piedra del Alma'], 2],
        ['¿Cuántas Piedras del Infinito debe reunir Thanos?', ['Seis', 'Cuatro', 'Cinco', 'Siete'], 0],
        ['¿Qué quiere lograr Thanos con las Piedras del Infinito?', ['Conquistar la Tierra', 'Eliminar a la mitad de la vida del universo', 'Destruir Asgard', 'Revivir a Gamora'], 1],
        ['En Avengers: Endgame, ¿qué lugar usan los Vengadores para viajar en el tiempo?', ['Asgard', 'Titán', 'La Dimensión Espejo', 'El Reino Cuántico'], 3],
        ['¿Cuál es el nombre de la persona que es la Capitana Marvel?', ['Carol Danvers', 'Natasha Romanoff', 'Wanda Maximoff', 'Jane Foster'], 0],
        ['¿Qué actriz interpreta a Yelena Belova en Thunderbolts*?', ['Scarlett Johansson', 'Elizabeth Olsen', 'Florence Pugh', 'Zendaya'], 2],
        ['¿Qué ser cósmico devorador de planetas enfrentan Los 4 Fantásticos en Primeros pasos?', ['Thanos', 'Galactus', 'Kang', 'Ultron'], 1],
        ['¿Cómo se llama el robot que acompaña a Los 4 Fantásticos en Primeros pasos?', ['J.A.R.V.I.S.', 'F.R.I.D.A.Y.', 'H.E.R.B.I.E.', 'Ultron'], 2],
        ['Robert Downey Jr. ya apareció como Doctor Doom, con el rostro cubierto, en una escena de Los 4 Fantásticos: Primeros pasos.', null, 0],
        ['Doctor Doom apareció por primera vez en los cómics en 1962.', null, 0],
        ['¿De qué país ficticio es gobernante Doctor Doom?', ['Wakanda', 'Sokovia', 'Genosha', 'Latveria'], 3],
        ['¿Quién interpreta a Doctor Doom en Avengers: Doomsday?', ['Robert Downey Jr.', 'Chris Evans', 'Benedict Cumberbatch', 'Josh Brolin'], 0],
    ];
}
