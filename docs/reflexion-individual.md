# Reflexión individual · Cómo respaldar cada afirmación en PREVERIX

Al diseñar PREVERIX decidí comprobar la fuente tanto en PHP como en MySQL. La razón se entiende con un ejemplo. Si alguien registra que una persona ocupa la jefatura de Compras y deja la fuente en blanco, necesita saber por qué se rechazó el registro y qué debe completar. La validación en PHP permite darle esa explicación y guardar el motivo del rechazo.

El formulario era solo una de las vías de entrada. También podían llegar datos desde el extractor o mediante una consulta SQL. Por eso, como dejé documentado en la [decisión ADR-001](adr/ADR-001-donde-se-hace-cumplir-INV-1.md), hice obligatorio el identificador de la fuente y lo vinculé mediante una clave foránea a la tabla de fuentes.

Esta decisión también influye en el plan R01. Al revisar una recomendación puedo volver al documento original y distinguir dos cosas que es fácil confundir. Una publicación puede demostrar que existe la jefatura de Compras y aun así dejar abierta la pregunta de quién la ocupa hoy.

Si volviera a desarrollar el proyecto, prepararía desde el inicio pruebas para cada vía de registro. Usaría el mismo caso sin fuente en el formulario, el extractor y la base. Así podría detectar antes si algún cambio permite guardar datos incompletos o deja al usuario sin una explicación.
