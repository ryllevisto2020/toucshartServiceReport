// 1. SERVICE WORKER FILE: public/sw.js
const CACHE_VERSION = 'service-report-v1';
const CACHE_URLS = [
  '/',
  '/service-report',
  '/css/app.css',
  '/js/app.js',
  '/manifest.json',
  'https://cdn.jsdelivr.net/npm/sweetalert2@11',
  'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css'
];

// Install event - cache assets
self.addEventListener('install', (event) => {
  console.log('[Service Worker] Installing...');
  event.waitUntil(
    caches.open(CACHE_VERSION).then((cache) => {
      console.log('[Service Worker] Caching assets');
      return cache.addAll(CACHE_URLS).catch(err => {
        console.warn('[Service Worker] Some assets failed to cache:', err);
        // Continue even if some assets fail
        return Promise.resolve();
      });
    }).then(() => self.skipWaiting())
  );
});

// Activate event - clean up old caches
self.addEventListener('activate', (event) => {
  console.log('[Service Worker] Activating...');
  event.waitUntil(
    caches.keys().then((cacheNames) => {
      return Promise.all(
        cacheNames.map((cacheName) => {
          if (cacheName !== CACHE_VERSION) {
            console.log('[Service Worker] Deleting old cache:', cacheName);
            return caches.delete(cacheName);
          }
        })
      );
    }).then(() => self.clients.claim())
  );
});

// Fetch event - serve from cache, fallback to network
self.addEventListener('fetch', (event) => {
  const { request } = event;
  const url = new URL(request.url);

  // Skip cross-origin and non-GET requests
  if (request.method !== 'GET' || url.origin !== location.origin) {
    return;
  }

  // For service report pages, use cache-first strategy
  if (url.pathname.includes('/service-report') || url.pathname === '/') {
    event.respondWith(
      caches.match(request).then((response) => {
        if (response) {
          console.log('[Service Worker] Serving from cache:', request.url);
          return response;
        }

        return fetch(request)
          .then((response) => {
            if (!response || response.status !== 200 || response.type === 'error') {
              return response;
            }
            const responseToCache = response.clone();
            caches.open(CACHE_VERSION).then((cache) => {
              cache.put(request, responseToCache);
            });
            return response;
          })
          .catch(() => {
            console.log('[Service Worker] Offline - serving cached version');
            return caches.match(request).then(cached => 
              cached || new Response('Offline - page not cached', { status: 503 })
            );
          });
      })
    );
  }
});

// Background sync
self.addEventListener('sync', (event) => {
  console.log('[Service Worker] Background sync event:', event.tag);
  if (event.tag === 'sync-service-records') {
    event.waitUntil(syncServiceRecords());
  }
});

async function syncServiceRecords() {
  try {
    const db = await openIndexedDB();
    const tx = db.transaction('serviceRecords', 'readonly');
    const store = tx.objectStore('serviceRecords');
    const pendingRecords = await store.getAll();

    console.log('[Service Worker] Found pending records:', pendingRecords.length);

    for (const record of pendingRecords) {
      if (record.syncStatus === 'pending') {
        try {
          await submitServiceRecord(record);
          
          // Mark as synced
          const updateTx = db.transaction('serviceRecords', 'readwrite');
          updateTx.objectStore('serviceRecords').put({
            ...record,
            syncStatus: 'synced',
            syncedAt: new Date().toISOString()
          });
          
          console.log('[Service Worker] Record synced:', record.id);
        } catch (err) {
          console.error('[Service Worker] Sync failed for record:', record.id, err);
        }
      }
    }

    return Promise.resolve();
  } catch (err) {
    console.error('[Service Worker] Sync error:', err);
    return Promise.reject(err);
  }
}

function openIndexedDB() {
  return new Promise((resolve, reject) => {
    const request = indexedDB.open('ServiceReportDB', 1);
    request.onerror = () => reject(request.error);
    request.onsuccess = () => resolve(request.result);
  });
}

async function submitServiceRecord(record) {
  const formData = new FormData();
  
  Object.keys(record).forEach(key => {
    if (key !== 'id' && key !== 'syncStatus' && key !== 'syncedAt') {
      if (Array.isArray(record[key])) {
        record[key].forEach((item, i) => {
          formData.append(`${key}[${i}]`, item);
        });
      } else {
        formData.append(key, record[key]);
      }
    }
  });

  const response = await fetch(`/service-report/${record.machine_id}/complete`, {
    method: 'POST',
    body: formData,
    headers: {
      'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
    }
  });

  if (!response.ok) {
    throw new Error(`HTTP error! status: ${response.status}`);
  }

  return response.json();
}
