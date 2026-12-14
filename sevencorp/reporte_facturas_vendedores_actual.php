<?php
session_start();
// Define NRO_REGISTROS si no está definido en otro lugar
if (!defined('NRO_REGISTROS')) {
    define("NRO_REGISTROS", 1000);
}

// Si la sesión no está definida, redirigir a error1.php
if (!isset($_SESSION['usuario'])) {
    header("Location: error1.php");
    exit();
}

// Incluir la conexión a la base de datos
// Asegúrate de que 'coneccion/conexion.php' establezca la variable $pdo_conn
require_once('coneccion/conexion.php');

// Variables para el reporte
$id_vendedor = isset($_GET['id_vendedor']) ? $_GET['id_vendedor'] : '';
$nombre_vendedor_actual = isset($_GET['nombre']) ? $_GET['nombre'] : 'Vendedor Desconocido'; // Usar para el título
$celular_vendedor = isset($_GET['celular_vendedor']) ? $_GET['celular_vendedor'] : '';
$cedula_vendedor = isset($_GET['cedula_vendedor']) ? $_GET['cedula_vendedor'] : '';
$zona_vendedor = isset($_GET['zona']) ? $_GET['zona'] : '';

// Array de frases motivacionales
$vector = array(
    1 => "¡Imagina la satisfacción de cerrar un gran negocio! Sentirás una oleada de energía que te motivará a seguir adelante y alcanzar aún más metas.",
    2 => "Acepta que no siempre tienes la razón, la humildad te permite aprender de otros y mejorar tu perspectiva. ",
    3 => "Agradece a tus clientes. Su confianza y preferencia son la base de tu éxito. Demuestra tu agradecimiento con un servicio excepcional y una atención personalizada.",
    4 => "Alcanzar tus metas de ventas te genera satisfacción personal y te impulsa a seguir creciendo.",
    5 => "Aprende cosas nuevas y sal de tu rutina. La curiosidad y el aprendizaje te ayudan a mantenerte activo y a generar satisfacción.",
    6 => "Aprende de los mejores. Rodéate de personas exitosas, busca mentores que te inspiren y aprende de sus experiencias y conocimientos.",
    7 => "Aprende de tus errores, cada error es una oportunidad para mejorar y hacer las cosas de manera más efectiva. ",
    8 => "Aprender no solo te enriquece a ti, sino que también te permite compartir tu conocimiento y contribuir al mundo. ",
    9 => "Ayuda a los demás sin esperar nada en cambio. Dar desinteresadamente te hace sentir bien y te llena de satisfacción, generando un círculo virtuoso de positividad.",
    10 => "Ayudar a tus compañeros a alcanzar sus objetivos también te beneficia. Compartir tu conocimiento y experiencia te hace sentir bien y te llena de satisfacción.",
    11 => "Busca la retroalimentación de tus clientes y colegas. ",
    12 => "Busca oportunidades para aprender nuevas habilidades y conocimientos. ",
    13 => "Cada NO es una oportunidad para aprender y crecer. No te desanimes, analiza tus errores, toma impulso y continúa hacia adelante.",
    14 => "Cada cliente satisfecho es una inyección de motivación. Tu trabajo tiene un verdadero impacto real en la vida de las personas, y eso te llena de positividad.",
    15 => "Cada interacción con un cliente es una oportunidad para brillar. Demuestra tu talento, conecta con sus necesidades y crea una experiencia memorable.",
    16 => "Cada interacción con un cliente es una oportunidad para crear una conexión duradera. Construye relaciones de confianza y fideliza a tus clientes.",
    17 => "Cada nuevo reto es una aventura emocionante. Salir de tu zona de confort te llena de adrenalina y te ayuda a descubrir tu verdadero potencial.",
    18 => "Celebra cada logro, por pequeño que sea. El reconocimiento te motivará a seguir adelante y alcanzar objetivos aún más grandes.",
    19 => "Celebrar tus logros es importante. Disfruta de tus éxitos, por pequeños que sean, y libera energía que te impulse a seguir cosechando triunfos.",
    20 => "Comparte tu conocimiento con otros, la enseñanza es una forma de aprender y de fortalecer el aprendizaje mutuo.",
    21 => "Comparte tu éxito. Ayuda a otros a crecer, comparte tus estrategias con tus compañeros y celebra juntos los logros del equipo.",
    22 => "Concéntrate en el presente y disfruta de cada momento. Vivir con atención plena te ayuda a apreciar las pequeñas cosas y a aumentar tu bienestar.",
    23 => "Conciliar tu vida personal y profesional es fundamental para tu bienestar. Tener un equilibrio entre tu trabajo y tu vida personal te permite disfrutar al máximo de ambos.",
    24 => "Confía en tu equipo. En ONE4CARS, no estás solo. Tienes el apoyo de tus compañeros, de tus líderes y de toda la empresa para ayudarte a alcanzar tus objetivos.",
    25 => "Confía en tu intuición. Tu instinto te puede guiar hacia el éxito. Sigue tu voz interior y siente la satisfacción de tomar las decisiones correctas.",
    26 => "Crea un plan de acción para alcanzar tus metas de ventas. ",
    27 => "Cree en ti mismo y en tu capacidad para alcanzar tus metas. ",
    28 => "Cuida tu salud física y mental. Dormir bien, comer sano y hacer ejercicio te ayudan a mantenerte en equilibrio y a producir energía de forma natural.",
    29 => "Deja huella en el mundo de las ventas. Sé un vendedor ONE4CARS excepcional, un ejemplo a seguir por tus compañeros y un referente en la industria.",
    30 => "Deja un legado. Inspira a las nuevas generaciones de vendedores, transmite tu pasión por los autos y contribuye a construir un futuro mejor para ONE4CARS.",
    31 => "Deja una huella imborrable en tus clientes. Ofrece una experiencia excepcional, crea relaciones duraderas y genera un impacto positivo en sus vidas.",
    32 => "Desarrolla habilidades de comunicación y persuasión. ",
    33 => "Desarrolla tu inteligencia emocional. Comprende las necesidades de tus clientes y conecta con ellos a un nivel más profundo.",
    34 => "Diviértete en el proceso. Vender no tiene que ser solo trabajo, disfruta de la interacción con tus clientes, de los logros alcanzados y del camino hacia el éxito.",
    35 => "El aprendizaje es un viaje sin fin, disfruta del camino y de las nuevas perspectivas que se abren en cada etapa. ",
    36 => "El cambio es inevitable, aceptarlo te permite adaptarte y aprovechar las nuevas oportunidades que se presentan. ",
    37 => "El cambio puede ser desafiante, pero también puede ser gratificante, enfócate en los beneficios que el cambio puede traer a tu vida.",
    38 => "El cambio puede ser una fuente de innovación y crecimiento, ábrete a nuevas posibilidades y explora nuevos caminos.",
    39 => "El conocimiento es poder. Mantente actualizado sobre las últimas tendencias del mercado automovilístico, las características de los autos y las necesidades de tus clientes.",
    40 => "El equilibrio es fundamental para tu bienestar. Cuida tu salud física y mental, dedica tiempo a tu familia y amigos y disfruta de la vida al máximo.",
    41 => "El éxito no es un destino, es un camino. Disfruta del viaje, aprende de cada experiencia y vive cada día con pasión por las ventas.",
    42 => "El éxito no tiene límites. Sigue aprendiendo, creciendo y desafiándote a ti mismo, y alcanzarás metas que jamás imaginaste.",
    43 => "El futuro es tuyo. Construye tu propio camino hacia el éxito, define tus metas, crea un plan de acción y trabaja duro para alcanzarlas.",
    44 => "El optimismo te ayuda a superar los desafíos. Mantén una actitud positiva, enfócate en las soluciones y enfrenta cada dificultad con esperanza y determinación.",
    45 => "El trabajo en equipo en ONE4CARS es contagioso. La colaboración y el apoyo mutuo generan un ambiente positivo que libera alegría y aumenta la productividad.",
    46 => "El trabajo en equipo es fundamental para el éxito. Colabora con tus compañeros, compartan ideas y juntos logren resultados extraordinarios.",
    47 => "En ONE4CARS te brindamos las herramientas y el apoyo que necesitas para convertirte en un vendedor excepcional.",
    48 => "En ONE4CARS, celebramos el éxito individual y colectivo. Sentirte parte de un equipo ganador te llena de orgullo y te impulsa a seguir adelante.",
    49 => "En ONE4CARS, celebramos el trabajo en equipo y la colaboración. Sentirte parte de un equipo unido te da la fuerza para afrontar cualquier desafío.",
    50 => "En ONE4CARS, celebramos la diversidad y la inclusión. Sentirte valorado por lo que eres te da la confianza para ser tú mismo y dar lo mejor de ti.",
    51 => "En ONE4CARS, creemos en el poder del trabajo en equipo. Colabora con tus compañeros, compartan ideas y juntos alcancen resultados extraordinarios.",
    52 => "En ONE4CARS, creemos en el potencial de cada uno de nuestros vendedores. Desarrolla tu talento, expande tus habilidades y conviértete en un líder en el mundo de las ventas.",
    53 => "En ONE4CARS, creemos en la importancia del desarrollo sostenible. Ser parte de una empresa responsable te llena de orgullo y te motiva a contribuir a un futuro mejor.",
    54 => "En ONE4CARS, creemos en la importancia del equilibrio entre la vida personal y profesional. Tener un equilibrio entre tu trabajo y tu vida personal te permite disfrutar al máximo",
    55 => "En ONE4CARS, formamos una gran familia. Apoya a tus compañeros, colabora con ellos y juntos construyan un futuro brillante para el equipo.",
    56 => "En ONE4CARS, no solo vendemos autos, creamos sueños. Sé parte de la historia de tus clientes y ayúdales a alcanzar sus metas.",
    57 => "En ONE4CARS, nos preocupamos por tu salud física y mental. Sentirte bien contigo mismo te da la energía y la motivación para alcanzar tus metas.",
    58 => "En ONE4CARS, promovemos un ambiente de trabajo positivo y colaborativo. Sentirte parte de una familia te da la motivación para afrontar cada día con energía y entusiasmo.",
    59 => "En ONE4CARS, te brindamos la oportunidad de aprender de los mejores. Ser mentorizado por un profesional experimentado te permite crecer como persona y como profesional.",
    60 => "En ONE4CARS, te brindamos la oportunidad de aprender y crecer continuamente.",
    61 => "En ONE4CARS, te brindamos la oportunidad de dejar huella en el mundo. Ser parte de una empresa que cambia el mundo te llena de satisfacción y te motiva a seguir adelante.",
    62 => "En ONE4CARS, te brindamos la oportunidad de dejar huella en la empresa. Ser parte del legado de ONE4CARS te llena de satisfacción y te motiva a seguir adelante.",
    63 => "En ONE4CARS, te brindamos la oportunidad de desarrollar tu liderazgo. Ser líder te permite inspirar a otros y marcar la diferencia en el mundo.",
    64 => "En ONE4CARS, te brindamos la oportunidad de desarrollar tus habilidades y conocimientos.",
    65 => "En ONE4CARS, te brindamos la oportunidad de trabajar con los mejores. Aprender de los mejores te permite desarrollar tus habilidades y alcanzar tu máximo potencial.",
    66 => "En ONE4CARS, te brindamos la oportunidad de trabajar en proyectos innovadores. Ser parte de proyectos que cambian el mundo te llena de orgullo y te motiva a seguir adelante.",
    67 => "En ONE4CARS, te brindamos la oportunidad de trabajar en un ambiente internacional. Ser parte de una empresa global te permite conocer nuevas culturas y ampliar tus horizontes.",
    68 => "En ONE4CARS, te brindamos las herramientas y el apoyo que necesitas para alcanzar tu máximo potencial. ¡Aprovecha al máximo los recursos disponibles!",
    69 => "En ONE4CARS, te brindamos las herramientas y el apoyo que necesitas para alcanzar tu máximo potencial. Sentirte respaldado te da la confianza para afrontar cualquier desafío.",
    70 => "En ONE4CARS, te desafiamos a ser la mejor versión de ti mismo. Sentirte en constante crecimiento te llena de satisfacción y te motiva a seguir adelante.",
    71 => "En ONE4CARS, te invitamos a ser creativo y proactivo. Aportar nuevas ideas te hace sentir parte importante del equipo y te da la oportunidad de marcar la diferencia.",
    72 => "En ONE4CARS, te invitamos a ser parte de una familia. Sentirte querido y valorado te da la confianza para ser tú mismo y dar lo mejor de ti.",
    73 => "En ONE4CARS, te ofrecemos oportunidades de crecimiento profesional. Desarrollar tus habilidades y conocimientos te llena de satisfacción y te abre nuevas puertas.",
    74 => "En ONE4CARS, te ofrecemos un paquete de beneficios integral que te permite disfrutar de una buena calidad de vida. Sentirte seguro y respaldado te da la tranquilidad para enfocar",
    75 => "En ONE4CARS, te ofrecemos un trabajo desafiante y gratificante. Sentirte desafiado y motivado te permite alcanzar tu máximo potencial y te llena de satisfacción.",
    76 => "Escucha con atención las opiniones de otros, incluso si son diferentes a las tuyas, pueden ayudarte a ver las cosas desde otra perspectiva. ",
    77 => "Establece metas alcanzables y celebra cada paso que das hacia ellas. Sentirás la satisfacción de avanzar y la motivación te impulsará a seguir adelante.",
    78 => "Establece metas para tu desarrollo personal y profesional.",
    79 => "Establece metas SMART (específicas, medibles, alcanzables, relevantes y con un plazo definido). ",
    80 => "Estar dispuesto al cambio te permite evolucionar como persona y como profesional, abre tu mente y tu corazón a nuevas posibilidades.",
    81 => "Forma parte de una empresa innovadora y en constante crecimiento. Ser parte del cambio te llena de entusiasmo y te inspira a seguir aprendiendo y evolucionando.",
    82 => "Haz una lista de tus fortalezas y debilidades como vendedor.",
    83 => "Identificar tus áreas de mejora te ayuda a desarrollar estrategias para alcanzar tus metas de ventas.",
    84 => "Inspira a otros con tu ejemplo. Sé un líder positivo, comparte tu conocimiento y ayuda a tus compañeros a alcanzar su máximo potencial.",
    85 => "Invierte en tu aprendizaje, es la mejor inversión que puedes hacer para tu futuro personal y profesional. ",
    86 => "Invierte en tu desarrollo personal, es la mejor inversión que puedes hacer para tu futuro. ",
    87 => "La actitud lo es todo. Mantén una mentalidad positiva, enfócate en las soluciones y enfrenta cada desafío con optimismo.",
    88 => "La actitud positiva es contagiosa. Sonríe, sé amable y mantén una buena actitud, y verás cómo la alegría fluye en ti y en tu entorno.",
    89 => "La autoevaluación te ayuda a desarrollar la confianza en ti mismo y a creer en tu capacidad para alcanzar tus metas.",
    90 => "La autoevaluación te permite conocer tus fortalezas y debilidades como vendedor. ",
    91 => "La autoevaluación te permite ser más eficiente y productivo en tu trabajo. ",
    92 => "La clave del éxito en ventas reside en la pasión y la persistencia. Cultiva una actitud positiva, enfócate en tus objetivos y nunca te rindas.",
    93 => "La comunicación efectiva es fundamental para el éxito. Escucha atentamente, comprende las necesidades de tus clientes y ofrece soluciones personalizadas.",
    94 => "La confianza en ti mismo es tu mejor arma. Confía en tus habilidades, defiende tu valor y conquista el mundo de las ventas.",
    95 => "La confianza en uno mismo es clave para el éxito. Cuando crees en ti mismo, tu cuerpo libera motivación que te impulsa a tomar acción y lograr tus objetivos.",
    96 => "La confianza en uno mismo es tu mejor herramienta. Cree en tus capacidades, defiende tu valor y conquista cada desafío con determinación.",
    97 => "La constancia te lleva a la cima. Sé perseverante en tu trabajo, no te rindas ante los obstáculos y continúa avanzando hacia tus objetivos.",
    98 => "La creatividad te diferencia de la competencia. Busca nuevas formas de conectar con tus clientes, de presentar los autos y de generar experiencias memorables.",
    99 => "La curiosidad es el motor del aprendizaje, aliméntala con preguntas, investigaciones y nuevas experiencias",
    100 => "La disciplina y la organización son tus aliados. Planifica tu tiempo, establece prioridades y enfócate en las tareas que te acercan a tus objetivos.",
    101 => "La educación formal es solo el comienzo, el aprendizaje continuo te permite actualizarte y adaptarte a un mundo en constante cambio. ",
    102 => "La empatía te permite conectar con tus clientes. Ponte en su lugar, comprende sus necesidades y ofrece soluciones que realmente satisfagan sus expectativas.",
    103 => "La gratitud te hace valorar lo que tienes. Agradece las oportunidades, reconoce el apoyo de tus compañeros y celebra cada logro que alcances.",
    104 => "La honestidad y la transparencia son pilares fundamentales en las ventas. Construye relaciones de confianza con tus clientes y genera un impacto positivo en su experiencia.",
    105 => "La humildad te permite aprender y crecer. Reconoce tus errores, aprende de ellos y busca la manera de mejorar continuamente.",
    106 => "La innovación es la clave para destacarse en el mercado. Sé creativo, busca nuevas estrategias y soluciones que te hagan único.",
    107 => "La innovación es la clave para destacarse en el mercado. Sé creativo, busca nuevas soluciones y ofrece una experiencia única a tus clientes.",
    108 => "La organización te permite optimizar tu tiempo. Planifica tu agenda, establece prioridades y utiliza herramientas que te ayuden a ser más eficiente.",
    109 => "La paciencia es una virtud. No esperes resultados inmediatos, trabaja duro con perseverancia y disfruta del camino hacia el éxito.",
    110 => "La pasión por los autos es tu motor. Comparte tu conocimiento, transmite tu entusiasmo y contagia a tus clientes con tu pasión por el mundo automotriz.",
    111 => "La perseverancia es la clave para superar los obstáculos. No te rindas ante las dificultades, sigue adelante con determinación y alcanzarás tus objetivos.",
    112 => "La proactividad es tu mejor aliada. Anticípate a las necesidades de tus clientes, ofrece soluciones personalizadas y sorpréndelos con tu atención al detalle.",
    113 => "La puntualidad demuestra tu compromiso. Sé puntual en tus citas, entregas y comunicaciones, y demuestra que eres un profesional serio y confiable.",
    114 => "La responsabilidad te hace un profesional confiable. Cumple con tus promesas, entrega resultados y genera confianza en tus clientes.",
    115 => "La satisfacción de un cliente es la mejor recompensa. Enfócate en brindar una experiencia excepcional y disfruta del éxito que cosecharás.",
    116 => "La valentía te impulsa a tomar riesgos. Atrévete a salir de tu zona de confort, explora nuevas posibilidades y descubre tu verdadero potencial.",
    117 => "Las metas de ventas son esenciales para el éxito de cualquier empresa, ayudan a generar ingresos y a mantener la competitividad.",
    118 => "Las metas de ventas te ayudan a medir tu progreso y a identificar áreas de mejora. ",
    119 => "Las metas de ventas te dan un objetivo claro y te motivan a dar lo mejor de ti. ",
    120 => "Los desafíos son oportunidades para crecer y aprender. Superar obstáculos libera energía y te impulsa a seguir adelante con más fuerza y determinación.",
    121 => "Mantén una actitud de aprendizaje constante. El conocimiento es poder y te ayuda a tomar mejores decisiones. Aprende algo nuevo cada día y siente la satisfacción de crecer intelec",
    122 => "Mantén una actitud positiva, incluso en los momentos difíciles. El optimismo te ayudará a superar los obstáculos y alcanzar tus metas.",
    123 => "Mantente actualizado sobre las últimas tendencias del mercado. ",
    124 => "No hay edad para aprender, cada etapa de la vida ofrece oportunidades para crecer y desarrollar nuevas habilidades",
    125 => "No te aferres al pasado, el presente y el futuro son donde puedes crear nuevas oportunidades y construir un futuro mejor. ",
    126 => "No te rindas fácilmente, persevera y sigue adelante hasta alcanzar tus metas.",
    127 => "No tengas miedo a desafiar lo que sabes, el aprendizaje implica cuestionar el status quo y buscar nuevas ideas. ",
    128 => "No tengas miedo a lo desconocido, la aventura del cambio puede llevarte a descubrir cosas maravillosas. ",
    129 => "No tengas miedo de salir de tu zona de confort. Asume nuevos retos, aprende constantemente y expande tu potencial como vendedor.",
    130 => "Nos comprometemos a crear un ambiente de trabajo donde te sientas feliz y motivado. Sentirte bien en tu trabajo te permite disfrutar de lo que haces y alcanzar tus metas.",
    131 => "Nunca dejes de aprender. Mantente actualizado sobre las últimas tendencias del mercado, las características de los autos y las necesidades de tus clientes.",
    132 => "Nunca dejes de aprender. Manténte actualizado,",
    133 => "Ofrece un excelente servicio al cliente. ",
    134 => "Practica la gratitud. Agradecer las cosas buenas de tu vida te ayuda a enfocarte en lo positivo y a aumentar tu bienestar.",
    135 => "Practica la meditación o el mindfulness. Estas actividades te ayudan a conectar con tu interior y a aumentar tu bienestar general.",
    136 => "Pregúntate a ti mismo qué puedes hacer para mejorar tu rendimiento. ",
    137 => "Recuerda por qué empezaste. Recuerda la pasión que te llevó a las ventas, mantén viva la llama y nunca pierdas de vista tus objetivos.",
    138 => "Recuerda que el éxito no se logra de la noche a la mañana, se requiere esfuerzo, dedicación y perseverancia.",
    139 => "Resistirse al cambio solo genera frustración, la flexibilidad te permite navegar los cambios con mayor facilidad. ",
    140 => "Rodéate de belleza y armonía. La naturaleza, el arte y la música te ayudan a relajarte y a aumentar tu bienestar.",
    141 => "Rodéate de personas positivas y exitosas. Su energía y entusiasmo te contagiarán y te ayudarán a mantenerte motivado y lleno de alegría.",
    142 => "Rodéate de personas que te inspiren a aprender y que te motiven a seguir creciendo.",
    143 => "Sé flexible en tu forma de pensar, la rigidez solo te limita, la apertura te permite adaptarse a nuevas situaciones. ",
    144 => "Sé honesto contigo mismo y reconoce tus errores. ",
    145 => "Sé organizado y disciplinado en tu trabajo. ",
    146 => "Sé proactivo y busca nuevas oportunidades de negocio. ",
    147 => "Sé resiliente y aprende de tus errores. No te desanimes ante las dificultades, levántate con más fuerza y aprende de cada experiencia para mejorar.",
    148 => "Sé un embajador de ONE4CARS. Representa con orgullo nuestra marca, comparte nuestros valores y contribuye a construir una empresa aún más exitosa.",
    149 => "Sé un vendedor integral. Ofrece un servicio completo al cliente, desde la atención personalizada hasta el asesoramiento experto.",
    150 => "Sé un vendedor ONE4CARS integral. No solo vendas autos, ofrece una experiencia excepcional al cliente que lo haga sentir valorado y escuchado.",
    151 => "Sé un vendedor ONE4CARS memorable. Inspira a otros con tu ejemplo, comparte tu pasión por los autos y contribuye al éxito del equipo.",
    152 => "Sé un vendedor proactivo. Anticípate a las necesidades de tus clientes, ofrece soluciones personalizadas y sorpréndelos con tu atención al detalle.",
    153 => "Ser honesto contigo mismo durante la autoevaluación es fundamental para el crecimiento personal y profesional. ",
    154 => "Superar tus metas de ventas te permite ganar más dinero y alcanzar tus objetivos financieros. ",
    155 => "Te invitamos a ser parte de una comunidad comprometida con la excelencia. Ser parte de un equipo de alto rendimiento te llena de motivación y te impulsa a dar lo mejor de ti.",
    156 => "Te invitamos a ser parte de una empresa que se preocupa por el bienestar de sus empleados. Sentirte cuidado y valorado te da la tranquilidad para enfocar en tu trabajo.",
    157 => "Te ofrecemos un paquete de beneficios competitivo que te permite disfrutar de una buena calidad de vida. Sentirte seguro y respaldado te da la tranquilidad para enfocar en tu t",
    158 => "Tu capacidad para adaptarte a diferentes culturas y entornos es clave para el éxito. Ser adaptable y abierto a nuevas experiencias te permite desenvolverte con éxito en cualquier entorno.",
    159 => "Tu capacidad para adaptarte a los cambios es clave para el éxito. Ser flexible y resiliente te permite superar los desafíos y alcanzar tus metas.",
    160 => "Tu capacidad para comunicarte efectivamente es fundamental para el éxito. Ser capaz de transmitir tus ideas y conectar con otros te abre nuevas puertas y te permite alcanzar tus metas.",
    161 => "Tu capacidad para conectar con los clientes es invaluable. Desarrolla tu inteligencia emocional, crea relaciones duraderas y fideliza a tus clientes.",
    162 => "Tu capacidad para gestionar tu tiempo y organizar tu trabajo es fundamental para el éxito. Ser eficiente y organizado te permite aprovechar al máximo tu tiempo y alcanzar tus metas",
    163 => "Tu capacidad para motivar e inspirar a otros es fundamental para el éxito. Ser un líder positivo te permite crear un equipo de alto rendimiento y alcanzar grandes logros.",
    164 => "Tu capacidad para resolver problemas y tomar decisiones es clave para el éxito. Ser capaz de pensar estratégicamente y tomar decisiones acertadas te permite alcanzar tus objetivos",
    165 => "Tu dedicación y compromiso son la base del éxito. Esfuérzate por dar lo mejor de ti en cada interacción con tus clientes.",
    166 => "Tu energía y entusiasmo son contagiosos. Crea un ambiente positivo en tu trabajo, contagia tu pasión por los autos y motiva a tus compañeros.",
    167 => "Tu entusiasmo es contagioso, vendedor ONE4CARS. Inspira a tus clientes, contagia tu pasión por los autos y cierra cada venta con éxito.",
    168 => "Tu liderazgo y capacidad para inspirar a otros son valorados. Ser reconocido por tus habilidades te llena de orgullo y te motiva a seguir creciendo como profesional.",
    169 => "Tu opinión es importante para nosotros. Ser escuchado y valorado te hace sentir parte importante del equipo y te motiva a dar lo mejor de ti.",
    170 => "Tu pasión por los autos es tu motor. Comparte tu conocimiento, transmite tu entusiasmo y contagia a tus clientes con tu pasión por el mundo automotriz.",
    171 => "Tu pasión por los autos es tu motor. Enciende tu entusiasmo, comparte tu conocimiento y transmite tu pasión a tus clientes.",
    172 => "Tu pasión por los autos es un motor que te impulsa a seguir adelante. Sentirte conectado con tu trabajo te llena de energía y te motiva a dar lo mejor de ti.",
    173 => "Tu potencial es ilimitado, vendedor ONE4CARS. Atrévete a desafiar los límites, explora nuevas posibilidades y conquista cada meta que te propongas.",
    174 => "Tu potencial es ilimitado. Desarrolla tus habilidades, explora nuevas posibilidades y alcanza el éxito que siempre has deseado.",
    175 => "Tu sonrisa es tu mejor tarjeta de presentación. Mantén una actitud positiva, genera confianza y crea un ambiente agradable para tus clientes.",
    176 => "Tu talento y esfuerzo son reconocidos y valorados. Recibir feedback positivo te motiva a seguir creciendo y a dar lo mejor de ti.",
    177 => "Tu talento y tu esfuerzo son la fórmula perfecta para el éxito. Cree en ti mismo, trabaja duro y alcanzarás cada meta que te propongas.",
    178 => "Tu trabajo es importante para el éxito de nuestros clientes. Sentirte parte de algo que mejora la vida de otros te llena de satisfacción y te motiva a dar lo mejor de ti.",
    179 => "Tu trabajo es importante para el futuro de ONE4CARS. Sentirte parte de algo grande te llena de motivación y te impulsa a dar lo mejor de ti.",
    180 => "Tu trabajo tiene un impacto positivo en la vida de las personas. Ayudar a otros a cumplir sus sueños te llena de satisfacción y te motiva a seguir adelante.",
    181 => "Utiliza técnicas de afirmaciones positivas. Repite frases que te motiven y te hagan sentir bien contigo mismo. La motivación te ayudará a creer en ti mismo y a alcanzar tus metas",
    182 => "Vende con pasión, vende con integridad, vende con ONE4CARS.",
    183 => "Vender no es solo un trabajo, es una oportunidad para transformar vidas. Cada auto que vendes representa un nuevo comienzo para tu cliente.",
    184 => "Visualiza tu éxito en detalle. Cuanto más vívida sea tu visualización, mayor será la liberación de motivación en tu cerebro.",
    185 => "Visualízate alcanzando tus metas. Cierra los ojos e imagina el éxito que deseas obtener. Sentirás una oleada de motivación que te dará la energía para hacerlo realidad.",
);

$numero = rand(1, 185);

// Preparar consulta para las facturas del vendedor actual
$search_keyword = '';
if (!empty($_POST['search']['keyword'])) {
    $search_keyword = $_POST['search']['keyword'];
}
// MODIFICACIÓN CLAVE: Se agrega la condición AND anulado = 'NO'
// Filtra las facturas por el ID del vendedor, que no estén pagadas ('NO'), que no estén anuladas ('NO'),
// y excluye vendedores con IDs específicos (10, 20, 24, 48).
// Ordena por fecha de registro descendente y luego por ID de factura descendente.
$sql = 'SELECT * FROM tab_facturas WHERE (id_vendedor = "' . $id_vendedor . '" AND pagada="NO" AND anulado="NO"  and id_vendedor <> 20 and id_vendedor <> 24 and id_vendedor <> 48 ) ORDER BY fecha_reg DESC, id_factura DESC';

/* Pagination Code starts */
$per_page_html = '';
$page = 2;
$start = 0;
if (!empty($_POST["page"])) {
    $page = $_POST["page"];
    $start = ($page - 1) * NRO_REGISTROS;
}
$limit = " limit " . $start . "," . NRO_REGISTROS;
$pagination_statement = $pdo_conn->prepare($sql);
$pagination_statement->execute();

$row_count = $pagination_statement->rowCount();
if (!empty($row_count)) {
    $per_page_html .= "<div style='text-align:center;margin:20px 0px;'>";
    $page_count = ceil($row_count / NRO_REGISTROS);
    if ($page_count > 1) {
        for ($i = 1; $i <= $page_count; $i++) {
            if ($i == $page) {
                $per_page_html .= '<input type="submit" name="page" value="' . $i . '" class="btn-page current" />';
            } else {
                $per_page_html .= '<input type="submit" name="page" value="' . $i . '" class="btn-page" />';
            }
        }
    }
    $per_page_html .= "</div>";
}

$query = $sql . $limit;
$pdo_statement = $pdo_conn->prepare($query);
$pdo_statement->execute();
$resultados = $pdo_statement->fetchAll(PDO::FETCH_ASSOC); // Usar FETCH_ASSOC para que las claves sean nombres de columnas

// Actualizaciones de comisiones (fuera del bucle principal de display, por eficiencia)
// Estas consultas DEBERÍAN ejecutarse una vez por lógica de negocio, no en cada carga de página
// Podrías considerar mover esto a un script de CRON o un trigger de base de datos si las reglas son automáticas.
// Las mantengo aquí como en tu código original, pero es una consideración.
$sql3 = 'UPDATE tab_facturas a SET a.comision_cliente_nuevo = a.comision * 0.02 WHERE fecha_reg = (SELECT MIN(fecha_reg) FROM tab_facturas b WHERE a.id_cliente = b.id_cliente )';
$query3 = $pdo_conn->prepare($sql3);
$query3->execute();

$sql4 = 'UPDATE tab_facturas a SET a.comision_por_despacho = ROUND(a.total_desc*0.02, 2) WHERE zona = "LA GUAIRA" OR ZONA="HIGUEROTE"';
$query4 = $pdo_conn->prepare($sql4);
$query4->execute();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Facturas por Cobrar - <?php echo htmlspecialchars($nombre_vendedor_actual); ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" xintegrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.2/jquery-confirm.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.2/jquery-confirm.min.js"></script>

    <link rel="stylesheet" href="fonts/style.css">
    <link rel="shortcut icon" href="imagen/avatar.png" />

    <style type="text/css">
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f4f7f6;
            color: #333;
            margin: 0;
            padding: 0;
        }
        .container-content {
            max-width: 1200px; /* Aumentado para acomodar la tabla */
            margin: 20px auto;
            background-color: #ffffff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            text-align: center;
        }
        h1 {
            color: #2c3e50;
            margin-bottom: 25px;
            font-size: 2.2em;
        }
        .info-message {
            background-color: #d1ecf1;
            color: #0c5460;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #bee5eb;
            margin-bottom: 20px;
            font-size: 0.95em;
        }
        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #f5c6cb;
            margin-bottom: 20px;
            font-size: 0.95em;
        }
        /* Estilos para la tabla */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
            color: black;
            font-weight: bold;
        }
        .th_color {
            background-color: #f2f2f2;
        }
        .monto {
            text-align: right;
        }
        .table-row:nth-child(even) {
            background-color: #f9f9f9;
             text-align: center;
        }
        .table-row:hover {
            background-color: #f1f1f1;
        }

        /* --- Estilos del Header/Menú que proporcionaste --- */
        .navbar-brand .img-logo {
            height: 40px; /* Ajusta esto según el tamaño de tu logo */
            width: auto;
            margin-right: 10px;
        }
        .navbar {
            background-color: #fff; /* Fondo blanco para la barra de navegación */
            box-shadow: 0 2px 4px rgba(0,0,0,0.05); /* Sombra ligera */
            padding-top: 0.5rem;
            padding-bottom: 0.5rem;
        }
        .nav-link {
            color: #34495e !important; /* Color del texto de los enlaces */
            font-weight: 500;
            padding: 0.5rem 1rem;
            transition: color 0.3s ease;
        }
        .nav-link:hover {
            color: #007bff !important; /* Color al pasar el mouse */
        }

        .ecommerce-menu {
            display: flex;
            flex-wrap: wrap; /* Permite que los elementos se envuelvan en pantallas pequeñas */
            gap: 10px; /* Espacio entre los elementos del menú principal */
            margin: 15px auto 0; /* Centrar horizontalmente */
            padding: 10px 15px;
            background-color: #f8f9fa;
            border-bottom: 1px solid #ddd;
            width: fit-content; /* Ajusta el ancho al contenido */
            max-width: 98%; /* Para que no se desborde en pantallas pequeñas */
            border-radius: 5px; /* Optional: Add rounded corners to the menu bar */
            justify-content: center; /* Centra los botones en el menú */
        }

        .ecommerce-dropdown {
            position: relative;
        }

        /* --- Estilos de Botones Personalizados (Unidad de Color) --- */

        /* 1. Facturas / Ventas (Azul) - Base para Ventas y Facturación */
        .ecommerce-dropbtn-factura {
            background-color: #007bff; /* Azul primario (Factura) */
            color: #fff;
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.95em;
            transition: background-color 0.3s ease;
            white-space: nowrap;
        }
        .ecommerce-dropbtn-factura:hover {
            background-color: #0056b3; /* Azul oscuro */
        }

        /* 2. Pagos / Financieros (Verde) - Registros Financieros */
        .ecommerce-dropbtn-pago {
            background-color: #28a745; /* Verde de éxito (Pagos) */
            color: #fff;
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.95em;
            transition: background-color 0.3s ease;
            white-space: nowrap;
        }
        .ecommerce-dropbtn-pago:hover {
            background-color: #1e7e34; /* Verde oscuro */
        }

        /* 3. Web / Plataformas (Azul Claro) - Mensajes / Info */
        .ecommerce-dropbtn-web {
            background-color: #17a2b8; /* Azul claro / Cian (Mensajes) */
            color: #fff;
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.95em;
            transition: background-color 0.3s ease;
            white-space: nowrap;
        }
        .ecommerce-dropbtn-web:hover {
            background-color: #117a8b; /* Cian oscuro */
        }

        /* 4. Acciones / Gestión (Naranja) - Clientes, Productos, Almacén, etc. */
        .ecommerce-dropbtn-gestion {
            background-color: #ffc107; /* Naranja / Advertencia (Acciones) */
            color: #333; /* Dark text for contrast */
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.95em;
            transition: background-color 0.3s ease;
            white-space: nowrap;
        }
        .ecommerce-dropbtn-gestion:hover {
            background-color: #d39e00; /* Naranja oscuro */
            color: #333;
        }
        /* --- Fin Estilos de Botones Personalizados --- */

        .ecommerce-dropdown-content {
            display: none;
            position: absolute;
            background-color: #fff;
            min-width: 200px; /* Aumentado el ancho mínimo */
            box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2);
            z-index: 1000; /* Asegura que esté por encima de otros elementos */
            border: 1px solid #ccc;
            border-radius: 5px;
            padding: 5px 0;
            font-size: 0.9em;
            text-align: left; /* Alinea el texto a la izquierda en el dropdown */
        }

        .ecommerce-dropdown-content a {
            color: #333;
            padding: 10px 16px; /* Ajustado el padding */
            text-decoration: none;
            display: block;
            transition: background-color 0.3s ease;
        }

        .ecommerce-dropdown-content a:hover {
            background-color: #f1f1f1;
        }

        .ecommerce-dropdown:hover .ecommerce-dropdown-content {
            display: block;
        }

        .ecommerce-logout {
            margin-left: 15px; /* Add some space between the last dropdown and logout */
        }

        .ecommerce-logout a {
            display: inline-block;
            background-color: #dc3545; /* Danger red color */
            color: white;
            padding: 8px 12px;
            text-decoration: none;
            border-radius: 5px;
            font-size: 0.95em;
            transition: background-color 0.3s ease;
        }

        .ecommerce-logout a:hover {
            background-color: #c82333; /* Darker shade of red */
        }

        .text {
            font-weight: bold;
            color: green; /* Puedes ajustar el color */
        }

        /* Ocultar elementos para la impresión */
        @media print {
            .navbar, .ecommerce-menu, button, p.note, .info-message, .form-horizontal {
                display: none !important;
            }
        }
    </style>

    <script>
        function printe() {
            // Oculta los elementos de navegación y control
            document.getElementById("menu").style.display = 'none';
            document.getElementById("volver").style.display = 'none';
            document.getElementById("Imprimir").style.display = 'none';
            const ecommerceMenu = document.querySelector('.ecommerce-menu');
            if (ecommerceMenu) {
                ecommerceMenu.style.display = 'none';
            }
            const navbar = document.querySelector('.navbar');
            if (navbar) {
                navbar.style.display = 'none';
            }
            const printButton = document.querySelector('button'); // Ocultar el botón principal
            if (printButton) {
                printButton.style.display = 'none';
            }
            const note = document.querySelector('p.note'); // Ocultar la nota
            if (note) {
                note.style.display = 'none';
            }
            const infoMessage = document.querySelector('.info-message'); // Ocultar el mensaje de información
            if (infoMessage) {
                infoMessage.style.display = 'none';
            }

            // Imprime la página
            window.print();

            // Vuelve a mostrar los elementos después de imprimir
            document.getElementById("menu").style.display = 'inline';
            document.getElementById("volver").style.display = 'inline';
            document.getElementById("Imprimir").style.display = 'inline';
            if (ecommerceMenu) {
                ecommerceMenu.style.display = 'flex';
            }
            if (navbar) {
                navbar.style.display = 'block';
            }
            if (printButton) {
                printButton.style.display = 'block';
            }
            if (note) {
                note.style.display = 'block';
            }
            if (infoMessage) {
                infoMessage.style.display = 'block';
            }
        }

        // Anular factura (función existente en tu código)
        function Validar4(id_factura, nro_factura, id_vendedor) {
            $.confirm({
                title: 'Mensaje',
                content: '¿Confirma en anular <br/> la factura nro. ' + nro_factura + '?',
                animation: 'scale',
                closeAnimation: 'zoom',
                buttons: {
                    confirm: {
                        text: 'Si',
                        btnClass: 'btn-orange',
                        action: function() {
                            window.location.href = "anular_factura_validar.php?id_factura=" + id_factura + "&id_vendedor=" + id_vendedor;
                        }
                    },
                    cancelar: function() {
                        // Acción al cancelar
                    }
                }
            });
        }
    </script>
</head>
<body>

    <nav class="navbar navbar-expand-lg">
        <div class="container-fluid">
            <a class="navbar-brand" href="../panimport/buscar_clientes.php">
                <img src='../sevencorp/imagen/imgvenezon1.png' alt="SevenCorp Logo" class="img-logo">
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                    aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="panel.php" id="menu">Menu</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="panel.php" id="volver">Volver</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" onclick="printe()" id="Imprimir">Imprimir</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="ecommerce-menu">
        <div class="ecommerce-dropdown">
            <button class="ecommerce-dropbtn-factura">Ventas</button>
            <div class="ecommerce-dropdown-content">
                <a href="buscar_clientes.php">Ventas</a>
                <a href="facturas.php">Facturas</a>
                <a href="pedido_accion.php">Pedidos</a>
                <a href="devoluciones_sin_entregar.php">Devoluciones Pendientes</a>
                <a href="devoluciones_entregadas.php">Devoluciones Completadas</a>
                <a href="reporte_devoluciones_productos.php">Reporte Total Devoluciones</a>
                <a href="https://api.whatsapp.com/send?phone=<?php echo "584127021516" ;?> " target="_blank">WhatsApp</a>
            </div>
        </div>

        <div class="ecommerce-dropdown">
            <button class="ecommerce-dropbtn-gestion">Clientes</button>
            <div class="ecommerce-dropdown-content">
                <a href="buscar_clientes.php">Gestión de Clientes</a>
                <a href="dashboard_clientes.php">Dashboard Clientes</a>
                <a href="clientes_nuevos.php" >Nuevos Clientes</a>
                <a href="buscar_clientes_vendedores.php">Clientes con Facturas</a>
                <a href="encuesta.php" >Encuesta Clientes</a>
                <a href="https://www.notion.so/CRM-034c2cdf9b11407a9aa44c1fe005ea25" target="_blank">CRM Clientes</a>
            </div>
        </div>

        <div class="ecommerce-dropdown">
            <button class="ecommerce-dropbtn-gestion">Visitas Clientes</button>
            <div class="ecommerce-dropdown-content">
                <a href="reporte_clientes_por_visitar.php" >Clientes por Visitar (General)</a>
                <a href="reporte_clientes_por_visitar_por_zona.php" >Clientes por Visitar (Zona)</a>
                <a href="reporte_clientes_por_visitar_por_vendedor.php" >Clientes por Visitar (Vendedor)</a>
                <a href="calendario_visitas.php" >Visitas Realizadas</a>
                <a href="calendario_por_visitar.php" >Visitas Planificadas</a>
                <a href="calendario_por_visitar_todos.php" >Todos los Calendarios</a>
                <a href="buscar_zonas.php">Zonas de Clientes</a>
                <a href="clientes_historico_compras_por_zona.php" >Histórico Compras por Zona</a>
            </div>
        </div>

        <div class="ecommerce-dropdown">
            <button class="ecommerce-dropbtn-gestion">Productos</button>
            <div class="ecommerce-dropdown-content">
                <a href="productos.php">Gestión de Productos</a>
                <a href="dashboard_almacen.php">Dashboard Almacen</a>
                <a href="catalogos.php">Catálogo</a>
                <a href="modelos_toyota.php">Modelos Toyota</a>
                <a href="busqueda_modelos.php">Buscar Modelos</a>
                <a href="modelo_crear.php">Crear Modelo</a>
                <a href="buscar_modelos.php">Editar Modelo</a>
                <a href="estadistica_modelos.php">Estadísticas de Modelos</a>
                <a href="devoluciones.php">Devoluciones de Productos</a>
            </div>
        </div>

        <div class="ecommerce-dropdown">
            <button class="ecommerce-dropbtn-gestion">Listas de Precios</button>
            <div class="ecommerce-dropdown-content">
                <a href="elegir_precio_lista.php">Listas Generales</a>
                <a href="elegir_precio_lista_por_marca.php">Listas por Marca</a>
                <a href="lista_precios_detales_web.php">Listas Preimpresas</a>
                <a href="historia_dolar.php">Historial Dólar</a>
            </div>
        </div>

        <div class="ecommerce-dropdown">
            <button class="ecommerce-dropbtn-gestion">Almacén</button>
            <div class="ecommerce-dropdown-content">
                <a href="almacen.php">Gestión General</a>
                <a href="despacho.php" target="_blank">Despachos</a>
                <a href="reporte_pendientes_por_cliente.php?vendedor=<?php echo urlencode($_SESSION['usuario']); ?>" class="btn btn-outline-primary btn-sm"><i class="fas fa-chart-pie"></i> Productos por Despachar</a>
                <a href="pedidos_almacen.php" target="_blank">Pedidos al Almacén</a>
                <a href="reporte_fallas_oficina.php">Pedidos a Almacén (Fallas)</a>
            </div>
        </div>

        <div class="ecommerce-dropdown">
            <button class="ecommerce-dropbtn-gestion">Inventario</button>
            <div class="ecommerce-dropdown-content">
                <a href="inventario.php">Inventario Actual</a>
                <a href="toma_inventario.php">Toma de Inventario</a>
                <a href="reportes_inventario_vista.php">Reporte Inventario Oficina</a>
                <a href="reportes_inventario_vista_almacen.php">Reporte Inventario Almacén</a>
                <a href="reporte_inventario_existencias.php">Reporte de Existencias</a>
                <a href="reportes_inventario_sobre_existencia.php">Reporte Exceso Existencias</a>
            </div>
        </div>

        <div class="ecommerce-dropdown">
            <button class="ecommerce-dropbtn-gestion">Proveedores</button>
            <div class="ecommerce-dropdown-content">
                <a href="buscar_proveedores_todos.php">Buscar Proveedores</a>
                <a href="proveedores_crear.php">Agregar Proveedor</a>
                <a href="reporte_fallas_proveedores.php">Reporte Fallas a Fábrica</a>
                <a href="buscar_pedidos_fabricando_proveed_todos.php?vendedor=<?php echo $_SESSION['usuario'] ?>">Pedidos en Fabricación</a>
                <a href="pedido_transito_china.php">Pedidos en Tránsito China</a>
                <a href="buscar_proveedores_transferencias.php">Reporte Transferencias</a>
            </div>
        </div>

        <div class="ecommerce-dropdown">
            <button class="ecommerce-dropbtn-gestion">Compras</button>
            <div class="ecommerce-dropdown-content">
                <a href="buscar_proveedores_old.php">Nueva Cotización</a>
                <a href="buscar_pedidos_elegidos_cotizaciones_proveed.php">Cotizaciones Elegidas</a>
                <a href="comparacion_productos_elegidos_cotizaciones_proveed.php">Comparación de Productos</a>
                <a href="comparacion_cotizaciones_proveedores.php">Comparación de Cotizaciones</a>
                <a href="elegir_productos_proveedor.php">Productos Económicos</a>
                <a href="activar_transito.php">Activar Productos</a>
                <a href="fletes.php">Gestión de Fletes</a>
                <a href="compras_mercancia_por_producto.php"> Compras Mercancia</a>
                <a href="registrar_entradas.php"> Registrar Entradas</a>
            </div>
        </div>

        <div class="ecommerce-dropdown">
            <button class="ecommerce-dropbtn-web">Web / Plataformas</button>
            <div class="ecommerce-dropdown-content">
                <a href="https://www.one4cars.com/sevencorp" target="_blank">Ventas Web (SevenCorp)</a>
                <a href="https://www.one4cars.com/sevencorpweb" target="_blank">Gerencia Web</a>
                <a href="https://www.one4cars.com/mayoristas" target="_blank">Detalles (Mayoristas)</a>
                <a href="../ruta51/panel.php?usuario=RUTA51" target="_blank">Ruta 51 (Nuevo)</a>
                <a href="https://calendar.google.com/calendar/u/3/r" target="_blank">Calendario Google</a>
                <a href="retirar_pagos.php">Retirar Pagos (Vendedores)</a>
            </div>
        </div>

        <div class="ecommerce-dropdown">
            <button class="ecommerce-dropbtn-gestion">Vendedores</button>
            <div class="ecommerce-dropdown-content">
                <a href="buscar_vendedores.php">Gestión de Vendedores</a>
                <a href="abrir_reportes_vendedores.php" target="_blank">Estados de Cuenta</a>
                <a href="https://www.one4cars.com/sevencorp" target="_blank">Panel de Ventas Web</a>
                <a href="dashboard_vendedores.php">Dashboard Vendedores</a>
                <a href="retirar_pagos.php">Retiro de Pagos</a>
            </div>
        </div>

        <div class="ecommerce-dropdown">
            <button class="ecommerce-dropbtn-pago">Registros Financieros</button>
            <div class="ecommerce-dropdown-content">
                <center>
                    <a class="add" href="../consultapanimport/registrodineropanimport.php" target="_blank"><img width='50px' src="../panimport/imagen/panimport.png" alt="PanImport"></a>
                    <a class="add" href="../consultaweblocal2/registrodineroruta51.php" target="_blank" ><img width='50px' src="../panimport/imagen/ruta51.png" alt="Ruta 51"></a>
                    <a class="add" href="../consultaweblocal2/registrodinero.php" target="_blank"><img width='50px' height='5px' src="../sevencorp/imagen/imgSevenCorp1.png" alt="SevenCorp"></a>
                </center>
            </div>
        </div>

        <div class="ecommerce-logout">
            <a href="logout.php">Salir</a>
        </div>
    </div>

    <div class="container-content">
        <h1>Facturas por Cobrar de <?php echo htmlspecialchars($nombre_vendedor_actual); ?></h1>
        <p>Celular: <?php echo htmlspecialchars($celular_vendedor); ?></p>
        <p>Cédula: <?php echo htmlspecialchars($cedula_vendedor); ?></p>
        <p>Zona: <?php echo htmlspecialchars($zona_vendedor); ?></p>

        <p><b><font size="4px" face="Copperplate Gothic" align="justify"> <?php echo $vector[$numero]; ?></b></font></p>

        <table border="1">
            <thead>
                <tr class='th_color'>
                    <th class='table-header' style="vertical-align:middle" width='1%'><div style="text-align: center; color: black;"><FONT FACE="verdana" SIZE=3 COLOR="black">Nota</FONT></div></th>
                    <th class='table-header' style="vertical-align:middle" width='3%'><div style="text-align: center; color: black;"><FONT FACE="verdana" SIZE=3 COLOR="black" align="center">Cliente</FONT></div></th>
                    <th class='table-header' style="vertical-align:middle" width='3%'><div style="text-align: center; color: black;"><FONT FACE="verdana" SIZE=3 COLOR="black" align="center">Fecha</FONT></div></th>
                    <th class='table-header' style="vertical-align:middle" width='3%'><div style="text-align: center; color: black;"><FONT FACE="verdana" SIZE=3 COLOR="black" align="center">Abono Bolivares</FONT></div></th>
                    <th class='table-header' style="vertical-align:middle" width='3%'><div style="text-align: center; color: black;"><FONT FACE="verdana" SIZE=3 COLOR="black" align="center">Días</FONT></div></th>
                    <th class='table-header' style="vertical-align:middle" width='3%'><div style="text-align: center; color: black;"><FONT FACE="verdana" SIZE=3 COLOR="black" align="center">Pago en Bolivares BCV</FONT></div></th>
                    <th class='table-header' style="vertical-align:middle" width='3%'><div style="text-align: center; color: black;"><FONT FACE="verdana" SIZE=3 COLOR="black" align="center">Pago en Divisas</FONT></div></th>
                    <th class='table-header' style="vertical-align:middle" width='3%'><div style="text-align: center; color: black;"><FONT FACE="verdana" SIZE=3 COLOR="black" align="center">Abono Nota</FONT></div></th>
                    <th class='table-header' style="vertical-align:middle" width='3%'><div style="text-align: center; color: black;"><FONT FACE="verdana" SIZE=3 COLOR="black" align="center">Total.</FONT></div></th>
                    <?php if ($nombre_vendedor_actual !== 'MANUEL FERRAZ' && $nombre_vendedor_actual !== 'OFICINA') {?>
                        <th class='table-header' style="vertical-align:middle" width='3%'><div style="text-align: center; color: black;"><FONT FACE="verdana" SIZE=3 COLOR="black" align="center">Comision Vendedor.</FONT></div></th>
                    <?php } ?>
                </tr>
            </thead>
            <tbody id='table-body'>
                <?php
                $fechaActual = date('Y-m-d');
                $total_por_cobrar_con_atraso = 0;
                $total_comision = 0;
                $total_por_cobrar_original = 0; // Nuevo total para la columna "Total."

                if (!empty($resultados)) {
                    foreach ($resultados as $row) {
                        // Asegurarse de que las claves existan antes de usarlas y castear a float si es necesario
                        $total_factura = isset($row['total']) ? (float)$row['total'] : 0.00;
                        $abono_factura = isset($row['abono_factura']) ? (float)$row['abono_factura'] : 0.00;
                        $nombres_cliente = isset($row['nombres']) ? $row['nombres'] : '';
                        $comision_factura = isset($row['comision']) ? (float)$row['comision'] : 0.00;
                        $comision_por_despacho = isset($row['comision_por_despacho']) ? (float)$row['comision_por_despacho'] : 0.00;
                        $total_desc_row = isset($row['total_desc']) ? (float)$row['total_desc'] : 0.00;
                        $nro_factura_row = isset($row['nro_factura']) ? $row['nro_factura'] : '';
                        $fecha_reg_raw = isset($row['fecha_reg']) ? $row['fecha_reg'] : $fechaActual; // Fallback
                        $vendedor_row = isset($row['vendedor']) ? $row['vendedor'] : '';
                        $anulado_row = isset($row['anulado']) ? $row['anulado'] : ''; // CORRECTED LINE: Assign directly from $row['anulado']
                        $id_factura_row = isset($row['id_factura']) ? $row['id_factura'] : '';


                        $valores_fecha_reg = explode('-', $fecha_reg_raw);
                        $fecha_reg = $valores_fecha_reg[2] . "-" . $valores_fecha_reg[1] . "-" . $valores_fecha_reg[0];

                        $total_comision_linea = $comision_por_despacho + $comision_factura;
                        $fecha_inicio = '19-12-2023'; // Valor fijo, revisa si debe ser dinámico
                        $total_comision = $total_comision + $total_comision_linea;

                        $datetime1 = date_create($fecha_reg);
                        $datetime2 = date_create($fechaActual);
                        $contador = date_diff($datetime1, $datetime2);
                        $differenceFormat = '%a';
                        $año = date("y", strtotime($fecha_inicio)); // Año de la fecha fija, siempre 23

                        ?>
                        <tr class='table-row' align="center">
                            <td><?php echo htmlspecialchars($nro_factura_row); ?></td>
                            <td><?php echo htmlspecialchars($nombres_cliente); ?></td>
                            <td><?php echo htmlspecialchars($fecha_reg); ?></td>
                            <td align="center"><?php echo $row['abono_bolivares']; ?></td>

                            <?php if ($contador->format($differenceFormat) > '15') {?>
                                <td><div style="text-align: center; color: red;"><?php echo $contador->format($differenceFormat); ?></div></td>
                            <?php } else { ?>
                                <td><div style="text-align: center; color: black;"><?php echo $contador->format($differenceFormat); ?></div></td>
                            <?php } ?>

                            <td><div class="monto">
                                <?php
                                $pago_en_bolivares = 0;
                                if (isset($row['porcentaje']) && $row['porcentaje'] != 0) {
                                    $pago_en_bolivares = $total_factura / $row['porcentaje'];
                                }
                                echo number_format($pago_en_bolivares, 2, ',', '.');
                                ?>
                            </div></td>
                            <td><div class="monto">
                                <?php
                                $pago_en_divisas = $total_factura; // Valor por defecto
                                if (isset($row['abono_bolivares']) && $row['abono_bolivares'] == 'SI' && isset($row['porcentaje']) && $row['porcentaje'] != 0) {
                                    $pago_en_divisas = $total_factura / $row['porcentaje'];
                                }
                                echo number_format($pago_en_divisas, 2, ',', '.');
                                ?>
                            </div></td>
                            <td><div class="monto"><?php echo number_format($abono_factura, 2, ',', '.'); ?></div></td>
                            <?php if (isset($row['porcentaje']) && $row['abono_bolivares']=='SI') { ?>
                                <td><div class="monto"><?php echo number_format(($total_factura / $row['porcentaje']) - $abono_factura, 2, ',', '.'); ?></div></td>
                                <?php $total_por_cobrar_original += (($total_factura / $row['porcentaje']) - $abono_factura); ?>
                            <?php } else { ?>
                                <td><div class="monto"><?php echo number_format($total_factura - $abono_factura, 2, ',', '.'); ?></div></td>
                                <?php $total_por_cobrar_original += ($total_factura - $abono_factura); ?>
                            <?php } ?>

                            <?php if ($row['id_cliente']==10 ) { ?>
                         
                           <?php   } else { ?>
                                <td><div style="text-align: center; color: black;"><?php echo number_format($comision_factura, 2); ?></div></td>
                          <?php   }       ?>

                            <?php } // Fin del if para MANUEL FERRAZ / OFICINA ?>
                        </tr>
                        <?php
                    // Fin del foreach
                } else {
                    // Calculate total columns for the "No hay facturas" message
                    $total_header_columns = 8; // Nota, Cliente, Fecha, Abono Bolivares, Días, Pago en Bolivares, Pago en Divisas, Abono Nota, Total.
                    if ($nombre_vendedor_actual !== 'MANUEL FERRAZ' && $nombre_vendedor_actual !== 'OFICINA') {
                        $total_header_columns += 2; // Total sin Dcto, Comision Vendedor.
                    }
                    ?>
                    <tr class='table-row'>
                        <td colspan="<?php echo $total_header_columns; ?>" style="text-align: center; padding: 20px;">
                            <p>No hay facturas por cobrar para este vendedor.</p>
                        </td>
                    </tr>
                    <?php
                }
                ?>
            </tbody>
            <tfoot>
                <tr class='table-row'>
                    <?php
                    // Calculate colspan for "Total Por Cobrar" label dynamically
                    // It should span: Nota, Cliente, Fecha, Abono Bolivares, Días, Pago en Bolivares, Pago en Divisas
                    $colspan_for_total_label = 7;
                    ?>
                    <td colspan="<?php echo $colspan_for_total_label-1; ?>"><div style="text-align: right;"><FONT FACE="verdana" SIZE=3 COLOR="black">Total Por Cobrar:</FONT></div></td>
                    <td></td> <td><div class="monto"><FONT FACE="verdana" SIZE=3 COLOR="darkgreen"><?php echo number_format($total_por_cobrar_original, 2, ',', '.'); ?></FONT></div></td>
                    <?php if ($nombre_vendedor_actual !== 'MANUEL FERRAZ' && $nombre_vendedor_actual !== 'OFICINA') {?>
                        <td><div class="monto"><FONT FACE="verdana" SIZE=3 COLOR="darkgreen"><?php echo number_format($total_por_cobrar_con_atraso, 2, ',', '.'); ?></FONT></div></td>
                        <td><div class="monto"><FONT FACE="verdana" SIZE=3 COLOR="darkgreen"><?php echo number_format($total_comision, 2, ',', '.'); ?></FONT></div></td>
                    <?php } ?>
                </tr>
            </tfoot>
        </table>

        <?php
        // Mensajes de confirmación/éxito
        if (isset($_SESSION['factura_guardada']) && $_SESSION['factura_guardada'] == "si") {
            unset($_SESSION['factura_guardada']);
            unset($_SESSION['descuento']);
            echo "<script>
            $.confirm({
                title: 'Mensaje',
                content: '<span style=color:green>Datos guardado con éxito.</span>',
                autoClose: 'Cerrar|3000',
                buttons: { Cerrar: function () {} }
            });</script>";
        }

        if (isset($_SESSION['factura_anulada']) && $_SESSION['factura_anulada'] == "si") {
            unset($_SESSION['factura_anulada']);
            echo "<script>
            $.confirm({
                title: 'Mensaje',
                content: '<span style=color:green>Factura anulado con éxito.</span>',
                autoClose: 'Cerrar|3000',
                buttons: { Cerrar: function () {} }
            });</script>";
        }
        ?>

        <div class="productodato">
            <?php // echo "<b>Total Ganancia: </b>".number_format($total_ganacia,2,',','.'); ?>
        </div>
    </div> <br/>

    <div class="form-horizontal">
        <div class="form-group">
            <div class="usuario3">
                </div>
        </div> </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" xintegrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>