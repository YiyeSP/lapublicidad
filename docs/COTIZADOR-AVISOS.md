# Cotizador de avisos luminosos y letras 3D — propuesta v1

**Proyecto:** tema WordPress `lapublicidad`  
**Rama de trabajo:** `feature/cotizador-avisos`  
**Fecha:** 3 de diciembre de 2026  
**Estado:** **aprobado**. La propuesta se aprobó con un cambio en el mínimo facturable (0,5 m²). Ya se puede implementar.  
**Autor:** Ramiro Solarte Pérez (YiyeSP)

> **Decisiones aprobadas el 3 de diciembre de 2026**
>
> - El desplegable de modalidades **reemplaza** la rejilla de botones. Todos los productos siguen disponibles.
> - Se **reutilizan** las claves `cajaluminosa` y `letras3d`. No se crean productos duplicados.
> - Diseño gráfico e instalación aparecen como **líneas informativas** en el resumen. No suman automáticamente.
> - Se aprueban los supuestos **a a m**, con un solo cambio: el **mínimo facturable es 0,5 m²**, no 1 m².
> - El mínimo de 0,5 m² se aplica a la base y a los cobros por m² (laminado y banner). No aplica al doble cara fijo.

> Este documento es el primer entregable. Sirve para que apruebes el modelo de datos, el orden de cálculo, los supuestos y los casos de prueba antes de tocar PHP, JavaScript, CSS o la base de datos.
>
> Si algo no te gusta, se cambia aquí primero. Es más barato corregir un documento que corregir código y precios ya guardados.

---

## 1. Resumen para aprobar rápido

1. **No se borra ningún producto.** Se conservan pendón, pasacalle, vinilo, stickers, neón, marco metálico y vallas. Los nuevos cálculos se activan para las claves que ya existen: `cajaluminosa` y `letras3d`.
2. **Se crea una configuración nueva y versionada** (`lp_cotizador_avisos`, versión 1) para las dos modalidades nuevas. La tabla actual de precios (`lp_precios`) sigue mandando en los productos viejos.
3. **El orden del desplegable** sale de esa configuración: cajas de luz, pendones, pasacalles, letras acrílico, vinilo y, al final, los demás productos.
4. **Los precios que no has definido quedan en modo `pendiente`.** Nunca se inventa un valor. Si el cliente elige una opción pendiente, el total dice “Requiere cotización con un asesor” y no muestra una cifra falsa.
5. **El cálculo real vive en PHP** (`lp_calcular`). JavaScript hace el mismo cálculo solo para mostrar el precio en vivo. Al guardar, el servidor vuelve a calcular y guarda el desglose completo en una columna nueva `detalle` de `wp_lp_cotizaciones`.

**Lo que necesito de ti:** responder las preguntas de la sección 9 (sobre todo los supuestos a, b, c, d y e). Con esas respuestas empiezo a programar por pasos pequeños.

---

## 2. Qué cambia y qué no cambia

### 2.1. Cambia

- El selector de producto se convierte en un **desplegable nativo ordenado** (`<select>`), accesible con teclado y adaptado a celular.
- Aparecen campos nuevos según la modalidad:
  - **Cajas de luz / avisos luminosos:** estructura, cara, iluminación, forma y aviso doble cara.
  - **Letras acrílico volumétricas:** estructura, frontal, canto, cantidad de letras, alto de las letras y aviso doble cara.
- El resumen lateral muestra **cada cargo por separado**: base, doble cara, laminado, banner, caja acrílica, alucobond, etc.
- El PDF y el mensaje de WhatsApp incluyen el desglose y el aviso obligatorio.
- En **LA PUBLICIDAD → Precios** aparece una segunda sección para editar la configuración nueva en JSON, con validación antes de guardar.
- En **LA PUBLICIDAD → Cotizaciones** se puede ver el desglose guardado.
- En la tabla `wp_lp_cotizaciones` se agrega la columna `detalle` (texto largo con JSON).

### 2.2. No cambia

- Los productos que ya existen y sus precios actuales.
- El descuento web del 10 %.
- La validación de nombre, WhatsApp, correo, documento, ciudad y consentimiento.
- El PDF y el flujo de WhatsApp, salvo los textos nuevos.
- Los totales de control actuales: pendón 80×200 = **$56.000**, vinilo 100×100 ×4 con laminado = **$244.000**, pasacalle 500×100 con refuerzo = **$187.000**.
- La identidad visual: fondo oscuro `#03041F` / `#070836`, verde `#A0F900`, blanco `#FFFFFF`, gris `#B8C1C8`, fuentes Outfit e Inter.

---

## 3. Cómo se guardan los datos

### 3.1. Dos cajones, no uno

Para no romper lo que ya funciona, propongo **dos fuentes de datos**:

| Cajón | Dónde vive | Para qué sirve |
|---|---|---|
| Precios actuales | Opción `lp_precios` (la que ya existe) | Pendón, pasacalle, vinilo, stickers, neón, marco metálico y vallas. |
| Configuración nueva | Opción `lp_cotizador_avisos` (nueva) | Orden del desplegable, grupos, opciones, precios base y textos de cajas de luz y letras 3D. |

**¿Por qué no meter todo en `lp_precios`?**  
Porque `lp_precios` ya tiene datos guardados en tu WordPress y una validación distinta. Si le cambiamos la forma de golpe, se pueden perder precios o romper cotizaciones viejas. La configuración nueva es un cajón aparte, versionado y validado. Los productos viejos siguen leyendo su cajón de siempre.

Las claves `cajaluminosa` y `letras3d` se **reutilizan**. No se crean productos duplicados y las cotizaciones viejas conservan su clave. La configuración nueva dice que esas dos claves usan un motor de cálculo avanzado.

### 3.2. Forma general de la configuración

```text
lp_cotizador_avisos
├── version           → número de versión del esquema (hoy: 1)
├── esquema           → nombre interno: "lp-cotizador-avisos"
├── moneda            → "COP"
├── vigencia          → año que se muestra al cliente
├── redondeo          → cómo se redondean los pesos
├── modalidades[]     → orden, etiqueta y motor de cada producto
├── grupos[]          → secciones de campos (estructura, cara, iluminación…)
├── opciones[]        → cada opción con su modo de cobro y su valor
└── textos{}          → mensajes editables (aviso obligatorio, diseño, instalación, pendiente…)
```

### 3.3. Ejemplo completo del JSON

Este es el JSON inicial propuesto. Se puede editar desde el panel. Los valores `null` significan “todavía no hay precio definido” y van acompañados de `"estado": "pendiente"`.

```json
{
  "version": 1,
  "esquema": "lp-cotizador-avisos",
  "moneda": "COP",
  "vigencia": "2026",
  "redondeo": "peso_por_linea",
  "modalidades": [
    {
      "id": "cajaluminosa",
      "etiqueta": "Cajas de luz / avisos luminosos",
      "motor": "cajas_luz",
      "orden": 1,
      "limites_cm": [40, 300],
      "base": {
        "modo_cobro": "por_m2",
        "valor": 390000,
        "minimo_facturable_m2": 0.5,
        "incluye": "100×100 cm, marco en tubo cuadrado, panaflex sin laminar, tubo LED, una cara"
      }
    },
    {
      "id": "pendon",
      "etiqueta": "Pendones",
      "motor": "existente",
      "orden": 2
    },
    {
      "id": "pasacalle",
      "etiqueta": "Pasacalles",
      "motor": "existente",
      "orden": 3
    },
    {
      "id": "letras3d",
      "etiqueta": "Letras acrílico (volumétricas)",
      "motor": "letras_3d",
      "orden": 4,
      "limites_cm": [20, 300],
      "campos": [
        {
          "id": "cantidad_letras",
          "etiqueta": "Cantidad de letras",
          "tipo": "numero",
          "min": 1,
          "max": 100,
          "paso": 1,
          "valor_inicial": 4
        },
        {
          "id": "alto_letras_cm",
          "etiqueta": "Alto de las letras (cm)",
          "tipo": "numero",
          "min": 10,
          "max": 300,
          "paso": 1,
          "valor_inicial": 20
        }
      ],
      "base": {
        "modo_cobro": "por_letra",
        "escalones": [
          { "hasta_cm": 10, "valor": null, "estado": "pendiente" },
          { "hasta_cm": 15, "valor": null, "estado": "pendiente" },
          { "hasta_cm": 20, "valor": 125000, "estado": "definido" },
          { "hasta_cm": 30, "valor": null, "estado": "pendiente" },
          { "hasta_cm": 40, "valor": null, "estado": "pendiente" }
        ]
      }
    },
    {
      "id": "vinilo",
      "etiqueta": "Impresión en vinilo adhesivo",
      "motor": "existente",
      "orden": 5,
      "nota": "El laminado se elige en una lista de tres opciones: sin laminar, mate o brillante."
    },
    {
      "id": "neon",
      "etiqueta": "Aviso LED neón",
      "motor": "existente",
      "orden": 6
    },
    {
      "id": "stickers",
      "etiqueta": "Stickers troquelados",
      "motor": "existente",
      "orden": 7
    },
    {
      "id": "marco_metalico",
      "etiqueta": "Aviso con marco metálico",
      "motor": "existente",
      "orden": 8
    },
    {
      "id": "valla_lona",
      "etiqueta": "Valla publicitaria en lona",
      "motor": "existente",
      "orden": 9
    },
    {
      "id": "valla_lamina",
      "etiqueta": "Valla publicitaria en lámina",
      "motor": "existente",
      "orden": 10
    }
  ],
  "grupos": [
    {
      "id": "estructura_caja",
      "etiqueta": "Estructura / base de respaldo",
      "modalidades": ["cajaluminosa"],
      "seleccion": "unica",
      "orden": 1
    },
    {
      "id": "caras_caja",
      "etiqueta": "Material de la cara",
      "modalidades": ["cajaluminosa"],
      "seleccion": "unica",
      "orden": 2
    },
    {
      "id": "iluminacion_caja",
      "etiqueta": "Sistema de iluminación",
      "modalidades": ["cajaluminosa"],
      "seleccion": "unica",
      "orden": 3
    },
    {
      "id": "forma_caja",
      "etiqueta": "Forma del aviso",
      "modalidades": ["cajaluminosa"],
      "seleccion": "unica",
      "orden": 4
    },
    {
      "id": "doble_cara",
      "etiqueta": "Aviso doble cara",
      "modalidades": ["cajaluminosa", "letras3d"],
      "seleccion": "interruptor",
      "orden": 5
    },
    {
      "id": "estructura_letras",
      "etiqueta": "Estructura / base de respaldo",
      "modalidades": ["letras3d"],
      "seleccion": "unica",
      "orden": 1
    },
    {
      "id": "frontal_letras",
      "etiqueta": "Material frontal",
      "modalidades": ["letras3d"],
      "seleccion": "unica",
      "orden": 2
    },
    {
      "id": "canto_letras",
      "etiqueta": "Canto o altura de la letra",
      "modalidades": ["letras3d"],
      "seleccion": "unica",
      "orden": 3
    },
    {
      "id": "detalles_letras",
      "etiqueta": "Detalles de letras 3D",
      "modalidades": ["letras3d"],
      "seleccion": "campos",
      "campos": ["cantidad_letras", "alto_letras_cm"],
      "orden": 4
    }
  ],
  "opciones": [
    {
      "id": "marco_tubo_cuadrado",
      "etiqueta": "Marco (bastidor) en tubo de hierro / tubo cuadrado",
      "grupo": "estructura_caja",
      "modo_cobro": "incluido",
      "valor": 0,
      "aplica_a": ["cajaluminosa"],
      "por_defecto": true,
      "visible_si": { "campo": "modalidad", "en": ["cajaluminosa"] }
    },
    {
      "id": "caja_metalica",
      "etiqueta": "Caja metálica (perfiles de hierro)",
      "grupo": "estructura_caja",
      "modo_cobro": "pendiente",
      "valor": null,
      "aplica_a": ["cajaluminosa"]
    },
    {
      "id": "caja_acrilica_caja",
      "etiqueta": "Caja 100 % acrílica",
      "grupo": "estructura_caja",
      "modo_cobro": "pendiente",
      "valor": null,
      "aplica_a": ["cajaluminosa"]
    },
    {
      "id": "alucobond_caja",
      "etiqueta": "Fondo de alucobond",
      "grupo": "estructura_caja",
      "modo_cobro": "pendiente",
      "valor": null,
      "aplica_a": ["cajaluminosa"]
    },
    {
      "id": "sin_base_caja",
      "etiqueta": "Sin base (directo a la fachada)",
      "grupo": "estructura_caja",
      "modo_cobro": "pendiente",
      "valor": null,
      "aplica_a": ["cajaluminosa"]
    },
    {
      "id": "panaflex_sin_laminar",
      "etiqueta": "Panaflex sin laminar",
      "grupo": "caras_caja",
      "modo_cobro": "incluido",
      "valor": 0,
      "aplica_a": ["cajaluminosa"],
      "por_defecto": true
    },
    {
      "id": "panaflex_laminado",
      "etiqueta": "Panaflex + laminado",
      "grupo": "caras_caja",
      "modo_cobro": "por_m2",
      "valor": 30000,
      "por_cara": true,
      "aplica_a": ["cajaluminosa"]
    },
    {
      "id": "banner_sin_laminar",
      "etiqueta": "Banner 13 oz sin laminar",
      "grupo": "caras_caja",
      "modo_cobro": "por_m2",
      "valor": -10000,
      "por_cara": true,
      "aplica_a": ["cajaluminosa"]
    },
    {
      "id": "banner_laminado",
      "etiqueta": "Banner 13 oz laminado",
      "grupo": "caras_caja",
      "modo_cobro": "por_m2",
      "valor": 20000,
      "por_cara": true,
      "aplica_a": ["cajaluminosa"]
    },
    {
      "id": "acrilico_2d",
      "etiqueta": "Acrílico base letras 2D",
      "grupo": "caras_caja",
      "modo_cobro": "pendiente",
      "valor": null,
      "aplica_a": ["cajaluminosa"]
    },
    {
      "id": "acrilico_3d",
      "etiqueta": "Acrílico base letras 3D",
      "grupo": "caras_caja",
      "modo_cobro": "pendiente",
      "valor": null,
      "aplica_a": ["cajaluminosa"]
    },
    {
      "id": "tubo_led",
      "etiqueta": "Tubo LED",
      "grupo": "iluminacion_caja",
      "modo_cobro": "incluido",
      "valor": 0,
      "aplica_a": ["cajaluminosa"],
      "por_defecto": true
    },
    {
      "id": "led_directo",
      "etiqueta": "LED de un color de alta intensidad (luz directa)",
      "grupo": "iluminacion_caja",
      "modo_cobro": "pendiente",
      "valor": null,
      "aplica_a": ["cajaluminosa"]
    },
    {
      "id": "luz_halo",
      "etiqueta": "Luz indirecta efecto halo",
      "grupo": "iluminacion_caja",
      "modo_cobro": "pendiente",
      "valor": null,
      "aplica_a": ["cajaluminosa"]
    },
    {
      "id": "rgb",
      "etiqueta": "RGB multicolor",
      "grupo": "iluminacion_caja",
      "modo_cobro": "pendiente",
      "valor": null,
      "aplica_a": ["cajaluminosa"]
    },
    {
      "id": "neon_flex",
      "etiqueta": "Cinta LED neón flex",
      "grupo": "iluminacion_caja",
      "modo_cobro": "pendiente",
      "valor": null,
      "aplica_a": ["cajaluminosa"]
    },
    {
      "id": "sin_iluminacion_caja",
      "etiqueta": "Sin iluminación",
      "grupo": "iluminacion_caja",
      "modo_cobro": "pendiente",
      "valor": null,
      "aplica_a": ["cajaluminosa"]
    },
    {
      "id": "forma_rectangular",
      "etiqueta": "Cuadrado / rectangular",
      "grupo": "forma_caja",
      "modo_cobro": "incluido",
      "valor": 0,
      "aplica_a": ["cajaluminosa"],
      "por_defecto": true
    },
    {
      "id": "forma_circular",
      "etiqueta": "Circular",
      "grupo": "forma_caja",
      "modo_cobro": "pendiente",
      "valor": null,
      "aplica_a": ["cajaluminosa"]
    },
    {
      "id": "doble_cara_caja",
      "etiqueta": "Aviso doble cara",
      "grupo": "doble_cara",
      "modo_cobro": "fijo",
      "valor": 60000,
      "aplica_a": ["cajaluminosa"],
      "visible_si": { "campo": "modalidad", "en": ["cajaluminosa"] },
      "pendiente_si": {
        "campo": "caras_caja",
        "en": ["banner_sin_laminar", "banner_laminado"]
      },
      "nota": "Valor definido para panaflex. Si la cara es banner, queda pendiente hasta confirmar."
    },
    {
      "id": "doble_cara_letras",
      "etiqueta": "Aviso doble cara",
      "grupo": "doble_cara",
      "modo_cobro": "multiplicador",
      "valor": 1.7,
      "aplica_a": ["letras3d"],
      "visible_si": { "campo": "modalidad", "en": ["letras3d"] }
    },
    {
      "id": "bastidor_letras",
      "etiqueta": "Bastidor metálico",
      "grupo": "estructura_letras",
      "modo_cobro": "incluido",
      "valor": 0,
      "aplica_a": ["letras3d"],
      "por_defecto": true
    },
    {
      "id": "caja_acrilica_letras",
      "etiqueta": "Caja 100 % acrílica",
      "grupo": "estructura_letras",
      "modo_cobro": "fijo",
      "valor": 200000,
      "aplica_a": ["letras3d"]
    },
    {
      "id": "alucobond_letras",
      "etiqueta": "Fondo de alucobond",
      "grupo": "estructura_letras",
      "modo_cobro": "fijo",
      "valor": 200000,
      "aplica_a": ["letras3d"]
    },
    {
      "id": "sin_base_letras",
      "etiqueta": "Sin base (directo a la fachada)",
      "grupo": "estructura_letras",
      "modo_cobro": "pendiente",
      "valor": null,
      "aplica_a": ["letras3d"]
    },
    {
      "id": "opal_brillante",
      "etiqueta": "Acrílico opal brillante",
      "grupo": "frontal_letras",
      "modo_cobro": "incluido",
      "valor": 0,
      "aplica_a": ["letras3d"],
      "por_defecto": true
    },
    {
      "id": "opal_mate",
      "etiqueta": "Acrílico opal mate",
      "grupo": "frontal_letras",
      "modo_cobro": "incluido",
      "valor": 0,
      "aplica_a": ["letras3d"]
    },
    {
      "id": "canto_termoformado",
      "etiqueta": "Acrílico termoformado",
      "grupo": "canto_letras",
      "modo_cobro": "incluido",
      "valor": 0,
      "aplica_a": ["letras3d"],
      "por_defecto": true
    }
  ],
  "textos": {
    "diseno": "Diseño gráfico: no tiene precio automático. Se cotiza según la complejidad; lo puede hacer nuestro diseñador o traerlo otro diseñador.",
    "instalacion": "La instalación se cotiza aparte: depende de la altura y la complejidad.",
    "pendiente": "Requiere cotización con un asesor.",
    "aviso": "Estos precios son de referencia: pueden variar y necesitan verificación por parte de un asesor antes de producir.",
    "canto_otros": "Otros tipos de canto: por definir con un asesor."
  }
}
```

---

## 4. Significado de cada campo

### 4.1. Modalidades

| Campo | Para qué sirve |
|---|---|
| `id` | Clave interna. Debe coincidir con una clave de `lp_precios` (por ahora `cajaluminosa`, `pendon`, `pasacalle`, `letras3d`, `vinilo`, etc.). |
| `etiqueta` | Texto que ve el cliente en el desplegable. |
| `motor` | `existente` usa el cálculo actual; `cajas_luz` y `letras_3d` usan el motor nuevo. |
| `orden` | Posición en el desplegable. Menor número aparece primero. |
| `limites_cm` | Mínimo y máximo permitido para cada lado (ancho y alto). |
| `base` | Precio base de la modalidad nueva. En cajas es por m²; en letras es por letra según el alto. |
| `campos` | Campos numéricos extra. Hoy solo los usa letras 3D. |
| `nota` | Texto informativo opcional. |

### 4.2. Grupos

| Campo | Para qué sirve |
|---|---|
| `id` | Clave interna del grupo. |
| `etiqueta` | Título de la sección en pantalla. |
| `modalidades` | En qué modalidades se muestra este grupo. |
| `seleccion` | `unica` (una sola opción), `interruptor` (sí/no) o `campos` (solo campos numéricos). |
| `orden` | Orden dentro de la modalidad. |
| `campos` | Lista de campos cuando `seleccion` es `campos`. |

### 4.3. Opciones

| Campo | Para qué sirve |
|---|---|
| `id` | Clave interna. Se guarda en el detalle de la cotización. |
| `etiqueta` | Texto visible. |
| `grupo` | Grupo al que pertenece. |
| `modo_cobro` | Cómo suma o resta al total (ver tabla 5). |
| `valor` | Número del cobro. Puede ser negativo solo en opciones de descuento, como banner. `null` si está pendiente. |
| `aplica_a` | Modalidades donde se puede usar. |
| `por_defecto` | `true` si debe venir marcada al abrir la modalidad. |
| `visible_si` | Condición para mostrarla. Ejemplo: `{"campo":"modalidad","en":["letras3d"]}`. `{}` significa “siempre que la modalidad la incluya”. |
| `pendiente_si` | Condición que convierte la opción en pendiente. Ejemplo: doble cara con banner. Es opcional. |
| `por_cara` | Si el cobro por m² se multiplica por 2 cuando el aviso es doble cara. |
| `nota` | Aclaración interna o para el asesor. |

### 4.4. Textos

| Campo | Dónde aparece |
|---|---|
| `aviso` | Junto al total, en el resumen, en el PDF y en el mensaje de WhatsApp. Es el texto obligatorio. |
| `diseno` | En el resumen cuando el cliente marca “Diseño gráfico”. No suma dinero. |
| `instalacion` | En el resumen y en el PDF. No suma dinero. |
| `pendiente` | Cuando una opción no tiene precio definido. |
| `canto_otros` | Nota debajo del canto de las letras 3D. |

---

## 5. Modos de cobro

| Modo | Qué hace | Fórmula | Ejemplo |
|---|---|---|---|
| `incluido` | No suma. Marca la opción que ya está dentro del precio base. | `+ 0` | Marco en tubo cuadrado, tubo LED, panaflex sin laminar. |
| `por_m2` | Cobra por metro cuadrado facturable. | `valor × m²_facturables` (por trabajo) | Laminado: $30.000 × 1 m² = $30.000. Banner: −$10.000 × 1 m² = −$10.000. |
| `fijo` | Cobra un valor fijo por trabajo. | `valor` (por trabajo) | Doble cara cajas: $60.000. Caja acrílica letras: $200.000. |
| `porcentaje` | Suma un porcentaje sobre la base de la modalidad. | `base × valor / 100` (por trabajo) | Modo disponible para el futuro; hoy no lo usa ninguna opción. |
| `por_letra` | Cobra por cada letra. | `valor × cantidad_letras` (por trabajo) | Letras 3D de 20 cm: $125.000 × 4 = $500.000. |
| `multiplicador` | Multiplica el subtotal acumulado. | `subtotal × valor` (por trabajo) | Doble cara letras: $500.000 × 1,7 = $850.000. |
| `pendiente` | No calcula. Bloquea el total numérico. | — | Caja metálica, LED RGB, letra de 30 cm. |

**Sobre la cantidad:** la cantidad de trabajos se multiplica **al final**, no dentro de cada línea. Si un trabajo cuesta $390.000 y la cantidad es 2, el total es $780.000. Así se evita cobrar dos veces la cantidad.

**Reglas para que no haya sorpresas:**

- Solo se aplican las opciones de la modalidad activa (`aplica_a`).
- En un grupo `interruptor`, se usa la opción que tenga la modalidad activa en `aplica_a`.
- Si una opción no existe en la configuración, se ignora y se registra en el log. No se rompe la página.
- Si hay varias opciones `pendiente` seleccionadas, el total sigue siendo “Requiere cotización con un asesor”.
- El modo `pendiente` **no** se usa para diseño ni instalación: esos son avisos, no bloquean el precio.
- Los valores negativos solo se permiten en opciones de descuento (banner). La validación avisa si hay un negativo raro.
- Solo puede haber un `multiplicador` por modalidad. Si hay más, la configuración no se guarda.
- Cada grupo `unica` debe tener una opción `por_defecto` o, si no, se toma la primera `incluido`.

---

## 6. Orden de cálculo (PHP y JavaScript, paso a paso)

El mismo orden se implementa en `lp_calcular` (PHP) y en `calc` / `calcAvanzado` (JavaScript). La prueba automática compara los dos resultados.

### 6.1. Preparar los datos

1. Leer la modalidad y su configuración.
2. Validar que el producto exista.
3. Leer `cantidad` (trabajos). Mínimo 1, máximo 1000.
4. Leer `ancho` y `alto` en cm. Deben ser mayores que cero y estar dentro de `limites_cm`.
5. Convertir el área: `area_m2 = ancho × alto / 10000`.

### 6.2. Cajas de luz

1. **Área facturable:** `area_facturable = max(area_m2, 0.5)`. El mínimo de 0,5 m² se aplica a la base y a las opciones por m² (supuesto a, aprobado con este ajuste).
2. **Base:** `base = 390000 × area_facturable`.
3. **Opciones aditivas**, en este orden:
   - Primero las `fijo` (ej. doble cara $60.000).
   - Después las `por_m2` (ej. laminado $30.000/m², banner −$10.000/m²).
   - Después las `por_letra` (no aplica en cajas).
   - Después las `porcentaje` (no aplica hoy).
4. **Multiplicador:** no hay en cajas. El doble cara es un valor fijo, no un multiplicador.
5. **Cantidad:** `total_un_trabajo = base + opciones`; `total = total_un_trabajo × cantidad`.
6. **Redondeo:** cada línea se redondea al peso; el total se redondea al peso.

**Ejemplo 100×100, una cara, panaflex sin laminar, tubo LED, marco:**

```text
área = 100 × 100 / 10000 = 1 m²
área facturable = max(1, 0.5) = 1 m²
base = 390.000 × 1 = 390.000
opciones = 0
total = 390.000 × 1 = 390.000
```

**Ejemplo con doble cara:**

```text
base = 390.000
doble cara = 60.000
total = 450.000
```

**Ejemplo con laminado (una cara):**

```text
base = 390.000
laminado = 30.000 × 1 m² = 30.000
total = 420.000
```

**Ejemplo con banner sin laminar:**

```text
base = 390.000
banner = -10.000 × 1 m² = -10.000
total = 380.000
```

### 6.3. Letras 3D

1. Leer `cantidad_letras` (mínimo 1, máximo 100).
2. Leer `alto_letras_cm`.
3. Buscar el escalón: el primero cuyo `hasta_cm` sea mayor o igual al alto de la letra.
   - Ejemplo: 18 cm cae en el escalón de 20 cm.
   - Si el alto supera el último escalón definido, queda pendiente.
4. Si el escalón está `pendiente`, marcar la cotización como pendiente y no mostrar cifra.
5. **Base:** `base = valor_por_letra × cantidad_letras`.
   - Para 20 cm: `125.000 × 4 = 500.000`.
6. **Opciones aditivas** (ej. caja acrílica $200.000, alucobond $200.000).
7. **Multiplicador** (doble cara ×1,7) sobre el subtotal acumulado, incluyendo estructura y opciones (supuesto c).
8. **Cantidad:** multiplicar el total de un trabajo por la cantidad de trabajos.
9. **Redondeo:** al peso.

**Ejemplo base:**

```text
letras = 4
alto = 20 cm → escalón 20 cm → 125.000 por letra
base = 125.000 × 4 = 500.000
opciones = 0
total = 500.000
```

**Ejemplo con caja acrílica:**

```text
base = 500.000
caja acrílica = 200.000
total = 700.000
```

**Ejemplo con doble cara:**

```text
base = 500.000
multiplicador = 1,7
total = 500.000 × 1,7 = 850.000
```

**Ejemplo con caja acrílica y doble cara (si apruebas el supuesto c):**

```text
(base + caja) = 500.000 + 200.000 = 700.000
doble cara = 700.000 × 1,7 = 1.190.000
```

### 6.4. Productos existentes

No se tocan. Siguen con el motor actual:

```text
área = ancho × alto / 10000
impresión = área × tarifa
base = max(impresión, mínimo)
subtotal = base × cantidad
descuento por volumen (si aplica)
+ acabados
= total
```

Los casos de control actuales deben seguir dando exactamente igual.

### 6.5. Opciones pendientes

Antes de mostrar el total:

1. Revisar si alguna opción seleccionada tiene `modo_cobro: "pendiente"`.
2. Revisar si alguna opción tiene `pendiente_si` y se cumple la condición.
3. Revisar si el escalón de altura de la letra está pendiente.
4. Si hay al menos un pendiente:
   - `requiere_cotizacion = true`
   - `total = null` para mostrar; en la base de datos se guarda `0` y el detalle con la bandera.
   - El resumen muestra: “Requiere cotización con un asesor”.
   - El PDF y WhatsApp muestran el mismo mensaje, sin cifra.
   - Se listan las opciones pendientes para que el asesor sepa qué falta.
5. Si no hay pendientes, se calcula el total normal.

### 6.6. Descuento web

Se mantiene igual que hoy: el 10 % se aplica al guardar, después del total, solo si el código es válido. El precio en vivo no aplica el código; el descuento se ve al final. En una cotización pendiente no se aplica descuento porque no hay total.

---

## 7. Casos de prueba

Estos son los casos que deben pasar en Node y en PHP. Los casos 1 a 10 (incluidos 9a, 9b y 9c) son los que pediste; los demás son casos extra para evitar errores.

| # | Modalidad | Configuración | Total esperado | Qué valida |
|---|---|---|---|---|
| 1 | Caja de luz | 100×100, marco tubo cuadrado, panaflex sin laminar, tubo LED, una cara | **$390.000** | Caso base. |
| 2 | Caja de luz | Igual al 1 + doble cara | **$450.000** | Doble cara +$60.000. |
| 3 | Caja de luz | Igual al 1 + panaflex laminado | **$420.000** | Laminado +$30.000/m². |
| 4 | Caja de luz | Igual al 1 con banner sin laminar | **$380.000** | Banner −$10.000/m². |
| 5 | Letras 3D | 100×100, bastidor, 4 letras de 20 cm, opal, canto termoformado | **$500.000** | Caso base. |
| 6 | Letras 3D | Igual al 5 + caja 100 % acrílica | **$700.000** | Caja +$200.000. |
| 7 | Letras 3D | Igual al 5 + fondo de alucobond (sin caja acrílica) | **$700.000** | Alucobond +$200.000. |
| 8 | Letras 3D | Igual al 5 + doble cara | **$850.000** | Multiplicador ×1,7. |
| 9a | Pendón | 80×200, cantidad 1 | **$56.000** | Sin cambios. |
| 9b | Vinilo | 100×100, cantidad 4, laminado mate | **$244.000** | Sin cambios. |
| 9c | Pasacalle | 500×100, con refuerzo | **$187.000** | Sin cambios. |
| 9d | Vinilo | 100×100, cantidad 4, laminado brillante | **$244.000** | Mismo valor que el mate. |
| 9e | Vinilo | 100×100, cantidad 4, mate y brillante juntos | **$244.000** | No cobra dos veces. |
| 10 | Caja de luz | 100×100 con estructura “caja metálica” (pendiente) | **Sin cifra: “Requiere cotización con un asesor”** | No inventa precio. |
| 11 | Caja de luz | 50×50, base | **$195.000** | Área real 0,25 m² → mínimo facturable de 0,5 m² → $390.000 × 0,5. |
| 11b | Caja de luz | 50×50, panaflex laminado | **$210.000** | El mínimo de 0,5 m² también se aplica al laminado: $195.000 + $15.000. |
| 12 | Caja de luz | 200×100, base | **$780.000** | Precio lineal por m². |
| 13 | Caja de luz | 100×100, banner laminado | **$410.000** | Banner −$10.000 + laminado +$30.000. |
| 14 | Caja de luz | 100×100, panaflex laminado + doble cara | **$510.000** (si el laminado se cobra por cara) o **$480.000** (si se cobra una vez) | Supuesto b. |
| 15 | Letras 3D | 4 letras de 20 cm + caja acrílica + doble cara | **$1.190.000** (si el multiplicador va sobre todo) | Supuesto c. |
| 16 | Letras 3D | 4 letras de 30 cm | **Sin cifra: pendiente** | Escalón no definido. |
| 17 | Caja de luz | 100×100 + diseño gráfico marcado | **$390.000 + aviso “se cotiza aparte”** | Diseño no suma automático. |
| 18 | Caja de luz | 100×100 + instalación | **$390.000 + aviso “se cotiza aparte”** | Instalación no suma automático. |
| 19 | Caja de luz | 100×100, cantidad 2 | **$780.000** | La cantidad multiplica el trabajo. |
| 20 | Letras 3D | 4 letras de 20 cm + sin base (pendiente) | **Sin cifra: pendiente** | Mezcla de opción definida y pendiente. |

### 7.1. Ejemplo de entrada para las pruebas

Caja de luz:

```json
{
  "producto": "cajaluminosa",
  "ancho": 100,
  "alto": 100,
  "cantidad": 1,
  "opciones": {
    "estructura_caja": "marco_tubo_cuadrado",
    "caras_caja": "panaflex_sin_laminar",
    "iluminacion_caja": "tubo_led",
    "forma_caja": "forma_rectangular",
    "doble_cara": false
  }
}
```

Letras 3D:

```json
{
  "producto": "letras3d",
  "ancho": 100,
  "alto": 100,
  "cantidad": 1,
  "cantidad_letras": 4,
  "alto_letras_cm": 20,
  "opciones": {
    "estructura_letras": "bastidor_letras",
    "frontal_letras": "opal_brillante",
    "canto_letras": "canto_termoformado",
    "doble_cara": false
  }
}
```

### 7.2. Cómo se ejecutan

```bash
# JavaScript
node tests/precios.test.js
node tests/avisos.test.js

# PHP
php tests/precios.test.php
php tests/avisos.test.php

# Sintaxis
php -l inc/quote.php
php -l inc/admin.php
node --check assets/js/main.js
```

### 7.3. Verificación manual con capturas

Cuando esté programado, se revisa así:

**Escritorio (1440 px):**
- El desplegable de modalidades muestra el orden acordado.
- Al cambiar de modalidad, aparecen y desaparecen los campos correctos.
- El resumen lateral muestra cada línea y el aviso obligatorio junto al total.
- El PDF y el WhatsApp llevan el mismo aviso y el desglose.
- El caso pendiente muestra “Requiere cotización con un asesor”, sin cifra.

**Celular (390 px):**
- No hay desplazamiento horizontal.
- El resumen queda debajo del formulario y se puede leer.
- Los desplegables y campos se usan con el dedo y con teclado.
- El aviso obligatorio se ve sin tener que hacer zoom.

**Teclado y accesibilidad:**
- Se puede llegar a cada desplegable con Tab.
- Se abre con Enter, espacio o las flechas.
- Cada campo tiene su `<label>`.
- El foco se ve claramente.

**Panel:**
- Guardar una configuración válida muestra “Guardado”.
- Guardar un JSON inválido muestra el error y no borra la configuración anterior.
- La cotización guardada muestra el desglose en el panel.
- phpMyAdmin muestra la columna `detalle` con el JSON.

---

## 8. Qué pasa con el vinilo

El vinilo **no** usa el motor nuevo. Para no romper el total de $244.000 ni los descuentos por volumen, se hace un cambio pequeño en la tabla actual:

- Hoy hay un acabado `laminado` de $25.000/m².
- Se conserva ese `id` (para no romper pruebas ni datos viejos) y se cambia la etiqueta a **“Laminado mate”**.
- Se agrega un acabado nuevo `laminado_brillante` con el mismo valor de $25.000/m².
- “Sin laminar” es simplemente no seleccionar ninguno.
- En la interfaz se muestra como una lista de tres opciones (sin laminar / mate / brillante), una sola activa.
- El servidor y el cálculo en vivo normalizan si llegan los dos laminados al mismo tiempo: se conserva el mate y se descarta el brillante. Nunca se cobran dos veces.
- Al leer `lp_precios`, una instalación vieja recibe la etiqueta **“Laminado mate”** y el nuevo `laminado_brillante` con el mismo valor que tenga guardado el mate. No se pierden precios editados.
- `contorno`, `instalacion`, diseño y descuentos por volumen quedan igual.

Así el caso 9b sigue dando $244.000 y el cliente ve las tres opciones que pediste.

---

## 9. Supuestos aprobados

Estos puntos ya están decididos. Se dejan escritos para que el código y el documento digan lo mismo.

### 9.1. Los cinco que pediste

**(a) Precio lineal por m² con mínimo de 0,5 m² en cajas de luz.**  
**Aprobado con cambio.** La base es $390.000 por m²; si el aviso mide menos de 0,5 m², se cobra 0,5 m². El mínimo se aplica a la base y a los cobros por m² (laminado, banner), no al doble cara fijo.  
Ejemplo: 50×50 = 0,25 m² → se cobra 0,5 m² → $195.000.

**(b) Laminado con doble cara: ¿se cobra por cada cara?**  
Aprobado: sí, por cada cara. Un aviso doble cara de 1 m² con laminado suma $30.000 × 2 = $60.000. El caso 14 da $510.000.

**(c) Doble cara ×1,7 en letras: ¿sobre el total con estructura incluida?**  
Aprobado: sí. El multiplicador se aplica después de sumar la estructura y las opciones, antes de multiplicar por la cantidad de trabajos.  
Ejemplo: 4 letras de 20 cm + caja acrílica = $700.000 → doble cara = $1.190.000.

**(d) “Sin base”: ¿tiene descuento?**  
No hay valor definido. Aprobado: queda **pendiente** hasta que me des un valor o una regla (por ejemplo, “restar $80.000” o “cotizar con asesor”). No voy a inventar un descuento.

**(e) Valores de las opciones pendientes.**  
Quedan pendientes, sin inventar. La lista completa es:
- Cajas: caja metálica de perfiles, caja 100 % acrílica, fondo de alucobond, sin base, acrílico 2D, acrílico 3D, LED directo, halo, RGB, neón flex, sin iluminación, forma circular, doble cara con banner.
- Letras: sin base, alturas distintas de 20 cm (10, 15, 30, 40…), otros cantos distintos de termoformado, doble cara con combinaciones que no estén definidas.
- Vinilo: no hay pendientes nuevos; mate y brillante usan $25.000/m².
Si me das los valores, los pongo en la configuración. Mientras no los tengas, el cotizador funciona y dice “Requiere cotización con un asesor”.

### 9.2. Supuestos adicionales aprobados

**(f) Medidas totales de las letras 3D.**  
Aprobado: el ancho y alto totales sirven para validar y mostrar el aviso, pero **no** cambian el precio. El precio depende de la cantidad de letras y del alto de cada letra.

**(g) Cobros fijos por trabajo.**  
Aprobado: el doble cara de cajas ($60.000), la caja acrílica ($200.000) y el alucobond ($200.000) se cobran por cada trabajo. Si la cantidad es 2, se cobran dos veces.

**(h) Diseño e instalación.**  
Aprobado: no suman automáticamente. El diseño es un sí/no que agrega una línea informativa al resumen. La instalación es una línea informativa fija. Ninguno bloquea el total.

**(i) Doble cara con banner.**  
El valor de $60.000 está definido para “impresión de panaflex”. Aprobado: si la cara es banner, la doble cara queda pendiente hasta que definas el valor.

**(j) Estructuras exclusivas en letras.**  
Aprobado: “caja 100 % acrílica” y “fondo de alucobond” son alternativas, no se suman. Si el cliente necesita las dos, se cotiza con un asesor.

**(k) Precio por letra de 20 cm.**  
Aprobado: los $125.000 por letra incluyen el bastidor de la configuración base. Si cambias la estructura, se suma el valor fijo de esa estructura.

**(l) IVA y otros impuestos.**  
Hoy el cotizador no maneja IVA. Aprobado: no agregarlo en esta actividad; los precios son de referencia y el asesor confirma.

**(m) Límites de medidas.**  
Aprobado: conservar los límites actuales, cajas de 40 a 300 cm por lado y letras de 20 a 300 cm en el aviso total. El alto de cada letra puede ir de 10 a 300 cm, pero los escalones de precio solo están definidos hasta 20 cm. Los límites se pueden editar en la configuración.

---

## 10. Validación, migración y seguridad

### 10.1. Validación de la configuración antes de guardar

El panel no debe aceptar cualquier JSON. Antes de guardar se revisa:

- `version` es un número entero y coincide con la versión soportada.
- `esquema` es `lp-cotizador-avisos`.
- Cada modalidad tiene `id`, `etiqueta`, `motor` y `orden`.
- No hay dos modalidades con el mismo `id`.
- Cada `id` de modalidad existe en `lp_precios` (para no romper la validación actual) o está en la lista de modalidades nuevas permitidas.
- Cada grupo tiene `id`, `etiqueta`, `modalidades` y `seleccion` válida.
- Cada opción tiene `id`, `etiqueta`, `grupo`, `modo_cobro` válido y `aplica_a` no vacío.
- No hay dos opciones con el mismo `id`.
- El `grupo` de cada opción existe y la opción es coherente con las modalidades del grupo.
- Cada grupo `unica` tiene una opción `por_defecto` o una `incluido`.
- Los modos `fijo`, `por_m2`, `por_letra`, `porcentaje` y `multiplicador` tienen un `valor` numérico. `pendiente` tiene `valor: null`.
- El multiplicador es mayor que cero. El porcentaje está entre 0 y 100.
- Los escalones de letras están ordenados de menor a mayor y no se repiten.
- Solo hay un multiplicador por modalidad.
- Las condiciones `visible_si` y `pendiente_si` apuntan a grupos, opciones o campos que existen.
- Los textos obligatorios existen y no están vacíos. En especial, `textos.aviso` es la única fuente del aviso obligatorio.

Si algo falla, se muestra el error exacto y **no se guarda**. La configuración anterior queda intacta.

### 10.2. Migración de la base de datos

- Se agrega `detalle longtext NULL` a `wp_lp_cotizaciones` en `lp_install_db()`.
- Se sube `LP_VERSION` (hoy `1.0.7` → `1.0.9`) para que `lp_maybe_install_db()` ejecute `dbDelta` y agregue la columna sin borrar datos.
- Las filas viejas quedan con `detalle` vacío y el panel no muestra el desglose; el resto de la información sigue visible.
- Si el `INSERT` falla porque la columna aún no existe, se ejecuta la instalación una vez y se reintenta. Así una actualización no deja cotizaciones sin guardar.
- No se renombra ni se borra ninguna columna existente.
- El `detalle` guarda: versión de configuración, modalidad, medidas, opciones elegidas, líneas de cobro, subtotal, multiplicador, total, bandera de pendiente y avisos.
- En el panel de cotizaciones, si `detalle.requiere_cotizacion` es `true`, se muestra **“A cotizar”** en lugar de `$0`. El asesor ve la lista de motivos pendientes dentro del desglose.

### 10.3. Seguridad

- Guardar la configuración exige `manage_options` y un nonce.
- El JSON se decodifica y se valida; no se ejecuta.
- Los `id` de opciones se limpian con `sanitize_key` y se comparan contra la configuración. Lo que no exista se ignora.
- El total del cliente **nunca** se confía: el servidor vuelve a calcular con `lp_calcular`.
- El desglose se guarda generado por el servidor, no por el navegador.
- El panel escapa todo con `esc_html` / `esc_textarea`.
- Se conservan el rate limit, el honeypot y la validación de WhatsApp.

---

## 11. Plan de trabajo en commits pequeños

Cuando apruebes los supuestos, trabajo en la rama `feature/cotizador-avisos` con commits pequeños. Cada commit debe pasar `php -l`, `node --check` y las pruebas.

| Commit | Qué hace | Cómo se comprueba |
|---|---|---|
| 1 | Este documento `docs/COTIZADOR-AVISOS.md` | Revisión tuya. |
| 2 | Configuración inicial + validador + pruebas PHP y Node que fallan primero (rojo) | `php tests/avisos.test.php`, `node tests/avisos.test.js`. |
| 3 | Motor PHP `lp_calcular_avanzado` + los 20 casos en verde | Las dos suites. |
| 4 | Motor JavaScript `calcAvanzado` + desplegables y campos que se muestran/ocultan | `node --check`, pruebas Node, revisión visual. |
| 5 | Columna `detalle`, guardado en AJAX, panel de cotizaciones y textos de PDF/WhatsApp | Revisión en phpMyAdmin y en el panel. |
| 6 | Vinilo: lista de tres laminados + regresión de $244.000 | `node tests/precios.test.js`, `php tests/precios.test.php`. |
| 7 | Responsive 1440 px y 390 px, capturas y ajustes finales | Capturas y revisión tuya. |

**No se hace push a `main` ni se mezcla nada sin tu aprobación.** La rama `master` queda intacta por si queremos volver atrás.

---

## 12. Respuestas aprobadas

El 3 de diciembre de 2026 quedaron aprobadas estas respuestas:

1. Supuestos **a, b, c, d y e**: aprobados, con el cambio del mínimo facturable a **0,5 m²**.
2. Supuestos adicionales **f a m**: aprobados tal como están escritos.
3. Claves `cajaluminosa` y `letras3d`: se reutilizan.
4. El desplegable de modalidades **reemplaza** la rejilla de botones actual.
5. Diseño e instalación: **líneas informativas** en el resumen.

Con esto empieza la implementación por el commit 2.

---

### Anexo: ejemplo del desglose que se guardará en `detalle`

```json
{
  "config_version": 1,
  "modalidad": "cajaluminosa",
  "medidas": {
    "ancho_cm": 100,
    "alto_cm": 100,
    "area_m2": 1,
    "area_facturable_m2": 1
  },
  "cantidad": 1,
  "opciones": {
    "estructura_caja": "marco_tubo_cuadrado",
    "caras_caja": "panaflex_laminado",
    "iluminacion_caja": "tubo_led",
    "forma_caja": "forma_rectangular",
    "doble_cara": true
  },
  "lineas": [
    {
      "concepto": "Base caja de luz (1 m²)",
      "modo_cobro": "por_m2",
      "cantidad": 1,
      "valor_unitario": 390000,
      "valor": 390000
    },
    {
      "concepto": "Aviso doble cara",
      "modo_cobro": "fijo",
      "cantidad": 1,
      "valor_unitario": 60000,
      "valor": 60000
    },
    {
      "concepto": "Laminado (2 caras)",
      "modo_cobro": "por_m2",
      "cantidad": 2,
      "valor_unitario": 30000,
      "valor": 60000
    }
  ],
  "subtotal": 510000,
  "multiplicador": 1,
  "total": 510000,
  "requiere_cotizacion": false,
  "motivos_pendiente": [],
  "avisos": [
    "Diseño gráfico: se cotiza aparte.",
    "La instalación se cotiza aparte."
  ]
}
```
