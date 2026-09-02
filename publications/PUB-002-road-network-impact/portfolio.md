---
title: "54.3% Más: Cuando la Distancia Real Duplica la Estimación Geodésica en Rutas de Última Milla"
type: "portfolio-article"
author: "Sistema"
date: "2026-06-22"
status: "published"
source_specs: ["SPEC-006", "SPEC-007"]
word_count: 0
target_audience: "non-technical"
---

## El problema de medir una ciudad con una regla

Imagina dos puntos sobre un mapa.

Están a 5 kilómetros de distancia.

Parece sencillo: para ir desde uno hasta el otro hay que recorrer 5 kilómetros.

Pero un vehículo no puede viajar siguiendo una línea dibujada sobre el mapa.

Tiene que seguir calles.

Y si hay un cerro, una bahía, un río, un puente o una carretera que obliga a dar un rodeo, esos 5 kilómetros pueden convertirse en muchos más.

Ese fue el siguiente problema que decidimos investigar en nuestro experimento de optimización de rutas de última milla en Valparaíso.

En la primera etapa habíamos utilizado distancias geográficas, es decir, la distancia entre dos coordenadas. Era una simplificación razonable para comenzar: permitía construir y evaluar el sistema rápidamente.

Pero una simplificación también puede esconder algo.

Así que decidimos comprobar cuánto.

## Dos formas de medir la misma ruta

Tomamos el mismo escenario utilizado en el experimento anterior:

* 150 entregas.
* 5 rutas.
* Las mismas ubicaciones.
* Las mismas asignaciones.
* Los mismos parámetros.

Y ejecutamos nuevamente las evaluaciones.

Esta vez incorporamos la red vial real de la ciudad mediante OpenStreetMap y OSRM.

En términos simples, el sistema dejó de preguntar:

> "¿Qué tan lejos están estos dos puntos?"

y comenzó a preguntar:

> "¿Qué distancia debe recorrer realmente un vehículo para ir de uno al otro?"

Ese pequeño cambio produjo una diferencia bastante grande.

**Con distancia geográfica: 339 km.**

**Con distancia vial: 523 km.**

La diferencia fue de **184 kilómetros, un 54,3% más**.

No cambiamos las entregas ni las rutas. Cambiamos únicamente la forma de medir la distancia.

Y eso hizo que apareciera algo que el primer modelo no podía mostrar.

## Una ruta que prácticamente duplicó su distancia

Cuando miramos el resultado global, el 54,3% ya era interesante.

Pero al separar las rutas apareció algo mucho más revelador.

| Ruta | En línea recta | Por carretera |
| ---- | -------------: | ------------: |
| A    |          38 km |         54 km |
| B    |          91 km |        126 km |
| C    |         107 km |        176 km |
| D    |          36 km |     **73 km** |
| E    |          66 km |         94 km |

La Ruta D pasó de 36 a 73 kilómetros.

Prácticamente el doble.

La razón no estaba en el algoritmo de optimización.

Estaba en la geografía.

Una distancia calculada sobre el mapa puede atravesar directamente una zona que un vehículo no puede atravesar de esa manera. En una ciudad con una geografía tan particular como Valparaíso, la diferencia puede ser enorme.

Y ese fue uno de los aprendizajes más importantes de esta etapa:

**la distancia no se comporta de la misma manera en toda la ciudad.**

Una ruta puede tener un incremento moderado, mientras otra puede enfrentar un desvío mucho mayor.

Por eso tampoco basta con decir:

> "Las distancias reales son aproximadamente un 50% mayores."

Ese promedio describe el conjunto, pero no necesariamente describe una ruta concreta.

## La geografía también es una variable

Para estudiar esta diferencia de manera sistemática construimos una métrica que denominamos **Territorial Distortion Index (TDI)**.

La idea es sencilla: comparar cuánto crece una ruta cuando dejamos de medirla en línea recta y comenzamos a medirla siguiendo las calles.

No necesitamos entrar aquí en todos los detalles matemáticos.

Lo importante es lo que nos permitió observar.

Las cinco rutas estudiadas presentaron algún grado de distorsión entre ambas formas de medición.

Eso significa que el problema no estaba concentrado exclusivamente en una ruta.

La red vial y la geografía de Valparaíso estaban afectando de manera diferente a todo el conjunto.

Y esto plantea una cuestión importante para cualquier sistema de planificación:

**¿qué ocurre si optimizamos muy bien una ruta utilizando una medida que representa mal la realidad?**

Podemos obtener una solución matemáticamente excelente para un problema que no representa completamente la operación.

## Una buena noticia: no tuvimos que tirar el trabajo anterior

Había otra cosa que queríamos comprobar.

Si cambiábamos la forma de calcular las distancias, ¿desaparecerían los problemas que habíamos encontrado en la primera etapa?

La respuesta fue interesante: **no**.

Los patrones cualitativos que habíamos observado anteriormente —como diferencias en el balance entre rutas y otras anomalías de distribución— continuaron apareciendo.

Eso nos permitió separar dos cosas.

Por una parte, había problemas que realmente estaban presentes en la organización de las rutas.

Por otra, el modelo geográfico que utilizábamos estaba haciendo que la magnitud del esfuerzo necesario pareciera menor de lo que era.

En otras palabras, el primer experimento no estaba completamente equivocado.

Pero tampoco estaba contando toda la historia.

## Más realismo también tiene un costo

La nueva representación tenía una ventaja evidente: se acercaba mucho más a la realidad de una operación de transporte.

Pero apareció otro problema.

Calcular distancias sobre una red vial es considerablemente más costoso que calcular la distancia entre dos coordenadas.

En nuestras pruebas, una evaluación que con el modelo geodésico podía realizarse en una fracción de segundo pasó a tardar del orden de decenas de segundos utilizando la red vial.

Eso es importante porque en un sistema real no solamente queremos resultados correctos.

También necesitamos que puedan obtenerse en un tiempo razonable.

Así apareció otro equilibrio dentro del proyecto:

**precisión versus costo computacional.**

Para explorar rápidamente una idea, la distancia geográfica sigue siendo extremadamente útil.

Para evaluar el esfuerzo operacional de una ruta real, la distancia vial es mucho más representativa.

La solución no era simplemente declarar un modelo "bueno" y otro "malo".

Era entender **cuándo utilizar cada uno**.

## La lección más importante

Esta etapa del proyecto cambió una cosa fundamental en nuestra forma de trabajar.

Inicialmente estábamos pensando en cómo optimizar las rutas.

Después tuvimos que detenernos y preguntarnos algo más básico:

**¿Estamos midiendo correctamente aquello que queremos optimizar?**

La diferencia entre 339 y 523 kilómetros no apareció porque hubiéramos encontrado un algoritmo de optimización mejor.

Apareció porque cambiamos la representación del problema.

Y eso puede ser una lección mucho más general para el desarrollo de software y los sistemas basados en datos:

**antes de optimizar una solución, hay que asegurarse de que el modelo representa razonablemente bien el problema.**

## ¿Y ahora qué?

Hasta aquí podíamos demostrar la diferencia con números.

Pero había una nueva oportunidad.

Si la distancia geográfica y la distancia vial producen resultados tan diferentes, ¿por qué no mostrarlos directamente?

En la siguiente etapa comenzamos a trabajar en una visualización que permitiera observar ambas rutas sobre el mapa y detectar rápidamente dónde aparecían las mayores diferencias.

Porque una tabla puede decirnos que una ruta recorrió 73 kilómetros en vez de 36.

Pero un mapa puede mostrarnos **por qué**.
