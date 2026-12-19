<?php

namespace App\Http\Controllers;

use App\Models\MedicalCenter;
use App\Support\JordanImagingCity;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class GoogleImagingPlacesController extends Controller
{
    private const SEARCH_URL = 'https://places.googleapis.com/v1/places:searchText';

    public function __invoke(Request $request): JsonResponse
    {
        $language = $request->validate(['language' => ['sometimes', 'in:ar,en']])['language'] ?? 'ar';
        $key = config('services.google_places.key');
        if (! config('services.google_places.enabled') || ! filled($key)) {
            return $this->results('disabled');
        }

        $city = JordanImagingCity::resolve($request->user()->patient?->address);
        if (! $city) {
            return $this->results('unknown_city');
        }

        try {
            $response = Http::acceptJson()->connectTimeout(3)->timeout(8)->withHeaders([
                'X-Goog-Api-Key' => $key,
                'X-Goog-FieldMask' => 'places.id,places.displayName,places.formattedAddress,places.addressComponents,places.businessStatus,places.attributions',
            ])->post(self::SEARCH_URL, [
                'textQuery' => $language === 'ar'
                    ? "مراكز التصوير الطبي والأشعة في {$city[1]}، الأردن"
                    : "Diagnostic imaging and radiology centers in {$city[0]}, Jordan",
                'languageCode' => $language,
                'regionCode' => 'JO',
                'pageSize' => 20,
            ]);
        } catch (ConnectionException) {
            return $this->results('unavailable');
        }

        if (! $response->successful() || ! is_array($response->json())) {
            return $this->results('unavailable');
        }

        $places = collect($response->json('places', []))
            ->filter(fn ($place) => is_array($place) && $this->isInCity($place, $city))
            ->unique('id')
            ->values();
        $linked = MedicalCenter::inDirectory()->whereIn('google_place_id', $places->pluck('id'))
            ->get(['id', 'city', 'address', 'google_place_id'])
            ->filter(fn (MedicalCenter $center) => (JordanImagingCity::resolve($center->city) ?? JordanImagingCity::resolve($center->address)) === $city)
            ->keyBy('google_place_id');

        return $this->results('ok', $places->map(fn ($place) => [
            'id' => $place['id'],
            'name' => $place['displayName']['text'],
            'address' => $place['formattedAddress'] ?? '',
            'city' => $language === 'ar' ? $city[1] : $city[0],
            'center_id' => $linked->get($place['id'])?->id,
            'attributions' => collect($place['attributions'] ?? [])->pluck('provider')->filter()->values(),
        ])->all());
    }

    private function isInCity(array $place, array $city): bool
    {
        $name = JordanImagingCity::normalize($place['displayName']['text'] ?? '');
        if (blank($place['id'] ?? null) || ! preg_match('/اشع|تصوير|رنين|سكان|radiolog|imaging|mri|x ray|ct scan|ultrasound|scan/u', $name)
            || ($place['businessStatus'] ?? null) !== 'OPERATIONAL') {
            return false;
        }

        $components = collect($place['addressComponents'] ?? []);
        $country = $components->first(fn ($component) => in_array('country', $component['types'] ?? [], true));
        $localities = $components->filter(fn ($component) => array_intersect(['locality', 'postal_town'], $component['types'] ?? []));

        return strtoupper($country['shortText'] ?? '') === 'JO'
            && $localities->isNotEmpty()
            && $localities->every(fn ($component) => JordanImagingCity::resolve($component['longText'] ?? null) === $city);
    }

    private function results(string $status, array $places = []): JsonResponse
    {
        return response()->json(['status' => $status, 'places' => $places])->header('Cache-Control', 'private, no-store');
    }
}
