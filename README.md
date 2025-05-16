# Vega GPS

Sistema de monitoreo GPS en tiempo real basado en PHP Swoole con frontend Vue.js.

## Descripción

Vega GPS es una plataforma completa para la gestión y monitoreo de dispositivos GPS. Permite el seguimiento de activos (vehículos, equipos, etc.) en tiempo real, configuración de geocercas, administración de usuarios, empresas, SIMs y dispositivos.

El sistema utiliza una arquitectura de alto rendimiento con PHP Swoole para el backend y Vue.js para el frontend, con una interfaz PWA (Progressive Web App) que permite su uso en dispositivos móviles.

## Características principales

- **Servidor TCP para tracking**: Recibe y procesa datos de dispositivos GPS en tiempo real
- **API RESTful**: Proporciona endpoints para todas las entidades del sistema
- **Autenticación JWT**: Sistema seguro de autenticación con tokens
- **Redis para caché**: Optimización de consultas con Redis, con implementación de pipeline y transacciones
- **PostgreSQL**: Almacenamiento persistente de datos
- **Interfaz PWA**: Front-end desarrollado como Progressive Web App
- **Geocercas**: Definición de áreas geográficas y monitoreo de entrada/salida
- **Multiempresa**: Soporte para múltiples compañías con sus propios dispositivos y usuarios
- **Módulos**: Gestión de activos, categorías, geocercas, SIMs, usuarios y dispositivos

## Estructura del proyecto

```
vega-gps-api/
├── bin/                    # Scripts ejecutables
│   ├── cli.php             # Comandos CLI (clear cache, track:tcp)
│   ├── swoole.php          # Servidor HTTP Swoole
│   └── swooleco.php        # Servidor HTTP Swoole (modo coroutine)
├── frontend/               # Aplicación Vue.js (PWA)
│   ├── src/                # Código fuente del frontend
│   ├── public/             # Archivos estáticos y HTML
│   └── ...
├── public/                 # Archivos públicos del backend
├── routes/                 # Definición de rutas API
│   └── index.php           # Rutas principales de la API
├── src/                    # Código fuente del backend
│   ├── Command/            # Comandos del sistema (TrackServer, etc.)
│   ├── Container/          # Contenedores de servicios (DB, Redis, etc.)
│   ├── Controller/         # Controladores de la API
│   │   └── Api/            # Controladores específicos por entidad
│   ├── Middleware/         # Middlewares (Auth, etc.)
│   ├── Protocol/           # Protocolos de dispositivos GPS
│   ├── Repository/         # Acceso a datos con optimizaciones Redis
│   ├── Security/           # Componentes de seguridad
│   ├── Service/            # Servicios de negocio
│   └── Tracking/           # Componentes de tracking
└── vendor/                 # Dependencias (Composer)
```

## Requisitos

- PHP 8.0 o superior
- Extensión Swoole 4.8+
- PostgreSQL 12+
- Redis 6+
- Node.js 16+ (para desarrollo frontend)
- Composer

## Instalación

1. **Clonar el repositorio**
   ```bash
   git clone https://github.com/username/vega-gps-api.git
   cd vega-gps-api
   ```

2. **Instalar dependencias del backend**
   ```bash
   composer install
   ```

3. **Configurar variables de entorno**
   ```bash
   cp .env.example .env
   # Editar .env con la configuración apropiada
   ```

4. **Instalar dependencias del frontend**
   ```bash
   cd frontend
   npm install
   ```

5. **Compilar el frontend**
   ```bash
   npm run build
   ```

## Ejecución

### Servidor HTTP (API)
```bash
php bin/swoole.php
```

### Servidor TCP (TrackServer)
```bash
php bin/cli.php track:tcp
```

### Frontend en desarrollo
```bash
cd frontend
npm run dev
```

## Arquitectura técnica

El sistema está construido con un enfoque de alta eficiencia:

- **Backend asíncrono**: PHP Swoole para manejo asíncrono de conexiones HTTP y TCP
- **Coroutines**: Manejo eficiente de concurrencia para operaciones I/O
- **Caché optimizada**: Implementación avanzada con Redis usando pipelines y transacciones
- **Sorted Sets**: Almacenamiento ordenado en Redis para paginación eficiente
- **Frontend reactivo**: Vue 3 con Composition API
- **PWA**: Capacidades offline y experiencia móvil

## Optimizaciones Redis

El sistema implementa técnicas avanzadas para optimizar el rendimiento con Redis:

1. **Pipelines**: Reducción de latencia al agrupar múltiples operaciones
2. **Transacciones atómicas**: Garantía de consistencia en operaciones relacionadas
3. **Sorted Sets**: Paginación y ordenamiento eficiente directamente en Redis
4. **Hashes**: Almacenamiento estructurado con acceso por ID
5. **Limpieza de índices**: Mantenimiento automático de relaciones entre estructuras

## Módulos principales

- **Empresas**: Gestión de compañías clientes
- **Usuarios**: Administración de usuarios con autenticación segura
- **Dispositivos**: Gestión de equipos GPS
- **Activos**: Vehículos o equipos monitoreados
- **SIMs**: Tarjetas SIM utilizadas en los dispositivos
- **Geocercas**: Áreas geográficas para monitoreo
- **Categorías**: Clasificación de activos

## Contribuir

1. Fork el repositorio
2. Crea tu rama de características (`git checkout -b feature/amazing-feature`)
3. Commit tus cambios (`git commit -m 'Add some amazing feature'`)
4. Push a la rama (`git push origin feature/amazing-feature`)
5. Abre un Pull Request

## Licencia

Este proyecto está licenciado bajo [LICENSE] - ver el archivo LICENSE para más detalles.
