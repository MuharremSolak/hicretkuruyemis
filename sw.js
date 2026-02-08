/**
 * Service Worker - Push Notifications
 */

const CACHE_NAME = 'hicret-v3';
const urlsToCache = [
  '/hicret/index.php?page=urunler_mobil&app=1',
];

// Install event
self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(cache => {
        console.log('Cache açıldı');
        return cache.addAll(urlsToCache).catch(err => {
          console.log('Cache ekleme hatası:', err);
        });
      })
  );
  self.skipWaiting();
});

// Activate event
self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(cacheNames => {
      return Promise.all(
        cacheNames.map(cacheName => {
          if (cacheName !== CACHE_NAME) {
            return caches.delete(cacheName);
          }
        })
      );
    })
  );
  self.clients.claim();
});

// Fetch event
self.addEventListener('fetch', event => {
  if (event.request.method !== 'GET') {
    return;
  }

  event.respondWith(
    caches.match(event.request)
      .then(response => {
        if (response) {
          return response;
        }
        return fetch(event.request).then(response => {
          if (!response || response.status !== 200 || response.type === 'error') {
            return response;
          }
          const responseToCache = response.clone();
          caches.open(CACHE_NAME)
            .then(cache => {
              cache.put(event.request, responseToCache);
            });
          return response;
        });
      })
      .catch(() => {
        return new Response('Çevrimdışı - İnternet bağlantısı yok');
      })
  );
});

// Push notification event
self.addEventListener('push', event => {
  if (!event.data) {
    console.log('Push event ama data yok');
    return;
  }

  try {
    const data = event.data.json();
    
    const options = {
      body: data.message || data.mesaj || 'Yeni bildirim',
      icon: '/hicret/images/logo-192.png',
      badge: '/hicret/images/logo-192.png',
      tag: 'price-notification',
      requireInteraction: false,
      data: {
        url: '/hicret/index.php?page=urunler_mobil',
        productId: data.urun_id
      },
      actions: [
        {
          action: 'open',
          title: 'Aç'
        },
        {
          action: 'close',
          title: 'Kapat'
        }
      ]
    };

    event.waitUntil(
      self.registration.showNotification(data.title || 'Hicret Kuruyemiş', options)
    );
  } catch (error) {
    console.error('Push notification hatası:', error);
  }
});

// Notification click event
self.addEventListener('notificationclick', event => {
  event.notification.close();

  if (event.action === 'close') {
    return;
  }

  event.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true }).then(clientList => {
      // Zaten açık bir pencere var mı?
      for (let i = 0; i < clientList.length; i++) {
        const client = clientList[i];
        if (client.url === event.notification.data.url && 'focus' in client) {
          return client.focus();
        }
      }
      // Yeni pencere aç
      if (clients.openWindow) {
        return clients.openWindow(event.notification.data.url);
      }
    })
  );
});

// Notification close event
self.addEventListener('notificationclose', event => {
  console.log('Bildirim kapatıldı');
});
