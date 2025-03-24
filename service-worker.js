/**
 * Service Worker para Sistema de Gestión de Créditos y Cobros
 * Permite la funcionalidad offline de la aplicación
 */

// Nombre y versión de la caché
const CACHE_NAME = 'sistema-cobros-v1';

// Archivos a cachear para el funcionamiento offline
const CACHE_ASSETS = [
  '/',
  '/mobile/cobros.php',
  '/mobile/escanear.php',
  '/mobile/reportes.php',
  '/mobile/perfil.php',
  '/mobile/manifest.json',
  '/assets/css/mobile-style.css',
  '/assets/js/offline-data.js',
  '/assets/sounds/beep.mp3',
  '/assets/img/logo.png',
  'https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css',
  'https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js',
  'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css',
  'https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js'
];

// Instalación del Service Worker
self.addEventListener('install', event => {
  console.log('Service Worker: Instalando...');
  
  // Realizar instalación
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(cache => {
        console.log('Service Worker: Cacheando archivos');
        return cache.addAll(CACHE_ASSETS);
      })
      .then(() => self.skipWaiting())
  );
});

// Activación del Service Worker
self.addEventListener('activate', event => {
  console.log('Service Worker: Activado');
  
  // Eliminar cachés antiguas
  event.waitUntil(
    caches.keys().then(cacheNames => {
      return Promise.all(
        cacheNames.map(cache => {
          if (cache !== CACHE_NAME) {
            console.log('Service Worker: Eliminando caché antigua', cache);
            return caches.delete(cache);
          }
        })
      );
    })
  );
});

// Estrategia de caché: Network First, fallback to Cache
self.addEventListener('fetch', event => {
  // Solo interceptar solicitudes GET
  if (event.request.method !== 'GET') return;
  
  // Ignorar solicitudes a la API
  if (event.request.url.includes('/api/')) {
    return;
  }
  
  event.respondWith(
    fetch(event.request)
      .then(response => {
        // Clonar la respuesta
        const responseClone = response.clone();
        
        // Abrir la caché
        caches.open(CACHE_NAME)
          .then(cache => {
            // Añadir respuesta a la caché
            cache.put(event.request, responseClone);
          });
        
        return response;
      })
      .catch(error => {
        console.log('Service Worker: Error en fetch', error);
        // Intentar obtener de la caché
        return caches.match(event.request);
      })
  );
});

// Manejo de solicitudes a la API en modo offline
self.addEventListener('fetch', event => {
  // Solo interceptar solicitudes POST a la API
  if (event.request.method !== 'POST' || !event.request.url.includes('/api/')) {
    return;
  }
  
  // Intentar enviar la solicitud
  event.respondWith(
    fetch(event.request.clone())
      .catch(error => {
        // Si hay error de conexión, guardar la solicitud para enviarla más tarde
        return saveRequestForLater(event.request.clone())
          .then(() => {
            // Responder con un mensaje de operación en modo offline
            return new Response(
              JSON.stringify({
                exito: true,
                mensaje: 'Operación guardada en modo offline. Se sincronizará cuando haya conexión.',
                offline: true
              }),
              {
                headers: { 'Content-Type': 'application/json' }
              }
            );
          });
      })
  );
});

// Función para guardar solicitudes para enviarlas después
async function saveRequestForLater(request) {
  // Convertir request a un objeto que se pueda almacenar
  const requestData = {
    url: request.url,
    method: request.method,
    headers: Array.from(request.headers.entries()),
    body: await request.text(),
    timestamp: Date.now()
  };
  
  // Abrir la base de datos IndexedDB
  return openOfflineDB().then(db => {
    // Guardar la solicitud
    const transaction = db.transaction('offlineRequests', 'readwrite');
    const store = transaction.objectStore('offlineRequests');
    return store.add(requestData);
  });
}

// Función para abrir la base de datos IndexedDB
function openOfflineDB() {
  return new Promise((resolve, reject) => {
    const request = indexedDB.open('OfflineRequestsDB', 1);
    
    // Crear o actualizar la base de datos
    request.onupgradeneeded = event => {
      const db = event.target.result;
      db.createObjectStore('offlineRequests', { keyPath: 'timestamp' });
    };
    
    request.onsuccess = event => {
      resolve(event.target.result);
    };
    
    request.onerror = event => {
      reject(event.target.error);
    };
  });
}

// Evento para sincronizar datos cuando haya conexión
self.addEventListener('sync', event => {
  if (event.tag === 'sync-offline-requests') {
    event.waitUntil(syncOfflineRequests());
  }
});

// Función para sincronizar solicitudes offline
async function syncOfflineRequests() {
  // Abrir la base de datos
  const db = await openOfflineDB();
  const transaction = db.transaction('offlineRequests', 'readwrite');
  const store = transaction.objectStore('offlineRequests');
  
  // Obtener todas las solicitudes pendientes
  const requests = await store.getAll();
  
  // Procesar cada solicitud
  const syncPromises = requests.map(async requestData => {
    try {
      // Recrear la solicitud
      const request = new Request(requestData.url, {
        method: requestData.method,
        headers: new Headers(requestData.headers),
        body: requestData.body,
        mode: 'cors'
      });
      
      // Enviar la solicitud
      await fetch(request);
      
      // Eliminar la solicitud procesada
      return store.delete(requestData.timestamp);
    } catch (error) {
      console.error('Error al sincronizar solicitud offline:', error);
      // No eliminar en caso de error para reintentar después
    }
  });
  
  // Esperar a que todas las solicitudes se procesen
  await Promise.all(syncPromises);
}