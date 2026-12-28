<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Pterodactyl\Models\ApiKey;
use Pterodactyl\Services\Acl\Api\AdminAcl;

$petoChartsApiLib = '/blueprint_extensions/petocharts/lib';
if (!is_dir($petoChartsApiLib)) {
    $petoChartsApiLib = dirname(__DIR__) . '/lib';
}
require_once $petoChartsApiLib . '/StatsStore.php';
require_once $petoChartsApiLib . '/LiveStats.php';

Route::get('/stats', function (Request $request) {
    $token = (string) $request->bearerToken();
    $key = null;
    if ($token !== '') {
        try {
            $key = ApiKey::findToken($token);
        } catch (Throwable $e) {
            $key = null;
        }
    }
    $user = $request->user();
    if (
        !$key || !$user || !$user->root_admin
        || (int) $key->key_type !== ApiKey::TYPE_APPLICATION
        || (int) $key->user_id !== (int) $user->id
        || ($key->expires_at && $key->expires_at->isPast())
        || !AdminAcl::check($key, AdminAcl::RESOURCE_SERVERS, AdminAcl::READ)
    ) {
        return response()->json(['errors' => [['detail' => 'Bu işlem için yetkiniz bulunmuyor.']]], 403);
    }

    try {
        $live = Cache::remember('petocharts:api:live', 3, static fn (): array => \PetoCharts\LiveStats::collect());
        $series = $request->boolean('live') ? [] : \PetoCharts\LiveStats::series($live);
    } catch (Throwable $e) {
        report($e);

        return response()->json(['errors' => [['detail' => 'Kaynak kullanımı alınamadı.']]], 503);
    }

    return response()->json([
        'live' => $live,
        'series' => $series,
    ])->header('Cache-Control', 'no-store');
});
