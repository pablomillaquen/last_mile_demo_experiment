---
title: "Resumen Ejecutivo — Impacto de Red Vial en la Estimación de Distancias de Última Milla"
type: "executive-summary"
author: "Sistema"
date: "2026-06-22"
status: "published"
source_specs: ["SPEC-006", "SPEC-007"]
word_count: 0
target_audience: "executive"
---

## Objetivo

La segunda etapa del experimento de última milla buscó comprobar qué cambia cuando las rutas dejan de evaluarse utilizando únicamente la distancia geográfica entre puntos y comienzan a medirse sobre la red vial real.

La pregunta era simple:

**¿Cuánto puede diferir una distancia calculada sobre el mapa de la distancia que realmente debe recorrer un vehículo?**

## Qué hicimos

Se incorporó una red vial basada en OpenStreetMap y un motor de cálculo de rutas (OSRM) al sistema experimental.

Luego se volvieron a evaluar las mismas entregas y rutas utilizadas en el escenario anterior, manteniendo las condiciones del experimento y modificando únicamente el modelo de distancia.

Esto permitió comparar directamente ambos enfoques.

## Resultados principales

El cambio produjo una diferencia significativa:

* **339 km** utilizando distancia geográfica.
* **523 km** utilizando distancia vial.
* **184 km de diferencia**, equivalente a un **54,3% más**.

La diferencia tampoco fue uniforme entre las rutas.

El incremento observado estuvo entre **1,38× y 2,00×**. La Ruta D fue el caso más extremo, pasando de **36 km a 73 km** cuando se consideró la red vial.

Esto permitió comprobar que un único factor de corrección no representa adecuadamente todas las rutas: el efecto depende de la geografía específica de cada recorrido.

## Qué aprendimos

El experimento produjo tres conclusiones principales.

**1. La representación del problema importa.**

Una distancia geográfica es útil para construir rápidamente un modelo, pero no representa necesariamente el recorrido que debe realizar un vehículo.

**2. El efecto de la geografía no es uniforme.**

La diferencia entre ambas mediciones cambia según la ubicación y las características de cada ruta. En una ciudad con una geografía compleja como Valparaíso, esta diferencia puede ser especialmente relevante.

**3. Los hallazgos anteriores fueron robustos.**

Los principales patrones cualitativos observados en la etapa anterior continuaron apareciendo al utilizar distancia vial. El cambio de modelo modificó principalmente la magnitud del esfuerzo estimado, no la existencia de los problemas identificados.

## Un segundo aprendizaje: precisión y rendimiento

El modelo vial aporta una representación más cercana a la operación real, pero tiene un costo computacional considerablemente mayor.

Por ello, el experimento no terminó concluyendo que un modelo debía reemplazar completamente al otro.

En cambio, permitió identificar dos usos diferentes:

* **Distancia geográfica:** adecuada para exploración, prototipado y evaluaciones rápidas.
* **Distancia vial:** preferible cuando se necesita estimar el esfuerzo operacional de una ruta real.

Esta distinción será importante para las siguientes etapas del sistema.

## Próximo paso

La siguiente fase del proyecto busca trasladar estos resultados desde las tablas hacia una representación visual.

La idea es poder observar, sobre el mapa, la diferencia entre la ruta que parece corta cuando medimos entre puntos y la ruta que realmente debe recorrer un vehículo.

El objetivo ya no es solamente obtener un número.

Es poder **ver dónde y por qué aparece la diferencia**.
