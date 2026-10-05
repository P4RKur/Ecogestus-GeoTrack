"""Gera docs/fixtures/tracks.json: percursos sintéticos e o resultado esperado do TrackAnalyzer.

Os mesmos casos são usados pelos testes em PHP e em Dart (ver docs/PERCURSOS.md).
Correr: python docs/fixtures/generate_tracks.py
"""
import json
import math
import os
import random

R = 6371000.0
LAT0, LNG0 = 16.8860, -24.9880  # Mindelo
T0 = 1790928000  # 2026-10-02T08:00:00Z


def offset(lat, lng, east_m, north_m):
    dlat = north_m / R
    dlng = east_m / (R * math.cos(math.radians(lat)))
    return lat + math.degrees(dlat), lng + math.degrees(dlng)


def iso(t):
    import datetime
    return datetime.datetime.fromtimestamp(t, datetime.timezone.utc).strftime('%Y-%m-%dT%H:%M:%SZ')


class Walker:
    """Gera pontos a cada `step` segundos: andar numa direção ou ficar parado com oscilação."""

    def __init__(self, seed, step=5):
        self.rng = random.Random(seed)
        self.t = T0
        self.east = 0.0
        self.north = 0.0
        self.step = step
        self.points = []

    def emit(self, acc=6.0, jitter=0.0):
        je = self.rng.uniform(-jitter, jitter)
        jn = self.rng.uniform(-jitter, jitter)
        lat, lng = offset(LAT0, LNG0, self.east + je, self.north + jn)
        self.points.append({'t': iso(self.t), 'lat': round(lat, 7), 'lng': round(lng, 7), 'acc': acc})

    def walk(self, seconds, speed, heading_deg, acc=6.0, jitter=1.5):
        for _ in range(int(seconds // self.step)):
            self.t += self.step
            self.east += speed * self.step * math.sin(math.radians(heading_deg))
            self.north += speed * self.step * math.cos(math.radians(heading_deg))
            self.emit(acc, jitter)

    def stay(self, seconds, acc=8.0, jitter=4.0):
        for _ in range(int(seconds // self.step)):
            self.t += self.step
            self.emit(acc, jitter)


def case_walk_straight():
    w = Walker(1)
    w.emit()
    w.walk(600, 1.4, 90)  # 10 min a pé para leste ≈ 840 m
    return w.points, {
        'distance_m': [790, 880],
        'segments': ['moving'],
        'stopped_s': [0, 0],
    }


def case_walk_stop_walk():
    w = Walker(2)
    w.emit()
    w.walk(300, 1.4, 0)    # 5 min ≈ 420 m
    w.stay(300)            # 5 min parado com oscilação de ±4 m
    w.walk(300, 1.4, 90)   # 5 min ≈ 420 m
    return w.points, {
        'distance_m': [780, 900],
        'segments': ['moving', 'stopped', 'moving'],
        'stopped_s': [240, 360],
        'stops': 1,
    }


def case_stationary():
    w = Walker(3)
    w.emit(acc=8)
    w.stay(600, jitter=5.0)  # 10 min parado: a oscilação não pode somar distância
    return w.points, {
        'distance_m': [0, 25],
        'segments': ['stopped'],
        'moving_s': [0, 0],
    }


def case_bad_accuracy_ignored():
    w = Walker(4)
    w.emit()
    w.walk(300, 1.4, 90)
    # 1 min de pontos com precisão péssima e saltos de 300 m (devem ser ignorados)
    for _ in range(12):
        w.t += 5
        lat, lng = offset(LAT0, LNG0, w.east + 300, w.north + 300)
        w.points.append({'t': iso(w.t), 'lat': round(lat, 7), 'lng': round(lng, 7), 'acc': 120.0})
    w.walk(300, 1.4, 90)
    return w.points, {
        'distance_m': [760, 900],
        'segments': ['moving', 'stopped', 'moving'],
        'note': 'o minuto sem pontos válidos, sem deslocação, conta como paragem',
    }


def case_short_stop_merged():
    w = Walker(5)
    w.emit()
    w.walk(240, 1.4, 45)
    w.stay(30)            # 30 s parado (semáforo): não é paragem
    w.walk(240, 1.4, 45)
    return w.points, {
        'distance_m': [620, 740],
        'segments': ['moving'],
        'stops': 0,
    }


def case_driving():
    w = Walker(6)
    w.emit()
    w.walk(600, 11.0, 30)  # 10 min de carro a ~40 km/h ≈ 6,6 km
    w.stay(180)
    return w.points, {
        'distance_m': [6300, 6900],
        'segments': ['moving', 'stopped'],
        'avg_moving_speed_kmh': [36, 44],
    }


def case_short_stationary():
    w = Walker(7, step=6)
    w.emit(acc=8)
    w.stay(50)  # iniciou e finalizou sem sair do sítio: é paragem, mesmo com menos de 60 s
    return w.points, {
        'distance_m': [0, 0],
        'segments': ['stopped'],
        'moving_s': [0, 0],
        'stops': 1,
    }


def case_slow_walk_medium_gps():
    w = Walker(8)
    w.emit(acc=20)
    w.walk(300, 1.0, 120, acc=20, jitter=8)  # 5 min a passo lento com GPS médio (dentro/junto a edifícios)
    return w.points, {
        'distance_m': [240, 330],
        'segments': ['moving'],
    }


def case_stationary_medium_gps():
    w = Walker(9)
    w.emit(acc=20)
    w.stay(300, acc=20, jitter=12)  # parado 5 min com GPS médio a oscilar ±12 m
    return w.points, {
        'distance_m': [0, 30],
        'segments': ['stopped'],
        'moving_s': [0, 0],
    }


CASES = {
    'a pé em linha reta': case_walk_straight,
    'andar, parar 5 min, andar': case_walk_stop_walk,
    'parado 10 min com oscilação': case_stationary,
    'pontos com má precisão ignorados': case_bad_accuracy_ignored,
    'paragem curta junta-se ao movimento': case_short_stop_merged,
    'de carro e paragem no fim': case_driving,
    'percurso curto sem sair do sítio': case_short_stationary,
    'a passo lento com GPS médio': case_slow_walk_medium_gps,
    'parado com GPS médio': case_stationary_medium_gps,
}

out = []
for name, fn in CASES.items():
    points, expect = fn()
    out.append({'name': name, 'points': points, 'expect': expect})

path = os.path.join(os.path.dirname(__file__), 'tracks.json')
with open(path, 'w', encoding='utf8') as f:
    json.dump(out, f, ensure_ascii=False, indent=1)
print(path, sum(len(c['points']) for c in out), 'pontos')
