<?php

namespace Database\Seeders;

/**
 * Pack precargado de dinosaurios (24 preguntas), con el tema "Dinosaurios".
 *
 * Datos revisados en Wikipedia (diciembre de 2026): Dinosaur (Richard Owen, 1842; aves; pterosaurios y Dimetrodon que no son
 * dinosaurios), Chicxulub (Yucatán, hace unos 66 millones de años), Tyrannosaurus (Hell Creek, Sue), Triceratops, Stegosaurus,
 * Ankylosaurus, Velociraptor (tamaño de un pavo), Spinosaurus, Argentinosaurus, Maiasaura y Velafrons (Coahuila).
 */
class DinosauriosSeeder extends PackSeeder
{
    public const TITULO = 'Dinosaurios: expedición al Mesozoico';

    public const TEMA = 'dinos';

    public const PREGUNTAS = [
        ['¿Qué significa la palabra "dinosaurio"?', ['Lagarto gigante', 'Lagarto terrible', 'Reptil volador', 'Lagarto antiguo'], 1],
        ['¿Quién inventó la palabra "dinosaurio" en 1842?', ['Charles Darwin', 'Othniel Marsh', 'Richard Owen', 'Jack Horner'], 2],
        ['¿Qué animales que viven hoy son dinosaurios?', ['Las aves', 'Los cocodrilos', 'Las lagartijas', 'Las tortugas'], 0],
        ['¿Cuál de estos animales prehistóricos NO era un dinosaurio?', ['Estegosaurio', 'Anquilosaurio', 'Velociraptor', 'Dimetrodon'], 3],
        ['Los pterosaurios, como el Pteranodon, eran dinosaurios.', null, 1],
        ['¿Qué significa Tyrannosaurus rex?', ['Gran lagarto de dientes', 'Lagarto tirano rey', 'Rey de los reptiles voladores', 'Lagarto veloz'], 1],
        ['¿Cuál de estos dinosaurios vivió en la misma época que el T. rex y era una de sus presas?', ['Braquiosaurio', 'Estegosaurio', 'Espinosaurio', 'Triceratops'], 3],
        ['Triceratops significa...', ['Cara de tres cuernos', 'Lagarto de tres dedos', 'Tres dientes', 'Cuello de tres picos'], 0],
        ['El Stegosaurus y el Tyrannosaurus rex vivieron en la misma época.', null, 1],
        ['¿De qué tamaño era en realidad el Velociraptor?', ['Como un caballo', 'Como un perro grande', 'Como un pavo', 'Como un elefante'], 2],
        ['¿Qué tenía el Stegosaurus a lo largo del lomo?', ['Placas', 'Una joroba', 'Plumas largas', 'Un caparazón'], 0],
        ['¿Qué tenía el Anquilosaurio al final de la cola?', ['Un aguijón', 'Una maza', 'Dos cuernos', 'Una vela'], 1],
        ['¿En qué continente vivió el Spinosaurus, uno de los dinosaurios carnívoros más grandes?', ['Asia', 'América del Norte', 'Europa', 'África'], 3],
        ['Se cree que el Spinosaurus pasaba parte de su tiempo en el agua.', null, 0],
        ['¿En qué lugar cayó el asteroide que acabó con los dinosaurios hace unos 66 millones de años?', ['Desierto de Gobi', 'La Patagonia', 'Península de Yucatán, México', 'Islandia'], 2],
        ['¿Hace cuánto se extinguieron los dinosaurios no aviares?', ['Hace 6.6 mil años', 'Hace 66 millones de años', 'Hace 660 millones de años', 'Hace 6 millones de años'], 1],
        ['¿Cómo se llama el famoso esqueleto de T. rex del Museo Field de Chicago, casi completo?', ['Sue', 'Lucy', 'Dolly', 'Max'], 0],
        ['¿Qué significa Maiasaura, un dinosaurio que cuidaba a sus crías?', ['Lagarto cazador', 'Lagarto del lago', 'Lagarto cuernudo', 'Lagarto buena madre'], 3],
        ['¿Cómo se llama el dinosaurio "de frente con vela" hallado en Coahuila, México?', ['Velociraptor', 'Estegosaurio', 'Velafrons', 'Triceratops'], 2],
        ['¿Cuánto medía el Argentinosaurus, uno de los animales terrestres más grandes de todos los tiempos?', ['Unos 5 metros', 'Entre 30 y 35 metros', 'Unos 12 metros', 'Unos 100 metros'], 1],
        ['¿En qué era vivieron los dinosaurios?', ['Paleozoica', 'Cenozoica', 'Mesozoica', 'Precámbrica'], 2],
        ['¿Cuál es el orden correcto de los periodos de la era de los dinosaurios?', ['Cretácico, Jurásico, Triásico', 'Jurásico, Triásico, Cretácico', 'Triásico, Cretácico, Jurásico', 'Triásico, Jurásico, Cretácico'], 3],
        ['¿Cómo se llama el científico que estudia los fósiles de dinosaurios?', ['Paleontólogo', 'Arqueólogo', 'Geógrafo', 'Biólogo marino'], 0],
        ['El Triceratops y el Tyrannosaurus rex vivieron en la misma época.', null, 0],
    ];
}
