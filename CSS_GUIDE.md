# 🎨 Guía de Estilos Organizados

## 🌓 Temas Separados

### Aplicar Temas
```html
<!-- Tema Claro (por defecto) -->
<body class="light-theme">

<!-- Tema Oscuro -->
<body class="dark-theme">
```

## 🧩 Componentes

### Formularios
```html
<input type="text" class="custom-input" placeholder="Tu texto">
```

### Botones
```html
<button class="custom-btn custom-btn-primary">Guardar</button>
<button class="custom-btn custom-btn-secondary">Cancelar</button>
<button class="custom-btn custom-btn-danger">Eliminar</button>
```

### Cards
```html
<div class="custom-card">
    <div class="custom-card-header">
        <h3 class="custom-card-title">Título</h3>
    </div>
    <div class="custom-card-body">Contenido</div>
</div>
```

### Tablas
```html
<table class="custom-table">
    <thead><tr><th>Columna</th></tr></thead>
    <tbody><tr><td>Dato</td></tr></tbody>
</table>
```

### Alertas
```html
<div class="custom-alert custom-alert-success">¡Éxito!</div>
<div class="custom-alert custom-alert-warning">Atención</div>
<div class="custom-alert custom-alert-danger">Error</div>
<div class="custom-alert custom-alert-info">Información</div>
```

### Badges
```html
<span class="custom-badge custom-badge-primary">Nuevo</span>
<span class="custom-badge custom-badge-success">Activo</span>
<span class="custom-badge custom-badge-warning">Pendiente</span>
<span class="custom-badge custom-badge-danger">Error</span>
```

## 🛠️ Utilidades

```html
<!-- Texto -->
<p class="custom-text-center">Centrado</p>
<p class="custom-font-bold">Negrita</p>

<!-- Bordes -->
<div class="custom-rounded-lg">Redondeado</div>

<!-- Sombras -->
<div class="custom-shadow-md">Sombra</div>

<!-- Animaciones -->
<div class="custom-hover-scale">Hover</div>
```

## 🔄 Migración

| Antes | Después |
|-------|---------|
| `form-input` | `custom-input` |
| `btn-primary` | `custom-btn custom-btn-primary` |
| `card` | `custom-card` |
| `alert-success` | `custom-alert custom-alert-success` |

## ✅ Ventajas

- ✅ **Temas completamente separados**
- ✅ **Sin etiquetas globales problemáticas**
- ✅ **Clases renombradas con prefijo `custom-`**
- ✅ **Fácil cambio entre temas**
- ✅ **Mejor rendimiento**

¡Sistema organizado y listo! 🎉
