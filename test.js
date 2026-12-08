import http from 'k6/http';
import { check, sleep, group } from 'k6';
import { Rate, Trend } from 'k6/metrics';

// Metrik kustom
const errorRate = new Rate('errors');
const homeDuration = new Trend('home_duration');

// Konfigurasi
const BASE_URL = __ENV.BASE_URL || 'http://localhost:8000';

export const options = {
  // Pola bertahap: user sedikit -> jeda (tahan) -> tambah user -> jeda -> dst.
  stages: [
    { duration: '15s', target: 2 },  // Tahap 1: Mulai dengan 2 user
    { duration: '30s', target: 2 },  // Jeda 1: Tahan di 2 user selama 30 detik
    { duration: '15s', target: 5 },  // Tahap 2: Tambah menjadi 5 user
    { duration: '30s', target: 5 },  // Jeda 2: Tahan di 5 user selama 30 detik
    { duration: '15s', target: 10 }, // Tahap 3: Tambah menjadi 10 user
    { duration: '30s', target: 10 }, // Jeda 3: Tahan di 10 user selama 30 detik
    { duration: '15s', target: 0 },  // Selesai: Turunkan user ke 0 secara bertahap
  ],
  thresholds: {
    http_req_duration: ['p(95)<800'], // 95% request < 800ms
    http_req_failed: ['rate<0.01'],   // error < 1%
    errors: ['rate<0.01'],
  },
};

export default function () {
  group('Halaman Beranda', () => {
    const res = http.get(`${BASE_URL}/`);
    homeDuration.add(res.timings.duration);

    const ok = check(res, {
      'status 200': (r) => r.status === 200,
      'waktu respon < 500ms': (r) => r.timings.duration < 500,
    });
    errorRate.add(!ok);
  });

  sleep(2); // Jeda antar-request dalam satu iterasi (2 detik)

  group('Halaman Lain', () => {
    const res = http.get(`${BASE_URL}/dashboard?favorites=1`);
    const ok = check(res, {
      'status 200': (r) => r.status === 200,
    });
    errorRate.add(!ok);
  });

  sleep(Math.random() * 2 + 2); // Jeda acak 2-4 detik sebelum iterasi berikutnya
}