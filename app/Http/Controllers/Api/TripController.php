<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AtraksiWisata;
use App\Models\KamarHotel;
use App\Models\LayananAntarBandara;
use App\Models\TiketBus;
use App\Models\TiketKereta;
use App\Models\TiketPesawat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class TripController extends Controller
{
    private array $schemaColumns = [];

    private const CATEGORIES = [
        'hotel' => ['label' => 'Hotel', 'model' => KamarHotel::class],
        'pesawat' => ['label' => 'Pesawat', 'model' => TiketPesawat::class],
        'kereta-api' => ['label' => 'Kereta Api', 'model' => TiketKereta::class],
        'bus-travel' => ['label' => 'Bus & Travel', 'model' => TiketBus::class],
        'antar-bandara' => ['label' => 'Antar Bandara', 'model' => LayananAntarBandara::class],
        'atraksi' => ['label' => 'Atraksi', 'model' => AtraksiWisata::class],
    ];

    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'category' => ['nullable', Rule::in(array_keys(self::CATEGORIES))],
            'q' => ['nullable', 'string', 'max:150'],
            'origin' => ['nullable', 'string', 'max:150'],
            'destination' => ['nullable', 'string', 'max:150'],
            'destination_exact' => ['nullable', 'boolean'],
            'location' => ['nullable', 'string', 'max:150'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'guests' => ['nullable', 'integer', 'min:1'],
            'available' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Parameter pencarian tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $filters = $validator->validated();
        if ($filters['destination_exact'] ?? false) {
            if (! isset($filters['destination']) || ($filters['category'] ?? null) !== 'pesawat') {
                return response()->json([
                    'message' => 'Pencocokan destinasi exact memerlukan kategori pesawat dan destinasi.',
                    'errors' => [
                        'destination_exact' => ['Kategori pesawat dan destinasi wajib dipilih.'],
                    ],
                ], 422);
            }
        }

        $categories = isset($filters['category'])
            ? [$filters['category'] => self::CATEGORIES[$filters['category']]]
            : self::CATEGORIES;

        $trips = collect();

        foreach ($categories as $category => $definition) {
            $query = $definition['model']::query();
            $this->applyFilters($query, $category, $filters);

            $trips = $trips->concat(
                $query->get()->map(fn (Model $trip) => $this->serialize($category, $trip))
            );
        }

        $trips = $trips->sortBy(fn (array $trip) => $trip['departure_at'] ?? $trip['details']['operating_from'] ?? '')->values();
        $perPage = $filters['per_page'] ?? 15;
        $page = $filters['page'] ?? 1;
        $paginator = new LengthAwarePaginator(
            $trips->forPage($page, $perPage)->values(),
            $trips->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return response()->json($paginator);
    }

    public function show(string $category, int $id): JsonResponse
    {
        if (! isset(self::CATEGORIES[$category])) {
            return response()->json(['message' => 'Kategori perjalanan tidak ditemukan.'], 404);
        }

        $model = self::CATEGORIES[$category]['model'];
        $trip = $model::query()->find($id);

        if ($trip === null) {
            return response()->json(['message' => 'Perjalanan tidak ditemukan.'], 404);
        }

        return response()->json(['data' => $this->serialize($category, $trip)]);
    }

    public function flightDestinations(): JsonResponse
    {
        $query = TiketPesawat::query()
            ->whereNotNull('bandara_tujuan')
            ->whereRaw("TRIM(bandara_tujuan) <> ''");

        $destinations = $query
            ->selectRaw('TRIM(bandara_tujuan) as destination')
            ->distinct()
            ->orderBy('destination')
            ->pluck('destination')
            ->values();

        return response()->json(['data' => $destinations]);
    }

    public function store(Request $request, string $category): JsonResponse
    {
        if (! isset(self::CATEGORIES[$category])) {
            return response()->json(['message' => 'Kategori perjalanan tidak ditemukan.'], 404);
        }

        $validated = $this->validateTrip($request, $category);
        $model = self::CATEGORIES[$category]['model'];
        $trip = $model::query()->create($this->attributes($category, $validated));

        return response()->json([
            'message' => 'Perjalanan berhasil ditambahkan.',
            'data' => $this->serialize($category, $trip),
        ], 201);
    }

    public function update(Request $request, string $category, int $id): JsonResponse
    {
        if (! isset(self::CATEGORIES[$category])) {
            return response()->json(['message' => 'Kategori perjalanan tidak ditemukan.'], 404);
        }

        $model = self::CATEGORIES[$category]['model'];
        $trip = $model::query()->find($id);

        if ($trip === null) {
            return response()->json(['message' => 'Perjalanan tidak ditemukan.'], 404);
        }

        $validated = $this->validateTrip($request, $category);
        $validated['available'] ??= $trip->tersedia;
        $trip->update($this->attributes($category, $validated));

        return response()->json([
            'message' => 'Perjalanan berhasil diperbarui.',
            'data' => $this->serialize($category, $trip->refresh()),
        ]);
    }

    public function destroy(string $category, int $id): JsonResponse
    {
        if (! isset(self::CATEGORIES[$category])) {
            return response()->json(['message' => 'Kategori perjalanan tidak ditemukan.'], 404);
        }

        $model = self::CATEGORIES[$category]['model'];
        $trip = $model::query()->find($id);

        if ($trip === null) {
            return response()->json(['message' => 'Perjalanan tidak ditemukan.'], 404);
        }

        $trip->delete();

        return response()->json(['message' => 'Perjalanan berhasil dihapus.']);
    }

    public function serviceItems(string $category): array
    {
        if (! isset(self::CATEGORIES[$category])) {
            return [];
        }

        $model = self::CATEGORIES[$category]['model'];

        return $model::query()->get()
            ->map(fn (Model $trip) => $this->toServiceItem($category, $trip))
            ->all();
    }

    private function validateTrip(Request $request, string $category): array
    {
        $rules = [
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'capacity' => ['required', 'integer', 'min:0'],
            'available' => ['sometimes', 'boolean'],
        ];

        $categoryRules = match ($category) {
            'hotel' => [
                'name' => ['required', 'string', 'max:255'],
                'location' => ['required', 'string', 'max:255'],
                'room_type' => ['required', 'string', 'max:255'],
                'facilities' => ['nullable', 'string'],
                'check_in_date' => ['nullable', 'required_with:check_out_date', 'date_format:Y-m-d'],
                'check_out_date' => ['nullable', 'required_with:check_in_date', 'date_format:Y-m-d', 'after_or_equal:check_in_date'],
                'guest_capacity' => ['sometimes', 'integer', 'min:1', 'max:50'],
            ],
            'pesawat' => [
                'provider' => ['required', 'string', 'max:255'],
                'code' => ['required', 'string', 'max:100'],
                'origin' => ['required', 'string', 'max:255'],
                'destination' => ['required', 'string', 'max:255'],
                'departure_at' => ['required', 'date'],
            ],
            'kereta-api' => [
                'name' => ['required', 'string', 'max:255'],
                'origin' => ['required', 'string', 'max:255'],
                'destination' => ['required', 'string', 'max:255'],
                'departure_at' => ['required', 'date'],
            ],
            'bus-travel' => [
                'provider' => ['required', 'string', 'max:255'],
                'origin' => ['required', 'string', 'max:255'],
                'destination' => ['required', 'string', 'max:255'],
                'departure_at' => ['required', 'date'],
            ],
            'antar-bandara' => [
                'name' => ['required', 'string', 'max:255'],
                'airport' => ['required', 'string', 'max:255'],
                'pickup_location' => ['required', 'string', 'max:255'],
                'destination' => ['required', 'string', 'max:255'],
                'vehicle_type' => ['required', 'string', 'max:255'],
                'departure_at' => ['required', 'date'],
            ],
            'atraksi' => [
                'name' => ['required', 'string', 'max:255'],
                'location' => ['required', 'string', 'max:255'],
                'description' => ['nullable', 'string'],
                'operating_from' => ['nullable', 'required_with:operating_until', 'date_format:Y-m-d'],
                'operating_until' => ['nullable', 'required_with:operating_from', 'date_format:Y-m-d', 'after_or_equal:operating_from'],
            ],
        };

        $validator = Validator::make($request->all(), $rules + $categoryRules);

        if ($validator->fails()) {
            abort(response()->json([
                'message' => 'Data perjalanan tidak valid.',
                'errors' => $validator->errors(),
            ], 422));
        }

        return $validator->validated();
    }

    private function attributes(string $category, array $data): array
    {
        $available = $data['available'] ?? true;

        return match ($category) {
            'hotel' => [
                'nama_hotel' => $data['name'],
                'tipe_kamar' => $data['room_type'],
                'fasilitas' => $data['facilities'] ?? null,
                'harga_per_malam' => $data['price'],
                'stok_kamar' => $data['capacity'],
                'lokasi' => $data['location'],
                'tanggal_check_in' => $data['check_in_date'] ?? null,
                'tanggal_check_out' => $data['check_out_date'] ?? null,
                'kapasitas_tamu' => $data['guest_capacity'] ?? 2,
                'tersedia' => $available,
            ],
            'pesawat' => [
                'maskapai' => $data['provider'],
                'kode_penerbangan' => $data['code'],
                'bandara_asal' => $data['origin'],
                'bandara_tujuan' => $data['destination'],
                'waktu_berangkat' => $data['departure_at'],
                'harga' => $data['price'],
                'stok_kursi' => $data['capacity'],
                'tersedia' => $available,
            ],
            'kereta-api' => [
                'nama_kereta' => $data['name'],
                'stasiun_asal' => $data['origin'],
                'stasiun_tujuan' => $data['destination'],
                'waktu_berangkat' => $data['departure_at'],
                'harga' => $data['price'],
                'stok_kursi' => $data['capacity'],
                'tersedia' => $available,
            ],
            'bus-travel' => [
                'nama_po' => $data['provider'],
                'terminal_asal' => $data['origin'],
                'terminal_tujuan' => $data['destination'],
                'waktu_berangkat' => $data['departure_at'],
                'harga' => $data['price'],
                'stok_kursi' => $data['capacity'],
                'tersedia' => $available,
            ],
            'antar-bandara' => [
                'nama_layanan' => $data['name'],
                'bandara' => $data['airport'],
                'lokasi_jemput' => $data['pickup_location'],
                'lokasi_tujuan' => $data['destination'],
                'jenis_kendaraan' => $data['vehicle_type'],
                'waktu_penjemputan' => $data['departure_at'],
                'harga' => $data['price'],
                'kapasitas' => $data['capacity'],
                'tersedia' => $available,
            ],
            'atraksi' => [
                'nama_atraksi' => $data['name'],
                'lokasi' => $data['location'],
                'deskripsi' => $data['description'] ?? null,
                'tanggal_mulai' => $data['operating_from'] ?? null,
                'tanggal_selesai' => $data['operating_until'] ?? null,
                'harga_tiket' => $data['price'],
                'stok_tiket' => $data['capacity'],
                'tersedia' => $available,
            ],
        };
    }

    private function applyFilters(Builder $query, string $category, array $filters): void
    {
        $searchColumns = match ($category) {
            'hotel' => ['nama_hotel', 'tipe_kamar', 'fasilitas'],
            'pesawat' => ['maskapai', 'kode_penerbangan', 'bandara_asal', 'bandara_tujuan'],
            'kereta-api' => ['nama_kereta', 'stasiun_asal', 'stasiun_tujuan'],
            'bus-travel' => ['nama_po', 'terminal_asal', 'terminal_tujuan'],
            'antar-bandara' => ['nama_layanan', 'bandara', 'lokasi_jemput', 'lokasi_tujuan'],
            'atraksi' => ['nama_atraksi', 'lokasi', 'deskripsi'],
        };
        $searchColumns = array_values(array_filter(
            $searchColumns,
            fn (string $column) => $this->hasColumn($query, $column)
        ));

        if (isset($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            if ($searchColumns === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where(function (Builder $builder) use ($searchColumns, $term) {
                    foreach ($searchColumns as $column) {
                        $builder->orWhere($column, 'like', $term);
                    }
                });
            }
        }

        if (isset($filters['origin'])) {
            $originColumn = match ($category) {
                'pesawat' => 'bandara_asal',
                'kereta-api' => 'stasiun_asal',
                'bus-travel' => 'terminal_asal',
                'antar-bandara' => 'lokasi_jemput',
                default => null,
            };
            if ($originColumn !== null && $this->hasColumn($query, $originColumn)) {
                $query->where($originColumn, 'like', '%'.$filters['origin'].'%');
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if (isset($filters['destination'])) {
            $destinationColumn = match ($category) {
                'pesawat' => 'bandara_tujuan',
                'kereta-api' => 'stasiun_tujuan',
                'bus-travel' => 'terminal_tujuan',
                'antar-bandara' => 'lokasi_tujuan',
                'hotel', 'atraksi' => 'lokasi',
            };
            if ($this->hasColumn($query, $destinationColumn)) {
                if ($category === 'pesawat' && ($filters['destination_exact'] ?? false)) {
                    $query->whereRaw('TRIM(bandara_tujuan) = ?', [$filters['destination']]);
                } else {
                    $query->where($destinationColumn, 'like', '%'.$filters['destination'].'%');
                }
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if (isset($filters['location'])) {
            $locationColumns = match ($category) {
                'hotel', 'atraksi' => ['lokasi'],
                'pesawat' => ['bandara_asal', 'bandara_tujuan'],
                'kereta-api' => ['stasiun_asal', 'stasiun_tujuan'],
                'bus-travel' => ['terminal_asal', 'terminal_tujuan'],
                'antar-bandara' => ['bandara', 'lokasi_jemput', 'lokasi_tujuan'],
            };
            $locationColumns = array_values(array_filter(
                $locationColumns,
                fn (string $column) => $this->hasColumn($query, $column)
            ));
            $term = '%'.$filters['location'].'%';
            if ($locationColumns === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where(function (Builder $builder) use ($locationColumns, $term) {
                    foreach ($locationColumns as $column) {
                        $builder->orWhere($column, 'like', $term);
                    }
                });
            }
        }

        if (isset($filters['date'])) {
            $date = $filters['date'];
            if ($category === 'hotel') {
                if ($this->hasColumn($query, 'tanggal_check_in') && $this->hasColumn($query, 'tanggal_check_out')) {
                    $query->where(function (Builder $builder) use ($date) {
                        $builder->whereNull('tanggal_check_in')->orWhereDate('tanggal_check_in', '<=', $date);
                    })->where(function (Builder $builder) use ($date) {
                        $builder->whereNull('tanggal_check_out')->orWhereDate('tanggal_check_out', '>=', $date);
                    });
                } else {
                    $query->whereRaw('1 = 0');
                }
            } elseif ($category === 'atraksi') {
                if ($this->hasColumn($query, 'tanggal_operasional')) {
                    $query->whereDate('tanggal_operasional', $date);
                } elseif ($this->hasColumn($query, 'tanggal_mulai') && $this->hasColumn($query, 'tanggal_selesai')) {
                    $query->where(function (Builder $builder) use ($date) {
                        $builder->whereNull('tanggal_mulai')->orWhereDate('tanggal_mulai', '<=', $date);
                    })->where(function (Builder $builder) use ($date) {
                        $builder->whereNull('tanggal_selesai')->orWhereDate('tanggal_selesai', '>=', $date);
                    });
                } else {
                    $query->whereRaw('1 = 0');
                }
            } else {
                $departureColumn = $category === 'antar-bandara' ? 'waktu_penjemputan' : 'waktu_berangkat';
                if ($this->hasColumn($query, $departureColumn)) {
                    $query->whereDate($departureColumn, $date);
                } else {
                    $query->whereRaw('1 = 0');
                }
            }
        }

        if (isset($filters['guests'])) {
            $guestCapacityColumn = $category === 'hotel'
                ? 'kapasitas_tamu'
                : $this->capacityColumn($category);
            if ($this->hasColumn($query, $guestCapacityColumn)) {
                $query->where($guestCapacityColumn, '>=', $filters['guests']);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if (array_key_exists('available', $filters)) {
            $capacityColumn = $this->capacityColumn($category);
            $hasAvailabilityColumn = $this->hasColumn($query, 'tersedia');
            $query->where(function (Builder $builder) use ($filters, $capacityColumn, $hasAvailabilityColumn) {
                if ($filters['available']) {
                    if ($hasAvailabilityColumn) {
                        $builder->where('tersedia', true);
                    }
                    $builder->where($capacityColumn, '>', 0);
                } else {
                    $builder->where($capacityColumn, '<=', 0);
                    if ($hasAvailabilityColumn) {
                        $builder->orWhere('tersedia', false);
                    }
                }
            });
        }
    }

    private function hasColumn(Builder|Model $source, string $column): bool
    {
        $table = $source instanceof Builder
            ? $source->getModel()->getTable()
            : $source->getTable();

        if (! array_key_exists($table, $this->schemaColumns)) {
            $this->schemaColumns[$table] = Schema::getColumnListing($table);
        }

        return in_array($column, $this->schemaColumns[$table], true);
    }

    private function isAvailable(Model $trip, int $capacity): bool
    {
        $hasAvailabilityColumn = $this->hasColumn($trip, 'tersedia');

        return (! $hasAvailabilityColumn || (bool) $trip->getAttribute('tersedia')) && $capacity > 0;
    }

    private function capacityColumn(string $category): string
    {
        return match ($category) {
            'hotel' => 'stok_kamar',
            'atraksi' => 'stok_tiket',
            'antar-bandara' => 'kapasitas',
            default => 'stok_kursi',
        };
    }

    private function serialize(string $category, Model $trip): array
    {
        [$operatingFrom, $operatingUntil] = $category === 'atraksi'
            ? $this->attractionDates($trip)
            : [null, null];

        [$name, $origin, $destination, $departure, $price, $capacity, $details] = match ($category) {
            'hotel' => [
                $trip->nama_hotel, null, null, null, $trip->harga_per_malam, $trip->stok_kamar,
                [
                    'location' => $trip->lokasi,
                    'room_type' => $trip->tipe_kamar,
                    'facilities' => $trip->fasilitas,
                    'guest_capacity' => $trip->kapasitas_tamu,
                    'check_in_date' => $this->dateValue($trip->tanggal_check_in),
                    'check_out_date' => $this->dateValue($trip->tanggal_check_out),
                ],
            ],
            'pesawat' => [
                $trip->maskapai, $trip->bandara_asal, $trip->bandara_tujuan, $trip->waktu_berangkat,
                $trip->harga, $trip->stok_kursi, ['provider' => $trip->maskapai, 'code' => $trip->kode_penerbangan],
            ],
            'kereta-api' => [
                $trip->nama_kereta, $trip->stasiun_asal, $trip->stasiun_tujuan, $trip->waktu_berangkat,
                $trip->harga, $trip->stok_kursi, [],
            ],
            'bus-travel' => [
                $trip->nama_po, $trip->terminal_asal, $trip->terminal_tujuan, $trip->waktu_berangkat,
                $trip->harga, $trip->stok_kursi, ['provider' => $trip->nama_po],
            ],
            'antar-bandara' => [
                $trip->nama_layanan, $trip->lokasi_jemput, $trip->lokasi_tujuan, $trip->waktu_penjemputan,
                $trip->harga, $trip->kapasitas,
                ['airport' => $trip->bandara, 'pickup_location' => $trip->lokasi_jemput, 'vehicle_type' => $trip->jenis_kendaraan],
            ],
            'atraksi' => [
                $trip->nama_atraksi, null, null, null, $trip->harga_tiket, $trip->stok_tiket,
                [
                    'location' => $trip->lokasi,
                    'description' => $trip->deskripsi,
                    'operating_from' => $operatingFrom,
                    'operating_until' => $operatingUntil,
                ],
            ],
        };

        $available = $this->isAvailable($trip, (int) $capacity);

        return [
            'id' => $trip->getKey(),
            'category' => $category,
            'category_name' => self::CATEGORIES[$category]['label'],
            'name' => $name,
            'origin' => $origin,
            'destination' => $destination,
            'route' => $origin !== null && $destination !== null ? $origin.' - '.$destination : null,
            'departure_at' => $departure?->toIso8601String(),
            'price' => $price,
            'capacity' => (int) $capacity,
            'available' => $available,
            'status' => $available ? 'available' : 'unavailable',
            'details' => $details,
        ];
    }

    private function toServiceItem(string $category, Model $trip): array
    {
        return match ($category) {
            'hotel' => [
                'id' => $trip->id,
                'nama_hotel' => $trip->nama_hotel,
                'tipe_kamar' => $trip->tipe_kamar,
                'fasilitas' => $trip->fasilitas ?? '-',
                'lokasi' => $trip->lokasi ?? '-',
                'maks_tamu' => $trip->kapasitas_tamu,
                'harga_per_malam' => $trip->harga_per_malam,
                'stok_kamar' => $trip->stok_kamar,
                'tersedia' => $this->isAvailable($trip, (int) $trip->stok_kamar),
            ],
            'pesawat' => [
                'id' => $trip->id,
                'maskapai' => $trip->maskapai,
                'kode_penerbangan' => $trip->kode_penerbangan,
                'bandara_asal' => $trip->bandara_asal,
                'bandara_tujuan' => $trip->bandara_tujuan,
                'waktu_berangkat' => $this->displayDate($trip->waktu_berangkat),
                'harga' => $trip->harga,
                'stok_kursi' => $trip->stok_kursi,
                'tersedia' => $this->isAvailable($trip, (int) $trip->stok_kursi),
            ],
            'kereta-api' => [
                'id' => $trip->id,
                'nama_kereta' => $trip->nama_kereta,
                'stasiun_asal' => $trip->stasiun_asal,
                'stasiun_tujuan' => $trip->stasiun_tujuan,
                'waktu_berangkat' => $this->displayDate($trip->waktu_berangkat),
                'harga' => $trip->harga,
                'stok_kursi' => $trip->stok_kursi,
                'tersedia' => $this->isAvailable($trip, (int) $trip->stok_kursi),
            ],
            'bus-travel' => [
                'id' => $trip->id,
                'nama_po' => $trip->nama_po,
                'terminal_asal' => $trip->terminal_asal,
                'terminal_tujuan' => $trip->terminal_tujuan,
                'waktu_berangkat' => $this->displayDate($trip->waktu_berangkat),
                'harga' => $trip->harga,
                'stok_kursi' => $trip->stok_kursi,
                'tersedia' => $this->isAvailable($trip, (int) $trip->stok_kursi),
            ],
            'antar-bandara' => [
                'id' => $trip->id,
                'nama_layanan' => $trip->nama_layanan,
                'bandara' => $trip->bandara,
                'lokasi_jemput' => $trip->lokasi_jemput,
                'lokasi_tujuan' => $trip->lokasi_tujuan,
                'jenis_kendaraan' => $trip->jenis_kendaraan,
                'waktu_penjemputan' => $this->displayDate($trip->waktu_penjemputan),
                'harga' => $trip->harga,
                'kapasitas' => $trip->kapasitas,
                'tersedia' => $this->isAvailable($trip, (int) $trip->kapasitas),
            ],
            'atraksi' => [
                'id' => $trip->id,
                'nama_atraksi' => $trip->nama_atraksi,
                'lokasi' => $trip->lokasi,
                'deskripsi' => $trip->deskripsi ?? '-',
                'harga_tiket' => $trip->harga_tiket,
                'stok_tiket' => $trip->stok_tiket,
                'tanggal_operasional' => $this->operatingDateLabel($trip),
                'tersedia' => $this->isAvailable($trip, (int) $trip->stok_tiket),
            ],
        };
    }

    private function attractionDates(Model $trip): array
    {
        if ($this->hasColumn($trip, 'tanggal_operasional')) {
            return [$this->dateValue($trip->getAttribute('tanggal_operasional')), null];
        }

        return [
            $this->dateValue($trip->tanggal_mulai),
            $this->dateValue($trip->tanggal_selesai),
        ];
    }

    private function operatingDateLabel(Model $trip): string
    {
        if ($this->hasColumn($trip, 'tanggal_operasional')) {
            $date = $trip->getAttribute('tanggal_operasional');

            return $date === null ? 'Jadwal belum tersedia' : Carbon::parse($date)->format('d M Y');
        }

        [$from, $until] = $this->attractionDates($trip);

        if ($from !== null && $until !== null) {
            return Carbon::parse($from)->format('d M Y').' - '.Carbon::parse($until)->format('d M Y');
        }

        return $from === null && $until === null ? 'Setiap hari' : 'Jadwal belum tersedia';
    }

    private function dateValue(mixed $value): ?string
    {
        return $value === null ? null : Carbon::parse($value)->toDateString();
    }

    private function displayDate(mixed $value): string
    {
        return $value instanceof Carbon ? $value->format('d M Y, H.i') : '';
    }
}
